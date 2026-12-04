<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RencanaAksisSekretariatSeeder extends Seeder
{
    public function run(): void
    {
        $bidangId = 1;
        $tahun = 2026;
        $jabatanPerLevel = ['kabid' => 24, 'kasubbag' => 11, 'jf' => 5, 'staf' => 19];
        $rows = [
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Administrasi Keuangan Organisasi', 'Terlaksananya gaji pegawai yang dibayarkan', 'kabid', 'Terlaksananya pembayaran gaji pegawai tepat waktu', 'non_trajectory', 'kegiatan'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Administrasi Keuangan Organisasi', 'Terlaksananya gaji pegawai yang dibayarkan', 'jf', 'Tersusunnya dokumen SPP dan amprah gaji pegawai', 'trajectory', 'dokumen'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Administrasi Keuangan Organisasi', 'Terlaksananya gaji pegawai yang dibayarkan', 'jf', 'Terlaksananya verifikasi kelengkapan berkas pembayaran gaji', 'non_trajectory', 'kegiatan'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Administrasi Keuangan Organisasi', 'Terlaksananya gaji pegawai yang dibayarkan', 'staf', 'Terkumpulnya data pendukung pembayaran gaji pegawai', 'trajectory', 'data'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Administrasi Keuangan Organisasi', 'Terlaksananya gaji pegawai yang dibayarkan', 'staf', 'Terlaksananya dukungan administrasi pembayaran gaji', 'non_trajectory', 'kegiatan'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Administrasi Keuangan Organisasi', 'Terlaksananya Pelaporan keuangan yang dilaksanakan sesuai standar', 'kabid', 'Terlaksananya pelaporan keuangan yang dilaksanakan sesuai standar', 'non_trajectory', 'kegiatan'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Administrasi Keuangan Organisasi', 'Terlaksananya Pelaporan keuangan yang dilaksanakan sesuai standar', 'jf', 'Tersusunnya laporan keuangan perangkat daerah sesuai standar', 'trajectory', 'laporan'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Administrasi Keuangan Organisasi', 'Terlaksananya Pelaporan keuangan yang dilaksanakan sesuai standar', 'jf', 'Terlaksananya rekonsiliasi dan verifikasi data keuangan', 'non_trajectory', 'kegiatan'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Administrasi Keuangan Organisasi', 'Terlaksananya Pelaporan keuangan yang dilaksanakan sesuai standar', 'staf', 'Terkumpulnya data dan dokumen pendukung laporan keuangan', 'trajectory', 'data'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Administrasi Keuangan Organisasi', 'Terlaksananya Pelaporan keuangan yang dilaksanakan sesuai standar', 'staf', 'Terlaksananya dukungan administrasi pelaporan keuangan', 'non_trajectory', 'kegiatan'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Kualitas Perencanaan, Evaluasi dan Pelaporan Organisasi', 'Terlaksananya Penyusunan dokumen perencanaan di Internal Organisasi', 'kabid', 'Terlaksananya penyusunan dokumen perencanaan di internal organisasi', 'non_trajectory', 'kegiatan'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Kualitas Perencanaan, Evaluasi dan Pelaporan Organisasi', 'Terlaksananya Penyusunan dokumen perencanaan di Internal Organisasi', 'jf', 'Tersusunnya dokumen perencanaan perangkat daerah', 'trajectory', 'dokumen'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Kualitas Perencanaan, Evaluasi dan Pelaporan Organisasi', 'Terlaksananya Penyusunan dokumen perencanaan di Internal Organisasi', 'jf', 'Terlaksananya pengumpulan dan analisis data perencanaan', 'non_trajectory', 'kegiatan'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Kualitas Perencanaan, Evaluasi dan Pelaporan Organisasi', 'Terlaksananya Penyusunan dokumen perencanaan di Internal Organisasi', 'staf', 'Terkumpulnya data dan bahan penyusunan dokumen perencanaan', 'trajectory', 'data'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Kualitas Perencanaan, Evaluasi dan Pelaporan Organisasi', 'Terlaksananya Penyusunan dokumen perencanaan di Internal Organisasi', 'staf', 'Terlaksananya dukungan administrasi penyusunan dokumen perencanaan', 'non_trajectory', 'kegiatan'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Kualitas Perencanaan, Evaluasi dan Pelaporan Organisasi', 'Terlaksananya Penyusunan LKjIP', 'kabid', 'Terlaksananya penyusunan LKjIP perangkat daerah', 'non_trajectory', 'kegiatan'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Kualitas Perencanaan, Evaluasi dan Pelaporan Organisasi', 'Terlaksananya Penyusunan LKjIP', 'jf', 'Tersusunnya dokumen LKjIP perangkat daerah', 'trajectory', 'dokumen'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Kualitas Perencanaan, Evaluasi dan Pelaporan Organisasi', 'Terlaksananya Penyusunan LKjIP', 'jf', 'Terlaksananya pengumpulan data capaian kinerja perangkat daerah', 'non_trajectory', 'kegiatan'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Kualitas Perencanaan, Evaluasi dan Pelaporan Organisasi', 'Terlaksananya Penyusunan LKjIP', 'staf', 'Terekapnya data capaian kinerja perangkat daerah', 'trajectory', 'data'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Kualitas Perencanaan, Evaluasi dan Pelaporan Organisasi', 'Terlaksananya Penyusunan LKjIP', 'staf', 'Terlaksananya dukungan administrasi penyusunan LKjIP', 'non_trajectory', 'kegiatan'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Kualitas Perencanaan, Evaluasi dan Pelaporan Organisasi', 'Terselenggaranya walidata sektoral', 'kabid', 'Terselenggaranya walidata sektoral perangkat daerah', 'non_trajectory', 'kegiatan'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Kualitas Perencanaan, Evaluasi dan Pelaporan Organisasi', 'Terselenggaranya walidata sektoral', 'jf', 'Tersedianya data sektoral yang mutakhir dan terverifikasi', 'trajectory', 'data'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Kualitas Perencanaan, Evaluasi dan Pelaporan Organisasi', 'Terselenggaranya walidata sektoral', 'jf', 'Terlaksananya layanan informasi publik (PPID)', 'non_trajectory', 'kegiatan'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Kualitas Perencanaan, Evaluasi dan Pelaporan Organisasi', 'Terselenggaranya walidata sektoral', 'staf', 'Terkumpulnya data sektoral dari bidang', 'trajectory', 'data'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Kualitas Perencanaan, Evaluasi dan Pelaporan Organisasi', 'Terselenggaranya walidata sektoral', 'staf', 'Terlaksananya dukungan administrasi walidata sektoral', 'non_trajectory', 'kegiatan'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Kualitas Pelayanan Organisasi', 'Terlaksananya pemenuhan layanan administrasi kepegawaian', 'kabid', 'Terlaksananya pemenuhan layanan administrasi kepegawaian', 'non_trajectory', 'kegiatan'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Kualitas Pelayanan Organisasi', 'Terlaksananya pemenuhan layanan administrasi kepegawaian', 'jf', 'Terlaksananya pemrosesan administrasi kepegawaian pegawai', 'trajectory', 'pegawai'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Kualitas Pelayanan Organisasi', 'Terlaksananya pemenuhan layanan administrasi kepegawaian', 'jf', 'Tersusunnya laporan layanan administrasi kepegawaian', 'trajectory', 'laporan'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Kualitas Pelayanan Organisasi', 'Terlaksananya pemenuhan layanan administrasi kepegawaian', 'staf', 'Terdatanya pegawai yang dilayani administrasi kepegawaiannya', 'trajectory', 'data'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Kualitas Pelayanan Organisasi', 'Terlaksananya pemenuhan layanan administrasi kepegawaian', 'staf', 'Terlaksananya dukungan administrasi kepegawaian', 'non_trajectory', 'kegiatan'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Kualitas Pelayanan Organisasi', 'Terlaksananya pemenuhan layanan administrasi Umum', 'kabid', 'Terlaksananya pemenuhan layanan administrasi umum', 'non_trajectory', 'kegiatan'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Kualitas Pelayanan Organisasi', 'Terlaksananya pemenuhan layanan administrasi Umum', 'jf', 'Terlaksananya pengelolaan surat menyurat dan ketatausahaan', 'non_trajectory', 'kegiatan'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Kualitas Pelayanan Organisasi', 'Terlaksananya pemenuhan layanan administrasi Umum', 'jf', 'Tersusunnya laporan administrasi umum kantor', 'trajectory', 'laporan'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Kualitas Pelayanan Organisasi', 'Terlaksananya pemenuhan layanan administrasi Umum', 'staf', 'Terlaksananya pelayanan administrasi umum kantor', 'trajectory', 'kegiatan'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Kualitas Pelayanan Organisasi', 'Terlaksananya pemenuhan layanan administrasi Umum', 'staf', 'Terlaksananya dukungan administrasi umum', 'non_trajectory', 'kegiatan'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Kualitas Pelayanan Organisasi', 'Terlaksananya Pemenuhan layanan Jasa Kantor', 'kabid', 'Terlaksananya pemenuhan layanan jasa kantor', 'non_trajectory', 'kegiatan'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Kualitas Pelayanan Organisasi', 'Terlaksananya Pemenuhan layanan Jasa Kantor', 'jf', 'Tersedianya dokumen laporan pemenuhan layanan jasa kantor', 'trajectory', 'dokumen'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Kualitas Pelayanan Organisasi', 'Terlaksananya Pemenuhan layanan Jasa Kantor', 'jf', 'Terlaksananya pemenuhan kebutuhan jasa dan utilitas kantor', 'non_trajectory', 'kegiatan'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Kualitas Pelayanan Organisasi', 'Terlaksananya Pemenuhan layanan Jasa Kantor', 'staf', 'Terdokumentasikannya pemenuhan layanan jasa kantor', 'trajectory', 'dokumen'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Kualitas Pelayanan Organisasi', 'Terlaksananya Pemenuhan layanan Jasa Kantor', 'staf', 'Terlaksananya dukungan administrasi jasa kantor', 'non_trajectory', 'kegiatan'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Kualitas Pelayanan Organisasi', 'Terlaksananya pemenuhan BMD organisasi', 'kabid', 'Terlaksananya pemenuhan BMD organisasi', 'non_trajectory', 'kegiatan'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Kualitas Pelayanan Organisasi', 'Terlaksananya pemenuhan BMD organisasi', 'jf', 'Terlaksananya pengadaan dan pencatatan barang milik daerah', 'trajectory', 'paket'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Kualitas Pelayanan Organisasi', 'Terlaksananya pemenuhan BMD organisasi', 'jf', 'Tersusunnya dokumen administrasi BMD', 'trajectory', 'dokumen'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Kualitas Pelayanan Organisasi', 'Terlaksananya pemenuhan BMD organisasi', 'staf', 'Terdatanya BMD organisasi', 'trajectory', 'data'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Kualitas Pelayanan Organisasi', 'Terlaksananya pemenuhan BMD organisasi', 'staf', 'Terlaksananya dukungan administrasi BMD', 'non_trajectory', 'kegiatan'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Kualitas Pelayanan Organisasi', 'Terlaksananya terpeliharanya BMD organisasi', 'kabid', 'Terlaksananya pemeliharaan BMD organisasi', 'non_trajectory', 'kegiatan'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Kualitas Pelayanan Organisasi', 'Terlaksananya terpeliharanya BMD organisasi', 'jf', 'Terlaksananya pemeliharaan dan perbaikan BMD', 'trajectory', 'paket'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Kualitas Pelayanan Organisasi', 'Terlaksananya terpeliharanya BMD organisasi', 'jf', 'Tersusunnya laporan kondisi dan pemeliharaan BMD', 'trajectory', 'laporan'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Kualitas Pelayanan Organisasi', 'Terlaksananya terpeliharanya BMD organisasi', 'staf', 'Terdokumentasikannya kondisi BMD organisasi', 'trajectory', 'data'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Kualitas Pelayanan Organisasi', 'Terlaksananya terpeliharanya BMD organisasi', 'staf', 'Terlaksananya dukungan administrasi pemeliharaan BMD', 'non_trajectory', 'kegiatan'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', null, 'Umum', 'kabid', 'Terlaksananya koordinasi dan pembinaan internal sekretariat', 'non_trajectory', 'kegiatan'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', null, 'Umum', 'kabid', 'Terlaksananya tugas direktif/penugasan khusus dari pimpinan sesuai arahan dan ketentuan yang berlaku', 'non_trajectory', 'kegiatan'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', null, 'Umum', 'jf', 'Terlaksananya koordinasi teknis dan penyusunan bahan pimpinan sekretariat', 'non_trajectory', 'kegiatan'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', null, 'Umum', 'jf', 'Terlaksananya tugas direktif/penugasan khusus dari pimpinan sesuai arahan dan ketentuan yang berlaku', 'non_trajectory', 'kegiatan'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', null, 'Umum', 'staf', 'Terlaksananya pelayanan administrasi dan pengelolaan arsip dinas', 'non_trajectory', 'kegiatan'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', null, 'Umum', 'staf', 'Terlaksananya tugas direktif/penugasan khusus dari pimpinan sesuai arahan dan ketentuan yang berlaku', 'non_trajectory', 'kegiatan'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Kualitas Pelayanan Organisasi', 'Terlaksananya pemenuhan layanan administrasi Umum', 'kasubbag', 'Terlaksananya pengelolaan ketatausahaan dan rumah tangga dinas lingkup subbagian', 'non_trajectory', 'kegiatan'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Kualitas Pelayanan Organisasi', 'Terlaksananya pemenuhan layanan administrasi kepegawaian', 'kasubbag', 'Terlaksananya pengelolaan administrasi kepegawaian lingkup subbagian', 'non_trajectory', 'kegiatan'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Administrasi Keuangan Organisasi', 'Terlaksananya gaji pegawai yang dibayarkan', 'kasubbag', 'Terlaksananya pemeriksaan administrasi pengelolaan gaji pegawai', 'non_trajectory', 'kegiatan'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', 'Meningkatnya Kualitas Pelayanan Organisasi', 'Terlaksananya pemenuhan BMD organisasi', 'kasubbag', 'Terlaksananya pengelolaan barang dan sarana prasarana lingkup subbagian', 'non_trajectory', 'kegiatan'],
            ['Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota', null, 'Umum', 'kasubbag', 'Terlaksananya pembinaan dan koordinasi internal subbagian umum dan kepegawaian', 'non_trajectory', 'kegiatan'],
        ];
        foreach ($rows as $r) {
            DB::table('rencana_aksis')->updateOrInsert(
                ['bidang_id' => $bidangId, 'level' => $r[3], 'tahun' => $tahun, 'sasaran_sub_kegiatan' => $r[2], 'rencana_aksi' => $r[4]],
                ['jabatan_id' => $jabatanPerLevel[$r[3]], 'sasaran_program' => $r[0], 'sasaran_kegiatan' => $r[1],
                 'indikator' => ($r[5] === 'trajectory' ? 'Trajectory' : 'Non_trajectory') . ' (' . $r[6] . ')',
                 'jenis' => $r[5], 'satuan' => $r[6], 'created_at' => now(), 'updated_at' => now()]
            );
        }
    }
}
