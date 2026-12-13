<?php

namespace App\Filament\Resources\HibahSpjs\Pages;

use App\Filament\Resources\HibahSpjs\HibahSpjResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListHibahSpjs extends ListRecords
{
    protected static string $resource = HibahSpjResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Buat SPJ Hibah (Nota Pesanan)'),
        ];
    }
}
