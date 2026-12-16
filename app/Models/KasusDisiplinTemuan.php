<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KasusDisiplinTemuan extends Model
{
    protected $table = 'kasus_disiplin_temuans';

    protected $fillable = [
        'kasus_disiplin_id',
        'absensi_harian_id',
        'tanggal_kejadian',
        'jenis_temuan',
        'uraian_fakta',
        'kanal_kontak',
        'waktu_kontak',
        'saksi',
        'bukti_file',
        'created_by',
    ];

    protected $casts = [
        'tanggal_kejadian' => 'date',
        'waktu_kontak' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::deleting(function (): bool {
            // Catatan temuan & upaya kontak tidak dapat dihapus (audit proteksi)
            return false;
        });
    }

    public function kasus(): BelongsTo
    {
        return $this->belongsTo(KasusDisiplin::class, 'kasus_disiplin_id');
    }

    public function absensiHarian(): BelongsTo
    {
        return $this->belongsTo(AbsensiHarian::class, 'absensi_harian_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
