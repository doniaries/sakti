<?php

namespace App\Filament\Resources\HibahLpjs\Pages;

use App\Filament\Resources\HibahLpjs\HibahLpjResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateHibahLpj extends CreateRecord
{
    protected static string $resource = HibahLpjResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['disusun_oleh_id'] = Auth::id();

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
