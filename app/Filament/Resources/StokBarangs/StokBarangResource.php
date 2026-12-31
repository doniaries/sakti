<?php

declare(strict_types=1);

namespace App\Filament\Resources\StokBarangs;

use App\Filament\Resources\StokBarangs\Pages\CreateStokBarang;
use App\Filament\Resources\StokBarangs\Pages\EditStokBarang;
use App\Filament\Resources\StokBarangs\Pages\ListStokBarangs;
use App\Filament\Resources\StokBarangs\Schemas\StokBarangForm;
use App\Filament\Resources\StokBarangs\Tables\StokBarangsTable;
use App\Models\StokBarang;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class StokBarangResource extends Resource
{
    protected static ?string $model = StokBarang::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static ?string $modelLabel = 'Stok Persediaan';

    protected static ?string $pluralModelLabel = 'Stok Persediaan Bidang';

    protected static ?string $navigationLabel = 'Stok Persediaan Bidang';

    protected static bool $shouldRegisterNavigation = false;

    protected static string|\UnitEnum|null $navigationGroup = 'Master Keuangan';

    protected static ?int $navigationSort = 6;

    public static function form(Schema $schema): Schema
    {
        return StokBarangForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return StokBarangsTable::configure($table);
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
            'index' => ListStokBarangs::route('/'),
            'create' => CreateStokBarang::route('/create'),
            'edit' => EditStokBarang::route('/{record}/edit'),
        ];
    }
}

