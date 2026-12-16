<?php

namespace App\Livewire\Mobile;

use App\Filament\Pages\JadwalWfhPage;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.mobile')]
class JadwalWfh extends Component
{
    public string $activeTab = 'semua';

    public function mount(): void
    {
        if (! $this->canManage()) {
            abort(403, 'Akses ditolak.');
        }
    }

    public function canManage(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user !== null && $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_kepegawaian', 'pengelola_absensi']);
    }

    public function setGroup(int $userId, ?string $group): void
    {
        if (! $this->canManage()) {
            return;
        }

        $user = User::find($userId);
        if (! $user || $user->isPejabatEselon()) {
            return;
        }

        $user->update(['wfh_group' => in_array($group, ['A', 'B'], true) ? $group : null]);
    }

    public function rotate(): void
    {
        if (! $this->canManage()) {
            return;
        }

        $count = JadwalWfhPage::rotateGroups();
        $this->dispatch('notify', [
            'type' => 'success',
            'title' => 'Rotasi Berhasil',
            'message' => "{$count} pegawai dirotasi (A ↔ B).",
        ]);
    }

    public function splitEvenly(): void
    {
        if (! $this->canManage()) {
            return;
        }

        $count = JadwalWfhPage::splitEvenly();
        $this->dispatch('notify', [
            'type' => 'success',
            'title' => 'Bagi Rata Berhasil',
            'message' => "{$count} pegawai dibagi 50:50 ke Grup A & B.",
        ]);
    }

    public function submitApproval(): void
    {
        if (! $this->canManage()) {
            return;
        }

        JadwalWfhPage::submitForApproval();
        $this->dispatch('notify', [
            'type' => 'success',
            'title' => 'Terkirim ke Kepala Dinas',
            'message' => 'Pengajuan Jadwal WFH menunggu persetujuan Kepala Dinas di menu Persetujuan.',
        ]);
    }

    public function render()
    {
        $all = JadwalWfhPage::getEligiblePegawais();
        $info = JadwalWfhPage::getActiveFridayInfo();

        $pegawais = $all
            ->when($this->activeTab === 'wfh', fn ($c) => $c->where('wfh_group', $info['wfh_group']))
            ->when($this->activeTab === 'wfo', fn ($c) => $c->where('wfh_group', $info['wfo_group']))
            ->when($this->activeTab === 'A', fn ($c) => $c->where('wfh_group', 'A'))
            ->when($this->activeTab === 'B', fn ($c) => $c->where('wfh_group', 'B'))
            ->when($this->activeTab === 'kosong', fn ($c) => $c->whereNull('wfh_group'))
            ->values();

        $approval = \App\Models\JadwalWfhApproval::whereDate('tanggal_jumat', $info['tanggal_date'])->first(['status', 'catatan']);

        return view('livewire.mobile.jadwal-wfh', [
            'pegawais' => $pegawais,
            'info' => $info,
            'approvalStatus' => $approval?->status,
            'approvalCatatan' => $approval?->catatan,
            'counts' => [
                'semua' => $all->count(),
                'wfh' => $all->where('wfh_group', $info['wfh_group'])->count(),
                'wfo' => $all->where('wfh_group', $info['wfo_group'])->count(),
                'A' => $all->where('wfh_group', 'A')->count(),
                'B' => $all->where('wfh_group', 'B')->count(),
                'kosong' => $all->whereNull('wfh_group')->count(),
            ],
        ]);
    }
}
