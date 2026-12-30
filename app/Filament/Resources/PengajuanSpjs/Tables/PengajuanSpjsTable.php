<?php

namespace App\Filament\Resources\PengajuanSpjs\Tables;

use App\Models\Bidang;
use App\Models\PengajuanSpj;
use App\Services\Spj\SpjWorkflowService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class PengajuanSpjsTable
{
    /**
     * Resolusi icon adaptif: menggunakan FontAwesome jika package terinstal di vendor server,
     * dengan graceful fallback ke Heroicons bawaan Filament jika composer install belum dijalankan di server.
     */
    protected static function safeIcon(string $faIcon, string $heroicon): string
    {
        static $hasFontAwesome = null;
        $hasFontAwesome ??= class_exists(\OwenVoke\BladeFontAwesome\BladeFontAwesomeServiceProvider::class);

        return $hasFontAwesome ? $faIcon : $heroicon;
    }

    protected static function canProcessStage(PengajuanSpj $record): bool
    {
        if (in_array($record->status, ['draft', 'disetujui', 'dicairkan', 'ditolak'], true)) {
            return false;
        }

        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        if (! $user) {
            return false;
        }

        if ($user->hasAnyRole(['super_admin', 'admin'])) {
            return true;
        }

        $anggaranRole = $user->anggaran_role instanceof \App\Enums\AnggaranRole
            ? $user->anggaran_role->value
            : $user->anggaran_role;

        $isPptkThisRecord = ($user->hasRole('pptk') || $anggaranRole === 'PPTK')
            && ($user->id === $record->pptk_user_id || ((int) $user->bidang_id > 0 && (int) $user->bidang_id === (int) $record->bidang_id) || (int) $record->bidang?->kepala_id === (int) $user->id);

        return match ($record->status) {
            'diajukan' => $isPptkThisRecord,
            'menunggu_realisasi', 'revisi_pptk', 'siap_ttd_kadis' => $user->hasAnyRole(['jf', 'pegawai', 'operator_keuangan_bidang']) || $user->id === $record->user_id,
            'menunggu_verifikasi_pptk' => $isPptkThisRecord,
            'menunggu_verifikasi_ppk', 'revisi_ppk' => $user->hasRole('ppk') || $anggaranRole === 'PPK' || $user->id === $record->ppk_user_id,
            'menunggu_persetujuan_pa', 'revisi_pa' => $user->hasRole('pa') || $anggaranRole === 'PA' || $user->id === $record->pa_user_id,
            'menunggu_verifikasi_bendahara', 'revisi_bendahara' => $user->hasRole('bendahara') || $anggaranRole === 'BENDAHARA' || $user->id === $record->bendahara_user_id,
            default => true,
        };
    }

    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query, Table $table): Builder {
                $query->with([
                    'bidang:id,nama',
                    'kegiatan:id,nama_kegiatan',
                    'subKegiatan:id,nama_sub_kegiatan',
                    'user:id,name',
                ]);

                /** @var \App\Models\User|null $user */
                $user = Auth::user();
                if ($user && ! $user->canViewAllBidangKeuangan()) {
                    $userBidangId = (int) ($user->bidang_id ?: (Bidang::where('kepala_id', $user->id)->value('id') ?? 0));
                    $query->where(function (Builder $q) use ($user, $userBidangId) {
                        if ($userBidangId > 0) {
                            $q->where('bidang_id', $userBidangId);
                        }
                        $q->orWhere('user_id', $user->id);
                    });
                }

                // Sinkronisasi filter bidang, bulan, dan tanggal dari parameter URL / Tab Widget (sesuai Rule 8 AGENTS.md)
                $livewire = $table->getLivewire();
                $livewireFilters = property_exists($livewire, 'tableFilters') ? $livewire->tableFilters : null;

                $selectedBidang = request()->query('bidang')
                    ?? data_get(request()->query('filters'), 'bidang_id.value')
                    ?? data_get(request()->query('tableFilters'), 'bidang_id.value')
                    ?? data_get($livewireFilters, 'bidang_id.value');

                $rawBulan = request()->query('bulan');
                $selectedStatus = request()->query('status');
                $selectedTanggal = request()->query('tanggal');

                // Khusus saat request internal Livewire AJAX, sinkronkan dari URL aktif (Referer) jika parameter query belum ada
                if (request()->is('livewire/*') && request()->header('Referer')) {
                    $refererQuery = [];
                    parse_str(parse_url(request()->header('Referer'), PHP_URL_QUERY) ?? '', $refererQuery);
                    if (! request()->has('bidang')) {
                        $selectedBidang = $selectedBidang ?? ($refererQuery['bidang']
                            ?? data_get($refererQuery, 'filters.bidang_id.value')
                            ?? data_get($refererQuery, 'tableFilters.bidang_id.value'));
                    }
                    if (! request()->has('bulan')) {
                        $rawBulan = $rawBulan ?? ($refererQuery['bulan'] ?? null);
                    }
                    if (! request()->has('status')) {
                        $selectedStatus = $selectedStatus ?? ($refererQuery['status'] ?? null);
                    }
                    if (! request()->has('tanggal')) {
                        $selectedTanggal = $selectedTanggal ?? ($refererQuery['tanggal'] ?? null);
                    }
                }

                // Default bulan adalah bulan aktif saat ini kecuali pengguna memilih 'all'
                if (filled($selectedTanggal)) {
                    $selectedBulan = (int) date('n', strtotime($selectedTanggal));
                } else {
                    $selectedBulan = match (true) {
                        $rawBulan === 'all' => null,
                        filled($rawBulan) => (int) $rawBulan,
                        default => (int) date('n'),
                    };
                }

                $tahunAktif = \App\Models\PengaturanAplikasi::getTahunAnggaranAktif();

                if (filled($selectedBidang)) {
                    $query->where('bidang_id', (int) $selectedBidang);
                }

                if (filled($selectedBulan)) {
                    $query->whereMonth('tanggal_pengajuan', (int) $selectedBulan);
                }

                if (filled($selectedStatus)) {
                    match ($selectedStatus) {
                        'pptk' => $query->whereIn('status', ['diajukan', 'menunggu_verifikasi_pptk']),
                        'revisi' => $query->whereIn('status', ['revisi_pptk', 'revisi_ppk', 'revisi_pa', 'revisi_bendahara']),
                        default => $query->where('status', $selectedStatus),
                    };
                }

                if (filled($selectedTanggal)) {
                    $query->whereDate('tanggal_pengajuan', $selectedTanggal);
                }

                $query->where('tahun_anggaran', $tahunAktif);

                return $query;
            })
            ->heading(fn () => view('filament.components.table-spj-filter-bar'))
            ->extraAttributes([
                'class' => 'spj-scrollable-table',
            ])
            ->defaultPaginationPageOption(15)
            ->paginationPageOptions([10, 15, 25, 50])
            ->recordActionsPosition(RecordActionsPosition::BeforeColumns)
            ->recordActionsColumnLabel('Aksi')
            ->recordAction('view')
            ->recordUrl(null)
            ->stickyableColumns()
            ->columns([
                TextColumn::make('nomor_pengajuan')
                    ->label('No. Pengajuan')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->color('primary')
                    ->tooltip('Klik untuk melihat gambaran pengajuan')
                    ->sticky(),

                TextColumn::make('status')
                    ->label('Status SPJ')
                    ->badge()
                    ->color(fn(PengajuanSpj $record): string => $record->status_color)
                    ->formatStateUsing(fn(PengajuanSpj $record): string => $record->status_label)
                    ->description(fn(PengajuanSpj $record): ?string => str_starts_with($record->status, 'revisi_') && filled($record->catatan_revisi)
                        ? \Illuminate\Support\Str::limit("Catatan: {$record->catatan_revisi}", 42)
                        : null)
                    ->wrap()
                    ->sortable(),

                TextColumn::make('total_nilai_realisasi')
                    ->label('Nilai Kwitansi')
                    ->weight('bold')
                    ->formatStateUsing(function (PengajuanSpj $record): string {
                        $nominal = (float) ($record->total_nilai_realisasi ?: $record->total_nilai_rencana);
                        return $nominal > 0 ? 'Rp ' . number_format($nominal, 0, ',', '.') : '-';
                    })
                    ->summarize(
                        \Filament\Tables\Columns\Summarizers\Summarizer::make()
                            ->label('Total Pengajuan')
                            ->using(fn(\Illuminate\Database\Query\Builder $query): string => 'Rp ' . number_format(
                                (float) $query->sum(\Illuminate\Support\Facades\DB::raw('COALESCE(NULLIF(total_nilai_realisasi, 0), total_nilai_rencana)')),
                                0,
                                ',',
                                '.'
                            ))
                    )
                    ->sortable(),

                TextColumn::make('bidang.nama')
                    ->label('Bidang')
                    ->badge()
                    ->color(fn(?string $state): string => Bidang::badgeColor($state))
                    ->searchable()
                    ->sortable()
                    ->stickyable(),

                TextColumn::make('metode_pengadaan')
                    ->label('Metode')
                    ->badge()
                    ->formatStateUsing(fn(?string $state): string => match ($state) {
                        'e_katalog' => 'E-Katalog',
                        default => 'Non-Katalog',
                    })
                    ->color(fn(?string $state): string => match ($state) {
                        'e_katalog' => 'info',
                        default => 'gray',
                    })
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('jenis_belanja')
                    ->label('Jenis Belanja')
                    ->badge()
                    ->formatStateUsing(fn(?string $state): string => match ($state) {
                        'barang_jasa' => 'Barang & Jasa',
                        'makan_minum' => 'Makan Minum',
                        'sppd' => 'SPPD',
                        'bbm' => 'BBM',
                        default => 'Barang & Jasa',
                    })
                    ->color(fn(?string $state): string => match ($state) {
                        'barang_jasa' => 'primary',
                        'makan_minum' => 'warning',
                        'sppd' => 'success',
                        'bbm' => 'danger',
                        default => 'primary',
                    })
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('kegiatan.nama_kegiatan')
                    ->label('Kegiatan')
                    ->searchable()
                    ->wrap()
                    ->limit(40),

                TextColumn::make('tanggal_pengajuan')
                    ->label('Tgl Pengajuan')
                    ->date('d/m/Y')
                    ->sortable(),

                TextColumn::make('tahun_anggaran')
                    ->label('Tahun')
                    ->badge()
                    ->color('primary')
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'draft' => 'Draft Surat Pesanan',
                        'diajukan' => 'Surat Pesanan Menunggu TTD (PPTK)',
                        'menunggu_realisasi' => 'Pesanan Disetujui (PPTK)',
                        'menunggu_verifikasi_pptk' => 'SPJ Menunggu Verifikasi (PPTK)',
                        'revisi_pptk' => 'SPJ Perlu Revisi (PPTK)',
                        'menunggu_verifikasi_ppk' => 'SPJ Menunggu Verifikasi (PPK)',
                        'revisi_ppk' => 'SPJ Perlu Revisi (PPK)',
                        'menunggu_persetujuan_pa' => 'SPJ Menunggu Persetujuan (PA)',
                        'revisi_pa' => 'SPJ Perlu Revisi (PA)',
                        'menunggu_verifikasi_bendahara' => 'SPJ Menunggu Pemeriksaan (Bendahara)',
                        'revisi_bendahara' => 'SPJ Perlu Revisi (Bendahara)',
                        'siap_ttd_kadis' => 'Siap TTD Kadis (Upload Arsip)',
                        'disetujui' => 'SPJ Terverifikasi (Selesai Pemeriksaan)',
                        'dicairkan' => 'SPJ Selesai Diperiksa Bendahara',
                        'ditolak' => 'SPJ Ditolak Permanen',
                    ]),
                SelectFilter::make('bidang_id')
                    ->relationship('bidang', 'nama')
                    ->label('Bidang Dinas'),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                // Aksi 1: Preview & Cetak Dokumen Bertahap dengan Modal Preview Interaktif (Icon Button dengan Tooltip)
                Action::make('cetak_dokumen')
                    ->label(fn(PengajuanSpj $record): string => match ($record->status) {
                        'draft', 'diajukan', 'menunggu_realisasi' => 'Cetak Pesanan & Kwitansi',
                        default => 'Cek SPJ',
                    })
                    ->tooltip(fn(PengajuanSpj $record): string => match ($record->status) {
                        'draft', 'diajukan', 'menunggu_realisasi' => 'Cetak Surat Pesanan & Kwitansi (F4)',
                        default => 'Cek & Pratinjau Dokumen SPJ Lengkap',
                    })
                    ->icon(fn(PengajuanSpj $record): string => static::safeIcon(
                        in_array($record->status, ['draft', 'diajukan', 'menunggu_realisasi'], true) ? 'fas-print' : 'fas-file-lines',
                        'heroicon-o-document-magnifying-glass'
                    ))
                    ->iconButton()
                    ->color('info')
                    ->visible(fn(PengajuanSpj $record): bool => $record->status !== 'ditolak' && ! static::canProcessStage($record))
                    ->modalHeading(fn(PengajuanSpj $record): string => "Pratinjau Dokumen SPJ — {$record->nomor_pengajuan}")
                    ->modalWidth(\Filament\Support\Enums\Width::SevenExtraLarge)
                    ->modalAutofocus(false)
                    ->modalContent(fn(PengajuanSpj $record) => view('filament.pages.preview-spj-modal', [
                        'record' => $record,
                    ]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup'),

                // Aksi 2.A: Ajukan Pesanan Langsung (Konfirmasi Cepat 1-Klik tanpa Modal Form Simpan)
                Action::make('ajukan_pesanan')
                    ->label(fn (PengajuanSpj $record): string => $record->status === 'draft' ? 'Ajukan Pesanan' : 'Kirim Ulang ke PPTK')
                    ->tooltip(fn (PengajuanSpj $record): string => $record->status === 'draft' ? 'Ajukan Pesanan: Teruskan draf ke PPTK / Kabid' : 'Kirim Ulang ke PPTK setelah revisi')
                    ->icon(static::safeIcon('fas-paper-plane', 'heroicon-o-paper-airplane'))
                    ->iconButton()
                    ->color('warning')
                    ->visible(function (PengajuanSpj $record): bool {
                        if (! in_array($record->status, ['draft', 'revisi_pptk', 'revisi_ppk', 'revisi_pa', 'revisi_bendahara'], true)) {
                            return false;
                        }

                        /** @var \App\Models\User|null $user */
                        $user = Auth::user();
                        if (! $user) {
                            return false;
                        }

                        return $user->hasAnyRole(['super_admin', 'admin', 'jf', 'pegawai']) || $user->id === $record->user_id;
                    })
                    ->requiresConfirmation()
                    ->modalHeading('Ajukan Surat Pesanan ke PPTK?')
                    ->modalDescription(fn(PengajuanSpj $record): string => "Surat Pesanan {$record->nomor_pengajuan} senilai Rp " . number_format((float) $record->total_nilai_rencana, 0, ',', '.') . " akan langsung diajukan ke PPTK untuk diteliti dan disetujui. Pastikan rincian pesanan sudah sesuai.")
                    ->modalSubmitActionLabel('Ya, Ajukan Pesanan')
                    ->modalCancelActionLabel('Batal')
                    ->action(function (PengajuanSpj $record, SpjWorkflowService $workflowService): void {
                        $workflowService->transition(
                            $record,
                            'diajukan',
                            'Surat pesanan diajukan oleh pemohon ke PPTK.',
                            'staf'
                        );

                        Notification::make()
                            ->title('Surat Pesanan Berhasil Diajukan')
                            ->body("Surat Pesanan {$record->nomor_pengajuan} berhasil diteruskan ke PPTK.")
                            ->success()
                            ->send();
                    }),

                // Aksi 2.B: Batalkan Pengajuan (Tarik Kembali ke Status Draft jika belum disetujui PPTK)
                Action::make('batalkan_pengajuan')
                    ->label('Tarik ke Draft')
                    ->tooltip('Tarik ke Draft: Batalkan pengajuan dan kembalikan ke status draf')
                    ->icon(static::safeIcon('fas-rotate-left', 'heroicon-o-arrow-uturn-left'))
                    ->iconButton()
                    ->color('gray')
                    ->visible(function (PengajuanSpj $record): bool {
                        if ($record->status !== 'diajukan') {
                            return false;
                        }

                        /** @var \App\Models\User|null $user */
                        $user = Auth::user();
                        if (! $user) {
                            return false;
                        }

                        return $user->hasAnyRole(['super_admin', 'admin']) || $user->id === $record->user_id;
                    })
                    ->requiresConfirmation()
                    ->modalHeading('Batalkan Pengajuan Surat Pesanan?')
                    ->modalDescription(fn(PengajuanSpj $record): string => "Apakah Anda yakin ingin membatalkan pengajuan Surat Pesanan {$record->nomor_pengajuan}? Berkas akan dikembalikan ke status Draft sehingga dapat Anda perbaiki kembali.")
                    ->modalSubmitActionLabel('Ya, Tarik ke Draft')
                    ->modalCancelActionLabel('Batal')
                    ->action(function (PengajuanSpj $record, SpjWorkflowService $workflowService): void {
                        $workflowService->transition(
                            $record,
                            'draft',
                            'Pengajuan ditarik kembali oleh pemohon ke status draft.',
                            'staf'
                        );

                        Notification::make()
                            ->title('Pengajuan Berhasil Ditarik')
                            ->body("Surat Pesanan {$record->nomor_pengajuan} telah dikembalikan ke status Draft.")
                            ->info()
                            ->send();
                    }),

                // Aksi 2.C: Proses Tahapan Secara Bertahap (Kontekstual sesuai Status SPJ)
                Action::make('proses_approval')
                    ->label(function (PengajuanSpj $record): string {
                        return match ($record->status) {
                            'diajukan' => 'Cek Dokumen',
                            'menunggu_realisasi', 'revisi_pptk' => 'Lengkapi SPJ',
                            'menunggu_verifikasi_pptk' => 'Periksa Berkas (PPTK)',
                            'menunggu_verifikasi_ppk', 'revisi_ppk' => 'Periksa Berkas (PPK)',
                            'menunggu_persetujuan_pa', 'revisi_pa' => 'Pengesahan PA',
                            'menunggu_verifikasi_bendahara', 'revisi_bendahara' => 'Periksa Berkas (Bendahara)',
                            'siap_ttd_kadis' => 'Upload TTD Kadis & Kirim Bendahara',
                            default => 'Proses SPJ',
                        };
                    })
                    ->tooltip(function (PengajuanSpj $record): string {
                        return match ($record->status) {
                            'diajukan' => 'Cek Dokumen: Periksa dan verifikasi kelengkapan pesanan SPJ',
                            'menunggu_realisasi', 'revisi_pptk' => 'Lengkapi SPJ: Unggah faktur toko, dokumentasi barang, dan kelengkapan berkas',
                            'menunggu_verifikasi_pptk' => 'Periksa Berkas PPTK: Pemeriksaan kelengkapan berkas SPJ',
                            'menunggu_verifikasi_ppk', 'revisi_ppk' => 'Periksa Berkas PPK (Pintu Terakhir): Uji kelengkapan berkas SPJ sebelum TTD Kadis & proses manual Bendahara',
                            'menunggu_persetujuan_pa', 'revisi_pa' => 'Pengesahan PA: Persetujuan akhir & pengesahan SPJ oleh Kepala Dinas',
                            'menunggu_verifikasi_bendahara', 'revisi_bendahara' => 'Periksa Berkas Bendahara: Pemeriksaan kelengkapan berkas SPJ sebelum pencairan',
                            'siap_ttd_kadis' => 'Unggah scan dokumen SPJ bertanda tangan Kadis lalu kirim ke Bendahara untuk diperiksa',
                            default => 'Proses tahapan berkas SPJ ini',
                        };
                    })
                    ->modalHeading(fn(PengajuanSpj $record): string => match ($record->status) {
                        'diajukan' => 'Pemeriksaan Dokumen & Persetujuan Pesanan (PPTK)',
                        'menunggu_realisasi', 'revisi_pptk' => 'Proses Kelengkapan Berkas SPJ',
                        'menunggu_verifikasi_pptk' => 'Verifikasi Berkas Dokumen SPJ (PPTK)',
                        'menunggu_verifikasi_ppk', 'revisi_ppk' => 'Verifikasi Berkas Dokumen SPJ (PPK)',
                        'menunggu_persetujuan_pa', 'revisi_pa' => 'Persetujuan & Pengesahan SPJ (PA / Kepala Dinas)',
                        'menunggu_verifikasi_bendahara', 'revisi_bendahara' => 'Pemeriksaan Berkas SPJ (Bendahara)',
                        'siap_ttd_kadis' => 'Unggah Arsip SPJ Bertanda Tangan Kadis',
                        default => 'Pemeriksaan Dokumen SPJ',
                    })
                    ->icon(function (PengajuanSpj $record): string {
                        return static::safeIcon(
                            match ($record->status) {
                                'diajukan' => 'fas-file-signature',
                                'menunggu_realisasi', 'revisi_pptk' => 'fas-receipt',
                                'menunggu_verifikasi_pptk' => 'fas-list-check',
                                'menunggu_verifikasi_ppk', 'revisi_ppk' => 'fas-stamp',
                                'menunggu_persetujuan_pa', 'revisi_pa' => 'fas-signature',
                                'menunggu_verifikasi_bendahara', 'revisi_bendahara' => 'fas-money-bill-wave',
                                default => 'fas-circle-check',
                            },
                            match ($record->status) {
                                'diajukan' => 'heroicon-o-pencil-square',
                                'menunggu_realisasi', 'revisi_pptk' => 'heroicon-o-receipt-percent',
                                'menunggu_verifikasi_bendahara', 'revisi_bendahara' => 'heroicon-o-banknotes',
                                default => 'heroicon-o-check-circle',
                            }
                        );
                    })
                    ->iconButton()
                    ->color(function (PengajuanSpj $record): string {
                        return match ($record->status) {
                            'diajukan' => 'info',
                            'menunggu_realisasi', 'revisi_pptk' => 'primary',
                            default => 'success',
                        };
                    })
                    ->modalWidth(\Filament\Support\Enums\Width::SevenExtraLarge)
                    ->modalAutofocus(false)
                    ->visible(fn(PengajuanSpj $record): bool => static::canProcessStage($record))
                    ->form(function (PengajuanSpj $record): array {
                        $schema = [];

                        // Kasus 3: Saat Surat Pesanan sudah di-TTD Kabid, Staf memproses Surat Kwitansi & Upload Bukti Syarat Dokumen
                        if (in_array($record->status, ['menunggu_realisasi', 'revisi_pptk'], true)) {
                            if ($record->status === 'revisi_pptk' && filled($record->catatan_revisi)) {
                                $schema[] = Section::make('Catatan Perbaikan dari Pemeriksa')
                                    ->description($record->catatan_revisi)
                                    ->icon('heroicon-o-exclamation-triangle')
                                    ->compact();
                            }

                            $nominalAktif = (float) ($record->total_nilai_realisasi ?: $record->total_nilai_rencana);
                            $wajibFotoBarang = $nominalAktif > 2000000;

                            $schema[] = TextInput::make('penerima_nama')
                                ->label('Nama Penerima Pembayaran pada Kwitansi')
                                ->default($record->penerima_nama ?: $record->nama_toko)
                                ->required();

                            $schema[] = TextInput::make('penerima_identitas')
                                ->label('NPWP / NIK / Jabatan Penerima Kwitansi')
                                ->default($record->penerima_identitas)
                                ->placeholder('Contoh: Pimpinan Toko / NPWP');

                            // Ambil seluruh syarat dokumen resmi dari MasterSyaratBelanja sesuai transaksi ini (tercache per-request)
                            $syaratBelanjaList = \App\Models\MasterSyaratBelanja::forSpj($record);

                            if ($syaratBelanjaList->isNotEmpty()) {
                                $uploadSyaratFields = [];
                                foreach ($syaratBelanjaList as $syarat) {
                                    $fieldKey = "dokumen_syarat_files.syarat_{$syarat->id}";
                                    $existingVal = data_get($record->dokumen_syarat_files, "syarat_{$syarat->id}");
                                    $lowerSyarat = strtolower($syarat->nama_syarat);
                                    $isFotoSyarat = str_contains($lowerSyarat, 'foto') || str_contains($lowerSyarat, 'dokumentasi');

                                    if (! $existingVal) {
                                        if (str_contains($lowerSyarat, 'nota') || str_contains($lowerSyarat, 'faktur')) {
                                            $existingVal = $record->file_nota_penjual;
                                        } elseif ($isFotoSyarat) {
                                            $existingVal = $record->file_dokumentasi_barang;
                                        } elseif (str_contains($lowerSyarat, 'e-purchasing') || str_contains($lowerSyarat, 'katalog')) {
                                            $existingVal = $record->file_ekatalog_bundel;
                                        }
                                    }

                                    $upload = FileUpload::make($fieldKey)
                                        ->label("Unggah: {$syarat->nama_syarat}" . ($syarat->is_required ? ' (Wajib)' : ' (Opsional)'))
                                        ->helperText($syarat->keterangan)
                                        ->disk('public')
                                        ->directory("spj/syarat-{$record->id}")
                                        ->default($existingVal)
                                        ->required(function () use ($record, $syarat, $lowerSyarat, $isFotoSyarat): bool {
                                            if (! $syarat->is_required) {
                                                return false;
                                            }
                                            $fresh = $record->fresh() ?? $record;
                                            $has = ! empty(data_get($fresh->dokumen_syarat_files, "syarat_{$syarat->id}"))
                                                || ((str_contains($lowerSyarat, 'nota') || str_contains($lowerSyarat, 'faktur')) && ! empty($fresh->file_nota_penjual))
                                                || ($isFotoSyarat && ! empty($fresh->file_dokumentasi_barang))
                                                || ((str_contains($lowerSyarat, 'e-purchasing') || str_contains($lowerSyarat, 'katalog')) && ! empty($fresh->file_ekatalog_bundel))
                                                || (str_contains($lowerSyarat, 'kwitansi') && ! empty($fresh->file_kwitansi));

                                            return ! $has;
                                        });

                                    if ($isFotoSyarat) {
                                        $upload->image()
                                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                                            ->maxSize(2048);
                                    } else {
                                        $upload->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp'])
                                            ->maxSize(10240);
                                    }

                                    $uploadSyaratFields[] = $upload;
                                }

                                $schema[] = Section::make('Kelengkapan Berkas & Dokumen SPJ')
                                    ->description('Unggah dokumen bukti belanja sesuai ketentuan resmi berikut:')
                                    ->compact()
                                    ->schema($uploadSyaratFields);
                            } else {
                                $schema[] = FileUpload::make('file_nota_penjual')
                                    ->label('Unggah Faktur / Nota Asli Penjual (Wajib untuk Proses Kwitansi)')
                                    ->disk('public')
                                    ->directory('spj/nota-penjual')
                                    ->default($record->file_nota_penjual)
                                    ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp'])
                                    ->maxSize(5120)
                                    ->required(fn() => empty($record->file_nota_penjual));

                                $schema[] = FileUpload::make('file_dokumentasi_barang')
                                    ->label($wajibFotoBarang
                                        ? 'Unggah Foto Dokumentasi Fisik Barang (WAJIB, Gambar Maks. 2 MB)'
                                        : 'Unggah Foto Dokumentasi Fisik Barang (Opsional, Gambar Maks. 2 MB)')
                                    ->image()
                                    ->disk('public')
                                    ->directory('spj/dokumentasi-barang')
                                    ->default($record->file_dokumentasi_barang)
                                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                                    ->maxSize(2048)
                                    ->required(fn() => $wajibFotoBarang && empty($record->file_dokumentasi_barang));
                            }

                            if ((float) $record->total_nilai_realisasi > 0 && (float) $record->total_nilai_realisasi !== (float) $record->total_nilai_rencana) {
                                $schema[] = Textarea::make('justifikasi_selisih')
                                    ->label('Justifikasi Selisih Nilai Pesanan vs Kwitansi (Wajib)')
                                    ->default($record->justifikasi_selisih)
                                    ->required();
                            }

                            $schema[] = FileUpload::make('file_kwitansi')
                                ->label('Unggah File Kwitansi (PDF / Gambar / Excel)')
                                ->helperText('Unggah kwitansi yang sudah ditandatangani atau file Excel kwitansi (.xlsx) bila diperlukan.')
                                ->disk('public')
                                ->directory('spj/kwitansi')
                                ->default($record->file_kwitansi)
                                ->acceptedFileTypes([
                                    'application/pdf',
                                    'image/jpeg',
                                    'image/png',
                                    'image/webp',
                                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                    'application/vnd.ms-excel',
                                ])
                                ->maxSize(10240);
                        }

                        // Kasus 4: Checklist & Keputusan Pemeriksaan Pejabat
                        $isPemeriksaanStage = in_array($record->status, [
                            'diajukan',
                            'menunggu_verifikasi_pptk',
                            'menunggu_verifikasi_ppk',
                            'revisi_ppk',
                            'menunggu_persetujuan_pa',
                            'revisi_pa',
                            'menunggu_verifikasi_bendahara',
                            'revisi_bendahara',
                        ], true);

                        $isEkatalog = $record->metode_pengadaan === 'e_katalog';

                        // Ambil daftar syarat resmi dari MasterSyaratBelanja (tercache per-request)
                        $masterSyaratList = \App\Models\MasterSyaratBelanja::forSpj($record);

                        $checklistOptions = [];

                        // 1. Tahap Surat Pesanan (saat diajukan ke PPTK)
                        if ($record->status === 'diajukan') {
                            $checklistOptions = $isEkatalog ? [
                                'sp1' => '[E-Katalog LKPP] Kesesuaian paket E-Purchasing LKPP dengan program kegiatan DPA/RKA',
                                'sp2' => '[E-Katalog LKPP] Ketersediaan pagu anggaran dinas dan total nilai paket pemesanan',
                                'sp3' => '[E-Katalog LKPP] Persetujuan dan otorisasi pemesanan paket pada sistem E-Katalog LKPP',
                            ] : [
                                'sp1' => '[Surat Pesanan] Kesesuaian rincian barang/jasa dengan kebutuhan kegiatan DPA/RKA',
                                'sp2' => '[Surat Pesanan] Ketersediaan pagu anggaran dan kewajaran kuantitas/harga pesanan',
                                'sp3' => '[Surat Pesanan] Persetujuan penerbitan dan penandatanganan Surat Pesanan kepada rekanan',
                            ];
                        }
                        // 2. Tahap Verifikasi Dokumen SPJ Lengkap oleh PPTK (100% SINKRON DENGAN MASTER SYARAT BELANJA)
                        elseif ($record->status === 'menunggu_verifikasi_pptk') {
                            $checklistOptions['core_pesanan'] = '[Surat Pesanan] Kesesuaian fisik barang yang diterima dengan Surat Pesanan resmi SAKTI';

                            if ($masterSyaratList->isNotEmpty()) {
                                foreach ($masterSyaratList as $ms) {
                                    $tag = $ms->is_required ? '[Wajib]' : '[Opsional]';
                                    $checklistOptions["syarat_{$ms->id}"] = "{$tag} {$ms->nama_syarat}";
                                }
                            } else {
                                // Fallback jika master syarat belum disetting
                                $checklistOptions['c_nota'] = '[Faktur/Nota] Memeriksa keaslian bukti faktur/nota dari toko penyedia';
                                $checklistOptions['c_kwitansi'] = '[Kwitansi] Memeriksa kesesuaian kwitansi pembayaran dan stempel lunas';
                                $checklistOptions['c_foto'] = '[Foto Barang] Memeriksa dokumentasi fisik barang pengadaan';
                            }

                            $checklistOptions['core_npd'] = '[Nota Pencairan Dana] Kesesuaian draf NPD dengan total pengeluaran belanja';
                        }
                        // 3. Tahap Verifikasi Dokumen SPJ & Kepatuhan Anggaran oleh PPK (100% SINKRON DENGAN MASTER SYARAT BELANJA)
                        elseif (in_array($record->status, ['menunggu_verifikasi_ppk', 'revisi_ppk'], true)) {
                            $checklistOptions['core_pesanan'] = '[Surat Pesanan] Kesesuaian berkas SPJ lengkap dengan Surat Pesanan resmi';

                            if ($masterSyaratList->isNotEmpty()) {
                                foreach ($masterSyaratList as $ms) {
                                    $tag = $ms->is_required ? '[Wajib]' : '[Opsional]';
                                    $checklistOptions["syarat_{$ms->id}"] = "{$tag} {$ms->nama_syarat}";
                                }
                            } else {
                                $checklistOptions['p_berkas'] = '[Kelengkapan Berkas SPJ] Memeriksa keabsahan bukti faktur toko dan foto dokumentasi';
                            }

                            $checklistOptions['p_dpa'] = '[Kesesuaian DPA/RKA] Keselarasan pembebanan Program, Kegiatan, dan Subkegiatan DPA dinas';
                            $checklistOptions['p_rekening'] = '[Kode Rekening Belanja] Ketepatan pembebanan kode rekening belanja daerah';
                            $checklistOptions['p_pagu'] = '[Ketersediaan Pagu] Memeriksa ketersediaan sisa pagu anggaran kas dinas';
                            $checklistOptions['p_pajak'] = '[Perhitungan Perpajakan] Memeriksa kebenaran pemotongan pajak (PPN 11% dan PPh 22 jika > Rp 2 Jt)';
                            $checklistOptions['core_npd'] = '[Nota Pencairan Dana] Kesesuaian nominal draf NPD antara Pesanan, Faktur, dan Kwitansi';
                        }
                        // 4. Tahap Pengesahan Akhir oleh PA (Kepala Dinas)
                        elseif (in_array($record->status, ['menunggu_persetujuan_pa', 'revisi_pa'], true)) {
                            $checklistOptions = [
                                'pa1' => '[Verifikasi Bertingkat] Memeriksa hasil penelitian dan pengesahan berjenjang dari PPTK dan PPK',
                                'pa2' => '[Kebenaran Beban APBD] Meneliti keabsahan belanja sebagai beban APBD dinas untuk kepentingan kedinasan',
                                'pa3' => '[Pengesahan Dokumen SPJ] Persetujuan dan penandatanganan Kwitansi Pembayaran dan Nota Pencairan Dana (NPD)',
                            ];
                        }
                        // 5. Tahap Uji Kas & Pencairan oleh Bendahara Pengeluaran
                        elseif (in_array($record->status, ['menunggu_verifikasi_bendahara', 'revisi_bendahara'], true)) {
                            $checklistOptions = [
                                'b1' => '[Keabsahan Tanda Tangan] Memeriksa keabsahan seluruh tanda tangan pejabat (PPTK, PPK, PA/Kadis, dan Rekanan)',
                                'b2' => '[Kelengkapan Bukti SPJ] Memeriksa kelengkapan fisik dokumen pertanggungjawaban belanja (SPJ)',
                                'b3' => '[Pungutan Pajak Negara] Meneliti pungutan pajak (PPN/PPh) yang disetorkan ke Kas Negara',
                                'b4' => '[Ketersediaan Kas Daerah] Memeriksa ketersediaan saldo kas pengeluaran dan mencatat pada Buku Kas Umum (BKU)',
                            ];
                        }

                        // Hanya PPTK & PPK yang melakukan pemeriksaan dokumen Sesuai/Tidak Sesuai; PA & Bendahara hanya pratinjau + pengesahan/pencairan
                        $isPemeriksaanPptkPpk = in_array($record->status, [
                            'diajukan',
                            'menunggu_verifikasi_pptk',
                            'menunggu_verifikasi_ppk',
                            'revisi_ppk',
                        ], true);

                        // Pedoman syarat dokumen berlaku setelah tahap realisasi (saat verifikasi berkas oleh PPTK & PPK), bukan saat pengajuan Surat Pesanan awal ('diajukan')
                        $isVerifikasiBerkasStage = in_array($record->status, [
                            'menunggu_verifikasi_pptk',
                            'menunggu_verifikasi_ppk',
                            'revisi_ppk',
                        ], true);

                        // Hitung lebih awal syarat dokumen yang belum diunggah agar otomatis tercatat di catatan revisi
                        $uploadedSyaratEarly = (array) ($record->dokumen_syarat_files ?? []);
                        $missingRequiredNames = [];
                        if ($isVerifikasiBerkasStage && $masterSyaratList->isNotEmpty()) {
                            foreach ($masterSyaratList as $ms) {
                                if (! $ms->is_required) {
                                    continue;
                                }
                                $k = "syarat_{$ms->id}";
                                $low = strtolower($ms->nama_syarat);
                                $ada = ! empty($uploadedSyaratEarly[$k])
                                    || ((str_contains($low, 'nota') || str_contains($low, 'faktur')) && ! empty($record->file_nota_penjual))
                                    || ((str_contains($low, 'foto') || str_contains($low, 'dokumentasi')) && ! empty($record->file_dokumentasi_barang))
                                    || ((str_contains($low, 'e-purchasing') || str_contains($low, 'katalog')) && ! empty($record->file_ekatalog_bundel))
                                    || (str_contains($low, 'kwitansi') && ! empty($record->file_kwitansi));
                                if (! $ada) {
                                    $missingRequiredNames[] = $ms->nama_syarat;
                                }
                            }
                        }
                        $autoMissingNote = null;
                        if (! empty($missingRequiredNames)) {
                            $lines = [];
                            foreach (array_values($missingRequiredNames) as $idx => $name) {
                                $lines[] = ($idx + 1) . ". {$name} : Belum diunggah";
                            }
                            $autoMissingNote = "Perbaiki :\n" . implode("\n", $lines);
                        }

                        // LANGKAH 1: PEDOMAN SYARAT DOKUMEN SESUAI JENIS BELANJA (KHUSUS TAHAP VERIFIKASI BERKAS PPTK & PPK)
                        if ($isVerifikasiBerkasStage && ! empty($checklistOptions)) {
                            $uploadedSyarat = (array) ($record->dokumen_syarat_files ?? []);
                            $pedomanItems = [];
                            $hiddenChecklist = [];

                            foreach (array_keys($checklistOptions) as $key) {
                                $hiddenChecklist[] = Hidden::make("checklist.{$key}")->default('sesuai');
                            }

                            if ($masterSyaratList->isNotEmpty()) {
                                foreach ($masterSyaratList as $ms) {
                                    $key = "syarat_{$ms->id}";
                                    $lower = strtolower($ms->nama_syarat);
                                    $hasFile = ! empty($uploadedSyarat[$key])
                                        || ((str_contains($lower, 'nota') || str_contains($lower, 'faktur')) && ! empty($record->file_nota_penjual))
                                        || ((str_contains($lower, 'foto') || str_contains($lower, 'dokumentasi')) && ! empty($record->file_dokumentasi_barang))
                                        || ((str_contains($lower, 'e-purchasing') || str_contains($lower, 'katalog')) && ! empty($record->file_ekatalog_bundel))
                                        || (str_contains($lower, 'kwitansi') && ! empty($record->file_kwitansi));

                                    $pedomanItems[] = [
                                        'nama' => $ms->nama_syarat,
                                        'keterangan' => $ms->keterangan,
                                        'is_required' => (bool) $ms->is_required,
                                        'uploaded' => $hasFile,
                                    ];
                                }
                            } else {
                                $pedomanItems = [
                                    ['nama' => 'Faktur / Nota Asli Penjual', 'keterangan' => null, 'is_required' => true, 'uploaded' => ! empty($record->file_nota_penjual)],
                                    ['nama' => 'Kwitansi Pembayaran', 'keterangan' => null, 'is_required' => true, 'uploaded' => ! empty($record->file_kwitansi)],
                                    ['nama' => 'Foto Dokumentasi Fisik Barang', 'keterangan' => null, 'is_required' => false, 'uploaded' => ! empty($record->file_dokumentasi_barang)],
                                ];
                            }

                            $jenisLabel = \App\Models\MasterJenisBelanja::where('kode', $record->jenis_belanja)->value('nama')
                                ?? strtoupper(str_replace('_', ' ', (string) $record->jenis_belanja));

                            $missingCount = count($missingRequiredNames);

                            $schema[] = Section::make("Pedoman Syarat Dokumen ({$jenisLabel})")
                                ->description($missingCount > 0 ? "⚠️ Belum Lengkap ({$missingCount} syarat wajib belum diunggah) — klik untuk rincian" : '✓ Seluruh syarat dokumen wajib sudah lengkap')
                                ->compact()
                                ->collapsed()
                                ->schema([
                                    ...$hiddenChecklist,
                                    View::make('filament.components.pedoman-syarat-list')
                                        ->viewData(['items' => $pedomanItems]),
                                ]);
                        }

                        // LANGKAH 2: KEPUTUSAN & CATATAN VERIFIKASI (KHUSUS PPTK & PPK)
                        if ($isPemeriksaanPptkPpk) {
                            $schema[] = Section::make('Keputusan Hasil Pemeriksaan')
                                ->compact()
                                ->schema([
                                    Radio::make('keputusan')
                                        ->label('Pilihan Keputusan')
                                        ->options([
                                            'setuju' => '✓ Setujui Dokumen SPJ & Teruskan ke Tahapan Berikutnya',
                                            'revisi' => '⚠️ Kembalikan Berkas SPJ untuk Diperbaiki (Revisi)',
                                        ])
                                        ->default('setuju')
                                        ->required(),

                                    Textarea::make('catatan_revisi')
                                        ->label('Catatan Pemeriksaan / Instruksi Perbaikan (Wajib jika Revisi)')
                                        ->placeholder('Otomatis terisi saat dokumen ditandai Tidak Sesuai atau ada syarat wajib yang belum diunggah...')
                                        ->default($autoMissingNote)
                                        ->rows(4)
                                        ->required(fn(Get $get): bool => $get('keputusan') === 'revisi'),
                                ]);
                        } elseif (in_array($record->status, ['menunggu_persetujuan_pa', 'revisi_pa'], true)) {
                            $schema[] = Section::make('Pengesahan Pengguna Anggaran (PA)')
                                ->description('Pratinjau dokumen SPJ di sebelah kanan. Berkas telah diverifikasi oleh PPTK dan PPK.')
                                ->compact()
                                ->schema([
                                    Textarea::make('catatan')
                                        ->label('Catatan Pengesahan PA (Opsional)')
                                        ->placeholder('Tambahkan catatan pengesahan bila diperlukan...')
                                        ->rows(2),
                                ]);
                        }

                        // 5. Tahap Upload Arsip SPJ Bertanda Tangan Kadis oleh Pembuat SPJ sebelum diserahkan ke Bendahara
                        if ($record->status === 'siap_ttd_kadis') {
                            $schema[] = Section::make('Arsip SPJ Bertanda Tangan Kadis')
                                ->description('Berkas telah lolos pemeriksaan PPK. Unggah scan dokumen SPJ bertanda tangan Kadis untuk diserahkan ke Bendahara.')
                                ->compact()
                                ->schema([
                                    FileUpload::make('file_spj_ttd')
                                        ->label('Scan SPJ Bertanda Tangan Kadis (Wajib)')
                                        ->disk('public')
                                        ->directory('spj/ttd-kadis')
                                        ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp'])
                                        ->default($record->file_spj_ttd)
                                        ->required(),

                                    Textarea::make('catatan')
                                        ->label('Catatan Pengiriman ke Bendahara (Opsional)')
                                        ->rows(2),
                                ]);
                        }

                        // 6. Tahap Pemeriksaan Seluruh Berkas (termasuk Arsip TTD Kadis) oleh Bendahara
                        if (in_array($record->status, ['menunggu_verifikasi_bendahara', 'revisi_bendahara'], true)) {
                            $schema[] = Section::make('Pemeriksaan Berkas Bendahara')
                                ->description('Periksa seluruh dokumen yang diunggah beserta arsip SPJ bertanda tangan Kadis di bawah ini.')
                                ->compact()
                                ->schema([
                                    Placeholder::make('info_file_spj_ttd')
                                        ->label('Arsip SPJ Bertanda Tangan Kadis')
                                        ->content(fn(): \Illuminate\Support\HtmlString => $record->file_spj_ttd
                                            ? new \Illuminate\Support\HtmlString('<a href="' . e(asset('storage/' . $record->file_spj_ttd)) . '" target="_blank" class="inline-flex items-center gap-1.5 text-xs font-bold text-primary-600 underline">Buka Scan SPJ Bertanda Tangan Kadis</a>')
                                            : new \Illuminate\Support\HtmlString('<span class="text-xs text-danger-600 font-semibold">Belum diunggah</span>')),

                                    Radio::make('keputusan')
                                        ->label('Hasil Pemeriksaan Berkas Bendahara')
                                        ->options([
                                            'setuju' => '✅ Seluruh Dokumen Lengkap & Sesuai',
                                            'revisi' => '⚠️ Kembalikan ke Pembuat SPJ (Revisi)',
                                        ])
                                        ->default('setuju')
                                        ->live()
                                        ->required(),

                                    Textarea::make('catatan_revisi')
                                        ->label('Catatan Perbaikan (Wajib jika Revisi)')
                                        ->rows(2)
                                        ->required(fn(Get $get): bool => $get('keputusan') === 'revisi'),

                                    TextInput::make('nomor_bku')
                                        ->label('Nomor Buku Kas Umum / BKU (Opsional)')
                                        ->default($record->nomor_bku)
                                        ->placeholder('Contoh: BKU/2026/11/0045'),

                                    DatePicker::make('tanggal_dicairkan')
                                        ->label('Tanggal Pencairan / Selesai (Opsional)')
                                        ->default($record->tanggal_dicairkan ?? now())
                                        ->displayFormat('d/m/Y'),

                                    Textarea::make('catatan')
                                        ->label('Catatan Pemeriksaan (Opsional)')
                                        ->rows(2),
                                ]);
                        }

                        if ($record->status !== 'draft') {
                            return [
                                Grid::make([
                                    'default' => 1,
                                    'lg' => 12,
                                    'xl' => 12,
                                ])
                                    ->schema([
                                        // KOLOM KIRI (5 kolom): FORMULIR EVALUASI, CHECKLIST, & KEPUTUSAN
                                        Group::make($schema)
                                            ->columnSpan([
                                                'default' => 1,
                                                'lg' => 5,
                                                'xl' => 5,
                                            ]),

                                        // KOLOM KANAN (7 kolom): DOKUMEN SPJ (KONSISTEN DENGAN POSISI PREVIEW CETAK)
                                        Group::make([
                                            View::make('filament.components.pedoman-verifikasi-spj')
                                                ->viewData([
                                                    'record' => $record,
                                                    'isVerifikasiMode' => $isPemeriksaanPptkPpk,
                                                    'checklistKeys' => array_keys($checklistOptions),
                                                    'missingRequiredNames' => $missingRequiredNames,
                                                ]),
                                        ])
                                            ->extraAttributes(['wire:ignore' => true, 'style' => 'position: sticky; top: 0.5rem; z-index: 20; align-self: start;'])
                                            ->columnSpan([
                                            'default' => 1,
                                            'lg' => 7,
                                            'xl' => 7,
                                        ]),
                                    ]),
                            ];
                        }

                        return $schema;
                    })
                    ->action(function (PengajuanSpj $record, array $data, SpjWorkflowService $workflowService): void {
                        if (($data['keputusan'] ?? 'setuju') === 'revisi') {
                            $revisiStatus = match ($record->status) {
                                'diajukan' => 'draft',
                                'menunggu_verifikasi_pptk',
                                'menunggu_verifikasi_ppk',
                                'menunggu_persetujuan_pa',
                                'menunggu_verifikasi_bendahara',
                                'revisi_pptk',
                                'revisi_ppk',
                                'revisi_pa',
                                'revisi_bendahara' => 'revisi_pptk',
                                default => 'draft',
                            };

                            $peran = match ($record->status) {
                                'diajukan', 'menunggu_verifikasi_pptk' => 'pptk',
                                'menunggu_verifikasi_ppk', 'revisi_ppk' => 'ppk',
                                'menunggu_persetujuan_pa', 'revisi_pa' => 'pa',
                                'menunggu_verifikasi_bendahara', 'revisi_bendahara' => 'bendahara',
                                default => 'pemeriksa',
                            };

                            $workflowService->transition(
                                $record,
                                $revisiStatus,
                                $data['catatan_revisi'] ?? 'Dikembalikan untuk diperbaiki.',
                                $peran,
                                null
                            );

                            Notification::make()
                                ->title('Berkas SPJ Berhasil Dikembalikan')
                                ->body("Dokumen SPJ dikembalikan dengan status: {$record->fresh()->status_label}")
                                ->warning()
                                ->send();

                            return;
                        }

                        // Simpan data tambahan pada tahapan terkait sebelum transisi status
                        $extraUpdates = [];
                        foreach (['penerima_nama', 'penerima_identitas', 'file_nota_penjual', 'file_kwitansi', 'file_dokumentasi_barang', 'file_spj_ttd', 'justifikasi_selisih', 'nomor_bku', 'tanggal_dicairkan'] as $field) {
                            if (! empty($data[$field])) {
                                $extraUpdates[$field] = $data[$field];
                            }
                        }

                        if (! empty($data['dokumen_syarat_files']) && is_array($data['dokumen_syarat_files'])) {
                            $existingFiles = (array) (($record->fresh()?->dokumen_syarat_files ?? $record->dokumen_syarat_files) ?? []);
                            $mergedFiles = array_merge($existingFiles, array_filter($data['dokumen_syarat_files']));
                            $extraUpdates['dokumen_syarat_files'] = $mergedFiles;

                            foreach ($mergedFiles as $k => $filePath) {
                                if (str_contains($k, 'syarat_')) {
                                    $syaratId = (int) str_replace('syarat_', '', $k);
                                    $syaratItem = \App\Models\MasterSyaratBelanja::find($syaratId);
                                    if ($syaratItem) {
                                        $syaratLower = strtolower($syaratItem->nama_syarat);
                                        if (str_contains($syaratLower, 'nota') || str_contains($syaratLower, 'faktur')) {
                                            $extraUpdates['file_nota_penjual'] = $filePath;
                                        } elseif (str_contains($syaratLower, 'foto') || str_contains($syaratLower, 'dokumentasi')) {
                                            $extraUpdates['file_dokumentasi_barang'] = $filePath;
                                        } elseif (str_contains($syaratLower, 'e-purchasing') || str_contains($syaratLower, 'katalog')) {
                                            $extraUpdates['file_ekatalog_bundel'] = $filePath;
                                        }
                                    }
                                }
                            }
                        }

                        if (! empty($extraUpdates)) {
                            $record->update($extraUpdates);
                        }

                        $nextStatus = match ($record->status) {
                            'draft' => 'diajukan',
                            'diajukan' => 'menunggu_realisasi',
                            'menunggu_realisasi', 'revisi_pptk' => 'menunggu_verifikasi_pptk',
                            'menunggu_verifikasi_pptk' => 'menunggu_verifikasi_ppk',
                            'menunggu_verifikasi_ppk', 'revisi_ppk' => 'siap_ttd_kadis',
                            'siap_ttd_kadis' => 'menunggu_verifikasi_bendahara',
                            'menunggu_persetujuan_pa', 'revisi_pa' => 'dicairkan',
                            'menunggu_verifikasi_bendahara', 'revisi_bendahara' => 'dicairkan',
                            default => $record->status,
                        };

                        // Blokir pengiriman ke PPTK maupun penerusan ke PPK jika masih ada file syarat wajib yang belum diunggah
                        if (in_array($nextStatus, ['menunggu_verifikasi_pptk', 'menunggu_verifikasi_ppk'], true)) {
                            $freshRecord = $record->fresh() ?? $record;
                            $syaratFiles = (array) ($freshRecord->dokumen_syarat_files ?? []);
                            $missingRequired = [];

                            foreach (\App\Models\MasterSyaratBelanja::forSpj($freshRecord) as $ms) {
                                if (! $ms->is_required) {
                                    continue;
                                }
                                $low = strtolower($ms->nama_syarat);
                                $ada = ! empty($syaratFiles["syarat_{$ms->id}"])
                                    || ((str_contains($low, 'nota') || str_contains($low, 'faktur')) && ! empty($freshRecord->file_nota_penjual))
                                    || ((str_contains($low, 'foto') || str_contains($low, 'dokumentasi')) && ! empty($freshRecord->file_dokumentasi_barang))
                                    || ((str_contains($low, 'e-purchasing') || str_contains($low, 'katalog')) && ! empty($freshRecord->file_ekatalog_bundel))
                                    || (str_contains($low, 'kwitansi') && ! empty($freshRecord->file_kwitansi));
                                if (! $ada) {
                                    $missingRequired[] = $ms->nama_syarat;
                                }
                            }

                            if (! empty($missingRequired)) {
                                Notification::make()
                                    ->title('Syarat Dokumen Belum Lengkap')
                                    ->body('Tidak dapat dikirim ke PPTK/PPK sebelum melengkapi syarat wajib: ' . implode(', ', $missingRequired))
                                    ->danger()
                                    ->send();

                                throw new \Filament\Support\Exceptions\Halt();
                            }
                        }

                        $peran = match ($record->status) {
                            'draft', 'menunggu_realisasi', 'revisi_pptk', 'siap_ttd_kadis' => 'staf',
                            'diajukan', 'menunggu_verifikasi_pptk' => 'pptk',
                            'menunggu_verifikasi_ppk', 'revisi_ppk' => 'ppk',
                            'menunggu_persetujuan_pa', 'revisi_pa' => 'pa',
                            'menunggu_verifikasi_bendahara', 'revisi_bendahara' => 'bendahara',
                            default => null,
                        };

                        $workflowService->transition(
                            $record,
                            $nextStatus,
                            $data['catatan'] ?? null,
                            $peran,
                            $data['checklist'] ?? null
                        );

                        Notification::make()
                            ->title('Tahapan SPJ Berhasil Diproses')
                            ->body("Status berkas saat ini: {$record->fresh()->status_label}")
                            ->success()
                            ->send();
                    }),

                // Aksi Menu Tambahan (Ubah, Lihat, Hapus) dirangkum rapi ke dalam ActionGroup Menu Titik Tiga
                ActionGroup::make([
                    ViewAction::make()
                        ->label('Lihat Detail SPJ')
                        ->icon(static::safeIcon('fas-eye', 'heroicon-o-eye'))
                        ->modalHeading(fn(PengajuanSpj $record): string => "Pengajuan SPJ — {$record->nomor_pengajuan}")
                        ->modalWidth(\Filament\Support\Enums\Width::FourExtraLarge)
                        ->extraModalFooterActions(fn(Action $action, PengajuanSpj $record): array => [
                            Action::make('ubah_ke_edit')
                                ->label('Ubah Berkas')
                                ->icon('heroicon-o-pencil-square')
                                ->color('primary')
                                ->url(fn(): string => \App\Filament\Resources\PengajuanSpjs\PengajuanSpjResource::getUrl('edit', ['record' => $record]))
                                ->visible(fn(): bool => $record->status === 'draft'),
                        ]),

                    EditAction::make()
                        ->label('Ubah Berkas')
                        ->icon(static::safeIcon('fas-pen-to-square', 'heroicon-o-pencil'))
                        ->visible(function (PengajuanSpj $record): bool {
                            // Tombol ubah hanya tampil saat berkas belum dikirim (masih berstatus draft)
                            if ($record->status !== 'draft') {
                                return false;
                            }

                            /** @var \App\Models\User|null $user */
                            $user = Auth::user();
                            if (! $user) {
                                return false;
                            }

                            return $user->hasAnyRole(['super_admin', 'admin', 'jf', 'pegawai']) || $user->id === $record->user_id;
                        }),

                    DeleteAction::make()
                        ->label('Hapus Draf')
                        ->icon(static::safeIcon('fas-trash-can', 'heroicon-o-trash'))
                        ->visible(fn(PengajuanSpj $record): bool => $record->status === 'draft'),
                ])
                    ->dropdownPlacement('bottom-start')
                    ->tooltip('Menu Aksi Lainnya')
                    ->icon(static::safeIcon('fas-ellipsis-vertical', 'heroicon-m-ellipsis-vertical'))
                    ->color('gray'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Buat Pengajuan SPJ')
                    ->icon(static::safeIcon('fas-circle-plus', 'heroicon-o-plus-circle'))
                    ->color('primary')
                    ->url(\App\Filament\Resources\PengajuanSpjs\PengajuanSpjResource::getUrl('create')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
