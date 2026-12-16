<?php

namespace App\Models;

use App\Support\QrCodeHelper;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PengajuanIzin extends Model
{
    use HasFactory;

    protected $table = 'pengajuan_izins';

    protected $fillable = [
        'user_id',
        'jenis_izin_id',
        'tanggal_mulai',
        'tanggal_selesai',
        'jumlah_hari',
        'alasan',
        'lampiran',
        'status',
        'disetujui_oleh',
        'disetujui_at',
        'hash_dokumen',
        'catatan_atasan',
        'alamat_cuti',
        'telepon_cuti',
        'alasan_pengecualian_pppk',
        'kelahiran_anak_ke',
        'atasan_langsung_id',
        'pertimbangan_atasan',
        'alasan_pertimbangan_atasan',
        'tanggal_pertimbangan_atasan',
        'pybmc_id',
        'keputusan_pybmc',
        'alasan_keputusan_pybmc',
        'tanggal_keputusan_pybmc',
        'saldo_dikurangi',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
        'jumlah_hari' => 'integer',
        'kelahiran_anak_ke' => 'integer',
        'disetujui_at' => 'datetime',
        'tanggal_pertimbangan_atasan' => 'datetime',
        'tanggal_keputusan_pybmc' => 'datetime',
        'saldo_dikurangi' => 'boolean',
    ];

    protected static function booted()
    {
        // Hitung jumlah hari otomatis & cap waktu persetujuan
        static::saving(function ($model) {
            if ($model->tanggal_mulai && $model->tanggal_selesai) {
                $start = Carbon::parse($model->tanggal_mulai);
                $end = Carbon::parse($model->tanggal_selesai);
                
                // Hitung hari kerja efektif (di luar akhir pekan, libur nasional, dan cuti bersama)
                $count = 0;
                $period = CarbonPeriod::create($start, $end);
                foreach ($period as $date) {
                    if (! HariLibur::isHariLibur($date)) {
                        $count++;
                    }
                }
                $model->jumlah_hari = max(1, $count);
            }

            if ($model->status === 'disetujui' && blank($model->disetujui_at)) {
                $model->disetujui_at = now();
            }
        });

        // Sinkronisasi otomatis ke AbsensiHarian & simpan hash TTE saat status disetujui
        static::saved(function ($model) {
            if ($model->status === 'disetujui') {
                $expectedHash = $model->hitungHashDokumen();
                if ($model->hash_dokumen !== $expectedHash) {
                    $model->updateQuietly(['hash_dokumen' => $expectedHash]);
                }

                $model->sinkronkanKeAbsensiHarian();
            }
        });
    }

    /**
     * Generate / update entri absensi_harian otomatis
     */
    public function sinkronkanKeAbsensiHarian(): void
    {
        $start = Carbon::parse($this->tanggal_mulai);
        $end = Carbon::parse($this->tanggal_selesai);
        $jenisIzin = $this->jenisIzin;

        $period = CarbonPeriod::create($start, $end);
        foreach ($period as $date) {
            // Hanya buat untuk hari kerja (Senin - Jumat)
            if (!$date->isWeekday()) {
                continue;
            }

            $tanggalStr = $date->format('Y-m-d');
            $statusAbsensi = match ($jenisIzin?->kategori) {
                'cuti' => 'cuti',
                'sakit' => 'sakit',
                'izin' => 'izin',
                'wfh' => 'hadir',
                'dinas_luar' => 'dinas_luar',
                default => 'izin',
            };

            $jenisKehadiran = match ($jenisIzin?->kategori) {
                'wfh' => 'wfh',
                'dinas_luar' => 'dinas_luar',
                default => 'wfo',
            };

            AbsensiHarian::upsertSafe(
                [
                    'user_id' => $this->user_id,
                    'tanggal' => $tanggalStr,
                ],
                [
                    'status' => $statusAbsensi,
                    'jenis_kehadiran' => $jenisKehadiran,
                    'pengajuan_izin_id' => $this->id,
                    'keterangan' => ($jenisIzin?->nama ?? 'Izin') . ': ' . $this->alasan,
                ]
            );
        }
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function jenisIzin(): BelongsTo
    {
        return $this->belongsTo(JenisIzin::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }

    public function atasanLangsung(): BelongsTo
    {
        return $this->belongsTo(User::class, 'atasan_langsung_id');
    }

    public function pybmc(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pybmc_id');
    }

    public function absensiHarians(): HasMany
    {
        return $this->hasMany(AbsensiHarian::class, 'pengajuan_izin_id');
    }

    public function hitungHashDokumen(): string
    {
        $payload = implode('|', [
            $this->id,
            $this->user_id,
            $this->jenis_izin_id,
            $this->tanggal_mulai?->format('Y-m-d') ?? '',
            $this->tanggal_selesai?->format('Y-m-d') ?? '',
            $this->status ?? '',
            $this->disetujui_oleh ?? '',
            $this->disetujui_at?->toIso8601String() ?? '',
        ]);

        return hash('sha256', $payload);
    }

    public function getTrackingUrl(): string
    {
        $kode = rtrim(strtr(base64_encode((string) $this->id), '+/', '-_'), '=');

        return route('pengajuan-izin.verifikasi', ['kode' => $kode]);
    }

    public function getQrTrackingBase64(): ?string
    {
        return QrCodeHelper::generateWithGeoparkLogo($this->getTrackingUrl());
    }
}
