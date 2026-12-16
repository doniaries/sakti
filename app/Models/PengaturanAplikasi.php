<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PengaturanAplikasi extends Model
{
    use HasFactory;

    protected $table = 'pengaturan_aplikasis';

    protected $fillable = [
        'app_version',
        'update_notes',
        'nama_aplikasi',
        'sub_nama',
        'nama_dinas',
        'kode_instansi',
        'sub_unit_organisasi',
        'kepala_id',
        'nama_kepala_dinas',
        'latitude_kantor',
        'longitude_kantor',
        'radius_meter',
        'mode_simulasi',
        'simulasi_jam_aktif',
        'alamat_kantor',
        'logo',
        'versi_aplikasi',
        'info_update',
        'tahun_anggaran_aktif',
        'pembuat_aplikasi',
        'kontak_bantuan',
        'deskripsi',
        'modul_aktif',
        'notifikasi_aktif',
        'portal_theme',
        'pybmc_user_id',
        'pybmc_jabatan_label',
        'pybmc_nomor_delegasi',
        'pybmc_kabid_delegasi_ids',
    ];

    /**
     * Daftar default status aktif modul sistem (Single Source of Truth untuk Filament, Mobile Livewire, dan API/Flutter).
     *
     * @var array<string, bool>
     */
    public const DEFAULT_MODULES = [
        'presensi' => true,
        'lhk' => false,
        'bank_aktivitas' => false,
        'izin' => true,
        'riwayat' => true,
        'statistik' => true,
        'hari_libur' => true,
        'reputasi' => false,
        'agenda' => true,
        'pegawai' => true,
        'persetujuan' => true,
        'wfh' => true,
        'surat_tugas' => true,
        'spj' => true,
        'pembinaan_disiplin' => true,
        'berakhlak_tab_materi' => true,
        'berakhlak_tab_kegiatan' => true,
        'berakhlak_tab_konsultasi' => true,
        'berakhlak_tab_pelanggaran' => true,
        'izin_tab_saya' => true,
        'izin_tab_verifikasi' => true,
        'izin_tab_daftar' => true,
        'card_tombol_absen' => true,
        'card_ringkasan_absensi' => true,
        'card_status_presensi' => true,
        'card_riwayat_absen' => true,
    ];

    public const DEFAULT_NOTIFIKASI = [
        'presensi_masuk' => false,
        'presensi_pulang' => false,
        'wfh_pengingat' => false,
        'agenda_pengingat' => true,
        'izin_cuti' => true,
        'dinas_luar' => true,
        'surat_tugas' => true,
        'spj_keuangan' => true,
        'lhk_harian' => true,
        'pembinaan_disiplin' => true,
    ];

    public const NOTIFIKASI_META = [
        'presensi_masuk' => [
            'label' => 'Pengingat Absen Masuk',
            'deskripsi' => 'Notifikasi pengingat ambil absen datang pagi hari.',
        ],
        'presensi_pulang' => [
            'label' => 'Pengingat Absen Pulang',
            'deskripsi' => 'Notifikasi pengingat ambil absen pulang sore hari.',
        ],
        'wfh_pengingat' => [
            'label' => 'Pengingat & Jadwal WFH',
            'deskripsi' => 'Notifikasi jadwal dan pengingat WFH hari Jumat.',
        ],
        'agenda_pengingat' => [
            'label' => 'Pengingat Agenda Kegiatan',
            'deskripsi' => 'Notifikasi pengingat agenda/rapat sebelum dimulai.',
        ],
        'izin_cuti' => [
            'label' => 'Pengajuan & Persetujuan Izin/Cuti',
            'deskripsi' => 'Notifikasi pengajuan, pertimbangan, persetujuan, dan pembatalan cuti.',
        ],
        'dinas_luar' => [
            'label' => 'Dinas Luar & Verifikasi',
            'deskripsi' => 'Notifikasi data dinas luar baru dan hasil verifikasi admin.',
        ],
        'surat_tugas' => [
            'label' => 'Surat Tugas',
            'deskripsi' => 'Notifikasi penerbitan dan penugasan surat tugas.',
        ],
        'spj_keuangan' => [
            'label' => 'SPJ & Keuangan',
            'deskripsi' => 'Notifikasi pengajuan, verifikasi, dan persetujuan SPJ/Hibah.',
        ],
        'lhk_harian' => [
            'label' => 'LHK Harian',
            'deskripsi' => 'Notifikasi verifikasi dan catatan LHK pegawai.',
        ],
        'pembinaan_disiplin' => [
            'label' => 'Pembinaan & Disiplin ASN',
            'deskripsi' => 'Notifikasi klarifikasi, panggilan pemeriksaan, BA, SK disiplin, dan konsultasi.',
        ],
    ];

    public function kepala(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'kepala_id');
    }

    /**
     * Alias accessor untuk kompatibilitas nama_instansi -> nama_dinas
     */
    public function getNamaInstansiAttribute(): ?string
    {
        return $this->nama_dinas;
    }

    public function setNamaInstansiAttribute(mixed $value): void
    {
        $this->attributes['nama_dinas'] = $value;
    }

    public function getNamaDinasAttribute(mixed $value): ?string
    {
        if (!empty($value)) {
            return $value;
        }

        return \App\Models\Instansi::query()->value('nama_dinas') ?? 'DINAS PARIWISATA, PEMUDA DAN OLAH RAGA';
    }

    public function getLogoAttribute(mixed $value): ?string
    {
        if (!empty($value)) {
            return $value;
        }

        return \App\Models\Instansi::query()->value('logo');
    }

    public function getAlamatKantorAttribute(mixed $value): ?string
    {
        if (!empty($value)) {
            return $value;
        }

        return \App\Models\Instansi::query()->value('alamat');
    }

    public function getKodeInstansiAttribute(mixed $value): ?string
    {
        if (!empty($value)) {
            return $value;
        }

        return \App\Models\Instansi::query()->value('kode_instansi') ?? '3.26.2.19.0.00.01.0000';
    }

    public function getNamaKepalaDinasAttribute(mixed $value): ?string
    {
        if (!empty($value)) {
            return $value;
        }

        return \App\Models\Instansi::query()->value('nama_kepala_dinas');
    }

    public function getKepalaIdAttribute(mixed $value): ?int
    {
        if (!empty($value)) {
            return (int) $value;
        }

        return \App\Models\Instansi::query()->value('kepala_id');
    }

    protected static function booted(): void
    {
        static::saved(function (self $pengaturan) {
            // Sinkronisasi data ke model Instansi demi kompatibilitas penuh jika ada field yang terisi
            try {
                $instansiData = array_filter([
                    'nama_dinas' => $pengaturan->attributes['nama_dinas'] ?? null,
                    'kode_instansi' => $pengaturan->attributes['kode_instansi'] ?? null,
                    'sub_unit_organisasi' => $pengaturan->attributes['sub_unit_organisasi'] ?? null,
                    'nama_kepala_dinas' => $pengaturan->attributes['nama_kepala_dinas'] ?? null,
                    'alamat' => $pengaturan->attributes['alamat_kantor'] ?? null,
                    'logo' => $pengaturan->attributes['logo'] ?? null,
                    'kepala_id' => $pengaturan->attributes['kepala_id'] ?? null,
                ], fn($val) => !is_null($val) && $val !== '');

                if (!empty($instansiData)) {
                    \App\Models\Instansi::updateOrCreate(['id' => 1], $instansiData);
                }
            } catch (\Throwable $e) {
                // Abaikan jika tabel instansis belum siap
            }

            \Illuminate\Support\Facades\Cache::forget('pengaturan_tahun_anggaran_aktif');
            \Illuminate\Support\Facades\Cache::forget('pengaturan_modul_aktif');
            \Illuminate\Support\Facades\Cache::forget('pengaturan_notifikasi_aktif');
            \Illuminate\Support\Facades\Cache::forget('pengaturan_aplikasi_singleton');

            if ($pengaturan->wasChanged('logo') && filled($pengaturan->logo)) {
                \App\Services\AppLogoSyncService::syncFromStoragePath($pengaturan->logo);
            }
        });

        static::deleted(function () {
            \Illuminate\Support\Facades\Cache::forget('pengaturan_tahun_anggaran_aktif');
            \Illuminate\Support\Facades\Cache::forget('pengaturan_modul_aktif');
            \Illuminate\Support\Facades\Cache::forget('pengaturan_notifikasi_aktif');
            \Illuminate\Support\Facades\Cache::forget('pengaturan_aplikasi_singleton');
        });
    }

    protected $casts = [
        'latitude_kantor' => 'float',
        'longitude_kantor' => 'float',
        'radius_meter' => 'integer',
        'tahun_anggaran_aktif' => 'integer',
        'max_devices_per_user' => 'integer',
        'modul_aktif' => 'array',
        'notifikasi_aktif' => 'array',
        'pybmc_kabid_delegasi_ids' => 'array',
    ];

    /**
     * Peta status aktif seluruh modul (di-cache untuk performa).
     *
     * @return array<string, bool>
     */
    public static function getModulAktifMap(): array
    {
        return \Illuminate\Support\Facades\Cache::rememberForever('pengaturan_modul_aktif', function (): array {
            try {
                $raw = static::query()->value('modul_aktif');
                $decoded = is_array($raw) ? $raw : (is_string($raw) ? json_decode($raw, true) : []);
                if (! is_array($decoded)) {
                    $decoded = [];
                }

                $result = self::DEFAULT_MODULES;
                foreach (self::DEFAULT_MODULES as $key => $default) {
                    if (array_key_exists($key, $decoded)) {
                        $result[$key] = (bool) $decoded[$key];
                    }
                }

                return $result;
            } catch (\Throwable $e) {
                return self::DEFAULT_MODULES;
            }
        });
    }

    /**
     * Cek apakah suatu modul sedang diaktifkan di sistem.
     */
    public static function isModuleEnabled(string $module): bool
    {
        $map = static::getModulAktifMap();

        return (bool) ($map[$module] ?? true);
    }

    /**
     * Peta status aktif seluruh notifikasi sistem.
     *
     * @return array<string, bool>
     */
    public static function getNotifikasiAktifMap(): array
    {
        return \Illuminate\Support\Facades\Cache::rememberForever('pengaturan_notifikasi_aktif', function (): array {
            try {
                $raw = static::query()->value('notifikasi_aktif');
                $decoded = is_array($raw) ? $raw : (is_string($raw) ? json_decode($raw, true) : []);
                if (! is_array($decoded)) {
                    $decoded = [];
                }

                $result = self::DEFAULT_NOTIFIKASI;
                foreach (self::DEFAULT_NOTIFIKASI as $key => $default) {
                    if (array_key_exists($key, $decoded)) {
                        $result[$key] = (bool) $decoded[$key];
                    }
                }

                return $result;
            } catch (\Throwable $e) {
                return self::DEFAULT_NOTIFIKASI;
            }
        });
    }

    public static function isNotifikasiAktif(string $key): bool
    {
        $map = static::getNotifikasiAktifMap();

        return (bool) ($map[$key] ?? true);
    }

    /**
     * Dapatkan tahun anggaran aktif sistem (di-cache untuk performa maksimal 0 ms overhead)
     */
    public static function getTahunAnggaranAktif(): int
    {
        return (int) \Illuminate\Support\Facades\Cache::rememberForever('pengaturan_tahun_anggaran_aktif', function (): int {
            try {
                $tahun = (int) static::query()->value('tahun_anggaran_aktif');
                return $tahun > 0 ? $tahun : (int) date('Y');
            } catch (\Throwable $e) {
                return (int) date('Y');
            }
        });
    }

    /**
     * Singleton helper untuk mendapatkan pengaturan aplikasi aktif
     */
    public static function getPengaturan(): self
    {
        return \Illuminate\Support\Facades\Cache::rememberForever('pengaturan_aplikasi_singleton', function (): self {
            /** @var self|null $pengaturan */
            $pengaturan = static::query()->first();

            $instansi = \App\Models\Instansi::query()->first();

            if (! $pengaturan) {
                $pengaturan = static::query()->create([
                    'nama_aplikasi' => 'Sakti',
                    'sub_nama' => 'Sistem Administrasi Kinerja Terintegrasi',
                    'nama_dinas' => $instansi?->nama_dinas ?? 'DINAS PARIWISATA, PEMUDA DAN OLAH RAGA',
                    'kode_instansi' => $instansi?->kode_instansi ?? '3.26.2.19.0.00.01.0000',
                    'sub_unit_organisasi' => $instansi?->sub_unit_organisasi ?? '-',
                    'kepala_id' => $instansi?->kepala_id,
                    'nama_kepala_dinas' => $instansi?->nama_kepala_dinas ?? 'AFRINELDI, SH',
                    'latitude_kantor' => -0.69752300,
                    'longitude_kantor' => 100.98547200,
                    'radius_meter' => 50,
                    'alamat_kantor' => $instansi?->alamat ?? 'Gedung Bersama Lt. III, Jl. Prof. M. Yamin, SH No. 1, Muaro Sijunjung, Sumatera Barat',
                    'logo' => $instansi?->logo,
                    'versi_aplikasi' => 'v1.3.1',
                    'pembuat_aplikasi' => 'Disparpora Kab. Sijunjung',
                    'kontak_bantuan' => 'helpdesk@sakti.sijunjung.cloud',
                    'deskripsi' => 'Sistem Administrasi Kinerja Terintegrasi',
                ]);
            } else {
                // Ambil nama_dinas dari instansi jika belum terisi
                if (empty($pengaturan->nama_dinas) && $instansi?->nama_dinas) {
                    $pengaturan->nama_dinas = $instansi->nama_dinas;
                    $pengaturan->saveQuietly();
                }
            }

            return $pengaturan;
        });
    }

    /**
     * Sinkronkan versi aplikasi dari pubspec.yaml (sakti_mobile) dan catatan rilis dari git log.
     *
     * @return array{versi: string, info_update: string}
     */
    public static function syncAppInfo(): array
    {
        $pengaturan = static::getPengaturan();
        $versi = $pengaturan->versi_aplikasi ?: 'v1.0.0';

        $pubspecPath = base_path('../sakti_mobile/pubspec.yaml');
        if (is_file($pubspecPath)) {
            $pubspec = (string) file_get_contents($pubspecPath);
            if (preg_match('/^version:\s*(\d+\.\d+\.\d+)\+\d+/m', $pubspec, $m)) {
                $versi = 'v' . $m[1];
            }
        }

        $logOutput = function_exists('shell_exec')
            ? @shell_exec('git -C ' . escapeshellarg(base_path()) . ' log -n 15 --pretty=format:"%s" 2>&1')
            : null;
        $lines = array_values(array_filter(array_map('trim', explode("\n", (string) $logOutput))));
        $majorLines = array_values(array_filter($lines, fn (string $line): bool => (bool) preg_match('/^(feat|major|release|perf|fix)(\([^)]+\))?[!:]/i', $line)));
        $picked = array_slice($majorLines !== [] ? $majorLines : $lines, 0, 5);

        $infoUpdate = $picked !== []
            ? $versi . " — Pembaruan Terbaru:\n• " . implode("\n• ", $picked)
            : ($pengaturan->info_update ?: 'Belum ada catatan pembaruan.');

        $pengaturan->update([
            'versi_aplikasi' => $versi,
            'info_update' => $infoUpdate,
        ]);

        return [
            'versi' => $versi,
            'info_update' => $infoUpdate,
        ];
    }
}
