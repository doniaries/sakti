<?php

namespace App\Filament\Resources\LaporanTriwulanDisiplins\Pages;

use App\Filament\Resources\LaporanTriwulanDisiplins\LaporanTriwulanDisiplinResource;
use App\Models\User;
use App\Services\LaporanTriwulanService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Auth;

class ListLaporanTriwulanDisiplins extends ListRecords
{
    protected static string $resource = LaporanTriwulanDisiplinResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('susun_laporan')
                ->label('Susun / Perbarui Laporan Triwulan')
                ->color('primary')
                ->form([
                    TextInput::make('tahun')->numeric()->default((int) now()->year)->required(),
                    Select::make('triwulan')->options([
                        1 => 'Triwulan I (Jan–Mar)',
                        2 => 'Triwulan II (Apr–Jun)',
                        3 => 'Triwulan III (Jul–Sep)',
                        4 => 'Triwulan IV (Okt–Des)',
                    ])->default((int) ceil(now()->month / 3))->required(),
                ])
                ->action(function (array $data): void {
                    /** @var User $aktor */
                    $aktor = Auth::user();
                    app(LaporanTriwulanService::class)->susunAtauPerbarui((int) $data['tahun'], (int) $data['triwulan'], $aktor);
                    Notification::make()->title('Laporan Triwulan berhasil disusun (PDF & Excel siap diunduh).')->success()->send();
                }),
        ];
    }
}
