<?php

namespace App\Filament\Resources\MasterPrograms;

use App\Filament\Resources\MasterPrograms\Pages\CreateMasterProgram;
use App\Filament\Resources\MasterPrograms\Pages\EditMasterProgram;
use App\Filament\Resources\MasterPrograms\Pages\ListMasterPrograms;
use App\Filament\Resources\MasterPrograms\Schemas\MasterProgramForm;
use App\Filament\Resources\MasterPrograms\Tables\MasterProgramsTable;
use App\Models\MasterProgram;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class MasterProgramResource extends Resource
{
    protected static ?string $model = MasterProgram::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $navigationLabel = 'Program';

    protected static ?string $modelLabel = 'Program';

    protected static ?string $pluralModelLabel = 'Program';

    protected static string|\UnitEnum|null $navigationGroup = 'Master Keuangan';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return MasterProgramForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MasterProgramsTable::configure($table);
    }

    public static function canViewAny(): bool
    {
        /** @var \App\Models\User|null $user */
        $user = \Illuminate\Support\Facades\Auth::user();
        $anggaranRole = $user?->anggaran_role instanceof \App\Enums\AnggaranRole
            ? $user->anggaran_role->value
            : $user?->anggaran_role;

        return $user !== null && (
            $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_keuangan', 'pa', 'kadis', 'ppk', 'pptk', 'bendahara'])
            || in_array($anggaranRole, ['PA', 'PPK', 'PPTK', 'BENDAHARA'], true)
        );
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMasterPrograms::route('/'),
            'create' => CreateMasterProgram::route('/create'),
            'edit' => EditMasterProgram::route('/{record}/edit'),
        ];
    }
}

