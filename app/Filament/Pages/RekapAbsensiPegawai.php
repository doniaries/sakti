<?php

namespace App\Filament\Pages;

use App\Models\AbsensiHarian;
use App\Models\User;
use App\Services\AbsensiRekapService;
use BackedEnum;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View as SchemaView;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class RekapAbsensiPegawai extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|\UnitEnum|null $navigationGroup = 'Absensi';

    protected static ?string $navigationLabel = 'Rekap Absensi';

    protected static ?string $title = 'Rekap Absensi Pegawai';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.rekap-absensi-pegawai';

    public static function canAccess(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user !== null && (
            $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_kepegawaian', 'pengelola_absensi', 'pimpinan', 'pa', 'pptk', 'ppk'])
            || $user->isKepalaBidang()
        );
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('preview_cetak_rekap')
                ->label('Pratinjau & Simpan PDF')
                ->icon('heroicon-o-printer')
                ->color('primary')
                ->modalHeading('Pratinjau Rekap Absensi Pegawai')
                ->modalDescription('Periksa tampilan laporan sebelum mengunduh atau menyimpan ke PDF.')
                ->modalWidth(Width::Screen)
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Tutup')
                ->schema(function (): array {
                    $params = $this->getRekapExportParams();

                    return [
                        SchemaView::make('filament.components.rekap-absensi-preview')
                            ->viewData($params),
                    ];
                })
                ->extraModalFooterActions([
                    Action::make('download_rekap_pdf')
                        ->label('Unduh & Simpan PDF')
                        ->icon('heroicon-o-arrow-down-tray')
                        ->color('success')
                        ->action(function (): void {
                            $url = route('admin.rekap-absensi.cetak', array_filter(
                                $this->getRekapExportParams() + ['download' => 1],
                                fn ($v) => $v !== null && $v !== ''
                            ));
                            $this->js("window.location.href = '{$url}'");
                        }),
                ]),
        ];
    }

    private function getRekapExportParams(): array
    {
        $periode = $this->tableFilters['periode'] ?? [];

        return [
            'mode' => ($periode['mode'] ?? 'bulanan') === 'harian' ? 'harian' : 'bulanan',
            'tanggal' => ! empty($periode['tanggal']) ? Carbon::parse($periode['tanggal'])->toDateString() : now()->toDateString(),
            'tahun' => (int) ($periode['tahun'] ?? now()->format('Y')),
            'bulan' => (int) ($periode['bulan'] ?? now()->format('n')),
            'bidang_id' => $this->tableFilters['bidang_id']['value'] ?? null,
            'search' => trim((string) ($this->tableSearch ?? '')),
        ];
    }

    public function table(Table $table): Table
    {
        $periode = $this->tableFilters['periode'] ?? [];
        $mode = ($periode['mode'] ?? 'bulanan') === 'harian' ? 'harian' : 'bulanan';
        $tanggal = ! empty($periode['tanggal']) ? Carbon::parse($periode['tanggal'])->toDateString() : now()->toDateString();
        $tahun = (int) ($periode['tahun'] ?? now()->format('Y'));
        $bulan = (int) ($periode['bulan'] ?? now()->format('n'));

        $hariKerja = $mode === 'bulanan'
            ? AbsensiRekapService::hitungHariKerja(
                Carbon::create($tahun, $bulan > 0 ? $bulan : 1, 1)->startOfDay(),
                Carbon::create($tahun, $bulan > 0 ? $bulan : 12, 1)->endOfMonth()->endOfDay()
            )
            : 0;

        $tahunOptions = [];
        for ($y = (int) now()->format('Y'); $y >= 2024; $y--) {
            $tahunOptions[$y] = (string) $y;
        }

        $bulanOptions = [
            0 => 'Semua Bulan (Tahunan)',
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        $periodScope = function (Builder $q) use ($tahun, $bulan): void {
            $q->whereYear('tanggal', $tahun)
                ->when($bulan > 0, fn (Builder $mq) => $mq->whereMonth('tanggal', $bulan));
        };

        return $table
            ->query(function () use ($mode, $tanggal, $periodScope): Builder {
                $query = User::query()
                    ->bukanSuperAdmin()
                    ->with(['bidang:id,nama', 'jabatan:id,nama'])
                    ->where('aktif', true);

                if ($mode === 'harian') {
                    return $query->with([
                        'absensiHarian' => fn ($q) => $q->whereDate('tanggal', $tanggal),
                    ]);
                }

                return $query->withCount([
                    'absensiHarian as hadir_count' => fn (Builder $q) => $periodScope($q->where('status', 'hadir')),
                    'absensiHarian as terlambat_count' => fn (Builder $q) => $periodScope($q->where('status', 'terlambat')),
                    'absensiHarian as izin_count' => fn (Builder $q) => $periodScope($q->where('status', 'izin')),
                    'absensiHarian as sakit_count' => fn (Builder $q) => $periodScope($q->where('status', 'sakit')),
                    'absensiHarian as cuti_count' => fn (Builder $q) => $periodScope($q->where('status', 'cuti')),
                    'absensiHarian as dinas_luar_count' => fn (Builder $q) => $periodScope($q->where('status', 'dinas_luar')),
                    'absensiHarian as tidak_hadir_count' => fn (Builder $q) => $periodScope($q->where('status', 'tidak_hadir')),
                ]);
            })
            ->defaultSort('id')
            ->deferFilters(false)
            ->filtersLayout(FiltersLayout::AboveContent)
            ->filtersFormColumns(2)
            ->filters([
                Filter::make('periode')
                    ->label('Periode Rekap')
                    ->columns(3)
                    ->form([
                        Select::make('mode')
                            ->label('Tampilan')
                            ->options([
                                'harian' => 'Per Hari',
                                'bulanan' => 'Per Bulan',
                            ])
                            ->default('bulanan')
                            ->native(false)
                            ->live(),
                        DatePicker::make('tanggal')
                            ->label('Tanggal')
                            ->default(now()->toDateString())
                            ->displayFormat('d/m/Y')
                            ->maxDate(now())
                            ->native(false)
                            ->closeOnDateSelection()
                            ->visible(fn (Get $get): bool => $get('mode') === 'harian')
                            ->live(),
                        Select::make('tahun')
                            ->label('Tahun')
                            ->options($tahunOptions)
                            ->default((int) now()->format('Y'))
                            ->native(false)
                            ->visible(fn (Get $get): bool => $get('mode') !== 'harian')
                            ->live(),
                        Select::make('bulan')
                            ->label('Bulan')
                            ->options($bulanOptions)
                            ->default((int) now()->format('n'))
                            ->native(false)
                            ->visible(fn (Get $get): bool => $get('mode') !== 'harian')
                            ->live(),
                    ])
                    ->indicateUsing(function (array $data) use ($bulanOptions): ?string {
                        if (($data['mode'] ?? 'bulanan') === 'harian') {
                            $tgl = ! empty($data['tanggal']) ? Carbon::parse($data['tanggal'])->translatedFormat('d F Y') : now()->translatedFormat('d F Y');

                            return 'Per Hari: ' . $tgl;
                        }

                        $th = $data['tahun'] ?? now()->format('Y');
                        $bl = $bulanOptions[(int) ($data['bulan'] ?? now()->format('n'))] ?? '';

                        return trim("Per Bulan: {$bl} {$th}");
                    }),
                SelectFilter::make('bidang_id')
                    ->label('Bidang')
                    ->relationship('bidang', 'nama')
                    ->searchable()
                    ->preload()
                    ->placeholder('Semua Bidang'),
                SelectFilter::make('status_kepegawaian')
                    ->label('Status Kepegawaian')
                    ->options(\App\Enums\StatusKepegawaian::class),
                SelectFilter::make('lokasi_absens')
                    ->label('Lokasi Absen')
                    ->relationship('lokasiAbsens', 'nama', fn ($query) => $query->where('untuk_semua_pegawai', false)->orderBy('id'))
                    ->searchable()
                    ->preload(),
            ])
            ->columns($mode === 'harian' ? [
                TextColumn::make('name')
                    ->label('Pegawai')
                    ->searchable()
                    ->sortable()
                    ->description(fn (User $record): string => $record->jabatan?->nama ?? '-'),
                TextColumn::make('bidang.nama')
                    ->label('Bidang')
                    ->sortable()
                    ->default('-'),
                TextColumn::make('jam_masuk_harian')
                    ->label('Jam Masuk')
                    ->getStateUsing(fn (User $record): string => ($ab = $record->absensiHarian->first())?->jam_masuk ? substr((string) $ab->jam_masuk, 0, 5) : '-'),
                TextColumn::make('jam_pulang_harian')
                    ->label('Jam Pulang')
                    ->getStateUsing(fn (User $record): string => ($ab = $record->absensiHarian->first())?->jam_pulang ? substr((string) $ab->jam_pulang, 0, 5) : '-'),
                TextColumn::make('durasi_harian')
                    ->label('Jam Kerja')
                    ->getStateUsing(fn (User $record): string => ($ab = $record->absensiHarian->first()) ? AbsensiHarian::formatDurasiJamMenit($ab->hitungMenitKerjaEfektif()) : '-'),
                TextColumn::make('status_harian')
                    ->label('Status')
                    ->badge()
                    ->getStateUsing(function (User $record): string {
                        $status = $record->absensiHarian->first()?->status;
                        $val = $status instanceof \BackedEnum ? $status->value : (string) ($status ?? 'belum_absen');

                        return strtoupper(str_replace('_', ' ', $val));
                    })
                    ->color(function (string $state): string {
                        return match (strtolower($state)) {
                            'hadir' => 'success',
                            'terlambat' => 'warning',
                            'dinas luar' => 'info',
                            'izin', 'cuti', 'sakit' => 'primary',
                            'tidak hadir' => 'danger',
                            default => 'gray',
                        };
                    }),
            ] : [
                TextColumn::make('name')
                    ->label('Pegawai')
                    ->searchable()
                    ->sortable()
                    ->description(fn (User $record): string => $record->jabatan?->nama ?? '-'),
                TextColumn::make('bidang.nama')
                    ->label('Bidang')
                    ->sortable()
                    ->default('-'),
                TextColumn::make('hadir_count')
                    ->label('Hadir')
                    ->alignCenter()
                    ->badge()
                    ->color('success')
                    ->sortable(),
                TextColumn::make('terlambat_count')
                    ->label('Telat')
                    ->alignCenter()
                    ->badge()
                    ->color('warning')
                    ->sortable(),
                TextColumn::make('izin_count')
                    ->label('Izin')
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('sakit_count')
                    ->label('Sakit')
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('cuti_count')
                    ->label('Cuti')
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('dinas_luar_count')
                    ->label('DL')
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('tidak_hadir_count')
                    ->label('Alpa')
                    ->alignCenter()
                    ->badge()
                    ->color(fn ($state): string => (int) $state > 0 ? 'danger' : 'gray')
                    ->sortable(),
                TextColumn::make('persentase')
                    ->label('Kehadiran')
                    ->alignCenter()
                    ->badge()
                    ->getStateUsing(function (User $record) use ($hariKerja): string {
                        $masuk = (int) $record->hadir_count + (int) $record->terlambat_count + (int) $record->dinas_luar_count;
                        $persen = $hariKerja > 0 ? min(100, (int) round(($masuk / $hariKerja) * 100)) : 0;

                        return "{$persen}%";
                    })
                    ->color(fn (string $state): string => (int) rtrim($state, '%') >= 80 ? 'success' : ((int) rtrim($state, '%') >= 50 ? 'warning' : 'danger')),
            ]);
    }
}
