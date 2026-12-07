<?php

namespace App\Filament\Resources\HibahLpjs\Pages;

use App\Filament\Resources\HibahLpjs\HibahLpjResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListHibahLpjs extends ListRecords
{
    protected static string $resource = HibahLpjResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
