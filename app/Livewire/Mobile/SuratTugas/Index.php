<?php

declare(strict_types=1);

namespace App\Livewire\Mobile\SuratTugas;

use App\Enums\Eselon;
use App\Models\SuratTugas;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.mobile')]
#[Title('Surat Tugas - SAKTI Mobile')]
class Index extends Component
{
    public ?int $selectedId = null;

    public string $activeTab = 'daftar';

    public string $filterIkut = 'semua';

    public string $searchPegawai = '';

    public function mount(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user !== null, 403);

        $stId = request()->query('surat_tugas_id');
        if ($stId && ! SuratTugas::whereKey($stId)->exists()) {
            $this->dispatch('notify', type: 'warning', title: 'Surat Tugas Tidak Ditemukan', message: 'Surat tugas yang dimaksud sudah tidak ada atau telah dihapus.');
        }
    }

    public function showDetail(int $id): void
    {
        $this->selectedId = $id;
    }

    public function closeDetail(): void
    {
        $this->selectedId = null;
    }

    public function hapus(int $id): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canManageSuratTugas(), 403);

        $surat = SuratTugas::find($id);
        if (! $surat) {
            return;
        }

        if ($surat->status === 'terbit' && ! $user->hasAnyRole(['super_admin', 'superadmin', 'admin'])) {
            $this->dispatch('notify', type: 'warning', title: 'Tidak Dapat Dihapus', message: 'Surat tugas yang sudah terbit hanya dapat dihapus oleh Admin/Superadmin.');
            return;
        }

        $surat->pegawais()->detach();
        $surat->delete();

        if ($this->selectedId === $id) {
            $this->selectedId = null;
        }

        $this->dispatch('notify', type: 'success', title: 'Berhasil', message: 'Surat tugas berhasil dihapus.');
    }

    public function kirim(int $id): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canManageSuratTugas(), 403);

        $surat = SuratTugas::find($id);
        if (! $surat || in_array($surat->status, ['diajukan', 'terbit'], true)) {
            return;
        }

        $isResubmit = $surat->status === 'koreksi' || filled($surat->catatan_koreksi);
        $surat->update(['status' => 'diajukan']);
        $surat->kirimNotifikasiPengajuan();
        $this->dispatch(
            'notify',
            type: 'success',
            title: $isResubmit ? 'Surat Tugas Diajukan Kembali' : 'Surat Tugas Dikirim',
            message: $isResubmit
                ? 'Surat tugas yang diperbaiki telah diajukan kembali ke pimpinan/penandatangan.'
                : 'Permohonan persetujuan surat tugas telah dikirim ke pimpinan/penandatangan.'
        );
    }

    public function render(): View
    {
        /** @var User $user */
        $user = Auth::user();

        $query = SuratTugas::query()
            ->with(['pegawais:id,name'])
            ->latest('id');

        if (! $user->canManageSuratTugas()) {
            $query->where(function ($q) use ($user): void {
                    $q->whereHas('pegawais', fn ($p) => $p->where('users.id', $user->id))
                        ->orWhereJsonContains('penanggung_jawab_ids', $user->id)
                        ->orWhereJsonContains('koordinator_acara_ids', $user->id)
                        ->orWhere('penanggung_jawab_id', $user->id);
                });
        }

        $suratTugasList = $query->simplePaginate(15);
        $selectedSurat = $this->selectedId
            ? $suratTugasList->firstWhere('id', $this->selectedId)
            : null;

        $stats = SuratTugas::query()
            ->where('status', 'terbit')
            ->where(function ($q) use ($user): void {
                $q->whereHas('pegawais', fn ($p) => $p->where('users.id', $user->id))
                    ->orWhereJsonContains('penanggung_jawab_ids', $user->id)
                    ->orWhereJsonContains('koordinator_acara_ids', $user->id)
                    ->orWhere('penanggung_jawab_id', $user->id);
            })
            ->selectRaw('COUNT(*) as total, COALESCE(SUM(CASE WHEN MONTH(tanggal_mulai) = ? AND YEAR(tanggal_mulai) = ? THEN 1 ELSE 0 END), 0) as bulan_ini', [
                now()->month,
                now()->year,
            ])
            ->first();

        $myTotalTerbit = (int) ($stats->total ?? 0);
        $myBulanIni = (int) ($stats->bulan_ini ?? 0);

        $rekapKeikutsertaan = collect();
        $belumPernahCount = 0;
        $sudahIkutCount = 0;

        if ($user->canManageSuratTugas()) {
            $countsByUser = \Illuminate\Support\Facades\DB::table('surat_tugas_user as stu')
                ->join('surat_tugas as st', 'st.id', '=', 'stu.surat_tugas_id')
                ->where('st.status', 'terbit')
                ->whereNull('st.deleted_at')
                ->selectRaw('stu.user_id, COUNT(*) as total_ikut, MAX(st.tanggal_mulai) as terakhir_ikut')
                ->groupBy('stu.user_id')
                ->get()
                ->keyBy('user_id');

            $semuaPegawai = User::query()
                ->bukanSuperAdmin()
                ->where('aktif', true)
                ->whereNotNull('jabatan_tim_kreatif')
                ->where(fn ($q) => $q->whereNull('eselon')->orWhereNotIn('eselon', [
                    Eselon::II_A->value,
                    Eselon::II_B->value,
                    Eselon::III_A->value,
                    Eselon::III_B->value,
                    Eselon::IV_A->value,
                    Eselon::IV_B->value,
                ]))
                ->with('bidang:id,nama')
                ->orderBy('name')
                ->get(['id', 'name', 'bidang_id', 'jabatan_tim_kreatif'])
                ->map(function (User $u) use ($countsByUser): array {
                    $row = $countsByUser->get($u->id);
                    $total = (int) ($row->total_ikut ?? 0);
                    $timLabel = $u->jabatan_tim_kreatif?->getLabel() ?? $u->jabatan_tim_kreatif?->value;

                    return [
                        'id' => $u->id,
                        'name' => $u->name,
                        'bidang' => $u->bidang?->nama ?? '-',
                        'tim_kreatif' => $timLabel ?: 'Tim Kreatif',
                        'total' => $total,
                        'terakhir' => $row?->terakhir_ikut ? \Carbon\Carbon::parse($row->terakhir_ikut)->format('d/m/Y') : null,
                    ];
                })
                ->sortBy([
                    ['total', 'asc'],
                    ['name', 'asc'],
                ])
                ->values();

            $belumPernahCount = $semuaPegawai->where('total', 0)->count();
            $sudahIkutCount = $semuaPegawai->where('total', '>', 0)->count();

            $q = mb_strtolower(trim($this->searchPegawai));
            $rekapKeikutsertaan = $semuaPegawai
                ->when($this->filterIkut === 'belum', fn ($c) => $c->where('total', 0))
                ->when($this->filterIkut === 'sudah', fn ($c) => $c->where('total', '>', 0))
                ->when($q !== '', fn ($c) => $c->filter(
                    fn (array $item): bool => str_contains(mb_strtolower($item['name'] . ' ' . $item['bidang']), $q)
                ))
                ->values();
        }

        return view('livewire.mobile.surat-tugas.index', [
            'suratTugasList' => $suratTugasList,
            'selectedSurat' => $selectedSurat,
            'canCreate' => $user->canManageSuratTugas(),
            'myTotalTerbit' => $myTotalTerbit,
            'myBulanIni' => $myBulanIni,
            'rekapKeikutsertaan' => $rekapKeikutsertaan,
            'belumPernahCount' => $belumPernahCount,
            'sudahIkutCount' => $sudahIkutCount,
        ]);
    }
}
