<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Pages\ViewUser;
use App\Filament\Resources\Users\Schemas\UserForm;
use App\Filament\Resources\Users\Schemas\UserInfolist;
use App\Filament\Resources\Users\Tables\UsersTable;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Kepegawaian';
    protected static ?string $modelLabel = 'Data Pegawai';
    protected static ?string $pluralModelLabel = 'Data Pegawai';
    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return UserForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return UserInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UsersTable::configure($table);
    }


    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        /** @var \App\Models\User|null $user */
        $user = \Illuminate\Support\Facades\Auth::user();

        $query = parent::getEloquentQuery()
            ->when(! $user?->hasAnyRole(['super_admin', 'superadmin']), fn ($q) => $q->bukanSuperAdmin())
            ->with(['jabatan:id,nama', 'bidang:id,nama', 'atasan:id,name', 'roles:id,name']);
        if ($user && ! $user->canViewAllBidangKepegawaian()) {
            $userBidangId = (int) ($user->bidang_id ?: (\App\Models\Bidang::where('kepala_id', $user->id)->value('id') ?? 0));
            if ($userBidangId > 0) {
                $query->where('bidang_id', $userBidangId);
            } else {
                $query->whereKey($user->id);
            }
        }

        return $query;
    }

    public static function canViewAny(): bool
    {
        /** @var \App\Models\User|null $user */
        $user = \Illuminate\Support\Facades\Auth::user();

        return $user !== null && $user->hasAnyRole([
            'super_admin',
            'superadmin',
            'admin',
            'admin_kepegawaian',
            'pa',
            'kadis',
            'sekretaris',
            'ppk',
        ]);
    }

    public static function getRelations(): array
    {
        return [
            \App\Filament\Resources\Users\RelationManagers\RiwayatPendidikanRelationManager::class,
            \App\Filament\Resources\Users\RelationManagers\RiwayatSertifikatRelationManager::class,
            \App\Filament\Resources\Users\RelationManagers\RiwayatJabatanRelationManager::class,
            \App\Filament\Resources\Users\RelationManagers\RiwayatGolonganRelationManager::class,
            \App\Filament\Resources\Users\RelationManagers\DevicesRelationManager::class,
        ];
    }

    public static function getWidgets(): array
    {
        return [
            \App\Filament\Resources\Users\Widgets\UserStatsWidget::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'view' => ViewUser::route('/{record}'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
