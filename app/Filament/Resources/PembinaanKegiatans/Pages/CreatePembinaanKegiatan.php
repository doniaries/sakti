<?php

namespace App\Filament\Resources\PembinaanKegiatans\Pages;

use App\Filament\Resources\PembinaanKegiatans\PembinaanKegiatanResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePembinaanKegiatan extends CreateRecord
{
    protected static string $resource = PembinaanKegiatanResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
