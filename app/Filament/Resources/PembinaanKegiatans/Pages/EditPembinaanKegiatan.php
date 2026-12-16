<?php

namespace App\Filament\Resources\PembinaanKegiatans\Pages;

use App\Filament\Resources\PembinaanKegiatans\PembinaanKegiatanResource;
use Filament\Resources\Pages\EditRecord;

class EditPembinaanKegiatan extends EditRecord
{
    protected static string $resource = PembinaanKegiatanResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
