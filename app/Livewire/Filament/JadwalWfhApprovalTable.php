<?php

namespace App\Livewire\Filament;

use App\Filament\Pages\JadwalWfhPage;
use App\Models\JadwalWfhApproval;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;

class JadwalWfhApprovalTable extends Component implements HasActions, HasSchemas, HasTable
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    public function table(Table $table): Table
    {
        return $table
            ->query(
                fn (): Builder => JadwalWfhApproval::query()
                    ->with(['pengaju:id,name', 'penyetuju:id,name'])
                    ->latest('tanggal_jumat')
            )
            ->columns([
                TextColumn::make('tanggal_jumat')
                    ->label('Tanggal Jumat')
                    ->date('d/m/Y')
                    ->sortable()
                    ->description(fn (JadwalWfhApproval $record): string => 'Minggu ke-' . $record->minggu_ke),
                TextColumn::make('wfh_group')
                    ->label('Grup WFH')
                    ->badge()
                    ->color(fn (string $state): string => strtoupper($state) === 'A' ? 'info' : 'warning')
                    ->formatStateUsing(fn (string $state): string => 'Grup ' . strtoupper($state)),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'disetujui' => 'success',
                        'ditolak' => 'danger',
                        default => 'warning',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'disetujui' => 'Disetujui',
                        'ditolak' => 'Ditolak',
                        default => 'Menunggu Persetujuan',
                    }),
                TextColumn::make('pengaju.name')
                    ->label('Diajukan Oleh')
                    ->placeholder('-')
                    ->searchable()
                    ->description(fn (JadwalWfhApproval $record): string => $record->created_at?->format('d/m/Y H:i') ?? '-'),
                TextColumn::make('penyetuju.name')
                    ->label('Diproses Oleh')
                    ->placeholder('-')
                    ->description(fn (JadwalWfhApproval $record): string => $record->disetujui_at?->format('d/m/Y H:i') ?? '-'),
                TextColumn::make('catatan')
                    ->label('Catatan Kadis')
                    ->placeholder('-')
                    ->wrap()
                    ->limit(80)
                    ->tooltip(fn (?string $state): ?string => $state),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status Pengajuan')
                    ->options([
                        'menunggu' => 'Menunggu Persetujuan',
                        'disetujui' => 'Disetujui',
                        'ditolak' => 'Ditolak',
                    ]),
            ])
            ->headerActions([
                Action::make('ajukan_manual')
                    ->label('Buat Pengajuan Manual')
                    ->icon('heroicon-o-plus-circle')
                    ->color('primary')
                    ->schema([
                        DatePicker::make('tanggal_jumat')
                            ->label('Tanggal Jumat')
                            ->displayFormat('d/m/Y')
                            ->default(fn (): string => JadwalWfhPage::getActiveFridayInfo()['tanggal_date'])
                            ->required(),
                        Select::make('minggu_ke')
                            ->label('Minggu Ke')
                            ->options([
                                2 => 'Minggu ke-2',
                                3 => 'Minggu ke-3',
                            ])
                            ->default(fn (): int => JadwalWfhPage::getActiveFridayInfo()['minggu_ke'])
                            ->required(),
                        Select::make('wfh_group')
                            ->label('Grup yang WFH')
                            ->options([
                                'A' => 'Grup A',
                                'B' => 'Grup B',
                            ])
                            ->default(fn (): string => JadwalWfhPage::getActiveFridayInfo()['wfh_group'])
                            ->required(),
                    ])
                    ->action(function (array $data): void {
                        $approval = JadwalWfhPage::submitForApproval(
                            tanggalJumat: (string) $data['tanggal_jumat'],
                            mingguKe: (int) $data['minggu_ke'],
                            wfhGroup: (string) $data['wfh_group'],
                        );

                        $this->flushCachedTableRecords();

                        Notification::make()
                            ->title($approval->status === 'disetujui'
                                ? 'Jadwal tanggal tersebut sudah disetujui sebelumnya'
                                : 'Pengajuan Jadwal WFH dikirim ke Kepala Dinas')
                            ->status($approval->status === 'disetujui' ? 'warning' : 'success')
                            ->send();
                    }),
            ])
            ->recordActions([
                Action::make('ajukan_ulang')
                    ->label('Ajukan Ulang')
                    ->icon('heroicon-m-arrow-path')
                    ->color('warning')
                    ->visible(fn (JadwalWfhApproval $record): bool => $record->status === 'ditolak')
                    ->requiresConfirmation()
                    ->modalHeading('Ajukan Ulang Persetujuan Jadwal WFH')
                    ->modalDescription('Status pengajuan akan direset ke Menunggu Persetujuan dan notifikasi akan dikirim ulang ke Kepala Dinas.')
                    ->action(function (JadwalWfhApproval $record): void {
                        $record->update([
                            'status' => 'menunggu',
                            'diajukan_oleh' => auth()->id(),
                            'disetujui_oleh' => null,
                            'disetujui_at' => null,
                            'catatan' => null,
                        ]);

                        JadwalWfhPage::notifyKadis($record->fresh());
                        $this->flushCachedTableRecords();

                        Notification::make()
                            ->title('Pengajuan ulang dikirim ke Kepala Dinas')
                            ->success()
                            ->send();
                    }),
                Action::make('hapus')
                    ->label('Hapus')
                    ->icon('heroicon-m-trash')
                    ->color('danger')
                    ->visible(fn (JadwalWfhApproval $record): bool => $record->status !== 'disetujui')
                    ->requiresConfirmation()
                    ->action(function (JadwalWfhApproval $record): void {
                        $record->delete();
                        $this->flushCachedTableRecords();

                        Notification::make()
                            ->title('Data pengajuan dihapus')
                            ->success()
                            ->send();
                    }),
            ])
            ->emptyStateHeading('Belum ada pengajuan jadwal WFH')
            ->emptyStateDescription('Klik "Ajukan Persetujuan Kadis" atau "Buat Pengajuan Manual" untuk mengirim jadwal WFH ke Kepala Dinas.');
    }

    public function render(): View
    {
        return view('livewire.filament.jadwal-wfh-approval-table');
    }
}
