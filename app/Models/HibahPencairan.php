<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class HibahPencairan extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'hibah_id',
        'termin_ke',
        'tanggal',
        'jumlah',
        'file_bukti_transfer',
        'keterangan',
        'dicatat_oleh_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'jumlah' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn (HibahPencairan $p) => $p->hibah?->recalculateTotals());
        static::deleted(fn (HibahPencairan $p) => $p->hibah?->recalculateTotals());
    }

    public function hibah(): BelongsTo
    {
        return $this->belongsTo(Hibah::class);
    }

    public function dicatatOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh_id');
    }
}
