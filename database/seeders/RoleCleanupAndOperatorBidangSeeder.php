<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleCleanupAndOperatorBidangSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // 1. Gabungkan role 'jf' ke 'pegawai' dan hapus role 'jf' yang redundan
        $pegawaiRole = Role::firstOrCreate(['name' => 'pegawai', 'guard_name' => 'web']);
        $jfRole = Role::where('name', 'jf')->first();

        if ($jfRole) {
            User::role('jf')->each(function (User $user) use ($pegawaiRole): void {
                if (! $user->hasRole($pegawaiRole->name)) {
                    $user->assignRole($pegawaiRole);
                }
                $user->removeRole('jf');
            });

            $jfRole->delete();
        }

        // 2. Buat role 'operator_keuangan_bidang' untuk mengurus SPJ per JF di bidangnya
        $opBidang = Role::firstOrCreate(['name' => 'operator_keuangan_bidang', 'guard_name' => 'web']);

        $spjPermissions = Permission::query()
            ->where(function ($q): void {
                $q->where('name', 'like', '%:PengajuanSpj')
                    ->orWhereIn('name', [
                        'View:Dashboard',
                        'View:EditProfilePage',
                        'View:KeuanganBidangOverviewWidget',
                        'ViewAny:MasterProgram',
                        'View:MasterProgram',
                        'ViewAny:MasterKegiatan',
                        'View:MasterKegiatan',
                        'ViewAny:MasterSubKegiatan',
                        'View:MasterSubKegiatan',
                        'ViewAny:KodeRekening',
                        'View:KodeRekening',
                        'ViewAny:RincianAnggaranBelanja',
                        'View:RincianAnggaranBelanja',
                        'ViewAny:MasterSyaratBelanja',
                        'View:MasterSyaratBelanja',
                        'ViewAny:MasterToko',
                        'View:MasterToko',
                        'ViewAny:MasterTujuanBbm',
                        'View:MasterTujuanBbm',
                    ]);
            })
            ->pluck('name')
            ->all();

        $opBidang->syncPermissions($spjPermissions);

        // 3. Buat role 'pembantu_bendahara' (akses SPJ seluruh bidang, tanpa verifikasi/uji kas Bendahara)
        $pembantuBendahara = Role::firstOrCreate(['name' => 'pembantu_bendahara', 'guard_name' => 'web']);
        $pembantuBendahara->syncPermissions($spjPermissions);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
