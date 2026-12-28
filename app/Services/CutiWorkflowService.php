<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\JenisKelamin;
use App\Enums\StatusKepegawaian;
use App\Models\AbsensiHarian;
use App\Models\Bidang;
use App\Models\HariLibur;
use App\Models\JenisIzin;
use App\Models\PengajuanIzin;
use App\Models\PengaturanAplikasi;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class CutiWorkflowService
{
    public const DEFAULT_MAKS_PERSEN_CUTI_BIDANG = 20;

    public const PILIHAN_PERTIMBANGAN = [
        'disetujui' => 'Disetujui',
        'perubahan' => 'Perubahan',
        'ditangguhkan' => 'Ditangguhkan',
        'tidak_disetujui' => 'Tidak Disetujui',
    ];

    public const STATUS_LABELS = [
        'draft' => 'Draft',
        'diajukan' => 'Diajukan',
        'menunggu' => 'Menunggu Pertimbangan Atasan',
        'menunggu_pertimbangan_atasan' => 'Menunggu Pertimbangan Atasan',
        'menunggu_kadis' => 'Menunggu Persetujuan Kepala Dinas',
        'menunggu_keputusan_pybmc' => 'Menunggu Persetujuan Kepala Dinas',
        'disetujui' => 'Disetujui',
        'perubahan' => 'Perubahan',
        'ditangguhkan' => 'Ditangguhkan',
        'tidak_disetujui' => 'Tidak Disetujui',
        'ditolak' => 'Tidak Disetujui',
        'dikembalikan' => 'Dikembalikan ke Pegawai',
        'menunggu_pembatalan' => 'Menunggu Pembatalan',
        'dibatalkan' => 'Dibatalkan',
    ];

    public const PENGECUALIAN_PPPK_OPTIONS = [
        'keluarga_sakit_keras' => 'Ibu/Bapak/Istri/Suami/Anak/Mertua sakit keras (wajib surat rawat inap)',
        'keluarga_meninggal' => 'Ibu/Bapak/Istri/Suami/Anak/Mertua meninggal dunia / mengurus hak keluarga meninggal',
        'perkawinan_pertama' => 'Melangsungkan perkawinan pertama',
    ];

    public static function isPppk(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        $status = $user->status_kepegawaian instanceof StatusKepegawaian
            ? $user->status_kepegawaian->value
            : strtolower((string) ($user->status_kepegawaian ?? ''));

        if (in_array($status, [StatusKepegawaian::PPPK->value, StatusKepegawaian::PPPK_PARUH_WAKTU->value], true)) {
            return true;
        }

        return StatusKepegawaian::detectFromNip($user->nip) === StatusKepegawaian::PPPK;
    }

    /**
     * Daftar jenis izin/cuti yang diizinkan sesuai status kepegawaian (PNS vs PPPK) dan jenis kelamin.
     */
    public static function allowedJenisIzinsForUser(?User $user): Collection
    {
        $isPerempuan = $user?->jenis_kelamin === JenisKelamin::PEREMPUAN;
        $isPppk = self::isPppk($user);

        return JenisIzin::query()
            ->where('aktif', true)
            ->when(! $isPerempuan, fn ($q) => $q->where('kode', '!=', 'cuti_melahirkan'))
            ->when($isPppk, fn ($q) => $q->whereNotIn('kode', ['cuti_besar', 'cuti_alasan_penting', 'cuti_cltn']))
            ->orderBy('id')
            ->get();
    }

    /**
     * Tentukan atasan langsung secara struktural (bukan dipilih bebas oleh pemohon).
     */
    public static function resolveAtasanLangsung(User $pemohon): ?User
    {
        if ($pemohon->atasan_id && $pemohon->atasan_id !== $pemohon->id) {
            $atasan = User::query()->where('aktif', true)->find($pemohon->atasan_id);
            if ($atasan) {
                return $atasan;
            }
        }

        if ($pemohon->bidang_id) {
            $kepalaBidang = $pemohon->bidang?->kepala;
            if ($kepalaBidang && $kepalaBidang->id !== $pemohon->id && $kepalaBidang->aktif) {
                return $kepalaBidang;
            }
        }

        return User::query()
            ->where('aktif', true)
            ->where('id', '!=', $pemohon->id)
            ->whereHas('roles', fn ($q) => $q->where('name', 'pa'))
            ->first();
    }

    private static ?array $cachedPybmc = null;

    /** @var array<int, array<int, int>> */
    private static array $cachedKepalaBidangIds = [];

    /**
     * Tentukan Pejabat yang Berwenang Memberikan Cuti (PyBMC) dari konfigurasi instansi.
     *
     * @return array{user: ?User, jabatan: string, nomor_delegasi: ?string}
     */
    public static function resolvePybmc(): array
    {
        if (self::$cachedPybmc !== null) {
            return self::$cachedPybmc;
        }

        $pengaturan = PengaturanAplikasi::getPengaturan();
        $pybmcUser = $pengaturan->pybmc_user_id
            ? User::query()->where('aktif', true)->find($pengaturan->pybmc_user_id)
            : null;

        if (! $pybmcUser) {
            $pybmcUser = User::query()
                ->where('aktif', true)
                ->whereHas('roles', fn ($q) => $q->where('name', 'pa'))
                ->first();
        }

        $jabatan = filled($pengaturan->pybmc_jabatan_label)
            ? (string) $pengaturan->pybmc_jabatan_label
            : ($pybmcUser?->jabatan?->nama ?: 'Kepala Dinas Pariwisata, Pemuda dan Olahraga');

        return self::$cachedPybmc = [
            'user' => $pybmcUser,
            'jabatan' => $jabatan,
            'nomor_delegasi' => $pengaturan->pybmc_nomor_delegasi ?: null,
        ];
    }

    public static function isKabidMemilikiDelegasiPybmc(User $actor): bool
    {
        $pengaturan = PengaturanAplikasi::getPengaturan();
        $ids = is_array($pengaturan->pybmc_kabid_delegasi_ids) ? $pengaturan->pybmc_kabid_delegasi_ids : [];

        return in_array((int) $actor->id, array_map('intval', $ids), true);
    }

    public static function canProvidePertimbangan(User $actor, PengajuanIzin $izin): bool
    {
        if ((int) $izin->user_id === (int) $actor->id) {
            return false;
        }

        if (! in_array($izin->status, ['diajukan', 'menunggu', 'menunggu_pertimbangan_atasan'], true)) {
            return false;
        }

        if ($actor->hasRole('super_admin')) {
            return true;
        }

        $atasanId = $izin->atasan_langsung_id ?: self::resolveAtasanLangsung($izin->user)?->id;

        return $atasanId && (int) $atasanId === (int) $actor->id;
    }

    public static function canProvideKeputusanPybmc(User $actor, PengajuanIzin $izin): bool
    {
        if ((int) $izin->user_id === (int) $actor->id) {
            return false;
        }

        if ($actor->hasAnyRole(['pa', 'kepala_dinas'])) {
            if (in_array($izin->status, ['menunggu_keputusan_pybmc', 'menunggu_kadis'], true)) {
                return true;
            }

            if (in_array($izin->status, ['diajukan', 'menunggu', 'menunggu_pertimbangan_atasan'], true)) {
                $atasanId = $izin->atasan_langsung_id ?: self::resolveAtasanLangsung($izin->user)?->id;

                return $atasanId && (int) $atasanId === (int) $actor->id;
            }

            return false;
        }

        if (! in_array($izin->status, ['menunggu_keputusan_pybmc', 'menunggu_kadis'], true)) {
            return false;
        }

        if ($actor->hasRole('super_admin')) {
            return true;
        }

        $pybmc = self::resolvePybmc();
        if ($pybmc['user'] && (int) $pybmc['user']->id === (int) $actor->id) {
            return true;
        }

        return self::isKabidMemilikiDelegasiPybmc($actor);
    }

    /**
     * Hitung masa kerja (tahun penuh) dan saldo cuti tahunan sesuai aturan PNS (BKN 24/2017) & PPPK (BKN 7/2022).
     *
     * @return array<string, mixed>
     */
    public static function hitungSaldoCuti(User $user, ?int $tahun = null): array
    {
        $tahun = $tahun ?? (int) now()->year;
        $isPppk = self::isPppk($user);

        $tmtMulai = $isPppk
            ? ($user->tanggal_mulai_perjanjian ?? $user->tmt_cpns_pppk)
            : ($user->tmt_cpns_pppk ?? $user->tmt_pangkat);

        $masaKerjaTahun = $tmtMulai ? (int) Carbon::parse($tmtMulai)->diffInYears(now()) : 1;
        $masaKerjaBulan = $tmtMulai ? (int) Carbon::parse($tmtMulai)->diffInMonths(now()) : 12;

        $hakTahunBerjalan = (int) ($user->kuota_cuti ?? 12);
        $terpakaiTahunIni = (int) PengajuanIzin::query()
            ->where('user_id', $user->id)
            ->where('status', 'disetujui')
            ->where('saldo_dikurangi', true)
            ->whereYear('tanggal_mulai', $tahun)
            ->whereHas('jenisIzin', fn ($q) => $q->where('kode', 'cuti_tahunan'))
            ->sum('jumlah_hari');

        $n1Sisa = (int) ($user->sisa_cuti_n_1 ?? max(0, 12 - (int) ($user->cuti_n_1_terpakai ?? 0)));
        $n2Sisa = (int) ($user->sisa_cuti_n_2 ?? max(0, 12 - (int) ($user->cuti_n_2_terpakai ?? 0)));

        if ($isPppk) {
            $durasiPerjanjianTahun = ($user->tanggal_mulai_perjanjian && $user->tanggal_berakhir_perjanjian)
                ? (int) Carbon::parse($user->tanggal_mulai_perjanjian)->diffInYears($user->tanggal_berakhir_perjanjian)
                : 1;

            if ($masaKerjaBulan < 12) {
                return [
                    'status_kepegawaian' => 'PPPK',
                    'masa_kerja_tahun' => 0,
                    'masa_kerja_label' => "{$masaKerjaBulan} bulan",
                    'n' => 0,
                    'n_1' => 0,
                    'n_2' => 0,
                    'total_hak' => 0,
                    'maks_akumulasi' => 6,
                    'terpakai' => $terpakaiTahunIni,
                    'sisa' => 0,
                    'pengecualian_maks' => max(0, 6 - $terpakaiTahunIni),
                ];
            }

            // PerBKN 7/2022 Pasal 7: Sisa cuti tahunan PPPK terbawa maks 6 hari kerja (total maks 18 hari kerja) untuk masa perjanjian > 2 tahun.
            $carryN1 = $durasiPerjanjianTahun > 2 ? min(6, $n1Sisa) : 0;
            $maksAkumulasi = ($durasiPerjanjianTahun > 2 && $carryN1 > 0) ? 18 : 12;

            $totalHak = min($maksAkumulasi, $hakTahunBerjalan + $carryN1);

            return [
                'status_kepegawaian' => 'PPPK',
                'masa_kerja_tahun' => $masaKerjaTahun,
                'masa_kerja_label' => "{$masaKerjaTahun} tahun",
                'n' => $hakTahunBerjalan,
                'n_1' => $n1Sisa,
                'n_2' => $n2Sisa,
                'total_hak' => $totalHak,
                'maks_akumulasi' => $maksAkumulasi,
                'terpakai' => $terpakaiTahunIni,
                'sisa' => max(0, $totalHak - $terpakaiTahunIni),
                'pengecualian_maks' => 0,
            ];
        }

        // PNS (Perka BKN 24/2017):
        // Tanpa penangguhan resmi: maks 18 hari kerja (N=12 + maks 6 dari N-1).
        // Dengan penangguhan resmi PyBMC: sisa N-1 terbawa utuh (maks 1 tahun) -> maks 24 hari.
        $carryN1 = $user->cuti_n_1_ditangguhkan ? $n1Sisa : min(6, $n1Sisa);
        $carryN2 = $n2Sisa > 0 ? min(6, $n2Sisa) : 0;
        $maksAkumulasi = $user->cuti_n_1_ditangguhkan ? 24 : 18;
        $totalHak = min($maksAkumulasi, $hakTahunBerjalan + $carryN1 + $carryN2);

        return [
            'status_kepegawaian' => 'PNS',
            'masa_kerja_tahun' => $masaKerjaTahun,
            'masa_kerja_label' => "{$masaKerjaTahun} tahun",
            'n' => $hakTahunBerjalan,
            'n_1' => $n1Sisa,
            'n_2' => $n2Sisa,
            'total_hak' => $totalHak,
            'maks_akumulasi' => $maksAkumulasi,
            'terpakai' => $terpakaiTahunIni,
            'sisa' => max(0, $totalHak - $terpakaiTahunIni),
            'pengecualian_maks' => 0,
        ];
    }

    public static function getCutiAktifBelumSelesai(User $user, ?int $excludeIzinId = null): ?PengajuanIzin
    {
        $today = now()->toDateString();

        return PengajuanIzin::query()
            ->with('jenisIzin')
            ->where('user_id', $user->id)
            ->when($excludeIzinId, fn ($q) => $q->where('id', '!=', $excludeIzinId))
            ->whereHas('jenisIzin', fn ($q) => $q->where('kategori', 'cuti'))
            ->where(function ($q) use ($today): void {
                $q->whereIn('status', [
                    'diajukan',
                    'menunggu',
                    'menunggu_pertimbangan_atasan',
                    'menunggu_keputusan_pybmc',
                    'menunggu_kadis',
                    'menunggu_pembatalan',
                ])->orWhere(function ($sub) use ($today): void {
                    $sub->where('status', 'disetujui')
                        ->whereDate('tanggal_selesai', '>=', $today);
                });
            })
            ->latest('id')
            ->first();
    }

    /**
     * Validasi aturan pengajuan cuti PNS & PPPK sebelum disimpan.
     */
    public static function validasiPengajuan(User $user, JenisIzin $jenis, array $data): void
    {
        $isPppk = self::isPppk($user);
        $jumlahHari = (int) ($data['jumlah_hari'] ?? 1);
        $hasLampiran = ! empty($data['lampiran']) || ! empty($data['existingLampiran']);

        if ($jenis->kategori === 'cuti') {
            $cutiAktif = self::getCutiAktifBelumSelesai($user, $data['exclude_izin_id'] ?? null);
            if ($cutiAktif) {
                $statusLbl = self::STATUS_LABELS[$cutiAktif->status] ?? $cutiAktif->status;
                $tglStr = $cutiAktif->tanggal_mulai?->format('d/m/Y') ?? '-';
                $tglEnd = $cutiAktif->tanggal_selesai?->format('d/m/Y');
                $rentang = ($tglEnd && $tglEnd !== $tglStr) ? "{$tglStr} - {$tglEnd}" : $tglStr;

                throw ValidationException::withMessages([
                    'jenis_izin_id' => "Anda masih memiliki pengajuan {$cutiAktif->jenisIzin?->nama} ({$rentang}, status: {$statusLbl}) yang belum selesai persetujuan/pelaksanaannya. Selesaikan atau batalkan pengajuan tersebut terlebih dahulu.",
                ]);
            }
        }

        if ($isPppk && in_array($jenis->kode, ['cuti_besar', 'cuti_alasan_penting', 'cuti_cltn'], true)) {
            throw ValidationException::withMessages([
                'jenis_izin_id' => 'Berdasarkan Peraturan BKN Nomor 7 Tahun 2022, PPPK hanya berhak atas Cuti Tahunan, Cuti Sakit, Cuti Melahirkan, dan Cuti Bersama.',
            ]);
        }

        if ($jenis->kode === 'cuti_melahirkan' && $user->jenis_kelamin !== JenisKelamin::PEREMPUAN) {
            throw ValidationException::withMessages([
                'jenis_izin_id' => 'Cuti Melahirkan hanya diperuntukkan bagi pegawai perempuan.',
            ]);
        }

        if ($isPppk && $jenis->kode === 'cuti_melahirkan') {
            $anakKe = (int) ($data['kelahiran_anak_ke'] ?? 1);
            if ($anakKe < 1 || $anakKe > 3) {
                throw ValidationException::withMessages([
                    'kelahiran_anak_ke' => 'Cuti Melahirkan PPPK hanya diberikan untuk kelahiran anak ke-1 sampai ke-3.',
                ]);
            }
            if ($jumlahHari > 90) {
                throw ValidationException::withMessages([
                    'tanggal_selesai' => 'Cuti Melahirkan PPPK paling lama 3 bulan (90 hari kalender).',
                ]);
            }
        }

        if ($isPppk && $jenis->kategori === 'sakit') {
            if (! $hasLampiran) {
                throw ValidationException::withMessages([
                    'lampiran' => $jumlahHari > 14
                        ? 'Sakit lebih dari 14 hari wajib melampirkan surat keterangan dokter pemerintah.'
                        : 'Cuti sakit PPPK wajib melampirkan surat keterangan dokter.',
                ]);
            }
            if ($jumlahHari > 30) {
                throw ValidationException::withMessages([
                    'tanggal_selesai' => 'Cuti sakit PPPK diberikan paling lama 1 bulan (30 hari), kecuali ketentuan khusus kecelakaan kerja.',
                ]);
            }
        }

        if ($jenis->kode === 'cuti_tahunan') {
            $saldo = self::hitungSaldoCuti($user);
            if ($isPppk && $saldo['masa_kerja_tahun'] < 1) {
                if (empty($data['alasan_pengecualian_pppk'])) {
                    throw ValidationException::withMessages([
                        'alasan_pengecualian_pppk' => 'PPPK dengan masa kerja di bawah 1 tahun hanya dapat mengajukan cuti tahunan dengan alasan pengecualian resmi (BKN 7/2022).',
                    ]);
                }
                if ($jumlahHari > $saldo['pengecualian_maks']) {
                    throw ValidationException::withMessages([
                        'tanggal_selesai' => "Sisa kuota cuti tahunan pengecualian PPPK (< 1 tahun) Anda tersisa {$saldo['pengecualian_maks']} hari kerja.",
                    ]);
                }
                if ($data['alasan_pengecualian_pppk'] === 'keluarga_sakit_keras' && ! $hasLampiran) {
                    throw ValidationException::withMessages([
                        'lampiran' => 'Alasan keluarga sakit keras wajib melampirkan surat keterangan rawat inap dari unit pelayanan kesehatan.',
                    ]);
                }
            } elseif ($jumlahHari > $saldo['sisa']) {
                throw ValidationException::withMessages([
                    'tanggal_selesai' => "Jumlah hari ({$jumlahHari} hari kerja) melebihi sisa hak cuti tahunan Anda ({$saldo['sisa']} hari kerja).",
                ]);
            }

            $datesForCheck = $data['dates'] ?? [];
            if (! empty($datesForCheck)) {
                $kuotaBidang = self::cekKuotaCutiBersamaanBidang(
                    $user,
                    $jenis,
                    $datesForCheck,
                    $data['exclude_izin_id'] ?? null
                );
                if ($kuotaBidang['penuh']) {
                    $pakaiMendesak = (bool) ($data['alasan_mendesak'] ?? false);
                    $detailMendesak = trim((string) ($data['alasan_mendesak_detail'] ?? ''));
                    if (! $pakaiMendesak) {
                        throw ValidationException::withMessages([
                            'tanggal_mulai' => "Kuota cuti bersamaan Bidang {$kuotaBidang['bidang_nama']} pada tanggal {$kuotaBidang['tanggal_penuh']} sudah penuh ({$kuotaBidang['jumlah_pada_tanggal']}/{$kuotaBidang['max']} pegawai). Jika ada alasan mendesak, centang opsi Alasan Mendesak untuk pertimbangan atasan.",
                        ]);
                    }
                    if (mb_strlen($detailMendesak) < 10) {
                        throw ValidationException::withMessages([
                            'alasanMendesakDetail' => 'Tuliskan alasan mendesak/penting minimal 10 karakter untuk pertimbangan atasan.',
                        ]);
                    }
                }
            }
        }
    }

    /**
     * Cek batas kuota cuti tahunan bersamaan per Bidang (default maks 20% pegawai aktif bidang, min 1).
     *
     * @param  array<int, string>  $dates
     * @return array{penuh: bool, max: int, total_bidang: int, tanggal_penuh: ?string, jumlah_pada_tanggal: int, bidang_nama: string}
     */
    public static function cekKuotaCutiBersamaanBidang(
        User $user,
        ?JenisIzin $jenis,
        array $dates,
        ?int $excludeIzinId = null
    ): array {
        $bidangNama = $user->bidang?->nama ?? 'Unit Kerja';
        if (! $jenis || $jenis->kode !== 'cuti_tahunan' || ! $user->bidang_id || empty($dates)) {
            return [
                'penuh' => false,
                'max' => 0,
                'total_bidang' => 0,
                'tanggal_penuh' => null,
                'jumlah_pada_tanggal' => 0,
                'bidang_nama' => $bidangNama,
            ];
        }

        $totalBidang = User::query()
            ->bukanSuperAdmin()
            ->where('aktif', true)
            ->where('bidang_id', $user->bidang_id)
            ->count();

        $maxPerBidang = max(1, (int) floor($totalBidang * self::DEFAULT_MAKS_PERSEN_CUTI_BIDANG / 100));

        $normalizedDates = collect($dates)
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->unique()
            ->sort()
            ->values();

        if ($normalizedDates->isEmpty()) {
            return [
                'penuh' => false,
                'max' => $maxPerBidang,
                'total_bidang' => $totalBidang,
                'tanggal_penuh' => null,
                'jumlah_pada_tanggal' => 0,
                'bidang_nama' => $bidangNama,
            ];
        }

        $minDate = $normalizedDates->first();
        $maxDate = $normalizedDates->last();

        $existing = PengajuanIzin::query()
            ->where('user_id', '!=', $user->id)
            ->when($excludeIzinId, fn ($q) => $q->where('id', '!=', $excludeIzinId))
            ->whereNotIn('status', ['ditolak', 'tidak_disetujui', 'dibatalkan', 'draft'])
            ->whereHas('jenisIzin', fn ($q) => $q->where('kategori', 'cuti'))
            ->whereHas('user', fn ($q) => $q->where('bidang_id', $user->bidang_id))
            ->whereDate('tanggal_mulai', '<=', $maxDate)
            ->whereDate('tanggal_selesai', '>=', $minDate)
            ->get(['user_id', 'tanggal_mulai', 'tanggal_selesai']);

        foreach ($normalizedDates as $tgl) {
            if (HariLibur::isHariLibur(Carbon::parse($tgl))) {
                continue;
            }

            $countOnDate = $existing->filter(function (PengajuanIzin $item) use ($tgl): bool {
                $start = Carbon::parse($item->tanggal_mulai)->toDateString();
                $end = Carbon::parse($item->tanggal_selesai)->toDateString();

                return $tgl >= $start && $tgl <= $end;
            })->pluck('user_id')->unique()->count();

            if ($countOnDate >= $maxPerBidang) {
                return [
                    'penuh' => true,
                    'max' => $maxPerBidang,
                    'total_bidang' => $totalBidang,
                    'tanggal_penuh' => Carbon::parse($tgl)->format('d/m/Y'),
                    'jumlah_pada_tanggal' => $countOnDate,
                    'bidang_nama' => $bidangNama,
                ];
            }
        }

        return [
            'penuh' => false,
            'max' => $maxPerBidang,
            'total_bidang' => $totalBidang,
            'tanggal_penuh' => null,
            'jumlah_pada_tanggal' => 0,
            'bidang_nama' => $bidangNama,
        ];
    }

    /**
     * Surat cuti baru dapat dicetak oleh pemohon setelah atasan langsung memberikan pertimbangan.
     */
    public static function canPrintSuratCuti(PengajuanIzin $izin, ?User $viewer = null): bool
    {
        if ($izin->jenisIzin?->kategori !== 'cuti') {
            return true;
        }

        $sudahPertimbangan = filled($izin->pertimbangan_atasan)
            || ! in_array($izin->status, ['draft', 'diajukan', 'menunggu', 'menunggu_pertimbangan_atasan'], true);

        if ($sudahPertimbangan) {
            return true;
        }

        if ($viewer && (self::canProvidePertimbangan($viewer, $izin) || self::canProvideKeputusanPybmc($viewer, $izin) || $viewer->hasAnyRole(['super_admin', 'admin', 'admin_kepegawaian']))) {
            return true;
        }

        return false;
    }

    /**
     * Tahap 1: Pertimbangan Atasan Langsung (Bagian VII formulir).
     * Tidak mengubah saldo cuti dan tidak membuat keputusan final.
     */
    public static function berikanPertimbanganAtasan(
        PengajuanIzin $izin,
        User $actor,
        string $pilihan,
        ?string $alasan = null
    ): void {
        if (! self::canProvidePertimbangan($actor, $izin)) {
            throw ValidationException::withMessages([
                'pilihan' => 'Anda tidak berwenang memberikan pertimbangan atasan langsung pada pengajuan ini.',
            ]);
        }

        if (! array_key_exists($pilihan, self::PILIHAN_PERTIMBANGAN)) {
            throw ValidationException::withMessages(['pilihan' => 'Pilihan pertimbangan tidak valid.']);
        }

        $alasanTrim = trim((string) $alasan);
        if (in_array($pilihan, ['perubahan', 'ditangguhkan', 'tidak_disetujui'], true) && $alasanTrim === '') {
            throw ValidationException::withMessages([
                'alasan' => 'Alasan wajib diisi untuk pilihan Perubahan, Ditangguhkan, atau Tidak Disetujui.',
            ]);
        }

        if ($pilihan === 'ditangguhkan') {
            $isSuperAdmin = $actor->hasAnyRole(['super_admin', 'superadmin']);
            if ($izin->user && self::isPppk($izin->user) && $izin->jenisIzin?->kode === 'cuti_tahunan') {
                throw ValidationException::withMessages([
                    'pilihan' => 'Penangguhan penuh cuti tahunan hanya berlaku untuk PNS (PPPK maksimal carry-over 6 hari).',
                ]);
            }

            $tahunAsal = (int) ($izin->tanggal_mulai?->year ?? now()->year);
            $lewatGracePeriod = now()->year > ($tahunAsal + 1)
                || (now()->year === ($tahunAsal + 1) && now()->month > 1);
            if ($lewatGracePeriod && ! $isSuperAdmin) {
                throw ValidationException::withMessages([
                    'pilihan' => "Batas keputusan penangguhan untuk tahun {$tahunAsal} (termasuk masa kelonggaran s.d. 31 Januari " . ($tahunAsal + 1) . ') sudah berakhir.',
                ]);
            }
        }

        if ($pilihan === 'tidak_disetujui') {
            $izin->update([
                'atasan_langsung_id' => $izin->atasan_langsung_id ?: $actor->id,
                'pertimbangan_atasan' => $pilihan,
                'alasan_pertimbangan_atasan' => $alasanTrim !== '' ? $alasanTrim : null,
                'tanggal_pertimbangan_atasan' => now(),
                'pybmc_id' => null,
                'status' => 'tidak_disetujui',
                'disetujui_oleh' => $actor->id,
                'tanggal_disetujui' => now(),
                'catatan_atasan' => $alasanTrim !== '' ? $alasanTrim : $izin->catatan_atasan,
            ]);

            if ($izin->user) {
                try {
                    Notification::make()
                        ->title('Pengajuan Cuti/Izin Tidak Disetujui')
                        ->body("{$izin->jenisIzin?->nama} Anda tidak disetujui oleh {$actor->name}. Alasan: {$alasanTrim}")
                        ->danger()
                        ->sendToDatabase($izin->user);
                } catch (\Throwable $e) {
                    report($e);
                }
            }

            return;
        }

        $pybmc = self::resolvePybmc();

        $izin->update([
            'atasan_langsung_id' => $izin->atasan_langsung_id ?: $actor->id,
            'pertimbangan_atasan' => $pilihan,
            'alasan_pertimbangan_atasan' => $alasanTrim !== '' ? $alasanTrim : null,
            'tanggal_pertimbangan_atasan' => now(),
            'pybmc_id' => $pybmc['user']?->id,
            'status' => 'menunggu_keputusan_pybmc',
            'catatan_atasan' => $alasanTrim !== '' ? $alasanTrim : $izin->catatan_atasan,
        ]);

        if ($pybmc['user']) {
            try {
                Notification::make()
                    ->title('Menunggu Persetujuan Cuti/Izin')
                    ->body("{$izin->user?->name} ({$izin->jenisIzin?->nama}) telah diberi pertimbangan '{$pilihan}' oleh {$actor->name}.")
                    ->warning()
                    ->sendToDatabase($pybmc['user']);
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }

    /**
     * Tahap 2: Keputusan Final PyBMC (Bagian VIII formulir).
     * Hanya tahap ini yang mengubah status akhir & mengurangi saldo cuti.
     */
    public static function berikanKeputusanPybmc(
        PengajuanIzin $izin,
        User $actor,
        string $pilihan,
        ?string $alasan = null
    ): void {
        if (! self::canProvideKeputusanPybmc($actor, $izin)) {
            throw ValidationException::withMessages([
                'pilihan' => 'Anda tidak berwenang menetapkan keputusan final.',
            ]);
        }

        if (! array_key_exists($pilihan, self::PILIHAN_PERTIMBANGAN)) {
            throw ValidationException::withMessages(['pilihan' => 'Pilihan keputusan tidak valid.']);
        }

        $alasanTrim = trim((string) $alasan);
        if (in_array($pilihan, ['perubahan', 'ditangguhkan', 'tidak_disetujui'], true) && $alasanTrim === '') {
            throw ValidationException::withMessages([
                'alasan' => 'Alasan wajib diisi untuk pilihan Perubahan, Ditangguhkan, atau Tidak Disetujui.',
            ]);
        }

        if ($pilihan === 'ditangguhkan') {
            $isSuperAdmin = $actor->hasAnyRole(['super_admin', 'superadmin']);
            if ($izin->user && self::isPppk($izin->user) && $izin->jenisIzin?->kode === 'cuti_tahunan') {
                throw ValidationException::withMessages([
                    'pilihan' => 'Penangguhan penuh cuti tahunan hanya berlaku untuk PNS (PPPK maksimal carry-over 6 hari).',
                ]);
            }

            $tahunAsal = (int) ($izin->tanggal_mulai?->year ?? now()->year);
            $lewatGracePeriod = now()->year > ($tahunAsal + 1)
                || (now()->year === ($tahunAsal + 1) && now()->month > 1);
            if ($lewatGracePeriod && ! $isSuperAdmin) {
                throw ValidationException::withMessages([
                    'pilihan' => "Batas keputusan penangguhan untuk tahun {$tahunAsal} (termasuk masa kelonggaran s.d. 31 Januari " . ($tahunAsal + 1) . ') sudah berakhir.',
                ]);
            }
        }

        $saldoDikurangi = $pilihan === 'disetujui';

        $izin->update([
            'pybmc_id' => $actor->id,
            'keputusan_pybmc' => $pilihan,
            'alasan_keputusan_pybmc' => $alasanTrim !== '' ? $alasanTrim : null,
            'tanggal_keputusan_pybmc' => now(),
            'status' => $pilihan,
            'disetujui_oleh' => $actor->id,
            'disetujui_at' => $pilihan === 'disetujui' ? now() : null,
            'saldo_dikurangi' => $saldoDikurangi,
        ]);

        // Jika PNS dan ditangguhkan resmi oleh PyBMC pada cuti tahunan, tandai agar sisa terbawa utuh ke tahun depan
        if ($pilihan === 'ditangguhkan' && $izin->user && ! self::isPppk($izin->user) && $izin->jenisIzin?->kode === 'cuti_tahunan') {
            $izin->user->update(['cuti_n_1_ditangguhkan' => true]);
        }

        if ($izin->user) {
            try {
                $label = self::PILIHAN_PERTIMBANGAN[$pilihan] ?? $pilihan;
                Notification::make()
                    ->title("Keputusan Cuti PyBMC: {$label}")
                    ->body("Pengajuan {$izin->jenisIzin?->nama} Anda diputuskan '{$label}' oleh {$actor->name}.")
                    ->color($pilihan === 'disetujui' ? 'success' : 'warning')
                    ->sendToDatabase($izin->user);
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }

    /**
     * Pembatalan cuti yang sudah disetujui hanya dapat disetujui oleh Kabid, Sekretaris, dan Kepala Dinas.
     */
    public static function canApprovePembatalan(User $actor, PengajuanIzin $izin): bool
    {
        if ($izin->status !== 'menunggu_pembatalan') {
            return false;
        }

        if ((int) $izin->user_id === (int) $actor->id) {
            return false;
        }

        if ($actor->hasAnyRole(['pa', 'kepala_dinas', 'super_admin'])) {
            return true;
        }

        if ($actor->hasAnyRole(['kabid', 'sekretaris']) || $actor->isKepalaBidang()) {
            return self::isSameBidangOrAtasan($actor, $izin);
        }

        return false;
    }

    public static function canSelfCancelApproved(User $actor, PengajuanIzin $izin): bool
    {
        if ((int) $izin->user_id !== (int) $actor->id || $izin->status !== 'disetujui') {
            return false;
        }

        if (! $izin->tanggal_mulai) {
            return false;
        }

        return Carbon::parse($izin->tanggal_mulai)->startOfDay()->gt(now()->startOfDay());
    }

    public static function ajukanPembatalan(PengajuanIzin $izin, User $pemohon, string $alasan): void
    {
        if ((int) $izin->user_id !== (int) $pemohon->id || $izin->status !== 'disetujui') {
            throw ValidationException::withMessages([
                'alasanBatal' => 'Hanya pengajuan yang sudah disetujui milik Anda yang dapat dibatalkan.',
            ]);
        }

        if (! self::canSelfCancelApproved($pemohon, $izin)) {
            throw ValidationException::withMessages([
                'alasanBatal' => 'Cuti yang sudah masuk tanggal mulai atau sudah lewat hanya dapat dibatalkan oleh Kabid, Sekretaris, atau Kepala Dinas.',
            ]);
        }

        $alasanTrim = trim($alasan);
        if (mb_strlen($alasanTrim) < 5) {
            throw ValidationException::withMessages([
                'alasanBatal' => 'Tuliskan alasan pembatalan minimal 5 karakter.',
            ]);
        }

        self::finalizeCancellation($izin, $pemohon, 'Dibatalkan oleh pegawai: ' . $alasanTrim);

        try {
            $approvers = User::query()
                ->where('aktif', true)
                ->where('id', '!=', $pemohon->id)
                ->where(function ($q) use ($pemohon): void {
                    $q->whereHas('roles', fn ($r) => $r->whereIn('name', ['kabid', 'sekretaris', 'pa', 'kepala_dinas']));
                    if ($pemohon->atasan_id) {
                        $q->orWhere('id', $pemohon->atasan_id);
                    }
                    if ($pemohon->bidang?->kepala_id) {
                        $q->orWhere('id', $pemohon->bidang->kepala_id);
                    }
                })
                ->get();

            if ($approvers->isNotEmpty()) {
                Notification::make()
                    ->title('Pemberitahuan Pembatalan Cuti')
                    ->body("{$pemohon->name} membatalkan {$izin->jenisIzin?->nama} ({$izin->tanggal_mulai?->format('d/m/Y')}). Alasan: {$alasanTrim}")
                    ->info()
                    ->sendToDatabase($approvers);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public static function canDirectCancelByLeader(User $actor, PengajuanIzin $izin): bool
    {
        if ($izin->status !== 'disetujui') {
            return false;
        }

        if ((int) $izin->user_id === (int) $actor->id) {
            return false;
        }

        if ($actor->hasAnyRole(['kabid', 'sekretaris']) || $actor->isKepalaBidang()) {
            return self::isSameBidangOrAtasan($actor, $izin);
        }

        return false;
    }

    private static function isSameBidangOrAtasan(User $actor, PengajuanIzin $izin): bool
    {
        $pemohon = $izin->user;
        if (! $pemohon) {
            return false;
        }

        if ((int) $pemohon->atasan_id === (int) $actor->id || (int) $izin->atasan_langsung_id === (int) $actor->id) {
            return true;
        }

        $actorId = (int) $actor->id;
        if (! array_key_exists($actorId, self::$cachedKepalaBidangIds)) {
            self::$cachedKepalaBidangIds[$actorId] = Bidang::where('kepala_id', $actorId)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }
        $kepalaBidangIds = self::$cachedKepalaBidangIds[$actorId];
        $managedBidangIds = ! empty($kepalaBidangIds)
            ? $kepalaBidangIds
            : ($actor->bidang_id ? [(int) $actor->bidang_id] : []);

        return $pemohon->bidang_id && in_array((int) $pemohon->bidang_id, $managedBidangIds, true);
    }

    public static function batalkanOlehPimpinan(PengajuanIzin $izin, User $actor, string $alasan): void
    {
        if (! self::canDirectCancelByLeader($actor, $izin)) {
            throw ValidationException::withMessages([
                'alasanBatal' => 'Hanya pimpinan bidang (Kabid atau Sekretaris) yang berwenang membatalkan cuti pada bidangnya.',
            ]);
        }

        $alasanTrim = trim($alasan);
        if (mb_strlen($alasanTrim) < 5) {
            throw ValidationException::withMessages([
                'alasanBatal' => 'Tuliskan alasan pembatalan minimal 5 karakter.',
            ]);
        }

        self::finalizeCancellation($izin, $actor, "Dibatalkan oleh {$actor->name}: {$alasanTrim}");

        if ($izin->user) {
            try {
                Notification::make()
                    ->title('Cuti Dibatalkan oleh Pimpinan')
                    ->body("{$izin->jenisIzin?->nama} Anda ({$izin->tanggal_mulai?->format('d/m/Y')}) dibatalkan oleh {$actor->name}. Alasan: {$alasanTrim}")
                    ->warning()
                    ->sendToDatabase($izin->user);
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }

    public static function prosesPembatalan(PengajuanIzin $izin, User $actor, bool $setujui, ?string $catatan = null): void
    {
        if (! self::canApprovePembatalan($actor, $izin)) {
            throw ValidationException::withMessages([
                'alasan' => 'Hanya Kabid, Sekretaris, dan Kepala Dinas yang berwenang memproses pembatalan cuti.',
            ]);
        }

        $catatanTrim = trim((string) $catatan);

        if ($setujui) {
            $note = $catatanTrim !== ''
                ? 'Pembatalan disetujui: ' . $catatanTrim
                : $izin->catatan_atasan;
            self::finalizeCancellation($izin, $actor, $note);
        } else {
            $izin->update([
                'status' => 'disetujui',
                'catatan_atasan' => 'Pembatalan ditolak oleh ' . $actor->name . ($catatanTrim !== '' ? ': ' . $catatanTrim : ''),
            ]);
        }

        if ($izin->user) {
            try {
                Notification::make()
                    ->title($setujui ? 'Pembatalan Cuti Disetujui' : 'Pembatalan Cuti Ditolak')
                    ->body($setujui
                        ? "Pembatalan {$izin->jenisIzin?->nama} Anda disetujui oleh {$actor->name}. Saldo cuti & jadwal absensi telah dipulihkan."
                        : "Permohonan pembatalan {$izin->jenisIzin?->nama} Anda ditolak oleh {$actor->name}. Cuti tetap berlaku.")
                    ->color($setujui ? 'success' : 'warning')
                    ->sendToDatabase($izin->user);
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }

    public static function canDeleteByAdmin(User $actor): bool
    {
        return $actor->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_kepegawaian']);
    }

    public static function hapusOlehAdmin(PengajuanIzin $izin, User $actor): void
    {
        if (! self::canDeleteByAdmin($actor)) {
            throw ValidationException::withMessages([
                'alasan' => 'Hanya Super Admin / Admin yang berwenang menghapus data pengajuan ini.',
            ]);
        }

        self::cleanupAbsensiHarian($izin);
        $izin->delete();
    }

    public static function canReturnToPertimbanganKabid(User $actor, PengajuanIzin $izin): bool
    {
        if (! $actor->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_kepegawaian', 'pa', 'kepala_dinas'])) {
            return false;
        }

        return ! in_array($izin->status, ['draft', 'diajukan', 'menunggu', 'menunggu_pertimbangan_atasan', 'dikembalikan'], true);
    }

    public static function canReturnToPegawai(User $actor, PengajuanIzin $izin): bool
    {
        if ((int) $izin->user_id === (int) $actor->id) {
            return false;
        }

        if (! in_array($izin->status, [
            'diajukan',
            'menunggu',
            'menunggu_pertimbangan_atasan',
            'menunggu_keputusan_pybmc',
            'menunggu_kadis',
        ], true)) {
            return false;
        }

        if ($actor->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_kepegawaian', 'pa', 'kepala_dinas'])) {
            return true;
        }

        if (($actor->hasAnyRole(['kabid', 'sekretaris']) || $actor->isKepalaBidang())
            && in_array($izin->status, ['diajukan', 'menunggu', 'menunggu_pertimbangan_atasan'], true)) {
            return self::isSameBidangOrAtasan($actor, $izin);
        }

        return false;
    }

    public static function kembalikanKePegawai(PengajuanIzin $izin, User $actor, ?string $catatan = null): void
    {
        if (! self::canReturnToPegawai($actor, $izin)) {
            throw ValidationException::withMessages([
                'alasan' => 'Anda tidak berwenang mengembalikan pengajuan ini ke pegawai.',
            ]);
        }

        $catatanTrim = trim((string) $catatan);
        $izin->update([
            'status' => 'dikembalikan',
            'pertimbangan_atasan' => null,
            'alasan_pertimbangan_atasan' => null,
            'tanggal_pertimbangan_atasan' => null,
            'pybmc_id' => null,
            'keputusan_pybmc' => null,
            'alasan_keputusan_pybmc' => null,
            'tanggal_keputusan_pybmc' => null,
            'disetujui_oleh' => null,
            'disetujui_at' => null,
            'saldo_dikurangi' => false,
            'catatan_atasan' => $catatanTrim !== ''
                ? "Dikembalikan ke pegawai ({$actor->name}): {$catatanTrim}"
                : "Dikembalikan ke pegawai untuk diperbaiki oleh {$actor->name}",
        ]);

        self::cleanupAbsensiHarian($izin);

        if ($izin->user) {
            try {
                $body = $catatanTrim !== ''
                    ? "Pengajuan {$izin->jenisIzin?->nama} Anda dikembalikan oleh {$actor->name}. Pesan: {$catatanTrim}"
                    : "Pengajuan {$izin->jenisIzin?->nama} Anda dikembalikan oleh {$actor->name}. Silakan perbaiki dan ajukan kembali.";

                Notification::make()
                    ->title('Pengajuan Perlu Diperbaiki')
                    ->body($body)
                    ->warning()
                    ->sendToDatabase($izin->user);
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }

    public static function kembalikanKePertimbanganKabid(PengajuanIzin $izin, User $actor, ?string $catatan = null): void
    {
        if (! self::canReturnToPertimbanganKabid($actor, $izin)) {
            throw ValidationException::withMessages([
                'alasan' => 'Hanya Super Admin / Admin yang dapat mengembalikan pengajuan ke tahap pertimbangan Kabid.',
            ]);
        }

        $atasan = $izin->user ? self::resolveAtasanLangsung($izin->user) : null;
        $catatanTrim = trim((string) $catatan);

        $izin->update([
            'status' => 'menunggu_pertimbangan_atasan',
            'atasan_langsung_id' => $atasan?->id ?? $izin->atasan_langsung_id,
            'pertimbangan_atasan' => null,
            'alasan_pertimbangan_atasan' => null,
            'tanggal_pertimbangan_atasan' => null,
            'pybmc_id' => null,
            'keputusan_pybmc' => null,
            'alasan_keputusan_pybmc' => null,
            'tanggal_keputusan_pybmc' => null,
            'disetujui_oleh' => null,
            'disetujui_at' => null,
            'saldo_dikurangi' => false,
            'catatan_atasan' => $catatanTrim !== ''
                ? "Dikembalikan ke pertimbangan Kabid ({$actor->name}): {$catatanTrim}"
                : "Dikembalikan ke tahap pertimbangan Kabid oleh {$actor->name}",
        ]);

        self::cleanupAbsensiHarian($izin);

        if ($atasan) {
            try {
                Notification::make()
                    ->title('Pengajuan Dikembalikan untuk Pertimbangan')
                    ->body("Pengajuan {$izin->jenisIzin?->nama} milik {$izin->user?->name} dikembalikan ke tahap pertimbangan Kabid/Atasan oleh {$actor->name}.")
                    ->warning()
                    ->sendToDatabase($atasan);
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }

    private static function finalizeCancellation(PengajuanIzin $izin, User $actor, ?string $catatan): void
    {
        $izin->update([
            'status' => 'dibatalkan',
            'saldo_dikurangi' => false,
            'disetujui_oleh' => $actor->id,
            'disetujui_at' => now(),
            'catatan_atasan' => $catatan,
        ]);

        self::cleanupAbsensiHarian($izin);
    }

    public static function cleanupAbsensiHarian(PengajuanIzin $izin): void
    {
        AbsensiHarian::where('pengajuan_izin_id', $izin->id)
            ->whereNull('log_masuk_id')
            ->delete();

        AbsensiHarian::where('pengajuan_izin_id', $izin->id)
            ->whereNotNull('log_masuk_id')
            ->update([
                'pengajuan_izin_id' => null,
                'status' => 'hadir',
                'keterangan' => null,
            ]);
    }
}
