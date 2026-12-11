<?php

namespace App\Services;

use App\Models\AbsensiHarian;
use App\Models\JadwalKerja;
use App\Models\LogAbsensi;
use App\Models\PengaturanAplikasi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AttendancePunchService
{
    /**
     * Hitung jarak Haversine antara dua titik koordinat (meter)
     */
    public static function calculateDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) * sin($dLon / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return $earthRadius * $c;
    }

    /**
     * Eksekusi presensi masuk atau pulang
     *
     * @param User $user
     * @param string $action 'masuk'|'pulang'|'auto'
     * @param float|null $lat
     * @param float|null $lng
     * @param bool $force Bypass jam / radius (untuk admin / simulasi)
     * @return array
     */
    public static function punch(User $user, string $action = 'auto', ?float $lat = null, ?float $lng = null, bool $force = false, ?string $extraKet = null, array $meta = []): array
    {
        $result = self::executePunch($user, $action, $lat, $lng, $force, $extraKet, $meta);

        if (! ($result['success'] ?? false)) {
            ActivityLogger::log(
                event: 'gagal_absen',
                module: 'Presensi',
                description: ($result['title'] ?? 'Gagal Absen') . ': ' . ($result['message'] ?? '-'),
                subject: $user,
                properties: [
                    'action' => $action,
                    'latitude' => $lat,
                    'longitude' => $lng,
                    'error_title' => $result['title'] ?? null,
                    'error_message' => $result['message'] ?? null,
                ],
                user: $user,
            );
        }

        return $result;
    }

    private static function executePunch(User $user, string $action = 'auto', ?float $lat = null, ?float $lng = null, bool $force = false, ?string $extraKet = null, array $meta = []): array
    {
        $pengaturan = PengaturanAplikasi::getPengaturan();
        $officeLat = (float) ($pengaturan->latitude_kantor ?? -0.69752300);
        $officeLng = (float) ($pengaturan->longitude_kantor ?? 100.98547200);
        $maxRadius = (int) ($pengaturan->radius_meter ?? 150);

        $isSuperAdmin = $user->hasAnyRole(['super_admin', 'superadmin']);
        $isSimulasi = (bool) ($pengaturan->mode_simulasi || ($isSuperAdmin && session('mode_simulasi_absensi', false)));
        $isPegawai = $user->isPegawaiWajibAbsen();
        $bypassRadius = $isSimulasi || ($isSuperAdmin && $force);
        $bypassTime = $isSimulasi || ($isSuperAdmin && $force);

        if (! $isPegawai && ! $isSimulasi) {
            return [
                'success' => false,
                'type' => 'warning',
                'title' => 'Akun Non-Pegawai',
                'message' => 'Akun sistem/operator non-pegawai tidak dicatat ke dalam database presensi pegawai.',
            ];
        }

        $today = Carbon::today()->format('Y-m-d');
        $isMocked = ! empty($meta['is_mocked']);
        $accuracy = isset($meta['accuracy']) && is_numeric($meta['accuracy']) ? (float) $meta['accuracy'] : null;
        $deviceId = trim((string) ($meta['device_id'] ?? request()->cookie('sakti_device_id', '')));

        if (! $isSimulasi && $isMocked) {
            return [
                'success' => false,
                'type' => 'error',
                'title' => 'Lokasi Palsu Terdeteksi!',
                'message' => 'Terdeteksi penggunaan Lokasi Palsu (Mock Location / Fake GPS). Matikan Fake GPS untuk melanjutkan presensi.',
            ];
        }

        if ($deviceId !== '' && ! $isSimulasi && ! $isSuperAdmin) {
            $deviceLockKey = "absen_device_lock_{$today}_{$deviceId}";
            $lockedUserId = Cache::get($deviceLockKey);
            if ($lockedUserId !== null && (int) $lockedUserId !== (int) $user->id) {
                return [
                    'success' => false,
                    'type' => 'error',
                    'title' => 'Anti Titip Absen!',
                    'message' => 'Perangkat ini sudah digunakan untuk presensi pegawai lain hari ini. Dilarang titip absen.',
                ];
            }
        }

        if (! $bypassTime) {
            $infoLibur = \App\Models\HariLibur::getInfoHariLibur($today);
            if ($infoLibur['is_libur']) {
                return [
                    'success' => false,
                    'type' => 'warning',
                    'title' => 'Bukan Jadwal Kerja',
                    'message' => $infoLibur['keterangan'],
                ];
            }
        }

        $now = ($isSimulasi && ! empty($pengaturan->simulasi_jam_aktif))
            ? substr($pengaturan->simulasi_jam_aktif, 0, 5) . ':00'
            : Carbon::now()->format('H:i:s');
        $nowTime = substr($now, 0, 5);

        // Jika koordinat belum terdeteksi di browser/device, fallback ke koordinat kantor (terutama di localhost / admin bypass)
        if ($lat === null || $lng === null) {
            $lat = $officeLat;
            $lng = $officeLng;
        }

        // 1. Validasi Radius Geofencing (Kantor Utama + LokasiAbsen yang diizinkan untuk pegawai)
        // Tambahkan toleransi drift GPS indoor sebesar 25m agar pegawai di dalam gedung tidak tertolak.
        $gpsDriftTolerance = 35;
        $isWfh = $user->isWfhHariIni();

        if (! $isWfh && ! $bypassRadius && $accuracy !== null && $accuracy > 250) {
            $accMeters = round($accuracy);
            return [
                'success' => false,
                'type' => 'warning',
                'title' => 'Akurasi GPS Terlalu Rendah',
                'message' => "Akurasi GPS perangkat terlalu rendah (±{$accMeters}m). Aktifkan Lokasi Tepat (GPS High Accuracy) di area terbuka.",
            ];
        }

        $extraLocations = \App\Models\LokasiAbsen::allowedForUser($user)
            ->get(['nama', 'latitude', 'longitude', 'radius_meter', 'wajib_di_lokasi']);
        $wajibDiLokasiTambahan = $extraLocations->contains('wajib_di_lokasi', true);

        $nearestName = 'Kantor';
        $nearestRadius = $maxRadius;
        $nearestDist = self::calculateDistance($officeLat, $officeLng, $lat, $lng);
        $inRadius = ! $wajibDiLokasiTambahan && ($nearestDist <= ($maxRadius + $gpsDriftTolerance));

        if ($wajibDiLokasiTambahan) {
            $nearestDist = INF;
        }

        if (! $inRadius && ! $isWfh && ! $bypassRadius) {
            $candidates = $wajibDiLokasiTambahan
                ? $extraLocations->where('wajib_di_lokasi', true)
                : $extraLocations;

            foreach ($candidates as $loc) {
                $d = self::calculateDistance((float) $loc->latitude, (float) $loc->longitude, $lat, $lng);
                $locRadius = (int) $loc->radius_meter;
                if ($d <= ($locRadius + $gpsDriftTolerance)) {
                    $inRadius = true;
                    $nearestName = $loc->nama;
                    $nearestDist = $d;
                    $nearestRadius = $locRadius;
                    break;
                }
                if ($d < $nearestDist) {
                    $nearestDist = $d;
                    $nearestName = $loc->nama;
                    $nearestRadius = $locRadius;
                }
            }
        }

        if (! $isWfh && ! $bypassRadius && ! $inRadius) {
            $distMeters = is_finite($nearestDist) ? round($nearestDist) : 0;
            $wajibNote = $wajibDiLokasiTambahan ? " Saat ini presensi wajib dilakukan di {$nearestName} (bukan di Kantor Utama)." : '';
            return [
                'success' => false,
                'type' => 'error',
                'title' => 'Di Luar Radius Lokasi!',
                'message' => "Jarak Anda {$distMeters}m dari {$nearestName} (Radius toleransi resmi: {$nearestRadius}m).{$wajibNote} Presensi WFO wajib dilakukan di area lokasi yang diizinkan.",
            ];
        }

        $statusLokasi = ($isWfh || $bypassRadius) ? 'wfh' : 'dalam_radius';

        // 2. Ambil Jadwal Kerja
        $jadwal = $user->getJadwalKerja() ?? JadwalKerja::getDefault();
        $bukaMasuk = $jadwal ? substr($jadwal->buka_absen_masuk, 0, 5) : '06:00';
        $tutupMasuk = $jadwal ? substr($jadwal->tutup_absen_masuk, 0, 5) : '09:00';
        $jamMasukResmi = $jadwal ? $jadwal->getJamMasukHari($today) : '07:30';
        $jamPulangResmi = $jadwal ? $jadwal->getJamPulangHari($today) : '16:00';
        $tutupPulang = $jadwal ? substr($jadwal->tutup_absen_pulang, 0, 5) : '23:59';
        $toleransi = $jadwal ? (int) ($jadwal->toleransi_terlambat_menit ?? 2) : 2;

        $sessionKey = "simulasi_absen_{$user->id}_{$today}";
        $virtualData = (! $isPegawai && $isSimulasi) ? session($sessionKey) : null;

        $absenHarian = (! $isPegawai && $isSimulasi)
            ? ($virtualData ? new AbsensiHarian($virtualData) : null)
            : AbsensiHarian::where('user_id', $user->id)
                ->where('tanggal', $today)
                ->first();

        $sudahMasuk = $absenHarian && !empty($absenHarian->jam_masuk);
        $sudahPulang = $absenHarian && !empty($absenHarian->jam_pulang);

        // Tentukan target action jika auto
        if ($action === 'auto') {
            $action = !$sudahMasuk ? 'masuk' : 'pulang';
        }

        $nomorAbsensi = (string) ($user->nomor_absensi ?? $user->id);

        // ── AKSI ABSEN MASUK ──────────────────────────────────────────────────
        if ($action === 'masuk') {
            if ($sudahMasuk) {
                return [
                    'success' => true,
                    'already' => true,
                    'type' => 'info',
                    'title' => 'Sudah Absen Masuk',
                    'message' => "Anda sudah melakukan absen masuk hari ini pada pukul {$absenHarian->jam_masuk} WIB.",
                    'jam' => $absenHarian->jam_masuk,
                ];
            }

            if (!$bypassTime) {
                // Belum jam buka masuk
                if ($nowTime < $bukaMasuk) {
                    return [
                        'success' => false,
                        'type' => 'warning',
                        'title' => 'Absen Masuk Belum Dibuka',
                        'message' => "Presensi masuk pagi dibuka mulai pukul {$bukaMasuk} WIB s.d {$tutupMasuk} WIB.",
                    ];
                }

                // Lewat jam tutup masuk
                if ($nowTime > $tutupMasuk) {
                    if ($absenHarian) {
                        $absenHarian->update(['status' => 'tidak_hadir']);
                    } else {
                        AbsensiHarian::upsertSafe(
                            ['user_id' => $user->id, 'tanggal' => $today],
                            [
                                'status' => 'tidak_hadir',
                                'keterangan' => 'Alpa / Terlewat Batas Absen Masuk (' . $tutupMasuk . ' WIB)',
                            ]
                        );
                    }

                    return [
                        'success' => false,
                        'type' => 'error',
                        'title' => 'Batas Absen Masuk Berakhir!',
                        'message' => "Batas akhir absen masuk adalah pukul {$tutupMasuk} WIB. Anda tercatat Tidak Hadir / Alpa hari ini.",
                    ];
                }
            }

            // Hitung toleransi keterlambatan (sampai akhir menit batas, mis. 07:30:59 belum terlambat; 07:31:00 terlambat)
            $batasTepatWaktu = Carbon::parse("$today $jamMasukResmi:00")->addMinutes($toleransi)->endOfMinute()->format('H:i:s');
            $status = ($bypassTime || $now <= $batasTepatWaktu) ? 'hadir' : 'terlambat';

            if (! $isPegawai && $isSimulasi) {
                session([
                    $sessionKey => [
                        'user_id' => $user->id,
                        'tanggal' => $today,
                        'status' => $status,
                        'jenis_kehadiran' => $isWfh ? 'wfh' : 'wfo',
                        'jam_masuk' => $now,
                        'jam_pulang' => null,
                    ],
                ]);
            } else {
                DB::transaction(function () use ($user, $nomorAbsensi, $lat, $lng, $statusLokasi, $isSimulasi, $today, $status, $isWfh, $now, $jadwal, $accuracy, $isMocked, $deviceId): void {
                    $log = LogAbsensi::create([
                        'user_id' => $user->id,
                        'nomor_absensi' => $nomorAbsensi,
                        'waktu_absensi' => Carbon::now(),
                        'perangkat' => 'mobile',
                        'metode_verifikasi' => 'gps',
                        'jenis' => 'masuk',
                        'data_asli' => [
                            'latitude' => $lat,
                            'longitude' => $lng,
                            'status_lokasi' => $statusLokasi,
                            'is_simulasi' => $isSimulasi,
                            'accuracy' => $accuracy,
                            'is_mocked' => $isMocked,
                            'device_id' => $deviceId !== '' ? $deviceId : null,
                        ],
                    ]);

                    AbsensiHarian::upsertSafe(
                        ['user_id' => $user->id, 'tanggal' => $today],
                        [
                            'status' => $status,
                            'jenis_kehadiran' => $isWfh ? 'wfh' : 'wfo',
                            'log_masuk_id' => $log->id,
                            'jam_masuk' => $now,
                            'latitude_masuk' => $lat,
                            'longitude_masuk' => $lng,
                            'log_pulang_id' => null,
                            'jam_pulang' => null,
                            'latitude_pulang' => null,
                            'longitude_pulang' => null,
                            'is_absen_mobile' => true,
                            'jadwal_kerja_id' => $jadwal?->id,
                        ]
                    );
                });

                if ($deviceId !== '' && ! $isSimulasi && ! $isSuperAdmin) {
                    Cache::put("absen_device_lock_{$today}_{$deviceId}", $user->id, now()->endOfDay());
                }
            }

            $menitTerlambat = ($status === 'terlambat')
                ? max(1, (int) Carbon::parse("$today $jamMasukResmi:00")->diffInMinutes(Carbon::parse("$today $now")))
                : 0;
            $labelStatus = ($status === 'hadir') ? 'Tepat Waktu' : "Terlambat {$menitTerlambat} menit";
            $extraMsg = $isSimulasi ? ' (Mode Simulasi)' : '';

            return [
                'success' => true,
                'type' => 'success',
                'title' => 'Absen Masuk Berhasil!',
                'message' => "Tercatat pada pukul {$now} WIB ({$labelStatus}){$extraMsg}. Semangat bertugas!",
                'jam' => $now,
                'status' => $status,
            ];
        }

        // ── AKSI ABSEN KELUAR / PULANG ─────────────────────────────────────────
        if ($action === 'pulang') {
            if (!$sudahMasuk) {
                return [
                    'success' => false,
                    'type' => 'warning',
                    'title' => 'Belum Absen Masuk!',
                    'message' => 'Anda belum mengambil absen masuk hari ini. Silakan tekan tombol Absen Masuk terlebih dahulu.',
                ];
            }

            if ($sudahPulang) {
                return [
                    'success' => true,
                    'already' => true,
                    'type' => 'info',
                    'title' => 'Sudah Absen Keluar',
                    'message' => "Anda sudah menyelesaikan absen keluar hari ini pada pukul {$absenHarian->jam_pulang} WIB.",
                    'jam' => $absenHarian->jam_pulang,
                ];
            }

            // Validasi jam buka & tutup pulang (baru aktif jika sudah masuk jam pulang)
            if (!$bypassTime && $nowTime < $jamPulangResmi) {
                return [
                    'success' => false,
                    'type' => 'warning',
                    'title' => 'Belum Jam Pulang!',
                    'message' => "Tombol absen pulang baru aktif ketika jam pulang sudah masuk. Jam pulang resmi hari ini adalah pukul {$jamPulangResmi} WIB.",
                ];
            }

            if (!$bypassTime && $nowTime > $tutupPulang) {
                return [
                    'success' => false,
                    'type' => 'error',
                    'title' => 'Waktu Absen Pulang Lewat!',
                    'message' => "Batas akhir absen pulang adalah pukul {$tutupPulang} WIB. Waktu presensi hari ini telah berakhir.",
                ];
            }

            $isPulangCepat = ($nowTime < $jamPulangResmi);

            if (! $isPegawai && $isSimulasi) {
                $virtualData = session($sessionKey, []);
                $virtualData['jam_pulang'] = $now;
                session([$sessionKey => $virtualData]);
            } else {
                DB::transaction(function () use ($user, $nomorAbsensi, $lat, $lng, $statusLokasi, $isSimulasi, $isPulangCepat, $isWfh, $extraKet, $now, $absenHarian, $accuracy, $isMocked, $deviceId): void {
                    $log = LogAbsensi::create([
                        'user_id' => $user->id,
                        'nomor_absensi' => $nomorAbsensi,
                        'waktu_absensi' => Carbon::now(),
                        'perangkat' => 'mobile',
                        'metode_verifikasi' => 'gps',
                        'jenis' => 'pulang',
                        'data_asli' => [
                            'latitude' => $lat,
                            'longitude' => $lng,
                            'status_lokasi' => $statusLokasi,
                            'is_simulasi' => $isSimulasi,
                            'is_pulang_cepat' => $isPulangCepat,
                            'accuracy' => $accuracy,
                            'is_mocked' => $isMocked,
                            'device_id' => $deviceId !== '' ? $deviceId : null,
                        ],
                    ]);

                    $updateData = [
                        'log_pulang_id' => $log->id,
                        'jam_pulang' => $now,
                        'latitude_pulang' => $lat,
                        'longitude_pulang' => $lng,
                        'is_absen_mobile' => true,
                    ];

                    if ($isWfh) {
                        $updateData['jenis_kehadiran'] = 'wfh';
                    }

                    $extraKet = $extraKet ?? ($isPulangCepat ? 'Pulang Cepat' : null);

                    if (!empty($extraKet) && empty($absenHarian->keterangan)) {
                        $updateData['keterangan'] = $extraKet;
                    }

                    $absenHarian->update($updateData);
                });
            }

            $noteMsg = $isPulangCepat ? ' (Catatan: Pulang Cepat)' : '';
            $extraMsg = $isSimulasi ? ' (Mode Simulasi)' : '';

            return [
                'success' => true,
                'type' => 'success',
                'title' => 'Absen Keluar Berhasil!',
                'message' => "Tercatat pada pukul {$now} WIB{$noteMsg}{$extraMsg}. Terima kasih atas dedikasi dan semangatnya hari ini!",
                'jam' => $now,
                'is_pulang_cepat' => $isPulangCepat,
            ];
        }

        return [
            'success' => false,
            'type' => 'error',
            'title' => 'Aksi Tidak Dikenal',
            'message' => 'Parameter aksi presensi tidak valid.',
        ];
    }
}

