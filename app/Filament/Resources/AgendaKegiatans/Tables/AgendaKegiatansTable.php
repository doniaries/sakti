<?php

namespace App\Filament\Resources\AgendaKegiatans\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AgendaKegiatansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('tanggal')
                    ->label('Tanggal')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('jam_mulai')
                    ->label('Jam')
                    ->formatStateUsing(fn ($record) => $record->jam_selesai
                        ? substr((string) $record->jam_mulai, 0, 5) . ' - ' . substr((string) $record->jam_selesai, 0, 5)
                        : substr((string) $record->jam_mulai, 0, 5) . ' - Selesai'),
                TextColumn::make('judul')
                    ->label('Kegiatan')
                    ->searchable()
                    ->limit(45),
                TextColumn::make('tempat')
                    ->label('Tempat')
                    ->searchable()
                    ->limit(30),
                TextColumn::make('asal_undangan')
                    ->label('Asal')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('disposisis_count')
                    ->label('Disposisi')
                    ->counts('disposisis')
                    ->badge()
                    ->color('info'),
            ])
            ->defaultSort('tanggal', 'desc')
            ->recordActions([
                \Filament\Actions\Action::make('ingatkan')
                    ->label('Ingatkan')
                    ->icon('heroicon-o-bell-alert')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('Kirim Pengingat Agenda?')
                    ->modalDescription('Notifikasi pengingat akan dikirim ke perangkat pegawai.')
                    ->visible(function (): bool {
                        /** @var \App\Models\User|null $user */
                        $user = auth()->user();

                        return $user?->hasAnyRole(['ajudan', 'super_admin', 'sekretaris', 'admin', 'kabid']) ?? false;
                    })
                    ->action(function (\App\Models\AgendaKegiatan $record): void {
                        $users = $record->disposisis()->with('user')->get()->pluck('user')->filter()->unique('id')->values();
                        if ($users->isEmpty()) {
                            \Filament\Notifications\Notification::make()
                                ->title('Belum ada pegawai yang ditunjuk pada agenda ini')
                                ->warning()
                                ->send();

                            return;
                        }
                        $tanggal = $record->tanggal?->format('d/m/Y') ?? '-';
                        $jam = $record->jam_mulai ? substr((string) $record->jam_mulai, 0, 5) : '';
                        $tempat = $record->tempat ? " di {$record->tempat}" : '';

                        \App\Services\PushNotificationService::sendToUsers(
                            $users,
                            "Pengingat Agenda: {$record->judul}",
                            "Jadwal: {$tanggal} {$jam}{$tempat}",
                            ['type' => 'agenda', 'id' => (string) $record->id, 'url' => '/mobile/agenda'],
                            'warning'
                        );

                        $record->update(['reminder_sent_at' => now()]);

                        \Filament\Notifications\Notification::make()
                            ->title('Pengingat agenda berhasil dikirim')
                            ->success()
                            ->send();
                    }),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
