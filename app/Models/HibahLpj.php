<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class HibahLpj extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'nomor_lpj',
        'hibah_id',
        'pencairan_id',
        'disusun_oleh_id',
        'bidang_id',
        'tahun_anggaran',
        'tanggal_disampaikan',
        'periode',
        'total_nilai_rencana',
        'total_nilai_realisasi',
        'status',
        'dokumen_syarat_files',
        'file_sptjm',
        'catatan_perbaikan',
        'justifikasi_selisih',
        'is_lpj_akhir',
        'ttd_bendahara_penerima',
        'ttd_ketua_penerima',
        'tanggal_ditandatangani',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_disampaikan' => 'date',
            'tanggal_ditandatangani' => 'date',
            'total_nilai_rencana' => 'decimal:2',
            'total_nilai_realisasi' => 'decimal:2',
            'dokumen_syarat_files' => 'array',
            'is_lpj_akhir' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (HibahLpj $lpj): void {
            if (empty($lpj->nomor_lpj)) {
                $tahun = $lpj->tahun_anggaran ?: now('Asia/Jakarta')->year;
                $urut = static::withTrashed()->where('tahun_anggaran', $tahun)->count() + 1;
                $lpj->nomor_lpj = sprintf('LPJ-HIBAH/%d/%04d', $tahun, $urut);
            }
        });

        static::saved(fn (HibahLpj $lpj) => $lpj->hibah?->recalculateTotals());
    }

    public function hibah(): BelongsTo
    {
        return $this->belongsTo(Hibah::class);
    }

    public function pencairan(): BelongsTo
    {
        return $this->belongsTo(HibahPencairan::class, 'pencairan_id');
    }

    public function disusunOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disusun_oleh_id');
    }

    public function bidang(): BelongsTo
    {
        return $this->belongsTo(Bidang::class);
    }

    public function details(): HasMany
    {
        return $this->hasMany(HibahDetailLpj::class);
    }

    public function pemeriksaans(): HasMany
    {
        return $this->hasMany(HibahPemeriksaanLpj::class)->latest();
    }

    public function recalculateTotals(): void
    {
        $this->updateQuietly([
            'total_nilai_rencana' => (float) $this->details()->sum('subtotal'),
            'total_nilai_realisasi' => (float) $this->details()->sum('subtotal_realisasi'),
        ]);

        $this->hibah?->recalculateTotals();
    }
}
