<?php

namespace App\Livewire\Mobile\Lhk;

use App\Filament\Pages\RekapBankAktivitasPage;
use App\Models\Aktivitas;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.mobile')]
#[Title('Rekap Bank Aktivitas Pegawai')]
class RekapBankAktivitas extends Component
{
    public bool $showDetailModal = false;

    public string $detailUserName = '';

    /** @var array<string, array<int, array{nama: string, menit: int}>> */
    public array $detailItems = [
        'umum' => [],
        'kegiatan' => [],
        'tambahan' => [],
    ];

    public function mount(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->hasAnyRole(['super_admin', 'superadmin', 'admin']), 403);
    }

    public function openDetail(int $userId): void
    {
        $target = User::find($userId);
        if (! $target) {
            return;
        }

        $items = Aktivitas::query()
            ->untukUser($target)
            ->with('rencanaAksi:id,sasaran_sub_kegiatan')
            ->get();

        $grouped = ['umum' => [], 'kegiatan' => [], 'tambahan' => []];
        foreach ($items as $a) {
            $entry = ['nama' => (string) $a->nama_aktivitas, 'menit' => (int) ($a->menit ?? 0)];
            if (is_null($a->rencana_aksi_id)) {
                $grouped['umum'][] = $entry;
            } elseif ($a->rencanaAksi?->sasaran_sub_kegiatan === 'Tugas Tambahan') {
                $grouped['tambahan'][] = $entry;
            } else {
                $grouped['kegiatan'][] = $entry;
            }
        }

        $this->detailUserName = $target->name;
        $this->detailItems = $grouped;
        $this->showDetailModal = true;
    }

    public function render()
    {
        $pegawais = User::query()
            ->where('aktif', true)
            ->whereDoesntHave('roles', fn ($q) => $q->whereIn('name', ['super_admin', 'superadmin']))
            ->where('name', 'not like', '%AFRINAL%')
            ->where('name', 'not like', '%RAHMAD%')
            ->where('name', 'not like', '%TRIJONI%')
            ->with(['bidang:id,nama', 'jabatan:id,nama'])
            ->orderBy('name')
            ->get()
            ->map(function (User $u): array {
                $counts = RekapBankAktivitasPage::countByCategory($u);

                return [
                    'id' => $u->id,
                    'name' => $u->name,
                    'nip' => $u->nip ?: '-',
                    'bidang' => $u->bidang?->nama ?? '-',
                    'jabatan' => $u->jabatan?->nama ?? '-',
                    'umum' => $counts['umum'],
                    'kegiatan' => $counts['kegiatan'],
                    'tambahan' => $counts['tambahan'],
                ];
            });

        return view('livewire.mobile.lhk.rekap-bank-aktivitas', [
            'pegawais' => $pegawais,
        ]);
    }
}
