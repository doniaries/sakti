<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $role = Role::firstOrCreate([
            'name' => 'pengelola_absensi',
            'guard_name' => 'web',
        ]);

        $prefixes = [
            'AbsensiHarian',
            'LogAbsensi',
            'MesinAbsensi',
            'JadwalKerja',
            'HariLibur',
            'JenisIzin',
            'PengajuanIzin',
        ];

        $actions = ['ViewAny', 'View', 'Create', 'Update', 'Delete', 'DeleteAny'];
        $targetNames = [
            'ViewAny:User',
            'View:User',
            'View:PengaturanAbsensi',
            'View:RekapAbsensiPegawai',
            'View:JadwalWfhPage',
        ];

        foreach ($prefixes as $model) {
            foreach ($actions as $action) {
                $targetNames[] = "{$action}:{$model}";
            }
        }

        $permissions = Permission::query()
            ->where('guard_name', 'web')
            ->whereIn('name', $targetNames)
            ->get();

        if ($permissions->isNotEmpty()) {
            $role->syncPermissions($permissions);
        }

        $user = User::query()
            ->whereRaw('LOWER(email) = ?', ['septiaiyha@gmail.com'])
            ->first();

        if ($user) {
            if (! $user->aktif) {
                $user->update(['aktif' => true]);
            }
            if (! $user->hasRole('pengelola_absensi')) {
                $user->assignRole($role);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Tidak mencabut permission agar akses pengelola absensi tetap aman
    }
};
