<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KonsultasiPengaduan extends Model
{
    protected $table = 'konsultasi_pengaduans';

    protected $fillable = [
        'kode_tiket',
        'pelapor_id',
        'terlapor_id',
        'bidang_id',
        'jenis',
        'is_rahasia',
        'judul',
        'uraian',
        'jadwal_konsultasi_at',
        'media_konsultasi',
        'bukti_lampiran',
        'status',
        'penangan_id',
        'tanggapan_resmi',
        'ditanggapi_at',
        'kasus_disiplin_id',
    ];

    protected $casts = [
        'is_rahasia' => 'boolean',
        'jadwal_konsultasi_at' => 'datetime',
        'ditanggapi_at' => 'datetime',
    ];

    public function pelapor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pelapor_id');
    }

    public function terlapor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'terlapor_id');
    }

    public function bidang(): BelongsTo
    {
        return $this->belongsTo(Bidang::class, 'bidang_id');
    }

    public function penangan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penangan_id');
    }

    public function kasusDisiplin(): BelongsTo
    {
        return $this->belongsTo(KasusDisiplin::class, 'kasus_disiplin_id');
    }

    /**
     * Pastikan identitas pelapor disembunyikan dari pihak terlapor & atasan yang dilaporkan.
     */
    public function bolehLihatIdentitasPelapor(?User $viewer): bool
    {
        if (! $viewer) {
            return false;
        }

        if ((int) $viewer->id === (int) $this->terlapor_id) {
            return false;
        }

        if ((int) $viewer->id === (int) $this->pelapor_id) {
            return true;
        }

        return $viewer->hasAnyRole(['super_admin', 'admin', 'admin_kepegawaian', 'pa'])
            || ($viewer->isKepalaBidang() && (int) $viewer->bidang_id === (int) $this->bidang_id && $this->jenis === 'konsultasi_disiplin');
    }
}
