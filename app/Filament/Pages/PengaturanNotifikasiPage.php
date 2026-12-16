<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\PengaturanAplikasi;
use App\Models\User;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class PengaturanNotifikasiPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $navigationLabel = 'Pengaturan Notifikasi';

    protected static ?string $title = 'Pengaturan Notifikasi Sistem';

    protected static ?int $navigationSort = 98;

    protected string $view = 'filament.pages.pengaturan-notifikasi-page';

    /** @var array<string, bool> */
    public array $notifikasiAktif = [];

    public static function canAccess(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user !== null && $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_kepegawaian']);
    }

    public function mount(): void
    {
        $this->notifikasiAktif = PengaturanAplikasi::getNotifikasiAktifMap();
    }

    public function toggle(string $key): void
    {
        if (! self::canAccess() || ! array_key_exists($key, PengaturanAplikasi::DEFAULT_NOTIFIKASI)) {
            return;
        }

        $current = PengaturanAplikasi::getNotifikasiAktifMap();
        $current[$key] = ! ($current[$key] ?? false);

        PengaturanAplikasi::getPengaturan()->update(['notifikasi_aktif' => $current]);
        $this->notifikasiAktif = PengaturanAplikasi::getNotifikasiAktifMap();

        Notification::make()
            ->title('Pengaturan notifikasi disimpan')
            ->success()
            ->send();
    }

    public function setSemua(bool $aktif): void
    {
        if (! self::canAccess()) {
            return;
        }

        $updated = [];
        foreach (array_keys(PengaturanAplikasi::DEFAULT_NOTIFIKASI) as $key) {
            $updated[$key] = $aktif;
        }

        PengaturanAplikasi::getPengaturan()->update(['notifikasi_aktif' => $updated]);
        $this->notifikasiAktif = PengaturanAplikasi::getNotifikasiAktifMap();

        Notification::make()
            ->title($aktif ? 'Semua notifikasi diaktifkan' : 'Semua notifikasi dimatikan')
            ->success()
            ->send();
    }

    public function getMetaListProperty(): array
    {
        return PengaturanAplikasi::NOTIFIKASI_META;
    }
}
