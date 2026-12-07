<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class HibahDetailLpj extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'hibah_lpj_id',
        'hibah_rincian_id',
        'nama_item_belanja',
        'satuan',
        'kuantitas',
        'harga_satuan',
        'subtotal',
        'kuantitas_realisasi',
        'harga_realisasi',
        'subtotal_realisasi',
        'nomor_bukti',
        'file_bukti',
    ];

    protected function casts(): array
    {
        return [
            'kuantitas' => 'decimal:2',
            'harga_satuan' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'kuantitas_realisasi' => 'decimal:2',
            'harga_realisasi' => 'decimal:2',
            'subtotal_realisasi' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (HibahDetailLpj $detail): void {
            $detail->subtotal = round((float) $detail->kuantitas * (float) $detail->harga_satuan, 2);
            $detail->subtotal_realisasi = round((float) $detail->kuantitas_realisasi * (float) $detail->harga_realisasi, 2);
        });

        static::saved(fn (HibahDetailLpj $detail) => $detail->hibahLpj?->recalculateTotals());
        static::deleted(fn (HibahDetailLpj $detail) => $detail->hibahLpj?->recalculateTotals());
    }

    public function hibahLpj(): BelongsTo
    {
        return $this->belongsTo(HibahLpj::class);
    }

    public function hibahRincian(): BelongsTo
    {
        return $this->belongsTo(HibahRincian::class);
    }
}
