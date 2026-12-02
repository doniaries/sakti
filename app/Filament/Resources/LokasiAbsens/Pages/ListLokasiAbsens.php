<?php

namespace App\Filament\Resources\LokasiAbsens\Pages;

use App\Filament\Resources\LokasiAbsens\LokasiAbsenResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListLokasiAbsens extends ListRecords
{
    protected static string $resource = LokasiAbsenResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
