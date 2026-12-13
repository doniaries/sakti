<?php

namespace App\Filament\Resources\Hibahs;

use App\Filament\Resources\Hibahs\Pages\CreateHibah;
use App\Filament\Resources\Hibahs\Pages\EditHibah;
use App\Filament\Resources\Hibahs\Pages\ListHibahs;
use App\Models\Hibah;
use App\Models\HibahPencairan;
use App\Models\HibahRincian;
use App\Models\HibahRiwayatStatus;
use App\Models\MasterBarang;
use App\Models\PenerimaHibah;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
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

class HibahResource extends Resource
{
    protected static ?string $model = Hibah::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|\UnitEnum|null $navigationGroup = 'Hibah';

    protected static ?string $navigationLabel = 'Usulan & DPA Hibah';

    protected static ?string $modelLabel = 'Hibah';

    protected static ?int $navigationSort = 2;

    public static function canAccess(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user !== null && $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_keuangan', 'pa', 'kabid', 'penerima_hibah']);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['penerimaHibah:id,nama_lembaga,user_id,ketua_user_id', 'bidang:id,nama']);

        /** @var User|null $user */
        $user = Auth::user();
        if ($user && $user->hasRole('penerima_hibah') && ! $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'pa'])) {
            $query->whereHas('penerimaHibah', fn (Builder $q): Builder => $q->where(fn (Builder $sub): Builder => $sub->where('user_id', $user->id)->orWhere('ketua_user_id', $user->id)));
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Usulan Hibah')
                ->columns(2)
                ->schema([
                    Select::make('penerima_hibah_id')
                        ->label('Lembaga Penerima Hibah')
                        ->options(function (): array {
                            /** @var User|null $user */
                            $user = Auth::user();
                            $q = PenerimaHibah::query()->where('aktif', true);
                            if ($user && $user->hasRole('penerima_hibah') && ! $user->hasAnyRole(['super_admin', 'superadmin', 'admin'])) {
                                $q->where(fn (Builder $sub): Builder => $sub->where('user_id', $user->id)->orWhere('ketua_user_id', $user->id));
                            }

                            return $q->pluck('nama_lembaga', 'id')->all();
                        })
                        ->searchable()
                        ->required(),
                    Select::make('bidang_id')
                        ->label('Bidang Teknis Pengampu')
                        ->relationship('bidang', 'nama')
                        ->searchable()
                        ->preload()
                        ->required(),
                    TextInput::make('tahun_anggaran')
                        ->label('Tahun Anggaran')
                        ->numeric()
                        ->default(now('Asia/Jakarta')->year)
                        ->required(),
                    TextInput::make('nomor_dpa_organisasi')
                        ->label('Nomor DPA Organisasi')
                        ->disabled()
                        ->dehydrated(false)
                        ->placeholder('Otomatis saat diajukan'),
                    TextInput::make('judul_usulan')
                        ->label('Judul Usulan Hibah')
                        ->required()
                        ->columnSpanFull(),
                    Textarea::make('latar_belakang')
                        ->label('Latar Belakang & Tujuan')
                        ->columnSpanFull(),
                ]),

            Section::make('DPA Organisasi — Kegiatan & Rincian Belanja')
                ->schema([
                    Repeater::make('kegiatans')
                        ->relationship('kegiatans')
                        ->label('Daftar Kegiatan')
                        ->addActionLabel('Tambah Kegiatan')
                        ->schema([
                            TextInput::make('nama_kegiatan')
                                ->label('Nama Kegiatan')
                                ->required(),
                            TextInput::make('output_kegiatan')
                                ->label('Output / Target'),
                            TextInput::make('waktu_pelaksanaan')
                                ->label('Waktu Pelaksanaan'),
                            TextInput::make('lokasi')
                                ->label('Lokasi'),
                            Repeater::make('rincians')
                                ->relationship('rincians')
                                ->label('Rincian Belanja (7 Kolom DPA)')
                                ->addActionLabel('Tambah Rincian')
                                ->columns(3)
                                ->schema([
                                    Select::make('komponen_belanja_id')
                                        ->label('Komponen Belanja (Master)')
                                        ->options(fn (): array => MasterBarang::query()->orderBy('nama_barang')->pluck('nama_barang', 'id')->all())
                                        ->searchable()
                                        ->live()
                                        ->afterStateUpdated(function ($state, Set $set): void {
                                            if ($state) {
                                                $barang = MasterBarang::find($state);
                                                if ($barang) {
                                                    $set('uraian', $barang->nama_barang);
                                                    $set('satuan', $barang->satuan ?: 'paket');
                                                    $set('harga_standar', (float) ($barang->harga_satuan ?? 0));
                                                    $set('harga_satuan', (float) ($barang->harga_satuan ?? 0));
                                                }
                                            }
                                        })
                                        ->required(),
                                    TextInput::make('uraian')
                                        ->label('Uraian Item')
                                        ->required(),
                                    TextInput::make('spesifikasi')
                                        ->label('Spesifikasi')
                                        ->required(),
                                    Select::make('kategori_belanja')
                                        ->label('Kategori')
                                        ->options([
                                            'barang_jasa' => 'Barang / Jasa Kegiatan',
                                            'pelatihan' => 'Pelatihan / Edukasi',
                                            'pemeliharaan' => 'Pemeliharaan / Konservasi',
                                            'honorarium_pengurus' => 'Honorarium Pengurus (DILARANG)',
                                            'gaji' => 'Gaji Rutin (DILARANG)',
                                            'operasional_rutin' => 'Operasional Rutin / ATK (DILARANG)',
                                            'sppd' => 'Perjalanan Dinas / SPPD (DILARANG)',
                                        ])
                                        ->notIn(HibahRincian::KATEGORI_TERLARANG)
                                        ->validationMessages([
                                            'not_in' => 'Kategori honorarium, gaji, operasional rutin, dan SPPD dilarang untuk belanja hibah.',
                                        ])
                                        ->default('barang_jasa')
                                        ->required(),
                                    TextInput::make('volume')
                                        ->label('Volume')
                                        ->numeric()
                                        ->default(1)
                                        ->minValue(0.01)
                                        ->required(),
                                    TextInput::make('satuan')
                                        ->label('Satuan')
                                        ->required(),
                                    TextInput::make('harga_satuan')
                                        ->label('Harga Satuan (Rp)')
                                        ->numeric()
                                        ->required()
                                        ->rules([
                                            fn (Get $get): \Closure => function (string $attribute, $value, \Closure $fail) use ($get): void {
                                                $standar = (float) ($get('harga_standar') ?? 0);
                                                if ($standar > 0 && (float) $value > $standar) {
                                                    $fail("Harga satuan tidak boleh melebihi harga standar (Rp " . number_format($standar, 0, ',', '.') . ").");
                                                }
                                            },
                                        ]),
                                    Hidden::make('harga_standar')->default(0),
                                ]),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('penerimaHibah.nama_lembaga')
                    ->label('Penerima')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('judul_usulan')
                    ->label('Judul Usulan')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('total_usulan')
                    ->label('Total Usulan')
                    ->money('IDR', locale: 'id')
                    ->sortable(),
                TextColumn::make('total_dicairkan')
                    ->label('Dicairkan')
                    ->money('IDR', locale: 'id'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'disetujui', 'ditetapkan', 'nphd', 'berjalan', 'selesai' => 'success',
                        'diajukan', 'verifikasi', 'lpj' => 'warning',
                        'dikembalikan', 'ditolak' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->recordActions([
                EditAction::make()
                    ->visible(function (Hibah $record): bool {
                        /** @var User|null $user */
                        $user = Auth::user();
                        if ($user && $user->hasRole('penerima_hibah') && ! $user->hasAnyRole(['super_admin', 'superadmin', 'admin'])) {
                            return in_array($record->status, ['draft', 'dikembalikan'], true);
                        }

                        return true;
                    }),

                Action::make('ajukan')
                    ->label('Ajukan')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('warning')
                    ->visible(fn (Hibah $r): bool => in_array($r->status, ['draft', 'dikembalikan'], true))
                    ->requiresConfirmation()
                    ->action(function (Hibah $record): void {
                        $prev = $record->status;
                        $nomor = $record->nomor_dpa_organisasi ?: sprintf('DPA-HIBAH/%d/%04d', $record->tahun_anggaran, $record->id);
                        $record->update(['status' => 'diajukan', 'nomor_dpa_organisasi' => $nomor]);
                        HibahRiwayatStatus::create([
                            'entitas' => 'hibah',
                            'entitas_id' => $record->id,
                            'status_sebelumnya' => $prev,
                            'status_berikutnya' => 'diajukan',
                            'user_id' => Auth::id(),
                            'peran_saat_tindakan' => 'penerima_hibah',
                        ]);
                        Notification::make()->title('Proposal Hibah diajukan ke Dinas')->success()->send();
                    }),

                Action::make('verifikasi_dinas')
                    ->label('Verifikasi')
                    ->icon('heroicon-o-check-badge')
                    ->color('info')
                    ->visible(function (Hibah $r): bool {
                        /** @var User|null $user */
                        $user = Auth::user();

                        return $user !== null
                            && $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'kabid', 'pa'])
                            && in_array($r->status, ['diajukan', 'verifikasi'], true);
                    })
                    ->schema([
                        Select::make('status')
                            ->label('Hasil Verifikasi')
                            ->options([
                                'disetujui' => 'Disetujui',
                                'dikembalikan' => 'Dikembalikan untuk Perbaikan',
                                'ditolak' => 'Ditolak',
                            ])
                            ->required(),
                        TextInput::make('total_disetujui')
                            ->label('Total Disetujui (Rp)')
                            ->numeric()
                            ->default(fn (Hibah $r) => $r->total_usulan),
                        Textarea::make('catatan_verifikasi')
                            ->label('Catatan Verifikasi'),
                    ])
                    ->action(function (Hibah $record, array $data): void {
                        $prev = $record->status;
                        $record->update([
                            'status' => $data['status'],
                            'total_disetujui' => (float) ($data['total_disetujui'] ?? $record->total_usulan),
                            'catatan_verifikasi' => $data['catatan_verifikasi'] ?? null,
                        ]);
                        HibahRiwayatStatus::create([
                            'entitas' => 'hibah',
                            'entitas_id' => $record->id,
                            'status_sebelumnya' => $prev,
                            'status_berikutnya' => $data['status'],
                            'user_id' => Auth::id(),
                            'peran_saat_tindakan' => 'dinas',
                            'catatan' => $data['catatan_verifikasi'] ?? null,
                        ]);
                        Notification::make()->title('Hasil verifikasi disimpan')->success()->send();
                    }),

                Action::make('input_sk_nphd')
                    ->label('SK & NPHD')
                    ->icon('heroicon-o-document-check')
                    ->color('success')
                    ->visible(function (Hibah $r): bool {
                        /** @var User|null $user */
                        $user = Auth::user();

                        return $user !== null
                            && $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_keuangan', 'pa'])
                            && in_array($r->status, ['disetujui', 'ditetapkan', 'nphd'], true);
                    })
                    ->schema([
                        TextInput::make('nomor_sk_penetapan')->label('Nomor SK Penetapan')->required(),
                        DatePicker::make('tanggal_sk_penetapan')->label('Tanggal SK')->displayFormat('d/m/Y')->required(),
                        TextInput::make('nomor_nphd')->label('Nomor NPHD')->required(),
                        DatePicker::make('tanggal_nphd')->label('Tanggal NPHD')->displayFormat('d/m/Y')->required(),
                        FileUpload::make('file_nphd')
                            ->label('File NPHD (PDF)')
                            ->directory('hibah/nphd')
                            ->acceptedFileTypes(['application/pdf'])
                            ->maxSize(5120),
                    ])
                    ->action(function (Hibah $record, array $data): void {
                        $prev = $record->status;
                        $record->update(array_merge($data, ['status' => 'berjalan']));
                        HibahRiwayatStatus::create([
                            'entitas' => 'hibah',
                            'entitas_id' => $record->id,
                            'status_sebelumnya' => $prev,
                            'status_berikutnya' => 'berjalan',
                            'user_id' => Auth::id(),
                            'peran_saat_tindakan' => 'dinas',
                        ]);
                        Notification::make()->title('SK & NPHD disimpan, Hibah aktif berjalan')->success()->send();
                    }),

                Action::make('catat_pencairan')
                    ->label('Cairkan Termin')
                    ->icon('heroicon-o-banknotes')
                    ->color('primary')
                    ->visible(function (Hibah $r): bool {
                        /** @var User|null $user */
                        $user = Auth::user();

                        return $user !== null
                            && $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_keuangan', 'bendahara'])
                            && in_array($r->status, ['berjalan', 'lpj'], true);
                    })
                    ->schema([
                        TextInput::make('termin_ke')->label('Termin Ke')->numeric()->default(fn (Hibah $r) => $r->pencairans()->count() + 1)->required(),
                        DatePicker::make('tanggal')->label('Tanggal Pencairan')->displayFormat('d/m/Y')->default(now())->required(),
                        TextInput::make('jumlah')->label('Jumlah (Rp)')->numeric()->required(),
                        FileUpload::make('file_bukti_transfer')
                            ->label('Bukti Transfer')
                            ->directory('hibah/pencairan')
                            ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp'])
                            ->maxSize(5120),
                        Textarea::make('keterangan')->label('Keterangan'),
                    ])
                    ->action(function (Hibah $record, array $data): void {
                        $termin = (int) $data['termin_ke'];
                        if ($termin > 1) {
                            $prevPencairan = $record->pencairans()->where('termin_ke', $termin - 1)->first();
                            $lpjPrev = $prevPencairan
                                ? $record->lpjs()->where('pencairan_id', $prevPencairan->id)->whereIn('status', ['disampaikan', 'diperiksa', 'diterima', 'selesai'])->exists()
                                : false;
                            if (! $lpjPrev) {
                                Notification::make()->title('Gerbang Pencairan: LPJ termin sebelumnya belum disampaikan')->danger()->send();

                                return;
                            }
                        }

                        $sisaPagu = (float) $record->total_disetujui - (float) $record->total_dicairkan;
                        if ((float) $data['jumlah'] > $sisaPagu) {
                            Notification::make()->title('Jumlah pencairan melebihi sisa pagu disetujui')->danger()->send();

                            return;
                        }

                        HibahPencairan::create([
                            'hibah_id' => $record->id,
                            'termin_ke' => $termin,
                            'tanggal' => $data['tanggal'],
                            'jumlah' => (float) $data['jumlah'],
                            'file_bukti_transfer' => $data['file_bukti_transfer'] ?? null,
                            'keterangan' => $data['keterangan'] ?? null,
                            'dicatat_oleh_id' => Auth::id(),
                        ]);
                        Notification::make()->title("Pencairan Termin {$termin} dicatat")->success()->send();
                    }),

                Action::make('cetak_dpa')
                    ->label('Cetak DPA')
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->url(fn (Hibah $r): string => route('cetak.hibah-dpa', $r), shouldOpenInNewTab: true),

                Action::make('cetak_kwitansi_hibah')
                    ->label('Cetak Kwitansi')
                    ->icon('heroicon-o-document-text')
                    ->color('success')
                    ->visible(fn (Hibah $r): bool => $r->pencairans()->exists())
                    ->url(fn (Hibah $r): string => route('cetak.hibah-kwitansi', $r), shouldOpenInNewTab: true),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHibahs::route('/'),
            'create' => CreateHibah::route('/create'),
            'edit' => EditHibah::route('/{record}/edit'),
        ];
    }
}
