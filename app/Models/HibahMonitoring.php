<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class HibahMonitoring extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'hibah_id',
        'hibah_kegiatan_id',
        'tanggal',
        'petugas_user_id',
        'jenis',
        'progres_fisik_persen',
        'temuan',
        'tindak_lanjut',
        'batas_tindak_lanjut',
        'file_foto',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'batas_tindak_lanjut' => 'date',
        ];
    }

    public function hibah(): BelongsTo
    {
        return $this->belongsTo(Hibah::class);
    }

    public function hibahKegiatan(): BelongsTo
    {
        return $this->belongsTo(HibahKegiatan::class);
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_user_id');
    }
}
