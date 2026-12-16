<?php

namespace App\Filament\Resources\KasusDisiplins\Pages;

use App\Filament\Resources\KasusDisiplins\KasusDisiplinResource;
use App\Models\User;
use App\Services\DisiplinWorkflowService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Auth;

class ListKasusDisiplins extends ListRecords
{
    protected static string $resource = KasusDisiplinResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('deteksi_presensi')
                ->label('Deteksi Presensi Tahun Berjalan')
                ->color('warning')
                ->requiresConfirmation()
                ->modalDescription('Sistem akan menghitung alpa kumulatif tahun berjalan dengan pemutihan cuti, izin, dinas luar, surat tugas, dan hari libur, lalu membuat draf temuan untuk divalidasi atasan langsung.')
                ->action(function (): void {
                    /** @var User $aktor */
                    $aktor = Auth::user();
                    $hasil = app(DisiplinWorkflowService::class)->deteksiOtomatisPresensiTahunBerjalan($aktor);
                    Notification::make()
                        ->title("Deteksi selesai: {$hasil['dibuat']} draf temuan baru dibuat, {$hasil['dilewati']} dilewati.")
                        ->success()
                        ->send();
                }),
            CreateAction::make()->label('Catat Temuan / Kasus Baru'),
        ];
    }
}
