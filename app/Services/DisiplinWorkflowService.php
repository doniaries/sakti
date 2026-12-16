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
use App\Models\Lhk;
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

        // Aturan PP 94/2021 Pasal 9(1)c & Pasal 33: alpa kumulatif >= 3 hari TIDAK boleh ditutup sebagai pembinaan awal membaik
        if ($keTahap === 'selesai_pembinaan' && $kasus->dasar_pelanggaran === 'tidak_hadir' && (int) $kasus->jumlah_hari_pelanggaran >= 3) {
            throw new InvalidArgumentException('Penutupan sebagai Pembinaan Awal Membaik ditolak: alpa kumulatif sudah mencapai ambang hukuman (>= 3 hari). Wajib lanjut ke Panggilan Pemeriksaan dan Keputusan Hukuman Disiplin.');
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

        if (! empty($payload['alasan_koreksi'])) {
            KasusDisiplinStatusLog::create([
                'kasus_disiplin_id' => $kasus->id,
                'dari_status' => $dariTahap,
                'ke_status' => $keTahap,
                'aksi' => 'koreksi_data_oleh_atasan',
                'aktor_id' => $aktor->id,
                'catatan' => 'Alasan koreksi data oleh atasan: ' . $payload['alasan_koreksi'],
                'ip_address' => request()?->ip(),
                'user_agent' => substr((string) request()?->userAgent(), 0, 250),
            ]);
        }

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
                'nomor_surat' => ! empty($payload['nomor_surat'])
                ? $payload['nomor_surat']
                : $this->generateNomorSurat($kasus, $jenisDoc),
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
     * Kumpulkan ringkasan otomatis dari database untuk mengisi formulir tahap proses tanpa ketik ulang.
     *
     * @return array<string, mixed>
     */
    public function ringkasanDataOtomatis(KasusDisiplin $kasus): array
    {
        $kasus->loadMissing(['pegawai.jabatan', 'pegawai.bidang', 'atasanLangsung', 'temuans']);
        $pegawai = $kasus->pegawai;
        $tahun = now()->year;

        $tanggalAlpa = $pegawai
            ? AbsensiHarian::query()
                ->where('user_id', $pegawai->id)
                ->whereYear('tanggal', $tahun)
                ->where('status', 'tidak_hadir')
                ->orderBy('tanggal')
                ->pluck('tanggal')
                ->map(fn ($d) => Carbon::parse($d)->format('d/m/Y'))
                ->all()
            : [];

        $rekapPresensi = $pegawai
            ? AbsensiHarian::query()
                ->where('user_id', $pegawai->id)
                ->whereYear('tanggal', $tahun)
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status')
                ->all()
            : [];

        $lhkTerakhir = $pegawai
            ? Lhk::query()->where('user_id', $pegawai->id)->latest('tanggal')->first(['tanggal', 'status_kehadiran'])
            : null;

        $pangkat = $pegawai?->pangkat_golongan instanceof \BackedEnum
            ? $pegawai->pangkat_golongan->value
            : ($pegawai?->pangkat_golongan ?? '-');

        $opsiNext = $this->opsiTahapBerikutnya($kasus);
        $saranTahap = array_key_first($opsiNext) ?? '';
        $alpaKumulatif = max((int) $kasus->jumlah_hari_pelanggaran, count($tanggalAlpa));

        $aturanSaran = DisiplinKonfigurasiAturan::query()
            ->where('status_kepegawaian', $kasus->jenis_asn)
            ->where('is_aktif', true)
            ->where(function ($q) use ($alpaKumulatif): void {
                $q->whereNull('ambang_alpa_min')->orWhere('ambang_alpa_min', '<=', max(3, $alpaKumulatif));
            })
            ->orderByDesc('ambang_alpa_min')
            ->first();

        $temuanTerakhir = $kasus->temuans->first();

        $catatanDraft = sprintf(
            'Validasi data %s (NIP/NI PPPK: %s): alpa kumulatif tahun %d tercatat %d hari%s. LHK terakhir: %s.%s',
            $pegawai?->name ?? '-',
            $pegawai?->nip ?? '-',
            $tahun,
            $alpaKumulatif,
            ! empty($tanggalAlpa) ? ' (' . implode(', ', array_slice($tanggalAlpa, 0, 8)) . ')' : '',
            $lhkTerakhir?->tanggal ? $lhkTerakhir->tanggal->format('d/m/Y') : 'belum ada',
            $temuanTerakhir ? ' Temuan terakhir: ' . $temuanTerakhir->uraian_fakta : ''
        );

        return [
            'nama' => $pegawai?->name ?? '-',
            'nip' => $pegawai?->nip ?? '-',
            'pangkat_golongan' => $pangkat,
            'jabatan' => $pegawai?->jabatan?->nama ?? '-',
            'bidang' => $pegawai?->bidang?->nama ?? '-',
            'atasan_langsung' => $kasus->atasanLangsung?->name ?? '-',
            'jenis_asn' => strtoupper(str_replace('_', ' ', $kasus->jenis_asn)),
            'tahap_berjalan' => $kasus->status_label,
            'alpa_kumulatif' => $alpaKumulatif,
            'tanggal_alpa' => $tanggalAlpa,
            'rekap_presensi' => $rekapPresensi,
            'lhk_terakhir' => $lhkTerakhir?->tanggal?->format('d/m/Y') ?? 'Belum ada LHK',
            'jumlah_temuan' => $kasus->temuans->count(),
            'temuan_terakhir' => $temuanTerakhir?->uraian_fakta ?? '-',
            'saran_tahap' => $saranTahap,
            'saran_aturan_id' => $aturanSaran?->id,
            'nomor_surat_otomatis' => $saranTahap ? $this->generateNomorSurat($kasus, $saranTahap) : '',
            'catatan_draft' => $catatanDraft,
        ];
    }

    /**
     * Daftar opsi tahap berikutnya yang sah untuk kasus ini.
     *
     * @return array<string, string>
     */
    public function opsiTahapBerikutnya(KasusDisiplin $kasus): array
    {
        $wajibProsesFormal = $kasus->dasar_pelanggaran === 'tidak_hadir' && (int) $kasus->jumlah_hari_pelanggaran >= 3;

        $opsi = match ($kasus->status_alur) {
            'deteksi' => ['klarifikasi' => KasusDisiplin::TAHAP_LABELS['klarifikasi']],
            'klarifikasi' => [
                'pembinaan_lisan' => KasusDisiplin::TAHAP_LABELS['pembinaan_lisan'],
                'panggilan_pemeriksaan' => KasusDisiplin::TAHAP_LABELS['panggilan_pemeriksaan'],
                'selesai_pembinaan' => KasusDisiplin::TAHAP_LABELS['selesai_pembinaan'],
            ],
            'pembinaan_lisan' => [
                'teguran_tertulis_atasan' => KasusDisiplin::TAHAP_LABELS['teguran_tertulis_atasan'],
                'panggilan_pemeriksaan' => KasusDisiplin::TAHAP_LABELS['panggilan_pemeriksaan'],
                'selesai_pembinaan' => KasusDisiplin::TAHAP_LABELS['selesai_pembinaan'],
            ],
            'teguran_tertulis_atasan' => [
                'panggilan_pemeriksaan' => KasusDisiplin::TAHAP_LABELS['panggilan_pemeriksaan'],
                'selesai_pembinaan' => KasusDisiplin::TAHAP_LABELS['selesai_pembinaan'],
            ],
            'panggilan_pemeriksaan' => ['pemeriksaan_bap' => KasusDisiplin::TAHAP_LABELS['pemeriksaan_bap']],
            'pemeriksaan_bap' => $kasus->butuhLhp()
                ? ['lhp' => KasusDisiplin::TAHAP_LABELS['lhp']]
                : ['keputusan_hukuman' => '8. Keputusan Hukuman Disiplin (Langsung Tanpa LHP — PerBKN 6/2022 Pasal 36(7))'],
            'lhp' => ['keputusan_hukuman' => KasusDisiplin::TAHAP_LABELS['keputusan_hukuman']],
            'keputusan_hukuman' => ['penyampaian_keputusan' => KasusDisiplin::TAHAP_LABELS['penyampaian_keputusan']],
            'penyampaian_keputusan' => [
                'upaya_administratif' => KasusDisiplin::TAHAP_LABELS['upaya_administratif'],
                'pemulihan' => KasusDisiplin::TAHAP_LABELS['pemulihan'],
            ],
            'upaya_administratif' => ['pemulihan' => KasusDisiplin::TAHAP_LABELS['pemulihan']],
            default => [],
        };

        if ($wajibProsesFormal) {
            unset($opsi['selesai_pembinaan']);
        }

        return $opsi;
    }

    /**
     * Seluruh daftar tahap berurutan beserta statusnya (sudah_dilalui, saat_ini, tersedia, dilewati, terkunci).
     *
     * @return array<string, array{label: string, status: string, selectable: bool}>
     */
    public function daftarTahapDenganStatus(KasusDisiplin $kasus): array
    {
        $urutanSaatIni = KasusDisiplin::TAHAP_URUTAN[$kasus->status_alur] ?? 1;
        $opsiTersedia = $this->opsiTahapBerikutnya($kasus);
        $sudahLog = $kasus->statusLogs()->pluck('ke_status')->unique()->all();

        $hasil = [];
        foreach (KasusDisiplin::TAHAP_LABELS as $kode => $label) {
            if ($kode === 'selesai_pembinaan' && ! isset($opsiTersedia[$kode]) && $kasus->status_alur !== 'selesai_pembinaan') {
                continue;
            }

            $urutan = KasusDisiplin::TAHAP_URUTAN[$kode] ?? 99;
            $selectable = isset($opsiTersedia[$kode]);

            if ($kode === $kasus->status_alur) {
                $status = 'saat_ini';
            } elseif ($kode === 'lhp' && ! $kasus->butuhLhp()) {
                $status = 'dilewati';
            } elseif (in_array($kode, $sudahLog, true) || ($urutan < $urutanSaatIni && $kode !== 'lhp')) {
                $status = 'sudah_dilalui';
            } elseif ($selectable) {
                $status = 'tersedia';
            } else {
                $status = 'terkunci';
            }

            $hasil[$kode] = [
                'label' => $opsiTersedia[$kode] ?? $label,
                'status' => $status,
                'selectable' => $selectable,
            ];
        }

        return $hasil;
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
     * Penomoran surat/dokumen dinas otomatis per bidang dan tahun berjalan.
     */
    public function generateNomorSurat(KasusDisiplin $kasus, string $jenisDoc): string
    {
        $kasus->loadMissing('bidang:id,singkatan');
        $kodeBidang = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($kasus->bidang?->singkatan ?? 'UMUM')) ?: 'UMUM');

        $kodeDocMap = [
            'ba_pembinaan' => 'BAPEM',
            'teguran_tertulis' => 'STG',
            'pernyataan_kesanggupan' => 'SPK',
            'surat_panggilan_1' => 'SP1',
            'surat_panggilan_2' => 'SP2',
            'bap_pemeriksaan' => 'BAP',
            'lhp' => 'LHP',
            'keputusan_hukuman' => 'SK',
            'ba_penyampaian_sk' => 'BASK',
            'nota_laporan_kadis' => 'NL',
            'catatan_arahan_lisan' => 'CD',
        ];
        $kodeDoc = $kodeDocMap[$jenisDoc] ?? 'DIS';
        $tahun = now()->year;

        $urut = KasusDisiplinDokumen::query()
            ->whereYear('created_at', $tahun)
            ->whereHas('kasus', fn ($q) => $q->where('bidang_id', $kasus->bidang_id))
            ->count() + 1;

        return sprintf('800.1.6.2/%03d/%s/%s/%d', $urut, $kodeDoc, $kodeBidang, $tahun);
    }

    /**
     * Deteksi otomatis alpa kumulatif tahun berjalan dari presensi dengan pemutihan.
     * Hanya membuat draf temuan ('deteksi') + notifikasi saran ke atasan langsung.
     * Tidak menyatakan bersalah, tidak menjatuhkan hukuman, dan tidak menutup kasus.
     *
     * @return array{dibuat: int, dilewati: int, daftar: array<int, string>}
     */
    public function deteksiOtomatisPresensiTahunBerjalan(User $aktor, ?int $tahun = null): array
    {
        $tahun = $tahun ?? (int) now()->year;
        $awalTahun = Carbon::create($tahun, 1, 1)->startOfDay();
        $akhir = $tahun === (int) now()->year ? now()->startOfDay() : Carbon::create($tahun, 12, 31)->startOfDay();

        $pegawais = User::query()
            ->bukanSuperAdmin()
            ->where('aktif', true)
            ->whereIn('status_kepegawaian', ['pns', 'pppk', 'pppk_paruh_waktu'])
            ->with('atasan:id,name')
            ->get();

        $dibuat = 0;
        $dilewati = 0;
        $daftar = [];

        foreach ($pegawais as $pegawai) {
            $sudahAdaAktif = KasusDisiplin::query()
                ->where('user_id', $pegawai->id)
                ->whereNotIn('status_alur', ['pemulihan', 'selesai_pembinaan'])
                ->exists();

            if ($sudahAdaAktif) {
                $dilewati++;
                continue;
            }

            $alpaDates = AbsensiHarian::query()
                ->where('user_id', $pegawai->id)
                ->whereBetween('tanggal', [$awalTahun->toDateString(), $akhir->toDateString()])
                ->where('status', 'tidak_hadir')
                ->pluck('tanggal')
                ->map(fn ($d) => Carbon::parse($d)->toDateString())
                ->all();

            $telatBulanIni = AbsensiHarian::query()
                ->where('user_id', $pegawai->id)
                ->whereYear('tanggal', $akhir->year)
                ->whereMonth('tanggal', $akhir->month)
                ->where('status', 'terlambat')
                ->count();

            if (empty($alpaDates) && $telatBulanIni <= 3) {
                continue;
            }

            $alpaBersih = [];
            if (! empty($alpaDates)) {
                $eval = $this->evaluasiPemutihanTanggal($pegawai, Carbon::parse(min($alpaDates)), Carbon::parse(max($alpaDates)));
                $alpaBersih = array_values(array_intersect($alpaDates, $eval['tanggal_bersih']));
            }

            $jumlahAlpa = count($alpaBersih);
            if ($jumlahAlpa < 3 && $telatBulanIni <= 3) {
                continue;
            }

            $dasar = $jumlahAlpa >= 3 ? 'tidak_hadir' : 'terlambat';
            $saran = $jumlahAlpa >= 3
                ? "Saran: Validasi temuan ({$jumlahAlpa} hari alpa kumulatif) lalu teruskan ke Klarifikasi (3 hari kerja) / Pembinaan Awal."
                : "Saran: Validasi keterlambatan ({$telatBulanIni}x bulan ini) lalu buka Klarifikasi (3 hari kerja).";

            $kasus = $this->buatKasus($pegawai, $aktor, [
                'status_awal' => 'deteksi',
                'sumber_deteksi' => 'otomatis_presensi',
                'dasar_pelanggaran' => $dasar,
                'kategori_dugaan' => $jumlahAlpa >= 11 ? 'sedang' : 'ringan',
                'tanggal_mulai_pelanggaran' => $alpaBersih[0] ?? $akhir->copy()->startOfMonth()->toDateString(),
                'tanggal_akhir_pelanggaran' => ! empty($alpaBersih) ? end($alpaBersih) : $akhir->toDateString(),
                'jumlah_hari_pelanggaran' => $jumlahAlpa > 0 ? $jumlahAlpa : $telatBulanIni,
                'tanggal_dugaan_diketahui' => now()->toDateString(),
                'sumber_diketahui' => "Deteksi Presensi Tahun {$tahun} (Dengan Pemutihan)",
                'uraian_dugaan' => $jumlahAlpa >= 3
                    ? "Draf temuan otomatis: tercatat {$jumlahAlpa} hari kerja tidak masuk kerja tanpa keterangan sah pada tahun {$tahun} (" . implode(', ', array_slice($alpaBersih, 0, 10)) . (count($alpaBersih) > 10 ? ', ...' : '') . ') setelah pemutihan cuti, izin, dinas luar, surat tugas, dan hari libur.'
                    : "Draf temuan otomatis: tercatat {$telatBulanIni} kali keterlambatan pada bulan berjalan.",
            ]);

            $this->catatTemuan($kasus, $aktor, [
                'tanggal_kejadian' => now()->toDateString(),
                'jenis_temuan' => 'absensi',
                'uraian_fakta' => 'Data otomatis sistem: ' . ($jumlahAlpa >= 3 ? "{$jumlahAlpa} hari alpa bersih (" . implode(', ', $alpaBersih) . ')' : "{$telatBulanIni}x terlambat bulan ini") . '.',
            ]);

            DisiplinNotifikasiService::kirimNotifDeteksiAtasan($kasus, $saran);
            $dibuat++;
            $daftar[] = "{$kasus->nomor_register} ({$pegawai->name})";
        }

        return ['dibuat' => $dibuat, 'dilewati' => $dilewati, 'daftar' => $daftar];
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
