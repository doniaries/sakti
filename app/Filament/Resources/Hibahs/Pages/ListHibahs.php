<?php

namespace App\Filament\Resources\Hibahs\Pages;

use App\Filament\Resources\Hibahs\HibahResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListHibahs extends ListRecords
{
    protected static string $resource = HibahResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
