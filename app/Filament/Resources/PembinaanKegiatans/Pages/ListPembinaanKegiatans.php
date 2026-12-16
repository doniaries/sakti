<?php

namespace App\Filament\Resources\PembinaanKegiatans\Pages;

use App\Filament\Resources\PembinaanKegiatans\PembinaanKegiatanResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPembinaanKegiatans extends ListRecords
{
    protected static string $resource = PembinaanKegiatanResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Catat Kegiatan Pembinaan')];
    }
}
