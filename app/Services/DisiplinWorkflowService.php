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
use Illuminate\Support\Facades\Cache;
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
            ->map(fn($d) => Carbon::parse($d)->toDateString())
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
            ->map(fn($d) => Carbon::parse($d)->toDateString())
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
            ->whereHas('pegawais', fn($q) => $q->where('users.id', $pegawai->id))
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
            } elseif ($izins->first(fn($i) => $tgl >= $i->tanggal_mulai->toDateString() && $tgl <= $i->tanggal_selesai->toDateString())) {
                $diputihkan[$tgl] = 'Izin / Cuti Disetujui';
            } elseif ($dinasLuars->first(fn($d) => $tgl >= Carbon::parse($d->tanggal_mulai)->toDateString() && $tgl <= Carbon::parse($d->tanggal_selesai)->toDateString())) {
                $diputihkan[$tgl] = 'Dinas Luar';
            } elseif ($st = $suratTugas->first(fn($s) => $tgl >= Carbon::parse($s->tanggal_mulai)->toDateString() && $tgl <= Carbon::parse($s->tanggal_selesai)->toDateString())) {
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
            ->map(fn($d) => Carbon::parse($d)->format('d/m/Y'))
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
            ->whereHas('kasus', fn($q) => $q->where('bidang_id', $kasus->bidang_id))
            ->count() + 1;

        return sprintf('800.1.6.2/%03d/%s/%s/%d', $urut, $kodeDoc, $kodeBidang, $tahun);
    }

    public static function lupakanCacheJaring(?int $tahun = null, ?int $bidangId = null): void
    {
        $tahun = $tahun ?? (int) now()->year;
        foreach (['all', (string) ($bidangId ?? '')] as $scope) {
            if ($scope === '') {
                continue;
            }
            Cache::forget("disiplin_jaring_{$tahun}_{$scope}_1");
            Cache::forget("disiplin_jaring_{$tahun}_{$scope}_0");
        }
    }

    /**
     * Menjaring data absensi pegawai di semua bulan dalam satu tahun, dirinci per bulan dan ditotalkan.
     * Menggunakan hari kerja yang sudah memiliki sinkronisasi presensi instansi + pemutihan resmi.
     *
     * @return array<int, array<string, mixed>>
     */
    public function jaringAbsensiSemuaBulan(?int $tahun = null, ?int $bidangId = null, bool $hanyaBerkasus = true): array
    {
        $tahun = $tahun ?? (int) now()->year;
        $cacheKey = "disiplin_jaring_{$tahun}_" . ($bidangId ?? 'all') . '_' . ($hanyaBerkasus ? '1' : '0');

        return Cache::remember($cacheKey, 180, function () use ($tahun, $bidangId, $hanyaBerkasus): array {
            return $this->hitungJaringAbsensiSemuaBulan($tahun, $bidangId, $hanyaBerkasus);
        });
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function hitungJaringAbsensiSemuaBulan(int $tahun, ?int $bidangId, bool $hanyaBerkasus): array
    {
        $awalTahun = Carbon::create($tahun, 1, 1)->toDateString();
        $akhirCarbon = $tahun === (int) now()->year ? now()->startOfDay() : Carbon::create($tahun, 12, 31)->startOfDay();
        $akhir = $akhirCarbon->toDateString();
        $bulanBerjalan = $tahun === (int) now()->year ? (int) now()->month : 12;

        $liburSet = HariLibur::query()
            ->where('is_aktif', true)
            ->whereBetween('tanggal', [$awalTahun, $akhir])
            ->pluck('tanggal')
            ->map(fn($d): string => Carbon::parse($d)->toDateString())
            ->flip();

        $syncedWorkdays = AbsensiHarian::query()
            ->whereBetween('tanggal', [$awalTahun, $akhir])
            ->selectRaw('DATE(tanggal) as tgl')
            ->distinct()
            ->orderBy('tgl')
            ->pluck('tgl')
            ->filter(function (string $tgl) use ($liburSet): bool {
                $c = Carbon::parse($tgl);

                return ! $c->isWeekend() && ! $liburSet->has($tgl);
            })
            ->values()
            ->all();

        $pegawais = User::query()
            ->bukanSuperAdmin()
            ->where('aktif', true)
            ->whereIn('status_kepegawaian', ['pns', 'pppk', 'pppk_paruh_waktu'])
            ->when($bidangId, fn($q) => $q->where('bidang_id', $bidangId))
            ->with(['bidang:id,nama', 'atasan:id,name'])
            ->orderBy('name')
            ->get();

        if ($pegawais->isEmpty()) {
            return [];
        }

        $userIds = $pegawais->pluck('id')->all();

        $absenByUser = AbsensiHarian::query()
            ->whereIn('user_id', $userIds)
            ->whereBetween('tanggal', [$awalTahun, $akhir])
            ->get(['user_id', 'tanggal', 'status'])
            ->groupBy('user_id');

        $kasusAktifByUser = KasusDisiplin::query()
            ->whereIn('user_id', $userIds)
            ->whereNotIn('status_alur', ['pemulihan', 'selesai_pembinaan', 'dibatalkan'])
            ->latest('id')
            ->get()
            ->keyBy('user_id');

        $kasusTerakhirByUser = KasusDisiplin::query()
            ->whereIn('user_id', $userIds)
            ->whereYear('tanggal_dugaan_diketahui', $tahun)
            ->where('status_alur', '!=', 'dibatalkan')
            ->latest('id')
            ->get()
            ->keyBy('user_id');

        $dibatalkanUserIds = KasusDisiplin::query()
            ->whereIn('user_id', $userIds)
            ->where('status_alur', 'dibatalkan')
            ->whereYear('tanggal_dugaan_diketahui', $tahun)
            ->pluck('user_id')
            ->map(fn($id) => (int) $id)
            ->unique()
            ->all();

        $izinsByUser = PengajuanIzin::query()
            ->whereIn('user_id', $userIds)
            ->whereIn('status', ['disetujui', 'selesai'])
            ->whereDate('tanggal_mulai', '<=', $akhir)
            ->whereDate('tanggal_selesai', '>=', $awalTahun)
            ->get(['user_id', 'tanggal_mulai', 'tanggal_selesai'])
            ->groupBy('user_id');

        $dlAll = DinasLuar::query()
            ->whereIn('status', ['disetujui', 'terverifikasi'])
            ->whereDate('tanggal_mulai', '<=', $akhir)
            ->whereDate('tanggal_selesai', '>=', $awalTahun)
            ->get(['created_by', 'pegawai_ids', 'tanggal_mulai', 'tanggal_selesai']);

        $stByUser = [];
        $suratTugasRows = SuratTugas::query()
            ->whereIn('status', ['disetujui', 'ditandatangani', 'selesai'])
            ->whereDate('tanggal_mulai', '<=', $akhir)
            ->whereDate('tanggal_selesai', '>=', $awalTahun)
            ->with(['pegawais' => fn($q) => $q->whereIn('users.id', $userIds)->select('users.id')])
            ->get(['id', 'tanggal_mulai', 'tanggal_selesai']);
        foreach ($suratTugasRows as $st) {
            foreach ($st->pegawais as $pg) {
                $stByUser[$pg->id][] = [
                    Carbon::parse($st->tanggal_mulai)->toDateString(),
                    Carbon::parse($st->tanggal_selesai)->toDateString(),
                ];
            }
        }

        $namaBulanSingkat = [
            1 => 'Jan',
            2 => 'Feb',
            3 => 'Mar',
            4 => 'Apr',
            5 => 'Mei',
            6 => 'Jun',
            7 => 'Jul',
            8 => 'Agu',
            9 => 'Sep',
            10 => 'Okt',
            11 => 'Nov',
            12 => 'Des',
        ];

        $hasil = [];
        foreach ($pegawais as $pegawai) {
            $absenRows = $absenByUser->get($pegawai->id, collect());
            $absenMap = [];
            $firstAbsenDate = null;
            foreach ($absenRows as $row) {
                $tgl = Carbon::parse($row->tanggal)->toDateString();
                $absenMap[$tgl] = $row->status instanceof \BackedEnum ? (string) $row->status->value : (string) $row->status;
                if ($firstAbsenDate === null || $tgl < $firstAbsenDate) {
                    $firstAbsenDate = $tgl;
                }
            }

            $mulaiHitung = $firstAbsenDate ?? max($awalTahun, $pegawai->created_at?->toDateString() ?? $awalTahun);

            $izinRanges = $izinsByUser->get($pegawai->id, collect())
                ->map(fn($i): array => [$i->tanggal_mulai->toDateString(), $i->tanggal_selesai->toDateString()])
                ->all();

            $dlRanges = [];
            foreach ($dlAll as $dl) {
                $pIds = array_map('intval', (array) ($dl->pegawai_ids ?? []));
                if ((int) $dl->created_by === (int) $pegawai->id || in_array((int) $pegawai->id, $pIds, true)) {
                    $dlRanges[] = [
                        Carbon::parse($dl->tanggal_mulai)->toDateString(),
                        Carbon::parse($dl->tanggal_selesai)->toDateString(),
                    ];
                }
            }
            $stRanges = $stByUser[$pegawai->id] ?? [];
            $exemptRanges = array_merge($izinRanges, $dlRanges, $stRanges);

            $rincian = [];
            for ($b = 1; $b <= $bulanBerjalan; $b++) {
                $rincian[$b] = [
                    'bulan' => $b,
                    'nama_bulan' => $namaBulanSingkat[$b],
                    'hadir' => 0,
                    'terlambat' => 0,
                    'alpa' => 0,
                    'tanggal_alpa' => [],
                ];
            }

            $semuaTanggalCek = array_values(array_unique(array_merge($syncedWorkdays, array_keys($absenMap))));
            sort($semuaTanggalCek);

            $jumlahDiputihkan = 0;
            foreach ($semuaTanggalCek as $tgl) {
                if ($tgl < $mulaiHitung || $tgl > $akhir) {
                    continue;
                }

                $bulanIdx = (int) substr($tgl, 5, 2);
                if (! isset($rincian[$bulanIdx])) {
                    continue;
                }

                $status = $absenMap[$tgl] ?? null;
                if ($status === 'hadir') {
                    $rincian[$bulanIdx]['hadir']++;
                    continue;
                }

                if ($status === 'terlambat') {
                    $rincian[$bulanIdx]['terlambat']++;
                    continue;
                }

                if (in_array($status, ['izin', 'sakit', 'cuti', 'dinas_luar', 'dl'], true)) {
                    $jumlahDiputihkan++;
                    continue;
                }

                // Pastikan hanya hari kerja tersinkronisasi (atau status alpa/tidak_hadir eksplisit) yang dihitung
                if (! in_array($status, ['tidak_hadir', 'alpa'], true) && ! in_array($tgl, $syncedWorkdays, true)) {
                    continue;
                }

                $diputihkan = false;
                foreach ($exemptRanges as [$m, $s]) {
                    if ($tgl >= $m && $tgl <= $s) {
                        $diputihkan = true;
                        break;
                    }
                }

                if ($diputihkan) {
                    $jumlahDiputihkan++;
                } else {
                    $rincian[$bulanIdx]['alpa']++;
                    $rincian[$bulanIdx]['tanggal_alpa'][] = $tgl;
                }
            }

            $totalAlpa = array_sum(array_column($rincian, 'alpa'));
            $totalTerlambat = array_sum(array_column($rincian, 'terlambat'));
            $terlambatBulanIni = $rincian[$bulanBerjalan]['terlambat'] ?? 0;
            $berkasus = $totalAlpa >= 3 || $terlambatBulanIni > 3;

            if ($hanyaBerkasus && (! $berkasus || in_array((int) $pegawai->id, $dibatalkanUserIds, true))) {
                continue;
            }

            $kasusAktif = $kasusAktifByUser->get($pegawai->id);
            $kasusTerakhir = $kasusTerakhirByUser->get($pegawai->id);
            $meta = $this->evaluasiAmbangDanRisiko(
                $pegawai,
                $totalAlpa,
                $terlambatBulanIni,
                $rincian,
                $bulanBerjalan,
                $kasusAktif,
                $kasusTerakhir,
                $jumlahDiputihkan
            );

            $hasil[] = array_merge([
                'user' => $pegawai,
                'tahun' => $tahun,
                'rincian_bulanan' => array_values($rincian),
                'total_alpa' => $totalAlpa,
                'total_terlambat' => $totalTerlambat,
                'terlambat_bulan_ini' => $terlambatBulanIni,
                'berkasus' => $berkasus,
                'kasus_aktif' => $kasusAktif,
                'kasus_terakhir' => $kasusTerakhir,
                'jumlah_diputihkan' => $jumlahDiputihkan,
            ], $meta);
        }

        usort($hasil, fn(array $a, array $b): int => ($b['skor_risiko'] <=> $a['skor_risiko']) ?: ($b['total_alpa'] <=> $a['total_alpa']));

        return $hasil;
    }

    /**
     * Hitung klasifikasi ambang hukuman, kewenangan hierarki, status tindak lanjut,
     * tren 3 bulan terakhir, keterangan verifikasi, dan skor prioritas risiko.
     *
     * @param  array<int, array<string, mixed>>  $rincian
     * @return array<string, mixed>
     */
    private function evaluasiAmbangDanRisiko(
        User $pegawai,
        int $totalAlpa,
        int $terlambatBulanIni,
        array $rincian,
        int $bulanBerjalan,
        ?KasusDisiplin $kasusAktif,
        ?KasusDisiplin $kasusTerakhir,
        int $jumlahDiputihkan
    ): array {
        $jenisAsn = $pegawai->status_kepegawaian instanceof \BackedEnum
            ? (string) $pegawai->status_kepegawaian->value
            : (string) ($pegawai->status_kepegawaian ?? 'pns');
        $isParuhWaktu = $jenisAsn === 'pppk_paruh_waktu';
        $isPppk = $jenisAsn === 'pppk';

        if ($isParuhWaktu) {
            $ambangTingkat = 'paruh_waktu';
            $ambangLabel = 'PPPK Paruh Waktu — Sesuaikan Jam Kerja Kontrak';
            $kewenangan = 'Verifikasi Atasan Langsung & Kepegawaian';
        } elseif ($totalAlpa >= 28) {
            $ambangTingkat = 'berat';
            $ambangLabel = $isPppk
                ? 'Berat — Pemutusan Hubungan Perjanjian Kerja (PP 49/2018)'
                : 'Berat — Pemberhentian Dengan Hormat Tidak Atas Permintaan Sendiri (PP 94/2021)';
            $kewenangan = 'PPK (Wajib Lapor Hierarki / LHP)';
        } elseif ($totalAlpa >= 21) {
            $ambangTingkat = 'berat';
            $ambangLabel = $isPppk
                ? 'Berat — Sanksi Berat / Evaluasi Pemutusan Perjanjian Kerja'
                : ($totalAlpa >= 25
                    ? 'Berat — Pembebasan dari Jabatan menjadi Pelaksana 12 Bln'
                    : 'Berat — Penurunan Jabatan Setingkat Lebih Rendah 12 Bln');
            $kewenangan = 'PPK / PyB (Wajib Lapor Hierarki / LHP)';
        } elseif ($totalAlpa >= 11) {
            $ambangTingkat = 'sedang';
            if ($isPppk) {
                $ambangLabel = 'Sedang — Pemotongan Tunjangan / Pembinaan Formal (PP 49/2018)';
            } else {
                $persen = $totalAlpa >= 17 ? '12 bulan' : ($totalAlpa >= 14 ? '9 bulan' : '6 bulan');
                $ambangLabel = "Sedang — Pemotongan Tukin 25% Selama {$persen} (PP 94/2021 Pasal 10 huruf f)";
            }
            $kewenangan = 'Pejabat Administrator / Kepala OPD (Berjenjang)';
        } else {
            $ambangTingkat = 'ringan';
            if ($totalAlpa >= 7) {
                $ambangLabel = 'Ringan — Pernyataan Tidak Puas Secara Tertulis';
            } elseif ($totalAlpa >= 4) {
                $ambangLabel = 'Ringan — Teguran Tertulis';
            } elseif ($totalAlpa >= 3) {
                $ambangLabel = 'Ringan — Teguran Lisan';
            } else {
                $ambangLabel = "Pembinaan Awal — Keterlambatan {$terlambatBulanIni}x Bulan Ini";
            }
            $kewenangan = 'Atasan Langsung';
        }

        if ($kasusAktif) {
            if (in_array($kasusAktif->status_alur, ['deteksi', 'klarifikasi', 'pembinaan_lisan', 'teguran_tertulis_atasan'], true)) {
                $statusTindakLanjut = 'dalam_pembinaan';
                $statusTindakLanjutLabel = 'Dalam Pembinaan';
            } else {
                $statusTindakLanjut = 'dalam_pemeriksaan';
                $statusTindakLanjutLabel = 'Dalam Pemeriksaan';
            }
        } elseif ($kasusTerakhir && in_array($kasusTerakhir->status_alur, ['pemulihan', 'selesai_pembinaan'], true)) {
            $statusTindakLanjut = 'sudah_diputus';
            $statusTindakLanjutLabel = 'Sudah Diputus';
        } else {
            $statusTindakLanjut = 'belum_diproses';
            $statusTindakLanjutLabel = 'Belum Diproses';
        }

        $semuaTglAlpa = [];
        foreach ($rincian as $rb) {
            foreach ($rb['tanggal_alpa'] as $t) {
                $semuaTglAlpa[] = $t;
            }
        }
        $tanggalAlpaTerakhir = ! empty($semuaTglAlpa) ? end($semuaTglAlpa) : null;

        $bAwal = max(1, $bulanBerjalan - 2);
        $alpaAwal3Bln = (int) ($rincian[$bAwal]['alpa'] ?? 0);
        $alpaAkhir3Bln = (int) ($rincian[$bulanBerjalan]['alpa'] ?? 0);
        if ($alpaAkhir3Bln >= $alpaAwal3Bln + 2) {
            $tren = 'memburuk';
            $trenLabel = "Memburuk ({$rincian[$bAwal]['nama_bulan']}: {$alpaAwal3Bln} → {$rincian[$bulanBerjalan]['nama_bulan']}: {$alpaAkhir3Bln})";
        } elseif ($alpaAwal3Bln >= $alpaAkhir3Bln + 2) {
            $tren = 'membaik';
            $trenLabel = "Membaik ({$rincian[$bAwal]['nama_bulan']}: {$alpaAwal3Bln} → {$rincian[$bulanBerjalan]['nama_bulan']}: {$alpaAkhir3Bln})";
        } else {
            $tren = 'stabil';
            $trenLabel = "Stabil ({$rincian[$bAwal]['nama_bulan']}: {$alpaAwal3Bln} → {$rincian[$bulanBerjalan]['nama_bulan']}: {$alpaAkhir3Bln})";
        }

        $perluVerifikasi = $isParuhWaktu || $totalAlpa >= 20;
        if ($isParuhWaktu) {
            $verifikasiLabel = 'Perlu Verifikasi Jam Kerja Kontrak (PPPK Paruh Waktu)';
        } elseif ($totalAlpa >= 20) {
            $verifikasiLabel = "Perlu Verifikasi Data ({$totalAlpa} hr alpa — cek sinkronisasi AMOB / penugasan lapangan)";
        } elseif ($jumlahDiputihkan > 0) {
            $verifikasiLabel = "Terverifikasi Pemutihan ({$jumlahDiputihkan} hr cuti/izin)";
        } else {
            $verifikasiLabel = 'Terverifikasi Pemutihan (tidak ada cuti/izin/DL/ST pada tanggal alpa)';
        }

        $skorAmbang = match ($ambangTingkat) {
            'berat' => 300,
            'sedang' => 200,
            'ringan' => 100,
            default => 80,
        };
        $skorStatus = match ($statusTindakLanjut) {
            'belum_diproses' => 150,
            'dalam_pembinaan' => 80,
            'dalam_pemeriksaan' => 40,
            default => 0,
        };
        $skorTren = match ($tren) {
            'memburuk' => 50,
            'stabil' => 10,
            default => 0,
        };

        return [
            'jenis_asn' => $jenisAsn,
            'is_paruh_waktu' => $isParuhWaktu,
            'ambang_tingkat' => $ambangTingkat,
            'ambang_label' => $ambangLabel,
            'kewenangan' => $kewenangan,
            'status_tindak_lanjut' => $statusTindakLanjut,
            'status_tindak_lanjut_label' => $statusTindakLanjutLabel,
            'tanggal_alpa_terakhir' => $tanggalAlpaTerakhir,
            'tren_3_bulan' => $tren,
            'tren_label' => $trenLabel,
            'perlu_verifikasi' => $perluVerifikasi,
            'verifikasi_label' => $verifikasiLabel,
            'skor_risiko' => $skorAmbang + $skorStatus + $skorTren + min(99, $totalAlpa),
        ];
    }

    /**
     * Deteksi otomatis alpa kumulatif tahun berjalan dari presensi dengan pemutihan.
     * Hanya membuat draf temuan ('deteksi') + notifikasi saran ke atasan langsung.
     * Tidak menyatakan bersalah, tidak menjatuhkan hukuman, dan tidak menutup kasus.
     *
     * @return array{dibuat: int, dilewati: int, daftar: array<int, string>}
     */
    public function deteksiOtomatisPresensiTahunBerjalan(User $aktor, ?int $tahun = null, ?int $bidangId = null): array
    {
        $tahun = $tahun ?? (int) now()->year;
        $kandidat = $this->jaringAbsensiSemuaBulan($tahun, $bidangId, true);

        $dibuat = 0;
        $dilewati = 0;
        $daftar = [];

        foreach ($kandidat as $row) {
            if ($row['kasus_aktif'] !== null) {
                $dilewati++;
                continue;
            }

            /** @var User $pegawai */
            $pegawai = $row['user'];
            $jumlahAlpa = (int) $row['total_alpa'];
            $telatBulanIni = (int) $row['terlambat_bulan_ini'];

            $alpaBersih = [];
            $ringkasBulan = [];
            foreach ($row['rincian_bulanan'] as $rb) {
                if ($rb['alpa'] > 0) {
                    $ringkasBulan[] = "{$rb['nama_bulan']}: {$rb['alpa']} alpa";
                    $alpaBersih = array_merge($alpaBersih, $rb['tanggal_alpa']);
                }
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
                'tanggal_mulai_pelanggaran' => $alpaBersih[0] ?? now()->startOfMonth()->toDateString(),
                'tanggal_akhir_pelanggaran' => ! empty($alpaBersih) ? end($alpaBersih) : now()->toDateString(),
                'jumlah_hari_pelanggaran' => $jumlahAlpa > 0 ? $jumlahAlpa : $telatBulanIni,
                'tanggal_dugaan_diketahui' => now()->toDateString(),
                'sumber_diketahui' => "Deteksi Presensi Tahun {$tahun} (Semua Bulan & Pemutihan)",
                'uraian_dugaan' => $jumlahAlpa >= 3
                    ? "Draf temuan otomatis: tercatat total {$jumlahAlpa} hari kerja tidak masuk kerja tanpa keterangan sah pada tahun {$tahun} (" . implode(', ', $ringkasBulan) . ') setelah pemutihan cuti, izin, dinas luar, surat tugas, dan hari libur.'
                    : "Draf temuan otomatis: tercatat {$telatBulanIni} kali keterlambatan pada bulan berjalan.",
            ]);

            $this->catatTemuan($kasus, $aktor, [
                'tanggal_kejadian' => now()->toDateString(),
                'jenis_temuan' => 'absensi',
                'uraian_fakta' => 'Data otomatis sistem: ' . ($jumlahAlpa >= 3 ? "{$jumlahAlpa} hari alpa bersih (" . implode(', ', $ringkasBulan) . ')' : "{$telatBulanIni}x terlambat bulan ini") . '.',
            ]);

            DisiplinNotifikasiService::kirimNotifDeteksiAtasan($kasus, $saran);
            $dibuat++;
            $daftar[] = "{$kasus->nomor_register} ({$pegawai->name})";
        }

        return ['dibuat' => $dibuat, 'dilewati' => $dilewati, 'daftar' => $daftar];
    }

    /**
     * Batalkan pelanggaran disiplin yang sedang berjalan beserta alasan resmi.
     */
    public function batalkanPelanggaran(KasusDisiplin $kasus, User $aktor, string $alasan): KasusDisiplin
    {
        $alasan = trim($alasan);
        if (mb_strlen($alasan) < 5) {
            throw new InvalidArgumentException('Alasan pembatalan wajib diisi minimal 5 karakter.');
        }

        if (in_array($kasus->status_alur, ['pemulihan', 'selesai_pembinaan', 'dibatalkan'], true)) {
            throw new InvalidArgumentException('Pelanggaran sudah selesai atau sudah dibatalkan sebelumnya.');
        }

        $updated = DB::transaction(function () use ($kasus, $aktor, $alasan): KasusDisiplin {
            $dari = $kasus->status_alur;
            $kasus->status_alur = 'dibatalkan';
            $kasus->catatan_keputusan = 'Dibatalkan: ' . $alasan;
            $kasus->is_menunggu_arahan_pimpinan = false;
            $kasus->save();

            KasusDisiplinStatusLog::create([
                'kasus_disiplin_id' => $kasus->id,
                'dari_status' => $dari,
                'ke_status' => 'dibatalkan',
                'aksi' => 'batalkan_pelanggaran',
                'aktor_id' => $aktor->id,
                'catatan' => $alasan,
                'ip_address' => request()?->ip(),
                'user_agent' => substr((string) request()?->userAgent(), 0, 250),
            ]);

            return $kasus->fresh();
        });

        self::lupakanCacheJaring((int) ($kasus->tanggal_dugaan_diketahui?->year ?? now()->year), $kasus->bidang_id);

        return $updated;
    }

    /**
     * Batalkan hasil penjaringan absensi sebelum dibuat menjadi kasus aktif (cepat, tanpa notifikasi push).
     */
    public function batalkanPenjaringan(User $pegawai, User $aktor, string $alasan, array $rekap = []): KasusDisiplin
    {
        $alasan = trim($alasan);
        if (mb_strlen($alasan) < 5) {
            throw new InvalidArgumentException('Alasan pembatalan wajib diisi minimal 5 karakter.');
        }

        $statusKepegawaian = $pegawai->status_kepegawaian?->value ?? (string) $pegawai->status_kepegawaian;
        if (! in_array($statusKepegawaian, ['pns', 'pppk', 'pppk_paruh_waktu'], true)) {
            $statusKepegawaian = 'pns';
        }

        $isPppk = in_array($statusKepegawaian, ['pppk', 'pppk_paruh_waktu'], true);
        $totalAlpa = (int) ($rekap['total_alpa'] ?? 0);
        $tahun = (int) ($rekap['tahun'] ?? now()->year);

        $kasus = DB::transaction(function () use ($pegawai, $aktor, $alasan, $statusKepegawaian, $isPppk, $totalAlpa, $tahun): KasusDisiplin {
            $urutan = KasusDisiplin::whereYear('created_at', now()->year)->count() + 1;
            $nomorRegister = sprintf('DIS/%s/%03d', now()->format('Y'), $urutan);

            $kasus = KasusDisiplin::create([
                'nomor_register' => $nomorRegister,
                'user_id' => $pegawai->id,
                'atasan_langsung_id' => $pegawai->atasan_id,
                'pejabat_pemeriksa_id' => $pegawai->atasan_id,
                'pejabat_penghukum_id' => $pegawai->atasan_id,
                'bidang_id' => $pegawai->bidang_id,
                'jenis_asn' => $statusKepegawaian,
                'dasar_hukum_kasus' => $isPppk
                    ? 'PP Nomor 49 Tahun 2018 Pasal 51–52 tentang Manajemen PPPK'
                    : 'PP Nomor 94 Tahun 2021 tentang Disiplin PNS',
                'status_aturan_lokal' => 'Dibatalkan saat validasi penjaringan',
                'sumber_deteksi' => 'otomatis_presensi',
                'dasar_pelanggaran' => 'tidak_hadir',
                'uraian_dugaan' => "Hasil penjaringan absensi tahun {$tahun} dibatalkan oleh {$aktor->name}. Alasan: {$alasan}",
                'jumlah_hari_pelanggaran' => $totalAlpa,
                'tanggal_dugaan_diketahui' => now()->toDateString(),
                'sumber_diketahui' => "Penjaringan Absensi {$tahun} (Dibatalkan)",
                'kategori_dugaan' => 'ringan',
                'status_alur' => 'dibatalkan',
                'catatan_keputusan' => 'Dibatalkan: ' . $alasan,
                'hash_dokumen' => hash('sha256', $nomorRegister . '|' . $pegawai->id . '|' . now()->timestamp),
                'created_by' => $aktor->id,
            ]);

            KasusDisiplinStatusLog::create([
                'kasus_disiplin_id' => $kasus->id,
                'dari_status' => 'deteksi',
                'ke_status' => 'dibatalkan',
                'aksi' => 'batalkan_penjaringan',
                'aktor_id' => $aktor->id,
                'catatan' => $alasan,
                'ip_address' => request()?->ip(),
                'user_agent' => substr((string) request()?->userAgent(), 0, 250),
            ]);

            return $kasus;
        });

        self::lupakanCacheJaring($tahun, $pegawai->bidang_id);

        return $kasus;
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
