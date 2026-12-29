<?php

declare(strict_types=1);

namespace App\Livewire\Mobile;

use App\Models\Bidang;
use App\Models\MasterSubKegiatan;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.mobile')]
#[Title('Anggaran (DPA/RKA) - SAKTI Mobile')]
class Anggaran extends Component
{
    public ?int $bidangId = null;

    public string $search = '';

    public function mount(): void
    {
        abort_unless(Auth::check(), 403);
    }

    public function setBidang(?int $id): void
    {
        $this->bidangId = $id;
    }

    public function render(): View
    {
        $bidangs = Bidang::query()->orderBy('nama')->get(['id', 'nama']);

        $query = MasterSubKegiatan::query()
            ->with(['kegiatan.bidang:id,nama', 'kegiatan.program:id,kode_program,nama_program'])
            ->when($this->bidangId, fn ($q) => $q->whereHas('kegiatan', fn ($k) => $k->where('bidang_id', $this->bidangId)))
            ->when(trim($this->search) !== '', function ($q): void {
                $term = '%' . trim($this->search) . '%';
                $q->where(function ($sub) use ($term): void {
                    $sub->where('nama_sub_kegiatan', 'like', $term)
                        ->orWhere('kode_sub_kegiatan', 'like', $term)
                        ->orWhereHas('kegiatan', fn ($k) => $k->where('nama_kegiatan', 'like', $term)
                            ->orWhereHas('program', fn ($p) => $p->where('nama_program', 'like', $term)));
                });
            })
            ->orderBy('kode_sub_kegiatan');

        $items = $query->get();

        $totalPagu = (float) $items->sum('total_pagu');
        $totalRealisasi = (float) $items->sum('total_realisasi');
        $totalSisa = $totalPagu - $totalRealisasi;

        $groupedKegiatan = $items
            ->groupBy('master_kegiatan_id')
            ->map(function ($subs) {
                $first = $subs->first();
                $pagu = (float) $subs->sum('total_pagu');
                $realisasi = (float) $subs->sum('total_realisasi');

                return [
                    'id' => $first->master_kegiatan_id,
                    'program' => $first->kegiatan?->program?->nama_program ?? '-',
                    'kode_program' => $first->kegiatan?->program?->kode_program ?? '',
                    'nama_kegiatan' => $first->kegiatan?->nama_kegiatan ?? 'Kegiatan',
                    'kode_kegiatan' => $first->kegiatan?->kode_kegiatan ?? '',
                    'bidang' => $first->kegiatan?->bidang?->nama ?? '-',
                    'pagu' => $pagu,
                    'realisasi' => $realisasi,
                    'sisa' => $pagu - $realisasi,
                    'subs' => $subs,
                ];
            })
            ->values();

        return view('livewire.mobile.anggaran', [
            'bidangs' => $bidangs,
            'groupedKegiatan' => $groupedKegiatan,
            'totalPagu' => $totalPagu,
            'totalRealisasi' => $totalRealisasi,
            'totalSisa' => $totalSisa,
            'totalSub' => $items->count(),
        ]);
    }
}
