<?php

namespace App\Filament\Resources\HibahSpjs\Tables;

use App\Models\HibahSpj;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class HibahSpjsTable
{
    protected static function canProcessStage(HibahSpj $record): bool
    {
        if (in_array($record->status, ['dicairkan', 'ditolak'], true)) {
            return false;
        }

        /** @var User|null $user */
        $user = Auth::user();
        if (! $user) {
            return false;
        }

        if ($user->hasAnyRole(['super_admin', 'superadmin', 'admin'])) {
            return true;
        }

        $penerima = $record->hibah?->penerimaHibah;
        $isBendahara = $user->id === $record->bendahara_user_id || $user->id === $penerima?->user_id;
        $isKetua = $user->id === $record->ketua_user_id || $user->id === $penerima?->ketua_user_id;

        return match ($record->status) {
            'draft', 'revisi_ketua', 'disetujui_ketua' => $isBendahara,
            'menunggu_persetujuan_ketua' => $isKetua,
            default => false,
        };
    }

    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nomor_spj')
                    ->label('No. SPJ Hibah')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('hibah.penerimaHibah.nama_lembaga')
                    ->label('Organisasi Penerima')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('nama_toko')
                    ->label('Toko / Rekanan')
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('tanggal_pengajuan')
                    ->label('Tanggal')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('total_nilai_rencana')
                    ->label('Nilai Belanja')
                    ->money('IDR', locale: 'id')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status SPJ')
                    ->badge()
                    ->color(fn (HibahSpj $r): string => $r->status_color)
                    ->formatStateUsing(fn (HibahSpj $r): string => $r->status_label)
                    ->description(fn (HibahSpj $r): ?string => in_array($r->status, ['revisi_ketua', 'ditolak'], true) && filled($r->catatan_ketua)
                        ? \Illuminate\Support\Str::limit("Catatan Ketua: {$r->catatan_ketua}", 80)
                        : null),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'draft' => 'Draft Nota Pesanan',
                        'menunggu_persetujuan_ketua' => 'Menunggu Persetujuan Ketua',
                        'revisi_ketua' => 'Perlu Revisi (Ketua)',
                        'disetujui_ketua' => 'Disetujui Ketua (Upload Syarat)',
                        'dicairkan' => 'Lunas / Dicairkan Bendahara',
                        'ditolak' => 'Ditolak Ketua',
                    ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActionsPosition(RecordActionsPosition::BeforeColumns)
            ->recordActions([
                Action::make('pratinjau_spj_hibah')
                    ->label('Cek & Cetak')
                    ->tooltip('Pratinjau & Cetak Nota Pesanan + Kwitansi SPJ Hibah')
                    ->icon('heroicon-o-document-magnifying-glass')
                    ->iconButton()
                    ->color('info')
                    ->visible(fn (HibahSpj $record): bool => $record->status !== 'ditolak' && ! static::canProcessStage($record))
                    ->modalHeading(fn (HibahSpj $record): string => "Pratinjau SPJ Hibah — {$record->nomor_spj}")
                    ->modalWidth(Width::SevenExtraLarge)
                    ->modalAutofocus(false)
                    ->modalContent(fn (HibahSpj $record) => view('filament.pages.preview-hibah-spj-modal', ['record' => $record]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup'),

                Action::make('proses_spj_hibah')
                    ->label(fn (HibahSpj $record): string => match ($record->status) {
                        'draft', 'revisi_ketua' => 'Ajukan ke Ketua',
                        'menunggu_persetujuan_ketua' => 'Persetujuan Ketua',
                        'disetujui_ketua' => 'Upload Syarat & Cairkan',
                        default => 'Proses',
                    })
                    ->icon(fn (HibahSpj $record): string => match ($record->status) {
                        'menunggu_persetujuan_ketua' => 'heroicon-o-check-badge',
                        'disetujui_ketua' => 'heroicon-o-banknotes',
                        default => 'heroicon-o-paper-airplane',
                    })
                    ->iconButton()
                    ->color('success')
                    ->visible(fn (HibahSpj $record): bool => static::canProcessStage($record))
                    ->modalHeading(fn (HibahSpj $record): string => match ($record->status) {
                        'draft', 'revisi_ketua' => "Ajukan Nota Pesanan ke Ketua — {$record->nomor_spj}",
                        'menunggu_persetujuan_ketua' => "Persetujuan Ketua Organisasi — {$record->nomor_spj}",
                        'disetujui_ketua' => "Upload Syarat & Pencairan Bendahara — {$record->nomor_spj}",
                        default => $record->nomor_spj,
                    })
                    ->modalWidth(Width::SevenExtraLarge)
                    ->modalAutofocus(false)
                    ->form(function (HibahSpj $record): array {
                        $leftFields = [];

                        if (in_array($record->status, ['draft', 'revisi_ketua'], true)) {
                            if ($record->status === 'revisi_ketua' && filled($record->catatan_ketua)) {
                                $leftFields[] = Section::make('Catatan Revisi Ketua Organisasi')
                                    ->description($record->catatan_ketua)
                                    ->icon('heroicon-o-exclamation-triangle')
                                    ->compact();
                            }

                            $leftFields[] = Section::make($record->status === 'revisi_ketua' ? 'Perbaikan & Ajukan Ulang ke Ketua' : 'Pengajuan Bendahara ke Ketua Organisasi')
                                ->schema([
                                    FileUpload::make('file_nota_penjual')
                                        ->label('Faktur / Nota Asli Toko (Opsional saat pengajuan)')
                                        ->disk('public')
                                        ->directory('hibah-spj/nota')
                                        ->default($record->file_nota_penjual)
                                        ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp'])
                                        ->maxSize(10240)
                                        ->visible(fn (): bool => $record->status === 'revisi_ketua' || filled($record->file_nota_penjual)),
                                    FileUpload::make('file_kwitansi')
                                        ->label('Kwitansi Bertandatangan (Opsional saat pengajuan)')
                                        ->disk('public')
                                        ->directory('hibah-spj/kwitansi')
                                        ->default($record->file_kwitansi)
                                        ->acceptedFileTypes([
                                            'application/pdf',
                                            'image/jpeg',
                                            'image/png',
                                            'image/webp',
                                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                            'application/vnd.ms-excel',
                                        ])
                                        ->maxSize(10240)
                                        ->visible(fn (): bool => $record->status === 'revisi_ketua' || filled($record->file_kwitansi)),
                                    FileUpload::make('file_dokumentasi_barang')
                                        ->label('Foto Dokumentasi Fisik Barang (Gambar Maks. 2 MB)')
                                        ->image()
                                        ->disk('public')
                                        ->directory('hibah-spj/foto')
                                        ->default($record->file_dokumentasi_barang)
                                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                                        ->maxSize(2048)
                                        ->visible(fn (): bool => $record->status === 'revisi_ketua' || filled($record->file_dokumentasi_barang)),
                                    Textarea::make('catatan_pengajuan')
                                        ->label('Catatan Pengajuan / Perbaikan untuk Ketua (Opsional)')
                                        ->rows(3),
                                ]);
                        } elseif ($record->status === 'menunggu_persetujuan_ketua') {
                            $leftFields[] = Section::make('Keputusan Ketua Organisasi')
                                ->schema([
                                    Radio::make('keputusan')
                                        ->label('Keputusan Ketua')
                                        ->options([
                                            'disetujui_ketua' => 'Setujui (Lanjut Upload Syarat & Pencairan Bendahara)',
                                            'revisi_ketua' => 'Kembalikan untuk Revisi Bendahara',
                                            'ditolak' => 'Tolak Pengajuan',
                                        ])
                                        ->default('disetujui_ketua')
                                        ->live()
                                        ->required(),
                                    Textarea::make('catatan_ketua')
                                        ->label('Catatan Ketua')
                                        ->placeholder('Wajib diisi apabila dikembalikan untuk revisi atau ditolak...')
                                        ->required(fn (Get $get): bool => $get('keputusan') !== 'disetujui_ketua')
                                        ->rows(3),
                                ]);
                        } elseif ($record->status === 'disetujui_ketua') {
                            $leftFields[] = Section::make('Upload Syarat & Pencairan Bendahara Organisasi')
                                ->schema([
                                    FileUpload::make('file_nota_penjual')
                                        ->label('Faktur / Nota Asli Toko (Wajib)')
                                        ->disk('public')
                                        ->directory('hibah-spj/nota')
                                        ->default($record->file_nota_penjual)
                                        ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp'])
                                        ->maxSize(10240)
                                        ->required(fn (): bool => empty($record->file_nota_penjual)),
                                    FileUpload::make('file_kwitansi')
                                        ->label('Kwitansi Bertandatangan (PDF / Gambar / Excel)')
                                        ->disk('public')
                                        ->directory('hibah-spj/kwitansi')
                                        ->default($record->file_kwitansi)
                                        ->acceptedFileTypes([
                                            'application/pdf',
                                            'image/jpeg',
                                            'image/png',
                                            'image/webp',
                                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                            'application/vnd.ms-excel',
                                        ])
                                        ->maxSize(10240),
                                    FileUpload::make('file_dokumentasi_barang')
                                        ->label('Foto Dokumentasi Fisik Barang (Gambar Maks. 2 MB)')
                                        ->image()
                                        ->disk('public')
                                        ->directory('hibah-spj/foto')
                                        ->default($record->file_dokumentasi_barang)
                                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                                        ->maxSize(2048),
                                    DatePicker::make('tanggal_dicairkan')
                                        ->label('Tanggal Pencairan / Bayar')
                                        ->displayFormat('d/m/Y')
                                        ->default($record->tanggal_dicairkan ?? now())
                                        ->required(),
                                    TextInput::make('nomor_bukti_kas')
                                        ->label('Nomor Bukti Kas Organisasi')
                                        ->default($record->nomor_bukti_kas)
                                        ->maxLength(100),
                                ]);
                        }

                        return [
                            Grid::make(12)->schema([
                                Group::make($leftFields)->columnSpan(['default' => 12, 'lg' => 5]),
                                Group::make([
                                    View::make('filament.pages.preview-hibah-spj-modal')
                                        ->viewData([
                                            'record' => $record,
                                            'isVerifikasiMode' => $record->status === 'menunggu_persetujuan_ketua',
                                        ]),
                                ])
                                ->extraAttributes(['wire:ignore' => true, 'style' => 'position: sticky; top: 0.5rem; z-index: 20; align-self: start;'])
                                    ->columnSpan(['default' => 12, 'lg' => 7]),
                            ]),
                        ];
                    })
                    ->action(function (HibahSpj $record, array $data): void {
                        if (in_array($record->status, ['draft', 'revisi_ketua'], true)) {
                            $record->update([
                                'status' => 'menunggu_persetujuan_ketua',
                                'file_nota_penjual' => $data['file_nota_penjual'] ?? $record->file_nota_penjual,
                                'file_kwitansi' => $data['file_kwitansi'] ?? $record->file_kwitansi,
                                'file_dokumentasi_barang' => $data['file_dokumentasi_barang'] ?? $record->file_dokumentasi_barang,
                                'catatan_ketua' => filled($data['catatan_pengajuan'] ?? null) ? $data['catatan_pengajuan'] : $record->catatan_ketua,
                            ]);
                            Notification::make()->title('SPJ Hibah diajukan ke Ketua Organisasi')->success()->send();
                            return;
                        }

                        if ($record->status === 'menunggu_persetujuan_ketua') {
                            $keputusan = (string) ($data['keputusan'] ?? 'disetujui_ketua');
                            $catatanKetua = $data['catatan_ketua'] ?? null;
                            $record->update([
                                'status' => $keputusan,
                                'ketua_user_id' => $record->ketua_user_id ?: Auth::id(),
                                'catatan_ketua' => $catatanKetua,
                                'tanggal_persetujuan_ketua' => $keputusan === 'disetujui_ketua' ? now() : null,
                            ]);

                            if (in_array($keputusan, ['revisi_ketua', 'ditolak'], true)) {
                                $penerimaUser = $record->bendahara ?? $record->hibah?->penerimaHibah?->user;
                                if ($penerimaUser) {
                                    Notification::make()
                                        ->title("SPJ Hibah {$record->nomor_spj} " . ($keputusan === 'ditolak' ? 'Ditolak' : 'Dikembalikan'))
                                        ->body($catatanKetua ?: 'Silakan periksa catatan Ketua Organisasi.')
                                        ->warning()
                                        ->sendToDatabase($penerimaUser);
                                }
                            }

                            Notification::make()->title('Keputusan Ketua Organisasi disimpan')->success()->send();
                            return;
                        }

                        if ($record->status === 'disetujui_ketua') {
                            $record->update([
                                'status' => 'dicairkan',
                                'file_nota_penjual' => $data['file_nota_penjual'] ?? $record->file_nota_penjual,
                                'file_kwitansi' => $data['file_kwitansi'] ?? $record->file_kwitansi,
                                'file_dokumentasi_barang' => $data['file_dokumentasi_barang'] ?? $record->file_dokumentasi_barang,
                                'tanggal_dicairkan' => $data['tanggal_dicairkan'] ?? now()->toDateString(),
                                'nomor_bukti_kas' => $data['nomor_bukti_kas'] ?? null,
                            ]);
                            Notification::make()->title('Syarat tersimpan & SPJ Hibah dicairkan Bendahara')->success()->send();
                        }
                    }),

                EditAction::make()
                    ->iconButton()
                    ->visible(fn (HibahSpj $record): bool => in_array($record->status, ['draft', 'revisi_ketua'], true)),

                DeleteAction::make()
                    ->iconButton()
                    ->visible(fn (HibahSpj $record): bool => $record->status === 'draft'),
            ]);
    }
}
