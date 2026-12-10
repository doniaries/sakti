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
                ->where('status', 'menunggu')
                ->when(! $isGlobalApprover, fn ($q) => $q->whereHas('user', fn ($u) => $u->where('atasan_id', $user->id)))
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
                ? ['diajukan', 'menunggu_verifikasi_pptk', 'menunggu_verifikasi_ppk', 'menunggu_persetujuan_pa', 'menunggu_verifikasi_bendahara']
                : array_values(array_unique(array_merge(
                    $user->hasRole('pptk') ? ['diajukan', 'menunggu_verifikasi_pptk'] : [],
                    $user->hasRole('ppk') ? ['menunggu_verifikasi_ppk'] : [],
                    $user->hasRole('pa') ? ['menunggu_persetujuan_pa'] : [],
                    $user->hasRole('bendahara') ? ['menunggu_verifikasi_bendahara'] : []
                )));

            if ($spjStatuses !== []) {
                $count += PengajuanSpj::query()->whereIn('status', $spjStatuses)->count();
            }
        }

        if (PengaturanAplikasi::isModuleEnabled('surat_tugas')) {
            $count += SuratTugas::query()
                ->whereIn('status', ['diajukan', 'menunggu'])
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
        $izin = PengajuanIzin::with('user')->find($id);
        if (! $izin || ! in_array($izin->status, ['menunggu', 'menunggu_kadis'], true)) {
            return;
        }

        /** @var \App\Models\User|null $approver */
        $approver = Auth::user();
        $isKadis = $approver?->hasAnyRole(['super_admin', 'superadmin', 'pa', 'kadis', 'kepala_dinas']) ?? false;

        if ($izin->status === 'menunggu' && ! $isKadis) {
            $izin->update([
                'status' => 'menunggu_kadis',
                'disetujui_oleh' => Auth::id(),
            ]);

            $kadisUsers = \App\Models\User::whereHas('roles', fn ($q) => $q->whereIn('name', ['pa', 'kadis', 'kepala_dinas']))->get();
            if ($kadisUsers->isNotEmpty()) {
                \App\Services\PushNotificationService::sendFcmToUsers(
                    $kadisUsers,
                    'Persetujuan Izin/Cuti Menunggu Kepala Dinas',
                    ($izin->user?->name ?? 'Pegawai') . ' telah disetujui atasan dan menunggu persetujuan Kepala Dinas.',
                    ['url' => route('mobile.persetujuan')]
                );
                foreach ($kadisUsers as $kadis) {
                    $kadis->sendWebPush(
                        'Persetujuan Izin/Cuti Menunggu Kepala Dinas',
                        ($izin->user?->name ?? 'Pegawai') . ' telah disetujui atasan dan menunggu persetujuan Kepala Dinas.',
                        route('mobile.persetujuan')
                    );
                }
            }

            $this->dispatch('persetujuan-toast', [
                'type' => 'success',
                'title' => 'Diteruskan ke Kepala Dinas',
                'message' => 'Persetujuan atasan berhasil, diteruskan ke Kepala Dinas untuk persetujuan akhir.',
            ]);

            return;
        }

        $izin->update([
            'status' => 'disetujui',
            'disetujui_oleh' => Auth::id(),
        ]);

        if ($izin->user) {
            $izin->user->sendWebPush('Izin / Cuti Disetujui', 'Pengajuan izin/cuti Anda telah disetujui dan tersinkron ke absensi.', route('mobile.izin.index'));
            \App\Services\PushNotificationService::sendFcmToUsers(
                [$izin->user],
                'Izin / Cuti Disetujui',
                'Pengajuan izin/cuti Anda telah disetujui dan tersinkron ke absensi.',
                ['url' => route('mobile.izin.index')]
            );
        }

        $this->dispatch('persetujuan-toast', [
            'type' => 'success',
            'title' => 'Izin Disetujui',
            'message' => 'Pengajuan izin disetujui dan otomatis tersinkron ke absensi.',
        ]);
    }

    public function rejectIzin(int $id, string $catatan = ''): void
    {
        $izin = PengajuanIzin::find($id);
        if (! $izin || ! in_array($izin->status, ['menunggu', 'menunggu_kadis'], true)) {
            return;
        }

        $catatanTrim = trim($catatan);
        $catatanFinal = $catatanTrim !== '' ? $catatanTrim : 'Ditolak melalui persetujuan cepat mobile.';

        $izin->update([
            'status' => 'ditolak',
            'disetujui_oleh' => Auth::id(),
            'catatan_atasan' => $catatanFinal,
        ]);

        $izin->user?->sendWebPush('Izin Ditolak', "Pengajuan izin Anda ditolak: {$catatanFinal}", route('mobile.dashboard'));

        $this->dispatch('persetujuan-toast', [
            'type' => 'warning',
            'title' => 'Izin Ditolak',
            'message' => 'Status pengajuan izin diperbarui menjadi ditolak.',
        ]);
    }

    public function resetIzinStatus(int $id, string $catatan = ''): void
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        $izin = PengajuanIzin::with('user:id,atasan_id')->find($id);
        if (! $izin || in_array($izin->status, ['menunggu', 'menunggu_kadis'], true)) {
            return;
        }

        $isAuthorized = $user && (
            $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_kepegawaian', 'pa', 'kadis', 'kepala_dinas'])
            || (int) $izin->user?->atasan_id === (int) $user->id
        );
        abort_unless($isAuthorized, 403);

        $izin->update([
            'status' => 'menunggu',
            'disetujui_oleh' => null,
            'disetujui_at' => null,
        ]);

        $catatanTrim = trim($catatan);
        $oleh = 'Dikembalikan oleh ' . ($user->name ?? 'Pimpinan');
        $pesan = $catatanTrim !== '' ? "{$catatanTrim} ({$oleh})" : $oleh;

        $izin->user?->sendWebPush(
            'Pengajuan Izin Dikembalikan',
            "Pengajuan izin Anda dikembalikan: {$pesan}",
            route('mobile.izin')
        );

        $this->dispatch('persetujuan-toast', [
            'type' => 'info',
            'title' => 'Status Diperbarui',
            'message' => 'Pengajuan dikembalikan ke status menunggu.',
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

        $pekerjaan = LhkPekerjaan::find($id);
        if (! $pekerjaan) {
            return;
        }

        $pekerjaan->update(['status_verifikasi' => 'disetujui']);

        $this->dispatch('persetujuan-toast', [
            'type' => 'success',
            'title' => 'LHK Disetujui',
            'message' => 'Kegiatan LHK pegawai telah diverifikasi.',
        ]);
    }

    public function rejectLhk(int $id): void
    {
        if (! Schema::hasColumn('lhk_pekerjaans', 'status_verifikasi')) {
            $this->dispatch('persetujuan-toast', [
                'type' => 'warning',
                'title' => 'Migrasi Diperlukan',
                'message' => 'Kolom status_verifikasi belum tersedia. Jalankan migrasi database terlebih dahulu.',
            ]);
            return;
        }

        $pekerjaan = LhkPekerjaan::find($id);
        if (! $pekerjaan) {
            return;
        }

        $pekerjaan->update(['status_verifikasi' => 'ditolak']);

        $this->dispatch('persetujuan-toast', [
            'type' => 'warning',
            'title' => 'LHK Ditolak',
            'message' => 'Kegiatan LHK ditandai ditolak.',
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

        $pekerjaan->update(['status_verifikasi' => 'pending']);

        $catatanTrim = trim($catatan);
        $oleh = 'Dikembalikan oleh ' . ($user->name ?? 'Pimpinan');
        $pesan = $catatanTrim !== '' ? "{$catatanTrim} ({$oleh})" : $oleh;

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
        $spj = PengajuanSpj::find($id);
        if (! $spj) {
            return;
        }

        $nextStatus = match ($spj->status) {
            'diajukan' => 'menunggu_realisasi',
            'menunggu_verifikasi_pptk' => 'menunggu_verifikasi_ppk',
            'menunggu_verifikasi_ppk' => 'menunggu_persetujuan_pa',
            'menunggu_persetujuan_pa' => 'menunggu_verifikasi_bendahara',
            'menunggu_verifikasi_bendahara' => 'disetujui',
            default => null,
        };

        if (! $nextStatus) {
            return;
        }

        $spj->update(['status' => $nextStatus]);

        $this->dispatch('persetujuan-toast', [
            'type' => 'success',
            'title' => 'SPJ Disetujui',
            'message' => "SPJ {$spj->nomor_pengajuan} dilanjutkan ke tahap berikutnya.",
        ]);
    }

    public function revisiSpj(int $id): void
    {
        $spj = PengajuanSpj::find($id);
        if (! $spj) {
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

        $spj->update([
            'status' => $revisiStatus,
            'catatan_revisi' => 'Perlu revisi (dikirim via persetujuan cepat mobile).',
        ]);

        $this->dispatch('persetujuan-toast', [
            'type' => 'warning',
            'title' => 'SPJ Dikembalikan',
            'message' => "SPJ {$spj->nomor_pengajuan} dikembalikan untuk revisi.",
        ]);

        $spj->user?->sendWebPush('SPJ Dikembalikan', "Pengajuan SPJ {$spj->nomor_pengajuan} dikembalikan untuk revisi.", route('mobile.dashboard'));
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

        $catatanTrim = trim($catatan);
        $oleh = 'Dikembalikan oleh ' . ($user->name ?? 'Pimpinan');
        $pesan = $catatanTrim !== '' ? "{$catatanTrim} ({$oleh})" : $oleh;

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

        if (! $suratTugas || $suratTugas->status !== 'draft') {
            return;
        }

        $canApprove = $user !== null && (
            $suratTugas->penandatangan_id === $user->id
            || $user->canSignSuratTugas()
            || $user->isKepalaBidang()
        );

        if (! $canApprove) {
            $this->dispatch('persetujuan-toast', [
                'type' => 'error',
                'title' => 'Akses Ditolak',
                'message' => 'Anda tidak memiliki wewenang menyetujui Surat Tugas ini.',
            ]);
            return;
        }

        $suratTugas->tandatanganiDiSakti($suratTugas->penandatangan_id ?: $user->id);

        $this->dispatch('persetujuan-toast', [
            'type' => 'success',
            'title' => 'Surat Tugas Diterbitkan',
            'message' => "Surat Tugas {$suratTugas->nomor_surat} berhasil disetujui & diterbitkan.",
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

        $catatanTrim = trim($catatan);
        $koreksiOleh = 'Dikembalikan oleh ' . ($user->name ?? 'Pimpinan');
        $catatanFinal = $catatanTrim !== '' ? "{$catatanTrim} ({$koreksiOleh})" : $koreksiOleh;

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
        $targets = \App\Filament\Pages\JadwalWfhPage::getEligiblePegawais()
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

    public function rejectJadwalWfh(int $id): void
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

        $approval->update(['status' => 'ditolak']);
        $this->dispatch('notify', [
            'type' => 'info',
            'title' => 'Jadwal WFH Ditolak',
            'message' => 'Pengajuan jadwal WFH ditolak.',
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

        $izinList = $izinEnabled
            ? PengajuanIzin::with(['user.bidang:id,nama', 'jenisIzin'])
                ->where('status', 'menunggu')
                ->when(! $isGlobalApprover && $user, fn ($q) => $q->whereHas('user', fn ($u) => $u->where('atasan_id', $user->id)))
                ->latest()
                ->limit(25)
                ->get()
            : collect();

        $hasStatusVerifikasi = $lhkEnabled && Schema::hasColumn('lhk_pekerjaans', 'status_verifikasi');
        $lhkList = $hasStatusVerifikasi
            ? LhkPekerjaan::with(['lhk.user', 'aktivitas'])
                ->where('status_verifikasi', 'menunggu')
                ->when(! $isGlobalApprover && $user, fn ($q) => $q->whereHas('lhk.user', fn ($u) => $u->where('atasan_id', $user->id)))
                ->latest()
                ->limit(25)
                ->get()
            : collect();

        $spjStatuses = [];
        if ($user?->hasRole('super_admin')) {
            $spjStatuses = ['diajukan', 'menunggu_verifikasi_pptk', 'menunggu_verifikasi_ppk', 'menunggu_persetujuan_pa', 'menunggu_verifikasi_bendahara'];
        } else {
            if ($user?->hasRole('pptk')) {
                $spjStatuses = array_merge($spjStatuses, ['diajukan', 'menunggu_verifikasi_pptk']);
            }
            if ($user?->hasRole('ppk')) {
                $spjStatuses[] = 'menunggu_verifikasi_ppk';
            }
            if ($user?->hasRole('pa')) {
                $spjStatuses[] = 'menunggu_persetujuan_pa';
            }
            if ($user?->hasRole('bendahara')) {
                $spjStatuses[] = 'menunggu_verifikasi_bendahara';
            }
        }

        $spjList = (! $spjEnabled || empty($spjStatuses))
            ? collect()
            : PengajuanSpj::with(['user', 'bidang'])
                ->whereIn('status', array_unique($spjStatuses))
                ->latest()
                ->limit(25)
                ->get();

        $canSeeSuratTugas = $stEnabled && $user !== null && ($user->canSignSuratTugas() || $user->isKepalaBidang());
        $suratTugasList = ($stEnabled && ($canSeeSuratTugas || $user))
            ? SuratTugas::with(['creator', 'penandatangan', 'pegawais'])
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
                ->latest()
                ->limit(25)
                ->get()
            : collect();

        if (! $this->hasExplicitTab && $this->tab === 'izin' && $izinList->isEmpty()) {
            if ($lhkList->isNotEmpty()) {
                $this->tab = 'lhk';
            } elseif ($spjList->isNotEmpty()) {
                $this->tab = 'spj';
            } elseif ($suratTugasList->isNotEmpty()) {
                $this->tab = 'surat_tugas';
            }
        }

        if (! request()->query('tab')) {
            if ($this->tab === 'izin' && $izinList->isEmpty()) {
                if ($suratTugasList->isNotEmpty()) {
                    $this->tab = 'surat_tugas';
                } elseif ($lhkList->isNotEmpty()) {
                    $this->tab = 'lhk';
                } elseif ($spjList->isNotEmpty()) {
                    $this->tab = 'spj';
                }
            }
        }

        return view('livewire.mobile.persetujuan', [
            'izinList' => $izinList,
            'recentIzinList' => $izinEnabled
                ? PengajuanIzin::with(['user.bidang:id,nama', 'jenisIzin'])
                    ->whereIn('status', ['disetujui', 'ditolak'])
                    ->when(! $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'pa']) && $user->bidang_id, fn ($q) => $q->whereHas('user', fn ($u) => $u->where('bidang_id', $user->bidang_id)))
                    ->latest('updated_at')
                    ->limit(20)
                    ->get()
                : collect(),
            'lhkList' => $lhkList,
            'recentLhkList' => $lhkEnabled
                ? LhkPekerjaan::with('lhk.user.bidang:id,nama')
                    ->whereIn('status_verifikasi', ['disetujui', 'ditolak'])
                    ->when(! $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'pa']) && $user->bidang_id, fn ($q) => $q->whereHas('lhk.user', fn ($u) => $u->where('bidang_id', $user->bidang_id)))
                    ->latest('updated_at')
                    ->limit(20)
                    ->get()
                : collect(),
            'spjList' => $spjList,
            'recentSpjList' => $spjEnabled
                ? PengajuanSpj::with('user:id,name')
                    ->whereIn('status', ['disetujui', 'revisi', 'ditolak'])
                    ->whereDate('updated_at', today())
                    ->latest('updated_at')
                    ->limit(5)
                    ->get()
                : collect(),
            'suratTugasList' => $suratTugasList,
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
}

