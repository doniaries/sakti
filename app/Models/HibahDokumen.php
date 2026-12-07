<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class HibahDokumen extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'hibah_id',
        'jenis_dokumen',
        'nama_file',
        'file_path',
        'diunggah_oleh_id',
    ];

    public function hibah(): BelongsTo
    {
        return $this->belongsTo(Hibah::class);
    }

    public function diunggahOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diunggah_oleh_id');
    }
}
