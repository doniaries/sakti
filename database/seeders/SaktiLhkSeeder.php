<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SaktiLhkSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RencanaAksisSekretariatSeeder::class,
            RencanaAksisPariwisataSeeder::class,
            RencanaAksisEkrafSeeder::class,
            RencanaAksisPemudaOlahragaSeeder::class,
            AktivitasSekretariatSeeder::class,
            AktivitasPariwisataSeeder::class,
            AktivitasEkrafSeeder::class,
            AktivitasPemudaOlahragaSeeder::class,
        ]);

        DB::table('aktivitas')->updateOrInsert(
            ['nama_aktivitas' => 'Mengikuti apel pagi', 'user_id' => null, 'bidang_id' => null, 'jabatan_id' => null],
            ['rencana_aksi_id' => null, 'menit' => 30, 'status' => 'disetujui', 'created_at' => now(), 'updated_at' => now()]
        );
    }
}
