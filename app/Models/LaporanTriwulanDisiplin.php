<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LaporanTriwulanDisiplin extends Model
{
    protected $table = 'laporan_triwulan_disiplins';

    protected $fillable = [
        'tahun',
        'triwulan',
        'periode_mulai',
        'periode_selesai',
        'nomor_surat_pengantar',
        'ringkasan_data',
        'file_pdf',
        'file_excel',
        'status',
        'disetujui_kadis_id',
        'disetujui_at',
        'catatan_kadis',
        'dikirim_at',
        'created_by',
    ];

    protected $casts = [
        'tahun' => 'integer',
        'triwulan' => 'integer',
        'periode_mulai' => 'date',
        'periode_selesai' => 'date',
        'ringkasan_data' => 'array',
        'disetujui_at' => 'datetime',
        'dikirim_at' => 'datetime',
    ];

    public function penyetujuKadis(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_kadis_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
