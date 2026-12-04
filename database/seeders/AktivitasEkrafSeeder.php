<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AktivitasEkrafSeeder extends Seeder
{
    public function run(): void
    {
        $bidangId = 3;
        $tahun = 2026;
        $jabatanPerLevel = ['kabid' => 9, 'jf' => 1, 'staf' => 17];
        $rows = [
            ['Fasilitasi Sertifikasi Kompetensi bagi Tenaga Kerja Bidang Pariwisata', 'kabid', 'Terfasilitasinya sertifikasi kompetensi bagi tenaga kerja bidang pariwisata', 'Membuka dan menutup kegiatan fasilitasi sertifikasi kompetensi tenaga kerja bidang pariwisata', 60],
            ['Fasilitasi Sertifikasi Kompetensi bagi Tenaga Kerja Bidang Pariwisata', 'kabid', 'Terfasilitasinya sertifikasi kompetensi bagi tenaga kerja bidang pariwisata', 'Memeriksa dan memvalidasi dokumen hasil fasilitasi sertifikasi kompetensi', 60],
            ['Fasilitasi Pengembangan Kompetensi Sumber Daya Manusia Ekonomi Kreatif', 'kabid', 'Terfasilitasinya pengembangan kompetensi sumber daya manusia ekonomi kreatif', 'Membuka dan menutup pelatihan/bimtek pengembangan kompetensi SDM ekonomi kreatif', 60],
            ['Fasilitasi Pengembangan Kompetensi Sumber Daya Manusia Ekonomi Kreatif', 'kabid', 'Terfasilitasinya pengembangan kompetensi sumber daya manusia ekonomi kreatif', 'Menjadi narasumber pada pelatihan/bimtek pelaku ekonomi kreatif', 180],
            ['Pemberdayaan dan Pembinaan Masyarakat untuk Pengembangan Pariwisata', 'kabid', 'Terlaksananya pemberdayaan dan pembinaan masyarakat untuk pengembangan pariwisata', 'Membuka dan menutup kegiatan pembinaan pelaku ekonomi kreatif', 60],
            ['Pemberdayaan dan Pembinaan Masyarakat untuk Pengembangan Pariwisata', 'kabid', 'Terlaksananya pemberdayaan dan pembinaan masyarakat untuk pengembangan pariwisata', 'Melakukan peninjauan dan monitoring langsung ke lapangan pada kelompok masyarakat/pelaku ekonomi kreatif binaan', 240],
            ['Pemberdayaan dan Pembinaan Masyarakat untuk Pengembangan Pariwisata', 'kabid', 'Terlaksananya pemberdayaan dan pembinaan masyarakat untuk pengembangan pariwisata', 'Menghadiri undangan dari Nagari, instansi, sekolah, dan lembaga terkait ekonomi kreatif', 120],
            ['Dukungan Fasilitasi Menghadapi Perkembangan Teknologi di Dunia Usaha', 'kabid', 'Terlaksananya dukungan fasilitasi menghadapi perkembangan teknologi di dunia usaha', 'Memeriksa dan memvalidasi laporan hasil dukungan fasilitasi perkembangan teknologi di dunia usaha', 60],
            ['Dukungan Fasilitasi Menghadapi Perkembangan Teknologi di Dunia Usaha', 'kabid', 'Terlaksananya dukungan fasilitasi menghadapi perkembangan teknologi di dunia usaha', 'Melakukan koordinasi dengan perangkat daerah dan mitra terkait pengembangan ekonomi kreatif', 180],
            ['Umum', 'kabid', 'Terlaksananya koordinasi dan pembinaan internal bidang ekonomi kreatif', 'Melakukan koordinasi di lingkup internal bidang/dinas', 120],
            ['Umum', 'kabid', 'Terlaksananya koordinasi dan pembinaan internal bidang ekonomi kreatif', 'Memimpin rapat persiapan dan evaluasi pelaksanaan sub kegiatan bidang', 120],
            ['Umum', 'kabid', 'Terlaksananya koordinasi dan pembinaan internal bidang ekonomi kreatif', 'Mengikuti sosialisasi/bimtek/rapat/pelatihan/diklat secara daring (zoom/google meet)', 180],
            ['Umum', 'kabid', 'Terlaksananya koordinasi dan pembinaan internal bidang ekonomi kreatif', 'Mengikuti sosialisasi/bimtek/rapat/pelatihan/diklat secara luring', 300],
            ['Umum', 'kabid', 'Terlaksananya koordinasi dan pembinaan internal bidang ekonomi kreatif', 'Lanjutan menghadiri rapat/FGD/kegiatan/sosialisasi/bimtek/pelatihan/workshop', 60],
            ['Umum', 'kabid', 'Terlaksananya koordinasi dan pembinaan internal bidang ekonomi kreatif', 'Menghadiri kegiatan massal/seremoni di lingkungan Pemerintah Daerah', 120],
            ['Umum', 'kabid', 'Terlaksananya koordinasi dan pembinaan internal bidang ekonomi kreatif', 'Menerima kunjungan kerja/studi banding terkait ekonomi kreatif', 120],
            ['Umum', 'kabid', 'Terlaksananya koordinasi dan pembinaan internal bidang ekonomi kreatif', 'Mengikuti apel pagi', 30],
            ['Umum', 'kabid', 'Terlaksananya koordinasi dan pembinaan internal bidang ekonomi kreatif', 'Memeriksa dan memberikan disposisi surat masuk', 30],
            ['Umum', 'kabid', 'Terlaksananya koordinasi dan pembinaan internal bidang ekonomi kreatif', 'Memvalidasi laporan kinerja harian (LHK) bawahan', 30],
            ['Umum', 'kabid', 'Terlaksananya tugas direktif/penugasan khusus dari pimpinan sesuai arahan dan ketentuan yang berlaku', 'Melaksanakan tugas direktif/penugasan khusus dari pimpinan', 180],
            ['Umum', 'kabid', 'Terlaksananya tugas direktif/penugasan khusus dari pimpinan sesuai arahan dan ketentuan yang berlaku', 'Menghadiri undangan dari Nagari, instansi, sekolah, dan lembaga terkait ekonomi kreatif', 120],
            ['Fasilitasi Sertifikasi Kompetensi bagi Tenaga Kerja Bidang Pariwisata', 'jf', 'Tersusunnya dokumen fasilitasi sertifikasi kompetensi bagi tenaga kerja bidang pariwisata', 'Menyusun dokumen dan bahan fasilitasi sertifikasi kompetensi tenaga kerja bidang pariwisata', 240],
            ['Fasilitasi Sertifikasi Kompetensi bagi Tenaga Kerja Bidang Pariwisata', 'jf', 'Terlaksananya pendampingan peserta sertifikasi kompetensi bidang pariwisata', 'Melakukan pendampingan peserta sertifikasi kompetensi bidang pariwisata', 240],
            ['Fasilitasi Sertifikasi Kompetensi bagi Tenaga Kerja Bidang Pariwisata', 'jf', 'Terlaksananya pendampingan peserta sertifikasi kompetensi bidang pariwisata', 'Melakukan koordinasi teknis dengan lembaga sertifikasi profesi dan peserta sertifikasi', 120],
            ['Fasilitasi Pengembangan Kompetensi Sumber Daya Manusia Ekonomi Kreatif', 'jf', 'Terlaksananya pelatihan/bimbingan teknis pengembangan kompetensi SDM ekonomi kreatif', 'Melakukan pelatihan/bimbingan teknis bagi pelaku ekonomi kreatif', 300],
            ['Fasilitasi Pengembangan Kompetensi Sumber Daya Manusia Ekonomi Kreatif', 'jf', 'Terlaksananya pelatihan/bimbingan teknis pengembangan kompetensi SDM ekonomi kreatif', 'Menyusun materi dan menjadi fasilitator pelatihan pengembangan kompetensi SDM ekonomi kreatif', 300],
            ['Fasilitasi Pengembangan Kompetensi Sumber Daya Manusia Ekonomi Kreatif', 'jf', 'Tersusunnya materi dan dokumen fasilitasi pengembangan kompetensi SDM ekonomi kreatif', 'Menyusun materi fasilitasi pengembangan kompetensi SDM ekonomi kreatif', 180],
            ['Pemberdayaan dan Pembinaan Masyarakat untuk Pengembangan Pariwisata', 'jf', 'Terlaksananya pembinaan terhadap pelaku ekonomi kreatif', 'Melakukan pembinaan terhadap pelaku ekonomi kreatif', 300],
            ['Pemberdayaan dan Pembinaan Masyarakat untuk Pengembangan Pariwisata', 'jf', 'Terlaksananya pembinaan terhadap pelaku ekonomi kreatif', 'Melakukan pendampingan kelompok masyarakat dalam pengembangan usaha kreatif', 240],
            ['Pemberdayaan dan Pembinaan Masyarakat untuk Pengembangan Pariwisata', 'jf', 'Tersusunnya laporan hasil pemberdayaan dan pembinaan masyarakat', 'Menyusun laporan hasil pemberdayaan dan pembinaan masyarakat', 240],
            ['Dukungan Fasilitasi Menghadapi Perkembangan Teknologi di Dunia Usaha', 'jf', 'Tersusunnya laporan hasil dukungan fasilitasi menghadapi perkembangan teknologi di dunia usaha', 'Menyusun laporan hasil dukungan fasilitasi menghadapi perkembangan teknologi di dunia usaha', 240],
            ['Dukungan Fasilitasi Menghadapi Perkembangan Teknologi di Dunia Usaha', 'jf', 'Terlaksananya pendampingan pelaku usaha dalam pemanfaatan teknologi dan pemasaran digital', 'Melakukan pendampingan pelaku usaha dalam pemanfaatan teknologi dan pemasaran digital', 240],
            ['Dukungan Fasilitasi Menghadapi Perkembangan Teknologi di Dunia Usaha', 'jf', 'Terlaksananya pendampingan pelaku usaha dalam pemanfaatan teknologi dan pemasaran digital', 'Memfasilitasi pendaftaran produk pelaku usaha ke marketplace', 180],
            ['Umum', 'jf', 'Terlaksananya koordinasi teknis dan penyusunan bahan pimpinan bidang ekonomi kreatif', 'Mengikuti sosialisasi/bimtek/rapat/pelatihan/diklat secara daring (zoom/google meet)', 180],
            ['Umum', 'jf', 'Terlaksananya koordinasi teknis dan penyusunan bahan pimpinan bidang ekonomi kreatif', 'Menghadiri rapat/FGD pembahasan dokumen dan program bidang', 180],
            ['Umum', 'jf', 'Terlaksananya koordinasi teknis dan penyusunan bahan pimpinan bidang ekonomi kreatif', 'Menyusun bahan paparan dan laporan capaian kinerja sub kegiatan', 120],
            ['Umum', 'jf', 'Terlaksananya koordinasi teknis dan penyusunan bahan pimpinan bidang ekonomi kreatif', 'Mengikuti apel pagi', 30],
            ['Umum', 'jf', 'Terlaksananya koordinasi teknis dan penyusunan bahan pimpinan bidang ekonomi kreatif', 'Menyiapkan bahan rapat dan menyusun notulensi rapat', 90],
            ['Umum', 'jf', 'Terlaksananya koordinasi teknis dan penyusunan bahan pimpinan bidang ekonomi kreatif', 'Menginput dan memutakhirkan data kegiatan pada aplikasi', 60],
            ['Umum', 'jf', 'Terlaksananya tugas direktif/penugasan khusus dari pimpinan sesuai arahan dan ketentuan yang berlaku', 'Melaksanakan tugas direktif/penugasan khusus dari pimpinan', 180],
            ['Fasilitasi Sertifikasi Kompetensi bagi Tenaga Kerja Bidang Pariwisata', 'staf', 'Terdatanya peserta sertifikasi kompetensi bidang pariwisata', 'Mendata calon peserta dan mengkonfirmasi kehadiran peserta sertifikasi', 120],
            ['Fasilitasi Sertifikasi Kompetensi bagi Tenaga Kerja Bidang Pariwisata', 'staf', 'Terdatanya peserta sertifikasi kompetensi bidang pariwisata', 'Menginput data peserta dan hasil sertifikasi kompetensi', 90],
            ['Fasilitasi Pengembangan Kompetensi Sumber Daya Manusia Ekonomi Kreatif', 'staf', 'Terdatanya peserta fasilitasi pengembangan kompetensi SDM ekonomi kreatif', 'Mendata calon peserta dan mengkonfirmasi kehadiran peserta pelatihan', 120],
            ['Fasilitasi Pengembangan Kompetensi Sumber Daya Manusia Ekonomi Kreatif', 'staf', 'Terdatanya peserta fasilitasi pengembangan kompetensi SDM ekonomi kreatif', 'Menginput data peserta dan hasil pelatihan', 90],
            ['Fasilitasi Pengembangan Kompetensi Sumber Daya Manusia Ekonomi Kreatif', 'staf', 'Terlaksananya dukungan administrasi pengembangan kompetensi SDM ekonomi kreatif', 'Menyiapkan undangan, daftar hadir, dan sertifikat pelatihan', 90],
            ['Fasilitasi Pengembangan Kompetensi Sumber Daya Manusia Ekonomi Kreatif', 'staf', 'Terlaksananya dukungan administrasi pengembangan kompetensi SDM ekonomi kreatif', 'Membantu pelaksanaan pelatihan/pembinaan masyarakat di lapangan', 300],
            ['Pemberdayaan dan Pembinaan Masyarakat untuk Pengembangan Pariwisata', 'staf', 'Terdatanya masyarakat/pelaku ekonomi kreatif penerima pembinaan', 'Mendata kelompok masyarakat/pelaku ekonomi kreatif penerima pembinaan', 120],
            ['Pemberdayaan dan Pembinaan Masyarakat untuk Pengembangan Pariwisata', 'staf', 'Terdatanya masyarakat/pelaku ekonomi kreatif penerima pembinaan', 'Menginput data kelompok binaan dan hasil kegiatan', 90],
            ['Pemberdayaan dan Pembinaan Masyarakat untuk Pengembangan Pariwisata', 'staf', 'Terlaksananya dukungan administrasi pemberdayaan dan pembinaan masyarakat', 'Membantu pelaksanaan pelatihan/pembinaan masyarakat di lapangan', 300],
            ['Dukungan Fasilitasi Menghadapi Perkembangan Teknologi di Dunia Usaha', 'staf', 'Terekapnya data pelaku usaha penerima dukungan fasilitasi teknologi', 'Menginput dan merekap data pelaku usaha penerima dukungan fasilitasi teknologi', 120],
            ['Dukungan Fasilitasi Menghadapi Perkembangan Teknologi di Dunia Usaha', 'staf', 'Terekapnya data pelaku usaha penerima dukungan fasilitasi teknologi', 'Menghubungi pelaku usaha untuk konfirmasi jadwal pendampingan', 30],
            ['Dukungan Fasilitasi Menghadapi Perkembangan Teknologi di Dunia Usaha', 'staf', 'Terlaksananya dukungan administrasi fasilitasi perkembangan teknologi di dunia usaha', 'Menyiapkan peralatan dokumentasi dan bahan pendampingan', 60],
            ['Umum', 'staf', 'Terlaksananya pelayanan administrasi dan pengelolaan arsip bidang ekonomi kreatif', 'Mengagendakan surat masuk dan surat keluar bidang', 30],
            ['Umum', 'staf', 'Terlaksananya pelayanan administrasi dan pengelolaan arsip bidang ekonomi kreatif', 'Menata dan mengarsipkan dokumen bidang', 60],
            ['Umum', 'staf', 'Terlaksananya pelayanan administrasi dan pengelolaan arsip bidang ekonomi kreatif', 'Membantu pengetikan dan penggandaan dokumen bidang', 60],
            ['Umum', 'staf', 'Terlaksananya pelayanan administrasi dan pengelolaan arsip bidang ekonomi kreatif', 'Menginput realisasi kegiatan dan capaian kinerja bidang', 90],
            ['Umum', 'staf', 'Terlaksananya pelayanan administrasi dan pengelolaan arsip bidang ekonomi kreatif', 'Melayani permintaan data dan informasi ekonomi kreatif', 60],
            ['Umum', 'staf', 'Terlaksananya pelayanan administrasi dan pengelolaan arsip bidang ekonomi kreatif', 'Mengikuti sosialisasi/bimtek/rapat secara daring (zoom/google meet)', 180],
            ['Umum', 'staf', 'Terlaksananya pelayanan administrasi dan pengelolaan arsip bidang ekonomi kreatif', 'Menghadiri rapat internal bidang', 120],
            ['Umum', 'staf', 'Terlaksananya pelayanan administrasi dan pengelolaan arsip bidang ekonomi kreatif', 'Mengikuti apel pagi', 30],
            ['Umum', 'staf', 'Terlaksananya pelayanan administrasi dan pengelolaan arsip bidang ekonomi kreatif', 'Menyiapkan kelengkapan rapat (ruang rapat, daftar hadir, dan konsumsi)', 45],
            ['Umum', 'staf', 'Terlaksananya pelayanan administrasi dan pengelolaan arsip bidang ekonomi kreatif', 'Melayani tamu dan pihak yang berkoordinasi ke bidang', 30],
            ['Umum', 'staf', 'Terlaksananya tugas direktif/penugasan khusus dari pimpinan sesuai arahan dan ketentuan yang berlaku', 'Melaksanakan tugas direktif/penugasan khusus dari pimpinan', 180],
            ['Pengembangan Sistem Pemasaran Berbasis Kekayaan Intelektual', 'kabid', 'Berkembangnya sistem pemasaran ekonomi kreatif berbasis kekayaan intelektual', 'Memeriksa dan memvalidasi dokumen hasil pengembangan sistem pemasaran ekonomi kreatif berbasis kekayaan intelektual', 60],
            ['Pengembangan Sistem Pemasaran Berbasis Kekayaan Intelektual', 'kabid', 'Berkembangnya sistem pemasaran ekonomi kreatif berbasis kekayaan intelektual', 'Melakukan koordinasi dengan perangkat daerah dan mitra terkait pemasaran produk ekonomi kreatif', 180],
            ['Fasilitasi penguatan Kekayaan Intelektual', 'kabid', 'Terlaksananya dukungan kegiatan untuk perluasan dan penguatan kekayaan intelektual', 'Membuka dan menutup kegiatan sosialisasi penguatan kekayaan intelektual', 60],
            ['Fasilitasi penguatan Kekayaan Intelektual', 'kabid', 'Terlaksananya dukungan kegiatan untuk perluasan dan penguatan kekayaan intelektual', 'Memimpin rapat/FGD pembahasan penguatan kekayaan intelektual pelaku ekonomi kreatif', 180],
            ['Fasilitasi penguatan Kekayaan Intelektual', 'kabid', 'Terlaksananya dukungan kegiatan untuk perluasan dan penguatan kekayaan intelektual', 'Menghadiri undangan dari Nagari, instansi, sekolah, dan lembaga terkait ekonomi kreatif', 120],
            ['Fasilitasi Pendaftaran Kekayaan Intelektual', 'kabid', 'Terlaksananya pencatatan hak cipta dan pendaftaran kekayaan intelektual kepada pelaku ekonomi kreatif', 'Memeriksa dan memvalidasi berkas pencatatan/pendaftaran kekayaan intelektual pelaku ekonomi kreatif', 60],
            ['Fasilitasi Pendaftaran Kekayaan Intelektual', 'kabid', 'Terlaksananya pencatatan hak cipta dan pendaftaran kekayaan intelektual kepada pelaku ekonomi kreatif', 'Melakukan koordinasi dan konsultasi dengan Kantor Wilayah Kemenkumham terkait kekayaan intelektual', 300],
            ['Pengembangan Sistem Pemasaran Berbasis Kekayaan Intelektual', 'jf', 'Tersusunnya dokumen hasil pengembangan sistem pemasaran ekonomi kreatif berbasis kekayaan intelektual', 'Menyusun dokumen hasil pengembangan sistem pemasaran ekonomi kreatif berbasis kekayaan intelektual', 240],
            ['Pengembangan Sistem Pemasaran Berbasis Kekayaan Intelektual', 'jf', 'Terlaksananya pengembangan dan pemutakhiran kanal pemasaran produk ekonomi kreatif berbasis kekayaan intelektual', 'Mengembangkan dan memperbarui kanal pemasaran digital produk ekonomi kreatif', 240],
            ['Pengembangan Sistem Pemasaran Berbasis Kekayaan Intelektual', 'jf', 'Terlaksananya pengembangan dan pemutakhiran kanal pemasaran produk ekonomi kreatif berbasis kekayaan intelektual', 'Mengkurasi dan mengunggah produk ekonomi kreatif ke kanal pemasaran/marketplace', 180],
            ['Fasilitasi penguatan Kekayaan Intelektual', 'jf', 'Terlaksananya sosialisasi dan pendampingan penguatan kekayaan intelektual bagi pelaku ekonomi kreatif', 'Melakukan sosialisasi dan pendampingan penguatan kekayaan intelektual bagi pelaku ekonomi kreatif', 300],
            ['Fasilitasi penguatan Kekayaan Intelektual', 'jf', 'Terlaksananya sosialisasi dan pendampingan penguatan kekayaan intelektual bagi pelaku ekonomi kreatif', 'Melakukan koordinasi teknis dengan mitra dan perangkat daerah terkait', 120],
            ['Fasilitasi penguatan Kekayaan Intelektual', 'jf', 'Tersusunnya dokumen hasil fasilitasi penguatan kekayaan intelektual', 'Menyusun dokumen hasil fasilitasi penguatan kekayaan intelektual', 180],
            ['Fasilitasi Pendaftaran Kekayaan Intelektual', 'jf', 'Terfasilitasinya pendaftaran kekayaan intelektual pelaku ekonomi kreatif', 'Memfasilitasi pencatatan hak cipta dan pendaftaran kekayaan industri pelaku ekonomi kreatif', 300],
            ['Fasilitasi Pendaftaran Kekayaan Intelektual', 'jf', 'Terfasilitasinya pendaftaran kekayaan intelektual pelaku ekonomi kreatif', 'Melakukan pendampingan pengisian formulir pendaftaran kekayaan intelektual', 180],
            ['Fasilitasi Pendaftaran Kekayaan Intelektual', 'jf', 'Tersusunnya dokumen hasil pencatatan dan pendaftaran kekayaan intelektual', 'Menyusun dokumen hasil pencatatan dan pendaftaran kekayaan intelektual', 180],
            ['Pengembangan Sistem Pemasaran Berbasis Kekayaan Intelektual', 'staf', 'Terinputnya data produk ekonomi kreatif pada sistem pemasaran berbasis kekayaan intelektual', 'Menginput data produk ekonomi kreatif ke sistem pemasaran', 120],
            ['Pengembangan Sistem Pemasaran Berbasis Kekayaan Intelektual', 'staf', 'Terinputnya data produk ekonomi kreatif pada sistem pemasaran berbasis kekayaan intelektual', 'Memperbarui data dan foto produk ekonomi kreatif pada kanal pemasaran', 90],
            ['Fasilitasi penguatan Kekayaan Intelektual', 'staf', 'Terdatanya pelaku ekonomi kreatif penerima fasilitasi penguatan kekayaan intelektual', 'Mendata pelaku ekonomi kreatif penerima fasilitasi penguatan kekayaan intelektual', 120],
            ['Fasilitasi penguatan Kekayaan Intelektual', 'staf', 'Terdatanya pelaku ekonomi kreatif penerima fasilitasi penguatan kekayaan intelektual', 'Menginput data penerima dan hasil fasilitasi penguatan kekayaan intelektual', 90],
            ['Fasilitasi Pendaftaran Kekayaan Intelektual', 'staf', 'Terkumpulnya berkas dan data pendaftaran kekayaan intelektual pelaku ekonomi kreatif', 'Mengumpulkan dan memeriksa kelengkapan berkas pendaftaran kekayaan intelektual', 120],
            ['Fasilitasi Pendaftaran Kekayaan Intelektual', 'staf', 'Terkumpulnya berkas dan data pendaftaran kekayaan intelektual pelaku ekonomi kreatif', 'Menginput data pendaftaran kekayaan intelektual pelaku ekonomi kreatif', 90],
        ];
        foreach ($rows as $r) {
            $raId = DB::table('rencana_aksis')
                ->where('bidang_id', $bidangId)->where('tahun', $tahun)->where('level', $r[1])
                ->where('sasaran_sub_kegiatan', $r[0])->where('rencana_aksi', $r[2])->value('id');
            if (!$raId) { continue; }
            DB::table('aktivitas')->updateOrInsert(
                ['rencana_aksi_id' => $raId, 'nama_aktivitas' => $r[3], 'user_id' => null],
                ['jabatan_id' => $jabatanPerLevel[$r[1]], 'bidang_id' => $bidangId, 'menit' => $r[4],
                 'status' => 'disetujui', 'created_at' => now(), 'updated_at' => now()]
            );
        }
    }
}
