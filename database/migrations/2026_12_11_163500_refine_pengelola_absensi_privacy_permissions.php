<?php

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

        $targetNames = [
            // Absensi & Jadwal
            'ViewAny:AbsensiHarian',
            'View:AbsensiHarian',
            'Create:AbsensiHarian',
            'Update:AbsensiHarian',
            'Delete:AbsensiHarian',
            'ViewAny:LogAbsensi',
            'View:LogAbsensi',
            'ViewAny:MesinAbsensi',
            'View:MesinAbsensi',
            'Create:MesinAbsensi',
            'Update:MesinAbsensi',
            'ViewAny:JadwalKerja',
            'View:JadwalKerja',
            'Create:JadwalKerja',
            'Update:JadwalKerja',
            'ViewAny:HariLibur',
            'View:HariLibur',
            'Create:HariLibur',
            'Update:HariLibur',
            'Delete:HariLibur',

            // Izin & Cuti
            'ViewAny:PengajuanIzin',
            'View:PengajuanIzin',
            'Create:PengajuanIzin',
            'Update:PengajuanIzin',
            'ViewAny:JenisIzin',
            'View:JenisIzin',

            // Referensi Pegawai (Read-Only, tanpa ubah/hapus data pribadi pegawai)
            'ViewAny:User',
            'View:User',
            'ViewAny:Bidang',
            'ViewAny:Jabatan',

            // Halaman Khusus Absensi
            'View:PengaturanAbsensi',
            'View:RekapAbsensiPegawai',
            'View:JadwalWfhPage',
        ];

        $permissions = Permission::query()
            ->where('guard_name', 'web')
            ->whereIn('name', $targetNames)
            ->get();

        if ($permissions->isNotEmpty()) {
            $role->syncPermissions($permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Tidak mencabut permission agar akses pengelola absensi tetap aman
    }
};
