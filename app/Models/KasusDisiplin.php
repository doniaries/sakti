<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KasusDisiplin extends Model
{
    protected $table = 'kasus_disiplins';

    public const TAHAP_URUTAN = [
        'deteksi' => 1,
        'klarifikasi' => 2,
        'pembinaan_lisan' => 3,
        'teguran_tertulis_atasan' => 4,
        'panggilan_pemeriksaan' => 5,
        'pemeriksaan_bap' => 6,
        'lhp' => 7,
        'keputusan_hukuman' => 8,
        'penyampaian_keputusan' => 9,
        'upaya_administratif' => 10,
        'pemulihan' => 11,
        'selesai_pembinaan' => 99,
        'dibatalkan' => 100,
    ];

    public const TAHAP_LABELS = [
        'deteksi' => '1. Deteksi / Temuan',
        'klarifikasi' => '2. Klarifikasi — Pembinaan Awal (Tenggat Desain: 3 Hari Kerja)',
        'pembinaan_lisan' => '3. Pembinaan Lisan — Pembinaan Awal (BA Pembinaan)',
        'teguran_tertulis_atasan' => '4. Teguran Atasan + Kesanggupan — Pembinaan Awal (Non-Hukuman)',
        'panggilan_pemeriksaan' => '5. Panggilan Pemeriksaan Formal',
        'pemeriksaan_bap' => '6. Pemeriksaan & BAP',
        'lhp' => '7. Laporan Hasil Pemeriksaan / LHP (Khusus Kewenangan Naik)',
        'keputusan_hukuman' => '8. Keputusan Hukuman Disiplin',
        'penyampaian_keputusan' => '9. Penyampaian Keputusan',
        'upaya_administratif' => '10. Upaya Administratif',
        'pemulihan' => '11. Pemulihan & Penutupan',
        'selesai_pembinaan' => 'Selesai (Pembinaan Awal Membaik)',
        'dibatalkan' => 'Dibatalkan',
    ];

    protected $fillable = [
        'nomor_register',
        'user_id',
        'atasan_langsung_id',
        'pejabat_pemeriksa_id',
        'pejabat_penghukum_id',
        'bidang_id',
        'konfigurasi_aturan_id',
        'jenis_asn',
        'dasar_hukum_kasus',
        'status_aturan_lokal',
        'sumber_deteksi',
        'dasar_pelanggaran',
        'is_penugasan_lisan_tanpa_st',
        'uraian_dugaan',
        'tanggal_mulai_pelanggaran',
        'tanggal_akhir_pelanggaran',
        'jumlah_hari_pelanggaran',
        'tanggal_dugaan_diketahui',
        'sumber_diketahui',
        'kategori_dugaan',
        'status_alur',
        'is_menunggu_arahan_pimpinan',
        'menunggu_arahan_sejak',
        'deadline_klarifikasi_at',
        'tanggal_panggilan_1',
        'tanggal_pemeriksaan_1',
        'tanggal_panggilan_2',
        'tanggal_pemeriksaan_2',
        'deadline_penyerahan_sk_at',
        'deadline_kirim_sk_at',
        'tmt_efektif_otomatis_at',
        'deadline_perbup_30_hari_at',
        'tingkat_hukuman',
        'jenis_hukuman',
        'tmt_hukuman',
        'catatan_penyelesaian',
        'disetujui_penutupan_oleh',
        'disetujui_penutupan_at',
        'hash_dokumen',
        'created_by',
    ];

    protected $casts = [
        'is_penugasan_lisan_tanpa_st' => 'boolean',
        'is_menunggu_arahan_pimpinan' => 'boolean',
        'jumlah_hari_pelanggaran' => 'integer',
        'tanggal_mulai_pelanggaran' => 'date',
        'tanggal_akhir_pelanggaran' => 'date',
        'tanggal_dugaan_diketahui' => 'date',
        'menunggu_arahan_sejak' => 'datetime',
        'deadline_klarifikasi_at' => 'date',
        'tanggal_panggilan_1' => 'date',
        'tanggal_pemeriksaan_1' => 'date',
        'tanggal_panggilan_2' => 'date',
        'tanggal_pemeriksaan_2' => 'date',
        'deadline_penyerahan_sk_at' => 'date',
        'deadline_kirim_sk_at' => 'date',
        'tmt_efektif_otomatis_at' => 'date',
        'deadline_perbup_30_hari_at' => 'date',
        'tmt_hukuman' => 'date',
        'disetujui_penutupan_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(function (KasusDisiplin $kasus): void {
            if ($kasus->isDirty('tanggal_dugaan_diketahui')) {
                $kasus->tanggal_dugaan_diketahui = $kasus->getOriginal('tanggal_dugaan_diketahui');
            }
            if ($kasus->isDirty('sumber_diketahui')) {
                $kasus->sumber_diketahui = $kasus->getOriginal('sumber_diketahui');
            }
        });
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function atasanLangsung(): BelongsTo
    {
        return $this->belongsTo(User::class, 'atasan_langsung_id');
    }

    public function pejabatPemeriksa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pejabat_pemeriksa_id');
    }

    public function pejabatPenghukum(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pejabat_penghukum_id');
    }

    public function bidang(): BelongsTo
    {
        return $this->belongsTo(Bidang::class, 'bidang_id');
    }

    public function konfigurasiAturan(): BelongsTo
    {
        return $this->belongsTo(DisiplinKonfigurasiAturan::class, 'konfigurasi_aturan_id');
    }

    public function temuans(): HasMany
    {
        return $this->hasMany(KasusDisiplinTemuan::class, 'kasus_disiplin_id')->latest('tanggal_kejadian');
    }

    public function dokumens(): HasMany
    {
        return $this->hasMany(KasusDisiplinDokumen::class, 'kasus_disiplin_id')->latest('id');
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(KasusDisiplinStatusLog::class, 'kasus_disiplin_id')->latest('id');
    }

    public function isPppk(): bool
    {
        return in_array($this->jenis_asn, ['pppk', 'pppk_paruh_waktu'], true);
    }

    public function butuhLhp(): bool
    {
        if (! $this->pejabat_pemeriksa_id || ! $this->pejabat_penghukum_id) {
            return false;
        }

        // PerBKN 6/2022 Pasal 36(7): LHP hanya bila pejabat penghukum lebih tinggi daripada pemeriksa
        return (int) $this->pejabat_penghukum_id !== (int) $this->pejabat_pemeriksa_id;
    }

    public function getStatusLabelAttribute(): string
    {
        return self::TAHAP_LABELS[$this->status_alur] ?? $this->status_alur;
    }
}
