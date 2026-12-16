<?php

namespace App\Filament\Resources\PembinaanMateris\Pages;

use App\Filament\Resources\PembinaanMateris\PembinaanMateriResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPembinaanMateris extends ListRecords
{
    protected static string $resource = PembinaanMateriResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Tambah Materi Baru')];
    }
}
