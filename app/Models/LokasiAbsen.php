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
        'jam_mulai',
        'jam_selesai',
        'wajib_di_lokasi',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'radius_meter' => 'integer',
            'untuk_semua_pegawai' => 'boolean',
            'aktif' => 'boolean',
            'wajib_di_lokasi' => 'boolean',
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
        $nowTime = now()->format('H:i:s');

        return $query
            ->where('aktif', true)
            ->where(function (Builder $q) use ($today): void {
                $q->whereNull('tanggal_mulai')->orWhere('tanggal_mulai', '<=', $today);
            })
            ->where(function (Builder $q) use ($today): void {
                $q->whereNull('tanggal_selesai')->orWhere('tanggal_selesai', '>=', $today);
            })
            ->where(function (Builder $q) use ($nowTime): void {
                $q->whereNull('jam_mulai')->orWhere('jam_mulai', '<=', $nowTime);
            })
            ->where(function (Builder $q) use ($nowTime): void {
                $q->whereNull('jam_selesai')->orWhere('jam_selesai', '>=', $nowTime);
            })
            ->where(function (Builder $q) use ($user): void {
                $q->where('untuk_semua_pegawai', true)
                    ->orWhereHas('users', fn (Builder $uq) => $uq->where('users.id', $user->id));
            });
    }
}
