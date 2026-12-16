<?php

namespace App\Http\Controllers;

use App\Models\AbsensiHarian;
use App\Models\PengaturanAplikasi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CetakLaporanController extends Controller
{
    public function cetakRiwayat(Request $request)
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user && $request->hasValidSignature() && $request->filled('uid')) {
            $user = User::findOrFail((int) $request->query('uid'));
        }
        abort_unless($user, 401);

        // Admin / Superadmin bisa cetak punya bawahan/pegawai dengan menyertakan ?user_id=
        if ($request->has('user_id') && ($user->hasRole(['super_admin', 'admin']) || $user->id == $request->query('user_id'))) {
            $user = User::find($request->query('user_id')) ?? $user;
        }

        $bulan = $request->query('bulan', date('m'));
        $tahun = $request->query('tahun', date('Y'));
        $status = $request->query('status', 'semua');

        $query = AbsensiHarian::where('user_id', $user->id)
            ->whereMonth('tanggal', $bulan)
            ->whereYear('tanggal', $tahun);

        if ($status && $status !== 'semua') {
            if ($status === 'hadir') {
                $query->whereIn('status', ['hadir', 'terlambat']);
            } elseif ($status === 'izin_sakit') {
                $query->whereIn('status', ['izin', 'sakit']);
            } elseif ($status === 'tidak_hadir') {
                $query->whereIn('status', ['tidak_hadir', 'alpa']);
            } else {
                $query->where('status', $status);
            }
        }

        $riwayat = $query->orderBy('tanggal', 'asc')->get();

        if ($status === 'tidak_hadir') {
            $existingDates = AbsensiHarian::where('user_id', $user->id)
                ->whereMonth('tanggal', $bulan)
                ->whereYear('tanggal', $tahun)
                ->pluck('tanggal')
                ->map(fn ($d) => Carbon::parse($d)->toDateString())
                ->flip();

            $start = Carbon::createFromDate((int) $tahun, (int) $bulan, 1)->startOfDay();
            $end = $start->copy()->endOfMonth();
            $today = Carbon::today();
            if ($end->greaterThan($today)) {
                $end = $today;
            }

            for ($day = $start->copy(); $day->lte($end); $day->addDay()) {
                $dateStr = $day->toDateString();
                if (! $day->isWeekend() && ! \App\Models\HariLibur::isHariLibur($day) && ! $existingDates->has($dateStr)) {
                    $riwayat->push((object) [
                        'tanggal' => $dateStr,
                        'jam_masuk' => null,
                        'jam_pulang' => null,
                        'status' => 'alpa',
                        'keterangan' => 'Tidak ada catatan absensi',
                    ]);
                }
            }

            $riwayat = $riwayat->sortBy('tanggal')->values();
        }

        $allBulanIni = AbsensiHarian::where('user_id', $user->id)
            ->whereMonth('tanggal', $bulan)
            ->whereYear('tanggal', $tahun)
            ->get();

        $rekap = [
            'total' => $allBulanIni->count(),
            'hadir' => $allBulanIni->filter(fn($a) => in_array($a->status?->value ?? $a->status, ['hadir', 'terlambat']))->count(),
            'terlambat' => $allBulanIni->filter(fn($a) => ($a->status?->value ?? $a->status) === 'terlambat')->count(),
            'dinas_luar' => $allBulanIni->filter(fn($a) => in_array($a->status?->value ?? $a->status, ['dinas_luar', 'dl']))->count(),
            'izin_sakit' => $allBulanIni->filter(fn($a) => in_array($a->status?->value ?? $a->status, ['izin', 'sakit']))->count(),
            'cuti' => $allBulanIni->filter(fn($a) => ($a->status?->value ?? $a->status) === 'cuti')->count(),
            'alpa' => $allBulanIni->filter(fn($a) => in_array($a->status?->value ?? $a->status, ['tidak_hadir', 'alpa']))->count(),
        ];

        $instansi = \App\Models\Instansi::first();
        $pengaturan = PengaturanAplikasi::getPengaturan();
        $periode = Carbon::createFromDate($tahun, $bulan, 1)->translatedFormat('F Y');

        if ($request->boolean('html')) {
            return view('cetak.riwayat-pdf', compact('user', 'riwayat', 'rekap', 'pengaturan', 'instansi', 'periode', 'status'));
        }

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.riwayat-absensi', compact('user', 'riwayat', 'rekap', 'pengaturan', 'instansi', 'periode', 'status'))
            ->setPaper('a4', 'portrait');

        return $pdf->stream("rekap-absensi-{$tahun}-{$bulan}.pdf");
    }

    public function verifikasiIzin(Request $request, ?string $kode = null)
    {
        $input = trim((string) ($request->query('kode') ?? $request->query('id') ?? $kode ?? ''));
        $izin = null;

        if (filled($input)) {
            $decoded = base64_decode(strtr($input, '-_', '+/'), true);
            $idDecoded = ($decoded !== false && ctype_digit($decoded)) ? (int) $decoded : null;

            $izin = \App\Models\PengajuanIzin::query()
                ->with(['user.jabatan', 'user.bidang', 'jenisIzin', 'approver.jabatan'])
                ->when($idDecoded !== null, fn ($q) => $q->where('id', $idDecoded))
                ->when($idDecoded === null && ctype_digit($input), fn ($q) => $q->where('id', (int) $input))
                ->first();
        }

        $isValid = $izin !== null
            && $izin->status === 'disetujui'
            && filled($izin->hash_dokumen)
            && hash_equals($izin->hash_dokumen, $izin->hitungHashDokumen());

        return view('dokumen.verifikasi-izin', [
            'izin' => $izin,
            'instansi' => \App\Models\Instansi::first(),
            'kode' => $input,
            'isValid' => $isValid,
        ]);
    }

    public function cetakIzinCuti(Request $request, \App\Models\PengajuanIzin $pengajuanIzin)
    {
        $pengajuanIzin->load(['user.jabatan', 'user.bidang', 'user.atasan', 'jenisIzin', 'approver', 'atasanLangsung', 'pybmc']);
        if (! \App\Services\CutiWorkflowService::canPrintSuratCuti($pengajuanIzin, $request->user())) {
            abort(403, 'Surat cuti baru dapat dicetak setelah atasan langsung memberikan pertimbangan.');
        }
        $instansi = \App\Models\Instansi::first();
        $pengaturan = PengaturanAplikasi::getPengaturan();

        $logoPath = null;
        if (file_exists(public_path('images/logo-kabupaten.png'))) {
            $logoPath = $request->boolean('preview')
                ? asset('images/logo-kabupaten.png')
                : public_path('images/logo-kabupaten.png');
        } elseif (file_exists(public_path('images/logo-sijunjung.png'))) {
            $logoPath = $request->boolean('preview')
                ? asset('images/logo-sijunjung.png')
                : public_path('images/logo-sijunjung.png');
        } elseif (! empty($instansi?->logo) && file_exists(public_path('storage/' . $instansi->logo))) {
            $logoPath = $request->boolean('preview')
                ? asset('storage/' . $instansi->logo)
                : public_path('storage/' . $instansi->logo);
        }

        $sisaCutiTahunan = $pengajuanIzin->user?->sisa_cuti ?? 12;

        $qrBase64 = null;
        $trackingUrl = null;
        if ($pengajuanIzin->status === 'disetujui') {
            $qrBase64 = $pengajuanIzin->getQrTrackingBase64();
            $trackingUrl = $pengajuanIzin->getTrackingUrl();
        }

        $saldo = $pengajuanIzin->user
            ? \App\Services\CutiWorkflowService::hitungSaldoCuti($pengajuanIzin->user)
            : [];
        $pybmcInfo = \App\Services\CutiWorkflowService::resolvePybmc();

        $viewData = [
            'izin' => $pengajuanIzin,
            'instansi' => $instansi,
            'pengaturan' => $pengaturan,
            'logoPath' => $logoPath,
            'sisaCutiTahunan' => $saldo['sisa'] ?? $sisaCutiTahunan,
            'saldo' => $saldo,
            'pybmcInfo' => $pybmcInfo,
            'qrBase64' => $qrBase64,
            'trackingUrl' => $trackingUrl,
        ];

        $isCuti = $pengajuanIzin->jenisIzin?->kategori === 'cuti';
        $isPppk = \App\Services\CutiWorkflowService::isPppk($pengajuanIzin->user);
        $viewName = $isCuti
            ? ($isPppk ? 'pdf.surat-cuti-pppk' : 'pdf.surat-cuti-pns')
            : 'pdf.surat-izin';

        if ($request->boolean('preview')) {
            return view($viewName, $viewData);
        }

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView($viewName, $viewData)->setPaper('a4', 'portrait');

        $prefix = ($pengajuanIzin->jenisIzin?->kategori === 'cuti') ? 'Formulir-Cuti-' : 'Surat-Izin-';
        $namaFile = $prefix . str($pengajuanIzin->user?->name ?? 'Pegawai')->slug() . '.pdf';

        return $request->boolean('download')
            ? $pdf->download($namaFile)
            : $pdf->stream($namaFile);
    }

    public static function getPegawaiBelumLengkapData(): \Illuminate\Support\Collection
    {
        return \App\Models\User::query()
            ->bukanSuperAdmin()
            ->with(['bidang:id,nama', 'jabatan:id,nama', 'roles:id,name'])
            ->withCount(['riwayatGolongan', 'riwayatJabatan', 'riwayatPendidikan'])
            ->where('aktif', true)
            ->orderBy('name')
            ->get()
            ->filter(fn (\App\Models\User $p): bool => ! empty($p->missingKepegawaianFields()))
            ->values();
    }

    public static function getBezetingPegawaiData(): \Illuminate\Support\Collection
    {
        return \App\Models\User::query()
            ->bukanSuperAdmin()
            ->with([
                'bidang:id,nama',
                'jabatan:id,nama',
                'riwayatGolongan',
                'riwayatJabatan',
                'riwayatPendidikan',
                'riwayatSertifikat',
            ])
            ->where('aktif', true)
            ->orderByRaw("CASE
                WHEN eselon IS NOT NULL AND eselon != '' AND eselon != '-' THEN 0
                WHEN status_kepegawaian = 'pns' THEN 1
                WHEN status_kepegawaian = 'pppk' THEN 2
                ELSE 3
            END")
            ->orderByRaw("FIELD(COALESCE(eselon, ''), 'II.a', 'II.b', 'III.a', 'III.b', 'IV.a', 'IV.b') ASC")
            ->orderBy('name')
            ->get();
    }

    public function cetakPegawaiBelumLengkap()
    {
        /** @var \App\Models\User|null $authUser */
        $authUser = Auth::user();
        abort_unless($authUser && $authUser->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_kepegawaian', 'sekretaris', 'kepala_dinas']), 403);

        $pengaturan = \App\Models\PengaturanAplikasi::getPengaturan();
        $pegawais = self::getPegawaiBelumLengkapData();

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.pegawai-belum-lengkap', [
            'pegawais' => $pegawais,
            'pengaturan' => $pengaturan,
            'dicetakOleh' => $authUser,
        ])->setPaper('a4', 'portrait');

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline',
        ]);
    }

    public function cetakBezetingPegawai()
    {
        /** @var \App\Models\User|null $authUser */
        $authUser = Auth::user();
        abort_unless($authUser && $authUser->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_kepegawaian', 'sekretaris', 'kepala_dinas']), 403);

        $pengaturan = \App\Models\PengaturanAplikasi::getPengaturan();
        $pegawais = self::getBezetingPegawaiData();

        $kepalaDinas = \App\Models\User::query()
            ->whereHas('roles', fn ($q) => $q->whereIn('name', ['pa', 'kepala_dinas']))
            ->first(['id', 'name', 'nip']);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.bezeting-pegawai', [
            'pegawais' => $pegawais,
            'pengaturan' => $pengaturan,
            'kepalaDinas' => $kepalaDinas,
            'dicetakOleh' => $authUser,
        ])->setPaper('a4', 'landscape');

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline',
        ]);
    }

    public function cetakRekapAbsensi(Request $request)
    {
        /** @var User|null $authUser */
        $authUser = Auth::user();
        abort_unless($authUser !== null && (
            $authUser->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_kepegawaian', 'pimpinan', 'pa', 'pptk', 'ppk'])
            || $authUser->isKepalaBidang()
        ), 403);

        $mode = $request->query('mode', 'bulanan') === 'harian' ? 'harian' : 'bulanan';
        $tanggal = (string) $request->query('tanggal', now()->toDateString());
        $tahun = (int) $request->query('tahun', now()->format('Y'));
        $bulan = (int) $request->query('bulan', now()->format('n'));
        $bidangId = $request->filled('bidang_id') ? (int) $request->query('bidang_id') : null;
        $search = trim((string) $request->query('search', ''));
        $statusFilter = trim((string) $request->query('status', ''));

        $pegawais = User::query()
            ->bukanSuperAdmin()
            ->with(['bidang:id,nama', 'jabatan:id,nama'])
            ->where('aktif', true)
            ->when($bidangId, fn ($q) => $q->where('bidang_id', $bidangId))
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('id')
            ->get(['id', 'name', 'nip', 'bidang_id', 'jabatan_id', 'avatar_url']);

        $instansi = \App\Models\Instansi::first();

        if ($mode === 'harian') {
            $rows = \App\Services\AbsensiRekapService::rekapHarian($pegawais, $tanggal);
            if ($statusFilter !== '') {
                $rows = $rows->filter(function (array $r) use ($statusFilter): bool {
                    $st = (string) ($r['status'] ?? '');
                    return match ($statusFilter) {
                        'tidak_hadir', 'belum_absen' => in_array($st, ['tidak_hadir', 'belum_absen'], true),
                        'dinas_luar' => in_array($st, ['dinas_luar', 'dl'], true),
                        default => $st === $statusFilter,
                    };
                })->values();
            }
            $viewData = [
                'rows' => $rows,
                'instansi' => $instansi,
                'tanggalLabel' => \Carbon\Carbon::parse($tanggal)->translatedFormat('l, d F Y'),
            ];

            if ($request->boolean('preview')) {
                return view('pdf.rekap-absensi-harian', $viewData);
            }

            $pdf = Pdf::loadView('pdf.rekap-absensi-harian', $viewData)->setPaper('a4', 'portrait');
            $filename = "Rekap-Absensi-Harian-{$tanggal}.pdf";

            return $request->boolean('download') ? $pdf->download($filename) : $pdf->stream($filename);
        }

        $rekap = \App\Services\AbsensiRekapService::rekapBulanan($pegawais, $tahun, $bulan);
        $sortBy = (string) $request->query('sort_by', '');
        if ($sortBy === '' && $statusFilter !== '') {
            $sortBy = $statusFilter;
        }
        $rows = match ($sortBy) {
            'terlambat', 'tidak_hadir', 'izin', 'sakit', 'cuti', 'dinas_luar' => $rekap['rows']
                ->filter(fn ($r): bool => (int) ($r[$sortBy] ?? 0) > 0)
                ->sortByDesc($sortBy)
                ->values(),
            'hadir' => $statusFilter === 'hadir'
                ? $rekap['rows']->filter(fn ($r): bool => (int) ($r['hadir'] ?? 0) > 0)->sortByDesc('persen')->values()
                : $rekap['rows']->sortByDesc('persen')->values(),
            default => $rekap['rows'],
        };

        $namaBulan = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
        $periodeLabel = $bulan > 0 ? (($namaBulan[$bulan] ?? $bulan) . ' ' . $tahun) : "Tahun {$tahun}";

        $viewData = [
            'rows' => $rows,
            'hariKerja' => $rekap['hariKerja'],
            'instansi' => $instansi,
            'periodeLabel' => $periodeLabel,
            'sortBy' => $sortBy,
        ];

        if ($request->boolean('preview')) {
            return view('pdf.statistik-absensi', $viewData);
        }

        $pdf = Pdf::loadView('pdf.statistik-absensi', $viewData)->setPaper('a4', 'landscape');
        $filename = "Rekap-Absensi-{$tahun}" . ($bulan > 0 ? "-{$bulan}" : '') . '.pdf';

        return $request->boolean('download') ? $pdf->download($filename) : $pdf->stream($filename);
    }
}
