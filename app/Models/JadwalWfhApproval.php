<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JadwalWfhApproval extends Model
{
    protected $fillable = [
        'tanggal_jumat',
        'minggu_ke',
        'wfh_group',
        'status',
        'diajukan_oleh',
        'disetujui_oleh',
        'disetujui_at',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_jumat' => 'date',
            'disetujui_at' => 'datetime',
        ];
    }

    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diajukan_oleh');
    }

    public function penyetuju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }
}
