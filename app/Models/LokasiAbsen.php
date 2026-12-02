<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LokasiAbsen extends Model
{
    protected $fillable = [
        'nama',
        'latitude',
        'longitude',
        'radius_meter',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'radius_meter' => 'integer',
            'aktif' => 'boolean',
        ];
    }
}
