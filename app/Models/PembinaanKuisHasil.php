<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PembinaanKuisHasil extends Model
{
    protected $table = 'pembinaan_kuis_hasils';

    protected $fillable = [
        'pembinaan_materi_id',
        'user_id',
        'jumlah_soal',
        'jumlah_benar',
        'skor',
        'lulus',
        'dikerjakan_at',
    ];

    protected $casts = [
        'jumlah_soal' => 'integer',
        'jumlah_benar' => 'integer',
        'skor' => 'integer',
        'lulus' => 'boolean',
        'dikerjakan_at' => 'datetime',
    ];

    public function materi(): BelongsTo
    {
        return $this->belongsTo(PembinaanMateri::class, 'pembinaan_materi_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
