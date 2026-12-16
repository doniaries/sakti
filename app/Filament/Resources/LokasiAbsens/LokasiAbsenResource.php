<?php

namespace App\Filament\Resources\LokasiAbsens;

use App\Filament\Resources\LokasiAbsens\Pages\CreateLokasiAbsen;
use App\Filament\Resources\LokasiAbsens\Pages\EditLokasiAbsen;
use App\Filament\Resources\LokasiAbsens\Pages\ListLokasiAbsens;
use App\Filament\Resources\LokasiAbsens\Schemas\LokasiAbsenForm;
use App\Filament\Resources\LokasiAbsens\Tables\LokasiAbsensTable;
use App\Models\LokasiAbsen;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class LokasiAbsenResource extends Resource
{
    protected static ?string $model = LokasiAbsen::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|\UnitEnum|null $navigationGroup = 'Absensi';

    protected static ?int $navigationSort = 98;

    protected static bool $shouldRegisterNavigation = false;

    public static function canViewAny(): bool
    {
        /** @var \App\Models\User|null $user */
        $user = auth()->user();

        return $user !== null && $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_kepegawaian']);
    }

    public static function form(Schema $schema): Schema
    {
        return LokasiAbsenForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LokasiAbsensTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLokasiAbsens::route('/'),
            'create' => CreateLokasiAbsen::route('/create'),
            'edit' => EditLokasiAbsen::route('/{record}/edit'),
        ];
    }
}
