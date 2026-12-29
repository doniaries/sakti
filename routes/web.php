<?php

use Illuminate\Support\Facades\Route;
use App\Livewire\Mobile\Auth\Login;
use App\Livewire\Mobile\Dashboard;
use App\Livewire\Mobile\Absensi;
use App\Livewire\Mobile\Riwayat;
use App\Livewire\Mobile\Lhk\Index as LhkIndex;
use App\Livewire\Mobile\Lhk\Form as LhkForm;

Route::get('/', function (\Illuminate\Http\Request $request) {
    $pengaturan = \App\Models\PengaturanAplikasi::getPengaturan();
    $portalLinks = \App\Models\PortalLink::aktif()->get();
    $tema = $request->query('tema', $pengaturan->portal_theme ?? 'default');
    $view = $tema === 'rhoe' ? 'welcome-rhoe' : 'welcome';

    return view($view, compact('pengaturan', 'portalLinks'));
})->name('portal');

Route::get('/panduan', fn () => view('panduan', ['mode' => 'mobile']))->name('panduan');
Route::get('/panduan/filament', fn () => view('panduan', ['mode' => 'filament']))->name('panduan.filament');
Route::get('/mobile', fn () => redirect()->route('mobile.absensi'));
Route::get('/mobile/csrf-refresh', fn () => response()->json(['token' => csrf_token()]))->name('mobile.csrf-refresh');

Route::post('/portal/logout', function () {
    \Illuminate\Support\Facades\Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();
    return redirect()->route('login');
})->name('portal.logout');

// Route Pelacakan & Verifikasi Keaslian Dokumen Transaksi via QR Code (Akses Publik)
Route::get('/lacak-dokumen/{kode?}', [\App\Http\Controllers\DokumenTrackingController::class, 'track'])
    ->name('dokumen.tracking');

Route::get('/verifikasi-surat-tugas/{kode?}', [\App\Http\Controllers\SuratTugasPrintController::class, 'verifikasi'])
    ->name('surat-tugas.verifikasi');

Route::get('/verifikasi-izin/{kode?}', [\App\Http\Controllers\CetakLaporanController::class, 'verifikasiIzin'])
    ->name('pengajuan-izin.verifikasi');

Route::get('/mobile/google-native', [\App\Http\Controllers\Auth\MobileLoginController::class, 'google'])->name('mobile.google-native');

Route::prefix('mobile')->group(function () {
    Route::get('/login', Login::class)->name('mobile.login');
    Route::get('/masuk', Login::class)->name('login');
    Route::post('/masuk', [\App\Http\Controllers\Auth\MobileLoginController::class, 'store'])->name('mobile.login.post');
    Route::post('/biometric-login', [\App\Http\Controllers\Auth\MobileLoginController::class, 'biometric'])->name('mobile.login.biometric');

    // Signed PDF/Cetak routes untuk akses dari aplikasi native Flutter (tanpa cookie sesi browser)
    Route::middleware('signed')->group(function () {
        Route::get('/riwayat/cetak-pdf/signed', [\App\Http\Controllers\CetakLaporanController::class, 'cetakRiwayat'])->name('mobile.riwayat.signed-pdf');
        Route::get('/pengajuan-izin/{pengajuanIzin}/cetak-pdf/signed', [\App\Http\Controllers\CetakLaporanController::class, 'cetakIzinCuti'])->name('mobile.izin.signed-pdf');
        Route::get('/surat-tugas/{suratTugas}/cetak-pdf/signed', [\App\Http\Controllers\SuratTugasPrintController::class, 'cetak'])->name('mobile.surat-tugas.signed-pdf');
        Route::get('/pengajuan-izin/{pengajuanIzin}/sk-penangguhan', function (\App\Models\PengajuanIzin $pengajuanIzin) {
            abort_unless($pengajuanIzin->status === 'ditangguhkan', 404);
            $pengajuanIzin->loadMissing(['user.jabatan', 'user.bidang', 'pybmc.jabatan', 'jenisIzin']);
            if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
                return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.sk-penangguhan-cuti', ['izin' => $pengajuanIzin])
                    ->setPaper('a4', 'portrait')
                    ->stream("SK-Penangguhan-Cuti-{$pengajuanIzin->id}.pdf");
            }
            return view('pdf.sk-penangguhan-cuti', ['izin' => $pengajuanIzin]);
        })->name('mobile.izin.sk-penangguhan');
    });

    
    Route::middleware(['auth', \App\Http\Middleware\BlockOrganisasiFromMobile::class])->group(function () {
        Route::get('/dashboard', Dashboard::class)->name('mobile.dashboard');
        Route::get('/absensi', Absensi::class)->name('mobile.absensi');
        Route::get('/riwayat', Riwayat::class)->name('mobile.riwayat');
        Route::get('/statistik-absensi', \App\Livewire\Mobile\StatistikAbsensi::class)->name('mobile.statistik-absensi');
        Route::get('/disiplin', \App\Livewire\Mobile\Disiplin\Index::class)->name('mobile.disiplin');
        Route::get('/konsultasi', fn () => redirect()->route('mobile.disiplin', ['tab' => 'konsultasi']))->name('mobile.konsultasi');
        Route::get('/disiplin/kasus/{kasus}', \App\Livewire\Mobile\Disiplin\Show::class)->name('mobile.disiplin.show');
        Route::get('/disiplin/kasus/{kasus}/linimasa-pdf', function (\App\Models\KasusDisiplin $kasus) {
            /** @var \App\Models\User|null $user */
            $user = \Illuminate\Support\Facades\Auth::user();
            abort_unless($user && $user->can('viewInternalProteksi', $kasus), 403);

            return app(\App\Services\DisiplinPdfService::class)->downloadLinimasa($kasus);
        })->name('disiplin.linimasa.pdf');
        Route::get('/pembinaan/kegiatan/{kegiatan}/pdf', function (\App\Models\PembinaanKegiatan $kegiatan) {
            $kegiatan->load(['pembina:id,name,nip', 'materi:id,judul', 'pesertas.user.bidang']);
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.pembinaan-kegiatan-daftar-hadir', [
                'kegiatan' => $kegiatan,
                'pengaturan' => \App\Models\PengaturanAplikasi::getPengaturan(),
            ])->setPaper('a4', 'portrait');

            return $pdf->stream('daftar-hadir-kegiatan-' . $kegiatan->id . '.pdf');
        })->name('pembinaan.kegiatan.pdf');
        Route::get('/statistik-absensi/cetak', function (\Illuminate\Http\Request $request) {
            /** @var \App\Models\User|null $user */
            $user = \Illuminate\Support\Facades\Auth::user();
            abort_unless($user !== null, 403);

            $tahun = (int) $request->query('tahun', now()->format('Y'));
            $bulan = (int) $request->query('bulan', 0);
            $sortBy = (string) $request->query('sortBy', 'terlambat');
            $bidangId = $request->filled('bidangId') ? (int) $request->query('bidangId') : null;
            $selectedUserId = $request->filled('selectedUserId') ? (int) $request->query('selectedUserId') : null;

            $comp = new \App\Livewire\Mobile\StatistikAbsensi();
            $comp->tahun = $tahun;
            $comp->bulan = $bulan;
            $comp->sortBy = $sortBy;
            $comp->bidangId = $bidangId;
            $comp->selectedUserId = $selectedUserId;
            $data = $comp->render()->getData();

            $namaBulan = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
            $periodeLabel = $bulan > 0 ? (($namaBulan[$bulan] ?? $bulan) . ' ' . $tahun) : "Tahun {$tahun}";

            $viewData = [
                'rows' => $data['rows'],
                'hariKerja' => $data['hariKerja'],
                'instansi' => \App\Models\Instansi::first(),
                'periodeLabel' => $periodeLabel,
                'sortBy' => $sortBy,
            ];

            if ($request->boolean('preview')) {
                return view('pdf.statistik-absensi', $viewData);
            }

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.statistik-absensi', $viewData)->setPaper('a4', 'landscape');
            $filename = "Statistik-Absensi-{$tahun}" . ($bulan > 0 ? "-{$bulan}" : '') . '.pdf';
            return $request->boolean('download') ? $pdf->download($filename) : $pdf->stream($filename);
        })->name('mobile.statistik-absensi.cetak');
        Route::get('/riwayat/cetak-pdf', [\App\Http\Controllers\CetakLaporanController::class, 'cetakRiwayat'])->name('mobile.riwayat.cetak-pdf');
        Route::middleware('module:lhk')->group(function () {
            Route::get('/lhk', LhkIndex::class)->name('mobile.lhk.index');
            Route::get('/lhk/buat', LhkForm::class)->name('mobile.lhk.create');
            Route::get('/bank-aktivitas', \App\Livewire\Mobile\Lhk\BankAktivitas::class)->name('mobile.lhk.bank-aktivitas');
            Route::get('/rekap-bank-aktivitas', \App\Livewire\Mobile\Lhk\RekapBankAktivitas::class)->name('mobile.lhk.rekap-bank-aktivitas');
            Route::get('/reputasi', \App\Livewire\Mobile\Reputasi::class)->name('mobile.reputasi');
        });
        Route::get('/profil', \App\Livewire\Mobile\Profil::class)->name('mobile.profil');
        Route::post('/pindah-akun', function (\Illuminate\Http\Request $request) {
            /** @var \App\Models\User|null $current */
            $current = \Illuminate\Support\Facades\Auth::user();
            $origCookieId = $request->cookie('sakti_impersonator_id');
            if (! $current || (! $current->hasAnyRole(['super_admin', 'superadmin']) && ! session()->has('impersonate_original_id') && ! $origCookieId)) {
                abort(403);
            }

            if (! session()->has('impersonate_original_id')) {
                session(['impersonate_original_id' => $origCookieId ? (int) $origCookieId : $current->id]);
            }

            $origId = (int) session('impersonate_original_id');
            cookie()->queue('sakti_impersonator_id', (string) $origId, 60 * 24 * 7);

            $target = \App\Models\User::find((int) $request->input('user_id'));
            if (! $target) {
                return redirect()->route('mobile.profil');
            }

            \Illuminate\Support\Facades\Auth::guard('web')->login($target, true);
            session()->put('password_hash_web', $target->getAuthPassword());
            session()->save();

            return redirect()->route('mobile.dashboard');
        })->name('mobile.impersonate');
        Route::get('/kepegawaian', \App\Livewire\Mobile\Kepegawaian::class)->name('mobile.kepegawaian');
        Route::get('/kelengkapan-pegawai', \App\Livewire\Mobile\KelengkapanPegawai::class)->name('mobile.kelengkapan-pegawai');
        Route::get('/agenda', \App\Livewire\Mobile\Agenda::class)->name('mobile.agenda');
        Route::get('/agenda/buat', \App\Livewire\Mobile\AgendaForm::class)->name('mobile.agenda.create');
        Route::get('/agenda/{agenda}/ubah', \App\Livewire\Mobile\AgendaForm::class)->name('mobile.agenda.edit');
        Route::get('/pegawai', \App\Livewire\Mobile\Pegawai::class)->name('mobile.pegawai');
        Route::get('/anggaran', \App\Livewire\Mobile\Anggaran::class)->name('mobile.anggaran');
        Route::get('/tugas-tambahan', \App\Livewire\Mobile\TugasTambahan::class)->name('mobile.tugas-tambahan');
        Route::get('/jadwal-wfh', \App\Livewire\Mobile\JadwalWfh::class)->name('mobile.jadwal-wfh');
        Route::get('/cetak/jadwal-wfh', function () {
            /** @var \App\Models\User|null $user */
            $user = \Illuminate\Support\Facades\Auth::user();
            abort_unless($user && $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_kepegawaian', 'pengelola_absensi']), 403);

            $allAsn = \App\Models\User::query()
                ->bukanSuperAdmin()
                ->where('aktif', true)
                ->with(['jabatan:id,nama', 'bidang:id,nama', 'roles:id,name'])
                ->orderBy('bidang_id')
                ->orderBy('name')
                ->get()
                ->reject(function (\App\Models\User $u): bool {
                    $statusVal = $u->status_kepegawaian instanceof \BackedEnum
                        ? (string) $u->status_kepegawaian->value
                        : (string) ($u->status_kepegawaian ?? '');

                    return $u->hasRole('pegawai_kontrak')
                        || $statusVal === \App\Enums\StatusKepegawaian::KONTRAK->value
                        || ($u->bidang_id === null && $u->atasan_id !== null)
                        || str_contains(strtolower((string) ($u->jabatan?->nama ?? '')), 'geopark');
                })
                ->values();

            return view('cetak.jadwal-wfh', [
                'instansi' => \App\Models\Instansi::first(),
                'allAsn' => $allAsn,
            ]);
        })->name('cetak.jadwal-wfh');

        Route::get('/cetak/hibah-dpa/{hibah}', function (\App\Models\Hibah $hibah) {
            /** @var \App\Models\User|null $user */
            $user = \Illuminate\Support\Facades\Auth::user();
            abort_unless($user && $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_keuangan', 'pa', 'kabid', 'penerima_hibah']), 403);
            if ($user->hasRole('penerima_hibah') && ! $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'pa'])) {
                abort_unless($hibah->penerimaHibah?->user_id === $user->id, 403);
            }

            $hibah->load(['penerimaHibah', 'kegiatans.rincians']);

            return view('cetak.hibah-dpa', [
                'instansi' => \App\Models\Instansi::first(),
                'hibah' => $hibah,
            ]);
        })->name('cetak.hibah-dpa');

        Route::get('/cetak/hibah-kwitansi/{hibah}', function (\App\Models\Hibah $hibah) {
            /** @var \App\Models\User|null $user */
            $user = \Illuminate\Support\Facades\Auth::user();
            abort_unless($user && $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_keuangan', 'pa', 'kabid', 'bendahara', 'penerima_hibah']), 403);

            $hibah->load(['penerimaHibah', 'pencairans']);

            return view('cetak.hibah-kwitansi', [
                'instansi' => \App\Models\Instansi::first(),
                'hibah' => $hibah,
            ]);
        })->name('cetak.hibah-kwitansi');

        Route::get('/admin/hibah-spj/{record}/preview', function (\Illuminate\Http\Request $request, \App\Models\HibahSpj $record) {
            /** @var \App\Models\User|null $user */
            $user = \Illuminate\Support\Facades\Auth::user();
            abort_unless($user && $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_keuangan', 'pa', 'kabid', 'penerima_hibah']), 403);
            $record->loadMissing(['hibah.penerimaHibah', 'rincian', 'bendaharaUser', 'ketuaUser', 'details']);

            return view('pdf.hibah-spj-dokumen', [
                'spj' => $record,
                'tipeDokumen' => (string) $request->query('tipe', 'semua'),
            ]);
        })->name('admin.hibah-spj.preview');

        Route::get('/admin/hibah-spj/{record}/cetak', function (\Illuminate\Http\Request $request, \App\Models\HibahSpj $record) {
            /** @var \App\Models\User|null $user */
            $user = \Illuminate\Support\Facades\Auth::user();
            abort_unless($user && $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_keuangan', 'pa', 'kabid', 'penerima_hibah']), 403);
            $record->loadMissing(['hibah.penerimaHibah', 'rincian', 'bendaharaUser', 'ketuaUser', 'details']);
            $tipe = (string) $request->query('tipe', 'semua');
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.hibah-spj-dokumen', [
                'spj' => $record,
                'tipeDokumen' => $tipe ?: 'semua',
            ])->setPaper([0, 0, 609.45, 935.43], 'portrait');

            return $pdf->stream('SPJ-HIBAH-' . str_replace(['/', '\\'], '-', $record->nomor_spj) . '.pdf');
        })->name('admin.hibah-spj.cetak');

        Route::get('/admin/hibah-spj/{record}/lampiran/{field}', function (\App\Models\HibahSpj $record, string $field) {
            /** @var \App\Models\User|null $user */
            $user = \Illuminate\Support\Facades\Auth::user();
            abort_unless($user && $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_keuangan', 'pa', 'kabid', 'penerima_hibah']), 403);

            $column = match ($field) {
                'nota' => 'file_nota_penjual',
                'kwitansi' => 'file_kwitansi',
                'foto' => 'file_dokumentasi_barang',
                default => abort(404),
            };
            $path = $record->{$column};
            abort_if(empty($path), 404);
            $disk = \Illuminate\Support\Facades\Storage::disk('public')->exists($path)
                ? 'public'
                : (\Illuminate\Support\Facades\Storage::disk('local')->exists($path) ? 'local' : null);
            abort_if($disk === null, 404);

            $mime = \Illuminate\Support\Facades\Storage::disk($disk)->mimeType($path) ?: 'application/octet-stream';

            if (request()->query('mode') === 'base64') {
                return response()->json([
                    'mime' => $mime,
                    'data' => base64_encode(\Illuminate\Support\Facades\Storage::disk($disk)->get($path)),
                ]);
            }

            return \Illuminate\Support\Facades\Storage::disk($disk)->response($path, basename($path), [
                'Content-Type' => $mime,
                'Content-Disposition' => 'inline; filename="' . basename($path) . '"',
            ]);
        })->name('admin.hibah-spj.lampiran');

        Route::get('/cetak/hibah-lpj/{hibahLpj}', function (\App\Models\HibahLpj $hibahLpj) {
            /** @var \App\Models\User|null $user */
            $user = \Illuminate\Support\Facades\Auth::user();
            abort_unless($user && $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_keuangan', 'pa', 'kabid', 'penerima_hibah']), 403);
            if ($user->hasRole('penerima_hibah') && ! $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'pa'])) {
                abort_unless($hibahLpj->hibah?->penerimaHibah?->user_id === $user->id, 403);
            }

            $hibahLpj->load(['hibah.penerimaHibah', 'details.hibahRincian']);

            return view('cetak.hibah-lpj', [
                'instansi' => \App\Models\Instansi::first(),
                'lpj' => $hibahLpj,
            ]);
        })->name('cetak.hibah-lpj');
        Route::get('/surat-tugas', \App\Livewire\Mobile\SuratTugas\Index::class)->name('mobile.surat-tugas.index');
        Route::get('/surat-tugas/buat', \App\Livewire\Mobile\SuratTugas\Form::class)->name('mobile.surat-tugas.create');
        Route::get('/surat-tugas/{suratTugas}/edit', \App\Livewire\Mobile\SuratTugas\Form::class)->name('mobile.surat-tugas.edit');
        Route::get('/dinas-luar', \App\Livewire\Mobile\DinasLuar::class)->name('mobile.dinas-luar');
        Route::post('/push-subscribe', function (\Illuminate\Http\Request $request) {
            /** @var \App\Models\User|null $user */
            $user = \Illuminate\Support\Facades\Auth::user();
            if (! $user) {
                return response()->json(['ok' => false], 401);
            }
            $data = $request->validate([
                'endpoint' => ['required', 'url'],
                'keys.p256dh' => ['required', 'string'],
                'keys.auth' => ['required', 'string'],
            ]);
            $user->updatePushSubscription(
                $data['endpoint'],
                $data['keys']['p256dh'],
                $data['keys']['auth']
            );
            return response()->json(['ok' => true]);
        })->name('mobile.push-subscribe');
        Route::post('/fcm-token', [\App\Http\Controllers\Api\NotificationController::class, 'saveFcmToken'])
            ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])
            ->name('mobile.fcm-token');

        Route::get('/rekap-kelengkapan/pdf', function () {
            /** @var \App\Models\User|null $user */
            $user = \Illuminate\Support\Facades\Auth::user();
            abort_unless($user && $user->hasAnyRole(['super_admin', 'superadmin', 'admin']), 403);

            $items = \App\Models\User::query()
                ->with(['riwayatPendidikan:id,user_id,jenjang'])
                ->withCount(['riwayatGolongan', 'riwayatJabatan', 'riwayatPendidikan'])
                ->where('aktif', true)
                ->orderBy('name')
                ->get()
                ->map(function (\App\Models\User $pegawai) {
                    $jenjangs = $pegawai->riwayatPendidikan
                        ->pluck('jenjang')
                        ->map(fn($j) => strtoupper((string) ($j instanceof \BackedEnum ? $j->value : $j)))
                        ->all();

                    $checks = [
                        'Data Utama' => ! empty($pegawai->name) && ! empty($pegawai->nip) && ! empty($pegawai->email) && ! empty($pegawai->no_hp),
                        'Administrasi' => ! empty($pegawai->nik) && ! empty($pegawai->npwp),
                        'Golongan' => (int) ($pegawai->riwayat_golongan_count ?? 0) > 0,
                        'Jabatan' => (int) ($pegawai->riwayat_jabatan_count ?? 0) > 0,
                        'Pendidikan' => (int) ($pegawai->riwayat_pendidikan_count ?? 0) > 0,
                        'Keluarga' => ! empty($pegawai->no_kk),
                    ];
                    $done = collect($checks)->filter()->count();

                    return [
                        'name' => $pegawai->name,
                        'nip' => $pegawai->nip ?: '-',
                        'pct' => (int) round(($done / count($checks)) * 100),
                        'missing' => collect($checks)->reject()->keys()->values()->all(),
                        'sd' => collect($jenjangs)->contains(fn($j) => str_contains($j, 'SD')),
                        'sltp' => collect($jenjangs)->contains(fn($j) => str_contains($j, 'SLTP') || str_contains($j, 'SMP')),
                        'slta' => collect($jenjangs)->contains(fn($j) => str_contains($j, 'SLTA') || str_contains($j, 'SMA') || str_contains($j, 'SMK')),
                        'pt' => collect($jenjangs)->contains(fn($j) => preg_match('/^(D1|D2|D3|D4|S1|S2|S3)/', $j) === 1),
                    ];
                });

            return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.rekap-kelengkapan-pegawai', ['items' => $items])
                ->setPaper('a4', 'portrait')
                ->stream('rekap-kelengkapan-pegawai.pdf');
        })->name('mobile.rekap-kelengkapan.pdf');
        Route::middleware('module:izin')->group(function () {
            Route::get('/izin', \App\Livewire\Mobile\Izin\Index::class)->name('mobile.izin.index');
            Route::get('/izin/buat', \App\Livewire\Mobile\Izin\Form::class)->name('mobile.izin.create');
        });
        Route::get('/pengajuan-izin/{pengajuanIzin}/cetak-pdf', [\App\Http\Controllers\CetakLaporanController::class, 'cetakIzinCuti'])->name('pengajuan-izin.cetak-pdf');
        Route::get('/admin/pegawai/cetak-belum-lengkap', [\App\Http\Controllers\CetakLaporanController::class, 'cetakPegawaiBelumLengkap'])->name('pegawai.cetak-belum-lengkap');
        Route::get('/admin/pegawai/cetak-bezeting', [\App\Http\Controllers\CetakLaporanController::class, 'cetakBezetingPegawai'])->name('pegawai.cetak-bezeting');
        Route::get('/persetujuan', \App\Livewire\Mobile\Persetujuan::class)->name('mobile.persetujuan');
        Route::get('/wfh', \App\Livewire\Mobile\Wfh\Index::class)->middleware('module:wfh')->name('mobile.wfh.index');
        Route::get('/hari-libur', \App\Livewire\Mobile\HariLibur::class)->name('mobile.hari-libur');
        Route::get('/pengaturan-lokasi', \App\Livewire\Mobile\PengaturanLokasi::class)->name('mobile.pengaturan-lokasi');
        Route::get('/pengaturan-modul', \App\Livewire\Mobile\PengaturanModul::class)->name('mobile.pengaturan-modul');
        Route::get('/pengaturan-notifikasi', \App\Livewire\Mobile\PengaturanNotifikasi::class)->name('mobile.pengaturan-notifikasi');
    });
});

Route::middleware('auth')->group(function () {
    Route::get('/admin/pengajuan-spj/{record}/preview', [\App\Http\Controllers\SpjPrintController::class, 'preview'])
        ->name('admin.pengajuan-spj.preview');
    Route::get('/admin/pengajuan-spj/{record}/cetak', [\App\Http\Controllers\SpjPrintController::class, 'print'])
        ->name('admin.pengajuan-spj.cetak');
    Route::get('/admin/pengajuan-spj/{record}/lampiran/{field}', [\App\Http\Controllers\SpjPrintController::class, 'attachment'])
        ->name('admin.pengajuan-spj.lampiran');
    Route::post('/admin/pengajuan-spj/{record}/upload-syarat', [\App\Http\Controllers\SpjPrintController::class, 'uploadSyarat'])
        ->name('admin.pengajuan-spj.upload-syarat');
    Route::get('/admin/laporan/lrfk/preview', [\App\Http\Controllers\LaporanPrintController::class, 'previewLrfk'])
        ->name('admin.laporan.lrfk.preview');
    Route::get('/admin/laporan/lrfk/cetak', [\App\Http\Controllers\LaporanPrintController::class, 'cetakLrfk'])
        ->name('admin.laporan.lrfk.cetak');
    Route::get('/admin/laporan/fungsional/preview', [\App\Http\Controllers\LaporanPrintController::class, 'previewLpjFungsional'])
        ->name('admin.laporan.fungsional.preview');
    Route::get('/admin/laporan/fungsional/cetak', [\App\Http\Controllers\LaporanPrintController::class, 'cetakLpjFungsional'])
        ->name('admin.laporan.fungsional.cetak');
    Route::get('/admin/rekap-absensi/cetak', [\App\Http\Controllers\CetakLaporanController::class, 'cetakRekapAbsensi'])
        ->name('admin.rekap-absensi.cetak');
    Route::get('/admin/surat-tugas/{suratTugas}/cetak-pdf', [\App\Http\Controllers\SuratTugasPrintController::class, 'cetak'])
        ->name('surat-tugas.cetak-pdf');
    Route::get('/admin/surat-tugas/{suratTugas}/laporan-pdf', [\App\Http\Controllers\SuratTugasPrintController::class, 'cetakLaporan'])
        ->name('surat-tugas.laporan-pdf');
    Route::get('/admin/surat-tugas/{suratTugas}/download-word', [\App\Http\Controllers\SuratTugasPrintController::class, 'downloadWord'])
        ->name('surat-tugas.download-word');
    Route::get('/admin/buku-inventaris/cetak', [\App\Http\Controllers\BukuInventarisPrintController::class, 'cetak'])
        ->name('admin.buku-inventaris.cetak');
    Route::get('/admin/berita-acara-bmd/{beritaAcaraBmd}/cetak', [\App\Http\Controllers\BeritaAcaraBmdPrintController::class, 'cetak'])
        ->name('admin.berita-acara-bmd.cetak');
    Route::get('/admin/pegawai/berkas/preview', function (\Illuminate\Http\Request $request) {
        /** @var \App\Models\User|null $authUser */
        $authUser = \Illuminate\Support\Facades\Auth::user();
        abort_unless($authUser, 403);

        $path = ltrim(str_replace('\\', '/', (string) $request->query('path', '')), '/');
        abort_if($path === '' || str_contains($path, '..'), 404);

        $baseDir = realpath(storage_path('app/public'));
        $fullPath = realpath(storage_path('app/public/' . $path));
        abort_if($baseDir === false || $fullPath === false || ! str_starts_with($fullPath, $baseDir . DIRECTORY_SEPARATOR) || ! is_file($fullPath), 404);

        if (preg_match('#^dokumen_pegawai/(\d+)/#', $path, $matches)) {
            $owner = \App\Models\User::query()->find((int) $matches[1]);
            abort_unless($owner && ($authUser->id === $owner->id || $authUser->can('view', $owner)), 403);
        } elseif (preg_match('#^(dokumen_ijazah|dokumen_sk_jabatan|dokumen_sk_golongan|dokumen_sertifikat)/#', $path)) {
            $isAuthorized = $authUser->hasAnyRole(['super_admin', 'admin', 'admin_kepegawaian', 'pa', 'pptk'])
                || $authUser->riwayatPendidikan()->where('file_ijazah', $path)->exists()
                || $authUser->riwayatJabatan()->where('file_sk_jabatan', $path)->exists()
                || $authUser->riwayatGolongan()->where('file_sk_golongan', $path)->exists();
            abort_unless($isAuthorized, 403);
        } else {
            abort(403);
        }

        return response()->file($fullPath, [
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=300',
        ]);
    })->name('admin.pegawai.berkas.preview');
});

// Fallback jika browser melakukan GET pada endpoint livewire/update
Route::get('livewire/update', function () {
    $bidang = request()->query('bidang');
    $params = $bidang ? ['bidang' => $bidang] : [];
    return redirect()->to(\App\Filament\Resources\PengajuanSpjs\PengajuanSpjResource::getUrl('index', $params));
});

// Fallback jika hosting cPanel/VPS belum menjalankan storage:link atau Nginx memblokir static symlink
Route::get('/storage/{path}', function (string $path) {
    $cleanPath = ltrim(str_replace('\\', '/', $path), '/');
    abort_if($cleanPath === '' || str_contains($cleanPath, '..'), 404);

    $baseDir = realpath(storage_path('app/public'));
    $filePath = realpath(storage_path('app/public/' . $cleanPath));

    abort_if($baseDir === false || $filePath === false || ! str_starts_with($filePath, $baseDir . DIRECTORY_SEPARATOR) || ! is_file($filePath), 404);

    return response()->file($filePath);
})->where('path', '.*');

// Route direct streaming file storage publik jika symlink public/storage belum aktif
Route::get('/media-file/{path}', function (string $path) {
    $cleanPath = ltrim(str_replace('\\', '/', $path), '/');
    abort_if($cleanPath === '' || str_contains($cleanPath, '..'), 404);

    $baseDir = realpath(storage_path('app/public'));
    $filePath = realpath(storage_path('app/public/' . $cleanPath));

    abort_if($baseDir === false || $filePath === false || ! str_starts_with($filePath, $baseDir . DIRECTORY_SEPARATOR) || ! is_file($filePath), 404);

    return response()->file($filePath);
})->where('path', '.*')->name('media.serve');

// Route Autentikasi Google OAuth (SSO)
Route::middleware('web')->group(function () {
    Route::get('/auth/google', [\App\Http\Controllers\Auth\GoogleAuthController::class, 'redirectToGoogle'])->name('auth.google');
    Route::get('/auth/google/drive', [\App\Http\Controllers\Auth\GoogleAuthController::class, 'redirectToGoogleDrive'])->middleware('auth')->name('auth.google.drive');
    Route::get('/auth/google/callback', [\App\Http\Controllers\Auth\GoogleAuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');
});




Route::get('/robots.txt', function () {
    $content = implode("\n", [
        'User-agent: *',
        'Allow: /',
        'Disallow: /admin',
        'Disallow: /api/',
        'Sitemap: ' . url('/sitemap.xml'),
    ]);

    return response($content, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
});

Route::get('/sitemap.xml', function () {
    $lastmod = now()->toAtomString();
    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
        . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n"
        . '  <url>' . "\n"
        . '    <loc>' . e(url('/')) . '</loc>' . "\n"
        . '    <lastmod>' . $lastmod . '</lastmod>' . "\n"
        . '    <changefreq>daily</changefreq>' . "\n"
        . '    <priority>1.0</priority>' . "\n"
        . '  </url>' . "\n"
        . '</urlset>';

    return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
});

Route::get('/downloads/sakti-mobile.apk', function () {
    $changelog = json_decode((string) @file_get_contents(public_path('changelog.json')), true);
    $apkUrl = is_array($changelog) ? ($changelog['apk_url'] ?? null) : null;

    if (is_string($apkUrl) && $apkUrl !== '' && ! str_ends_with($apkUrl, '/downloads/sakti-mobile.apk')) {
        return redirect()->away($apkUrl);
    }

    abort(404);
})->name('downloads.sakti-mobile');
