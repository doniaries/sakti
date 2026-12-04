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

        $globalAktivitas = [
            ['Mengikuti apel pagi', 30],
            ['Melaksanakan tugas direktif/penugasan khusus dari pimpinan', 180],
            ['Mengikuti sosialisasi/bimtek/rapat/pelatihan/diklat secara daring (zoom/google meet)', 180],
            ['Mengikuti sosialisasi/bimtek/rapat/pelatihan/diklat secara luring', 300],
            ['Lanjutan menghadiri rapat/FGD/kegiatan/sosialisasi/bimtek/pelatihan/workshop', 60],
            ['Menghadiri kegiatan massal/seremoni di lingkungan Pemerintah Daerah', 120],
            ['Melakukan koordinasi di lingkup internal bidang/dinas', 120],
            ['Menghadiri rapat/FGD pembahasan dokumen dan program bidang', 180],
            ['Menghadiri rapat internal bidang', 120],
            ['Menyusun bahan paparan dan laporan capaian kinerja sub kegiatan', 120],
            ['Mengagendakan surat masuk dan surat keluar bidang', 30],
            ['Menata dan mengarsipkan dokumen bidang', 60],
            ['Membantu pengetikan dan penggandaan dokumen bidang', 60],
            ['Menginput realisasi kegiatan dan capaian kinerja bidang', 90],
        ];

        foreach ($globalAktivitas as [$nama, $menit]) {
            DB::table('aktivitas')->updateOrInsert(
                ['nama_aktivitas' => $nama, 'user_id' => null, 'bidang_id' => null, 'jabatan_id' => null],
                ['rencana_aksi_id' => null, 'menit' => $menit, 'status' => 'disetujui', 'created_at' => now(), 'updated_at' => now()]
            );
        }
    }
}
