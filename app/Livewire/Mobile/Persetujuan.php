<?php

namespace App\Livewire\Mobile;

use App\Models\LhkPekerjaan;
use App\Models\PengajuanIzin;
use App\Models\PengajuanSpj;
use App\Models\PengaturanAplikasi;
use App\Models\SuratTugas;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.mobile')]
#[Title('Persetujuan Cepat')]
class Persetujuan extends Component
{
    public string $tab = 'izin';
    public bool $hasExplicitTab = false;

    public static function countPendingForUser(User $user): int
    {
        $isGlobalApprover = $user->hasAnyRole(['super_admin', 'admin', 'admin_kepegawaian', 'pa']);

        $count = 0;

        if (PengaturanAplikasi::isModuleEnabled('izin')) {
            $count += PengajuanIzin::query()
                ->whereIn('status', [
                    'diajukan', 'menunggu', 'menunggu_atasan', 'menunggu_pertimbangan',
                    'menunggu_pertimbangan_atasan', 'menunggu_pybmc', 'menunggu_keputusan_pybmc',
                    'menunggu_kadis', 'menunggu_persetujuan', 'menunggu_pembatalan',
                ])
                ->when(! $isGlobalApprover, fn ($q) => $q->where(fn ($sub) => $sub
                    ->where('atasan_langsung_id', $user->id)
                    ->orWhere('pybmc_id', $user->id)
                    ->orWhereHas('user', fn ($u) => $u->where('atasan_id', $user->id))))
                ->count();
        }

        if (PengaturanAplikasi::isModuleEnabled('lhk')) {
            $count += LhkPekerjaan::query()
                ->where('status_verifikasi', 'menunggu')
                ->when(! $isGlobalApprover, fn ($q) => $q->whereHas('lhk.user', fn ($u) => $u->where('atasan_id', $user->id)))
                ->count();
        }

        if (PengaturanAplikasi::isModuleEnabled('spj')) {
            $spjStatuses = $user->hasRole('super_admin')
                ? ['diajukan', 'menunggu_verifikasi_pptk', 'menunggu_verifikasi_ppk', 'menunggu_verifikasi_bendahara']
                : array_values(array_unique(array_merge(
                    $user->hasRole('pptk') ? ['diajukan', 'menunggu_verifikasi_pptk'] : [],
                    $user->hasRole('ppk') ? ['menunggu_verifikasi_ppk'] : [],
                    $user->hasRole('bendahara') ? ['menunggu_verifikasi_bendahara'] : []
                )));

            if ($spjStatuses !== []) {
                $count += PengajuanSpj::query()->whereIn('status', $spjStatuses)->count();
            }
        }

        if (PengaturanAplikasi::isModuleEnabled('surat_tugas')) {
            $count += SuratTugas::query()
                ->whereIn('status', ['draft', 'koreksi', 'diajukan', 'menunggu'])
                ->when(
                    ! $user->hasAnyRole(['super_admin', 'admin', 'pa']),
                    fn ($q) => $q->where(function ($sub) use ($user): void {
                        $sub->where('penandatangan_id', $user->id);
                        if ($user->canSignSuratTugas() || $user->isKepalaBidang()) {
                            $sub->orWhereNull('penandatangan_id');
                        }
                    })
                )
                ->count();
        }

        return $count;
    }

    public function mount(): void
    {
        $requestedTab = (string) request()->query('tab', '');
        if (in_array($requestedTab, ['izin', 'lhk', 'spj', 'surat_tugas'], true)) {
            $this->tab = $requestedTab;
            $this->hasExplicitTab = true;
        }
    }

    public function setTab(string $tab): void
    {
        $this->hasExplicitTab = true;
        $this->tab = in_array($tab, ['izin', 'lhk', 'spj', 'surat_tugas'], true) ? $tab : 'izin';
    }

    public function approveIzin(int $id): void
    {
        $izin = PengajuanIzin::with(['user', 'jenisIzin'])->find($id);
        /** @var \App\Models\User|null $approver */
        $approver = Auth::user();
        if (! $izin || ! $approver) {
            return;
        }

        if (\App\Services\CutiWorkflowService::canProvidePertimbangan($approver, $izin)) {
            \App\Services\CutiWorkflowService::berikanPertimbanganAtasan($izin, $approver, 'disetujui');
            $this->dispatch('persetujuan-toast', [
                'type' => 'success',
                'title' => 'Pertimbangan Disimpan',
                'message' => 'Pertimbangan atasan disimpan dan diteruskan ke PyBMC untuk keputusan final.',
            ]);
            return;
        }

        if (\App\Services\CutiWorkflowService::canProvideKeputusanPybmc($approver, $izin)) {
            \App\Services\CutiWorkflowService::berikanKeputusanPybmc($izin, $approver, 'disetujui');
            $this->dispatch('persetujuan-toast', [
                'type' => 'success',
                'title' => 'Keputusan PyBMC Disetujui',
                'message' => 'Cuti/Izin disetujui final oleh PyBMC.',
            ]);
        }
    }

    public function rejectIzin(int $id, string $catatan = ''): void
    {
        $izin = PengajuanIzin::with(['user', 'jenisIzin'])->find($id);
        /** @var \App\Models\User|null $approver */
        $approver = Auth::user();
        if (! $izin || ! $approver) {
            return;
        }

        $catatanFinal = $this->requireCatatan($catatan, 'Alasan penolakan');
        if ($catatanFinal === null) {
            return;
        }

        try {
            if (\App\Services\CutiWorkflowService::canProvidePertimbangan($approver, $izin)) {
                \App\Services\CutiWorkflowService::berikanPertimbanganAtasan($izin, $approver, 'tidak_disetujui', $catatanFinal);
                $this->dispatch('persetujuan-toast', [
                    'type' => 'warning',
                    'title' => 'Pertimbangan Disimpan',
                    'message' => 'Pertimbangan Tidak Disetujui diteruskan ke Kepala Dinas.',
                ]);
                return;
            }

            if (\App\Services\CutiWorkflowService::canProvideKeputusanPybmc($approver, $izin)) {
                \App\Services\CutiWorkflowService::berikanKeputusanPybmc($izin, $approver, 'tidak_disetujui', $catatanFinal);
                $this->dispatch('persetujuan-toast', [
                    'type' => 'warning',
                    'title' => 'Pengajuan Ditolak',
                    'message' => 'Status pengajuan diperbarui menjadi Tidak Disetujui.',
                ]);
                return;
            }

            $this->dispatch('persetujuan-toast', [
                'type' => 'error',
                'title' => 'Tidak Berwenang',
                'message' => 'Anda tidak memiliki wewenang menolak pengajuan pada tahap ini.',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            $msg = collect($e->errors())->flatten()->first() ?? 'Gagal memproses penolakan.';
            $this->dispatch('persetujuan-toast', [
                'type' => 'error',
                'title' => 'Gagal Menolak',
                'message' => $msg,
            ]);
        }
    }

    public function resetIzinStatus(int $id, string $catatan = ''): void
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        $izin = PengajuanIzin::with(['user:id,name,atasan_id,bidang_id', 'jenisIzin'])->find($id);
        if (! $izin || ! $user) {
            return;
        }

        $isAuthorized = $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_kepegawaian', 'pa', 'kadis', 'kepala_dinas'])
            || \App\Services\CutiWorkflowService::canReturnToPegawai($user, $izin)
            || (int) $izin->user?->atasan_id === (int) $user->id;
        abort_unless($isAuthorized, 403);

        $catatanTrim = $this->requireCatatan($catatan, 'Catatan pengembalian');
        if ($catatanTrim === null) {
            return;
        }

        if (\App\Services\CutiWorkflowService::canReturnToPegawai($user, $izin)) {
            \App\Services\CutiWorkflowService::kembalikanKePegawai($izin, $user, $catatanTrim);
        } else {
            if ($izin->saldo_dikurangi) {
                \App\Services\CutiWorkflowService::cleanupAbsensiHarian($izin);
            }

            $izin->update([
                'status' => 'dikembalikan',
                'pertimbangan_atasan' => null,
                'alasan_pertimbangan_atasan' => null,
                'tanggal_pertimbangan_atasan' => null,
                'pybmc_id' => null,
                'keputusan_pybmc' => null,
                'alasan_keputusan_pybmc' => null,
                'tanggal_keputusan_pybmc' => null,
                'disetujui_oleh' => null,
                'disetujui_at' => null,
                'saldo_dikurangi' => false,
                'catatan_atasan' => "Dikembalikan ke pegawai ({$user->name}): {$catatanTrim}",
            ]);

            $izin->user?->sendWebPush(
                'Pengajuan Perlu Diperbaiki',
                "Pengajuan {$izin->jenisIzin?->nama} Anda dikembalikan oleh {$user->name}. Pesan: {$catatanTrim}",
                route('mobile.izin.index')
            );
        }

        $this->dispatch('persetujuan-toast', [
            'type' => 'warning',
            'title' => 'Dikembalikan ke Pegawai',
            'message' => "Pengajuan {$izin->user?->name} dikembalikan ke pengusul untuk diperbaiki.",
        ]);
    }

    public function approveLhk(int $id): void
    {
        if (! Schema::hasColumn('lhk_pekerjaans', 'status_verifikasi')) {
            $this->dispatch('persetujuan-toast', [
                'type' => 'warning',
                'title' => 'Migrasi Diperlukan',
                'message' => 'Kolom status_verifikasi belum tersedia. Jalankan migrasi database terlebih dahulu.',
            ]);
            return;
        }

        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        $pekerjaan = LhkPekerjaan::with('lhk.user:id,atasan_id')->find($id);
        if (! $pekerjaan) {
            return;
        }

        $isAuthorized = $user && (
            $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_kepegawaian', 'pa', 'kadis', 'kepala_dinas', 'kabid', 'kasi'])
            || (int) $pekerjaan->lhk?->user?->atasan_id === (int) $user->id
        );
        abort_unless($isAuthorized, 403);

        $pekerjaan->update(['status_verifikasi' => 'disetujui']);

        $this->dispatch('persetujuan-toast', [
            'type' => 'success',
            'title' => 'LHK Disetujui',
            'message' => 'Kegiatan LHK pegawai telah diverifikasi.',
        ]);
    }

    public function rejectLhk(int $id, string $catatan = ''): void
    {
        if (! Schema::hasColumn('lhk_pekerjaans', 'status_verifikasi')) {
            $this->dispatch('persetujuan-toast', [
                'type' => 'warning',
                'title' => 'Migrasi Diperlukan',
                'message' => 'Kolom status_verifikasi belum tersedia. Jalankan migrasi database terlebih dahulu.',
            ]);
            return;
        }

        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        $pekerjaan = LhkPekerjaan::with('lhk.user:id,atasan_id')->find($id);
        if (! $pekerjaan) {
            return;
        }

        $isAuthorized = $user && (
            $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_kepegawaian', 'pa', 'kadis', 'kepala_dinas', 'kabid', 'kasi'])
            || (int) $pekerjaan->lhk?->user?->atasan_id === (int) $user->id
        );
        abort_unless($isAuthorized, 403);

        $catatanTrim = $this->requireCatatan($catatan, 'Alasan penolakan LHK');
        if ($catatanTrim === null) {
            return;
        }

        $pekerjaan->update(['status_verifikasi' => 'ditolak']);

        $pekerjaan->lhk?->user?->sendWebPush(
            'LHK Ditolak',
            "Kegiatan LHK Anda ditolak oleh {$user->name}: {$catatanTrim}",
            route('mobile.lhk.index')
        );

        $this->dispatch('persetujuan-toast', [
            'type' => 'warning',
            'title' => 'LHK Ditolak',
            'message' => 'Kegiatan LHK ditandai ditolak & catatan dikirim ke pegawai.',
        ]);
    }

    public function resetLhkStatus(int $id, string $catatan = ''): void
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        $pekerjaan = LhkPekerjaan::with('lhk.user:id,atasan_id')->find($id);
        if (! $pekerjaan || $pekerjaan->status_verifikasi === 'pending') {
            return;
        }

        $isAuthorized = $user && (
            $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_kepegawaian', 'pa', 'kadis', 'kepala_dinas', 'kabid', 'kasi'])
            || (int) $pekerjaan->lhk?->user?->atasan_id === (int) $user->id
        );
        abort_unless($isAuthorized, 403);

        $catatanTrim = $this->requireCatatan($catatan, 'Catatan pengembalian LHK');
        if ($catatanTrim === null) {
            return;
        }

        $pekerjaan->update(['status_verifikasi' => 'pending']);

        $oleh = 'Dikembalikan oleh ' . ($user->name ?? 'Pimpinan');
        $pesan = "{$catatanTrim} ({$oleh})";

        $pekerjaan->lhk?->user?->sendWebPush(
            'LHK Dikembalikan',
            "Kegiatan LHK Anda dikembalikan: {$pesan}",
            route('mobile.lhk.index')
        );

        $this->dispatch('persetujuan-toast', [
            'type' => 'info',
            'title' => 'LHK Dikembalikan',
            'message' => 'Kegiatan LHK dikembalikan ke antrean menunggu persetujuan.',
        ]);
    }

    public function approveSpj(int $id): void
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        $isAuthorized = $user && $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_keuangan', 'pa', 'kadis', 'kepala_dinas', 'kabid', 'pptk', 'bendahara']);
        abort_unless($isAuthorized, 403);

        $spj = PengajuanSpj::find($id);
        if (! $spj) {
            return;
        }

        $nextStatus = match ($spj->status) {
            'diajukan' => 'menunggu_realisasi',
            'menunggu_verifikasi_pptk' => 'menunggu_verifikasi_ppk',
            'menunggu_verifikasi_ppk', 'revisi_ppk' => 'siap_ttd_kadis',
            'siap_ttd_kadis' => 'menunggu_verifikasi_bendahara',
            'menunggu_persetujuan_pa', 'revisi_pa', 'menunggu_verifikasi_bendahara', 'revisi_bendahara' => 'dicairkan',
            default => null,
        };

        if (! $nextStatus) {
            return;
        }

        $isPesanan = $spj->status === 'diajukan';
        $isSiapTtd = $nextStatus === 'siap_ttd_kadis';
        $spj->update(['status' => $nextStatus]);

        $nilai = (float) ($spj->total_nilai_realisasi > 0 ? $spj->total_nilai_realisasi : ($spj->total_nilai_rencana ?? 0));
        $nilaiStr = 'Rp ' . number_format($nilai, 0, ',', '.');
        $notifTitle = $isPesanan
            ? 'Nota Pesanan Disetujui'
            : ($isSiapTtd ? 'Berkas SPJ Lolos PPK (Siap TTD Kadis)' : 'Berkas SPJ Disetujui');
        $notifBody = $isPesanan
            ? "Nota Pesanan {$spj->nomor_pengajuan} ({$nilaiStr}) disetujui oleh " . ($user->name ?? 'Pimpinan') . '. Lanjutkan ke pengisian berkas SPJ.'
            : ($isSiapTtd
                ? "SPJ {$spj->nomor_pengajuan} ({$nilaiStr}) lolos pemeriksaan PPK oleh " . ($user->name ?? 'PPK') . '. Silakan cetak untuk TTD Kadis lalu unggah arsip sebelum ke Bendahara.'
                : "SPJ {$spj->nomor_pengajuan} ({$nilaiStr}) selesai diperiksa oleh " . ($user->name ?? 'Pemeriksa') . ' dan diteruskan ke tahap berikutnya.');

        if ($spj->user) {
            \App\Services\PushNotificationService::sendToUsers(
                [$spj->user],
                $notifTitle,
                $notifBody,
                ['url' => route('mobile.dashboard')],
                'success'
            );
        }

        $this->dispatch('persetujuan-toast', [
            'type' => 'success',
            'title' => $notifTitle,
            'message' => $notifBody,
        ]);
    }

    public function revisiSpj(int $id, string $catatan = ''): void
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        $isAuthorized = $user && $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_keuangan', 'pa', 'kadis', 'kepala_dinas', 'kabid', 'pptk', 'bendahara']);
        abort_unless($isAuthorized, 403);

        $spj = PengajuanSpj::find($id);
        if (! $spj) {
            return;
        }

        $catatanTrim = $this->requireCatatan($catatan, 'Catatan revisi SPJ');
        if ($catatanTrim === null) {
            return;
        }

        $revisiStatus = match ($spj->status) {
            'diajukan', 'menunggu_verifikasi_pptk' => 'revisi_pptk',
            'menunggu_verifikasi_ppk' => 'revisi_ppk',
            'menunggu_persetujuan_pa' => 'revisi_pa',
            'menunggu_verifikasi_bendahara' => 'revisi_bendahara',
            default => null,
        };

        if (! $revisiStatus) {
            return;
        }

        $pesan = "{$catatanTrim} (Revisi oleh " . ($user->name ?? 'Pimpinan') . ')';
        $spj->update([
            'status' => $revisiStatus,
            'catatan_revisi' => $pesan,
        ]);

        if ($spj->user) {
            \App\Services\PushNotificationService::sendToUsers(
                [$spj->user],
                'Nota Pesanan / SPJ Perlu Revisi',
                "{$spj->nomor_pengajuan} dikembalikan untuk revisi: {$pesan}",
                ['url' => route('mobile.dashboard')],
                'warning'
            );

            \Filament\Notifications\Notification::make()
                ->warning()
                ->title("Revisi SPJ: {$spj->nomor_pengajuan}")
                ->body("Dikembalikan untuk revisi: {$pesan}")
                ->actions([
                    \Filament\Actions\Action::make('lihat')
                        ->label('Lihat SPJ')
                        ->url(\App\Filament\Resources\PengajuanSpjs\PengajuanSpjResource::getUrl('index', ['search' => $spj->nomor_pengajuan]))
                        ->markAsRead(),
                ])
                ->sendToDatabase($spj->user);
        }

        $this->dispatch('persetujuan-toast', [
            'type' => 'warning',
            'title' => 'Nota Pesanan Dikembalikan',
            'message' => "Nota Pesanan {$spj->nomor_pengajuan} dikembalikan untuk revisi dan notifikasi telah dikirim ke pemohon.",
        ]);

        $spj->user?->sendWebPush('SPJ Dikembalikan', "Pengajuan SPJ {$spj->nomor_pengajuan} dikembalikan untuk revisi: {$pesan}", route('mobile.dashboard'));
    }

    public function resetSpjStatus(int $id, string $catatan = ''): void
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        $spj = PengajuanSpj::find($id);
        if (! $spj || $spj->status === 'diajukan') {
            return;
        }

        $isAuthorized = $user && $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_keuangan', 'pa', 'kadis', 'kepala_dinas', 'kabid', 'pptk', 'bendahara']);
        abort_unless($isAuthorized, 403);

        $catatanTrim = $this->requireCatatan($catatan, 'Catatan pengembalian SPJ');
        if ($catatanTrim === null) {
            return;
        }

        $oleh = 'Dikembalikan oleh ' . ($user->name ?? 'Pimpinan');
        $pesan = "{$catatanTrim} ({$oleh})";

        $spj->update([
            'status' => 'diajukan',
            'catatan_revisi' => $pesan,
        ]);

        $spj->user?->sendWebPush(
            'SPJ Dikembalikan',
            "Pengajuan SPJ {$spj->nomor_pengajuan} dikembalikan: {$pesan}",
            route('mobile.dashboard')
        );

        $this->dispatch('persetujuan-toast', [
            'type' => 'info',
            'title' => 'SPJ Dikembalikan',
            'message' => 'SPJ dikembalikan ke antrean persetujuan.',
        ]);
    }

    public function approveSuratTugas(int $id): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        $suratTugas = SuratTugas::find($id);

        if (! $suratTugas || ! in_array($suratTugas->status, ['draft', 'koreksi', 'menunggu', 'diajukan'], true)) {
            return;
        }

        $canApprove = $user !== null && (
            (int) $suratTugas->penandatangan_id === (int) $user->id
            || $user->canSignSuratTugas()
            || $user->isKepalaBidang()
            || $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'sekretaris', 'kabid', 'pa', 'kadis', 'kepala_dinas'])
        );

        if (! $canApprove) {
            $this->dispatch('persetujuan-toast', [
                'type' => 'error',
                'title' => 'Akses Ditolak',
                'message' => 'Anda tidak memiliki wewenang menyetujui Surat Tugas ini.',
            ]);
            return;
        }

        $suratTugas->tandatanganiDiSakti($user->id);

        $this->dispatch('persetujuan-toast', [
            'type' => 'success',
            'title' => 'Surat Tugas Diterbitkan',
            'message' => "Surat Tugas {$suratTugas->nomor_surat} berhasil disetujui & diterbitkan.",
        ]);
    }

    public function approveAllSuratTugas(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user) {
            return;
        }

        $isAuthorized = $user->canSignSuratTugas()
            || $user->isKepalaBidang()
            || $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'sekretaris', 'kabid', 'pa', 'kadis', 'kepala_dinas']);

        $items = SuratTugas::query()
            ->whereIn('status', ['draft', 'koreksi', 'menunggu', 'diajukan'])
            ->get()
            ->filter(fn (SuratTugas $st): bool => $isAuthorized || (int) $st->penandatangan_id === (int) $user->id);

        if ($items->isEmpty()) {
            return;
        }

        $count = 0;
        foreach ($items as $suratTugas) {
            $suratTugas->tandatanganiDiSakti($user->id);
            $count++;
        }

        $this->dispatch('persetujuan-toast', [
            'type' => 'success',
            'title' => 'Semua Surat Tugas Diterbitkan',
            'message' => "{$count} Surat Tugas berhasil disetujui & diterbitkan.",
        ]);
    }

    public function resetSuratTugasStatus(int $id, string $catatan = ''): void
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        $surat = SuratTugas::find($id);
        if (! $surat || $surat->status === 'draft') {
            return;
        }

        $isAuthorized = $user && (
            $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'pa', 'kadis', 'kepala_dinas', 'sekretaris', 'kabid'])
            || (int) $surat->penandatangan_id === (int) $user->id
        );
        abort_unless($isAuthorized, 403);

        $catatanTrim = $this->requireCatatan($catatan, 'Catatan koreksi Surat Tugas');
        if ($catatanTrim === null) {
            return;
        }

        $koreksiOleh = 'Dikembalikan oleh ' . ($user->name ?? 'Pimpinan');
        $catatanFinal = "{$catatanTrim} ({$koreksiOleh})";

        $surat->update([
            'status' => 'koreksi',
            'catatan_koreksi' => $catatanFinal,
            'disetujui_oleh' => null,
            'disetujui_at' => null,
        ]);

        $surat->creator?->sendWebPush(
            'Surat Tugas Dikembalikan',
            "Surat Tugas {$surat->nomor_surat}: {$catatanFinal}",
            route('mobile.surat-tugas.index')
        );

        $this->dispatch('persetujuan-toast', [
            'type' => 'info',
            'title' => 'Surat Tugas Dikembalikan',
            'message' => 'Surat Tugas dikembalikan ke pengusul untuk diperbaiki.',
        ]);
    }

    public function approveJadwalWfh(int $id): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user || ! $user->hasAnyRole(['super_admin', 'superadmin', 'pa', 'kadis'])) {
            return;
        }

        $approval = \App\Models\JadwalWfhApproval::find($id);
        if (! $approval || $approval->status !== 'menunggu') {
            return;
        }

        $approval->update([
            'status' => 'disetujui',
            'disetujui_oleh' => $user->id,
            'disetujui_at' => now(),
        ]);

        $tanggalLabel = $approval->tanggal_jumat->translatedFormat('d F Y');
        $targets = \App\Filament\Pages\JadwalWfhPage::getEligiblePegawais($approval->tanggal_jumat->toDateString())
            ->where('wfh_group', $approval->wfh_group)
            ->values();

        if ($targets->isNotEmpty()) {
            \App\Services\PushNotificationService::sendToUsers(
                $targets,
                'Jadwal WFH Disetujui',
                "Anda dijadwalkan WFH pada Jumat, {$tanggalLabel}. Anda dapat melakukan presensi dari mana saja.",
                ['url' => route('mobile.absensi')],
                'success'
            );
        }

        $this->dispatch('notify', [
            'type' => 'success',
            'title' => 'Jadwal WFH Disetujui',
            'message' => "Notifikasi telah dikirim ke {$targets->count()} pegawai WFH.",
        ]);
    }

    public function rejectJadwalWfh(int $id, string $catatan = ''): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user || ! $user->hasAnyRole(['super_admin', 'superadmin', 'pa', 'kadis'])) {
            return;
        }

        $approval = \App\Models\JadwalWfhApproval::with('pengaju')->find($id);
        if (! $approval || $approval->status !== 'menunggu') {
            return;
        }

        $catatanFinal = $this->requireCatatan($catatan, 'Catatan penolakan WFH');
        if ($catatanFinal === null) {
            return;
        }
        $approval->update([
            'status' => 'ditolak',
            'disetujui_oleh' => $user->id,
            'disetujui_at' => now(),
            'catatan' => $catatanFinal,
        ]);

        if ($approval->pengaju) {
            \App\Services\PushNotificationService::sendToUsers(
                [$approval->pengaju],
                'Jadwal WFH Ditolak',
                "Pengajuan WFH Jumat {$approval->tanggal_jumat?->format('d/m/Y')} ditolak: {$catatanFinal}",
                ['url' => route('mobile.jadwal-wfh')],
                'warning'
            );
        }

        $this->dispatch('notify', [
            'type' => 'info',
            'title' => 'Jadwal WFH Ditolak',
            'message' => 'Catatan penolakan telah disimpan & dikirim ke pengaju.',
        ]);
    }

    public function render()
    {
        /** @var User|null $user */
        $user = Auth::user();
        $isGlobalApprover = $user?->hasAnyRole(['super_admin', 'admin', 'admin_kepegawaian', 'pa', 'pimpinan']) ?? false;

        $izinEnabled = PengaturanAplikasi::isModuleEnabled('izin');
        $lhkEnabled = PengaturanAplikasi::isModuleEnabled('lhk');
        $spjEnabled = PengaturanAplikasi::isModuleEnabled('spj');
        $stEnabled = PengaturanAplikasi::isModuleEnabled('surat_tugas');

        $wfhApprovals = ($user?->hasAnyRole(['super_admin', 'superadmin', 'pa', 'kadis']) ?? false)
            ? \App\Models\JadwalWfhApproval::with('pengaju:id,name')->where('status', 'menunggu')->latest()->get()
            : collect();

        $izinQuery = $izinEnabled
            ? PengajuanIzin::query()
                ->whereIn('status', [
                    'diajukan', 'menunggu', 'menunggu_atasan', 'menunggu_pertimbangan',
                    'menunggu_pertimbangan_atasan', 'menunggu_pybmc', 'menunggu_keputusan_pybmc',
                    'menunggu_kadis', 'menunggu_persetujuan', 'menunggu_pembatalan',
                ])
                ->when(! $isGlobalApprover && $user, fn ($q) => $q->where(fn ($sub) => $sub
                    ->where('atasan_langsung_id', $user->id)
                    ->orWhere('pybmc_id', $user->id)
                    ->orWhereHas('user', fn ($u) => $u->where('atasan_id', $user->id))))
            : null;

        $hasStatusVerifikasi = $lhkEnabled && \Illuminate\Support\Facades\Cache::remember(
            'schema_has_lhk_status_verifikasi',
            3600,
            static fn (): bool => Schema::hasColumn('lhk_pekerjaans', 'status_verifikasi')
        );
        $lhkQuery = $hasStatusVerifikasi
            ? LhkPekerjaan::query()
                ->where('status_verifikasi', 'menunggu')
                ->when(! $isGlobalApprover && $user, fn ($q) => $q->whereHas('lhk.user', fn ($u) => $u->where('atasan_id', $user->id)))
            : null;

        $spjStatuses = [];
        if ($user?->hasRole('super_admin')) {
            $spjStatuses = ['diajukan', 'menunggu_verifikasi_pptk', 'menunggu_verifikasi_ppk', 'menunggu_verifikasi_bendahara'];
        } else {
            if ($user?->hasRole('pptk')) {
                $spjStatuses = array_merge($spjStatuses, ['diajukan', 'menunggu_verifikasi_pptk']);
            }
            if ($user?->hasRole('ppk')) {
                $spjStatuses[] = 'menunggu_verifikasi_ppk';
            }
            if ($user?->hasRole('bendahara')) {
                $spjStatuses[] = 'menunggu_verifikasi_bendahara';
            }
        }

        $spjQuery = ($spjEnabled && ! empty($spjStatuses))
            ? PengajuanSpj::query()->whereIn('status', array_unique($spjStatuses))
            : null;

        $canSeeSuratTugas = $stEnabled && $user !== null && ($user->canSignSuratTugas() || $user->isKepalaBidang());
        $stQuery = ($stEnabled && ($canSeeSuratTugas || $user))
            ? SuratTugas::query()
                ->whereIn('status', ['diajukan', 'menunggu'])
                ->when(
                    ! ($user?->hasAnyRole(['super_admin', 'admin', 'pa']) ?? false) && $user,
                    fn ($q) => $q->where(function ($sub) use ($user): void {
                        $sub->where('penandatangan_id', $user->id);
                        if ($user->canSignSuratTugas() || $user->isKepalaBidang()) {
                            $sub->orWhereNull('penandatangan_id');
                        }
                    })
                )
            : null;

        $izinCount = $izinQuery ? (clone $izinQuery)->count() : 0;
        $lhkCount = $lhkQuery ? (clone $lhkQuery)->count() : 0;
        $spjCount = $spjQuery ? (clone $spjQuery)->count() : 0;
        $stCount = $stQuery ? (clone $stQuery)->count() : 0;

        if (! $this->hasExplicitTab && ! request()->query('tab') && $this->tab === 'izin' && $izinCount === 0) {
            if ($lhkCount > 0) {
                $this->tab = 'lhk';
            } elseif ($spjCount > 0) {
                $this->tab = 'spj';
            } elseif ($stCount > 0) {
                $this->tab = 'surat_tugas';
            }
        }

        $izinList = $izinQuery
            ? $izinQuery->with(['user.bidang:id,nama', 'jenisIzin'])->latest()->limit(25)->get()
            : collect();

        $lhkList = $lhkQuery
            ? $lhkQuery->with(['lhk.user', 'aktivitas'])->latest()->limit(25)->get()
            : collect();

        $spjList = $spjQuery
            ? $spjQuery->with(['user', 'bidang'])->latest()->limit(25)->get()
            : collect();

        $suratTugasList = $stQuery
            ? $stQuery->with(['creator', 'penandatangan', 'pegawais'])->latest()->limit(25)->get()
            : collect();

        return view('livewire.mobile.persetujuan', [
            'izinList' => $izinList,
            'izinCount' => $izinCount,
            'recentIzinList' => $izinEnabled
                ? PengajuanIzin::with(['user.bidang:id,nama', 'jenisIzin'])
                    ->whereIn('status', ['disetujui', 'ditolak', 'tidak_disetujui', 'dikembalikan'])
                    ->when(! $user?->hasAnyRole(['super_admin', 'superadmin', 'admin', 'pa']) && $user?->bidang_id, fn ($q) => $q->whereHas('user', fn ($u) => $u->where('bidang_id', $user->bidang_id)))
                    ->latest('updated_at')
                    ->limit(20)
                    ->get()
                : collect(),
            'lhkList' => $lhkList,
            'lhkCount' => $lhkCount,
            'recentLhkList' => $lhkEnabled
                ? LhkPekerjaan::with('lhk.user.bidang:id,nama')
                    ->whereIn('status_verifikasi', ['disetujui', 'ditolak'])
                    ->when(! $user?->hasAnyRole(['super_admin', 'superadmin', 'admin', 'pa']) && $user?->bidang_id, fn ($q) => $q->whereHas('lhk.user', fn ($u) => $u->where('bidang_id', $user->bidang_id)))
                    ->latest('updated_at')
                    ->limit(20)
                    ->get()
                : collect(),
            'spjList' => $spjList,
            'spjCount' => $spjCount,
            'recentSpjList' => $spjEnabled
                ? PengajuanSpj::with('user:id,name')
                    ->whereIn('status', ['disetujui', 'revisi', 'ditolak'])
                    ->whereDate('updated_at', today())
                    ->latest('updated_at')
                    ->limit(5)
                    ->get()
                : collect(),
            'suratTugasList' => $suratTugasList,
            'stCount' => $stCount,
            'recentSuratTugasList' => $stEnabled
                ? SuratTugas::whereIn('status', ['terbit', 'koreksi'])
                    ->whereDate('updated_at', today())
                    ->latest('updated_at')
                    ->limit(5)
                    ->get()
                : collect(),
            'izinEnabled' => $izinEnabled,
            'lhkEnabled' => $lhkEnabled,
            'spjEnabled' => $spjEnabled,
            'stEnabled' => $stEnabled,
            'wfhApprovals' => $wfhApprovals,
        ]);
    }

    private function requireCatatan(string $catatan, string $label = 'Catatan / alasan'): ?string
    {
        $trimmed = trim($catatan);
        if (mb_strlen($trimmed) < 3) {
            $this->dispatch('persetujuan-toast', [
                'type' => 'error',
                'title' => "{$label} Wajib Diisi",
                'message' => "Tuliskan {$label} minimal 3 karakter.",
            ]);
            return null;
        }

        return $trimmed;
    }
}

