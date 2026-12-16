<?php

declare(strict_types=1);

namespace App\Filament\Resources\DinasLuars;

use App\Filament\Resources\DinasLuars\Pages\ListDinasLuars;
use App\Models\DinasLuar;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class DinasLuarResource extends Resource
{
    protected static ?string $model = DinasLuar::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Absensi';

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static ?string $modelLabel = 'Dinas Luar';

    protected static ?string $pluralModelLabel = 'Dinas Luar';

    public static function canViewAny(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return DinasLuar::canViewAll($user);
    }

    public static function canCreate(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return DinasLuar::canVerify($user);
    }

    public static function canEdit(\Illuminate\Database\Eloquent\Model $record): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return DinasLuar::canVerify($user);
    }

    public static function canDelete(\Illuminate\Database\Eloquent\Model $record): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return DinasLuar::canVerify($user);
    }

    public static function getNavigationBadge(): ?string
    {
        $count = DinasLuar::where('status', 'menunggu')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
            Section::make('Data Dinas Luar & Surat Tugas')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Select::make('pegawai_ids')
                        ->label('Pegawai yang Berangkat')
                        ->multiple()
                        ->searchable()
                        ->options(fn () => User::query()
                            ->bukanSuperAdmin()
                            ->where('aktif', true)
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all())
                        ->required()
                        ->columnSpanFull(),
                    TextInput::make('tujuan')
                        ->label('Tujuan Dinas Luar')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('kegiatan')
                        ->label('Kegiatan / Keperluan')
                        ->maxLength(255),
                    DatePicker::make('tanggal_mulai')
                        ->label('Tanggal Mulai')
                        ->displayFormat('d/m/Y')
                        ->required(),
                    DatePicker::make('tanggal_selesai')
                        ->label('Tanggal Selesai')
                        ->displayFormat('d/m/Y')
                        ->required(),
                    TextInput::make('nomor_surat_tugas')
                        ->label('Nomor Surat Tugas')
                        ->maxLength(120),
                    FileUpload::make('file_surat_tugas')
                        ->label('File Surat Tugas')
                        ->disk('public')
                        ->directory('dinas-luar/surat-tugas')
                        ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                        ->maxSize(5120)
                        ->openable()
                        ->downloadable()
                        ->required(),
                    Textarea::make('laporan_hasil')
                        ->label('Laporan Hasil Perjalanan Dinas')
                        ->placeholder("1. ...\n2. ...")
                        ->rows(4)
                        ->columnSpanFull(),
                    FileUpload::make('foto_kegiatan')
                        ->label('Foto-foto Kegiatan (Maks. 5 Foto)')
                        ->multiple()
                        ->maxFiles(5)
                        ->panelLayout('grid')
                        ->image()
                        ->imageResizeMode('contain')
                        ->imageResizeTargetWidth('1280')
                        ->imageResizeTargetHeight('1280')
                        ->openable()
                        ->downloadable()
                        ->disk('public')
                        ->directory('dinas-luar/foto-kegiatan')
                        ->columnSpanFull(),
                    Textarea::make('keterangan')
                        ->label('Catatan Tambahan')
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['creator', 'verifier'])->latest('tanggal_mulai'))
            ->columns([
                TextColumn::make('tanggal_mulai')
                    ->label('Tanggal')
                    ->date('d/m/Y')
                    ->description(fn (DinasLuar $record): string => $record->tanggal_selesai && $record->tanggal_selesai->ne($record->tanggal_mulai)
                        ? 's/d ' . $record->tanggal_selesai->format('d/m/Y')
                        : '1 Hari')
                    ->sortable(),
                TextColumn::make('tujuan')
                    ->label('Tujuan')
                    ->searchable()
                    ->description(fn (DinasLuar $record): ?string => $record->kegiatan)
                    ->wrap(),
                TextColumn::make('pegawai_ids')
                    ->label('Pegawai Berangkat')
                    ->state(function (DinasLuar $record): string {
                        $ids = array_map('intval', $record->pegawai_ids ?? []);
                        if (empty($ids)) {
                            return '-';
                        }

                        return User::whereIn('id', $ids)->orderBy('name')->pluck('name')->implode(', ');
                    })
                    ->wrap(),
                TextColumn::make('laporan_hasil')
                    ->label('Laporan Hasil')
                    ->limit(80)
                    ->wrap()
                    ->toggleable(),
                TextColumn::make('creator.name')
                    ->label('Ditambahkan Oleh')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'disetujui' => 'Diverifikasi',
                        'ditolak' => 'Ditolak',
                        default => 'Menunggu',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'disetujui' => 'success',
                        'ditolak' => 'danger',
                        default => 'warning',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'menunggu' => 'Menunggu Verifikasi',
                        'disetujui' => 'Diverifikasi',
                        'ditolak' => 'Ditolak',
                    ]),
            ])
            ->recordActions([
                Action::make('lihat_surat')
                    ->label('Surat Tugas')
                    ->icon('heroicon-o-document-text')
                    ->color('info')
                    ->url(fn (DinasLuar $record): string => asset('storage/' . $record->file_surat_tugas), true),
                Action::make('verifikasi')
                    ->label('Verifikasi')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Verifikasi Dinas Luar')
                    ->modalDescription('Jadwal absensi pegawai yang tercantum akan otomatis tercatat sebagai Dinas Luar.')
                    ->visible(function (DinasLuar $record): bool {
                        /** @var User|null $user */
                        $user = Auth::user();

                        return $record->status === 'menunggu' && DinasLuar::canVerify($user);
                    })
                    ->action(function (DinasLuar $record): void {
                        /** @var User|null $user */
                        $user = Auth::user();
                        if ($user) {
                            $record->verifikasi($user, true);
                            Notification::make()->title('Dinas Luar diverifikasi')->success()->send();
                        }
                    }),
                Action::make('tolak')
                    ->label('Tolak')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(function (DinasLuar $record): bool {
                        /** @var User|null $user */
                        $user = Auth::user();

                        return $record->status === 'menunggu' && DinasLuar::canVerify($user);
                    })
                    ->schema([
                        Textarea::make('catatan_verifikasi')
                            ->label('Alasan Penolakan')
                            ->required()
                            ->maxLength(500),
                    ])
                    ->action(function (DinasLuar $record, array $data): void {
                        /** @var User|null $user */
                        $user = Auth::user();
                        if ($user) {
                            $record->verifikasi($user, false, $data['catatan_verifikasi'] ?? null);
                            Notification::make()->title('Dinas Luar ditolak')->warning()->send();
                        }
                    }),
                EditAction::make()
                    ->modalWidth('4xl'),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDinasLuars::route('/'),
        ];
    }
}
