<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserDevice;
use Illuminate\Http\Request;

class DeviceBindingService
{
    /**
     * Validasi dan daftarkan perangkat saat login.
     *
     * @return array{allowed: bool, message: ?string}
     */
    public static function validateAndRegister(
        User $user,
        string $platform,
        ?string $deviceId,
        ?string $deviceName = null,
        ?Request $request = null,
    ): array {
        if (! \Illuminate\Support\Facades\Cache::get('sakti_device_binding_enabled', false)) {
            return ['allowed' => true, 'message' => null];
        }

        if ($platform === 'android') {
            $slot = 'android';
        } else {
            $ua = (string) ($request?->userAgent() ?? '');
            $isMobileUa = preg_match('/Android|iPhone|iPad|iPod|Mobile/i', $ua) === 1;
            $slot = $isMobileUa ? 'mobile_browser' : 'desktop';
        }
        $platform = $slot;
        $deviceId = trim((string) $deviceId);

        if ($deviceId === '') {
            return ['allowed' => true, 'message' => null];
        }

        $isSuperAdmin = $user->hasAnyRole(['super_admin', 'superadmin']);
        $resolvedName = self::resolveDeviceName($request, $deviceName, $platform);

        if ($isSuperAdmin) {
            return ['allowed' => true, 'message' => null];
        }

        // Anti-titip absen: 1 perangkat (HP APK, Browser HP, atau Laptop) tidak boleh dipakai akun lain
        $otherBinding = UserDevice::query()
            ->where('device_id', $deviceId)
            ->where('user_id', '!=', $user->id)
            ->with('user:id,name')
            ->first();

        if ($otherBinding && ! $otherBinding->user?->hasAnyRole(['super_admin', 'superadmin'])) {
            $ownerName = $otherBinding->user?->name ?? 'pegawai lain';

            return [
                'allowed' => false,
                'message' => "Perangkat ini sudah terikat ke akun {$ownerName}. Satu perangkat tidak dapat digunakan untuk akun lain. Hubungi Admin untuk reset perangkat.",
            ];
        }

        $existing = UserDevice::query()
            ->where('user_id', $user->id)
            ->where('platform', $platform)
            ->first();

        if (! $isSuperAdmin && $existing && $existing->device_id !== $deviceId) {
            $label = match ($platform) {
                'android' => 'HP Android (APK)',
                'mobile_browser' => 'Browser HP',
                'desktop' => 'Laptop / PC',
                default => 'Perangkat',
            };
            $nama = $existing->device_name ?: $existing->device_id;

            return [
                'allowed' => false,
                'message' => "Akun ini sudah terikat ke {$label} lain ({$nama}). Hubungi Admin untuk reset perangkat.",
            ];
        }

        UserDevice::query()->updateOrCreate(
            ['user_id' => $user->id, 'platform' => $platform],
            [
                'device_id' => $deviceId,
                'device_name' => $resolvedName,
                'ip_address' => $request?->ip(),
                'last_login_at' => now(),
                'is_active' => true,
            ]
        );

        return ['allowed' => true, 'message' => null];
    }

    private static function resolveDeviceName(?Request $request, ?string $explicitName, string $platform): string
    {
        if (filled($explicitName)) {
            return mb_substr(trim($explicitName), 0, 191);
        }

        $ua = (string) ($request?->userAgent() ?? '');
        if ($ua === '') {
            return $platform === 'android' ? 'Android Device' : 'Web Browser';
        }

        $browser = match (true) {
            str_contains($ua, 'Firefox') => 'Firefox',
            str_contains($ua, 'Edg') => 'Edge',
            str_contains($ua, 'Chrome') => 'Chrome',
            str_contains($ua, 'Safari') => 'Safari',
            default => 'Browser',
        };

        $os = match (true) {
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'iPhone'), str_contains($ua, 'iPad') => 'iOS',
            str_contains($ua, 'Mac OS') => 'macOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'Unknown OS',
        };

        return "{$browser} ({$os})";
    }
}
