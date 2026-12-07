<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class HibahPemeriksaanLpj extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'hibah_lpj_id',
        'user_id',
        'checklist_data',
        'hasil',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'checklist_data' => 'array',
        ];
    }

    public function hibahLpj(): BelongsTo
    {
        return $this->belongsTo(HibahLpj::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
