<?php

namespace Database\Seeders;

use App\Models\LokasiAbsen;
use Illuminate\Database\Seeder;

class LokasiAbsenSeeder extends Seeder
{
    public function run(): void
    {
        $lokasi = [
            [
                'nama' => 'Lapangan M. Yamin',
                'latitude' => -0.66480730,
                'longitude' => 100.94571952,
                'radius_meter' => 100,
                'untuk_semua_pegawai' => true,
                'aktif' => true,
            ],
            [
                'nama' => 'BP Geopark',
                'latitude' => -0.66390055,
                'longitude' => 100.94034732,
                'radius_meter' => 100,
                'untuk_semua_pegawai' => false,
                'aktif' => true,
            ],
            [
                'nama' => 'Pramuka',
                'latitude' => -0.66399082,
                'longitude' => 100.92869745,
                'radius_meter' => 100,
                'untuk_semua_pegawai' => false,
                'aktif' => true,
            ],
            [
                'nama' => 'Rest Area Silokek',
                'latitude' => -0.62251839,
                'longitude' => 101.01023834,
                'radius_meter' => 100,
                'untuk_semua_pegawai' => false,
                'aktif' => true,
            ],
        ];

        foreach ($lokasi as $item) {
            LokasiAbsen::updateOrCreate(
                ['nama' => $item['nama']],
                $item
            );
        }
    }
}
