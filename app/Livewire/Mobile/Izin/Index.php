<?php

namespace App\Livewire\Mobile\Izin;

use App\Models\PengajuanIzin;
use App\Models\User;
use App\Services\CutiWorkflowService;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.mobile')]
#[Title('Pengajuan Izin & Cuti - Absensi LHK Mobile')]
class Index extends Component
{
    public string $activeTab = 'saya'; // 'saya' atau 'verifikasi'
    public string $statusFilter = 'semua'; // 'semua', 'menunggu', 'disetujui', 'ditolak'

    public ?PengajuanIzin $selectedPengajuan = null;
    public bool $showDetailModal = false;

    public string $catatanAksi = '';
    public ?int $targetAksiId = null;
    public string $tipeAksi = ''; // 'pertimbangan' | 'pybmc' | 'setujui' | 'tolak'
    public string $pilihanBkn = 'disetujui'; // 'disetujui' | 'perubahan' | 'ditangguhkan' | 'tidak_disetujui'
    public bool $showKonfirmasiModal = false;

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
        $this->statusFilter = 'semua';
    }

    public function setFilter(string $status): void
    {
        $this->statusFilter = $status;
    }

    public function bukaDetail(int $id): void
    {
        $this->selectedPengajuan = PengajuanIzin::with(['jenisIzin', 'user.jabatan', 'approver', 'atasanLangsung', 'pybmc'])->find($id);
        $this->showDetailModal = true;
    }

    public function tutupDetail(): void
    {
        $this->showDetailModal = false;
        $this->selectedPengajuan = null;
    }

    public function bukaModalAksi(int $id, string $tipe): void
    {
        $this->targetAksiId = $id;
        $this->tipeAksi = $tipe;
        $this->pilihanBkn = $tipe === 'tolak' ? 'tidak_disetujui' : 'disetujui';
        $this->catatanAksi = '';
        $this->showKonfirmasiModal = true;
    }

    public function tutupModalAksi(): void
    {
        $this->showKonfirmasiModal = false;
        $this->targetAksiId = null;
        $this->tipeAksi = '';
        $this->pilihanBkn = 'disetujui';
        $this->catatanAksi = '';
        $this->resetErrorBag();
    }

    public function eksekusiAksi(): void
    {
        if (! $this->targetAksiId || ! in_array($this->tipeAksi, ['pertimbangan', 'pybmc', 'setujui', 'tolak'], true)) {
            return;
        }

        /** @var User $currentUser */
        $currentUser = Auth::user();

        $pengajuan = PengajuanIzin::with(['jenisIzin', 'user'])->find($this->targetAksiId);
        if (! $pengajuan) {
            $this->tutupModalAksi();
            $this->tutupDetail();
            return;
        }

        try {
            $pilihan = match ($this->tipeAksi) {
                'setujui' => 'disetujui',
                'tolak' => 'tidak_disetujui',
                default => $this->pilihanBkn,
            };

            $isPybmcStage = $this->tipeAksi === 'pybmc'
                || in_array($pengajuan->status, ['menunggu_keputusan_pybmc', 'menunggu_kadis'], true);

            if ($isPybmcStage) {
                CutiWorkflowService::berikanKeputusanPybmc($pengajuan, $currentUser, $pilihan, $this->catatanAksi);
                $judul = 'Keputusan PyBMC Disimpan';
            } else {
                CutiWorkflowService::berikanPertimbanganAtasan($pengajuan, $currentUser, $pilihan, $this->catatanAksi);
                $judul = 'Pertimbangan Atasan Disimpan';
            }

            $this->tutupModalAksi();
            $this->tutupDetail();

            $this->dispatch('notify', [
                'type' => 'success',
                'title' => $judul,
                'message' => "Pengajuan {$pengajuan->user?->name} berhasil diproses.",
            ]);
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->first() ?? 'Validasi gagal.';
            $this->addError('catatanAksi', $msg);
        }
    }

    public function batalkanPengajuan(int $id): void
    {
        $pengajuan = PengajuanIzin::where('user_id', Auth::id())->where('id', $id)->first();
        if (! $pengajuan) {
            return;
        }

        // Aturan Keras: Data yang sudah diproses atau disetujui TIDAK BISA DIHAPUS
        if (! in_array($pengajuan->status, ['draft', 'diajukan', 'menunggu', 'menunggu_pertimbangan_atasan'], true)) {
            $this->dispatch('notify', [
                'type' => 'error',
                'title' => 'Tidak Dapat Dihapus',
                'message' => 'Pengajuan yang sudah diproses atau disetujui tidak dapat dihapus kembali.',
            ]);
            return;
        }

        $user = $pengajuan->user;
        $jenisNama = $pengajuan->jenisIzin?->nama ?? 'Izin';
        $pengajuanId = $pengajuan->id;

        $pengajuan->delete();

        try {
            if ($user?->atasan) {
                \App\Services\PushNotificationService::sendFcmToUsers(
                    collect([$user->atasan]),
                    "Pengajuan Izin Dibatalkan: {$user->name}",
                    "Pegawai {$user->name} membatalkan pengajuan {$jenisNama}.",
                    ['type' => 'persetujuan', 'id' => (string) $pengajuanId, 'url' => '/mobile/persetujuan']
                );
            }
        } catch (\Throwable $e) {
            // Abaikan jika notifikasi gagal dikirim
        }

        $this->dispatch('notify', [
            'type' => 'success',
            'title' => 'Pengajuan Dibatalkan',
            'message' => 'Pengajuan izin telah berhasil dibatalkan dan dihapus.',
        ]);
    }

    public function render()
    {
        /** @var User $user */
        $user = Auth::user();

        // Tentukan apakah user merupakan pimpinan / atasan / PyBMC
        $isPybmc = $user->hasAnyRole(['super_admin', 'admin', 'pa'])
            || CutiWorkflowService::resolvePybmc()['user']?->id === $user->id
            || CutiWorkflowService::isKabidMemilikiDelegasiPybmc($user);
        $isPimpinan = $user->bawahan()->exists() || $isPybmc;

        // Hitung pengajuan bawahan yang menunggu
        $bawahanIds = $user->bawahan()->pluck('id')->toArray();
        $queryMenungguBawahan = PengajuanIzin::whereIn('status', [
            'menunggu',
            'menunggu_pertimbangan_atasan',
            'menunggu_keputusan_pybmc',
            'menunggu_kadis',
        ]);

        if (! $isPybmc) {
            $queryMenungguBawahan->whereIn('user_id', $bawahanIds)
                ->whereIn('status', ['menunggu', 'menunggu_pertimbangan_atasan']);
        }
        $countMenungguBawahan = $queryMenungguBawahan->count();

        // Query berdasarkan Tab Aktif
        if ($this->activeTab === 'verifikasi' && $isPimpinan) {
            $query = PengajuanIzin::with(['jenisIzin', 'user.jabatan', 'user.bidang.kepala', 'user.atasan', 'approver', 'atasanLangsung.bidang', 'pybmc'])
                ->latest('created_at');

            if (! $isPybmc) {
                $query->whereIn('user_id', $bawahanIds);
            }
        } elseif ($this->activeTab === 'semua_pegawai') {
            $query = PengajuanIzin::with(['jenisIzin', 'user.jabatan', 'user.bidang.kepala', 'user.atasan', 'approver', 'atasanLangsung.bidang', 'pybmc'])
                ->where('status', 'disetujui')
                ->latest('tanggal_mulai');
        } else {
            $query = PengajuanIzin::with(['jenisIzin', 'user.jabatan', 'user.bidang.kepala', 'user.atasan', 'approver', 'atasanLangsung.bidang', 'pybmc'])
                ->where('user_id', $user->id)
                ->latest('tanggal_mulai');
        }

        if ($this->statusFilter === 'menunggu') {
            $query->whereIn('status', [
                'diajukan',
                'menunggu',
                'menunggu_pertimbangan_atasan',
                'menunggu_keputusan_pybmc',
                'menunggu_kadis',
            ]);
        } elseif ($this->statusFilter === 'ditolak') {
            $query->whereIn('status', ['ditolak', 'tidak_disetujui']);
        } elseif ($this->statusFilter !== 'semua') {
            $query->where('status', $this->statusFilter);
        }

        $pengajuans = $query->get();

        return view('livewire.mobile.izin.index', [
            'pengajuans' => $pengajuans,
            'isPimpinan' => $isPimpinan,
            'countMenungguBawahan' => $countMenungguBawahan,
            'saldoCuti' => CutiWorkflowService::hitungSaldoCuti($user),
        ]);
    }
}
