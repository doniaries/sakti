<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class HibahKegiatan extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'hibah_id',
        'nama_kegiatan',
        'uraian_kegiatan',
        'output_kegiatan',
        'waktu_pelaksanaan',
        'lokasi',
        'total_rincian',
        'total_realisasi',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'total_rincian' => 'decimal:2',
            'total_realisasi' => 'decimal:2',
        ];
    }

    public function hibah(): BelongsTo
    {
        return $this->belongsTo(Hibah::class);
    }

    public function rincians(): HasMany
    {
        return $this->hasMany(HibahRincian::class)->orderBy('urutan');
    }

    public function recalculateTotals(): void
    {
        $this->updateQuietly([
            'total_rincian' => (float) $this->rincians()->sum('jumlah'),
            'total_realisasi' => (float) $this->rincians()->sum('nilai_realisasi'),
        ]);

        $this->hibah?->recalculateTotals();
    }
}
