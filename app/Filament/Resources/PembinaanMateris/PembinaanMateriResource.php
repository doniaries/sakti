<?php

namespace App\Filament\Resources\PembinaanMateris;

use App\Filament\Resources\PembinaanMateris\Pages\CreatePembinaanMateri;
use App\Filament\Resources\PembinaanMateris\Pages\EditPembinaanMateri;
use App\Filament\Resources\PembinaanMateris\Pages\ListPembinaanMateris;
use App\Models\PembinaanMateri;
use App\Models\PengaturanAplikasi;
use App\Models\User;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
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

class PembinaanMateriResource extends Resource
{
    protected static ?string $model = PembinaanMateri::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?string $navigationLabel = 'Bank Materi Pembekalan';

    protected static string|\UnitEnum|null $navigationGroup = 'Pembinaan & Disiplin ASN';

    protected static ?int $navigationSort = 2;

    public static function shouldRegisterNavigation(): bool
    {
        return PengaturanAplikasi::isModuleEnabled('pembinaan_disiplin');
    }

    public static function canViewAny(): bool
    {
        if (! PengaturanAplikasi::isModuleEnabled('pembinaan_disiplin')) {
            return false;
        }

        /** @var User|null $user */
        $user = Auth::user();

        return $user?->hasAnyRole(['super_admin', 'admin', 'admin_kepegawaian', 'pa']) ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Detail Materi Pembekalan (Upload Mandiri)')
                ->columns(2)
                ->schema([
                    TextInput::make('kode_modul')->label('Kode Modul')->required()->maxLength(30),
                    Select::make('kategori')->label('Kategori')->options(PembinaanMateri::KATEGORI_LABELS)->required(),
                    TextInput::make('judul')->label('Judul Materi')->required()->columnSpanFull(),
                    TextInput::make('urutan')->label('Urutan')->numeric()->default(1),
                    Toggle::make('is_aktif')->label('Aktif Ditampilkan ke Pegawai')->default(true),
                    FileUpload::make('file_pdf')->label('Upload File PDF (Dibaca Semua Pegawai)')->disk('public')->directory('pembinaan/materi-pdf')->acceptedFileTypes(['application/pdf']),
                    FileUpload::make('file_gambar')->label('Upload Infografis PNG/JPG')->disk('public')->directory('pembinaan/materi-img')->image(),
                    Textarea::make('ringkasan')->label('Isi / Poin Ringkas Materi')->rows(4)->columnSpanFull(),
                    Textarea::make('teks_ringkas_wa')->label('Teks Siap Salin WhatsApp')->rows(4)->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount(['bacaans', 'kuisHasils'])->orderBy('urutan'))
            ->columns([
                TextColumn::make('kode_modul')->label('Kode')->searchable()->sortable(),
                TextColumn::make('judul')->label('Judul Materi')->searchable()->wrap(),
                TextColumn::make('kategori')->label('Kategori')->badge()->formatStateUsing(fn (string $state) => PembinaanMateri::KATEGORI_LABELS[$state] ?? $state),
                TextColumn::make('bacaans_count')->label('Dibaca Pegawai')->sortable(),
                IconColumn::make('is_aktif')->label('Aktif')->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPembinaanMateris::route('/'),
            'create' => CreatePembinaanMateri::route('/create'),
            'edit' => EditPembinaanMateri::route('/{record}/edit'),
        ];
    }
}
