<?php

namespace Database\Seeders;

use App\Models\Aktivitas;
use App\Models\Bidang;
use App\Models\RencanaAksi;
use Illuminate\Database\Seeder;

class AktivitasSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Bank Aktivitas Bidang Pariwisata per jabatan (user_id NULL)
        $bidangPariwisata = Bidang::where('nama', 'like', '%Pariwisata%')->first();
        if (! $bidangPariwisata) {
            return;
        }

        $bankAktivitasKabid = [
            ['nama_aktivitas' => 'Melakukan koordinasi dengan perangkat daerah terkait program destinasi pariwisata', 'menit' => 180, 'sub_kegiatan' => 'Perencanaan Destinasi Pariwisata Kabupaten/Kota'],
            ['nama_aktivitas' => 'Melakukan koordinasi dan konsultasi dengan Kab/Kota/Provinsi lain terkait pengembangan destinasi', 'menit' => 300, 'sub_kegiatan' => 'Pengembangan Destinasi Pariwisata Kabupaten/Kota Sesuai dengan Tahapan (Rintisan, Berkembang, Pemantapan, Revitalisasi)'],
            ['nama_aktivitas' => 'Menjadi narasumber pada sosialisasi/bimtek/workshop/pelatihan pengelola destinasi', 'menit' => 180, 'sub_kegiatan' => 'Peningkatan Kapasitas SDM Pengelola Kawasan Strategis Pariwisata'],
            ['nama_aktivitas' => 'Menerima kunjungan kerja/studi banding terkait pengelolaan destinasi pariwisata', 'menit' => 120, 'sub_kegiatan' => 'Pengembangan Destinasi Pariwisata Kabupaten/Kota Sesuai dengan Tahapan (Rintisan, Berkembang, Pemantapan, Revitalisasi)'],
            ['nama_aktivitas' => 'Melakukan peninjauan dan monitoring langsung ke lapangan pada kawasan strategis/destinasi pariwisata', 'menit' => 240, 'sub_kegiatan' => 'Monitoring dan Evaluasi Pengelolaan Kawasan Strategis Pariwisata Kabupaten/Kota'],
            ['nama_aktivitas' => 'Memimpin pelaksanaan monitoring dan evaluasi kawasan strategis dan kawasan pengembangan pariwisata', 'menit' => 240, 'sub_kegiatan' => 'Monitoring dan Evaluasi Pengelolaan Destinasi Pariwisata Kabupaten/Kota'],
            ['nama_aktivitas' => 'Memeriksa dan memvalidasi dokumen perencanaan kawasan strategis/destinasi pariwisata', 'menit' => 120, 'sub_kegiatan' => 'Perencanaan Kawasan Strategis Pariwisata Kabupaten/Kota'],
            ['nama_aktivitas' => 'Memeriksa dan memvalidasi laporan hasil monitoring dan evaluasi destinasi', 'menit' => 60, 'sub_kegiatan' => 'Monitoring dan Evaluasi Pengelolaan Destinasi Pariwisata Kabupaten/Kota'],
            ['nama_aktivitas' => 'Membuka dan menutup pelatihan/bimtek pengelola kawasan strategis dan destinasi pariwisata', 'menit' => 60, 'sub_kegiatan' => 'Peningkatan Kapasitas SDM Pengelola Kawasan Strategis Pariwisata'],
            ['nama_aktivitas' => 'Memaparkan program dan capaian pengembangan destinasi kepada pimpinan/Bappeda', 'menit' => 120, 'sub_kegiatan' => 'Perencanaan Destinasi Pariwisata Kabupaten/Kota'],
            ['nama_aktivitas' => 'Mengevaluasi capaian kinerja program dan laporan bidang secara berkala', 'menit' => 60, 'sub_kegiatan' => 'Monitoring dan Evaluasi Pengelolaan Destinasi Pariwisata Kabupaten/Kota'],
        ];

        $bankAktivitasJF = [
            ['nama_aktivitas' => 'Melakukan survei dan pemetaan potensi kawasan strategis/destinasi pariwisata', 'menit' => 300, 'sub_kegiatan' => 'Perencanaan Kawasan Strategis Pariwisata Kabupaten/Kota'],
            ['nama_aktivitas' => 'Melakukan verifikasi lapangan calon kawasan strategis pariwisata', 'menit' => 300, 'sub_kegiatan' => 'Penetapan Kawasan Strategis Pariwisata Kabupaten/Kota'],
            ['nama_aktivitas' => 'Menyusun dokumen perencanaan kawasan strategis pariwisata', 'menit' => 300, 'sub_kegiatan' => 'Perencanaan Kawasan Strategis Pariwisata Kabupaten/Kota'],
            ['nama_aktivitas' => 'Menyusun dokumen perencanaan destinasi pariwisata', 'menit' => 300, 'sub_kegiatan' => 'Perencanaan Destinasi Pariwisata Kabupaten/Kota'],
            ['nama_aktivitas' => 'Menyusun kajian teknis penetapan kawasan strategis pariwisata', 'menit' => 240, 'sub_kegiatan' => 'Penetapan Kawasan Strategis Pariwisata Kabupaten/Kota'],
            ['nama_aktivitas' => 'Menyusun konsep keputusan/dokumen penetapan kawasan strategis pariwisata', 'menit' => 180, 'sub_kegiatan' => 'Penetapan Kawasan Strategis Pariwisata Kabupaten/Kota'],
            ['nama_aktivitas' => 'Menganalisis data hasil survei kawasan strategis/destinasi pariwisata', 'menit' => 120, 'sub_kegiatan' => 'Perencanaan Destinasi Pariwisata Kabupaten/Kota'],
            ['nama_aktivitas' => 'Melakukan inventarisasi (opname) sarana dan prasarana kawasan strategis/destinasi', 'menit' => 300, 'sub_kegiatan' => 'Pengadaan/Pemeliharaan/Rehabilitasi Sarana dan Prasarana dalam Pengelolaan Kawasan Strategis Pariwisata Kabupaten/Kota'],
            ['nama_aktivitas' => 'Menyusun rencana kebutuhan dan spesifikasi teknis sarana prasarana destinasi', 'menit' => 180, 'sub_kegiatan' => 'Pengadaan/Pemeliharaan/Rehabilitasi Sarana dan Prasarana dalam Pengelolaan Destinasi Pariwisata Kabupaten/Kota'],
            ['nama_aktivitas' => 'Melakukan pengawasan pekerjaan sarana dan prasarana di lapangan', 'menit' => 240, 'sub_kegiatan' => 'Pengadaan/Pemeliharaan/Rehabilitasi Sarana dan Prasarana dalam Pengelolaan Kawasan Strategis Pariwisata Kabupaten/Kota'],
            ['nama_aktivitas' => 'Melakukan pemeriksaan hasil pekerjaan sarana dan prasarana destinasi', 'menit' => 180, 'sub_kegiatan' => 'Pengadaan/Pemeliharaan/Rehabilitasi Sarana dan Prasarana dalam Pengelolaan Destinasi Pariwisata Kabupaten/Kota'],
            ['nama_aktivitas' => 'Melakukan pendampingan penerapan destinasi pariwisata berkelanjutan di lokasi', 'menit' => 300, 'sub_kegiatan' => 'Penerapan Destinasi Pariwisata Berkelanjutan dalam Pengelolaan Kawasan Strategis Pariwisata Kabupaten/Kota'],
            ['nama_aktivitas' => 'Melakukan penilaian penerapan kriteria destinasi pariwisata berkelanjutan', 'menit' => 180, 'sub_kegiatan' => 'Penerapan Destinasi Pariwisata Berkelanjutan dalam Pengelolaan Kawasan Strategis Pariwisata Kabupaten/Kota'],
            ['nama_aktivitas' => 'Melakukan penilaian tahapan pengembangan destinasi (rintisan, berkembang, pemantapan, revitalisasi)', 'menit' => 240, 'sub_kegiatan' => 'Pengembangan Destinasi Pariwisata Kabupaten/Kota Sesuai dengan Tahapan (Rintisan, Berkembang, Pemantapan, Revitalisasi)'],
            ['nama_aktivitas' => 'Melakukan pendampingan pengembangan destinasi kepada pengelola dan Pokdarwis', 'menit' => 240, 'sub_kegiatan' => 'Pengembangan Destinasi Pariwisata Kabupaten/Kota Sesuai dengan Tahapan (Rintisan, Berkembang, Pemantapan, Revitalisasi)'],
            ['nama_aktivitas' => 'Memfasilitasi pemenuhan kriteria One Village One Destination', 'menit' => 240, 'sub_kegiatan' => 'Pengembangan Destinasi Pariwisata Kabupaten/Kota Sesuai dengan Tahapan (Rintisan, Berkembang, Pemantapan, Revitalisasi)'],
            ['nama_aktivitas' => 'Melakukan pelatihan dan pembinaan Pokdarwis/kelompok masyarakat pengelola destinasi', 'menit' => 300, 'sub_kegiatan' => 'Pemberdayaan Masyarakat dalam Pengelolaan Destinasi Pariwisata Kabupaten/Kota'],
            ['nama_aktivitas' => 'Melakukan pendampingan kelompok masyarakat dalam pengelolaan destinasi', 'menit' => 240, 'sub_kegiatan' => 'Pemberdayaan Masyarakat dalam Pengelolaan Destinasi Pariwisata Kabupaten/Kota'],
            ['nama_aktivitas' => 'Menyusun materi dan menjadi fasilitator pelatihan pengelola kawasan/destinasi', 'menit' => 300, 'sub_kegiatan' => 'Peningkatan Kapasitas SDM Pengelola Kawasan Strategis Pariwisata'],
            ['nama_aktivitas' => 'Melakukan pendampingan pasca pelatihan kepada pengelola destinasi', 'menit' => 240, 'sub_kegiatan' => 'Peningkatan Kapasitas SDM Pengelola Kawasan Strategis Pariwisata'],
            ['nama_aktivitas' => 'Menyusun instrumen monitoring dan evaluasi pengelolaan destinasi', 'menit' => 120, 'sub_kegiatan' => 'Monitoring dan Evaluasi Pengelolaan Destinasi Pariwisata Kabupaten/Kota'],
            ['nama_aktivitas' => 'Melaksanakan monitoring dan evaluasi kawasan strategis/destinasi di lapangan', 'menit' => 300, 'sub_kegiatan' => 'Monitoring dan Evaluasi Pengelolaan Kawasan Strategis Pariwisata Kabupaten/Kota'],
            ['nama_aktivitas' => 'Menyusun laporan hasil monitoring dan evaluasi pengelolaan destinasi', 'menit' => 240, 'sub_kegiatan' => 'Monitoring dan Evaluasi Pengelolaan Destinasi Pariwisata Kabupaten/Kota'],
            ['nama_aktivitas' => 'Memperbarui data destinasi pada SI DEWI MANDE', 'menit' => 120, 'sub_kegiatan' => 'Pengembangan Destinasi Pariwisata Kabupaten/Kota Sesuai dengan Tahapan (Rintisan, Berkembang, Pemantapan, Revitalisasi)'],
        ];

        $bankAktivitasStaf = [
            ['nama_aktivitas' => 'Menyiapkan berita acara kegiatan/serah terima sarana prasarana', 'menit' => 60, 'sub_kegiatan' => 'Pengadaan/Pemeliharaan/Rehabilitasi Sarana dan Prasarana dalam Pengelolaan Destinasi Pariwisata Kabupaten/Kota'],
            ['nama_aktivitas' => 'Menyiapkan instrumen survei/monitoring dan peralatan dokumentasi', 'menit' => 60, 'sub_kegiatan' => 'Monitoring dan Evaluasi Pengelolaan Destinasi Pariwisata Kabupaten/Kota'],
            ['nama_aktivitas' => 'Menginput data hasil survei/pemetaan destinasi', 'menit' => 120, 'sub_kegiatan' => 'Perencanaan Destinasi Pariwisata Kabupaten/Kota'],
            ['nama_aktivitas' => 'Menginput data destinasi ke SI DEWI MANDE', 'menit' => 120, 'sub_kegiatan' => 'Pengembangan Destinasi Pariwisata Kabupaten/Kota Sesuai dengan Tahapan (Rintisan, Berkembang, Pemantapan, Revitalisasi)'],
            ['nama_aktivitas' => 'Mendokumentasikan kondisi sarana prasarana (foto sebelum, progres, sesudah)', 'menit' => 120, 'sub_kegiatan' => 'Pengadaan/Pemeliharaan/Rehabilitasi Sarana dan Prasarana dalam Pengelolaan Kawasan Strategis Pariwisata Kabupaten/Kota'],
            ['nama_aktivitas' => 'Menginput dan merekap data hasil monitoring dan evaluasi', 'menit' => 120, 'sub_kegiatan' => 'Monitoring dan Evaluasi Pengelolaan Destinasi Pariwisata Kabupaten/Kota'],
            ['nama_aktivitas' => 'Membantu pelaksanaan survei dan pemetaan di lapangan', 'menit' => 300, 'sub_kegiatan' => 'Perencanaan Kawasan Strategis Pariwisata Kabupaten/Kota'],
            ['nama_aktivitas' => 'Membantu opname/inventarisasi sarana prasarana di lapangan', 'menit' => 300, 'sub_kegiatan' => 'Pengadaan/Pemeliharaan/Rehabilitasi Sarana dan Prasarana dalam Pengelolaan Destinasi Pariwisata Kabupaten/Kota'],
            ['nama_aktivitas' => 'Membantu pengisian instrumen monitoring di lapangan', 'menit' => 300, 'sub_kegiatan' => 'Monitoring dan Evaluasi Pengelolaan Kawasan Strategis Pariwisata Kabupaten/Kota'],
            ['nama_aktivitas' => 'Mendata kelompok masyarakat/Pokdarwis di destinasi', 'menit' => 120, 'sub_kegiatan' => 'Pemberdayaan Masyarakat dalam Pengelolaan Destinasi Pariwisata Kabupaten/Kota'],
            ['nama_aktivitas' => 'Membantu pelaksanaan pelatihan/pembinaan masyarakat di lapangan', 'menit' => 300, 'sub_kegiatan' => 'Pemberdayaan Masyarakat dalam Pengelolaan Destinasi Pariwisata Kabupaten/Kota'],
            ['nama_aktivitas' => 'Menyiapkan undangan, daftar hadir, dan sertifikat pelatihan', 'menit' => 90, 'sub_kegiatan' => 'Peningkatan Kapasitas SDM Pengelola Kawasan Strategis Pariwisata'],
        ];

        $rencanaAksiByLevelSub = RencanaAksi::query()
            ->where('bidang_id', $bidangPariwisata->id)
            ->get(['id', 'level', 'sasaran_sub_kegiatan'])
            ->groupBy(fn (RencanaAksi $ra): string => ($ra->level ?? '') . '|' . ($ra->sasaran_sub_kegiatan ?? ''));

        $jabatanPerLevel = [
            'kabid' => [7],
            'jf' => [1, 3, 4, 5],
            'staf' => [17],
        ];
        $bankPerLevel = [
            'kabid' => $bankAktivitasKabid,
            'jf' => $bankAktivitasJF,
            'staf' => $bankAktivitasStaf,
        ];

        foreach ($bankPerLevel as $level => $list) {
            foreach ($list as $item) {
                $subKegiatan = $item['sub_kegiatan'] ?? 'Umum';
                $raKey = $level . '|' . $subKegiatan;
                $rencanaAksiId = $rencanaAksiByLevelSub->get($raKey)?->first()?->id;

                foreach ($jabatanPerLevel[$level] as $jabatanId) {
                    Aktivitas::updateOrCreate(
                        [
                            'user_id' => null,
                            'jabatan_id' => $jabatanId,
                            'rencana_aksi_id' => $rencanaAksiId,
                            'nama_aktivitas' => $item['nama_aktivitas'],
                        ],
                        [
                            'bidang_id' => $bidangPariwisata->id,
                            'menit' => $item['menit'],
                            'status' => 'disetujui',
                        ]
                    );
                }
            }
        }
    }
}
