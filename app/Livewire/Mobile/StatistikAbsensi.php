<?php

namespace App\Livewire\Mobile;

use App\Models\AbsensiHarian;
use App\Models\Bidang;
use App\Models\HariLibur;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.mobile')]
#[Title('Statistik Absensi - SAKTI')]
class StatistikAbsensi extends Component
{
    public int $tahun;

    public int $bulan = 0;

    public string $sortBy = 'semua';

    public ?int $bidangId = null;

    public ?int $selectedUserId = null;

    public function updatedBulan(): void
    {
        $this->sortBy = 'semua';
        $this->bidangId = null;
        $this->selectedUserId = null;
    }

    public function updatedTahun(): void
    {
        $this->sortBy = 'semua';
        $this->bidangId = null;
        $this->selectedUserId = null;
    }

    public function updatedSelectedUserId(mixed $value): void
    {
        if ($value) {
            $this->bidangId = null;
        }
    }

    public function resetFilter(): void
    {
        $this->tahun = (int) now()->format('Y');
        $this->bulan = (int) now()->format('n');
        $this->sortBy = 'semua';
        $this->bidangId = null;
        $this->selectedUserId = null;
    }

    public function mount(): void
    {
        $this->tahun = (int) now()->format('Y');
        $this->bulan = (int) now()->format('n');
    }

    public function render(): View
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user !== null, 403);

        $isAllAccess = $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_kepegawaian', 'pa', 'kadis', 'kepala_dinas']);
        $isBidangAccess = ! $isAllAccess && ($user->hasAnyRole(['kabid', 'sekretaris']) || $user->isKepalaBidang());

        $userQuery = User::query()
            ->bukanSuperAdmin()
            ->with('bidang:id,nama')
            ->where('aktif', true);

        if ($isAllAccess && ! $this->selectedUserId) {
            if ($this->bidangId) {
                $userQuery->where('bidang_id', $this->bidangId);
            }
        } elseif ($isBidangAccess) {
            $bidangId = (int) ($user->bidang_id ?: (Bidang::where('kepala_id', $user->id)->value('id') ?? 0));
            $userQuery->where('bidang_id', $bidangId);
        } elseif (! $isAllAccess) {
            $userQuery->whereKey($user->id);
        }

        $allPegawaiOptions = (clone $userQuery)->orderBy('name')->get(['id', 'name']);

        if ($this->selectedUserId) {
            $userQuery->whereKey($this->selectedUserId);
        }

        $pegawais = $userQuery->orderBy('name')->get(['id', 'name', 'nip', 'bidang_id']);
        $userIds = $pegawais->pluck('id')->all();

        $startDate = Carbon::create($this->tahun, $this->bulan > 0 ? $this->bulan : 1, 1)->startOfDay();
        $endDate = Carbon::create($this->tahun, $this->bulan > 0 ? $this->bulan : 12, 1)->endOfMonth()->endOfDay();
        $todayEnd = now()->endOfDay();
        if ($endDate->gt($todayEnd)) {
            $endDate = $todayEnd;
        }

        $hariKerja = 0;
        if ($startDate->lte($endDate)) {
            $liburSet = HariLibur::query()
                ->whereBetween('tanggal', [$startDate->toDateString(), $endDate->toDateString()])
                ->pluck('tanggal')
                ->map(fn ($d): string => Carbon::parse($d)->toDateString())
                ->flip();

            foreach (CarbonPeriod::create($startDate, $endDate) as $day) {
                if (! $day->isWeekend() && ! $liburSet->has($day->toDateString())) {
                    $hariKerja++;
                }
            }
        }

        $statsByUser = empty($userIds)
            ? collect()
            : AbsensiHarian::query()
            ->selectRaw("
                    user_id,
                    SUM(CASE WHEN status = 'hadir' THEN 1 ELSE 0 END) as hadir,
                    SUM(CASE WHEN status = 'terlambat' THEN 1 ELSE 0 END) as terlambat,
                    SUM(CASE WHEN status = 'izin' THEN 1 ELSE 0 END) as izin,
                    SUM(CASE WHEN status = 'sakit' THEN 1 ELSE 0 END) as sakit,
                    SUM(CASE WHEN status = 'cuti' THEN 1 ELSE 0 END) as cuti,
                    SUM(CASE WHEN status = 'dinas_luar' THEN 1 ELSE 0 END) as dinas_luar,
                    SUM(CASE WHEN status = 'tidak_hadir' THEN 1 ELSE 0 END) as tidak_hadir,
                    COUNT(*) as total
                ")
            ->whereIn('user_id', $userIds)
            ->whereYear('tanggal', $this->tahun)
            ->when($this->bulan > 0, fn($q) => $q->whereMonth('tanggal', $this->bulan))
            ->groupBy('user_id')
            ->get()
            ->keyBy('user_id');

        $rows = $pegawais->map(function (User $pegawai) use ($statsByUser, $hariKerja): array {
            $s = $statsByUser->get($pegawai->id);
            $hadir = (int) ($s->hadir ?? 0);
            $terlambat = (int) ($s->terlambat ?? 0);
            $izin = (int) ($s->izin ?? 0);
            $sakit = (int) ($s->sakit ?? 0);
            $cuti = (int) ($s->cuti ?? 0);
            $dl = (int) ($s->dinas_luar ?? 0);
            $alpa = (int) ($s->tidak_hadir ?? 0);
            $total = (int) ($s->total ?? 0);
            $masukEfektif = $hadir + $terlambat + $dl;
            $pembagi = $hariKerja > 0 ? $hariKerja : $total;
            $persen = $pembagi > 0 ? min(100, (int) round(($masukEfektif / $pembagi) * 100)) : 0;

            return [
                'id' => $pegawai->id,
                'name' => $pegawai->name,
                'nip' => $pegawai->nip,
                'bidang' => $pegawai->bidang?->nama ?? '-',
                'hadir' => $hadir,
                'terlambat' => $terlambat,
                'izin' => $izin,
                'sakit' => $sakit,
                'cuti' => $cuti,
                'dinas_luar' => $dl,
                'tidak_hadir' => $alpa,
                'total' => $total,
                'persen' => $persen,
            ];
        });

        $rows = match ($this->sortBy) {
            'terlambat' => $rows->sortByDesc('terlambat')->values(),
            'tidak_hadir' => $rows->sortByDesc('tidak_hadir')->values(),
            'izin' => $rows->sortByDesc('izin')->values(),
            'sakit' => $rows->sortByDesc('sakit')->values(),
            'cuti' => $rows->sortByDesc('cuti')->values(),
            'dinas_luar' => $rows->sortByDesc('dinas_luar')->values(),
            'hadir' => $rows->sortByDesc('persen')->values(),
            default => $rows->values(),
        };

        $summary = [
            'pegawai' => $rows->count(),
            'hadir' => $rows->sum('hadir'),
            'terlambat' => $rows->sum('terlambat'),
            'izin' => $rows->sum('izin'),
            'sakit' => $rows->sum('sakit'),
            'cuti' => $rows->sum('cuti'),
            'dinas_luar' => $rows->sum('dinas_luar'),
            'tidak_hadir' => $rows->sum('tidak_hadir'),
        ];

        $bidangs = $isAllAccess ? Bidang::query()->orderBy('nama')->get(['id', 'nama']) : collect();

        return view('livewire.mobile.statistik-absensi', [
            'rows' => $rows,
            'summary' => $summary,
            'hariKerja' => $hariKerja,
            'bidangs' => $bidangs,
            'pegawaiOptions' => $allPegawaiOptions,
            'isAllAccess' => $isAllAccess,
            'isPimpinan' => $isAllAccess || $isBidangAccess,
        ]);
    }
}
