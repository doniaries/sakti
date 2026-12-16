<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KasusDisiplinDokumen extends Model
{
    protected $table = 'kasus_disiplin_dokumens';

    protected $fillable = [
        'kasus_disiplin_id',
        'tahap',
        'jenis_dokumen',
        'nomor_surat',
        'tanggal_surat',
        'isi_ringkas',
        'disposisi_pimpinan',
        'arahan_lisan_pimpinan',
        'saksi_arahan',
        'waktu_arahan',
        'file_pdf',
        'file_scan_ttd_basah',
        'disetujui_pegawai_at',
        'disetujui_pejabat_id',
        'disetujui_pejabat_at',
        'penolakan_ttd_pegawai',
        'catatan_penolakan_ttd',
        'notifikasi_terkirim_at',
        'locked_at',
        'created_by',
    ];

    protected $casts = [
        'tanggal_surat' => 'date',
        'waktu_arahan' => 'datetime',
        'disetujui_pegawai_at' => 'datetime',
        'disetujui_pejabat_at' => 'datetime',
        'penolakan_ttd_pegawai' => 'boolean',
        'notifikasi_terkirim_at' => 'datetime',
        'locked_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::deleting(function (): bool {
            return false;
        });
    }

    public function kasus(): BelongsTo
    {
        return $this->belongsTo(KasusDisiplin::class, 'kasus_disiplin_id');
    }

    public function pejabatPenyetuju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_pejabat_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
