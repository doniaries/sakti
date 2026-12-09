<?php

namespace App\Livewire\Mobile;

use App\Models\AgendaKegiatan;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.mobile')]
class Agenda extends Component
{
    public function hapusAgenda(int $id): void
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        $agenda = AgendaKegiatan::find($id);
        if (! $agenda) {
            return;
        }

        $canManage = $this->canManageAgenda($user);
        abort_unless($canManage, 403);

        $agenda->delete();

        $this->dispatch('notify', type: 'success', title: 'Agenda Dihapus', message: 'Agenda kegiatan berhasil dihapus.');
    }

    private function canManageAgenda(?User $user): bool
    {
        if (! $user) {
            return false;
        }
        if ($user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'pa', 'sekretaris', 'kabid', 'ajudan'])) {
            return true;
        }
        $jabatan = strtolower((string) ($user->jabatan?->nama ?? ''));
        $timRaw = $user->jabatan_tim_kreatif instanceof \BackedEnum
            ? $user->jabatan_tim_kreatif->value
            : (string) ($user->jabatan_tim_kreatif ?? '');
        $tim = strtolower($timRaw);

        return str_contains($jabatan, 'kabid')
            || str_contains($jabatan, 'kepala bidang')
            || str_contains($jabatan, 'jf')
            || str_contains($jabatan, 'fungsional')
            || str_contains($jabatan, 'ajudan')
            || str_contains($tim, 'ajudan');
    }

    public function delegasikanAgenda(int $agendaId, int $penggantiId): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user) {
            abort(403);
        }

        $disposisi = \App\Models\AgendaDisposisi::where('agenda_kegiatan_id', $agendaId)
            ->where('user_id', $user->id)
            ->first();

        if (! $disposisi) {
            $this->dispatch('notify', ['type' => 'error', 'title' => 'Tidak Diizinkan', 'message' => 'Anda tidak terdaftar pada disposisi agenda ini.']);
            return;
        }

        $pengganti = User::findOrFail($penggantiId);
        $instruksiBaru = "Dihadiri oleh {$pengganti->name} (menggantikan {$user->name})";
        $disposisi->update([
            'user_id' => $pengganti->id,
            'instruksi' => $instruksiBaru,
        ]);

        try {
            $disposisi->agendaKegiatan?->notifyDisposisiRecipients([$pengganti->id], $instruksiBaru);
        } catch (\Throwable) {
        }

        $this->dispatch('notify', [
            'type' => 'success',
            'title' => 'Berhasil Didelegasikan',
            'message' => "Agenda didelegasikan kepada {$pengganti->name}.",
        ]);
    }

    public function ingatkanAgenda(int $id): void
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        abort_unless($this->canManageAgenda($user), 403);

        $agenda = AgendaKegiatan::with('disposisis.user')->find($id);
        if (! $agenda) {
            return;
        }

        $users = $agenda->disposisis->pluck('user')->filter()->unique('id')->values();
        if ($users->isEmpty()) {
            $this->dispatch('notify', type: 'warning', title: 'Tidak Ada Penerima', message: 'Belum ada pegawai yang ditunjuk pada agenda ini.');
            return;
        }
        $tanggal = $agenda->tanggal?->format('d/m/Y') ?? '-';
        $jam = $agenda->jam_mulai ? substr((string) $agenda->jam_mulai, 0, 5) : '';
        $tempat = $agenda->tempat ? " di {$agenda->tempat}" : '';

        \App\Services\PushNotificationService::sendToUsers(
            $users,
            "Pengingat Agenda: {$agenda->judul}",
            "Jadwal: {$tanggal} {$jam}{$tempat}",
            ['type' => 'agenda', 'id' => (string) $agenda->id, 'url' => '/mobile/agenda'],
            'warning'
        );

        $agenda->update(['reminder_sent_at' => now()]);

        $this->dispatch('notify', type: 'success', title: 'Pengingat Terkirim', message: 'Notifikasi pengingat agenda berhasil dikirim.');
    }

    public function render()
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        $today = Carbon::today()->toDateString();

        $isKadisOrAdmin = $user && $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'pa', 'kadis']);

        $baseQuery = AgendaKegiatan::query()
            ->with(['disposisis.user:id,name'])
            ->when(! $isKadisOrAdmin && $user, function ($query) use ($user) {
                $query->where(function ($q) use ($user) {
                    $q->whereHas('disposisis', fn ($d) => $d->where('user_id', $user->id))
                        ->orWhere('created_by', $user->id);
                });
            });

        $todayAgendas = (clone $baseQuery)
            ->whereDate('tanggal', $today)
            ->orderBy('jam_mulai')
            ->get();

        $upcomingAgendas = (clone $baseQuery)
            ->whereDate('tanggal', '>', $today)
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->limit(15)
            ->get();

        $pastAgendas = (clone $baseQuery)
            ->whereDate('tanggal', '<', $today)
            ->orderByDesc('tanggal')
            ->orderByDesc('jam_mulai')
            ->limit(20)
            ->get();

        return view('livewire.mobile.agenda', [
            'todayAgendas' => $todayAgendas,
            'upcomingAgendas' => $upcomingAgendas,
            'pastAgendas' => $pastAgendas,
            'isKadisOrAdmin' => $isKadisOrAdmin,
        ]);
    }
}
