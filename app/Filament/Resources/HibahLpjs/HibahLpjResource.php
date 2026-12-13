<?php

namespace App\Filament\Resources\HibahLpjs;

use App\Filament\Resources\HibahLpjs\Pages\CreateHibahLpj;
use App\Filament\Resources\HibahLpjs\Pages\EditHibahLpj;
use App\Filament\Resources\HibahLpjs\Pages\ListHibahLpjs;
use App\Models\Hibah;
use App\Models\HibahLpj;
use App\Models\HibahPemeriksaanLpj;
use App\Models\HibahRincian;
use App\Models\HibahRiwayatStatus;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class HibahLpjResource extends Resource
{
    protected static ?string $model = HibahLpj::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|\UnitEnum|null $navigationGroup = 'Hibah';

    protected static ?string $navigationLabel = 'LPJ Hibah';

    protected static ?string $modelLabel = 'LPJ Hibah';

    protected static ?int $navigationSort = 4;

    public static function canAccess(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user !== null && $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_keuangan', 'pa', 'kabid', 'penerima_hibah']);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['hibah.penerimaHibah:id,nama_lembaga,user_id,ketua_user_id', 'pencairan:id,termin_ke,jumlah']);

        /** @var User|null $user */
        $user = Auth::user();
        if ($user && $user->hasRole('penerima_hibah') && ! $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'pa'])) {
            $query->whereHas('hibah.penerimaHibah', fn (Builder $q): Builder => $q->where(fn (Builder $sub): Builder => $sub->where('user_id', $user->id)->orWhere('ketua_user_id', $user->id)));
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi LPJ Hibah')
                ->columns(2)
                ->schema([
                    Select::make('hibah_id')
                        ->label('Hibah')
                        ->options(function (): array {
                            /** @var User|null $user */
                            $user = Auth::user();
                            $q = Hibah::query()->whereIn('status', ['berjalan', 'lpj']);
                            if ($user && $user->hasRole('penerima_hibah') && ! $user->hasAnyRole(['super_admin', 'superadmin', 'admin'])) {
                                $q->whereHas('penerimaHibah', fn (Builder $sub): Builder => $sub->where(fn (Builder $s): Builder => $s->where('user_id', $user->id)->orWhere('ketua_user_id', $user->id)));
                            }

                            return $q->pluck('judul_usulan', 'id')->all();
                        })
                        ->live()
                        ->required(),
                    TextInput::make('periode')
                        ->label('Periode / Termin')
                        ->placeholder('Contoh: Termin 1 / Triwulan I'),
                    TextInput::make('tahun_anggaran')
                        ->label('Tahun Anggaran')
                        ->numeric()
                        ->default(now('Asia/Jakarta')->year)
                        ->required(),
                    Checkbox::make('is_lpj_akhir')
                        ->label('LPJ Akhir Tahun (Batas 10 Januari)'),
                    FileUpload::make('file_sptjm')
                        ->label('File SPTJM (Wajib Sebelum Disampaikan)')
                        ->directory('hibah/sptjm')
                        ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp'])
                        ->maxSize(5120),
                    TextInput::make('ttd_ketua_penerima')
                        ->label('Nama Ketua Penerima'),
                    TextInput::make('ttd_bendahara_penerima')
                        ->label('Nama Bendahara Penerima'),
                    DatePicker::make('tanggal_ditandatangani')
                        ->label('Tanggal Ditandatangani')
                        ->displayFormat('d/m/Y'),
                ]),

            Section::make('Rincian Pengeluaran LPJ (Wajib Menempel Baris DPA)')
                ->schema([
                    Repeater::make('details')
                        ->relationship('details')
                        ->label('Detail Belanja & Bukti')
                        ->addActionLabel('Tambah Baris LPJ')
                        ->columns(3)
                        ->schema([
                            Select::make('hibah_rincian_id')
                                ->label('Item DPA Organisasi')
                                ->options(function (Get $get): array {
                                    $hibahId = $get('../../hibah_id');
                                    if (! $hibahId) {
                                        return [];
                                    }

                                    return HibahRincian::query()
                                        ->whereHas('hibahKegiatan', fn (Builder $q): Builder => $q->where('hibah_id', $hibahId))
                                        ->pluck('uraian', 'id')
                                        ->all();
                                })
                                ->live()
                                ->afterStateUpdated(function ($state, Set $set): void {
                                    if ($state && ($r = HibahRincian::find($state))) {
                                        $set('nama_item_belanja', $r->uraian);
                                        $set('satuan', $r->satuan);
                                        $set('kuantitas', (float) $r->volume);
                                        $set('harga_satuan', (float) $r->harga_satuan);
                                    }
                                })
                                ->required(),
                            TextInput::make('nama_item_belanja')->label('Nama Item')->required(),
                            TextInput::make('satuan')->label('Satuan')->required(),
                            TextInput::make('kuantitas_realisasi')->label('Vol Realisasi')->numeric()->required(),
                            TextInput::make('harga_realisasi')->label('Harga Realisasi (Rp)')->numeric()->required(),
                            TextInput::make('nomor_bukti')->label('Nomor Bukti / Kuitansi')->required(),
                            FileUpload::make('file_bukti')
                                ->label('File Bukti (Wajib)')
                                ->directory('hibah/bukti')
                                ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp'])
                                ->maxSize(5120)
                                ->required()
                                ->columnSpanFull(),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nomor_lpj')->label('Nomor LPJ')->searchable()->sortable(),
                TextColumn::make('hibah.penerimaHibah.nama_lembaga')->label('Penerima')->searchable(),
                TextColumn::make('periode')->label('Periode')->placeholder('-'),
                TextColumn::make('total_nilai_realisasi')->label('Total Realisasi')->money('IDR', locale: 'id'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'diterima', 'selesai' => 'success',
                        'disampaikan', 'diperiksa' => 'warning',
                        'perlu_perbaikan' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->recordActions([
                EditAction::make()
                    ->visible(fn (HibahLpj $r): bool => in_array($r->status, ['disusun', 'perlu_perbaikan'], true)),

                Action::make('sampaikan')
                    ->label('Sampaikan')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('warning')
                    ->visible(fn (HibahLpj $r): bool => in_array($r->status, ['disusun', 'perlu_perbaikan'], true))
                    ->requiresConfirmation()
                    ->action(function (HibahLpj $record): void {
                        if (empty($record->file_sptjm)) {
                            Notification::make()->title('File SPTJM wajib diunggah sebelum menyampaikan LPJ')->danger()->send();

                            return;
                        }
                        if ($record->details()->count() === 0) {
                            Notification::make()->title('Minimal harus ada 1 rincian belanja dengan bukti')->danger()->send();

                            return;
                        }

                        $prev = $record->status;
                        $record->update(['status' => 'disampaikan', 'tanggal_disampaikan' => now()]);
                        HibahRiwayatStatus::create([
                            'entitas' => 'lpj_hibah',
                            'entitas_id' => $record->id,
                            'status_sebelumnya' => $prev,
                            'status_berikutnya' => 'disampaikan',
                            'user_id' => Auth::id(),
                            'peran_saat_tindakan' => 'penerima_hibah',
                        ]);
                        Notification::make()->title('LPJ disampaikan ke Dinas untuk pemeriksaan')->success()->send();
                    }),

                Action::make('periksa_lpj')
                    ->label('Periksa LPJ')
                    ->icon('heroicon-o-clipboard-document-check')
                    ->color('info')
                    ->visible(function (HibahLpj $r): bool {
                        /** @var User|null $user */
                        $user = Auth::user();

                        return $user !== null
                            && $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'kabid', 'admin_keuangan'])
                            && in_array($r->status, ['disampaikan', 'diperiksa'], true);
                    })
                    ->schema([
                        Select::make('hasil')
                            ->label('Hasil Pemeriksaan')
                            ->options([
                                'diterima' => 'Diterima',
                                'perlu_perbaikan' => 'Perlu Perbaikan',
                            ])
                            ->required(),
                        Textarea::make('catatan')->label('Catatan Pemeriksaan'),
                    ])
                    ->action(function (HibahLpj $record, array $data): void {
                        HibahPemeriksaanLpj::create([
                            'hibah_lpj_id' => $record->id,
                            'user_id' => Auth::id(),
                            'hasil' => $data['hasil'],
                            'catatan' => $data['catatan'] ?? null,
                        ]);

                        $prev = $record->status;
                        $record->update([
                            'status' => $data['hasil'],
                            'catatan_perbaikan' => $data['hasil'] === 'perlu_perbaikan' ? ($data['catatan'] ?? null) : null,
                        ]);
                        HibahRiwayatStatus::create([
                            'entitas' => 'lpj_hibah',
                            'entitas_id' => $record->id,
                            'status_sebelumnya' => $prev,
                            'status_berikutnya' => $data['hasil'],
                            'user_id' => Auth::id(),
                            'peran_saat_tindakan' => 'pemeriksa_dinas',
                            'catatan' => $data['catatan'] ?? null,
                        ]);
                        Notification::make()->title('Pemeriksaan LPJ disimpan')->success()->send();
                    }),

                Action::make('cetak_lpj')
                    ->label('Cetak LPJ')
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->url(fn (HibahLpj $r): string => route('cetak.hibah-lpj', $r), shouldOpenInNewTab: true),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHibahLpjs::route('/'),
            'create' => CreateHibahLpj::route('/create'),
            'edit' => EditHibahLpj::route('/{record}/edit'),
        ];
    }
}
