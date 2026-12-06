<?php

namespace App\Filament\Pages;

use App\Enums\AnggaranRole;
use App\Enums\JabatanTimKreatif;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class TugasTambahanPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static string|\UnitEnum|null $navigationGroup = 'Kepegawaian';

    protected static ?string $navigationLabel = 'Tugas Tambahan';

    protected static ?string $title = 'Manajemen Tugas Tambahan Pegawai';

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.pages.tugas-tambahan-page';

    public static function canAccess(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user !== null && $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_kepegawaian']);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('assign_tugas_tambahan')
                ->label('Tambah Tugas ke Pegawai')
                ->icon('heroicon-o-plus-circle')
                ->color('primary')
                ->modalHeading('Berikan Tugas Tambahan ke Pegawai')
                ->modalDescription('Pilih pegawai lalu aktifkan tugas tambahan yang diberikan. Role akses akan otomatis disesuaikan.')
                ->schema(array_merge(
                    [
                        Select::make('user_id')
                            ->label('Pilih Pegawai')
                            ->options(fn (): array => User::query()
                                ->bukanSuperAdmin()
                                ->where('aktif', true)
                                ->orderBy('id')
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable()
                            ->required()
                            ->live()
                            ->afterStateUpdated(function ($state, callable $set): void {
                                $u = $state ? User::with('roles:id,name')->find((int) $state) : null;
                                if (! $u) {
                                    return;
                                }
                                $set('anggaran_role', $u->anggaran_role instanceof \BackedEnum ? $u->anggaran_role->value : $u->anggaran_role);
                                $set('is_pengelola_aset', (bool) $u->is_pengelola_aset || $u->hasRole('pengelola_aset'));
                                $set('is_pengelola_absensi', $u->hasRole('pengelola_absensi'));
                                $set('is_pembantu_bendahara', $u->hasRole('pembantu_bendahara'));
                                $set('is_operator_keuangan_bidang', $u->hasRole('operator_keuangan_bidang'));
                                $set('jabatan_tim_kreatif', $u->jabatan_tim_kreatif instanceof \BackedEnum ? $u->jabatan_tim_kreatif->value : $u->jabatan_tim_kreatif);
                            }),
                    ],
                    $this->getTugasFormFields()
                ))
                ->action(function (array $data): void {
                    $target = User::findOrFail((int) $data['user_id']);
                    $this->saveTugasTambahan($target, $data);
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                User::query()
                    ->bukanSuperAdmin()
                    ->where('aktif', true)
                    ->with(['bidang:id,nama', 'jabatan:id,nama', 'roles:id,name'])
            )
            ->defaultSort('id')
            ->deferFilters(false)
            ->filtersLayout(FiltersLayout::AboveContent)
            ->filtersFormColumns(2)
            ->filters([
                SelectFilter::make('bidang_id')
                    ->label('Bidang')
                    ->relationship('bidang', 'nama')
                    ->searchable()
                    ->preload()
                    ->placeholder('Semua Bidang'),
                SelectFilter::make('jenis_tugas')
                    ->label('Filter Tugas Tambahan')
                    ->options([
                        'hanya_bertugas' => 'Pegawai dengan Tugas Tambahan',
                        'keuangan' => 'Keuangan (PA / PPK / PPTK / Bendahara)',
                        'pengelola_aset' => 'Pengelola Aset',
                        'pengelola_absensi' => 'Pengelola Absensi',
                        'pembantu_bendahara' => 'Pembantu Bendahara',
                        'operator_keuangan_bidang' => 'Operator Keuangan Bidang',
                        'tim_kreatif' => 'Tim Kreatif',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $val = $data['value'] ?? null;
                        if (! $val) {
                            return $query;
                        }

                        return match ($val) {
                            'hanya_bertugas' => $query->where(function (Builder $q): void {
                                $q->whereNotNull('anggaran_role')
                                    ->orWhere('is_pengelola_aset', true)
                                    ->orWhereNotNull('jabatan_tim_kreatif')
                                    ->orWhereHas('roles', fn (Builder $rq) => $rq->whereIn('name', [
                                        'pengelola_aset',
                                        'pengelola_absensi',
                                        'pembantu_bendahara',
                                        'operator_keuangan_bidang',
                                    ]));
                            }),
                            'keuangan' => $query->whereNotNull('anggaran_role'),
                            'pengelola_aset' => $query->where(fn (Builder $q) => $q->where('is_pengelola_aset', true)->orWhereHas('roles', fn (Builder $rq) => $rq->where('name', 'pengelola_aset'))),
                            'pengelola_absensi' => $query->whereHas('roles', fn (Builder $rq) => $rq->where('name', 'pengelola_absensi')),
                            'pembantu_bendahara' => $query->whereHas('roles', fn (Builder $rq) => $rq->where('name', 'pembantu_bendahara')),
                            'operator_keuangan_bidang' => $query->whereHas('roles', fn (Builder $rq) => $rq->where('name', 'operator_keuangan_bidang')),
                            'tim_kreatif' => $query->whereNotNull('jabatan_tim_kreatif'),
                            default => $query,
                        };
                    }),
            ])
            ->columns([
                TextColumn::make('name')
                    ->label('Pegawai')
                    ->searchable()
                    ->sortable()
                    ->description(fn (User $record): string => $record->jabatan?->nama ?? '-'),
                TextColumn::make('bidang.nama')
                    ->label('Bidang')
                    ->default('-')
                    ->sortable(),
                TextColumn::make('anggaran_role')
                    ->label('Keuangan')
                    ->badge()
                    ->placeholder('-'),
                IconColumn::make('pengelola_aset')
                    ->label('Aset')
                    ->boolean()
                    ->getStateUsing(fn (User $record): bool => (bool) $record->is_pengelola_aset || $record->hasRole('pengelola_aset')),
                IconColumn::make('pengelola_absensi')
                    ->label('Absensi')
                    ->boolean()
                    ->getStateUsing(fn (User $record): bool => $record->hasRole('pengelola_absensi')),
                IconColumn::make('pembantu_bendahara')
                    ->label('P. Bendahara')
                    ->boolean()
                    ->getStateUsing(fn (User $record): bool => $record->hasRole('pembantu_bendahara')),
                IconColumn::make('operator_keuangan_bidang')
                    ->label('Op. SPJ JF')
                    ->boolean()
                    ->getStateUsing(fn (User $record): bool => $record->hasRole('operator_keuangan_bidang')),
                TextColumn::make('jabatan_tim_kreatif')
                    ->label('Tim Kreatif')
                    ->badge()
                    ->placeholder('-'),
            ])
            ->recordActions([
                Action::make('atur_tugas')
                    ->label('Atur Tugas')
                    ->icon('heroicon-m-adjustments-horizontal')
                    ->color('warning')
                    ->modalHeading(fn (User $record): string => "Atur Tugas Tambahan: {$record->name}")
                    ->fillForm(fn (User $record): array => [
                        'anggaran_role' => $record->anggaran_role instanceof \BackedEnum ? $record->anggaran_role->value : $record->anggaran_role,
                        'is_pengelola_aset' => (bool) $record->is_pengelola_aset || $record->hasRole('pengelola_aset'),
                        'is_pengelola_absensi' => $record->hasRole('pengelola_absensi'),
                        'is_pembantu_bendahara' => $record->hasRole('pembantu_bendahara'),
                        'is_operator_keuangan_bidang' => $record->hasRole('operator_keuangan_bidang'),
                        'jabatan_tim_kreatif' => $record->jabatan_tim_kreatif instanceof \BackedEnum ? $record->jabatan_tim_kreatif->value : $record->jabatan_tim_kreatif,
                    ])
                    ->schema($this->getTugasFormFields())
                    ->action(fn (User $record, array $data) => $this->saveTugasTambahan($record, $data)),
            ]);
    }

    /**
     * @return array<int, \Filament\Forms\Components\Component>
     */
    private function getTugasFormFields(): array
    {
        return [
            Select::make('anggaran_role')
                ->label('Tugas Tambahan Keuangan')
                ->options(AnggaranRole::class)
                ->placeholder('Tidak ada'),
            Toggle::make('is_pengelola_aset')
                ->label('Pengelola Aset (BMD)'),
            Toggle::make('is_pengelola_absensi')
                ->label('Pengelola Absensi (Absen Cepat & Lokasi)'),
            Toggle::make('is_pembantu_bendahara')
                ->label('Pembantu Bendahara (SPJ tanpa Verifikasi Bendahara)'),
            Toggle::make('is_operator_keuangan_bidang')
                ->label('Operator Keuangan Bidang (SPJ per JF Atasan)'),
            Select::make('jabatan_tim_kreatif')
                ->label('Tim Kreatif Dinas')
                ->options(JabatanTimKreatif::class)
                ->placeholder('Tidak ada'),
        ];
    }

    private function saveTugasTambahan(User $target, array $data): void
    {
        $target->update([
            'anggaran_role' => $data['anggaran_role'] ?: null,
            'is_pengelola_aset' => (bool) ($data['is_pengelola_aset'] ?? false),
            'jabatan_tim_kreatif' => $data['jabatan_tim_kreatif'] ?: null,
        ]);

        $roleToggles = [
            'pengelola_aset' => (bool) ($data['is_pengelola_aset'] ?? false),
            'pengelola_absensi' => (bool) ($data['is_pengelola_absensi'] ?? false),
            'pembantu_bendahara' => (bool) ($data['is_pembantu_bendahara'] ?? false),
            'operator_keuangan_bidang' => (bool) ($data['is_operator_keuangan_bidang'] ?? false),
        ];

        foreach ($roleToggles as $roleName => $enabled) {
            if ($enabled && ! $target->hasRole($roleName)) {
                \Spatie\Permission\Models\Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
                $target->assignRole($roleName);
            } elseif (! $enabled && $target->hasRole($roleName)) {
                $target->removeRole($roleName);
            }
        }

        Notification::make()
            ->title("Tugas tambahan {$target->name} diperbarui")
            ->success()
            ->send();
    }
}
