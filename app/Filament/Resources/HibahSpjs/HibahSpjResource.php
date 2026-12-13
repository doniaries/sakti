<?php

namespace App\Filament\Resources\HibahSpjs;

use App\Filament\Resources\HibahSpjs\Pages\CreateHibahSpj;
use App\Filament\Resources\HibahSpjs\Pages\EditHibahSpj;
use App\Filament\Resources\HibahSpjs\Pages\ListHibahSpjs;
use App\Filament\Resources\HibahSpjs\Schemas\HibahSpjForm;
use App\Filament\Resources\HibahSpjs\Tables\HibahSpjsTable;
use App\Models\HibahSpj;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class HibahSpjResource extends Resource
{
    protected static ?string $model = HibahSpj::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static string|\UnitEnum|null $navigationGroup = 'Hibah';

    protected static ?string $navigationLabel = 'SPJ Hibah';

    protected static ?string $modelLabel = 'SPJ Hibah';

    protected static ?int $navigationSort = 3;

    public static function canAccess(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user !== null && $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_keuangan', 'pa', 'kabid', 'penerima_hibah']);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with([
            'hibah.penerimaHibah:id,nama_lembaga,nama_ketua,nama_bendahara,user_id,ketua_user_id',
            'pencairan:id,termin_ke,jumlah',
            'rincian:id,uraian',
            'bendaharaUser:id,name',
            'ketuaUser:id,name',
        ]);

        /** @var User|null $user */
        $user = Auth::user();
        if ($user && $user->hasRole('penerima_hibah') && ! $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'pa'])) {
            $query->whereHas('hibah.penerimaHibah', fn (Builder $q): Builder => $q->where(fn (Builder $sub): Builder => $sub->where('user_id', $user->id)->orWhere('ketua_user_id', $user->id)));
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        return HibahSpjForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return HibahSpjsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHibahSpjs::route('/'),
            'create' => CreateHibahSpj::route('/create'),
            'edit' => EditHibahSpj::route('/{record}/edit'),
        ];
    }
}
