<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PenerimaHibah extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'nama_lembaga',
        'jenis_penerima',
        'dasar_pembentukan',
        'nomor_skt',
        'tanggal_terdaftar',
        'alamat',
        'nama_ketua',
        'nama_bendahara',
        'nama_bank',
        'nomor_rekening',
        'npwp',
        'telepon',
        'email',
        'user_id',
        'ketua_user_id',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_terdaftar' => 'date',
            'aktif' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ketuaUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ketua_user_id');
    }

    public function hibahs(): HasMany
    {
        return $this->hasMany(Hibah::class);
    }
}
