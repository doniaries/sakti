<?php

namespace App\Filament\Resources\PembinaanMateris\Pages;

use App\Filament\Resources\PembinaanMateris\PembinaanMateriResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePembinaanMateri extends CreateRecord
{
    protected static string $resource = PembinaanMateriResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
