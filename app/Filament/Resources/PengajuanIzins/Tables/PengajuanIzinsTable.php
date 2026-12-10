<?php

namespace App\Filament\Resources\PengajuanIzins\Tables;

use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class PengajuanIzinsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')
                    ->label('Nama Pegawai')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('jenisIzin.nama')
                    ->label('Tipe')
                    ->badge()
                    ->color(fn ($record) => match ($record->jenisIzin?->kategori) {
                        'cuti' => 'warning',
                        'sakit' => 'danger',
                        'wfh' => 'info',
                        default => 'primary',
                    })
                    ->searchable(),

                TextColumn::make('tanggal_mulai')
                    ->label('Mulai')
                    ->date('d/m/Y')
                    ->sortable(),

                TextColumn::make('tanggal_selesai')
                    ->label('Sampai')
                    ->date('d/m/Y')
                    ->sortable(),

                TextColumn::make('jumlah_hari')
                    ->label('Durasi')
                    ->suffix(' hari')
                    ->sortable(),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'disetujui' => 'success',
                        'tidak_disetujui', 'ditolak', 'dibatalkan' => 'danger',
                        'perubahan', 'ditangguhkan' => 'info',
                        default => 'warning',
                    })
                    ->formatStateUsing(fn ($state) => \App\Services\CutiWorkflowService::STATUS_LABELS[$state] ?? ucfirst((string) $state))
                    ->sortable(),

                TextColumn::make('approver.name')
                    ->label('PyBMC / Verifikator')
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(\App\Services\CutiWorkflowService::STATUS_LABELS),

                SelectFilter::make('jenis_izin_id')
                    ->label('Tipe Izin')
                    ->relationship('jenisIzin', 'nama'),
            ])
            ->recordActions([
                Action::make('berikan_pertimbangan')
                    ->label('Berikan Pertimbangan')
                    ->icon('heroicon-o-clipboard-document-check')
                    ->color('warning')
                    ->visible(function ($record): bool {
                        /** @var \App\Models\User|null $user */
                        $user = Auth::user();

                        return $user !== null && \App\Services\CutiWorkflowService::canProvidePertimbangan($user, $record);
                    })
                    ->form([
                        \Filament\Forms\Components\Select::make('pilihan')
                            ->label('Pertimbangan Atasan Langsung (Bagian VII)')
                            ->options(\App\Services\CutiWorkflowService::PILIHAN_PERTIMBANGAN)
                            ->default('disetujui')
                            ->required()
                            ->live(),
                        \Filament\Forms\Components\Textarea::make('alasan')
                            ->label('Alasan / Catatan')
                            ->required(fn (\Filament\Schemas\Components\Utilities\Get $get): bool => $get('pilihan') !== 'disetujui')
                            ->placeholder('Wajib diisi jika Perubahan, Ditangguhkan, atau Tidak Disetujui...'),
                    ])
                    ->action(function ($record, array $data): void {
                        /** @var \App\Models\User $user */
                        $user = Auth::user();
                        \App\Services\CutiWorkflowService::berikanPertimbanganAtasan(
                            $record,
                            $user,
                            (string) $data['pilihan'],
                            $data['alasan'] ?? null
                        );

                        Notification::make()
                            ->title('Pertimbangan Atasan Disimpan')
                            ->body('Pengajuan diteruskan ke PyBMC untuk keputusan final.')
                            ->success()
                            ->send();
                    }),

                Action::make('keputusan_pybmc')
                    ->label('Keputusan PyBMC')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->visible(function ($record): bool {
                        /** @var \App\Models\User|null $user */
                        $user = Auth::user();

                        return $user !== null && \App\Services\CutiWorkflowService::canProvideKeputusanPybmc($user, $record);
                    })
                    ->form([
                        \Filament\Forms\Components\Select::make('pilihan')
                            ->label('Keputusan Final PyBMC (Bagian VIII)')
                            ->options(\App\Services\CutiWorkflowService::PILIHAN_PERTIMBANGAN)
                            ->default('disetujui')
                            ->required()
                            ->live(),
                        \Filament\Forms\Components\Textarea::make('alasan')
                            ->label('Alasan / Catatan PyBMC')
                            ->required(fn (\Filament\Schemas\Components\Utilities\Get $get): bool => $get('pilihan') !== 'disetujui')
                            ->placeholder('Wajib diisi jika Perubahan, Ditangguhkan, atau Tidak Disetujui...'),
                    ])
                    ->action(function ($record, array $data): void {
                        /** @var \App\Models\User $user */
                        $user = Auth::user();
                        \App\Services\CutiWorkflowService::berikanKeputusanPybmc(
                            $record,
                            $user,
                            (string) $data['pilihan'],
                            $data['alasan'] ?? null
                        );

                        Notification::make()
                            ->title('Keputusan PyBMC Ditetapkan')
                            ->body('Status pengajuan dan saldo cuti telah diperbarui sesuai keputusan PyBMC.')
                            ->success()
                            ->send();
                    }),

                Action::make('cetak_pdf')
                    ->label('Preview & Cetak PDF')
                    ->icon('heroicon-o-eye')
                    ->color('info')
                    ->modalHeading(fn ($record): string => ($record->jenisIzin?->kategori === 'cuti' ? 'Preview Surat Cuti — ' : 'Preview Surat Izin — ') . ($record->user?->name ?? 'Pegawai'))
                    ->modalWidth(Width::FourExtraLarge)
                    ->modalContent(fn ($record): \Illuminate\Support\HtmlString => new \Illuminate\Support\HtmlString(
                        '<iframe src="' . route('pengajuan-izin.cetak-pdf', ['pengajuanIzin' => $record, 'preview' => 1]) . '" class="w-full rounded-lg border border-gray-200 dark:border-gray-700 bg-white" style="height: 75vh;"></iframe>'
                    ))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->extraModalFooterActions([
                        Action::make('setujui_preview')
                            ->label('Setujui')
                            ->icon('heroicon-o-check-circle')
                            ->color('success')
                            ->visible(fn ($record): bool => $record->status === 'menunggu')
                            ->requiresConfirmation()
                            ->modalHeading('Setujui Pengajuan Cuti?')
                            ->action(function ($record): void {
                                $record->update([
                                    'status' => 'disetujui',
                                    'disetujui_oleh' => Auth::id(),
                                ]);

                                $record->sinkronkanKeAbsensiHarian();

                                if ($record->user) {
                                    Notification::make()
                                        ->title('Pengajuan Cuti Disetujui')
                                        ->body("Pengajuan {$record->jenisIzin?->nama} Anda telah disetujui.")
                                        ->success()
                                        ->sendToDatabase($record->user);
                                }

                                Notification::make()
                                    ->title('Pengajuan Cuti Disetujui')
                                    ->success()
                                    ->send();
                            }),
                        Action::make('tolak_preview')
                            ->label('Tolak')
                            ->icon('heroicon-o-x-circle')
                            ->color('danger')
                            ->visible(fn ($record): bool => $record->status === 'menunggu')
                            ->requiresConfirmation()
                            ->modalHeading('Tolak Pengajuan Cuti?')
                            ->form([
                                \Filament\Forms\Components\Textarea::make('catatan_atasan')
                                    ->label('Alasan Penolakan')
                                    ->required(),
                            ])
                            ->action(function ($record, array $data): void {
                                $record->update([
                                    'status' => 'ditolak',
                                    'disetujui_oleh' => Auth::id(),
                                    'catatan_atasan' => $data['catatan_atasan'] ?? null,
                                ]);

                                if ($record->user) {
                                    Notification::make()
                                        ->title('Pengajuan Cuti Ditolak')
                                        ->body("Pengajuan {$record->jenisIzin?->nama} Anda ditolak. Catatan: {$data['catatan_atasan']}")
                                        ->danger()
                                        ->sendToDatabase($record->user);
                                }

                                Notification::make()
                                    ->title('Pengajuan Cuti Ditolak')
                                    ->danger()
                                    ->send();
                            }),
                        Action::make('download_pdf')
                            ->label('Buka Tab Baru / Download')
                            ->icon('heroicon-o-arrow-down-tray')
                            ->color('primary')
                            ->url(fn ($record): string => route('pengajuan-izin.cetak-pdf', $record))
                            ->openUrlInNewTab(),
                    ]),

                EditAction::make()
                    ->visible(fn ($record) => $record->status === 'menunggu' && $record->jenisIzin?->kategori !== 'cuti'),

                DeleteAction::make()
                    ->visible(function ($record): bool {
                        /** @var \App\Models\User|null $user */
                        $user = Auth::user();
                        if ($user?->hasAnyRole(['super_admin', 'superadmin', 'admin'])) {
                            return true;
                        }

                        return $record->status === 'menunggu' && $record->jenisIzin?->kategori !== 'cuti';
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->action(function (\Illuminate\Database\Eloquent\Collection $records) {
                            /** @var \App\Models\User|null $user */
                            $user = Auth::user();
                            if ($user?->hasAnyRole(['super_admin', 'superadmin', 'admin'])) {
                                $records->each->delete();

                                return;
                            }

                            $records->filter(fn ($r) => $r->status === 'menunggu')->each->delete();
                        }),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
