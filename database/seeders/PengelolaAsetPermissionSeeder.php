<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PengelolaAsetPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $role = Role::firstOrCreate(['name' => 'pengelola_aset', 'guard_name' => 'web']);

        $allowedSubjects = [
            'MasterBarang',
            'StokBarang',
            'BeritaAcaraBmd',
            'BukuInventaris',
            'KibTanah',
            'KibPeralatanMesin',
            'KibGedungBangunan',
            'KibJalanIrigasi',
            'KibAsetTetapLain',
            'MutasiAset',
            'PenghapusanAset',
        ];

        $permissions = Permission::query()
            ->where(function ($q) use ($allowedSubjects): void {
                foreach ($allowedSubjects as $subject) {
                    $q->orWhere('name', 'like', "%:{$subject}");
                }
                $q->orWhereIn('name', ['View:Dashboard', 'View:EditProfilePage', 'View:ProfilPegawai']);
            })
            ->pluck('name')
            ->all();

        $role->syncPermissions($permissions);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
