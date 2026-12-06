<?php

namespace App\Filament\Resources\LokasiAbsens\Pages;

use App\Filament\Pages\PengaturanAbsensi;
use App\Filament\Resources\LokasiAbsens\LokasiAbsenResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditLokasiAbsen extends EditRecord
{
    protected static string $resource = LokasiAbsenResource::class;

    protected function getRedirectUrl(): string
    {
        return PengaturanAbsensi::getUrl();
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
