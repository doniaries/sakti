<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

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
    }
}
