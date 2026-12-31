<?php

namespace App\Filament\Resources\MasterSubKegiatans\Pages;

use App\Filament\Resources\KodeRekenings\KodeRekeningResource;
use App\Filament\Resources\MasterKegiatans\MasterKegiatanResource;
use App\Filament\Resources\MasterPrograms\MasterProgramResource;
use App\Filament\Resources\MasterSubKegiatans\MasterSubKegiatanResource;
use App\Filament\Resources\PengajuanSpjs\PengajuanSpjResource;
use App\Models\Bidang;
use App\Models\MasterSubKegiatan;
use App\Models\User;
use App\Services\Rka\SipdRkaImporterService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use ZeeshanTariq\FilamentStickyColumns\Concerns\InteractsWithStickyableColumns;

class ListMasterSubKegiatans extends ListRecords
{
    use InteractsWithStickyableColumns;

    protected static string $resource = MasterSubKegiatanResource::class;

    /**
     * Filter Tab Bidang di Header Tabel untuk kemudahan navigasi & menghilangkan filter dropdown yang berantakan.
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        /** @var \App\Models\User|null $user */
        $user = \Illuminate\Support\Facades\Auth::user();
        $isGlobal = $user && $user->canViewAllBidangKeuangan();

        $rawTahun = request()->query('tahun');
        if (! filled($rawTahun) && request()->is('livewire/*') && request()->header('Referer')) {
            $refQuery = [];
            parse_str(parse_url(request()->header('Referer'), PHP_URL_QUERY) ?? '', $refQuery);
            $rawTahun = $refQuery['tahun'] ?? null;
        }
        $selectedTahun = filled($rawTahun) ? (int) $rawTahun : \App\Models\PengaturanAplikasi::getTahunAnggaranAktif();

        // 1. Khusus JF: Hanya tampilkan tab tugasnya sendiri
        if (! $isGlobal && $user && $user->hasRole('jf') && ! $user->hasRole('pptk')) {
            $userBidangId = (int) ($user->bidang_id ?: (\App\Models\Bidang::where('kepala_id', $user->id)->value('id') ?? 0));
            $count = MasterSubKegiatan::where('tahun_anggaran', (int) $selectedTahun)
                ->where(function ($q) use ($user, $userBidangId) {
                    $q->where('jf_id', $user->id);
                    if ($userBidangId > 0) {
                        $q->orWhere(function ($subQ) use ($userBidangId, $user) {
                            $subQ->whereHas('kegiatan', fn($kq) => $kq->where('bidang_id', $userBidangId))
                                ->where(fn($sq) => $sq->whereNull('jf_id')->orWhere('jf_id', $user->id));
                        });
                    }
                })
                ->count();

            return [
                'tugas_saya' => Tab::make('Sub Kegiatan')
                    ->icon('heroicon-m-user')
                    ->badge($count)
                    ->modifyQueryUsing(fn(Builder $query) => $query->where('jf_id', $user->id)),
            ];
        }

        // 2. PPTK / Kepala Bidang: Tampilkan HANYA tab nama bidangnya saja
        if (! $isGlobal && $user?->bidang_id) {
            $bidang = Bidang::find($user->bidang_id);
            if ($bidang) {
                $icon = match ($bidang->slug) {
                    'sekretariat' => 'heroicon-m-building-office',
                    'pemasaran-pariwisata', 'bidang-pemasaran-pariwisata' => 'heroicon-m-megaphone',
                    'pengembangan-destinasi-pariwisata' => 'heroicon-m-map-pin',
                    'pemuda-dan-olahraga' => 'heroicon-m-trophy',
                    default => 'heroicon-m-briefcase',
                };

                $count = MasterSubKegiatan::where('tahun_anggaran', (int) $selectedTahun)
                    ->whereHas('kegiatan', fn($q) => $q->where('bidang_id', $bidang->id))
                    ->count();

                return [
                    $bidang->slug ?: 'bidang_' . $bidang->id => Tab::make($bidang->nama)
                        ->icon($icon)
                        ->badge($count)
                        ->modifyQueryUsing(fn(Builder $query) => $query->whereHas('kegiatan', fn($q) => $q->where('bidang_id', $bidang->id))),
                ];
            }
        }

        $baseQuery = MasterSubKegiatan::query()->where('tahun_anggaran', (int) $selectedTahun);

        $tabs = [
            'semua' => Tab::make('Semua')
                ->icon('heroicon-m-squares-2x2')
                ->badge($baseQuery->count()),
        ];

        $bidangQuery = Bidang::query()->orderBy('nama');
        $bidangs = $bidangQuery->get();

        $countsPerBidang = MasterSubKegiatan::query()
            ->join('master_kegiatan', 'master_sub_kegiatan.kegiatan_id', '=', 'master_kegiatan.id')
            ->where('master_sub_kegiatan.tahun_anggaran', (int) $selectedTahun)
            ->groupBy('master_kegiatan.bidang_id')
            ->selectRaw('master_kegiatan.bidang_id, count(*) as aggregate')
            ->pluck('aggregate', 'bidang_id');

        foreach ($bidangs as $bidang) {
            $icon = match ($bidang->slug) {
                'sekretariat' => 'heroicon-m-building-office',
                'pemasaran-pariwisata', 'bidang-pemasaran-pariwisata' => 'heroicon-m-megaphone',
                'pengembangan-destinasi-pariwisata' => 'heroicon-m-map-pin',
                'pemuda-dan-olahraga' => 'heroicon-m-trophy',
                default => 'heroicon-m-briefcase',
            };

            $count = (int) ($countsPerBidang[$bidang->id] ?? 0);

            $tabs[$bidang->slug ?: 'bidang_' . $bidang->id] = Tab::make($bidang->nama)
                ->icon($icon)
                ->badge($count)
                ->modifyQueryUsing(fn(Builder $query) => $query->whereHas('kegiatan', fn($q) => $q->where('bidang_id', $bidang->id)));
        }

        $countBelumAdaBidang = (clone $baseQuery)->where(function ($q) {
            $q->whereDoesntHave('kegiatan')
                ->orWhereHas('kegiatan', fn($kq) => $kq->whereNull('bidang_id'));
        })->count();

        if ($countBelumAdaBidang > 0) {
            $tabs['belum_ada_bidang'] = Tab::make('Belum Ditugaskan Bidang')
                ->icon('heroicon-m-exclamation-triangle')
                ->badge($countBelumAdaBidang)
                ->badgeColor('warning')
                ->modifyQueryUsing(fn(Builder $query) => $query->where(function ($q) {
                    $q->whereDoesntHave('kegiatan')
                        ->orWhereHas('kegiatan', fn($kq) => $kq->whereNull('bidang_id'));
                }));
        }

        return $tabs;
    }

    protected function getHeaderWidgets(): array
    {
        return [
            \App\Filament\Resources\MasterSubKegiatans\Widgets\SubKegiatanAnggaranOverviewWidget::class,
        ];
    }

    protected function getHeaderActions(): array
    {
        $tahunAktif = (int) \App\Models\PengaturanAplikasi::getTahunAnggaranAktif();
        $hasData = MasterSubKegiatan::where('tahun_anggaran', $tahunAktif)->exists();
        $isAllLocked = $hasData && ! MasterSubKegiatan::where('tahun_anggaran', $tahunAktif)->where('is_locked', false)->exists();

        return [
            Action::make('global_lock_dpa')
                ->label($isAllLocked ? "Buka Kunci DPA ({$tahunAktif})" : "Kunci DPA ({$tahunAktif})")
                ->icon($isAllLocked ? 'heroicon-o-lock-open' : 'heroicon-o-lock-closed')
                ->color($isAllLocked ? 'success' : 'danger')
                ->visible(fn(): bool => auth()->user()?->hasRole('super_admin') ?? false)
                ->requiresConfirmation()
                ->modalHeading($isAllLocked ? "Buka Kunci Seluruh Sub Kegiatan Tahun {$tahunAktif}?" : "Kunci Seluruh Sub Kegiatan Tahun {$tahunAktif}?")
                ->modalDescription($isAllLocked
                    ? "Tindakan ini akan membuka proteksi seluruh Sub Kegiatan Tahun Anggaran {$tahunAktif} agar data belanja RKA dapat disesuaikan / dilakukan pergeseran anggaran."
                    : "Tindakan ini akan mengunci seluruh Sub Kegiatan Tahun Anggaran {$tahunAktif} sehingga data pagu RKA terlindungi dari perubahan sesuai DPA resmi.")
                ->modalSubmitActionLabel($isAllLocked ? 'Ya, Buka Kunci DPA' : 'Ya, Kunci DPA Sekarang')
                ->action(function () use ($tahunAktif, $isAllLocked): void {
                    $newStatus = ! $isAllLocked;

                    $affected = MasterSubKegiatan::where('tahun_anggaran', $tahunAktif)
                        ->update(['is_locked' => $newStatus]);

                    Notification::make()
                        ->title($newStatus ? "Berhasil Mengunci Seluruh DPA ({$tahunAktif})" : "Berhasil Membuka Kunci Seluruh DPA ({$tahunAktif})")
                        ->body($newStatus
                            ? "Sebanyak {$affected} Sub Kegiatan Tahun {$tahunAktif} berhasil dikunci dan diproteksi sesuai DPA resmi."
                            : "Sebanyak {$affected} Sub Kegiatan Tahun {$tahunAktif} berhasil dibuka untuk mode pergeseran anggaran.")
                        ->color($newStatus ? 'danger' : 'success')
                        ->send();

                    $this->redirect(static::getResource()::getUrl('index'), navigate: true);
                }),

            CreateAction::make()
                ->label('Tambah Sub Kegiatan')
                ->icon('heroicon-o-plus-circle')
                ->color('primary')
                ->visible(fn() => static::getResource()::canCreate() && ! $isAllLocked),

            Action::make('import_pdf_rka')
                ->label('Import RKA/DPA (PDF SIPD)')
                ->icon('heroicon-o-document-arrow-up')
                ->color('success')
                ->slideOver()
                ->modalWidth(\Filament\Support\Enums\Width::TwoExtraLarge)
                ->visible(fn() => static::getResource()::canCreate() && ! $isAllLocked)
                ->modalHeading('Import RKA/DPA Sub Kegiatan dari PDF SIPD RI')
                ->modalDescription('Unggah dokumen resmi "Cetak RKA Rincian Belanja" format PDF yang diunduh langsung dari portal SIPD RI. Sistem otomatis mengekstrak Program, Kegiatan, Sub Kegiatan, dan seluruh rincian belanja.')
                ->modalSubmitActionLabel('Mulai Ekstraksi & Import')
                ->schema([
                    FileUpload::make('file_pdf')
                        ->label('Dokumen PDF RKA / DPA SIPD')
                        ->acceptedFileTypes(['application/pdf'])
                        ->disk('public')
                        ->directory('temp_rka_imports')
                        ->multiple()
                        ->maxFiles(50)
                        ->maxSize(10240)
                        ->getUploadedFileNameForStorageUsing(fn(\Livewire\Features\SupportFileUploads\TemporaryUploadedFile $file): string => (string) \Illuminate\Support\Str::uuid() . '.pdf')
                        ->helperText('Format PDF resmi SIPD RI. Anda dapat memilih banyak berkas sekaligus (Maksimal 50 berkas, 10 MB per berkas).')
                        ->required(),

                    \Filament\Schemas\Components\Grid::make(['default' => 1, 'md' => 2])
                        ->schema([
                            Select::make('tahun_anggaran')
                                ->label('Tahun Anggaran Tujuan')
                                ->options([
                                    2025 => '2025',
                                    2026 => '2026',
                                    2027 => '2027',
                                    2028 => '2028',
                                ])
                                ->default(fn () => \App\Models\PengaturanAplikasi::getTahunAnggaranAktif())
                                ->required()
                                ->helperText('Pastikan sesuai tahun pada dokumen PDF RKA/DPA agar data tidak tercampur.'),

                            Select::make('bidang_id')
                                ->label('Bidang Pengampu')
                                ->options(fn() => Bidang::pluck('nama', 'id')->all())
                                ->placeholder('Pilih Bidang Pengampu')
                                ->helperText('Pilih Bidang yang menaungi Sub Kegiatan ini.')
                                ->live()
                                ->afterStateUpdated(fn(Set $set) => $set('jf_id', null)),

                            Select::make('jf_id')
                                ->label('Penanggung Jawab (JF)')
                                ->placeholder(fn(Get $get) => empty($get('bidang_id')) ? 'Pilih Bidang terlebih dahulu' : 'Pilih Pejabat Fungsional (JF)')
                                ->options(function (Get $get): array {
                                    $bidangId = $get('bidang_id');
                                    if (! $bidangId) {
                                        return [];
                                    }

                                    $query = User::query()
                                        ->where('aktif', true)
                                        ->whereIn('eselon', [\App\Enums\Eselon::IV_A, \App\Enums\Eselon::IV_B, 'IV.a', 'IV.b'])
                                        ->whereDoesntHave('roles', fn($q) => $q->whereIn('name', ['pa', 'ppk']));

                                    $hasInBidang = (clone $query)->where('bidang_id', $bidangId)->exists();
                                    if ($hasInBidang) {
                                        $query->where('bidang_id', $bidangId);
                                    }

                                    return $query->orderBy('id')
                                        ->get()
                                        ->mapWithKeys(function (User $u) {
                                            $eselonVal = $u->eselon instanceof \App\Enums\Eselon ? $u->eselon->value : (string) $u->eselon;
                                            $jabatan = $u->jabatan?->nama ? " - {$u->jabatan->nama}" : '';
                                            return [$u->id => "{$u->name} (Eselon {$eselonVal}{$jabatan})"];
                                        })
                                        ->all();
                                })
                                ->searchable()
                                ->preload()
                                ->helperText('Hanya menampilkan Pejabat Fungsional (JF) Eselon IV.')
                                ->nullable(),

                            Toggle::make('timpa_jika_ada')
                                ->label('Perbarui jika sudah pernah diimpor (Revisi RKA)')
                                ->default(false)
                                ->helperText('Jika nonaktif, dokumen yang sudah ada otomatis dilewati.'),
                        ]),
                ])
                ->action(function (array $data): void {
                    $rawFiles = $data['file_pdf'] ?? [];
                    $fileList = is_array($rawFiles) ? array_values($rawFiles) : [$rawFiles];
                    $fileList = array_filter($fileList);

                    if (empty($fileList)) {
                        Notification::make()->title('File PDF tidak ditemukan')->danger()->send();
                        return;
                    }

                    $targetBidangId = filled($data['bidang_id'] ?? null) ? (int) $data['bidang_id'] : null;
                    $targetJfId = filled($data['jf_id'] ?? null) ? (int) $data['jf_id'] : null;
                    $targetTahun = filled($data['tahun_anggaran'] ?? null) ? (int) $data['tahun_anggaran'] : null;
                    $allowOverwrite = (bool) ($data['timpa_jika_ada'] ?? false);

                    $successCount = 0;
                    $skippedCount = 0;
                    $errorCount = 0;
                    $details = [];

                    foreach ($fileList as $filePath) {
                        $path = Storage::disk('public')->path($filePath);
                        try {
                            $result = SipdRkaImporterService::import($path, true, $targetBidangId, $allowOverwrite, $targetJfId, $targetTahun);
                            $successCount++;
                            $existingNote = ! empty($result['existing_info'])
                                ? ' | ℹ️ ' . implode(', ', $result['existing_info']) . ' (tidak digandakan)'
                                : '';
                            $details[] = "✅ [{$result['kode_sub_kegiatan']}] {$result['sub_kegiatan']} ({$result['imported_items']} item - Rp " . number_format($result['total_pagu'], 0, ',', '.') . "){$existingNote}";
                        } catch (\DomainException $e) {
                            $skippedCount++;
                            $details[] = "⚠️ " . $e->getMessage();
                        } catch (\Throwable $e) {
                            $errorCount++;
                            $details[] = "❌ " . basename($filePath) . ": " . $e->getMessage();
                        } finally {
                            if (file_exists($path)) {
                                @unlink($path);
                            }
                        }
                    }

                    if ($successCount > 0) {
                        $bodyMsg = "Berhasil memproses {$successCount} dokumen Sub Kegiatan.";
                        if ($skippedCount > 0) {
                            $bodyMsg .= " ({$skippedCount} dilewati karena sudah ada).";
                        }
                        if ($errorCount > 0) {
                            $bodyMsg .= " ({$errorCount} gagal diproses).";
                        }

                        Notification::make()
                            ->title("Import RKA/DPA Selesai ({$successCount}/" . count($fileList) . " Berhasil)")
                            ->body($bodyMsg . "\n\n" . implode("\n", array_slice($details, 0, 5)) . (count($details) > 5 ? "\n... dan " . (count($details) - 5) . " lainnya." : ''))
                            ->success()
                            ->persistent()
                            ->send();
                    } elseif ($skippedCount > 0 && $errorCount === 0) {
                        Notification::make()
                            ->title('Data DPA Sudah Ada di Sistem!')
                            ->body("Seluruh ({$skippedCount}) dokumen sudah ada sebelumnya:\n\n" . implode("\n", array_slice($details, 0, 5)))
                            ->warning()
                            ->persistent()
                            ->send();
                    } else {
                        Notification::make()
                            ->title('Gagal Mengimpor Dokumen')
                            ->body(implode("\n", array_slice($details, 0, 5)))
                            ->danger()
                            ->persistent()
                            ->send();
                    }
                }),
        ];
    }
}
