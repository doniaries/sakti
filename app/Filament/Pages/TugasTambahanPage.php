<?php

namespace App\Filament\Pages;

use App\Enums\AnggaranRole;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Role;

class TugasTambahanPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static string|\UnitEnum|null $navigationGroup = 'Kepegawaian';

    protected static ?string $navigationLabel = 'Tugas Tambahan';

    protected static ?string $title = 'Daftar Tugas Tambahan';

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.pages.tugas-tambahan-page';

    public static function canAccess(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user !== null && $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_kepegawaian']);
    }

    /**
     * @return array<string, array{key: string, label: string, desc: string, users: array<int, string>}>
     */
    public static function getTaskRecordsData(): array
    {
        $pegawais = User::query()
            ->bukanSuperAdmin()
            ->where('aktif', true)
            ->with('roles:id,name')
            ->orderBy('id')
            ->get(['id', 'name', 'anggaran_role', 'is_pengelola_aset']);

        $records = [];
        foreach (self::definitions() as $taskKey => $def) {
            $assigned = $pegawais->filter(fn(User $u): bool => self::userHasTaskStatic($u, $def))->values();
            $records[$taskKey] = [
                'key' => $taskKey,
                'label' => $def['label'],
                'desc' => $def['desc'],
                'users' => $assigned->pluck('name')->all(),
            ];
        }

        return $records;
    }

    /**
     * @return array<int, int>
     */
    public static function getAssignedUserIdsForKey(string $taskKey): array
    {
        $def = self::definitions()[$taskKey] ?? null;
        if (! $def) {
            return [];
        }

        return User::query()
            ->bukanSuperAdmin()
            ->where('aktif', true)
            ->with('roles:id,name')
            ->get(['id', 'anggaran_role', 'is_pengelola_aset'])
            ->filter(fn(User $u): bool => self::userHasTaskStatic($u, $def))
            ->pluck('id')
            ->all();
    }

    /**
     * @param  array<int, int>  $selectedIds
     */
    public static function syncTaskUsersForKey(string $taskKey, array $selectedIds): ?array
    {
        $def = self::definitions()[$taskKey] ?? null;
        if (! $def) {
            return null;
        }

        $selectedIds = array_values(array_unique(array_map('intval', $selectedIds)));

        if ($def['type'] === 'anggaran') {
            $roleEnum = AnggaranRole::tryFrom($def['key']);
            $spatieRole = strtolower($def['key']);
            Role::firstOrCreate(['name' => $spatieRole, 'guard_name' => 'web']);

            User::query()
                ->where('anggaran_role', $def['key'])
                ->whereKeyNot($selectedIds ?: [0])
                ->each(function (User $u) use ($spatieRole): void {
                    $u->update(['anggaran_role' => null]);
                    $u->removeRole($spatieRole);
                });

            if ($selectedIds !== []) {
                User::query()->whereKey($selectedIds)->each(function (User $u) use ($roleEnum, $spatieRole): void {
                    $u->update(['anggaran_role' => $roleEnum?->value]);
                    if (! $u->hasRole($spatieRole)) {
                        $u->assignRole($spatieRole);
                    }
                });
            }

            app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

            return $def;
        }

        $roleName = $def['key'];
        Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);

        $currentIds = self::getAssignedUserIdsForKey($taskKey);
        $toRemove = array_diff($currentIds, $selectedIds);
        $toAdd = array_diff($selectedIds, $currentIds);

        if ($toRemove !== []) {
            User::query()->whereKey($toRemove)->each(function (User $u) use ($def, $roleName): void {
                if ($def['type'] === 'aset') {
                    $u->update(['is_pengelola_aset' => false]);
                }
                $u->removeRole($roleName);
            });
        }

        if ($toAdd !== []) {
            User::query()->whereKey($toAdd)->each(function (User $u) use ($def, $roleName): void {
                if ($def['type'] === 'aset') {
                    $u->update(['is_pengelola_aset' => true]);
                }
                if (! $u->hasRole($roleName)) {
                    $u->assignRole($roleName);
                }
            });
        }

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        return $def;
    }

    /**
     * @param  array{label: string, desc: string, type: string, key: string}  $def
     */
    private static function userHasTaskStatic(User $user, array $def): bool
    {
        if ($def['type'] === 'anggaran') {
            $val = $user->anggaran_role instanceof \BackedEnum ? $user->anggaran_role->value : $user->anggaran_role;

            return strtoupper((string) $val) === $def['key'];
        }

        if ($def['type'] === 'aset') {
            return (bool) $user->is_pengelola_aset || $user->hasRole('pengelola_aset');
        }

        return $user->hasRole($def['key']);
    }

    /**
     * @return array<string, array{label: string, desc: string, type: string, key: string}>
     */
    public static function definitions(): array
    {
        return [
            'pengelola_absensi' => [
                'label' => 'Pengelola Absensi',
                'desc' => 'Kelola data absensi, absen cepat pimpinan, rekap & titik lokasi.',
                'type' => 'role',
                'key' => 'pengelola_absensi',
            ],
            'pengelola_aset' => [
                'label' => 'Pengelola Aset (BMD)',
                'desc' => 'Kelola master barang, stok barang, dan inventaris BMD.',
                'type' => 'aset',
                'key' => 'pengelola_aset',
            ],
            'ajudan' => [
                'label' => 'Ajudan Kepala Dinas',
                'desc' => 'Absen cepat Kepala Dinas dan kelola agenda kegiatan Kepala Dinas.',
                'type' => 'role',
                'key' => 'ajudan',
            ],
            'admin_kepegawaian' => [
                'label' => 'Admin Kepegawaian (Kasubag Kepegawaian)',
                'desc' => 'Kelola master pegawai, bidang, jabatan, cuti/izin, dan kepegawaian (Kasubag Kepegawaian).',
                'type' => 'role',
                'key' => 'admin_kepegawaian',
            ],
            'pembantu_bendahara' => [
                'label' => 'Pembantu Bendahara',
                'desc' => 'Akses SPJ seluruh bidang tanpa verifikasi/uji kas Bendahara.',
                'type' => 'role',
                'key' => 'pembantu_bendahara',
            ],
            'operator_keuangan_bidang' => [
                'label' => 'Operator Keuangan Bidang',
                'desc' => 'Mengurus SPJ khusus untuk JF atasannya masing-masing.',
                'type' => 'role',
                'key' => 'operator_keuangan_bidang',
            ],
            'PA' => [
                'label' => 'PA (Pengguna Anggaran)',
                'desc' => 'Persetujuan akhir SPJ & pengawasan seluruh bidang.',
                'type' => 'anggaran',
                'key' => 'PA',
            ],
            'PPK' => [
                'label' => 'PPK (Pejabat Pembuat Komitmen)',
                'desc' => 'Verifikasi SPJ & pengawasan seluruh bidang.',
                'type' => 'anggaran',
                'key' => 'PPK',
            ],
            'PPTK' => [
                'label' => 'PPTK (Pejabat Pelaksana Teknis Kegiatan)',
                'desc' => 'Verifikasi & kelola SPJ di bidangnya.',
                'type' => 'anggaran',
                'key' => 'PPTK',
            ],
            'BENDAHARA' => [
                'label' => 'Bendahara Pengeluaran',
                'desc' => 'Uji kas & pencairan SPJ seluruh bidang.',
                'type' => 'anggaran',
                'key' => 'BENDAHARA',
            ],
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn(): array => $this->getTaskRecords())
            ->paginated(false)
            ->columns([
                TextColumn::make('label')
                    ->label('Tugas Tambahan')
                    ->weight('semibold')
                    ->description(fn(array $record): string => $record['desc']),
                TextColumn::make('users')
                    ->label('Petugas Saat Ini')
                    ->badge()
                    ->color('info')
                    ->placeholder('Belum ada petugas')
                    ->wrap(),
            ])
            ->recordActions([
                Action::make('atur_petugas')
                    ->label('Atur Pegawai')
                    ->icon('heroicon-m-user-plus')
                    ->color('primary')
                    ->modalHeading(fn(array $record): string => 'Atur Pegawai: ' . $record['label'])
                    ->modalDescription(fn(array $record): string => $record['key'] === 'operator_keuangan_bidang'
                        ? 'Pilih pegawai yang bertugas. Pastikan Atasan Langsung (atasan_id) pegawai tersebut mengarah ke JF yang diurusnya.'
                        : 'Pilih satu atau beberapa pegawai yang memegang tugas tambahan ini.')
                    ->fillForm(function (array $record): array {
                        $def = self::definitions()[$record['key']] ?? null;

                        return ['user_ids' => $def ? $this->getAssignedUserIds($def) : []];
                    })
                    ->schema([
                        Select::make('user_ids')
                            ->label('Pegawai Pemegang Tugas')
                            ->multiple()
                            ->searchable()
                            ->options(fn(): array => User::query()
                                ->bukanSuperAdmin()
                                ->where('aktif', true)
                                ->orderBy('id')
                                ->pluck('name', 'id')
                                ->all()),
                    ])
                    ->action(function (array $record, array $data): void {
                        $def = self::definitions()[$record['key']] ?? null;
                        if (! $def) {
                            return;
                        }

                        $selectedIds = array_map('intval', (array) ($data['user_ids'] ?? []));
                        $this->syncTaskUsers($def, $selectedIds);
                        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
                        $this->flushCachedTableRecords();

                        Notification::make()
                            ->title("Petugas {$def['label']} diperbarui")
                            ->success()
                            ->send();
                    }),
            ]);
    }

    /**
     * @return array<string, array{key: string, label: string, desc: string, users: array<int, string>}>
     */
    private function getTaskRecords(): array
    {
        $pegawais = User::query()
            ->bukanSuperAdmin()
            ->where('aktif', true)
            ->with('roles:id,name')
            ->orderBy('id')
            ->get(['id', 'name', 'anggaran_role', 'is_pengelola_aset']);

        $records = [];
        foreach (self::definitions() as $taskKey => $def) {
            $assigned = $pegawais->filter(fn(User $u): bool => $this->userHasTask($u, $def))->values();
            $records[$taskKey] = [
                'key' => $taskKey,
                'label' => $def['label'],
                'desc' => $def['desc'],
                'users' => $assigned->pluck('name')->all(),
            ];
        }

        return $records;
    }

    /**
     * @param  array{label: string, desc: string, type: string, key: string}  $def
     */
    private function userHasTask(User $user, array $def): bool
    {
        if ($def['type'] === 'anggaran') {
            $val = $user->anggaran_role instanceof \BackedEnum ? $user->anggaran_role->value : $user->anggaran_role;

            return strtoupper((string) $val) === $def['key'];
        }

        if ($def['type'] === 'aset') {
            return (bool) $user->is_pengelola_aset || $user->hasRole('pengelola_aset');
        }

        return $user->hasRole($def['key']);
    }

    /**
     * @param  array{label: string, desc: string, type: string, key: string}  $def
     * @return array<int, int>
     */
    private function getAssignedUserIds(array $def): array
    {
        return User::query()
            ->bukanSuperAdmin()
            ->where('aktif', true)
            ->with('roles:id,name')
            ->get(['id', 'anggaran_role', 'is_pengelola_aset'])
            ->filter(fn(User $u): bool => $this->userHasTask($u, $def))
            ->pluck('id')
            ->all();
    }

    /**
     * @param  array{label: string, desc: string, type: string, key: string}  $def
     * @param  array<int, int>  $selectedIds
     */
    private function syncTaskUsers(array $def, array $selectedIds): void
    {
        if ($def['type'] === 'anggaran') {
            $roleEnum = AnggaranRole::tryFrom($def['key']);
            $spatieRole = strtolower($def['key']);
            Role::firstOrCreate(['name' => $spatieRole, 'guard_name' => 'web']);

            User::query()
                ->where('anggaran_role', $def['key'])
                ->whereKeyNot($selectedIds ?: [0])
                ->each(function (User $u) use ($spatieRole): void {
                    $u->update(['anggaran_role' => null]);
                    $u->removeRole($spatieRole);
                });

            if ($selectedIds !== []) {
                User::query()->whereKey($selectedIds)->each(function (User $u) use ($roleEnum, $spatieRole): void {
                    $u->update(['anggaran_role' => $roleEnum?->value]);
                    if (! $u->hasRole($spatieRole)) {
                        $u->assignRole($spatieRole);
                    }
                });
            }

            return;
        }

        $roleName = $def['key'];
        Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);

        $currentIds = $this->getAssignedUserIds($def);
        $toRemove = array_diff($currentIds, $selectedIds);
        $toAdd = array_diff($selectedIds, $currentIds);

        if ($toRemove !== []) {
            User::query()->whereKey($toRemove)->each(function (User $u) use ($def, $roleName): void {
                if ($def['type'] === 'aset') {
                    $u->update(['is_pengelola_aset' => false]);
                }
                $u->removeRole($roleName);
            });
        }

        if ($toAdd !== []) {
            User::query()->whereKey($toAdd)->each(function (User $u) use ($def, $roleName): void {
                if ($def['type'] === 'aset') {
                    $u->update(['is_pengelola_aset' => true]);
                }
                if (! $u->hasRole($roleName)) {
                    $u->assignRole($roleName);
                }
            });
        }
    }
}
