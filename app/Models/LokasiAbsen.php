<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class LokasiAbsen extends Model
{
    protected $fillable = [
        'nama',
        'latitude',
        'longitude',
        'radius_meter',
        'untuk_semua_pegawai',
        'aktif',
        'tanggal_mulai',
        'tanggal_selesai',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'radius_meter' => 'integer',
            'untuk_semua_pegawai' => 'boolean',
            'aktif' => 'boolean',
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
        ];
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'lokasi_absen_user')->withTimestamps();
    }

    public function scopeAllowedForUser(Builder $query, User $user): Builder
    {
        $today = now()->toDateString();

        return $query
            ->where('aktif', true)
            ->where(function (Builder $q) use ($today): void {
                $q->whereNull('tanggal_mulai')->orWhere('tanggal_mulai', '<=', $today);
            })
            ->where(function (Builder $q) use ($today): void {
                $q->whereNull('tanggal_selesai')->orWhere('tanggal_selesai', '>=', $today);
            })
            ->where(function (Builder $q) use ($user): void {
                $q->where('untuk_semua_pegawai', true)
                    ->orWhereHas('users', fn (Builder $uq) => $uq->where('users.id', $user->id));
            });
    }
}
