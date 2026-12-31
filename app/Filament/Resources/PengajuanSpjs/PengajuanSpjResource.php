<?php

namespace App\Filament\Resources\PengajuanSpjs;

use App\Filament\Resources\PengajuanSpjs\Pages\CreatePengajuanSpj;
use App\Filament\Resources\PengajuanSpjs\Pages\EditPengajuanSpj;
use App\Filament\Resources\PengajuanSpjs\Pages\ListPengajuanSpjs;
use App\Filament\Resources\PengajuanSpjs\Schemas\PengajuanSpjForm;
use App\Filament\Resources\PengajuanSpjs\Schemas\PengajuanSpjInfolist;
use App\Filament\Resources\PengajuanSpjs\Tables\PengajuanSpjsTable;
use App\Filament\Resources\PengajuanSpjs\Widgets\KeuanganBidangOverviewWidget;
use App\Models\PengajuanSpj;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class PengajuanSpjResource extends Resource
{
    protected static ?string $model = PengajuanSpj::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static ?string $modelLabel = 'Pengajuan SPJ';

    protected static ?string $pluralModelLabel = 'Pengajuan SPJ';

    protected static string|\UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return PengajuanSpjForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return PengajuanSpjInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PengajuanSpjsTable::configure($table);
    }

    public static function getWidgets(): array
    {
        return [
            KeuanganBidangOverviewWidget::class,
        ];
    }

    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        $query = parent::getEloquentQuery();

        /** @var \App\Models\User|null $user */
        $user = \Illuminate\Support\Facades\Auth::user();
        if (! $user) {
            return $query;
        }

        // PPK, PA, Bendahara, Superadmin, Admin Keuangan dapat melihat seluruh bidang dinas
        if ($user->canViewAllBidangKeuangan()) {
            return $query;
        }

        // Operator Keuangan Bidang hanya melihat SPJ miliknya & JF atasannya (bukan JF lain walau satu bidang)
        if ($user->isOperatorKeuanganBidang()) {
            $allowedUserIds = array_values(array_unique(array_filter([(int) $user->id, (int) $user->atasan_id])));

            return $query->whereIn('user_id', $allowedUserIds);
        }

        // Operator Keuangan Bidang hanya melihat SPJ miliknya & JF atasannya (bukan JF lain walau satu bidang)
        if ($user->isOperatorKeuanganBidang()) {
            $allowedUserIds = array_values(array_unique(array_filter([(int) $user->id, (int) $user->atasan_id])));

            return $query->whereIn('user_id', $allowedUserIds);
        }

        // PPTK dapat melihat seluruh SPJ di bidangnya + SPJ miliknya
        if ($user->isPptk()) {
            $userBidangId = (int) ($user->bidang_id ?: (\App\Models\Bidang::where('kepala_id', $user->id)->value('id') ?? 0));
            return $query->where(function (\Illuminate\Database\Eloquent\Builder $q) use ($user, $userBidangId) {
                if ($userBidangId > 0) {
                    $q->where('bidang_id', $userBidangId);
                }
                $q->orWhere('user_id', $user->id);
            });
        }

        // JF / Staf biasa hanya dapat melihat SPJ yang terkait dengannya (dibuat olehnya)
        return $query->where('user_id', $user->id);
    }

    public static function canViewAny(): bool
    {
        if (! \App\Models\PengaturanAplikasi::isModuleEnabled('spj')) {
            return false;
        }

        /** @var \App\Models\User|null $user */
        $user = \Illuminate\Support\Facades\Auth::user();
        $anggaranRole = $user?->anggaran_role instanceof \App\Enums\AnggaranRole
            ? $user->anggaran_role->value
            : $user?->anggaran_role;

        return $user !== null && (
            $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_keuangan', 'pa', 'kadis', 'ppk', 'pptk', 'bendahara', 'jf'])
            || in_array($anggaranRole, ['PA', 'PPK', 'PPTK', 'BENDAHARA'], true)
        );
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPengajuanSpjs::route('/'),
            'create' => CreatePengajuanSpj::route('/create'),
            'edit' => EditPengajuanSpj::route('/{record}/edit'),
        ];
    }
}
