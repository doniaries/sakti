<?php

namespace App\Filament\Resources\PembinaanKegiatans\Pages;

use App\Filament\Resources\PembinaanKegiatans\PembinaanKegiatanResource;
use App\Models\PembinaanKegiatan;
use App\Services\DisiplinNotifikasiService;
use Filament\Resources\Pages\CreateRecord;

class CreatePembinaanKegiatan extends CreateRecord
{
    protected static string $resource = PembinaanKegiatanResource::class;

    protected function afterCreate(): void
    {
        if ($this->record instanceof PembinaanKegiatan) {
            DisiplinNotifikasiService::kirimNotifJadwalKegiatan($this->record);
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
