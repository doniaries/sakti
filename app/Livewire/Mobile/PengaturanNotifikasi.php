<?php

declare(strict_types=1);

namespace App\Livewire\Mobile;

use App\Models\PengaturanAplikasi;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.mobile')]
#[Title('Pengaturan Notifikasi - SAKTI Mobile')]
class PengaturanNotifikasi extends Component
{
    /** @var array<string, bool> */
    public array $notifikasiAktif = [];

    public static function canAccess(?User $user): bool
    {
        return $user !== null && $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_kepegawaian']);
    }

    public function mount(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless(self::canAccess($user), 403, 'Hanya Super Admin / Admin yang dapat mengakses Pengaturan Notifikasi.');

        $this->notifikasiAktif = PengaturanAplikasi::getNotifikasiAktifMap();
    }

    public function toggle(string $key): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless(self::canAccess($user), 403);

        if (! array_key_exists($key, PengaturanAplikasi::DEFAULT_NOTIFIKASI)) {
            return;
        }

        $current = PengaturanAplikasi::getNotifikasiAktifMap();
        $current[$key] = ! ($current[$key] ?? false);

        PengaturanAplikasi::getPengaturan()->update(['notifikasi_aktif' => $current]);
        $this->notifikasiAktif = PengaturanAplikasi::getNotifikasiAktifMap();

        $this->dispatch('notify', [
            'type' => 'success',
            'title' => 'Pengaturan Notifikasi Diperbarui',
            'message' => 'Status notifikasi langsung diterapkan pada sistem.',
        ]);
    }

    public function setSemua(bool $aktif): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless(self::canAccess($user), 403);

        $updated = [];
        foreach (array_keys(PengaturanAplikasi::DEFAULT_NOTIFIKASI) as $key) {
            $updated[$key] = $aktif;
        }

        PengaturanAplikasi::getPengaturan()->update(['notifikasi_aktif' => $updated]);
        $this->notifikasiAktif = PengaturanAplikasi::getNotifikasiAktifMap();

        $this->dispatch('notify', [
            'type' => 'success',
            'title' => $aktif ? 'Semua Notifikasi Diaktifkan' : 'Semua Notifikasi Dinonaktifkan',
            'message' => 'Pengaturan seluruh notifikasi sistem berhasil diperbarui.',
        ]);
    }

    public function tesKirimNotif(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user !== null && $user->hasAnyRole(['super_admin', 'superadmin']), 403);

        $message = \App\Services\PushNotificationService::sendTestNotificationToUser($user);

        $this->dispatch('notify', [
            'type' => 'info',
            'title' => 'Tes Notifikasi SAKTI',
            'message' => $message,
            'forceWebAudio' => true,
        ]);
    }

    public function render(): View
    {
        return view('livewire.mobile.pengaturan-notifikasi', [
            'metaList' => PengaturanAplikasi::NOTIFIKASI_META,
        ]);
    }
}
