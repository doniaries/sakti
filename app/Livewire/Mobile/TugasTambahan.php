<?php

namespace App\Livewire\Mobile;

use App\Filament\Pages\TugasTambahanPage;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.mobile')]
class TugasTambahan extends Component
{
    public bool $showModal = false;

    public string $selectedTaskKey = '';

    public string $selectedTaskLabel = '';

    public string $selectedTaskDesc = '';

    /** @var array<int, int> */
    public array $selectedUserIds = [];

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

        return $user !== null && $user->hasAnyRole(['super_admin', 'superadmin', 'admin']);
    }

    public function openModal(string $taskKey): void
    {
        if (! $this->canManage()) {
            return;
        }

        $def = TugasTambahanPage::definitions()[$taskKey] ?? null;
        if (! $def) {
            return;
        }

        $this->selectedTaskKey = $taskKey;
        $this->selectedTaskLabel = $def['label'];
        $this->selectedTaskDesc = $taskKey === 'operator_keuangan_bidang'
            ? 'Pilih pegawai yang bertugas. Pastikan Atasan Langsung (atasan_id) pegawai tersebut mengarah ke JF yang diurusnya.'
            : $def['desc'];
        $this->selectedUserIds = array_map('intval', TugasTambahanPage::getAssignedUserIdsForKey($taskKey));
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
    }

    public function save(): void
    {
        if (! $this->canManage() || $this->selectedTaskKey === '') {
            return;
        }

        $def = TugasTambahanPage::syncTaskUsersForKey($this->selectedTaskKey, $this->selectedUserIds);
        $this->showModal = false;

        if ($def) {
            $this->dispatch('notify', [
                'type' => 'success',
                'title' => 'Berhasil',
                'message' => "Petugas {$def['label']} diperbarui.",
            ]);
        }
    }

    public function render()
    {
        $pegawais = User::query()
            ->bukanSuperAdmin()
            ->where('aktif', true)
            ->orderBy('id')
            ->get(['id', 'name', 'nip'])
            ->map(fn (User $u): array => [
                'id' => (int) $u->id,
                'name' => (string) $u->name,
                'nip' => (string) ($u->nip ?? '-'),
            ])
            ->values()
            ->all();

        return view('livewire.mobile.tugas-tambahan', [
            'tasks' => TugasTambahanPage::getTaskRecordsData(),
            'pegawais' => $pegawais,
        ]);
    }
}
