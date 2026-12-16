<?php

namespace App\Filament\Resources\KasusDisiplins\Pages;

use App\Filament\Resources\KasusDisiplins\KasusDisiplinResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListKasusDisiplins extends ListRecords
{
    protected static string $resource = KasusDisiplinResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Catat Temuan / Kasus Baru'),
        ];
    }
}
