<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class HibahRincian extends Model
{
    use SoftDeletes;

    public const KATEGORI_TERLARANG = [
        'honorarium_pengurus',
        'gaji',
        'operasional_rutin',
        'sppd',
    ];

    protected $fillable = [
        'hibah_kegiatan_id',
        'komponen_belanja_id',
        'uraian',
        'spesifikasi',
        'kategori_belanja',
        'volume',
        'satuan',
        'harga_satuan',
        'harga_standar',
        'jumlah',
        'volume_realisasi',
        'nilai_realisasi',
        'urutan',
        'versi_dpa',
    ];

    protected function casts(): array
    {
        return [
            'volume' => 'decimal:2',
            'harga_satuan' => 'decimal:2',
            'harga_standar' => 'decimal:2',
            'jumlah' => 'decimal:2',
            'volume_realisasi' => 'decimal:2',
            'nilai_realisasi' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (HibahRincian $rincian): void {
            $rincian->jumlah = round((float) $rincian->volume * (float) $rincian->harga_satuan, 2);
        });

        static::saved(fn (HibahRincian $rincian) => $rincian->hibahKegiatan?->recalculateTotals());
        static::deleted(fn (HibahRincian $rincian) => $rincian->hibahKegiatan?->recalculateTotals());
    }

    public function hibahKegiatan(): BelongsTo
    {
        return $this->belongsTo(HibahKegiatan::class);
    }

    public function komponenBelanja(): BelongsTo
    {
        return $this->belongsTo(MasterBarang::class, 'komponen_belanja_id');
    }
}
