<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PembinaanMateriBacaan extends Model
{
    protected $table = 'pembinaan_materi_bacaans';

    protected $fillable = [
        'pembinaan_materi_id',
        'user_id',
        'dibaca_at',
        'durasi_detik',
    ];

    protected $casts = [
        'dibaca_at' => 'datetime',
        'durasi_detik' => 'integer',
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
