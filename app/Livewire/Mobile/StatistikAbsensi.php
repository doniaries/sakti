<?php

namespace App\Livewire\Mobile;

use App\Models\Bidang;
use App\Models\User;
use App\Services\AbsensiRekapService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.mobile')]
#[Title('Statistik Absensi - SAKTI')]
class StatistikAbsensi extends Component
{
    public string $mode = 'bulanan';

    public string $tanggal = '';

    public int $tahun;

    public int $bulan = 0;

    public string $sortBy = 'semua';

    public ?int $bidangId = null;

    public ?int $selectedUserId = null;

    public function updatedBidangId(): void
    {
        $this->selectedUserId = null;
    }

    public function selectCategory(string $category): void
    {
        $this->selectedUserId = null;
        $this->sortBy = $this->sortBy === $category ? 'semua' : $category;
    }

    public function resetFilter(): void
    {
        $this->mode = 'bulanan';
        $this->tanggal = now()->toDateString();
        $this->tahun = (int) now()->format('Y');
        $this->bulan = (int) now()->format('n');
        $this->sortBy = 'semua';
        $this->bidangId = null;
        $this->selectedUserId = null;
    }

    public function mount(): void
    {
        $this->tanggal = now()->toDateString();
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

        $pegawais = $userQuery->with(['bidang:id,nama', 'jabatan:id,nama'])->orderBy('id')->get(['id', 'name', 'nip', 'bidang_id', 'jabatan_id', 'avatar_url']);

        if ($this->mode === 'harian') {
            $tanggal = $this->tanggal ?: now()->toDateString();
            $dailyRows = AbsensiRekapService::rekapHarian($pegawais, $tanggal);
            $dailySummary = [
                'pegawai' => $dailyRows->count(),
                'hadir' => $dailyRows->where('status', 'hadir')->count(),
                'terlambat' => $dailyRows->where('status', 'terlambat')->count(),
                'izin_cuti_sakit' => $dailyRows->whereIn('status', ['izin', 'cuti', 'sakit'])->count(),
                'dinas_luar' => $dailyRows->where('status', 'dinas_luar')->count(),
                'belum_alpa' => $dailyRows->whereIn('status', ['belum_absen', 'tidak_hadir'])->count(),
            ];

            $bidangs = $isAllAccess ? Bidang::query()->orderBy('nama')->get(['id', 'nama']) : collect();

            return view('livewire.mobile.statistik-absensi', [
                'rows' => collect(),
                'dailyRows' => $dailyRows,
                'dailySummary' => $dailySummary,
                'summary' => ['pegawai' => 0, 'hadir' => 0, 'terlambat' => 0, 'izin' => 0, 'sakit' => 0, 'cuti' => 0, 'dinas_luar' => 0, 'tidak_hadir' => 0],
                'hariKerja' => 0,
                'bidangs' => $bidangs,
                'pegawaiOptions' => $allPegawaiOptions,
                'isAllAccess' => $isAllAccess,
                'isPimpinan' => $isAllAccess || $isBidangAccess,
            ]);
        }

        $rekap = AbsensiRekapService::rekapBulanan($pegawais, $this->tahun, $this->bulan);
        $hariKerja = $rekap['hariKerja'];
        $rows = $rekap['rows'];

        $rows = match ($this->sortBy) {
            'terlambat', 'tidak_hadir', 'izin', 'sakit', 'cuti', 'dinas_luar' => $rows
                ->filter(fn ($r): bool => (int) ($r[$this->sortBy] ?? 0) > 0)
                ->sortBy([
                    [$this->sortBy, 'desc'],
                    ['name', 'asc'],
                ])
                ->values(),
            'hadir' => $rows->sortBy([
                ['persen', 'desc'],
                ['name', 'asc'],
            ])->values(),
            default => $rows->sortBy([
                ['persen', 'asc'],
                ['name', 'asc'],
            ])->values(),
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
            'dailyRows' => collect(),
            'dailySummary' => null,
            'summary' => $summary,
            'hariKerja' => $hariKerja,
            'bidangs' => $bidangs,
            'pegawaiOptions' => $allPegawaiOptions,
            'isAllAccess' => $isAllAccess,
            'isPimpinan' => $isAllAccess || $isBidangAccess,
        ]);
    }
}
