<?php

namespace Database\Seeders;

use App\Models\DisiplinKonfigurasiAturan;
use App\Models\KasusDisiplin;
use App\Models\KasusDisiplinDokumen;
use App\Models\KasusDisiplinStatusLog;
use App\Models\KasusDisiplinTemuan;
use App\Models\KonsultasiPengaduan;
use App\Models\PembinaanKegiatan;
use App\Models\PembinaanKegiatanBukti;
use App\Models\PembinaanKegiatanPeserta;
use App\Models\PembinaanKuisPertanyaan;
use App\Models\PembinaanMateri;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class PembinaanDisiplinSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedKonfigurasiAturan();
        $this->seedBankMateri();
        $this->seedContohKasusDanKegiatan();
    }

    private function seedKonfigurasiAturan(): void
    {
        $dasarPns = 'PP Nomor 94 Tahun 2021 tentang Disiplin PNS dan Peraturan BKN Nomor 6 Tahun 2022';
        $statusLokalPns = 'Aktif sesuai PP 94/2021 & PerBKN 6/2022 (pengingat lokal Perbup Sijunjung 28/2022)';

        $dasarPppk = 'PP Nomor 49 Tahun 2018 Pasal 51–52 tentang Manajemen PPPK serta tata cara pengenaan sanksi disiplin PNS (PP 94/2021 & PerBKN 6/2022)';
        $statusLokalPppk = 'PP 49/2018 + tata cara disiplin PNS, penetapan lokal belum terkonfirmasi';

        $rows = [
            // PNS - Ringan (Pasal 8 ayat 2 & Pasal 9 ayat 1 huruf c PP 94/2021)
            ['status_kepegawaian' => 'pns', 'tingkat_hukuman' => 'ringan', 'kode_hukuman' => 'pns_teguran_lisan', 'nama_hukuman' => 'Teguran Lisan', 'ambang_alpa_min' => 3, 'ambang_alpa_max' => 3, 'ambang_alpa_beruntun' => null, 'ambang_telat_bulanan' => 4, 'dasar_hukum_konsideran' => $dasarPns . ' (Pasal 8 ayat (2) huruf a, Pasal 9 ayat (1) huruf c)', 'status_aturan_lokal' => $statusLokalPns, 'urutan' => 1],
            ['status_kepegawaian' => 'pns', 'tingkat_hukuman' => 'ringan', 'kode_hukuman' => 'pns_teguran_tertulis', 'nama_hukuman' => 'Teguran Tertulis', 'ambang_alpa_min' => 4, 'ambang_alpa_max' => 6, 'ambang_alpa_beruntun' => null, 'ambang_telat_bulanan' => 6, 'dasar_hukum_konsideran' => $dasarPns . ' (Pasal 8 ayat (2) huruf b, Pasal 9 ayat (1) huruf c)', 'status_aturan_lokal' => $statusLokalPns, 'urutan' => 2],
            ['status_kepegawaian' => 'pns', 'tingkat_hukuman' => 'ringan', 'kode_hukuman' => 'pns_pernyataan_tidak_puas', 'nama_hukuman' => 'Pernyataan Tidak Puas Secara Tertulis', 'ambang_alpa_min' => 7, 'ambang_alpa_max' => 10, 'ambang_alpa_beruntun' => null, 'ambang_telat_bulanan' => 8, 'dasar_hukum_konsideran' => $dasarPns . ' (Pasal 8 ayat (2) huruf c, Pasal 9 ayat (1) huruf c)', 'status_aturan_lokal' => $statusLokalPns, 'urutan' => 3],
            // PNS - Sedang
            ['status_kepegawaian' => 'pns', 'tingkat_hukuman' => 'sedang', 'kode_hukuman' => 'pns_potong_tukin_25_6', 'nama_hukuman' => 'Pemotongan Tunjangan Kinerja 25% selama 6 bulan', 'ambang_alpa_min' => 11, 'ambang_alpa_max' => 13, 'ambang_alpa_beruntun' => null, 'ambang_telat_bulanan' => null, 'dasar_hukum_konsideran' => $dasarPns . ' (Pasal 4 huruf f, Pasal 8 ayat (3) huruf a, dan Pasal 10 huruf f angka 1)', 'status_aturan_lokal' => $statusLokalPns, 'urutan' => 4],
            ['status_kepegawaian' => 'pns', 'tingkat_hukuman' => 'sedang', 'kode_hukuman' => 'pns_potong_tukin_25_9', 'nama_hukuman' => 'Pemotongan Tunjangan Kinerja 25% selama 9 bulan', 'ambang_alpa_min' => 14, 'ambang_alpa_max' => 16, 'ambang_alpa_beruntun' => null, 'ambang_telat_bulanan' => null, 'dasar_hukum_konsideran' => $dasarPns . ' (Pasal 4 huruf f, Pasal 8 ayat (3) huruf b, dan Pasal 10 huruf f angka 2)', 'status_aturan_lokal' => $statusLokalPns, 'urutan' => 5],
            ['status_kepegawaian' => 'pns', 'tingkat_hukuman' => 'sedang', 'kode_hukuman' => 'pns_potong_tukin_25_12', 'nama_hukuman' => 'Pemotongan Tunjangan Kinerja 25% selama 12 bulan', 'ambang_alpa_min' => 17, 'ambang_alpa_max' => 20, 'ambang_alpa_beruntun' => null, 'ambang_telat_bulanan' => null, 'dasar_hukum_konsideran' => $dasarPns . ' (Pasal 4 huruf f, Pasal 8 ayat (3) huruf c, dan Pasal 10 huruf f angka 3)', 'status_aturan_lokal' => $statusLokalPns, 'urutan' => 6],
            // PNS - Berat
            ['status_kepegawaian' => 'pns', 'tingkat_hukuman' => 'berat', 'kode_hukuman' => 'pns_turun_jabatan_1', 'nama_hukuman' => 'Penurunan Jabatan Setingkat Lebih Rendah selama 12 bulan', 'ambang_alpa_min' => 21, 'ambang_alpa_max' => 24, 'ambang_alpa_beruntun' => null, 'ambang_telat_bulanan' => null, 'dasar_hukum_konsideran' => $dasarPns . ' (Pasal 8 ayat (4), Pasal 11)', 'status_aturan_lokal' => $statusLokalPns, 'urutan' => 7],
            ['status_kepegawaian' => 'pns', 'tingkat_hukuman' => 'berat', 'kode_hukuman' => 'pns_bebas_jabatan', 'nama_hukuman' => 'Pembebasan dari Jabatannya menjadi Jabatan Pelaksana selama 12 bulan', 'ambang_alpa_min' => 25, 'ambang_alpa_max' => 27, 'ambang_alpa_beruntun' => null, 'ambang_telat_bulanan' => null, 'dasar_hukum_konsideran' => $dasarPns . ' (Pasal 8 ayat (4), Pasal 11)', 'status_aturan_lokal' => $statusLokalPns, 'urutan' => 8],
            ['status_kepegawaian' => 'pns', 'tingkat_hukuman' => 'berat', 'kode_hukuman' => 'pns_pemberhentian_hormat_taps', 'nama_hukuman' => 'Pemberhentian Dengan Hormat Tidak Atas Permintaan Sendiri sebagai PNS', 'ambang_alpa_min' => 28, 'ambang_alpa_max' => null, 'ambang_alpa_beruntun' => 10, 'ambang_telat_bulanan' => null, 'dasar_hukum_konsideran' => $dasarPns . ' (Pasal 8 ayat (4) huruf c, Pasal 11 ayat (2) huruf d)', 'status_aturan_lokal' => $statusLokalPns, 'urutan' => 9],
        ];

        // PPPK & PPPK Paruh Waktu — Dipisahkan penuh dari PNS (PP 49/2018 Pasal 51–52)
        foreach (['pppk', 'pppk_paruh_waktu'] as $statusPppk) {
            $prefix = $statusPppk === 'pppk' ? 'pppk' : 'pppk_pw';
            $rows = array_merge($rows, [
                ['status_kepegawaian' => $statusPppk, 'tingkat_hukuman' => 'ringan', 'kode_hukuman' => "{$prefix}_teguran_lisan", 'nama_hukuman' => 'Teguran Lisan (PPPK)', 'ambang_alpa_min' => 3, 'ambang_alpa_max' => 3, 'ambang_alpa_beruntun' => null, 'ambang_telat_bulanan' => 4, 'dasar_hukum_konsideran' => $dasarPppk, 'status_aturan_lokal' => $statusLokalPppk, 'urutan' => 1],
                ['status_kepegawaian' => $statusPppk, 'tingkat_hukuman' => 'ringan', 'kode_hukuman' => "{$prefix}_teguran_tertulis", 'nama_hukuman' => 'Teguran Tertulis (PPPK)', 'ambang_alpa_min' => 4, 'ambang_alpa_max' => 6, 'ambang_alpa_beruntun' => null, 'ambang_telat_bulanan' => 6, 'dasar_hukum_konsideran' => $dasarPppk, 'status_aturan_lokal' => $statusLokalPppk, 'urutan' => 2],
                ['status_kepegawaian' => $statusPppk, 'tingkat_hukuman' => 'ringan', 'kode_hukuman' => "{$prefix}_pernyataan_tidak_puas", 'nama_hukuman' => 'Pernyataan Tidak Puas Secara Tertulis (PPPK)', 'ambang_alpa_min' => 7, 'ambang_alpa_max' => 10, 'ambang_alpa_beruntun' => null, 'ambang_telat_bulanan' => 8, 'dasar_hukum_konsideran' => $dasarPppk, 'status_aturan_lokal' => $statusLokalPppk, 'urutan' => 3],
                ['status_kepegawaian' => $statusPppk, 'tingkat_hukuman' => 'sedang', 'kode_hukuman' => "{$prefix}_potong_25", 'nama_hukuman' => 'Pemotongan Gaji/Tunjangan 25% (6/9/12 bulan)', 'ambang_alpa_min' => 11, 'ambang_alpa_max' => 20, 'ambang_alpa_beruntun' => null, 'ambang_telat_bulanan' => null, 'dasar_hukum_konsideran' => $dasarPppk, 'status_aturan_lokal' => $statusLokalPppk, 'urutan' => 4],
                ['status_kepegawaian' => $statusPppk, 'tingkat_hukuman' => 'berat', 'kode_hukuman' => "{$prefix}_potong_50", 'nama_hukuman' => 'Pemotongan Gaji/Tunjangan 50% selama 12 bulan', 'ambang_alpa_min' => 21, 'ambang_alpa_max' => 27, 'ambang_alpa_beruntun' => null, 'ambang_telat_bulanan' => null, 'dasar_hukum_konsideran' => $dasarPppk, 'status_aturan_lokal' => $statusLokalPppk, 'urutan' => 5],
                ['status_kepegawaian' => $statusPppk, 'tingkat_hukuman' => 'berat', 'kode_hukuman' => "{$prefix}_phk_taps", 'nama_hukuman' => 'Pemutusan Hubungan Perjanjian Kerja Dengan Hormat Tidak Atas Permintaan Sendiri', 'ambang_alpa_min' => 28, 'ambang_alpa_max' => null, 'ambang_alpa_beruntun' => 10, 'ambang_telat_bulanan' => null, 'dasar_hukum_konsideran' => $dasarPppk, 'status_aturan_lokal' => $statusLokalPppk, 'urutan' => 6],
            ]);
        }

        foreach ($rows as $row) {
            DisiplinKonfigurasiAturan::updateOrCreate(
                ['status_kepegawaian' => $row['status_kepegawaian'], 'kode_hukuman' => $row['kode_hukuman']],
                array_merge($row, ['is_aktif' => true])
            );
        }
    }

    private function seedBankMateri(): void
    {
        $materis = [
            ['MOD-01', 'berakhlak', 'Berorientasi Pelayanan (Nilai Dasar BerAKHLAK #1)', "1. Memahami dan memenuhi kebutuhan masyarakat.\n2. Ramah, cekatan, solutif, dan dapat diandalkan.\n3. Melakukan perbaikan tiada henti.\nDasar: UU Nomor 20 Tahun 2023 Pasal 3–4 & Perbup Sijunjung 29/2022.", 'A-berakhlak/01-berorientasi-pelayanan.png'],
            ['MOD-02', 'berakhlak', 'Akuntabel (Nilai Dasar BerAKHLAK #2)', "1. Melaksanakan tugas dengan jujur, bertanggung jawab, cermat, disiplin, dan berintegritas tinggi.\n2. Menggunakan kekayaan dan barang milik negara secara bertanggung jawab.\n3. Tidak menyalahgunakan kewenangan jabatan.", 'A-berakhlak/02-akuntabel.png'],
            ['MOD-03', 'berakhlak', 'Kompeten (Nilai Dasar BerAKHLAK #3)', "1. Meningkatkan kompetensi diri untuk menjawab tantangan yang selalu berubah.\n2. Membantu orang lain belajar.\n3. Melaksanakan tugas dengan kualitas terbaik.", 'A-berakhlak/03-kompeten.png'],
            ['MOD-04', 'berakhlak', 'Harmonis (Nilai Dasar BerAKHLAK #4)', "1. Menghargai setiap orang apapun latar belakangnya.\n2. Suka menolong orang lain.\n3. Membangun lingkungan kerja yang kondusif.", 'A-berakhlak/04-harmonis.png'],
            ['MOD-05', 'berakhlak', 'Loyal (Nilai Dasar BerAKHLAK #5)', "1. Memegang teguh ideologi Pancasila, UUD 1945, NKRI, dan pemerintahan yang sah.\n2. Menjaga nama baik sesama ASN, pimpinan, instansi, dan negara.\n3. Menjaga rahasia jabatan dan negara.", 'A-berakhlak/05-loyal.png'],
            ['MOD-06', 'berakhlak', 'Adaptif (Nilai Dasar BerAKHLAK #6)', "1. Cepat menyesuaikan diri menghadapi perubahan.\n2. Terus berinovasi dan mengembangkan kreativitas.\n3. Bertindak proaktif.", 'A-berakhlak/06-adaptif.png'],
            ['MOD-07', 'berakhlak', 'Kolaboratif (Nilai Dasar BerAKHLAK #7)', "1. Memberi kesempatan kepada berbagai pihak untuk berkontribusi.\n2. Terbuka dalam bekerja sama untuk menghasilkan nilai tambah.\n3. Menggerakkan pemanfaatan berbagai sumberdaya untuk tujuan bersama.", 'A-berakhlak/07-kolaboratif.png'],
            ['MOD-08', 'kewajiban_larangan_pns', 'Kewajiban ASN (PNS & PPPK)', "1. Setia dan taat sepenuhnya kepada Pancasila, UUD 1945, NKRI, dan Pemerintah.\n2. Menaati ketentuan peraturan perundang-undangan.\n3. Melaksanakan tugas kedinasan dengan penuh pengabdian, kejujuran, kesadaran, dan tanggung jawab.\n4. Masuk kerja dan menaati ketentuan jam kerja (PP 94/2021 Pasal 3–4; PP 49/2018 Pasal 51–52).", 'B-kewajiban-dan-larangan/08-kewajiban-pns-pp-94-2021-pasal-3-dan-pasal-4.png'],
            ['MOD-09', 'kewajiban_larangan_pns', 'Larangan ASN & Konsekuensi Pelanggaran', "1. Menyalahgunakan wewenang.\n2. Menjadi perantara untuk mendapatkan keuntungan pribadi.\n3. Bekerja pada lembaga/negara lain tanpa izin.\n4. Melakukan pungutan di luar ketentuan dan menerima gratifikasi (PP 94/2021 Pasal 5).", 'B-kewajiban-dan-larangan/09-larangan-pns-pp-94-2021-pasal-5.png'],
            ['MOD-10', 'disiplin_jam_kerja', 'Disiplin Jam Kerja, Presensi & Ambang Hukuman', "1. Rekam kehadiran 2x sehari (pagi 06.30 WIB, sore 16.00 WIB / Jumat 16.30 WIB).\n2. Ambang alpa kumulatif 1 tahun berjalan: 3 hari (teguran lisan), 4–6 hari (teguran tertulis), 7–10 hari (pernyataan tidak puas), 11–20 hari (sedang), >=21 hari atau 10 hari terus-menerus (berat/pemberhentian).\n3. Atasan langsung wajib memanggil/membina maksimal 30 hari sejak dugaan diketahui.", 'C-pelanggaran-dan-penegakan/10-disiplin-jam-kerja-dan-akibatnya.png'],
            ['MOD-11', 'penegakan_disiplin', 'Alur Penegakan Disiplin & Hak Pegawai Terperiksa', "1. Pembinaan awal (klarifikasi, BA Pembinaan, teguran atasan) bersifat manajerial.\n2. Hukuman disiplin hanya sah setelah Panggilan (>=7 hari kerja sebelum pemeriksaan) dan BAP tertutup.\n3. Pegawai berhak atas salinan BAP, penyampaian keputusan tertutup, dan mengajukan upaya administratif.", 'C-pelanggaran-dan-penegakan/11-proses-penegakan-disiplin-dan-hak-pegawai.png'],
            ['MOD-12', 'zero_tolerance', 'Zero Tolerance Disiplin ASN & Pelaporan Triwulan', "1. Pelaksanaan SE Bupati Sijunjung 800/211/BKPSDM-2026 tentang Zero Tolerance.\n2. Pembinaan rutin, daftar hadir berbukti, dan ruang konsultasi/pengaduan rahasia.\n3. Pelaporan berkala setiap triwulan ke PPK c.q. Kepala BKPSDM.", 'C-pelanggaran-dan-penegakan/12-zero-tolerance-dan-laporan-triwulan.png'],
        ];

        foreach ($materis as $i => [$kode, $kategori, $judul, $ringkasan, $pngRel]) {
            $storageImgPath = null;
            $sourcePng = base_path('docs/png/' . $pngRel);
            if (is_file($sourcePng)) {
                $storageImgPath = 'pembinaan/materi-img/' . basename($pngRel);
                Storage::disk('public')->put($storageImgPath, file_get_contents($sourcePng));
            }

            $materi = PembinaanMateri::updateOrCreate(
                ['kode_modul' => $kode],
                [
                    'judul' => $judul,
                    'kategori' => $kategori,
                    'ringkasan' => $ringkasan,
                    'teks_ringkas_wa' => "*[PEMBEKALAN DISIPLIN ASN - {$kode}]*\n*{$judul}*\n\n{$ringkasan}\n\n_Silakan tandai 'Sudah Dibaca' di aplikasi SAKTI._",
                    'file_gambar' => $storageImgPath,
                    'urutan' => $i + 1,
                    'is_aktif' => true,
                ]
            );

            if ($i < 3 && $materi->pertanyaans()->count() === 0) {
                PembinaanKuisPertanyaan::create([
                    'pembinaan_materi_id' => $materi->id,
                    'pertanyaan' => "Apa dasar hukum utama kewajiban dan kode etik pada materi {$kode}?",
                    'opsi_a' => 'UU Nomor 20 Tahun 2023 tentang ASN',
                    'opsi_b' => 'Peraturan Lalu Lintas Jalan',
                    'opsi_c' => 'Aturan Internal Swasta',
                    'opsi_d' => 'Tidak ada dasar hukum',
                    'jawaban_benar' => 'a',
                    'urutan' => 1,
                ]);
                PembinaanKuisPertanyaan::create([
                    'pembinaan_materi_id' => $materi->id,
                    'pertanyaan' => 'Berapa hari kerja minimal jeda penyampaian surat panggilan pemeriksaan sebelum hari pemeriksaan?',
                    'opsi_a' => '1 hari kerja',
                    'opsi_b' => '3 hari kerja',
                    'opsi_c' => '7 hari kerja (PerBKN 6/2022 Pasal 34)',
                    'opsi_d' => '30 hari kerja',
                    'jawaban_benar' => 'c',
                    'urutan' => 2,
                ]);
            }
        }
    }

    private function seedContohKasusDanKegiatan(): void
    {
        if (KasusDisiplin::exists()) {
            return;
        }

        $pegawai = User::query()
            ->whereIn('status_kepegawaian', ['pns', 'pppk'])
            ->whereNotNull('atasan_id')
            ->first();

        if (! $pegawai) {
            return;
        }

        $atasan = $pegawai->atasan;
        $kadis = User::query()->whereHas('roles', fn ($q) => $q->where('name', 'pa'))->first() ?? $atasan;

        $kasus = KasusDisiplin::create([
            'nomor_register' => 'DIS/2026/001',
            'user_id' => $pegawai->id,
            'atasan_langsung_id' => $atasan?->id,
            'pejabat_pemeriksa_id' => $atasan?->id,
            'pejabat_penghukum_id' => $atasan?->id,
            'bidang_id' => $pegawai->bidang_id,
            'jenis_asn' => $pegawai->status_kepegawaian?->value ?? (string) $pegawai->status_kepegawaian,
            'dasar_hukum_kasus' => 'PP Nomor 94 Tahun 2021 tentang Disiplin PNS dan Peraturan BKN Nomor 6 Tahun 2022',
            'status_aturan_lokal' => 'Contoh Pengujian Alur Lengkap (Deteksi sampai Pemulihan)',
            'sumber_deteksi' => 'manual',
            'dasar_pelanggaran' => 'tidak_hadir',
            'uraian_dugaan' => '[CONTOH SEEDER] Tidak masuk kerja tanpa keterangan selama 3 hari kerja berturut-turut pada awal bulan.',
            'tanggal_mulai_pelanggaran' => now()->subDays(25)->toDateString(),
            'tanggal_akhir_pelanggaran' => now()->subDays(23)->toDateString(),
            'jumlah_hari_pelanggaran' => 3,
            'tanggal_dugaan_diketahui' => now()->subDays(22)->toDateString(),
            'sumber_diketahui' => 'Rekap Presensi Bulanan (Seeder)',
            'kategori_dugaan' => 'ringan',
            'status_alur' => 'pemulihan',
            'deadline_klarifikasi_at' => now()->subDays(18)->toDateString(),
            'deadline_perbup_30_hari_at' => now()->addDays(8)->toDateString(),
            'tingkat_hukuman' => 'ringan',
            'jenis_hukuman' => 'Teguran Lisan',
            'tmt_hukuman' => now()->subDays(2)->toDateString(),
            'catatan_penyelesaian' => 'Pegawai telah menjalani pembinaan, pemeriksaan BAP, menerima keputusan, dan menunjukkan perbaikan kehadiran.',
            'disetujui_penutupan_oleh' => $atasan?->id,
            'disetujui_penutupan_at' => now()->subDay(),
            'hash_dokumen' => hash('sha256', 'DIS/2026/001|' . $pegawai->id),
            'created_by' => $atasan?->id,
        ]);

        KasusDisiplinTemuan::create([
            'kasus_disiplin_id' => $kasus->id,
            'tanggal_kejadian' => now()->subDays(23)->toDateString(),
            'jenis_temuan' => 'kontak_pegawai',
            'uraian_fakta' => 'Upaya menghubungi pegawai melalui pesan WhatsApp dan telepon dinas untuk konfirmasi ketidakhadiran.',
            'kanal_kontak' => 'wa',
            'waktu_kontak' => now()->subDays(22),
            'created_by' => $atasan?->id,
        ]);

        KasusDisiplinDokumen::create([
            'kasus_disiplin_id' => $kasus->id,
            'tahap' => 'pembinaan_lisan',
            'jenis_dokumen' => 'ba_pembinaan',
            'nomor_surat' => '800/BA-01/DIS/2026',
            'tanggal_surat' => now()->subDays(17)->toDateString(),
            'isi_ringkas' => 'Berita Acara Pembinaan awal antara atasan langsung dan pegawai.',
            'disetujui_pegawai_at' => now()->subDays(17),
            'disetujui_pejabat_id' => $atasan?->id,
            'disetujui_pejabat_at' => now()->subDays(17),
            'locked_at' => now()->subDays(17),
            'created_by' => $atasan?->id,
        ]);

        KasusDisiplinStatusLog::create([
            'kasus_disiplin_id' => $kasus->id,
            'dari_status' => 'deteksi',
            'ke_status' => 'pemulihan',
            'aksi' => 'seeder_contoh',
            'aktor_id' => $atasan?->id,
            'catatan' => 'Data contoh seeder alur lengkap deteksi sampai pemulihan.',
        ]);

        $materiPertama = PembinaanMateri::first();
        $kegiatan = PembinaanKegiatan::create([
            'judul' => 'Pembekalan Disiplin ASN & Nilai BerAKHLAK (Contoh)',
            'jenis' => 'briefing_pembekalan',
            'tanggal' => now()->subDays(5)->toDateString(),
            'waktu_mulai' => '08:00:00',
            'waktu_selesai' => '09:30:00',
            'tempat_media' => 'Aula Dinas Pariwisata, Pemuda dan Olahraga',
            'bidang_id' => $pegawai->bidang_id,
            'pembina_id' => $kadis?->id,
            'pembinaan_materi_id' => $materiPertama?->id,
            'catatan_hasil' => 'Seluruh peserta memahami kewajiban jam kerja dan alur pembinaan.',
            'status' => 'terjadwal',
            'created_by' => $kadis?->id,
        ]);

        PembinaanKegiatanPeserta::create([
            'pembinaan_kegiatan_id' => $kegiatan->id,
            'user_id' => $pegawai->id,
            'status_hadir' => 'hadir',
            'waktu_absen' => now()->subDays(5),
            'disetujui_peserta_at' => now()->subDays(5),
        ]);

        PembinaanKegiatanBukti::create([
            'pembinaan_kegiatan_id' => $kegiatan->id,
            'jenis_bukti' => 'daftar_hadir',
            'judul_bukti' => 'Daftar Hadir Digital Tersistem',
            'file_path' => 'pembinaan/contoh-daftar-hadir.pdf',
            'uploaded_by' => $kadis?->id,
        ]);

        KonsultasiPengaduan::create([
            'kode_tiket' => 'KNS-' . now()->format('Ym') . '-001',
            'pelapor_id' => $pegawai->id,
            'bidang_id' => $pegawai->bidang_id,
            'jenis' => 'konsultasi_disiplin',
            'is_rahasia' => true,
            'judul' => 'Konsultasi Aturan Jam Kerja dan Izin Mendesak (Contoh)',
            'uraian' => 'Mohon arahan terkait tata cara pengajuan izin mendesak keluarga agar tidak tercatat alpa.',
            'jadwal_konsultasi_at' => now()->addDays(2)->setTime(10, 0),
            'media_konsultasi' => 'Tatap Muka di Ruang Kabid',
            'status' => 'masuk',
        ]);
    }
}
