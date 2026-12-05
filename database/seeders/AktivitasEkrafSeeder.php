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
        $jabatanPerLevel = ['kabid' => 9, 'jf' => [1, 3, 4, 5], 'staf' => [12, 13, 15, 16, 17, 19, 20, 21, 25]];
        $rows = [
            ['Fasilitasi Sertifikasi Kompetensi bagi Tenaga Kerja Bidang Pariwisata', 'kabid', 'Terfasilitasinya sertifikasi kompetensi bagi tenaga kerja bidang pariwisata', 'Membuka dan menutup kegiatan fasilitasi sertifikasi kompetensi tenaga kerja bidang pariwisata', 60],
            ['Fasilitasi Sertifikasi Kompetensi bagi Tenaga Kerja Bidang Pariwisata', 'kabid', 'Terfasilitasinya sertifikasi kompetensi bagi tenaga kerja bidang pariwisata', 'Memeriksa dan memvalidasi dokumen hasil fasilitasi sertifikasi kompetensi', 60],
            ['Fasilitasi Pengembangan Kompetensi Sumber Daya Manusia Ekonomi Kreatif', 'kabid', 'Terfasilitasinya pengembangan kompetensi sumber daya manusia ekonomi kreatif', 'Membuka dan menutup pelatihan/bimtek pengembangan kompetensi SDM ekonomi kreatif', 60],
            ['Fasilitasi Pengembangan Kompetensi Sumber Daya Manusia Ekonomi Kreatif', 'kabid', 'Terfasilitasinya pengembangan kompetensi sumber daya manusia ekonomi kreatif', 'Menjadi narasumber pada pelatihan/bimtek pelaku ekonomi kreatif', 180],
            ['Pemberdayaan dan Pembinaan Masyarakat untuk Pengembangan Pariwisata', 'kabid', 'Terlaksananya pemberdayaan dan pembinaan masyarakat untuk pengembangan pariwisata', 'Membuka dan menutup kegiatan pembinaan pelaku ekonomi kreatif', 60],
            ['Pemberdayaan dan Pembinaan Masyarakat untuk Pengembangan Pariwisata', 'kabid', 'Terlaksananya pemberdayaan dan pembinaan masyarakat untuk pengembangan pariwisata', 'Melakukan peninjauan dan monitoring langsung ke lapangan pada kelompok masyarakat/pelaku ekonomi kreatif binaan', 150],
            ['Pemberdayaan dan Pembinaan Masyarakat untuk Pengembangan Pariwisata', 'kabid', 'Terlaksananya pemberdayaan dan pembinaan masyarakat untuk pengembangan pariwisata', 'Menghadiri undangan dari Nagari, instansi, sekolah, dan lembaga terkait ekonomi kreatif', 120],
            ['Dukungan Fasilitasi Menghadapi Perkembangan Teknologi di Dunia Usaha', 'kabid', 'Terlaksananya dukungan fasilitasi menghadapi perkembangan teknologi di dunia usaha', 'Memeriksa dan memvalidasi laporan hasil dukungan fasilitasi perkembangan teknologi di dunia usaha', 60],
            ['Dukungan Fasilitasi Menghadapi Perkembangan Teknologi di Dunia Usaha', 'kabid', 'Terlaksananya dukungan fasilitasi menghadapi perkembangan teknologi di dunia usaha', 'Melakukan koordinasi dengan perangkat daerah dan mitra terkait pengembangan ekonomi kreatif', 180],
            ['Fasilitasi Sertifikasi Kompetensi bagi Tenaga Kerja Bidang Pariwisata', 'jf', 'Tersusunnya dokumen fasilitasi sertifikasi kompetensi bagi tenaga kerja bidang pariwisata', 'Menyusun dokumen dan bahan fasilitasi sertifikasi kompetensi tenaga kerja bidang pariwisata', 150],
            ['Fasilitasi Sertifikasi Kompetensi bagi Tenaga Kerja Bidang Pariwisata', 'jf', 'Terlaksananya pendampingan peserta sertifikasi kompetensi bidang pariwisata', 'Melakukan pendampingan peserta sertifikasi kompetensi bidang pariwisata', 150],
            ['Fasilitasi Sertifikasi Kompetensi bagi Tenaga Kerja Bidang Pariwisata', 'jf', 'Terlaksananya pendampingan peserta sertifikasi kompetensi bidang pariwisata', 'Melakukan koordinasi teknis dengan lembaga sertifikasi profesi dan peserta sertifikasi', 120],
            ['Fasilitasi Pengembangan Kompetensi Sumber Daya Manusia Ekonomi Kreatif', 'jf', 'Terlaksananya pelatihan/bimbingan teknis pengembangan kompetensi SDM ekonomi kreatif', 'Melakukan pelatihan/bimbingan teknis bagi pelaku ekonomi kreatif', 180],
            ['Fasilitasi Pengembangan Kompetensi Sumber Daya Manusia Ekonomi Kreatif', 'jf', 'Terlaksananya pelatihan/bimbingan teknis pengembangan kompetensi SDM ekonomi kreatif', 'Menyusun materi dan menjadi fasilitator pelatihan pengembangan kompetensi SDM ekonomi kreatif', 180],
            ['Fasilitasi Pengembangan Kompetensi Sumber Daya Manusia Ekonomi Kreatif', 'jf', 'Tersusunnya materi dan dokumen fasilitasi pengembangan kompetensi SDM ekonomi kreatif', 'Menyusun materi fasilitasi pengembangan kompetensi SDM ekonomi kreatif', 180],
            ['Pemberdayaan dan Pembinaan Masyarakat untuk Pengembangan Pariwisata', 'jf', 'Terlaksananya pembinaan terhadap pelaku ekonomi kreatif', 'Melakukan pembinaan terhadap pelaku ekonomi kreatif', 180],
            ['Pemberdayaan dan Pembinaan Masyarakat untuk Pengembangan Pariwisata', 'jf', 'Terlaksananya pembinaan terhadap pelaku ekonomi kreatif', 'Melakukan pendampingan kelompok masyarakat dalam pengembangan usaha kreatif', 150],
            ['Pemberdayaan dan Pembinaan Masyarakat untuk Pengembangan Pariwisata', 'jf', 'Tersusunnya laporan hasil pemberdayaan dan pembinaan masyarakat', 'Menyusun laporan hasil pemberdayaan dan pembinaan masyarakat', 150],
            ['Dukungan Fasilitasi Menghadapi Perkembangan Teknologi di Dunia Usaha', 'jf', 'Tersusunnya laporan hasil dukungan fasilitasi menghadapi perkembangan teknologi di dunia usaha', 'Menyusun laporan hasil dukungan fasilitasi menghadapi perkembangan teknologi di dunia usaha', 150],
            ['Dukungan Fasilitasi Menghadapi Perkembangan Teknologi di Dunia Usaha', 'jf', 'Terlaksananya pendampingan pelaku usaha dalam pemanfaatan teknologi dan pemasaran digital', 'Melakukan pendampingan pelaku usaha dalam pemanfaatan teknologi dan pemasaran digital', 150],
            ['Dukungan Fasilitasi Menghadapi Perkembangan Teknologi di Dunia Usaha', 'jf', 'Terlaksananya pendampingan pelaku usaha dalam pemanfaatan teknologi dan pemasaran digital', 'Memfasilitasi pendaftaran produk pelaku usaha ke marketplace', 180],
            ['Fasilitasi Sertifikasi Kompetensi bagi Tenaga Kerja Bidang Pariwisata', 'staf', 'Terdatanya peserta sertifikasi kompetensi bidang pariwisata', 'Mendata calon peserta dan mengkonfirmasi kehadiran peserta sertifikasi', 120],
            ['Fasilitasi Sertifikasi Kompetensi bagi Tenaga Kerja Bidang Pariwisata', 'staf', 'Terdatanya peserta sertifikasi kompetensi bidang pariwisata', 'Menginput data peserta dan hasil sertifikasi kompetensi', 90],
            ['Fasilitasi Pengembangan Kompetensi Sumber Daya Manusia Ekonomi Kreatif', 'staf', 'Terdatanya peserta fasilitasi pengembangan kompetensi SDM ekonomi kreatif', 'Mendata calon peserta dan mengkonfirmasi kehadiran peserta pelatihan', 120],
            ['Fasilitasi Pengembangan Kompetensi Sumber Daya Manusia Ekonomi Kreatif', 'staf', 'Terdatanya peserta fasilitasi pengembangan kompetensi SDM ekonomi kreatif', 'Menginput data peserta dan hasil pelatihan', 90],
            ['Fasilitasi Pengembangan Kompetensi Sumber Daya Manusia Ekonomi Kreatif', 'staf', 'Terlaksananya dukungan administrasi pengembangan kompetensi SDM ekonomi kreatif', 'Menyiapkan undangan, daftar hadir, dan sertifikat pelatihan', 90],
            ['Fasilitasi Pengembangan Kompetensi Sumber Daya Manusia Ekonomi Kreatif', 'staf', 'Terlaksananya dukungan administrasi pengembangan kompetensi SDM ekonomi kreatif', 'Membantu pelaksanaan pelatihan/pembinaan masyarakat di lapangan', 180],
            ['Pemberdayaan dan Pembinaan Masyarakat untuk Pengembangan Pariwisata', 'staf', 'Terdatanya masyarakat/pelaku ekonomi kreatif penerima pembinaan', 'Mendata kelompok masyarakat/pelaku ekonomi kreatif penerima pembinaan', 120],
            ['Pemberdayaan dan Pembinaan Masyarakat untuk Pengembangan Pariwisata', 'staf', 'Terdatanya masyarakat/pelaku ekonomi kreatif penerima pembinaan', 'Menginput data kelompok binaan dan hasil kegiatan', 90],
            ['Pemberdayaan dan Pembinaan Masyarakat untuk Pengembangan Pariwisata', 'staf', 'Terlaksananya dukungan administrasi pemberdayaan dan pembinaan masyarakat', 'Membantu pelaksanaan pelatihan/pembinaan masyarakat di lapangan', 180],
            ['Dukungan Fasilitasi Menghadapi Perkembangan Teknologi di Dunia Usaha', 'staf', 'Terekapnya data pelaku usaha penerima dukungan fasilitasi teknologi', 'Menginput dan merekap data pelaku usaha penerima dukungan fasilitasi teknologi', 120],
            ['Dukungan Fasilitasi Menghadapi Perkembangan Teknologi di Dunia Usaha', 'staf', 'Terekapnya data pelaku usaha penerima dukungan fasilitasi teknologi', 'Menghubungi pelaku usaha untuk konfirmasi jadwal pendampingan', 30],
            ['Dukungan Fasilitasi Menghadapi Perkembangan Teknologi di Dunia Usaha', 'staf', 'Terlaksananya dukungan administrasi fasilitasi perkembangan teknologi di dunia usaha', 'Menyiapkan peralatan dokumentasi dan bahan pendampingan', 60],
            ['Pengembangan Sistem Pemasaran Berbasis Kekayaan Intelektual', 'kabid', 'Berkembangnya sistem pemasaran ekonomi kreatif berbasis kekayaan intelektual', 'Memeriksa dan memvalidasi dokumen hasil pengembangan sistem pemasaran ekonomi kreatif berbasis kekayaan intelektual', 60],
            ['Pengembangan Sistem Pemasaran Berbasis Kekayaan Intelektual', 'kabid', 'Berkembangnya sistem pemasaran ekonomi kreatif berbasis kekayaan intelektual', 'Melakukan koordinasi dengan perangkat daerah dan mitra terkait pemasaran produk ekonomi kreatif', 180],
            ['Fasilitasi penguatan Kekayaan Intelektual', 'kabid', 'Terlaksananya dukungan kegiatan untuk perluasan dan penguatan kekayaan intelektual', 'Membuka dan menutup kegiatan sosialisasi penguatan kekayaan intelektual', 60],
            ['Fasilitasi penguatan Kekayaan Intelektual', 'kabid', 'Terlaksananya dukungan kegiatan untuk perluasan dan penguatan kekayaan intelektual', 'Memimpin rapat/FGD pembahasan penguatan kekayaan intelektual pelaku ekonomi kreatif', 180],
            ['Fasilitasi penguatan Kekayaan Intelektual', 'kabid', 'Terlaksananya dukungan kegiatan untuk perluasan dan penguatan kekayaan intelektual', 'Menghadiri undangan dari Nagari, instansi, sekolah, dan lembaga terkait ekonomi kreatif', 120],
            ['Fasilitasi Pendaftaran Kekayaan Intelektual', 'kabid', 'Terlaksananya pencatatan hak cipta dan pendaftaran kekayaan intelektual kepada pelaku ekonomi kreatif', 'Memeriksa dan memvalidasi berkas pencatatan/pendaftaran kekayaan intelektual pelaku ekonomi kreatif', 60],
            ['Fasilitasi Pendaftaran Kekayaan Intelektual', 'kabid', 'Terlaksananya pencatatan hak cipta dan pendaftaran kekayaan intelektual kepada pelaku ekonomi kreatif', 'Melakukan koordinasi dan konsultasi dengan Kantor Wilayah Kemenkumham terkait kekayaan intelektual', 180],
            ['Pengembangan Sistem Pemasaran Berbasis Kekayaan Intelektual', 'jf', 'Tersusunnya dokumen hasil pengembangan sistem pemasaran ekonomi kreatif berbasis kekayaan intelektual', 'Menyusun dokumen hasil pengembangan sistem pemasaran ekonomi kreatif berbasis kekayaan intelektual', 150],
            ['Pengembangan Sistem Pemasaran Berbasis Kekayaan Intelektual', 'jf', 'Terlaksananya pengembangan dan pemutakhiran kanal pemasaran produk ekonomi kreatif berbasis kekayaan intelektual', 'Mengembangkan dan memperbarui kanal pemasaran digital produk ekonomi kreatif', 150],
            ['Pengembangan Sistem Pemasaran Berbasis Kekayaan Intelektual', 'jf', 'Terlaksananya pengembangan dan pemutakhiran kanal pemasaran produk ekonomi kreatif berbasis kekayaan intelektual', 'Mengurasi dan mengunggah produk ekonomi kreatif ke kanal pemasaran/marketplace', 180],
            ['Fasilitasi penguatan Kekayaan Intelektual', 'jf', 'Terlaksananya sosialisasi dan pendampingan penguatan kekayaan intelektual bagi pelaku ekonomi kreatif', 'Melakukan sosialisasi dan pendampingan penguatan kekayaan intelektual bagi pelaku ekonomi kreatif', 180],
            ['Fasilitasi penguatan Kekayaan Intelektual', 'jf', 'Terlaksananya sosialisasi dan pendampingan penguatan kekayaan intelektual bagi pelaku ekonomi kreatif', 'Melakukan koordinasi teknis dengan mitra dan perangkat daerah terkait', 120],
            ['Fasilitasi penguatan Kekayaan Intelektual', 'jf', 'Tersusunnya dokumen hasil fasilitasi penguatan kekayaan intelektual', 'Menyusun dokumen hasil fasilitasi penguatan kekayaan intelektual', 180],
            ['Fasilitasi Pendaftaran Kekayaan Intelektual', 'jf', 'Terfasilitasinya pendaftaran kekayaan intelektual pelaku ekonomi kreatif', 'Memfasilitasi pencatatan hak cipta dan pendaftaran kekayaan industri pelaku ekonomi kreatif', 180],
            ['Fasilitasi Pendaftaran Kekayaan Intelektual', 'jf', 'Terfasilitasinya pendaftaran kekayaan intelektual pelaku ekonomi kreatif', 'Melakukan pendampingan pengisian formulir pendaftaran kekayaan intelektual', 180],
            ['Fasilitasi Pendaftaran Kekayaan Intelektual', 'jf', 'Tersusunnya dokumen hasil pencatatan dan pendaftaran kekayaan intelektual', 'Menyusun dokumen hasil pencatatan dan pendaftaran kekayaan intelektual', 180],
            ['Pengembangan Sistem Pemasaran Berbasis Kekayaan Intelektual', 'staf', 'Terinputnya data produk ekonomi kreatif pada sistem pemasaran berbasis kekayaan intelektual', 'Menginput data produk ekonomi kreatif ke sistem pemasaran', 120],
            ['Pengembangan Sistem Pemasaran Berbasis Kekayaan Intelektual', 'staf', 'Terinputnya data produk ekonomi kreatif pada sistem pemasaran berbasis kekayaan intelektual', 'Memperbarui data dan foto produk ekonomi kreatif pada kanal pemasaran', 90],
            ['Fasilitasi penguatan Kekayaan Intelektual', 'staf', 'Terdatanya pelaku ekonomi kreatif penerima fasilitasi penguatan kekayaan intelektual', 'Mendata pelaku ekonomi kreatif penerima fasilitasi penguatan kekayaan intelektual', 120],
            ['Fasilitasi penguatan Kekayaan Intelektual', 'staf', 'Terdatanya pelaku ekonomi kreatif penerima fasilitasi penguatan kekayaan intelektual', 'Menginput data penerima dan hasil fasilitasi penguatan kekayaan intelektual', 90],
            ['Fasilitasi Pendaftaran Kekayaan Intelektual', 'staf', 'Terkumpulnya berkas dan data pendaftaran kekayaan intelektual pelaku ekonomi kreatif', 'Mengumpulkan dan memeriksa kelengkapan berkas pendaftaran kekayaan intelektual', 120],
            ['Fasilitasi Pendaftaran Kekayaan Intelektual', 'staf', 'Terkumpulnya berkas dan data pendaftaran kekayaan intelektual pelaku ekonomi kreatif', 'Menginput data pendaftaran kekayaan intelektual pelaku ekonomi kreatif', 90],
            // Tambahan rantai SPJ dan ACC Kabid (perbaikan 6 Desember 2026)
            ['Fasilitasi Sertifikasi Kompetensi bagi Tenaga Kerja Bidang Pariwisata', 'kabid', 'Terfasilitasinya sertifikasi kompetensi bagi tenaga kerja bidang pariwisata', 'Melakukan persetujuan akhir (ACC) dokumen/hasil pekerjaan bidang sebelum diteruskan ke Kepala Dinas', 30],
            ['Fasilitasi Sertifikasi Kompetensi bagi Tenaga Kerja Bidang Pariwisata', 'jf', 'Tersusunnya dokumen fasilitasi sertifikasi kompetensi bagi tenaga kerja bidang pariwisata', 'Menyusun SPJ belanja sub kegiatan', 150],
            ['Fasilitasi Sertifikasi Kompetensi bagi Tenaga Kerja Bidang Pariwisata', 'staf', 'Terdatanya peserta sertifikasi kompetensi bidang pariwisata', 'Menyiapkan dokumen pendukung SPJ sub kegiatan', 120],
            ['Fasilitasi Pengembangan Kompetensi Sumber Daya Manusia Ekonomi Kreatif', 'kabid', 'Terfasilitasinya pengembangan kompetensi sumber daya manusia ekonomi kreatif', 'Melakukan persetujuan akhir (ACC) dokumen/hasil pekerjaan bidang sebelum diteruskan ke Kepala Dinas', 30],
            ['Fasilitasi Pengembangan Kompetensi Sumber Daya Manusia Ekonomi Kreatif', 'jf', 'Terlaksananya pelatihan/bimbingan teknis pengembangan kompetensi SDM ekonomi kreatif', 'Menyusun SPJ belanja sub kegiatan', 150],
            ['Fasilitasi Pengembangan Kompetensi Sumber Daya Manusia Ekonomi Kreatif', 'staf', 'Terlaksananya dukungan administrasi pengembangan kompetensi SDM ekonomi kreatif', 'Menyiapkan dokumen pendukung SPJ sub kegiatan', 120],
            ['Pemberdayaan dan Pembinaan Masyarakat untuk Pengembangan Pariwisata', 'kabid', 'Terlaksananya pemberdayaan dan pembinaan masyarakat untuk pengembangan pariwisata', 'Melakukan persetujuan akhir (ACC) dokumen/hasil pekerjaan bidang sebelum diteruskan ke Kepala Dinas', 30],
            ['Pemberdayaan dan Pembinaan Masyarakat untuk Pengembangan Pariwisata', 'jf', 'Tersusunnya laporan hasil pemberdayaan dan pembinaan masyarakat', 'Menyusun SPJ belanja sub kegiatan', 150],
            ['Pemberdayaan dan Pembinaan Masyarakat untuk Pengembangan Pariwisata', 'staf', 'Terlaksananya dukungan administrasi pemberdayaan dan pembinaan masyarakat', 'Menyiapkan dokumen pendukung SPJ sub kegiatan', 120],
            ['Dukungan Fasilitasi Menghadapi Perkembangan Teknologi di Dunia Usaha', 'kabid', 'Terlaksananya dukungan fasilitasi menghadapi perkembangan teknologi di dunia usaha', 'Melakukan persetujuan akhir (ACC) dokumen/hasil pekerjaan bidang sebelum diteruskan ke Kepala Dinas', 30],
            ['Dukungan Fasilitasi Menghadapi Perkembangan Teknologi di Dunia Usaha', 'jf', 'Tersusunnya laporan hasil dukungan fasilitasi menghadapi perkembangan teknologi di dunia usaha', 'Menyusun SPJ belanja sub kegiatan', 150],
            ['Dukungan Fasilitasi Menghadapi Perkembangan Teknologi di Dunia Usaha', 'staf', 'Terlaksananya dukungan administrasi fasilitasi perkembangan teknologi di dunia usaha', 'Menyiapkan dokumen pendukung SPJ sub kegiatan', 120],
            ['Pengembangan Sistem Pemasaran Berbasis Kekayaan Intelektual', 'kabid', 'Berkembangnya sistem pemasaran ekonomi kreatif berbasis kekayaan intelektual', 'Melakukan persetujuan akhir (ACC) dokumen/hasil pekerjaan bidang sebelum diteruskan ke Kepala Dinas', 30],
            ['Pengembangan Sistem Pemasaran Berbasis Kekayaan Intelektual', 'jf', 'Tersusunnya dokumen hasil pengembangan sistem pemasaran ekonomi kreatif berbasis kekayaan intelektual', 'Menyusun SPJ belanja sub kegiatan', 150],
            ['Pengembangan Sistem Pemasaran Berbasis Kekayaan Intelektual', 'staf', 'Terinputnya data produk ekonomi kreatif pada sistem pemasaran berbasis kekayaan intelektual', 'Menyiapkan dokumen pendukung SPJ sub kegiatan', 120],
            ['Fasilitasi penguatan Kekayaan Intelektual', 'kabid', 'Terlaksananya dukungan kegiatan untuk perluasan dan penguatan kekayaan intelektual', 'Melakukan persetujuan akhir (ACC) dokumen/hasil pekerjaan bidang sebelum diteruskan ke Kepala Dinas', 30],
            ['Fasilitasi penguatan Kekayaan Intelektual', 'jf', 'Terlaksananya sosialisasi dan pendampingan penguatan kekayaan intelektual bagi pelaku ekonomi kreatif', 'Menyusun SPJ belanja sub kegiatan', 150],
            ['Fasilitasi penguatan Kekayaan Intelektual', 'staf', 'Terdatanya pelaku ekonomi kreatif penerima fasilitasi penguatan kekayaan intelektual', 'Menyiapkan dokumen pendukung SPJ sub kegiatan', 120],
            ['Fasilitasi Pendaftaran Kekayaan Intelektual', 'kabid', 'Terlaksananya pencatatan hak cipta dan pendaftaran kekayaan intelektual kepada pelaku ekonomi kreatif', 'Melakukan persetujuan akhir (ACC) dokumen/hasil pekerjaan bidang sebelum diteruskan ke Kepala Dinas', 30],
            ['Fasilitasi Pendaftaran Kekayaan Intelektual', 'jf', 'Terfasilitasinya pendaftaran kekayaan intelektual pelaku ekonomi kreatif', 'Menyusun SPJ belanja sub kegiatan', 150],
            ['Fasilitasi Pendaftaran Kekayaan Intelektual', 'staf', 'Terkumpulnya berkas dan data pendaftaran kekayaan intelektual pelaku ekonomi kreatif', 'Menyiapkan dokumen pendukung SPJ sub kegiatan', 120],
        ];
        foreach ($rows as $r) {
            $raId = DB::table('rencana_aksis')
                ->where('bidang_id', $bidangId)->where('tahun', $tahun)->where('level', $r[1])
                ->where('sasaran_sub_kegiatan', $r[0])->where('rencana_aksi', $r[2])->value('id');
            if (!$raId) { continue; }
            foreach ((array) $jabatanPerLevel[$r[1]] as $jabatanId) {
                DB::table('aktivitas')->updateOrInsert(
                    ['rencana_aksi_id' => $raId, 'nama_aktivitas' => $r[3], 'user_id' => null, 'jabatan_id' => $jabatanId],
                    ['bidang_id' => $bidangId, 'menit' => $r[4],
                     'status' => 'disetujui', 'created_at' => now(), 'updated_at' => now()]
                );
            }
        }
    }
}
