<?php

namespace App\Filament\Resources\DisiplinKonfigurasiAturans;

use App\Filament\Resources\DisiplinKonfigurasiAturans\Pages\ListDisiplinKonfigurasiAturans;
use App\Models\DisiplinKonfigurasiAturan;
use App\Models\PengaturanAplikasi;
use App\Models\User;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class DisiplinKonfigurasiAturanResource extends Resource
{
    protected static ?string $model = DisiplinKonfigurasiAturan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static ?string $navigationLabel = 'Konfigurasi Aturan PNS & PPPK';

    protected static string|\UnitEnum|null $navigationGroup = 'Pembinaan & Disiplin ASN';

    protected static ?int $navigationSort = 6;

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

        return $user?->hasAnyRole(['super_admin', 'admin', 'admin_kepegawaian']) ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('status_kepegawaian')->label('Jenis ASN')->options(DisiplinKonfigurasiAturan::STATUS_KEPEGAWAIAN_ASN)->required(),
            Select::make('tingkat_hukuman')->label('Tingkat')->options(['ringan' => 'Ringan', 'sedang' => 'Sedang', 'berat' => 'Berat'])->required(),
            TextInput::make('kode_hukuman')->label('Kode')->required(),
            TextInput::make('nama_hukuman')->label('Nama Hukuman')->required(),
            TextInput::make('ambang_alpa_min')->label('Alpa Min')->numeric(),
            TextInput::make('ambang_alpa_max')->label('Alpa Max')->numeric(),
            TextInput::make('ambang_alpa_beruntun')->label('Alpa Beruntun')->numeric(),
            TextInput::make('ambang_telat_bulanan')->label('Telat / Bulan')->numeric(),
            TextInput::make('status_aturan_lokal')->label('Status Penetapan Lokal')->required(),
            Textarea::make('dasar_hukum_konsideran')->label('Dasar Hukum Konsideran')->rows(2)->required(),
            Toggle::make('is_aktif')->label('Aktif')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->orderBy('status_kepegawaian')->orderBy('urutan'))
            ->columns([
                TextColumn::make('status_kepegawaian')->label('Jenis ASN')->badge()->formatStateUsing(fn (string $s) => strtoupper(str_replace('_', ' ', $s))),
                TextColumn::make('tingkat_hukuman')->label('Tingkat')->badge(),
                TextColumn::make('nama_hukuman')->label('Jenis Hukuman')->wrap(),
                TextColumn::make('ambang_alpa_min')->label('Min Alpa'),
                TextColumn::make('status_aturan_lokal')->label('Status Lokal')->wrap(),
                IconColumn::make('is_aktif')->label('Aktif')->boolean(),
            ])
            ->filters([
                SelectFilter::make('status_kepegawaian')->options(DisiplinKonfigurasiAturan::STATUS_KEPEGAWAIAN_ASN),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListDisiplinKonfigurasiAturans::route('/')];
    }
}
