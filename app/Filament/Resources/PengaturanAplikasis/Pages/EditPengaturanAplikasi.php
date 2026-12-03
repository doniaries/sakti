<?php

namespace App\Filament\Resources\PengaturanAplikasis\Pages;

use App\Filament\Resources\PengaturanAplikasis\PengaturanAplikasiResource;
use App\Models\PengaturanAplikasi;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditPengaturanAplikasi extends EditRecord
{
    protected static string $resource = PengaturanAplikasiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('syncAppInfo')
                ->label('Sync Info Aplikasi')
                ->icon('heroicon-o-arrow-path')
                ->color('info')
                ->action(function (): void {
                    $result = PengaturanAplikasi::syncAppInfo();
                    $this->fillForm();

                    Notification::make()
                        ->title('Informasi Aplikasi Disinkronkan')
                        ->body("Versi {$result['versi']} dan catatan pembaruan berhasil diperbarui.")
                        ->success()
                        ->send();
                }),
        ];
    }

    public function getMaxContentWidth(): \Filament\Support\Enums\Width|string|null
    {
        return \Filament\Support\Enums\Width::Full;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
