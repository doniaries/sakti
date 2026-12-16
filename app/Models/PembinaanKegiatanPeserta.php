<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PembinaanKegiatanPeserta extends Model
{
    protected $table = 'pembinaan_kegiatan_pesertas';

    protected $fillable = [
        'pembinaan_kegiatan_id',
        'user_id',
        'status_hadir',
        'waktu_absen',
        'disetujui_peserta_at',
        'diverifikasi_pembina_at',
        'keterangan',
    ];

    protected $casts = [
        'waktu_absen' => 'datetime',
        'disetujui_peserta_at' => 'datetime',
        'diverifikasi_pembina_at' => 'datetime',
    ];

    public function kegiatan(): BelongsTo
    {
        return $this->belongsTo(PembinaanKegiatan::class, 'pembinaan_kegiatan_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
