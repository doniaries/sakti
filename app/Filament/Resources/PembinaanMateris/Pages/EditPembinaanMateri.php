<?php

namespace App\Filament\Resources\PembinaanMateris\Pages;

use App\Filament\Resources\PembinaanMateris\PembinaanMateriResource;
use Filament\Resources\Pages\EditRecord;

class EditPembinaanMateri extends EditRecord
{
    protected static string $resource = PembinaanMateriResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
