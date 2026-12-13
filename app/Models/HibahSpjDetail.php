<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HibahSpjDetail extends Model
{
    protected $fillable = [
        'hibah_spj_id',
        'nama_item_belanja',
        'satuan',
        'kuantitas',
        'harga_satuan',
        'subtotal',
    ];

    protected function casts(): array
    {
        return [
            'kuantitas' => 'decimal:2',
            'harga_satuan' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (HibahSpjDetail $detail): void {
            $detail->subtotal = round((float) $detail->kuantitas * (float) $detail->harga_satuan, 2);
        });

        static::saved(fn (HibahSpjDetail $detail) => $detail->hibahSpj?->recalculateTotals());
        static::deleted(fn (HibahSpjDetail $detail) => $detail->hibahSpj?->recalculateTotals());
    }

    public function hibahSpj(): BelongsTo
    {
        return $this->belongsTo(HibahSpj::class);
    }
}
