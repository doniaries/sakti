<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HibahRiwayatStatus extends Model
{
    protected $table = 'hibah_riwayat_status';

    protected $fillable = [
        'entitas',
        'entitas_id',
        'status_sebelumnya',
        'status_berikutnya',
        'user_id',
        'peran_saat_tindakan',
        'catatan',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
