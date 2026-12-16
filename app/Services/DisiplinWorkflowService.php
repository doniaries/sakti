<?php

namespace App\Services;

use App\Models\AbsensiHarian;
use App\Models\DinasLuar;
use App\Models\DisiplinKonfigurasiAturan;
use App\Models\HariLibur;
use App\Models\KasusDisiplin;
use App\Models\KasusDisiplinDokumen;
use App\Models\KasusDisiplinStatusLog;
use App\Models\KasusDisiplinTemuan;
use App\Models\PembinaanKegiatan;
use App\Models\PengajuanIzin;
use App\Models\SuratTugas;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class DisiplinWorkflowService
{
    public function __construct(
        private readonly DisiplinPdfService $pdfService
    ) {}

    /**
     * Hitung tanggal setelah N hari kerja (melewati Sabtu, Minggu, dan tabel hari_liburs).
     */
    public function tambahHariKerja(Carbon $mulai, int $jumlahHari): Carbon
    {
        $tanggal = $mulai->copy()->startOfDay();
        $liburSet = HariLibur::query()
            ->where('is_aktif', true)
            ->whereBetween('tanggal', [$tanggal->toDateString(), $tanggal->copy()->addDays($jumlahHari * 3 + 15)->toDateString()])
            ->pluck('tanggal')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->flip()
            ->all();

        $sisa = $jumlahHari;
        while ($sisa > 0) {
            $tanggal->addDay();
            if ($tanggal->isWeekend() || isset($liburSet[$tanggal->toDateString()])) {
                continue;
            }
            $sisa--;
        }

        return $tanggal;
    }

    /**
     * Hitung selisih hari kerja antara dua tanggal.
     */
    public function hitungSelisihHariKerja(Carbon $awal, Carbon $akhir): int
    {
        if ($akhir->lt($awal)) {
            return -1 * $this->hitungSelisihHariKerja($akhir, $awal);
        }

        $liburSet = HariLibur::query()
            ->where('is_aktif', true)
            ->whereBetween('tanggal', [$awal->toDateString(), $akhir->toDateString()])
            ->pluck('tanggal')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->flip()
            ->all();

        $count = 0;
        $cursor = $awal->copy()->startOfDay();
        while ($cursor->lt($akhir->copy()->startOfDay())) {
            $cursor->addDay();
            if (! $cursor->isWeekend() && ! isset($liburSet[$cursor->toDateString()])) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Pemutihan otomatis hari ketidakhadiran terhadap Hari Libur, Izin/Cuti, Dinas Luar, dan Surat Tugas.
     *
     * @return array{tanggal_bersih: array<int, string>, diputihkan: array<string, string>}
     */
    public function evaluasiPemutihanTanggal(User $pegawai, Carbon $mulai, Carbon $selesai): array
    {
        $liburs = HariLibur::query()
            ->where('is_aktif', true)
            ->whereBetween('tanggal', [$mulai->toDateString(), $selesai->toDateString()])
            ->pluck('nama', 'tanggal')
            ->all();

        $izins = PengajuanIzin::query()
            ->where('user_id', $pegawai->id)
            ->whereIn('status', ['disetujui', 'selesai'])
            ->whereDate('tanggal_mulai', '<=', $selesai->toDateString())
            ->whereDate('tanggal_selesai', '>=', $mulai->toDateString())
            ->get(['tanggal_mulai', 'tanggal_selesai', 'status']);

        $dinasLuars = DinasLuar::query()
            ->where(function ($q) use ($pegawai): void {
                $q->whereJsonContains('pegawai_ids', $pegawai->id)
                    ->orWhereJsonContains('pegawai_ids', (string) $pegawai->id)
                    ->orWhere('created_by', $pegawai->id);
            })
            ->whereIn('status', ['disetujui', 'terverifikasi'])
            ->whereDate('tanggal_mulai', '<=', $selesai->toDateString())
            ->whereDate('tanggal_selesai', '>=', $mulai->toDateString())
            ->get(['tanggal_mulai', 'tanggal_selesai']);

        $suratTugas = SuratTugas::query()
            ->whereHas('pegawais', fn ($q) => $q->where('users.id', $pegawai->id))
            ->whereIn('status', ['disetujui', 'ditandatangani', 'selesai'])
            ->whereDate('tanggal_mulai', '<=', $selesai->toDateString())
            ->whereDate('tanggal_selesai', '>=', $mulai->toDateString())
            ->get(['tanggal_mulai', 'tanggal_selesai', 'nomor_surat']);

        $tanggalBersih = [];
        $diputihkan = [];
        $cursor = $mulai->copy();

        while ($cursor->lte($selesai)) {
            $tgl = $cursor->toDateString();
            if ($cursor->isWeekend()) {
                $diputihkan[$tgl] = 'Akhir Pekan';
            } elseif (isset($liburs[$tgl])) {
                $diputihkan[$tgl] = 'Hari Libur: ' . $liburs[$tgl];
            } elseif ($izins->first(fn ($i) => $tgl >= $i->tanggal_mulai->toDateString() && $tgl <= $i->tanggal_selesai->toDateString())) {
                $diputihkan[$tgl] = 'Izin / Cuti Disetujui';
            } elseif ($dinasLuars->first(fn ($d) => $tgl >= Carbon::parse($d->tanggal_mulai)->toDateString() && $tgl <= Carbon::parse($d->tanggal_selesai)->toDateString())) {
                $diputihkan[$tgl] = 'Dinas Luar';
            } elseif ($st = $suratTugas->first(fn ($s) => $tgl >= Carbon::parse($s->tanggal_mulai)->toDateString() && $tgl <= Carbon::parse($s->tanggal_selesai)->toDateString())) {
                $diputihkan[$tgl] = 'Surat Tugas ' . ($st->nomor_surat ?? '');
            } else {
                $tanggalBersih[] = $tgl;
            }
            $cursor->addDay();
        }

        return [
            'tanggal_bersih' => $tanggalBersih,
            'diputihkan' => $diputihkan,
        ];
    }

    /**
     * Buat kasus disiplin baru (hanya PNS, PPPK, atau PPPK Paruh Waktu; kontrak ditolak).
     */
    public function buatKasus(User $pegawai, User $aktor, array $data): KasusDisiplin
    {
        $statusKepegawaian = $pegawai->status_kepegawaian?->value ?? (string) $pegawai->status_kepegawaian;
        if (! in_array($statusKepegawaian, ['pns', 'pppk', 'pppk_paruh_waktu'], true)) {
            throw new InvalidArgumentException('Modul Pembinaan & Disiplin ASN hanya berlaku untuk PNS dan PPPK (kontrak tidak termasuk).');
        }

        $isPppk = in_array($statusKepegawaian, ['pppk', 'pppk_paruh_waktu'], true);
        $dasarHukum = $isPppk
            ? 'PP Nomor 49 Tahun 2018 Pasal 51–52 tentang Manajemen PPPK serta tata cara pengenaan sanksi disiplin PNS (PP 94/2021 & Peraturan BKN 6/2022)'
            : 'PP Nomor 94 Tahun 2021 tentang Disiplin PNS dan Peraturan BKN Nomor 6 Tahun 2022';

        $statusLokal = $isPppk
            ? 'PP 49/2018 + tata cara disiplin PNS, penetapan lokal belum terkonfirmasi'
            : 'Aktif sesuai PP 94/2021 & PerBKN 6/2022 (pengingat lokal Perbup Sijunjung 28/2022)';

        $tglDiketahui = Carbon::parse($data['tanggal_dugaan_diketahui'] ?? now());
        $atasan = $pegawai->atasan;

        $kasus = DB::transaction(function () use ($pegawai, $aktor, $data, $statusKepegawaian, $dasarHukum, $statusLokal, $tglDiketahui, $atasan): KasusDisiplin {
            $urutan = KasusDisiplin::whereYear('created_at', now()->year)->count() + 1;
            $nomorRegister = sprintf('DIS/%s/%03d', now()->format('Y'), $urutan);

            $kasus = KasusDisiplin::create([
                'nomor_register' => $nomorRegister,
                'user_id' => $pegawai->id,
                'atasan_langsung_id' => $data['atasan_langsung_id'] ?? $atasan?->id,
                'pejabat_pemeriksa_id' => $data['pejabat_pemeriksa_id'] ?? $atasan?->id,
                'pejabat_penghukum_id' => $data['pejabat_penghukum_id'] ?? $atasan?->id,
                'bidang_id' => $pegawai->bidang_id,
                'jenis_asn' => $statusKepegawaian,
                'dasar_hukum_kasus' => $dasarHukum,
                'status_aturan_lokal' => $statusLokal,
                'sumber_deteksi' => $data['sumber_deteksi'] ?? 'manual',
                'dasar_pelanggaran' => $data['dasar_pelanggaran'] ?? 'tidak_hadir',
                'is_penugasan_lisan_tanpa_st' => (bool) ($data['is_penugasan_lisan_tanpa_st'] ?? false),
                'uraian_dugaan' => $data['uraian_dugaan'],
                'tanggal_mulai_pelanggaran' => $data['tanggal_mulai_pelanggaran'] ?? null,
                'tanggal_akhir_pelanggaran' => $data['tanggal_akhir_pelanggaran'] ?? null,
                'jumlah_hari_pelanggaran' => (int) ($data['jumlah_hari_pelanggaran'] ?? 0),
                'tanggal_dugaan_diketahui' => $tglDiketahui->toDateString(),
                'sumber_diketahui' => $data['sumber_diketahui'] ?? 'Temuan Atasan Langsung',
                'kategori_dugaan' => $data['kategori_dugaan'] ?? 'ringan',
                'status_alur' => $data['status_awal'] ?? 'klarifikasi',
                'deadline_klarifikasi_at' => $this->tambahHariKerja($tglDiketahui, 3)->toDateString(),
                'deadline_perbup_30_hari_at' => $tglDiketahui->copy()->addDays(30)->toDateString(),
                'hash_dokumen' => hash('sha256', $nomorRegister . '|' . $pegawai->id . '|' . now()->timestamp),
                'created_by' => $aktor->id,
            ]);

            KasusDisiplinStatusLog::create([
                'kasus_disiplin_id' => $kasus->id,
                'dari_status' => null,
                'ke_status' => $kasus->status_alur,
                'aksi' => 'buat_kasus',
                'aktor_id' => $aktor->id,
                'catatan' => 'Kasus dibuka dari ' . $kasus->sumber_deteksi . '. Tenggat klarifikasi 3 hari kerja & pengingat 30 hari Perbup Sijunjung 28/2022 Pasal 22 aktif.',
                'ip_address' => request()?->ip(),
                'user_agent' => substr((string) request()?->userAgent(), 0, 250),
            ]);

            return $kasus;
        });

        DisiplinNotifikasiService::kirimNotifKasusBaru($kasus);

        return $kasus;
    }

    /**
     * Transisi tahap terkunci (server-side validation) + auto-generate PDF & notifikasi.
     */
    public function transisiTahap(KasusDisiplin $kasus, string $keTahap, User $aktor, array $payload = []): KasusDisiplin
    {
        $dariTahap = $kasus->status_alur;

        $allowedMap = [
            'deteksi' => ['klarifikasi'],
            'klarifikasi' => ['pembinaan_lisan', 'panggilan_pemeriksaan', 'selesai_pembinaan'],
            'pembinaan_lisan' => ['teguran_tertulis_atasan', 'panggilan_pemeriksaan', 'selesai_pembinaan'],
            'teguran_tertulis_atasan' => ['panggilan_pemeriksaan', 'selesai_pembinaan'],
            'panggilan_pemeriksaan' => ['pemeriksaan_bap'],
            'pemeriksaan_bap' => ['lhp', 'keputusan_hukuman'],
            'lhp' => ['keputusan_hukuman'],
            'keputusan_hukuman' => ['penyampaian_keputusan'],
            'penyampaian_keputusan' => ['upaya_administratif', 'pemulihan'],
            'upaya_administratif' => ['pemulihan'],
        ];

        $allowedNext = $allowedMap[$dariTahap] ?? [];
        if (! in_array($keTahap, $allowedNext, true)) {
            throw new InvalidArgumentException("Urutan tahap tidak sah: dari '{$dariTahap}' tidak dapat langsung ke '{$keTahap}'.");
        }

        // Validasi khusus PerBKN 6/2022 Pasal 34: Panggilan minimal 7 hari kerja sebelum pemeriksaan
        if ($keTahap === 'panggilan_pemeriksaan') {
            $tglPanggil = Carbon::parse($payload['tanggal_panggilan_1'] ?? now());
            $tglPeriksa = Carbon::parse($payload['tanggal_pemeriksaan_1'] ?? $this->tambahHariKerja($tglPanggil, 7));
            if ($this->hitungSelisihHariKerja($tglPanggil, $tglPeriksa) < 7) {
                throw new InvalidArgumentException('Pelanggaran PerBKN 6/2022 Pasal 34: Surat panggilan pemeriksaan pertama wajib disampaikan paling lambat 7 hari kerja sebelum tanggal pemeriksaan.');
            }
            $kasus->tanggal_panggilan_1 = $tglPanggil->toDateString();
            $kasus->tanggal_pemeriksaan_1 = $tglPeriksa->toDateString();
        }

        // Validasi PerBKN 6/2022 Pasal 36(7): LHP hanya bila Pejabat Penghukum lebih tinggi dari Pemeriksa
        if ($keTahap === 'lhp' && ! $kasus->butuhLhp()) {
            $keTahap = 'keputusan_hukuman';
            $payload['catatan'] = trim(($payload['catatan'] ?? '') . ' [Otomatis melewati LHP sesuai PerBKN 6/2022 Pasal 36(7) karena Pejabat Pemeriksa = Pejabat Penghukum]');
        }

        if ($keTahap === 'keputusan_hukuman') {
            if (! $kasus->dokumens()->where('jenis_dokumen', 'bap_pemeriksaan')->exists()) {
                throw new InvalidArgumentException('Pelanggaran PP 94/2021 & PerBKN 6/2022: Keputusan hukuman disiplin tidak boleh dijatuhkan sebelum Berita Acara Pemeriksaan (BAP) dibuat.');
            }
            if (! empty($payload['konfigurasi_aturan_id'])) {
                $aturan = DisiplinKonfigurasiAturan::findOrFail($payload['konfigurasi_aturan_id']);
                if ($aturan->status_kepegawaian !== $kasus->jenis_asn) {
                    throw new InvalidArgumentException("Aturan hukuman tidak cocok: kasus ini berstatus {$kasus->jenis_asn}, tidak boleh memakai aturan {$aturan->status_kepegawaian}.");
                }
                $kasus->konfigurasi_aturan_id = $aturan->id;
                $kasus->tingkat_hukuman = $aturan->tingkat_hukuman;
                $kasus->jenis_hukuman = $aturan->nama_hukuman;
                $kasus->dasar_hukum_kasus = $aturan->dasar_hukum_konsideran;
                $kasus->status_aturan_lokal = $aturan->status_aturan_lokal;
            }
            $kasus->tmt_hukuman = $payload['tmt_hukuman'] ?? now()->toDateString();
        }

        if ($keTahap === 'penyampaian_keputusan') {
            $tglKetetapan = Carbon::parse($payload['tanggal_surat'] ?? now());
            $kasus->deadline_penyerahan_sk_at = $this->tambahHariKerja($tglKetetapan, 14)->toDateString();
            $kasus->deadline_kirim_sk_at = $this->tambahHariKerja($tglKetetapan, 17)->toDateString();
            $kasus->tmt_efektif_otomatis_at = $this->tambahHariKerja($tglKetetapan, 15)->toDateString();
        }

        if (in_array($keTahap, ['pemulihan', 'selesai_pembinaan'], true)) {
            $kasus->disetujui_penutupan_oleh = $aktor->id;
            $kasus->disetujui_penutupan_at = now();
            $kasus->catatan_penyelesaian = $payload['catatan'] ?? $kasus->catatan_penyelesaian;
        }

        $kasus->status_alur = $keTahap;
        $kasus->save();

        KasusDisiplinStatusLog::create([
            'kasus_disiplin_id' => $kasus->id,
            'dari_status' => $dariTahap,
            'ke_status' => $keTahap,
            'aksi' => 'transisi_tahap',
            'aktor_id' => $aktor->id,
            'catatan' => $payload['catatan'] ?? "Berpindah dari {$dariTahap} ke {$keTahap}.",
            'ip_address' => request()?->ip(),
            'user_agent' => substr((string) request()?->userAgent(), 0, 250),
        ]);

        // Terbitkan dokumen PDF otomatis sesuai tahap yang baru diproses
        $jenisDocMap = [
            'pembinaan_lisan' => ['ba_pembinaan', 'Berita Acara Pembinaan'],
            'teguran_tertulis_atasan' => ['teguran_tertulis', 'Surat Teguran Atasan'],
            'panggilan_pemeriksaan' => ['surat_panggilan_1', 'Surat Panggilan Pemeriksaan I'],
            'pemeriksaan_bap' => ['bap_pemeriksaan', 'Berita Acara Pemeriksaan (BAP)'],
            'lhp' => ['lhp', 'Laporan Hasil Pemeriksaan (LHP)'],
            'keputusan_hukuman' => ['keputusan_hukuman', 'Keputusan Hukuman Disiplin'],
            'penyampaian_keputusan' => ['ba_penyampaian_sk', 'Berita Acara Penyampaian Keputusan'],
        ];

        if (isset($jenisDocMap[$keTahap])) {
            [$jenisDoc, $judulDoc] = $jenisDocMap[$keTahap];
            $doc = KasusDisiplinDokumen::create([
                'kasus_disiplin_id' => $kasus->id,
                'tahap' => $keTahap,
                'jenis_dokumen' => $jenisDoc,
                'nomor_surat' => $payload['nomor_surat'] ?? ('800/' . strtoupper($jenisDoc) . '/' . $kasus->id . '/' . now()->format('Y')),
                'tanggal_surat' => $payload['tanggal_surat'] ?? now()->toDateString(),
                'isi_ringkas' => $payload['isi_ringkas'] ?? $payload['catatan'] ?? $judulDoc,
                'disetujui_pejabat_id' => $aktor->id,
                'disetujui_pejabat_at' => now(),
                'penolakan_ttd_pegawai' => (bool) ($payload['penolakan_ttd_pegawai'] ?? false),
                'catatan_penolakan_ttd' => $payload['catatan_penolakan_ttd'] ?? null,
                'locked_at' => now(),
                'created_by' => $aktor->id,
            ]);

            $this->pdfService->generateAndAttach($kasus, $doc);
            if ($jenisDoc === 'surat_panggilan_1') {
                DisiplinNotifikasiService::kirimSuratPanggilan($kasus, $doc);
            } else {
                DisiplinNotifikasiService::kirimNotifDokumenTerbit($kasus, $doc, $judulDoc);
            }
        }

        return $kasus->fresh();
    }

    /**
     * Tutup kegiatan pembinaan dengan validasi bukti minimum wajib.
     */
    public function tutupKegiatanPembinaan(PembinaanKegiatan $kegiatan, User $aktor): PembinaanKegiatan
    {
        $kurang = $kegiatan->getBuktiKurang();
        if (! empty($kurang)) {
            throw new InvalidArgumentException('Kegiatan pembinaan belum dapat ditutup. Bukti wajib yang masih kurang: ' . implode(', ', $kurang));
        }

        $kegiatan->update([
            'status' => 'selesai',
            'ditutup_oleh' => $aktor->id,
            'ditutup_at' => now(),
        ]);

        return $kegiatan->fresh();
    }

    /**
     * Catat temuan/upaya kontak baru (immutable).
     */
    public function catatTemuan(KasusDisiplin $kasus, User $aktor, array $data): KasusDisiplinTemuan
    {
        return KasusDisiplinTemuan::create([
            'kasus_disiplin_id' => $kasus->id,
            'absensi_harian_id' => $data['absensi_harian_id'] ?? null,
            'tanggal_kejadian' => $data['tanggal_kejadian'] ?? now()->toDateString(),
            'jenis_temuan' => $data['jenis_temuan'] ?? 'kontak_pegawai',
            'uraian_fakta' => $data['uraian_fakta'],
            'kanal_kontak' => $data['kanal_kontak'] ?? null,
            'waktu_kontak' => $data['waktu_kontak'] ?? now(),
            'saksi' => $data['saksi'] ?? null,
            'bukti_file' => $data['bukti_file'] ?? null,
            'created_by' => $aktor->id,
        ]);
    }
}
