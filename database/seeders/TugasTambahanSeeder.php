<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class TugasTambahanSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // 1. Pastikan permission pengelola_aset sudah terisi
        $this->call(PengelolaAsetPermissionSeeder::class);

        // 2. Buat / perbarui role pengelola_absensi dengan seluruh permission terkait absensi
        $roleAbsensi = Role::firstOrCreate(['name' => 'pengelola_absensi', 'guard_name' => 'web']);

        $absensiSubjects = [
            'AbsensiHarian',
            'LogAbsensi',
            'JadwalKerja',
            'HariLibur',
            'JenisIzin',
            'PengajuanIzin',
            'MesinAbsensi',
            'LokasiAbsen',
        ];

        $absensiPermissions = Permission::query()
            ->where(function ($q) use ($absensiSubjects): void {
                foreach ($absensiSubjects as $subject) {
                    $q->orWhere('name', 'like', "%:{$subject}");
                }
                $q->orWhereIn('name', [
                    'View:Dashboard',
                    'View:EditProfilePage',
                    'View:DashboardAbsensiStats',
                    'View:LatestAbsensiWidget',
                    'View:RekapAbsensiPegawai',
                    'View:PengaturanAbsensi',
                ]);
            })
            ->pluck('name')
            ->all();

        $roleAbsensi->syncPermissions($absensiPermissions);

        // 3. Tugaskan SEPTIA JUMAIDAR sebagai Pengelola Absen
        $petugasAbsen = User::query()
            ->where('name', 'like', '%SEPTIA JUMAIDAR%')
            ->first();

        if ($petugasAbsen) {
            if (! $petugasAbsen->hasRole('pengelola_absensi')) {
                $petugasAbsen->assignRole('pengelola_absensi');
            }
            $this->command?->info("Pengelola Absensi ditugaskan ke: {$petugasAbsen->name}");
        } else {
            $this->command?->warn('Pegawai dengan nama SEPTIA JUMAIDAR tidak ditemukan.');
        }

        // 4. Tugaskan IMELDA SANGGETA, A.MD sebagai Pengelola Aset
        $petugasAset = User::query()
            ->where('name', 'like', '%IMELDA SANGGETA%')
            ->first();

        if ($petugasAset) {
            $petugasAset->update(['is_pengelola_aset' => true]);
            if (! $petugasAset->hasRole('pengelola_aset')) {
                $petugasAset->assignRole('pengelola_aset');
            }
            $this->command?->info("Pengelola Aset ditugaskan ke: {$petugasAset->name}");
        } else {
            $this->command?->warn('Pegawai dengan nama IMELDA SANGGETA tidak ditemukan.');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
