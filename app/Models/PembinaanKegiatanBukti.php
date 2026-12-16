<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PembinaanKegiatanBukti extends Model
{
    protected $table = 'pembinaan_kegiatan_buktis';

    protected $fillable = [
        'pembinaan_kegiatan_id',
        'jenis_bukti',
        'judul_bukti',
        'file_path',
        'catatan_tambahan',
        'uploaded_by',
    ];

    protected static function booted(): void
    {
        static::deleting(function (PembinaanKegiatanBukti $bukti): bool {
            // Lampiran tidak dapat dihapus setelah kegiatan ditutup (status selesai)
            return $bukti->kegiatan?->status !== 'selesai';
        });
    }

    public function kegiatan(): BelongsTo
    {
        return $this->belongsTo(PembinaanKegiatan::class, 'pembinaan_kegiatan_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
