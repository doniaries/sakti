<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AktivitasSekretariatSeeder extends Seeder
{
    public function run(): void
    {
        $bidangId = 1;
        $tahun = 2026;
        $jabatanPerLevel = ['kabid' => 24, 'kasubbag' => 11, 'jf' => [3, 4, 5, 23], 'staf' => [12, 13, 15, 16, 17, 19, 20, 21, 25]];
        $rows = [
            ['Terlaksananya gaji pegawai yang dibayarkan', 'kabid', 'Terlaksananya pembayaran gaji pegawai tepat waktu', 'Memeriksa dan menyetujui SPP gaji pegawai', 60],
            ['Terlaksananya gaji pegawai yang dibayarkan', 'kabid', 'Terlaksananya pembayaran gaji pegawai tepat waktu', 'Memvalidasi amprah gaji dan daftar pembayaran gaji pegawai', 60],
            ['Terlaksananya gaji pegawai yang dibayarkan', 'kabid', 'Terlaksananya pembayaran gaji pegawai tepat waktu', 'Melakukan persetujuan akhir (ACC) dokumen keuangan sebelum diteruskan ke Kepala Dinas', 30],
            ['Terlaksananya gaji pegawai yang dibayarkan', 'kabid', 'Terlaksananya pembayaran gaji pegawai tepat waktu', 'Memeriksa dan memaraf SPJ gaji pegawai lingkup sekretariat', 60],
            ['Terlaksananya Pelaporan keuangan yang dilaksanakan sesuai standar', 'kabid', 'Terlaksananya pelaporan keuangan yang dilaksanakan sesuai standar', 'Memeriksa dan memvalidasi laporan keuangan perangkat daerah', 120],
            ['Terlaksananya Pelaporan keuangan yang dilaksanakan sesuai standar', 'kabid', 'Terlaksananya pelaporan keuangan yang dilaksanakan sesuai standar', 'Memaparkan laporan keuangan kepada pimpinan', 120],
            ['Terlaksananya Pelaporan keuangan yang dilaksanakan sesuai standar', 'kabid', 'Terlaksananya pelaporan keuangan yang dilaksanakan sesuai standar', 'Melakukan persetujuan akhir (ACC) dokumen keuangan sebelum diteruskan ke Kepala Dinas', 30],
            ['Terlaksananya Pelaporan keuangan yang dilaksanakan sesuai standar', 'kabid', 'Terlaksananya pelaporan keuangan yang dilaksanakan sesuai standar', 'Memeriksa dan memaraf SPJ belanja lingkup sekretariat', 90],
            ['Terlaksananya Penyusunan dokumen perencanaan di Internal Organisasi', 'kabid', 'Terlaksananya penyusunan dokumen perencanaan di internal organisasi', 'Memimpin rapat/FGD pembahasan dokumen perencanaan perangkat daerah', 180],
            ['Terlaksananya Penyusunan dokumen perencanaan di Internal Organisasi', 'kabid', 'Terlaksananya penyusunan dokumen perencanaan di internal organisasi', 'Memeriksa dan memvalidasi dokumen perencanaan (Renstra, Renja, RKA)', 120],
            ['Terlaksananya Penyusunan dokumen perencanaan di Internal Organisasi', 'kabid', 'Terlaksananya penyusunan dokumen perencanaan di internal organisasi', 'Memaparkan dokumen perencanaan kepada pimpinan/Bappeda', 120],
            ['Terlaksananya Penyusunan LKjIP', 'kabid', 'Terlaksananya penyusunan LKjIP perangkat daerah', 'Memeriksa dan memvalidasi dokumen LKjIP perangkat daerah', 120],
            ['Terlaksananya Penyusunan LKjIP', 'kabid', 'Terlaksananya penyusunan LKjIP perangkat daerah', 'Mengarahkan tindak lanjut rekomendasi LHE SAKIP', 60],
            ['Terlaksananya Penyusunan LKjIP', 'kabid', 'Terlaksananya penyusunan LKjIP perangkat daerah', 'Memaparkan capaian kinerja kepada pimpinan', 120],
            ['Terselenggaranya walidata sektoral', 'kabid', 'Terselenggaranya walidata sektoral perangkat daerah', 'Memvalidasi data sektoral sebelum dipublikasikan', 60],
            ['Terselenggaranya walidata sektoral', 'kabid', 'Terselenggaranya walidata sektoral perangkat daerah', 'Memimpin rapat koordinasi walidata dan PPID', 120],
            ['Terlaksananya pemenuhan layanan administrasi kepegawaian', 'kabid', 'Terlaksananya pemenuhan layanan administrasi kepegawaian', 'Memeriksa dan menandatangani dokumen administrasi kepegawaian', 60],
            ['Terlaksananya pemenuhan layanan administrasi kepegawaian', 'kabid', 'Terlaksananya pemenuhan layanan administrasi kepegawaian', 'Memimpin rapat koordinasi layanan sekretariat', 120],
            ['Terlaksananya pemenuhan layanan administrasi Umum', 'kabid', 'Terlaksananya pemenuhan layanan administrasi umum', 'Memeriksa dan menandatangani surat dan dokumen administrasi umum', 60],
            ['Terlaksananya pemenuhan layanan administrasi Umum', 'kabid', 'Terlaksananya pemenuhan layanan administrasi umum', 'Mengarahkan pengelolaan ketatausahaan dan kerumahtanggaan kantor', 45],
            ['Terlaksananya Pemenuhan layanan Jasa Kantor', 'kabid', 'Terlaksananya pemenuhan layanan jasa kantor', 'Memeriksa dan menyetujui kebutuhan layanan jasa kantor', 60],
            ['Terlaksananya Pemenuhan layanan Jasa Kantor', 'kabid', 'Terlaksananya pemenuhan layanan jasa kantor', 'Melakukan persetujuan akhir (ACC) dokumen pengadaan jasa kantor', 30],
            ['Terlaksananya Pemenuhan layanan Jasa Kantor', 'kabid', 'Terlaksananya pemenuhan layanan jasa kantor', 'Memeriksa dan memaraf SPJ belanja jasa kantor lingkup sekretariat', 60],
            ['Terlaksananya pemenuhan BMD organisasi', 'kabid', 'Terlaksananya pemenuhan BMD organisasi', 'Memeriksa dan menyetujui rencana kebutuhan BMD', 60],
            ['Terlaksananya pemenuhan BMD organisasi', 'kabid', 'Terlaksananya pemenuhan BMD organisasi', 'Melakukan persetujuan akhir (ACC) dokumen pengadaan BMD', 30],
            ['Terlaksananya pemenuhan BMD organisasi', 'kabid', 'Terlaksananya pemenuhan BMD organisasi', 'Memimpin rapat koordinasi pengelolaan BMD', 120],
            ['Terlaksananya pemenuhan BMD organisasi', 'kabid', 'Terlaksananya pemenuhan BMD organisasi', 'Memeriksa dan memaraf SPJ pengadaan BMD lingkup sekretariat', 60],
            ['Terlaksananya terpeliharanya BMD organisasi', 'kabid', 'Terlaksananya pemeliharaan BMD organisasi', 'Melakukan peninjauan kondisi BMD dan menyetujui rencana pemeliharaan', 120],
            ['Terlaksananya terpeliharanya BMD organisasi', 'kabid', 'Terlaksananya pemeliharaan BMD organisasi', 'Memeriksa hasil pemeliharaan BMD', 60],
            ['Terlaksananya gaji pegawai yang dibayarkan', 'jf', 'Tersusunnya dokumen SPP dan amprah gaji pegawai', 'Menyusun dokumen SPP gaji pegawai', 180],
            ['Terlaksananya gaji pegawai yang dibayarkan', 'jf', 'Tersusunnya dokumen SPP dan amprah gaji pegawai', 'Menyusun amprah gaji dan daftar gaji pegawai', 180],
            ['Terlaksananya gaji pegawai yang dibayarkan', 'jf', 'Tersusunnya dokumen SPP dan amprah gaji pegawai', 'Menyusun SPJ gaji pegawai', 180],
            ['Terlaksananya gaji pegawai yang dibayarkan', 'jf', 'Terlaksananya verifikasi kelengkapan berkas pembayaran gaji', 'Memverifikasi kelengkapan berkas pembayaran gaji pegawai', 120],
            ['Terlaksananya gaji pegawai yang dibayarkan', 'jf', 'Terlaksananya verifikasi kelengkapan berkas pembayaran gaji', 'Melakukan rekonsiliasi data gaji dengan data kepegawaian', 120],
            ['Terlaksananya Pelaporan keuangan yang dilaksanakan sesuai standar', 'jf', 'Tersusunnya laporan keuangan perangkat daerah sesuai standar', 'Menyusun laporan keuangan perangkat daerah', 180],
            ['Terlaksananya Pelaporan keuangan yang dilaksanakan sesuai standar', 'jf', 'Terlaksananya rekonsiliasi dan verifikasi data keuangan', 'Melakukan rekonsiliasi data keuangan dengan bidang dan bendahara', 180],
            ['Terlaksananya Pelaporan keuangan yang dilaksanakan sesuai standar', 'jf', 'Terlaksananya rekonsiliasi dan verifikasi data keuangan', 'Memverifikasi kelengkapan dokumen pertanggungjawaban keuangan', 120],
            ['Terlaksananya Pelaporan keuangan yang dilaksanakan sesuai standar', 'jf', 'Terlaksananya rekonsiliasi dan verifikasi data keuangan', 'Menyusun SPJ belanja perangkat daerah', 150],
            ['Terlaksananya Penyusunan dokumen perencanaan di Internal Organisasi', 'jf', 'Tersusunnya dokumen perencanaan perangkat daerah', 'Menyusun dokumen perencanaan perangkat daerah (Renstra, Renja, RKA)', 180],
            ['Terlaksananya Penyusunan dokumen perencanaan di Internal Organisasi', 'jf', 'Tersusunnya dokumen perencanaan perangkat daerah', 'Menyusun dokumen pengendalian internal (RTP, SPIP)', 150],
            ['Terlaksananya Penyusunan dokumen perencanaan di Internal Organisasi', 'jf', 'Terlaksananya pengumpulan dan analisis data perencanaan', 'Menganalisis data capaian kinerja untuk bahan perencanaan', 180],
            ['Terlaksananya Penyusunan dokumen perencanaan di Internal Organisasi', 'jf', 'Terlaksananya pengumpulan dan analisis data perencanaan', 'Melakukan koordinasi teknis dengan bidang untuk bahan perencanaan', 120],
            ['Terlaksananya Penyusunan LKjIP', 'jf', 'Tersusunnya dokumen LKjIP perangkat daerah', 'Menyusun dokumen LKjIP perangkat daerah', 180],
            ['Terlaksananya Penyusunan LKjIP', 'jf', 'Tersusunnya dokumen LKjIP perangkat daerah', 'Menyusun rencana tindak lanjut (RTL) rekomendasi LHE SAKIP', 180],
            ['Terlaksananya Penyusunan LKjIP', 'jf', 'Terlaksananya pengumpulan data capaian kinerja perangkat daerah', 'Mengumpulkan dan memverifikasi data capaian kinerja dari bidang', 180],
            ['Terselenggaranya walidata sektoral', 'jf', 'Tersedianya data sektoral yang mutakhir dan terverifikasi', 'Mengelola dan memperbarui data sektoral pada portal walidata', 180],
            ['Terselenggaranya walidata sektoral', 'jf', 'Tersedianya data sektoral yang mutakhir dan terverifikasi', 'Memverifikasi data sektoral dari bidang selaku produsen data', 120],
            ['Terselenggaranya walidata sektoral', 'jf', 'Terlaksananya layanan informasi publik (PPID)', 'Melayani dan menindaklanjuti permohonan informasi publik (PPID)', 60],
            ['Terselenggaranya walidata sektoral', 'jf', 'Terlaksananya layanan informasi publik (PPID)', 'Menyusun daftar informasi publik perangkat daerah', 120],
            ['Terlaksananya pemenuhan layanan administrasi kepegawaian', 'jf', 'Terlaksananya pemrosesan administrasi kepegawaian pegawai', 'Memproses administrasi kepegawaian (kenaikan pangkat, KGB, cuti, pensiun)', 180],
            ['Terlaksananya pemenuhan layanan administrasi kepegawaian', 'jf', 'Terlaksananya pemrosesan administrasi kepegawaian pegawai', 'Memperbarui data kepegawaian pada sistem informasi kepegawaian', 120],
            ['Terlaksananya pemenuhan layanan administrasi kepegawaian', 'jf', 'Tersusunnya laporan layanan administrasi kepegawaian', 'Menyusun laporan layanan administrasi kepegawaian', 120],
            ['Terlaksananya pemenuhan layanan administrasi Umum', 'jf', 'Terlaksananya pengelolaan surat menyurat dan ketatausahaan', 'Memantau dan mengevaluasi pengelolaan surat masuk dan surat keluar perangkat daerah', 120],
            ['Terlaksananya pemenuhan layanan administrasi Umum', 'jf', 'Terlaksananya pengelolaan surat menyurat dan ketatausahaan', 'Mengoordinasikan agenda pimpinan dan ketatausahaan kantor', 120],
            ['Terlaksananya pemenuhan layanan administrasi Umum', 'jf', 'Tersusunnya laporan administrasi umum kantor', 'Menyusun laporan administrasi umum kantor', 120],
            ['Terlaksananya Pemenuhan layanan Jasa Kantor', 'jf', 'Tersedianya dokumen laporan pemenuhan layanan jasa kantor', 'Menyusun dokumen laporan pemenuhan layanan jasa kantor', 180],
            ['Terlaksananya Pemenuhan layanan Jasa Kantor', 'jf', 'Tersedianya dokumen laporan pemenuhan layanan jasa kantor', 'Melakukan pengawasan layanan jasa kantor (kebersihan, keamanan, utilitas)', 120],
            ['Terlaksananya Pemenuhan layanan Jasa Kantor', 'jf', 'Tersedianya dokumen laporan pemenuhan layanan jasa kantor', 'Menyusun SPJ belanja jasa kantor', 180],
            ['Terlaksananya Pemenuhan layanan Jasa Kantor', 'jf', 'Terlaksananya pemenuhan kebutuhan jasa dan utilitas kantor', 'Mengelola pemenuhan kebutuhan jasa, listrik, air, dan komunikasi kantor', 120],
            ['Terlaksananya Pemenuhan layanan Jasa Kantor', 'jf', 'Terlaksananya pemenuhan kebutuhan jasa dan utilitas kantor', 'Melakukan koordinasi dengan penyedia jasa kantor', 60],
            ['Terlaksananya pemenuhan BMD organisasi', 'jf', 'Terlaksananya pengadaan dan pencatatan barang milik daerah', 'Memverifikasi pencatatan BMD pada aplikasi SIMBADA', 120],
            ['Terlaksananya pemenuhan BMD organisasi', 'jf', 'Terlaksananya pengadaan dan pencatatan barang milik daerah', 'Menyusun rencana kebutuhan dan spesifikasi teknis BMD', 180],
            ['Terlaksananya pemenuhan BMD organisasi', 'jf', 'Terlaksananya pengadaan dan pencatatan barang milik daerah', 'Menyusun SPJ pengadaan BMD', 180],
            ['Terlaksananya pemenuhan BMD organisasi', 'jf', 'Tersusunnya dokumen administrasi BMD', 'Menyusun dokumen administrasi BMD (KIB, berita acara)', 180],
            ['Terlaksananya terpeliharanya BMD organisasi', 'jf', 'Terlaksananya pemeliharaan dan perbaikan BMD', 'Melakukan pengawasan pemeliharaan dan perbaikan BMD', 180],
            ['Terlaksananya terpeliharanya BMD organisasi', 'jf', 'Terlaksananya pemeliharaan dan perbaikan BMD', 'Melakukan pemeriksaan hasil pemeliharaan BMD', 120],
            ['Terlaksananya terpeliharanya BMD organisasi', 'jf', 'Tersusunnya laporan kondisi dan pemeliharaan BMD', 'Menyusun laporan kondisi dan pemeliharaan BMD', 180],
            ['Terlaksananya gaji pegawai yang dibayarkan', 'staf', 'Terkumpulnya data pendukung pembayaran gaji pegawai', 'Mengumpulkan dan menginput data pendukung pembayaran gaji', 120],
            ['Terlaksananya gaji pegawai yang dibayarkan', 'staf', 'Terkumpulnya data pendukung pembayaran gaji pegawai', 'Menghubungi pegawai untuk kelengkapan berkas gaji', 60],
            ['Terlaksananya gaji pegawai yang dibayarkan', 'staf', 'Terlaksananya dukungan administrasi pembayaran gaji', 'Menata dan mengarsipkan dokumen keuangan', 60],
            ['Terlaksananya gaji pegawai yang dibayarkan', 'staf', 'Terlaksananya dukungan administrasi pembayaran gaji', 'Menyiapkan dokumen pendukung SPJ gaji pegawai', 90],
            ['Terlaksananya Pelaporan keuangan yang dilaksanakan sesuai standar', 'staf', 'Terkumpulnya data dan dokumen pendukung laporan keuangan', 'Mengumpulkan dan menginput data transaksi keuangan', 120],
            ['Terlaksananya Pelaporan keuangan yang dilaksanakan sesuai standar', 'staf', 'Terkumpulnya data dan dokumen pendukung laporan keuangan', 'Menyiapkan dokumen pendukung laporan keuangan', 90],
            ['Terlaksananya Pelaporan keuangan yang dilaksanakan sesuai standar', 'staf', 'Terlaksananya dukungan administrasi pelaporan keuangan', 'Menata dan mengarsipkan dokumen keuangan', 60],
            ['Terlaksananya Pelaporan keuangan yang dilaksanakan sesuai standar', 'staf', 'Terlaksananya dukungan administrasi pelaporan keuangan', 'Menyiapkan dan menata dokumen pendukung SPJ belanja', 120],
            ['Terlaksananya Penyusunan dokumen perencanaan di Internal Organisasi', 'staf', 'Terkumpulnya data dan bahan penyusunan dokumen perencanaan', 'Mengumpulkan dan menginput data bahan perencanaan dari bidang', 120],
            ['Terlaksananya Penyusunan dokumen perencanaan di Internal Organisasi', 'staf', 'Terkumpulnya data dan bahan penyusunan dokumen perencanaan', 'Menyiapkan bahan rapat pembahasan dokumen perencanaan', 60],
            ['Terlaksananya Penyusunan dokumen perencanaan di Internal Organisasi', 'staf', 'Terlaksananya dukungan administrasi penyusunan dokumen perencanaan', 'Menata dan mengarsipkan dokumen perencanaan', 60],
            ['Terlaksananya Penyusunan LKjIP', 'staf', 'Terekapnya data capaian kinerja perangkat daerah', 'Menginput dan merekap data capaian kinerja perangkat daerah', 120],
            ['Terlaksananya Penyusunan LKjIP', 'staf', 'Terekapnya data capaian kinerja perangkat daerah', 'Mengumpulkan eviden capaian kinerja dari bidang', 90],
            ['Terlaksananya Penyusunan LKjIP', 'staf', 'Terlaksananya dukungan administrasi penyusunan LKjIP', 'Menata dan mengarsipkan dokumen LKjIP', 60],
            ['Terselenggaranya walidata sektoral', 'staf', 'Terkumpulnya data sektoral dari bidang', 'Mengumpulkan dan menginput data sektoral dari bidang', 120],
            ['Terselenggaranya walidata sektoral', 'staf', 'Terkumpulnya data sektoral dari bidang', 'Menghubungi bidang untuk pembaruan data sektoral', 60],
            ['Terselenggaranya walidata sektoral', 'staf', 'Terlaksananya dukungan administrasi walidata sektoral', 'Menata dan mengarsipkan dokumen walidata dan PPID', 60],
            ['Terlaksananya pemenuhan layanan administrasi kepegawaian', 'staf', 'Terdatanya pegawai yang dilayani administrasi kepegawaiannya', 'Mendata dan menginput layanan administrasi kepegawaian', 120],
            ['Terlaksananya pemenuhan layanan administrasi kepegawaian', 'staf', 'Terdatanya pegawai yang dilayani administrasi kepegawaiannya', 'Menghubungi pegawai untuk kelengkapan berkas kepegawaian', 60],
            ['Terlaksananya pemenuhan layanan administrasi kepegawaian', 'staf', 'Terlaksananya dukungan administrasi kepegawaian', 'Menata dan mengarsipkan dokumen kepegawaian', 60],
            ['Terlaksananya pemenuhan layanan administrasi Umum', 'staf', 'Terlaksananya pelayanan administrasi umum kantor', 'Mengagendakan surat masuk dan surat keluar dinas', 30],
            ['Terlaksananya pemenuhan layanan administrasi Umum', 'staf', 'Terlaksananya pelayanan administrasi umum kantor', 'Membantu pengetikan dan penggandaan dokumen dinas', 60],
            ['Terlaksananya pemenuhan layanan administrasi Umum', 'staf', 'Terlaksananya pelayanan administrasi umum kantor', 'Melayani tamu dan keperluan kerumahtanggaan kantor', 120],
            ['Terlaksananya pemenuhan layanan administrasi Umum', 'staf', 'Terlaksananya dukungan administrasi umum', 'Menata dan mengarsipkan dokumen dinas', 60],
            ['Terlaksananya Pemenuhan layanan Jasa Kantor', 'staf', 'Terdokumentasikannya pemenuhan layanan jasa kantor', 'Mendokumentasikan pemenuhan layanan jasa kantor', 90],
            ['Terlaksananya Pemenuhan layanan Jasa Kantor', 'staf', 'Terdokumentasikannya pemenuhan layanan jasa kantor', 'Menginput data kebutuhan dan realisasi jasa kantor', 90],
            ['Terlaksananya Pemenuhan layanan Jasa Kantor', 'staf', 'Terlaksananya dukungan administrasi jasa kantor', 'Menata dan mengarsipkan dokumen jasa kantor', 60],
            ['Terlaksananya pemenuhan BMD organisasi', 'staf', 'Terdatanya BMD organisasi', 'Menginput data BMD ke aplikasi SIMBADA', 120],
            ['Terlaksananya pemenuhan BMD organisasi', 'staf', 'Terdatanya BMD organisasi', 'Membantu inventarisasi BMD di lapangan', 150],
            ['Terlaksananya pemenuhan BMD organisasi', 'staf', 'Terlaksananya dukungan administrasi BMD', 'Menyiapkan berita acara serah terima BMD', 60],
            ['Terlaksananya pemenuhan BMD organisasi', 'staf', 'Terlaksananya dukungan administrasi BMD', 'Menata dan mengarsipkan dokumen BMD', 60],
            ['Terlaksananya terpeliharanya BMD organisasi', 'staf', 'Terdokumentasikannya kondisi BMD organisasi', 'Mendokumentasikan kondisi BMD (foto sebelum, progres, sesudah)', 120],
            ['Terlaksananya terpeliharanya BMD organisasi', 'staf', 'Terdokumentasikannya kondisi BMD organisasi', 'Membantu pelaksanaan pemeliharaan BMD di lapangan', 150],
            ['Terlaksananya terpeliharanya BMD organisasi', 'staf', 'Terlaksananya dukungan administrasi pemeliharaan BMD', 'Menata dan mengarsipkan dokumen pemeliharaan BMD', 60],
            ['Terlaksananya pemenuhan layanan administrasi Umum', 'kasubbag', 'Terlaksananya pengelolaan ketatausahaan dan rumah tangga dinas lingkup subbagian', 'Memeriksa dan memaraf konsep surat dan dokumen ketatausahaan', 60],
            ['Terlaksananya pemenuhan layanan administrasi Umum', 'kasubbag', 'Terlaksananya pengelolaan ketatausahaan dan rumah tangga dinas lingkup subbagian', 'Mengoordinasikan pengelolaan surat masuk, surat keluar, dan kearsipan dinas', 60],
            ['Terlaksananya pemenuhan layanan administrasi Umum', 'kasubbag', 'Terlaksananya pengelolaan ketatausahaan dan rumah tangga dinas lingkup subbagian', 'Mengoordinasikan urusan rumah tangga, keprotokolan, dan keamanan kantor', 60],
            ['Terlaksananya pemenuhan layanan administrasi kepegawaian', 'kasubbag', 'Terlaksananya pengelolaan administrasi kepegawaian lingkup subbagian', 'Menyusun rencana kebutuhan pegawai dinas', 180],
            ['Terlaksananya pemenuhan layanan administrasi kepegawaian', 'kasubbag', 'Terlaksananya pengelolaan administrasi kepegawaian lingkup subbagian', 'Memeriksa administrasi dan pengelolaan data kepegawaian', 90],
            ['Terlaksananya pemenuhan layanan administrasi kepegawaian', 'kasubbag', 'Terlaksananya pengelolaan administrasi kepegawaian lingkup subbagian', 'Memproses dan memeriksa administrasi mutasi pegawai', 120],
            ['Terlaksananya gaji pegawai yang dibayarkan', 'kasubbag', 'Terlaksananya pemeriksaan administrasi pengelolaan gaji pegawai', 'Memeriksa administrasi pengelolaan gaji pegawai', 60],
            ['Terlaksananya pemenuhan BMD organisasi', 'kasubbag', 'Terlaksananya pengelolaan barang dan sarana prasarana lingkup subbagian', 'Memeriksa usulan rencana kebutuhan sarana dan prasarana kantor', 60],
            ['Terlaksananya pemenuhan BMD organisasi', 'kasubbag', 'Terlaksananya pengelolaan barang dan sarana prasarana lingkup subbagian', 'Mengoordinasikan pengadaan, penyaluran, dan penggunaan barang perlengkapan', 90],
            ['Terlaksananya pemenuhan BMD organisasi', 'kasubbag', 'Terlaksananya pengelolaan barang dan sarana prasarana lingkup subbagian', 'Memeriksa administrasi penyaluran, pemakaian, dan penghapusan barang', 60],
            ['Terlaksananya pemenuhan BMD organisasi', 'kasubbag', 'Terlaksananya pengelolaan barang dan sarana prasarana lingkup subbagian', 'Mengatur penggunaan barang inventaris dan perlengkapan kantor', 45],
            ['Terlaksananya Pelaporan keuangan yang dilaksanakan sesuai standar', 'jf', 'Terlaksananya rekonsiliasi dan verifikasi data keuangan', 'Memverifikasi SPJ belanja seluruh bidang sebelum ditandatangani Kepala Dinas', 120],
            // Tambahan rantai SPJ dan ACC Kabid (perbaikan 6 Desember 2026)
            ['Terlaksananya Penyusunan dokumen perencanaan di Internal Organisasi', 'kabid', 'Terlaksananya penyusunan dokumen perencanaan di internal organisasi', 'Melakukan persetujuan akhir (ACC) dokumen sub kegiatan sebelum diteruskan ke Kepala Dinas', 30],
            ['Terlaksananya Penyusunan LKjIP', 'kabid', 'Terlaksananya penyusunan LKjIP perangkat daerah', 'Melakukan persetujuan akhir (ACC) dokumen sub kegiatan sebelum diteruskan ke Kepala Dinas', 30],
            ['Terselenggaranya walidata sektoral', 'kabid', 'Terselenggaranya walidata sektoral perangkat daerah', 'Melakukan persetujuan akhir (ACC) dokumen sub kegiatan sebelum diteruskan ke Kepala Dinas', 30],
            ['Terlaksananya pemenuhan layanan administrasi kepegawaian', 'kabid', 'Terlaksananya pemenuhan layanan administrasi kepegawaian', 'Melakukan persetujuan akhir (ACC) dokumen sub kegiatan sebelum diteruskan ke Kepala Dinas', 30],
            ['Terlaksananya pemenuhan layanan administrasi Umum', 'kabid', 'Terlaksananya pemenuhan layanan administrasi umum', 'Melakukan persetujuan akhir (ACC) dokumen sub kegiatan sebelum diteruskan ke Kepala Dinas', 30],
            ['Terlaksananya terpeliharanya BMD organisasi', 'kabid', 'Terlaksananya pemeliharaan BMD organisasi', 'Melakukan persetujuan akhir (ACC) dokumen sub kegiatan sebelum diteruskan ke Kepala Dinas', 30],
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

        // Aktivitas Sesuai Kegiatan untuk Kepala Dinas (jabatan_id = 10)
        $raKadisId = DB::table('rencana_aksis')->where('tahun', $tahun)->where('level', 'kadis')->value('id');
        if (! $raKadisId) {
            $raKadisId = DB::table('rencana_aksis')->insertGetId([
                'bidang_id' => null,
                'tahun' => $tahun,
                'level' => 'kadis',
                'sasaran_program' => 'Pengendalian dan Pembinaan Program Kerja Dinas',
                'sasaran_sub_kegiatan' => 'Pembinaan, Pengendalian, dan Evaluasi Kinerja Dinas',
                'rencana_aksi' => 'Terlaksananya pembinaan, pengendalian, dan koordinasi program kerja seluruh bidang',
                'indikator' => 'Persentase capaian kinerja dinas',
                'jenis' => 'non_trajectory',
                'satuan' => 'kegiatan',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $kadisRows = [
            ['Memberikan arahan strategis dan kebijakan pelaksanaan program kerja seluruh bidang', 120],
            ['Melakukan evaluasi capaian kinerja dan realisasi anggaran dinas bersama Sekretaris dan Kabid', 150],
            ['Menyetujui dan menandatangani dokumen perencanaan, pertanggungjawaban, dan surat dinas', 90],
            ['Melakukan koordinasi lintas perangkat daerah dan pimpinan daerah terkait program strategis', 180],
            ['Melakukan pembinaan dan pengawasan disiplin serta kinerja aparatur dinas', 90],
        ];
        foreach ($kadisRows as [$nama, $menit]) {
            DB::table('aktivitas')->updateOrInsert(
                ['rencana_aksi_id' => $raKadisId, 'nama_aktivitas' => $nama, 'user_id' => null, 'jabatan_id' => 10],
                ['bidang_id' => null, 'menit' => $menit, 'status' => 'disetujui', 'created_at' => now(), 'updated_at' => now()]
            );
        }
    }
}
