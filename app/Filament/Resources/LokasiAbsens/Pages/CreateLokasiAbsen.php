<?php

namespace App\Filament\Resources\LokasiAbsens\Pages;

use App\Filament\Pages\PengaturanAbsensi;
use App\Filament\Resources\LokasiAbsens\LokasiAbsenResource;
use Filament\Resources\Pages\CreateRecord;

class CreateLokasiAbsen extends CreateRecord
{
    protected static string $resource = LokasiAbsenResource::class;

    protected function getRedirectUrl(): string
    {
        return PengaturanAbsensi::getUrl();
    }
}
