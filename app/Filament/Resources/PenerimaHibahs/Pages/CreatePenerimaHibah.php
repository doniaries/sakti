<?php

namespace App\Filament\Resources\PenerimaHibahs\Pages;

use App\Filament\Resources\PenerimaHibahs\PenerimaHibahResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePenerimaHibah extends CreateRecord
{
    protected static string $resource = PenerimaHibahResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
