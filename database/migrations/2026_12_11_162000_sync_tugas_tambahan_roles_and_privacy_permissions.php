<?php

use App\Enums\JabatanTimKreatif;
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

        $roleConfigs = [
            'pengelola_aset' => [
                'MasterBarang' => ['ViewAny', 'View', 'Create', 'Update', 'Delete', 'DeleteAny'],
                'StokBarang' => ['ViewAny', 'View', 'Create', 'Update', 'Delete', 'DeleteAny'],
                'BukuInventaris' => ['ViewAny', 'View', 'Create', 'Update', 'Delete', 'DeleteAny'],
                'BeritaAcaraBmd' => ['ViewAny', 'View', 'Create', 'Update', 'Delete', 'DeleteAny'],
                'MasterToko' => ['ViewAny', 'View', 'Create', 'Update', 'Delete'],
                'Bidang' => ['ViewAny', 'View'],
                'User' => ['ViewAny', 'View'],
            ],
            'ajudan' => [
                'AgendaKegiatan' => ['ViewAny', 'View', 'Create', 'Update'],
                'AbsensiHarian' => ['ViewAny', 'View'],
            ],
            'admin_kepegawaian' => [
                'User' => ['ViewAny', 'View', 'Create', 'Update'],
                'Bidang' => ['ViewAny', 'View', 'Create', 'Update'],
                'Jabatan' => ['ViewAny', 'View', 'Create', 'Update'],
                'PengajuanIzin' => ['ViewAny', 'View', 'Create', 'Update', 'Delete'],
                'JenisIzin' => ['ViewAny', 'View', 'Create', 'Update'],
                'AbsensiHarian' => ['ViewAny', 'View', 'Create', 'Update'],
                'HariLibur' => ['ViewAny', 'View', 'Create', 'Update', 'Delete'],
                'JadwalKerja' => ['ViewAny', 'View', 'Create', 'Update'],
                'SuratTugas' => ['ViewAny', 'View', 'Create', 'Update'],
            ],
            'pembantu_bendahara' => [
                'PengajuanSpj' => ['ViewAny', 'View', 'Create', 'Update'],
                'RincianAnggaranBelanja' => ['ViewAny', 'View'],
                'MasterProgram' => ['ViewAny', 'View'],
                'MasterKegiatan' => ['ViewAny', 'View'],
                'MasterSubKegiatan' => ['ViewAny', 'View'],
                'KodeRekening' => ['ViewAny', 'View'],
                'MasterJenisBelanja' => ['ViewAny', 'View'],
                'MasterSyaratBelanja' => ['ViewAny', 'View'],
                'MasterTujuanBbm' => ['ViewAny', 'View'],
            ],
            'operator_keuangan_bidang' => [
                'PengajuanSpj' => ['ViewAny', 'View', 'Create', 'Update'],
                'RincianAnggaranBelanja' => ['ViewAny', 'View'],
                'MasterProgram' => ['ViewAny', 'View'],
                'MasterKegiatan' => ['ViewAny', 'View'],
                'MasterSubKegiatan' => ['ViewAny', 'View'],
                'KodeRekening' => ['ViewAny', 'View'],
                'MasterJenisBelanja' => ['ViewAny', 'View'],
                'MasterSyaratBelanja' => ['ViewAny', 'View'],
                'MasterTujuanBbm' => ['ViewAny', 'View'],
            ],
        ];

        $extraPagesByRole = [
            'admin_kepegawaian' => [
                'View:PengaturanAbsensi',
                'View:RekapAbsensiPegawai',
                'View:JadwalWfhPage',
            ],
        ];

        foreach ($roleConfigs as $roleName => $models) {
            $role = Role::firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);

            $targetNames = $extraPagesByRole[$roleName] ?? [];
            foreach ($models as $model => $actions) {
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
        }

        User::query()
            ->where('is_pengelola_aset', true)
            ->each(function (User $user): void {
                if (! $user->hasRole('pengelola_aset')) {
                    $user->assignRole('pengelola_aset');
                }
            });

        User::query()
            ->where('jabatan_tim_kreatif', JabatanTimKreatif::AJUDAN->value)
            ->each(function (User $user): void {
                if (! $user->hasRole('ajudan')) {
                    $user->assignRole('ajudan');
                }
            });

        User::query()
            ->where('jabatan_tim_kreatif', JabatanTimKreatif::OPERATOR_KEPEGAWAIAN->value)
            ->each(function (User $user): void {
                if (! $user->hasRole('admin_kepegawaian')) {
                    $user->assignRole('admin_kepegawaian');
                }
            });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Tidak mencabut role/permission agar akses produksi tetap berjalan
    }
};
