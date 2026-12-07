<?php

namespace App\Filament\Resources\HibahLpjs\Pages;

use App\Filament\Resources\HibahLpjs\HibahLpjResource;
use Filament\Resources\Pages\EditRecord;

class EditHibahLpj extends EditRecord
{
    protected static string $resource = HibahLpjResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
