<?php

namespace App\Filament\Pages;

use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;

class JadwalWfhPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|\UnitEnum|null $navigationGroup = 'Absensi';

    protected static ?string $navigationLabel = 'Jadwal WFH Jumat';

    protected static ?string $title = 'Jadwal WFH Jumat (50:50)';

    protected static ?int $navigationSort = 6;

    protected string $view = 'filament.pages.jadwal-wfh-page';

    public string $activeTab = 'semua';

    public static function canAccess(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user !== null && $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_kepegawaian', 'pengelola_absensi']);
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
        $this->resetPage();
    }

    /**
     * Ambil daftar pegawai aktif non-superadmin dan non-eselon (JF & Staf).
     *
     * @return \Illuminate\Support\Collection<int, User>
     */
    public static function getEligiblePegawais(?string $tanggal = null)
    {
        static $cachedByDate = [];
        $targetDate = $tanggal ?: (self::getActiveFridayInfo()['tanggal_date'] ?? now('Asia/Jakarta')->toDateString());

        if (isset($cachedByDate[$targetDate])) {
            return $cachedByDate[$targetDate];
        }

        $kepalaBidangIds = \App\Models\Bidang::query()
            ->whereNotNull('kepala_id')
            ->pluck('kepala_id')
            ->all();

        $cutiUserIds = \App\Models\PengajuanIzin::query()
            ->whereNotIn('status', ['ditolak', 'tidak_disetujui', 'dibatalkan', 'draft'])
            ->whereHas('jenisIzin', fn ($q) => $q->where('kategori', 'cuti'))
            ->whereDate('tanggal_mulai', '<=', $targetDate)
            ->whereDate('tanggal_selesai', '>=', $targetDate)
            ->pluck('user_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->all();

        $cachedByDate[$targetDate] = User::query()
            ->bukanSuperAdmin()
            ->where('aktif', true)
            ->when(! empty($cutiUserIds), fn ($q) => $q->whereNotIn('id', $cutiUserIds))
            ->with(['jabatan:id,nama', 'bidang:id,nama', 'roles:id,name'])
            ->orderBy('bidang_id')
            ->orderBy('name')
            ->get()
            ->reject(function (User $u) use ($kepalaBidangIds): bool {
                if (in_array($u->id, $kepalaBidangIds, true)) {
                    return true;
                }

                if ($u->hasAnyRole(['pa', 'kadis', 'sekretaris', 'kabid', 'kepala_bidang', 'pegawai_kontrak'])) {
                    return true;
                }

                $statusVal = $u->status_kepegawaian instanceof \BackedEnum
                    ? (string) $u->status_kepegawaian->value
                    : (string) ($u->status_kepegawaian ?? '');

                if ($statusVal === \App\Enums\StatusKepegawaian::KONTRAK->value) {
                    return true;
                }

                $jabatanNama = strtolower((string) ($u->jabatan?->nama ?? ''));

                return str_contains($jabatanNama, 'kepala dinas')
                    || str_contains($jabatanNama, 'sekretaris')
                    || str_contains($jabatanNama, 'kepala bidang');
            })
            ->values();

        return $cachedByDate[$targetDate];
    }

    public static function getActiveFridayInfo(): array
    {
        $now = now('Asia/Jakarta');
        $startOfMonth = $now->copy()->startOfMonth();
        $firstFriday = $startOfMonth->isFriday()
            ? $startOfMonth->copy()
            : $startOfMonth->copy()->next(\Carbon\Carbon::FRIDAY);
        $jumatMinggu2 = $firstFriday->copy()->addWeek();
        $jumatMinggu3 = $firstFriday->copy()->addWeeks(2);

        $isMinggu2 = $now->lte($jumatMinggu2->copy()->endOfDay());
        $isEvenMonth = ($now->month % 2) === 0;

        $wfhGroup = $isMinggu2
            ? ($isEvenMonth ? 'A' : 'B')
            : ($isEvenMonth ? 'B' : 'A');

        return [
            'minggu_ke' => $isMinggu2 ? 2 : 3,
            'wfh_group' => $wfhGroup,
            'wfo_group' => $wfhGroup === 'A' ? 'B' : 'A',
            'tanggal_date' => ($isMinggu2 ? $jumatMinggu2 : $jumatMinggu3)->toDateString(),
            'tanggal_label' => ($isMinggu2 ? $jumatMinggu2 : $jumatMinggu3)->translatedFormat('d F Y'),
        ];
    }

    public static function submitForApproval(
        ?int $userId = null,
        ?string $tanggalJumat = null,
        ?int $mingguKe = null,
        ?string $wfhGroup = null,
    ): \App\Models\JadwalWfhApproval {
        $info = self::getActiveFridayInfo();
        $targetDate = $tanggalJumat ?: $info['tanggal_date'];
        $targetMinggu = $mingguKe ?? (int) $info['minggu_ke'];
        $targetGroup = strtoupper((string) ($wfhGroup ?: $info['wfh_group']));

        $existing = \App\Models\JadwalWfhApproval::whereDate('tanggal_jumat', $targetDate)->first();
        if ($existing && in_array($existing->status, ['menunggu', 'disetujui'], true)) {
            return $existing;
        }

        $approval = \App\Models\JadwalWfhApproval::updateOrCreate(
            ['tanggal_jumat' => $targetDate],
            [
                'minggu_ke' => $targetMinggu,
                'wfh_group' => $targetGroup,
                'status' => 'menunggu',
                'diajukan_oleh' => $userId ?? Auth::id(),
                'disetujui_oleh' => null,
                'disetujui_at' => null,
                'catatan' => null,
            ]
        );

        self::notifyKadis($approval);

        return $approval;
    }

    public static function notifyKadis(\App\Models\JadwalWfhApproval $approval): void
    {
        $instansi = \App\Models\Instansi::first();
        $kadis = $instansi?->kepala_id
            ? User::whereKey($instansi->kepala_id)->get()
            : User::whereHas('roles', fn ($q) => $q->whereIn('name', ['pa', 'kadis']))->get();

        if ($kadis->isNotEmpty()) {
            $tanggalLabel = $approval->tanggal_jumat->translatedFormat('d F Y');
            \App\Services\PushNotificationService::sendToUsers(
                $kadis,
                'Persetujuan Jadwal WFH Jumat',
                "Jadwal WFH Jumat, {$tanggalLabel} (Grup {$approval->wfh_group}) menunggu persetujuan Anda.",
                ['url' => route('mobile.persetujuan')],
                'warning'
            );
        }
    }

    public static function rotateGroups(): int
    {
        $pegawais = self::getEligiblePegawais()->filter(fn (User $u): bool => in_array(strtoupper((string) $u->wfh_group), ['A', 'B'], true));
        $count = 0;

        foreach ($pegawais as $user) {
            $next = strtoupper((string) $user->wfh_group) === 'A' ? 'B' : 'A';
            $user->update(['wfh_group' => $next]);
            $count++;
        }

        return $count;
    }

    public static function splitEvenly(): int
    {
        $pegawais = self::getEligiblePegawais();
        $totalA = 0;
        $totalB = 0;

        foreach ($pegawais->groupBy('bidang_id') as $groupUsers) {
            $startWithA = $totalA <= $totalB;

            foreach ($groupUsers->values() as $idx => $user) {
                $isA = $startWithA ? ($idx % 2 === 0) : ($idx % 2 !== 0);
                $group = $isA ? 'A' : 'B';
                $user->update(['wfh_group' => $group]);

                if ($group === 'A') {
                    $totalA++;
                } else {
                    $totalB++;
                }
            }
        }

        return $pegawais->count();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('bagi_rata')
                ->label('Bagi Rata 50:50')
                ->icon('heroicon-o-scale')
                ->color('info')
                ->tooltip('Gunakan jika ada pegawai baru, pindah bidang, atau pensiun agar komposisi Grup A & B per bidang kembali seimbang.')
                ->requiresConfirmation()
                ->modalHeading('Bagi Rata Pegawai 50:50')
                ->modalDescription('Seluruh JF & Staf aktif (non-eselon & non-geopark) akan dibagi rata 50:50 per bidang ke Grup A dan Grup B. Gunakan saat ada pegawai baru, mutasi/pindah bidang, atau pensiun.')
                ->action(function (): void {
                    $count = self::splitEvenly();
                    $this->flushCachedTableRecords();
                    Notification::make()
                        ->title("Berhasil membagi {$count} pegawai ke Grup A & B")
                        ->success()
                        ->send();
                }),

            Action::make('ajukan_kadis')
                ->label(function (): string {
                    $status = \App\Models\JadwalWfhApproval::whereDate('tanggal_jumat', self::getActiveFridayInfo()['tanggal_date'])->value('status');

                    return match ($status) {
                        'menunggu' => 'Menunggu Persetujuan Kadis',
                        'disetujui' => 'Sudah Disetujui Kadis',
                        default => 'Ajukan Persetujuan Kadis',
                    };
                })
                ->icon('heroicon-o-paper-airplane')
                ->color('success')
                ->disabled(fn (): bool => in_array(
                    \App\Models\JadwalWfhApproval::whereDate('tanggal_jumat', self::getActiveFridayInfo()['tanggal_date'])->value('status'),
                    ['menunggu', 'disetujui'],
                    true
                ))
                ->requiresConfirmation()
                ->modalHeading('Ajukan Persetujuan Kepala Dinas')
                ->modalDescription('Jadwal WFH Jumat aktif akan dikirim ke menu Persetujuan SAKTI Mobile Kepala Dinas.')
                ->action(function (): void {
                    self::submitForApproval();
                    Notification::make()
                        ->title('Pengajuan Jadwal WFH dikirim ke Kepala Dinas')
                        ->success()
                        ->send();
                }),

            Action::make('cetak_jadwal')
                ->label('Print Preview / Cetak')
                ->icon('heroicon-o-printer')
                ->color('gray')
                ->url(route('cetak.jadwal-wfh'), shouldOpenInNewTab: true),
        ];
    }

    public function table(Table $table): Table
    {
        $eligibleIds = self::getEligiblePegawais()->pluck('id')->all();
        $info = self::getActiveFridayInfo();

        return $table
            ->query(fn (): Builder => User::query()
                ->whereKey($eligibleIds ?: [0])
                ->with(['jabatan:id,nama', 'bidang:id,nama'])
                ->when($this->activeTab === 'wfh', fn (Builder $q): Builder => $q->where('wfh_group', $info['wfh_group']))
                ->when($this->activeTab === 'wfo', fn (Builder $q): Builder => $q->where('wfh_group', $info['wfo_group']))
                ->when($this->activeTab === 'A', fn (Builder $q): Builder => $q->where('wfh_group', 'A'))
                ->when($this->activeTab === 'B', fn (Builder $q): Builder => $q->where('wfh_group', 'B'))
                ->when($this->activeTab === 'kosong', fn (Builder $q): Builder => $q->whereNull('wfh_group'))
            )
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Pegawai')
                    ->searchable()
                    ->sortable()
                    ->description(fn (User $record): string => $record->nip ?: '-'),
                TextColumn::make('jabatan.nama')
                    ->label('Jabatan')
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('bidang.nama')
                    ->label('Bidang')
                    ->placeholder('-')
                    ->sortable(),
                TextColumn::make('wfh_group')
                    ->label('Grup WFH')
                    ->badge()
                    ->color(fn ($state): string => match (strtoupper((string) $state)) {
                        'A' => 'info',
                        'B' => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn ($state): string => match (strtoupper((string) $state)) {
                        'A' => 'Grup A (Minggu 2)',
                        'B' => 'Grup B (Minggu 3)',
                        default => 'Belum Diatur',
                    }),
            ])
            ->recordActions([
                Action::make('set_grup')
                    ->label('Ubah Grup')
                    ->icon('heroicon-m-pencil-square')
                    ->color('primary')
                    ->fillForm(fn (User $record): array => ['wfh_group' => $record->wfh_group])
                    ->schema([
                        Select::make('wfh_group')
                            ->label('Grup WFH Jumat')
                            ->options([
                                'A' => 'Grup A (Jumat Minggu ke-2)',
                                'B' => 'Grup B (Jumat Minggu ke-3)',
                            ])
                            ->placeholder('Kosongkan (Tidak ikut jadwal WFH)'),
                    ])
                    ->action(function (User $record, array $data): void {
                        $record->update(['wfh_group' => $data['wfh_group'] ?: null]);
                        $this->flushCachedTableRecords();
                    }),
            ])
            ->toolbarActions([
                BulkAction::make('set_grup_massal')
                    ->label('Atur Grup WFH')
                    ->icon('heroicon-o-calendar-days')
                    ->schema([
                        Select::make('wfh_group')
                            ->label('Pilih Grup WFH')
                            ->options([
                                'A' => 'Grup A (Jumat Minggu ke-2)',
                                'B' => 'Grup B (Jumat Minggu ke-3)',
                            ])
                            ->placeholder('Kosongkan'),
                    ])
                    ->action(function (Collection $records, array $data): void {
                        $group = $data['wfh_group'] ?: null;
                        $records->each(fn (User $u) => $u->update(['wfh_group' => $group]));
                        $this->flushCachedTableRecords();
                    })
                    ->deselectRecordsAfterCompletion(),
            ]);
    }
}
