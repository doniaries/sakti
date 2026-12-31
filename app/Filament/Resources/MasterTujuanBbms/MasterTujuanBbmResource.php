<?php

namespace App\Filament\Resources\MasterTujuanBbms;

use App\Filament\Resources\MasterTujuanBbms\Pages\CreateMasterTujuanBbm;
use App\Filament\Resources\MasterTujuanBbms\Pages\EditMasterTujuanBbm;
use App\Filament\Resources\MasterTujuanBbms\Pages\ListMasterTujuanBbms;
use App\Filament\Resources\MasterTujuanBbms\Schemas\MasterTujuanBbmForm;
use App\Filament\Resources\MasterTujuanBbms\Tables\MasterTujuanBbmsTable;
use App\Models\MasterTujuanBbm;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class MasterTujuanBbmResource extends Resource
{
    protected static ?string $model = MasterTujuanBbm::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static ?string $modelLabel = 'Standar BBM';

    protected static ?string $pluralModelLabel = 'Standar BBM';

    protected static string|\UnitEnum|null $navigationGroup = 'Master Keuangan';

    protected static ?int $navigationSort = 7;

    public static function form(Schema $schema): Schema
    {
        return MasterTujuanBbmForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MasterTujuanBbmsTable::configure($table);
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
            'index' => ListMasterTujuanBbms::route('/'),
            'create' => CreateMasterTujuanBbm::route('/create'),
            'edit' => EditMasterTujuanBbm::route('/{record}/edit'),
        ];
    }
}
