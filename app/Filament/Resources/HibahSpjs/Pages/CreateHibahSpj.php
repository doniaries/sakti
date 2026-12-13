<?php

namespace App\Filament\Resources\HibahSpjs\Pages;

use App\Filament\Resources\HibahSpjs\HibahSpjResource;
use Filament\Resources\Pages\CreateRecord;

class CreateHibahSpj extends CreateRecord
{
    protected static string $resource = HibahSpjResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
