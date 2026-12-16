<?php

declare(strict_types=1);

namespace App\Filament\Resources\DinasLuars\Pages;

use App\Filament\Resources\DinasLuars\DinasLuarResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Auth;

class ListDinasLuars extends ListRecords
{
    protected static string $resource = DinasLuarResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->modalWidth('4xl')
                ->mutateDataUsing(function (array $data): array {
                    $data['created_by'] = Auth::id();
                    $data['status'] = 'disetujui';
                    $data['diverifikasi_oleh'] = Auth::id();
                    $data['diverifikasi_at'] = now();

                    return $data;
                })
                ->after(function ($record): void {
                    $record->sinkronkanKeAbsensiHarian();
                }),
        ];
    }
}
