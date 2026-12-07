<?php

namespace App\Filament\Resources\PenerimaHibahs\Pages;

use App\Filament\Resources\PenerimaHibahs\PenerimaHibahResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPenerimaHibahs extends ListRecords
{
    protected static string $resource = PenerimaHibahResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
