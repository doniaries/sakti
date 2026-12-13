<?php

namespace App\Filament\Resources\PenerimaHibahs;

use App\Filament\Resources\PenerimaHibahs\Pages\CreatePenerimaHibah;
use App\Filament\Resources\PenerimaHibahs\Pages\EditPenerimaHibah;
use App\Filament\Resources\PenerimaHibahs\Pages\ListPenerimaHibahs;
use App\Models\PenerimaHibah;
use App\Models\User;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class PenerimaHibahResource extends Resource
{
    protected static ?string $model = PenerimaHibah::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static string|\UnitEnum|null $navigationGroup = 'Hibah';

    protected static ?string $navigationLabel = 'Penerima Hibah';

    protected static ?string $modelLabel = 'Penerima Hibah';

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user !== null && $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_keuangan', 'pa', 'kabid', 'penerima_hibah']);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with('user:id,name');

        /** @var User|null $user */
        $user = Auth::user();
        if ($user && $user->hasRole('penerima_hibah') && ! $user->hasAnyRole(['super_admin', 'superadmin', 'admin'])) {
            $query->where(fn (Builder $q) => $q->where('user_id', $user->id)->orWhere('ketua_user_id', $user->id));
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identitas Lembaga Penerima Hibah')
                ->columns(2)
                ->schema([
                    TextInput::make('nama_lembaga')
                        ->label('Nama Lembaga / Organisasi')
                        ->required()
                        ->maxLength(255),
                    Select::make('jenis_penerima')
                        ->label('Jenis Penerima')
                        ->options([
                            'lembaga' => 'Badan / Lembaga Nirlaba',
                            'ormas' => 'Organisasi Kemasyarakatan',
                            'kelompok_masyarakat' => 'Kelompok Masyarakat',
                        ])
                        ->default('lembaga')
                        ->required(),
                    TextInput::make('dasar_pembentukan')
                        ->label('Dasar Pembentukan / Akta')
                        ->maxLength(255),
                    TextInput::make('nomor_skt')
                        ->label('Nomor SKT')
                        ->maxLength(255),
                    DatePicker::make('tanggal_terdaftar')
                        ->label('Tanggal Terdaftar')
                        ->displayFormat('d/m/Y'),
                    TextInput::make('npwp')
                        ->label('NPWP Lembaga')
                        ->maxLength(50),
                    Textarea::make('alamat')
                        ->label('Alamat Lengkap')
                        ->columnSpanFull(),
                ]),

            Section::make('Pengurus, Rekening Lembaga & Akun Login')
                ->columns(2)
                ->schema([
                    TextInput::make('nama_ketua')
                        ->label('Nama Ketua')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('nama_bendahara')
                        ->label('Nama Bendahara')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('nama_bank')
                        ->label('Nama Bank')
                        ->required()
                        ->maxLength(100),
                    TextInput::make('nomor_rekening')
                        ->label('Nomor Rekening (Wajib Atas Nama Lembaga)')
                        ->required()
                        ->maxLength(100),
                    TextInput::make('telepon')
                        ->label('Telepon / WA')
                        ->maxLength(30),
                    TextInput::make('email')
                        ->label('Email')
                        ->email()
                        ->maxLength(255),
                    Select::make('user_id')
                        ->label('Akun Login Penerima (SAKTI)')
                        ->relationship('user', 'name')
                        ->searchable()
                        ->preload()
                        ->nullable(),
                    Toggle::make('aktif')
                        ->label('Aktif')
                        ->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama_lembaga')
                    ->label('Nama Lembaga')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('nama_ketua')
                    ->label('Ketua')
                    ->searchable(),
                TextColumn::make('nama_bendahara')
                    ->label('Bendahara'),
                TextColumn::make('nomor_rekening')
                    ->label('Rekening Lembaga')
                    ->description(fn (PenerimaHibah $r): string => $r->nama_bank),
                TextColumn::make('user.name')
                    ->label('Akun Login')
                    ->placeholder('-'),
                IconColumn::make('aktif')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPenerimaHibahs::route('/'),
            'create' => CreatePenerimaHibah::route('/create'),
            'edit' => EditPenerimaHibah::route('/{record}/edit'),
        ];
    }
}
