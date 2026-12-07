<?php

namespace App\Filament\Resources\Hibahs\Pages;

use App\Filament\Resources\Hibahs\HibahResource;
use Filament\Resources\Pages\CreateRecord;

class CreateHibah extends CreateRecord
{
    protected static string $resource = HibahResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
