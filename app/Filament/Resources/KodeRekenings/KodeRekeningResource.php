<?php

namespace App\Filament\Resources\KodeRekenings;

use App\Filament\Resources\KodeRekenings\Pages\CreateKodeRekening;
use App\Filament\Resources\KodeRekenings\Pages\EditKodeRekening;
use App\Filament\Resources\KodeRekenings\Pages\ListKodeRekenings;
use App\Filament\Resources\KodeRekenings\Schemas\KodeRekeningForm;
use App\Filament\Resources\KodeRekenings\Tables\KodeRekeningsTable;
use App\Models\KodeRekening;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class KodeRekeningResource extends Resource
{
    protected static ?string $model = KodeRekening::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?string $modelLabel = 'Kode Rekening Belanja';

    protected static ?string $pluralModelLabel = 'Kode Rekening Belanja';

    protected static string|\UnitEnum|null $navigationGroup = 'Master Keuangan';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return KodeRekeningForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return KodeRekeningsTable::configure($table);
    }

    public static function canViewAny(): bool
    {
        /** @var \App\Models\User|null $user */
        $user = \Illuminate\Support\Facades\Auth::user();
        $anggaranRole = $user?->anggaran_role instanceof \App\Enums\AnggaranRole ? $user->anggaran_role->value : $user?->anggaran_role;

        return $user !== null && (
            $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_keuangan', 'pa', 'kadis', 'ppk', 'pptk', 'bendahara'])
            || in_array($anggaranRole, ['PA', 'PPK', 'PPTK', 'BENDAHARA'], true)
        );
    }

    public static function getPages(): array
    {
        return [
            'index' => ListKodeRekenings::route('/'),
            'create' => CreateKodeRekening::route('/create'),
            'edit' => EditKodeRekening::route('/{record}/edit'),
        ];
    }
}
