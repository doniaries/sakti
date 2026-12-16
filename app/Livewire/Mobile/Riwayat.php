<?php

namespace App\Livewire\Mobile;

use App\Models\AbsensiHarian;
use App\Models\Lhk;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.mobile')]
#[Title('Riwayat Absensi - Absensi LHK Mobile')]
class Riwayat extends Component
{
    public int $bulan;
    public int $tahun;

    #[Url(as: 'status')]
    public string $filterStatus = 'semua';

    public string $filterTanggal = '';

    public ?AbsensiHarian $selectedAbsensi = null;
    public bool $showDetailModal = false;

    public function bukaDetail(int $id): void
    {
        $this->selectedAbsensi = AbsensiHarian::with(['logMasuk', 'logPulang', 'user'])->find($id);
        $this->showDetailModal = true;
    }

    public function tutupDetail(): void
    {
        $this->showDetailModal = false;
        $this->selectedAbsensi = null;
    }

    public function mount()
    {
        $this->bulan = request()->query('bulan', date('m'));
        $this->tahun = request()->query('tahun', date('Y'));
        
        if (request()->has('status')) {
            $this->filterStatus = request()->query('status');
        }
    }

    public function prevMonth()
    {
        $date = Carbon::createFromDate($this->tahun, $this->bulan, 1)->subMonth();
        $this->bulan = $date->format('m');
        $this->tahun = $date->format('Y');
    }

    public function nextMonth()
    {
        $date = Carbon::createFromDate($this->tahun, $this->bulan, 1)->addMonth();
        $this->bulan = $date->format('m');
        $this->tahun = $date->format('Y');
    }

    public function setFilter($status)
    {
        $this->filterStatus = $status;
    }

    public function render()
    {
        $userId = Auth::id();

        // Ambil semua absensi di bulan bersangkutan untuk rekap card
        $startOfMonth = Carbon::create($this->tahun, $this->bulan, 1)->startOfDay();
        $endOfMonth = $startOfMonth->copy()->endOfMonth()->endOfDay();
        $startDate = $startOfMonth->toDateString();
        $endDate = $endOfMonth->toDateString();

        $allBulanIni = AbsensiHarian::where('user_id', $userId)
            ->whereBetween('tanggal', [$startDate, $endDate])
            ->orderBy('tanggal', 'desc')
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

        // Sinkronkan pengajuan izin/sakit/cuti yang disetujui jika belum tercatat di AbsensiHarian
        $existingDates = $allBulanIni->map(fn ($a) => $a->tanggal?->format('Y-m-d'))->filter()->flip();

        $approvedIzins = \App\Models\PengajuanIzin::with('jenisIzin:id,kategori')
            ->where('user_id', $userId)
            ->where('status', 'disetujui')
            ->whereDate('tanggal_mulai', '<=', $endOfMonth)
            ->whereDate('tanggal_selesai', '>=', $startOfMonth)
            ->get();

        $liburSet = $approvedIzins->isNotEmpty()
            ? \App\Models\HariLibur::query()
                ->whereBetween('tanggal', [$startDate, $endDate])
                ->pluck('tanggal')
                ->map(fn ($d): string => Carbon::parse($d)->format('Y-m-d'))
                ->flip()
            : collect();

        foreach ($approvedIzins as $izin) {
            $from = $izin->tanggal_mulai->copy()->max($startOfMonth);
            $to = $izin->tanggal_selesai->copy()->min($endOfMonth);
            foreach (\Carbon\CarbonPeriod::create($from, $to) as $date) {
                $key = $date->format('Y-m-d');
                if ($date->isWeekend() || $liburSet->has($key)) {
                    continue;
                }
                if ($existingDates->has($key)) {
                    continue;
                }
                $existingDates->put($key, true);
                if ($izin->jenisIzin?->kategori === 'cuti') {
                    $rekap['cuti']++;
                } else {
                    $rekap['izin_sakit']++;
                }
                $rekap['total']++;
            }
        }

        // Query berdasarkan filter aktif
        $riwayat = $allBulanIni->filter(function (AbsensiHarian $a): bool {
            if ($this->filterStatus && $this->filterStatus !== 'semua') {
                $statusVal = $a->status?->value ?? (string) $a->status;
                $matchStatus = match ($this->filterStatus) {
                    'hadir' => in_array($statusVal, ['hadir', 'terlambat'], true),
                    'izin_sakit' => in_array($statusVal, ['izin', 'sakit'], true),
                    'tidak_hadir' => in_array($statusVal, ['tidak_hadir', 'alpa'], true),
                    default => $statusVal === $this->filterStatus,
                };
                if (! $matchStatus) {
                    return false;
                }
            }

            if ($this->filterTanggal && $a->tanggal?->format('Y-m-d') !== $this->filterTanggal) {
                return false;
            }

            return true;
        })->values();

        $lhkByTanggal = Lhk::withCount('pekerjaans')
            ->where('user_id', $userId)
            ->whereBetween('tanggal', [$startDate, $endDate])
            ->get()
            ->keyBy(fn (Lhk $lhk) => Carbon::parse($lhk->tanggal)->format('Y-m-d'));

        $totalMenitBulanIni = (int) $allBulanIni->sum(fn (AbsensiHarian $a) => $a->hitungMenitKerjaEfektif());
        $targetBulananAsn = \Illuminate\Support\Facades\Cache::remember(
            "asn_target_bulanan_{$this->tahun}_{$this->bulan}",
            300,
            fn (): array => AbsensiHarian::hitungTargetBulananAsn((int) $this->bulan, (int) $this->tahun)
        );
        $persenJamKerja = $targetBulananAsn['target_menit'] > 0
            ? min(100, (int) round(($totalMenitBulanIni / $targetBulananAsn['target_menit']) * 100))
            : 0;

        return view('livewire.mobile.riwayat', [
            'riwayat' => $riwayat,
            'lhkByTanggal' => $lhkByTanggal,
            'rekap' => $rekap,
            'jamKerjaBulanan' => [
                'total_menit' => $totalMenitBulanIni,
                'total_format' => AbsensiHarian::formatDurasiJamMenit($totalMenitBulanIni),
                'target_format' => $targetBulananAsn['target_format'],
                'hari_kerja' => $targetBulananAsn['hari_kerja'],
                'persen' => $persenJamKerja,
                'target_harian_format' => AbsensiHarian::formatDurasiJamMenit(AbsensiHarian::TARGET_MENIT_HARIAN_ASN),
                'target_mingguan_format' => AbsensiHarian::formatDurasiJamMenit(AbsensiHarian::TARGET_MENIT_MINGGUAN_ASN),
            ],
            'bulanNama' => Carbon::createFromDate($this->tahun, $this->bulan, 1)->translatedFormat('F Y'),
        ]);
    }
}
