<?php

namespace App\Filament\Pages;

use App\Models\Aktivitas;
use App\Models\User;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class RekapBankAktivitasPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static string|UnitEnum|null $navigationGroup = 'Kinerja & LHK';

    protected static ?string $navigationLabel = 'Rekap Bank Aktivitas';

    protected static ?string $title = 'Rekap Bank Aktivitas Pegawai';

    protected static ?int $navigationSort = 45;

    protected string $view = 'filament.pages.rekap-bank-aktivitas-page';

    public static function canAccess(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user?->hasAnyRole(['super_admin', 'superadmin', 'admin']) ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                User::query()
                    ->where('aktif', true)
                    ->whereDoesntHave('roles', fn ($q) => $q->whereIn('name', ['super_admin', 'superadmin']))
                    ->where('name', 'not like', '%AFRINAL%')
                    ->where('name', 'not like', '%RAHMAD%')
                    ->where('name', 'not like', '%TRIJONI%')
                    ->with(['bidang:id,nama', 'jabatan:id,nama'])
                    ->orderBy('name')
            )
            ->columns([
                TextColumn::make('name')
                    ->label('Pegawai')
                    ->searchable()
                    ->sortable()
                    ->description(fn (User $record): string => $record->nip ?: '-'),
                TextColumn::make('bidang.nama')
                    ->label('Bidang')
                    ->placeholder('-')
                    ->sortable(),
                TextColumn::make('jabatan.nama')
                    ->label('Jabatan')
                    ->placeholder('-')
                    ->wrap(),
                TextColumn::make('umum_count')
                    ->label('Umum')
                    ->badge()
                    ->state(fn (User $record): int => self::countByCategory($record)['umum'])
                    ->color(fn (int $state): string => $state > 0 ? 'info' : 'danger'),
                TextColumn::make('kegiatan_count')
                    ->label('Sesuai Kegiatan')
                    ->badge()
                    ->state(fn (User $record): int => self::countByCategory($record)['kegiatan'])
                    ->color(fn (int $state): string => $state > 0 ? 'success' : 'danger'),
                TextColumn::make('tambahan_count')
                    ->label('Tugas Tambahan')
                    ->badge()
                    ->state(fn (User $record): int => self::countByCategory($record)['tambahan'])
                    ->color(fn (int $state): string => $state > 0 ? 'warning' : 'gray'),
            ])
            ->filters([
                SelectFilter::make('bidang_id')
                    ->label('Bidang')
                    ->relationship('bidang', 'nama'),
            ])
            ->defaultPaginationPageOption(25);
    }

    /**
     * @return array{umum: int, kegiatan: int, tambahan: int}
     */
    public static function countByCategory(User $user): array
    {
        static $cache = [];

        if (isset($cache[$user->id])) {
            return $cache[$user->id];
        }

        $items = Aktivitas::query()
            ->untukUser($user)
            ->with('rencanaAksi:id,sasaran_sub_kegiatan')
            ->get();

        $umum = 0;
        $kegiatan = 0;
        $tambahan = 0;

        foreach ($items as $a) {
            if (is_null($a->rencana_aksi_id)) {
                $umum++;
            } elseif ($a->rencanaAksi?->sasaran_sub_kegiatan === 'Tugas Tambahan') {
                $tambahan++;
            } else {
                $kegiatan++;
            }
        }

        return $cache[$user->id] = [
            'umum' => $umum,
            'kegiatan' => $kegiatan,
            'tambahan' => $tambahan,
        ];
    }
}
