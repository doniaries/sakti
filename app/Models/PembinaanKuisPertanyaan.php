<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PembinaanKuisPertanyaan extends Model
{
    protected $table = 'pembinaan_kuis_pertanyaans';

    protected $fillable = [
        'pembinaan_materi_id',
        'pertanyaan',
        'opsi_a',
        'opsi_b',
        'opsi_c',
        'opsi_d',
        'jawaban_benar',
        'urutan',
    ];

    protected $casts = [
        'urutan' => 'integer',
    ];

    public function materi(): BelongsTo
    {
        return $this->belongsTo(PembinaanMateri::class, 'pembinaan_materi_id');
    }
}
