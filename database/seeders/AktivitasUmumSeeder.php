<?php

namespace Database\Seeders;

use App\Models\Aktivitas;
use App\Models\Bidang;
use App\Models\Jabatan;
use App\Models\RencanaAksi;
use Illuminate\Database\Seeder;

class AktivitasUmumSeeder extends Seeder
{
    public function run(): void
    {
        $this->bersihkanDuplikatDanPindahkanTerkait();

        $jabatans = Jabatan::all()->keyBy('nama');

        // 1. Aktivitas Global (jabatan_id = null -> tampil untuk semua pegawai)
        $globalList = [
            ['nama_aktivitas' => 'Mengikuti Apel Pagi', 'menit' => 30],
            ['nama_aktivitas' => 'Melakukan koordinasi di lingkup internal bidang/dinas', 'menit' => 120],
            ['nama_aktivitas' => 'Mengikuti sosialisasi/bimtek/rapat/pelatihan/diklat secara luring', 'menit' => 300],
            ['nama_aktivitas' => 'Menghadiri kegiatan massal/seremoni di lingkungan Pemerintah Daerah', 'menit' => 180],
            ['nama_aktivitas' => 'Menghadiri lanjutan kegiatan massal/seremoni di lingkungan Pemerintah Daerah', 'menit' => 180],
            ['nama_aktivitas' => 'Menghadiri rapat internal bidang', 'menit' => 120],
            ['nama_aktivitas' => 'Melaksanakan tugas direktif/penugasan khusus dari pimpinan', 'menit' => 180],
            ['nama_aktivitas' => 'Menghadiri undangan dari Nagari, instansi, sekolah, lembaga keagamaan, dan Rumah Ibadah', 'menit' => 300],
        ];

        $this->seedByJabatan(null, $globalList);

        // Hapus master global lama (jabatan_id = null) yang tidak ada di $globalList
        Aktivitas::whereNull('user_id')
            ->whereNull('bidang_id')
            ->whereNull('jabatan_id')
            ->whereNotIn('nama_aktivitas', array_column($globalList, 'nama_aktivitas'))
            ->delete();

        // 2. Level Kadis
        $kadisList = [
            ['nama_aktivitas' => 'Memimpin rapat/FGD/kegiatan/sosialisasi/bimtek/pelatihan/workshop', 'menit' => 180],
            ['nama_aktivitas' => 'Menandatangani surat, dokumen, dan keputusan dinas', 'menit' => 60],
            ['nama_aktivitas' => 'Menjadi narasumber pada sosialisasi/bimtek/workshop/kegiatan/rapat/pelatihan/diklat', 'menit' => 180],
            ['nama_aktivitas' => 'Menghadiri undangan dari Dinas/Badan/Kantor/Nagari/Organisasi', 'menit' => 300],
            ['nama_aktivitas' => 'Melakukan koordinasi dengan perangkat daerah terkait program kerja kegiatan pemerintah daerah', 'menit' => 240],
            ['nama_aktivitas' => 'Melakukan koordinasi dan konsultasi dengan Kab/Kota/Provinsi Lain', 'menit' => 300],
        ];
        $this->seedForJabatanNames(['Kepala Dinas'], $jabatans, $kadisList);

        // 3. Level Sekretaris
        $sekretarisList = [
            ['nama_aktivitas' => 'Memimpin rapat koordinasi sekretariat dan layanan administrasi dinas', 'menit' => 120],
            ['nama_aktivitas' => 'Memeriksa dan memaraf surat dan dokumen dinas sebelum ditandatangani Kepala Dinas', 'menit' => 60],
            ['nama_aktivitas' => 'Mengoordinasikan penyusunan dokumen perencanaan, keuangan, dan pelaporan kinerja dinas', 'menit' => 120],
            ['nama_aktivitas' => 'Memvalidasi laporan kinerja harian (LHK) pejabat dan staf sekretariat', 'menit' => 30],
            ['nama_aktivitas' => 'Menjadi narasumber pada sosialisasi/bimtek/workshop/kegiatan/rapat/pelatihan/diklat', 'menit' => 180],
            ['nama_aktivitas' => 'Menghadiri undangan dari Dinas/Badan/Kantor/Nagari/Organisasi', 'menit' => 300],
            ['nama_aktivitas' => 'Melakukan koordinasi dengan perangkat daerah terkait program kerja kegiatan pemerintah daerah', 'menit' => 240],
            ['nama_aktivitas' => 'Melakukan koordinasi dan konsultasi dengan Kab/Kota/Provinsi Lain', 'menit' => 300],
            ['nama_aktivitas' => 'Mewakili Kepala Dinas menghadiri undangan dari Dinas/Badan/Kantor/Nagari/Organisasi', 'menit' => 300],
        ];
        $this->seedForJabatanNames(['Sekretaris'], $jabatans, $sekretarisList);

        // 4. Level Kabid
        $kabidList = [
            ['nama_aktivitas' => 'Memimpin rapat/FGD/kegiatan/sosialisasi/bimtek/pelatihan/workshop', 'menit' => 180],
            ['nama_aktivitas' => 'Menjadi narasumber pada sosialisasi/bimtek/workshop/kegiatan/rapat/pelatihan/diklat', 'menit' => 180],
            ['nama_aktivitas' => 'Melakukan koordinasi dan konsultasi dengan perangkat daerah', 'menit' => 180],
            ['nama_aktivitas' => 'Melakukan koordinasi dan konsultasi dengan Kab/Kota/Provinsi Lain', 'menit' => 300],
            ['nama_aktivitas' => 'Menghadiri rapat/FGD pembahasan dokumen dan program bidang', 'menit' => 180],
            ['nama_aktivitas' => 'Mewakili Kepala Dinas menghadiri undangan dari Dinas/Badan/Kantor/Nagari/Organisasi', 'menit' => 300],
        ];
        $this->seedForJabatanNames([
            'Kabid Pariwisata',
            'Kabid Pemuda Dan Olahraga',
            'Kabid Ekonomi Kreatif',
        ], $jabatans, $kabidList);

        // 4b. Level Kasubbag (hanya Kasubbag Umum dan Kepegawaian, lingkup subbagian)
        $kasubbagList = [
            ['nama_aktivitas' => 'Memimpin rapat internal Subbagian Umum dan Kepegawaian', 'menit' => 60],
            ['nama_aktivitas' => 'Memeriksa dan memaraf konsep surat dan dokumen ketatausahaan', 'menit' => 60],
            ['nama_aktivitas' => 'Mengoordinasikan layanan administrasi kepegawaian dinas', 'menit' => 90],
            ['nama_aktivitas' => 'Menghadiri rapat/FGD pembahasan administrasi umum dan kepegawaian', 'menit' => 120],
            ['nama_aktivitas' => 'Memvalidasi laporan kinerja harian (LHK) staf subbagian', 'menit' => 30],
        ];
        $this->seedForJabatanNames([
            'Kasubbag Umum Dan Kepegawaian',
        ], $jabatans, $kasubbagList);

        // 5. Level Jabatan Fungsional (JF)
        $jfList = [
            ['nama_aktivitas' => 'Menjadi narasumber pada sosialisasi/bimtek/workshop/kegiatan/rapat/pelatihan/diklat', 'menit' => 180],
            ['nama_aktivitas' => 'Melakukan koordinasi dan konsultasi dengan perangkat daerah', 'menit' => 180],
            ['nama_aktivitas' => 'Menghadiri rapat/FGD pembahasan dokumen dan program bidang', 'menit' => 180],
            ['nama_aktivitas' => 'Menyusun bahan paparan dan laporan capaian kinerja sub kegiatan', 'menit' => 120],
            ['nama_aktivitas' => 'Mewakili Kepala Dinas menghadiri undangan dari Dinas/Badan/Kantor/Nagari/Organisasi', 'menit' => 300],
            ['nama_aktivitas' => 'Menghadiri sosialisasi di kabupaten', 'menit' => 90],
            ['nama_aktivitas' => 'Menghadiri lanjutan sosialisasi', 'menit' => 60],
            ['nama_aktivitas' => 'Menghadiri lanjutan rapat/FGD/kegiatan/sosialisasi/bimtek/pelatihan/workshop', 'menit' => 60],
        ];
        $this->seedForJabatanNames([
            'Adyatama Kepariwisataan Dan Ekonomi Kreatif Ahli Pertama',
            'Ahli Pertama-perencana',
            'Analis Kebijakan Ahli Muda',
            'Analis Kebijakan Ahli Pertama',
            'Asisten Pelatih Olahraga Pemula',
            'Pelatih Olahraga Ahli Pertama',
            'Penerjemah Ahli Pertama',
            'Pranata Hubungan Msyarakat Ahli Pertama',
            'Pranata Komputer Ahli Pertama',
        ], $jabatans, $jfList);

        // 6. Level Staf Biasa (Pelaksana)
        $stafList = [
            ['nama_aktivitas' => 'Mengagendakan surat masuk dan surat keluar bidang', 'menit' => 30],
            ['nama_aktivitas' => 'Menata dan mengarsipkan dokumen bidang', 'menit' => 60],
            ['nama_aktivitas' => 'Membantu pengetikan dan penggandaan dokumen bidang', 'menit' => 60],
            ['nama_aktivitas' => 'Menginput realisasi kegiatan dan capaian kinerja bidang', 'menit' => 90],
            ['nama_aktivitas' => 'Menghadiri sosialisasi di kabupaten', 'menit' => 90],
            ['nama_aktivitas' => 'Menghadiri lanjutan rapat/FGD/kegiatan/sosialisasi/bimtek/pelatihan/workshop', 'menit' => 60],
        ];
        $this->seedForJabatanNames([
            'Konservator',
            'Operator Layanan Operasional',
            'Penata Kelola Sistem Dan Teknologi',
            'Penata Layanan Operasional',
            'Penelaah Teknis Kebijakan',
            'Pengadministrasi Perkantoran',
            'Pengelola Geopark',
            'Pengelola Layanan Operasional',
            'Pengelola Umum Operasional',
        ], $jabatans, $stafList);
    }

    private function seedForJabatanNames(array $names, $jabatans, array $items): void
    {
        foreach ($names as $name) {
            $jabatan = $jabatans->get($name);
            if (! $jabatan) {
                continue;
            }
            $this->seedByJabatan($jabatan->id, $items);
        }
    }

    private function seedByJabatan(?int $jabatanId, array $items): void
    {
        foreach ($items as $item) {
            Aktivitas::updateOrCreate(
                [
                    'user_id' => null,
                    'bidang_id' => null,
                    'jabatan_id' => $jabatanId,
                    'nama_aktivitas' => $item['nama_aktivitas'],
                ],
                [
                    'menit' => $item['menit'],
                    'status' => 'disetujui',
                ]
            );
        }
    }

    private function bersihkanDuplikatDanPindahkanTerkait(): void
    {
        // Hapus duplikat typo di master umum
        $duplikat = [
            'Mengikuti sosialiasi/bimtek/rapat/pelantikan/diklat secara daring (zoom)',
            'Menghadiri kegiatan massal/ seremoni di lingkungan Pemerintah Daerah',
            'Melakukan koordinasi di lingkup Internal',
            'Menjadi narasumber pada sosialisasi/bimtek/workshop/kegiatan/rapat/pelatihan/diklat)',
            'Menghadiri undangan dari Nagari, Instansi,sekolah, lembaga keagamaan dan Rumah Ibadah',
            'Menghadiri undangan dari Nagari, Instansi, sekolah, lembaga keagamaan dan Rumah Ibadah',
            'Menghadiri undangan dari Nagari, instansi, sekolah, dan lembaga terkait',
            'Menghadiri sosialisasi dikabupaten',
        ];

        Aktivitas::whereNull('user_id')
            ->whereNull('bidang_id')
            ->whereIn('nama_aktivitas', $duplikat)
            ->delete();

        // Pindahkan aktivitas yang terkait Tim Kreatif / Pariwisata dari master umum
        $timKreatifRencana = RencanaAksi::where('sasaran_sub_kegiatan', 'Tugas Tambahan')->first();
        $bidangPariwisata = Bidang::where('nama', 'like', '%Pariwisata%')->first();

        $pindahKeTimKreatif = [
            'Mengarahkan tim kreatif dalam pengembangan ide kampanye pariwisata daerah dan memvalidasi rilis berita.',
            'Melakukan persetujuan akhir (ACC) produk kreatif (video/desain) sebelum tayang ke publik.',
        ];

        Aktivitas::whereNull('user_id')
            ->whereNull('jabatan_id')
            ->whereIn('nama_aktivitas', $pindahKeTimKreatif)
            ->delete();

        $pindahKePariwisata = [
            'Mengevaluasi laporan statistik jangkauan media sosial dan data kunjungan wisatawan secara berkala.',
            'Mengoordinasikan sinkronisasi materi promosi dengan pihak eksternal atau lintas bidang.',
        ];

        Aktivitas::whereNull('user_id')
            ->whereNull('rencana_aksi_id')
            ->whereIn('nama_aktivitas', $pindahKePariwisata)
            ->delete();

        // Hapus "Apel Pagi" di semua bidang/rencana aksi (hanya boleh ada di Global)
        Aktivitas::whereNull('user_id')
            ->where('nama_aktivitas', 'like', '%Apel Pagi%')
            ->where(function ($q) {
                $q->whereNotNull('bidang_id')
                    ->orWhereNotNull('rencana_aksi_id')
                    ->orWhereNotNull('jabatan_id');
            })
            ->delete();
    }
}
