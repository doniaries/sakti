<?php

namespace App\Livewire\Mobile;

use App\Models\Bidang;
use App\Models\Jabatan;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.mobile')]
#[Title('Data Pegawai - SAKTI Mobile')]
class Pegawai extends Component
{
    public string $search = '';
    public string $bidangFilter = '';
    public int $perPage = 25;

    public bool $showFormModal = false;
    public ?int $editingId = null;
    public string $name = '';
    public string $nip = '';
    public string $email = '';
    public string $jabatan_id = '';
    public string $bidang_id = '';
    public string $atasan_id = '';
    public string $status_kerja = 'wfo';
    public bool $aktif = true;
    public string $role = '';
    public string $password = '';

    public bool $showAbsenCepatModal = false;
    public ?int $absenUserId = null;
    public string $absenUserName = '';
    public string $absenTanggal = '';
    public string $absenJamMasuk = '07:25';
    public string $absenJamPulang = '16:05';
    public string $absenTipe = 'masuk';
    public string $absenStatus = 'hadir';

    public function openAbsenCepat(int $userId, string $userName): void
    {
        abort_unless($this->canQuickAbsen(), 403);
        if (! $this->canManage() && $this->isAjudan(Auth::user())) {
            $target = User::with('jabatan:id,nama')->findOrFail($userId);
            abort_unless($this->isKepalaDinas($target), 403);
        }
        $this->absenUserId = $userId;
        $this->absenUserName = $userName;
        $this->absenTanggal = now()->format('Y-m-d');
        $this->absenTipe = 'masuk';
        $this->absenJamMasuk = '07:25';
        $this->absenJamPulang = '16:05';
        $this->absenStatus = 'hadir';
        $this->showAbsenCepatModal = true;
    }

    public function saveAbsenCepat(): void
    {
        abort_unless($this->canQuickAbsen(), 403);
        if (! $this->absenUserId || $this->absenTanggal === '') {
            return;
        }

        $payload = [
            'status' => $this->absenStatus ?: 'hadir',
            'keterangan' => 'Absen Cepat Pimpinan',
        ];

        if ($this->absenTipe === 'pulang') {
            $payload['jam_pulang'] = $this->absenJamPulang ?: null;
        } else {
            $payload['jam_masuk'] = $this->absenJamMasuk ?: null;
        }

        \App\Models\AbsensiHarian::updateOrCreate(
            ['user_id' => $this->absenUserId, 'tanggal' => $this->absenTanggal],
            $payload
        );

        $this->showAbsenCepatModal = false;
        $this->dispatch('notify', [
            'type' => 'success',
            'title' => 'Absen Tersimpan',
            'message' => "Absensi {$this->absenUserName} tanggal {$this->absenTanggal} berhasil diperbarui.",
        ]);
    }

    public function updateQuickRole(int $userId, string $roleName): void
    {
        /** @var User|null $currentUser */
        $currentUser = Auth::user();
        abort_unless($currentUser?->hasAnyRole(['super_admin', 'superadmin', 'admin']) ?? false, 403);

        $roleExists = \Spatie\Permission\Models\Role::query()->where('name', $roleName)->exists();
        if (! $roleExists) {
            return;
        }

        $target = User::findOrFail($userId);
        $target->syncRoles([$roleName]);

        $this->dispatch('notify', [
            'type' => 'success',
            'title' => 'Role Diperbarui',
            'message' => "Role {$target->name} diubah menjadi {$roleName}.",
        ]);
    }

    public function updateSisaCuti(int $userId, int $value): void
    {
        /** @var User|null $currentUser */
        $currentUser = Auth::user();
        abort_unless($currentUser?->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_kepegawaian', 'pengelola_absensi']) ?? false, 403);

        $val = max(0, min(36, $value));
        $target = User::findOrFail($userId);
        $target->update(['kuota_cuti' => $val]);

        $this->dispatch('notify', [
            'type' => 'success',
            'title' => 'Kuota Cuti Diperbarui',
            'message' => "Kuota cuti {$target->name} diubah menjadi {$val} hari kerja.",
        ]);
    }

    public function updateTugasTambahan(int $userId, string $value): void
    {
        abort_unless($this->canManage(), 403);
        $target = User::findOrFail($userId);
        $enum = \App\Enums\JabatanTimKreatif::tryFrom(trim($value));
        $target->update(['jabatan_tim_kreatif' => $enum?->value]);

        $this->dispatch('notify', [
            'type' => 'success',
            'title' => 'Tugas Tambahan Diperbarui',
            'message' => "Tugas tambahan {$target->name} berhasil disimpan.",
        ]);
    }

    public function resetPerangkat(int $userId): void
    {
        abort_unless($this->canManage(), 403);
        $target = User::findOrFail($userId);
        $target->resetDeviceBinding();

        $this->dispatch('notify', [
            'type' => 'success',
            'title' => 'Perangkat Direset',
            'message' => "Ikatan perangkat {$target->name} berhasil direset.",
        ]);
    }

    public function loadMore(): void
    {
        $this->perPage += 25;
    }

    private function canManage(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user?->hasAnyRole(['super_admin', 'superadmin', 'admin_kepegawaian']) ?? false;
    }

    private function canQuickAbsen(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $this->canManage()
            || ($user?->hasAnyRole(['admin', 'pengelola_absensi']) ?? false)
            || $this->isAjudan($user);
    }

    private function isAjudan(?User $user): bool
    {
        return $user?->isAjudan() ?? false;
    }

    private function isKepalaDinas(User $target): bool
    {
        return $target->hasRole('pa')
            || str_contains(strtolower((string) ($target->jabatan?->nama ?? '')), 'kepala dinas');
    }

    public function openCreate(): void
    {
        abort_unless($this->canManage(), 403);

        $this->resetValidation();
        $this->editingId = null;
        $this->name = '';
        $this->nip = '';
        $this->email = '';
        $this->jabatan_id = '';
        $this->bidang_id = '';
        $this->atasan_id = '';
        $this->status_kerja = 'wfo';
        $this->aktif = true;
        $this->password = '';
        $this->showFormModal = true;
    }

    public function openEdit(int $id): void
    {
        abort_unless($this->canManage(), 403);

        $pegawai = User::query()->findOrFail($id);

        $this->resetValidation();
        $this->editingId = $pegawai->id;
        $this->name = (string) $pegawai->name;
        $this->nip = (string) ($pegawai->nip ?? '');
        $this->email = (string) $pegawai->email;
        $this->jabatan_id = $pegawai->jabatan_id ? (string) $pegawai->jabatan_id : '';
        $this->bidang_id = $pegawai->bidang_id ? (string) $pegawai->bidang_id : '';
        $this->atasan_id = $pegawai->atasan_id ? (string) $pegawai->atasan_id : '';
        $this->status_kerja = (string) ($pegawai->status_kerja ?? 'wfo');
        $this->aktif = (bool) $pegawai->aktif;
        $this->role = (string) ($pegawai->roles()->first()?->name ?? '');
        $this->password = '';
        $this->showFormModal = true;
    }

    public function savePegawai(): void
    {
        abort_unless($this->canManage(), 403);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'nip' => ['nullable', 'string', 'max:50'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($this->editingId),
            ],
            'jabatan_id' => ['nullable', 'integer', 'exists:jabatans,id'],
            'bidang_id' => ['nullable', 'integer', 'exists:bidangs,id'],
            'atasan_id' => ['nullable', 'integer', 'exists:users,id'],
            'status_kerja' => ['required', 'in:wfo,wfh'],
            'aktif' => ['boolean'],
            'password' => [$this->editingId ? 'nullable' : 'required', 'string', 'min:6'],
        ]);

        $payload = [
            'name' => trim($validated['name']),
            'nip' => filled($validated['nip']) ? trim((string) $validated['nip']) : null,
            'email' => strtolower(trim($validated['email'])),
            'jabatan_id' => $validated['jabatan_id'] ?: null,
            'bidang_id' => $validated['bidang_id'] ?: null,
            'atasan_id' => $validated['atasan_id'] ?: null,
            'status_kerja' => $validated['status_kerja'],
            'aktif' => (bool) $validated['aktif'],
        ];

        if (filled($validated['password'] ?? null)) {
            $payload['password'] = Hash::make((string) $validated['password']);
        }

        if ($this->editingId) {
            $targetUser = User::query()->findOrFail($this->editingId);
            $targetUser->update($payload);
            $title = 'Data Pegawai Diperbarui';
            $message = 'Perubahan data utama pegawai berhasil disimpan.';
        } else {
            $targetUser = User::query()->create($payload);
            $title = 'Pegawai Ditambahkan';
            $message = 'Pegawai baru berhasil ditambahkan.';
        }

        /** @var \App\Models\User|null $authUser */
        $authUser = Auth::user();
        if ($authUser?->hasAnyRole(['super_admin', 'admin']) && filled($this->role)) {
            $targetUser->syncRoles([$this->role]);
        }

        Cache::forget('mobile.agenda.pegawais_aktif');
        Cache::forget('mobile_pegawai_bidang_counts');
        Cache::forget('mobile_pegawai_total_aktif');
        $this->showFormModal = false;
        $this->dispatch('notify', type: 'success', title: $title, message: $message);
    }

    public function render()
    {
        /** @var User|null $user */
        $user = Auth::user();
        $canManage = $this->canManage();
        $canQuickAbsen = $this->canQuickAbsen();

        $bidangs = \Illuminate\Support\Facades\Cache::remember('mobile_pegawai_bidang_counts', 60, function () {
            return Bidang::query()
                ->withCount(['users' => fn ($q) => $q->bukanSuperAdmin()->where('aktif', true)])
                ->orderBy('nama')
                ->get(['id', 'nama']);
        });

        $totalAktif = \Illuminate\Support\Facades\Cache::remember('mobile_pegawai_total_aktif', 60, function () {
            return User::query()->bukanSuperAdmin()->where('aktif', true)->count();
        });

        $isSuperAdmin = $user?->hasAnyRole(['super_admin', 'superadmin']) ?? false;
        $atasanStrukturalCount = User::query()->atasanStruktural()->count();
        $superadminCount = $isSuperAdmin
            ? User::query()->whereHas('roles', fn ($r) => $r->whereIn('name', ['super_admin', 'superadmin']))->count()
            : 0;

        $baseQuery = User::query()
            ->when($isSuperAdmin && $this->bidangFilter === 'role_superadmin',
                fn ($q) => $q->whereHas('roles', fn ($r) => $r->whereIn('name', ['super_admin', 'superadmin'])),
                fn ($q) => $this->bidangFilter === 'atasan_struktural' ? $q->atasanStruktural() : $q->bukanSuperAdmin()
            )
            ->with(['jabatan:id,nama', 'bidang:id,nama', 'atasan:id,name', 'roles:id,name'])
            ->when(! $canManage, fn ($q) => $q->where('aktif', true))
            ->when($this->bidangFilter !== '' && ! in_array($this->bidangFilter, ['role_superadmin', 'atasan_struktural'], true), fn ($q) => $q->where('bidang_id', (int) $this->bidangFilter))
            ->when(trim($this->search) !== '', function ($q) {
                $term = '%' . trim($this->search) . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('name', 'like', $term)
                        ->orWhere('nip', 'like', $term)
                        ->orWhereHas('jabatan', fn ($j) => $j->where('nama', 'like', $term));
                });
            });

        $totalFiltered = (clone $baseQuery)->count();

        $columns = [
            'id',
            'name',
            'gelar_depan',
            'gelar_belakang',
            'nip',
            'avatar_url',
            'email',
            'no_hp',
            'jabatan_id',
            'bidang_id',
            'atasan_id',
            'status_kerja',
            'jabatan_tim_kreatif',
            'anggaran_role',
            'is_pengelola_aset',
            'aktif',
        ];

        $pegawais = (clone $baseQuery)
            ->orderBy('id')
            ->limit($this->perPage)
            ->get($columns);

        return view('livewire.mobile.pegawai', [
            'pegawais' => $pegawais,
            'totalFiltered' => $totalFiltered,
            'hasMore' => $totalFiltered > $pegawais->count(),
            'bidangs' => $bidangs,
            'totalAktif' => $totalAktif,
            'canManage' => $canManage,
            'canQuickAbsen' => $canQuickAbsen,
            'canChangeRole' => $canChangeRole = ($user?->hasAnyRole(['super_admin', 'superadmin', 'admin']) ?? false),
            'canEditCuti' => $user?->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_kepegawaian', 'pengelola_absensi']) ?? false,
            'roles' => (($canManage && $this->showFormModal) || $canChangeRole)
                ? \Spatie\Permission\Models\Role::query()
                    ->whereIn('name', ['super_admin', 'admin', 'pa', 'kepala_dinas', 'sekretaris', 'kabid', 'pegawai'])
                    ->orderBy('name')
                    ->pluck('name')
                    ->mapWithKeys(fn (string $r): array => [$r => match ($r) {
                        'super_admin' => 'Super Admin',
                        'admin' => 'Admin',
                        'pa' => 'Kepala Dinas (PA)',
                        'kepala_dinas' => 'Kepala Dinas',
                        'sekretaris' => 'Sekretaris',
                        'kabid' => 'Kepala Bidang',
                        'pegawai' => 'Pegawai',
                        default => ucwords(str_replace('_', ' ', $r)),
                    }])
                    ->all()
                : [],
            'jabatans' => ($canManage && $this->showFormModal) ? Jabatan::query()->orderBy('nama')->get(['id', 'nama']) : collect(),
            'atasans' => ($canManage && $this->showFormModal) ? User::query()->atasanStruktural()->orderBy('name')->get(['id', 'name']) : collect(),
            'isSuperAdmin' => $isSuperAdmin,
            'superadminCount' => $superadminCount,
            'atasanStrukturalCount' => $atasanStrukturalCount,
        ]);
    }
}
