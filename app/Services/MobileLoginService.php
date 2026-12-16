<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class MobileLoginService
{
    /**
     * @return array{field: string, message: string}|null null jika login berhasil
     */
    public static function attempt(Request $request, string $email, string $password, bool $remember): ?array
    {
        $email = strtolower(trim($email));
        $user = User::findByLoginEmail($email);

        if (! $user) {
            return ['field' => 'email', 'message' => "Email ({$email}) tidak terdaftar atau berbeda dengan email akun Anda. Silakan periksa kembali atau hubungi Admin Kepegawaian."];
        }

        if (! $user->aktif) {
            return ['field' => 'email', 'message' => 'Akun pegawai Anda sedang dinonaktifkan. Silakan hubungi Administrator Kepegawaian.'];
        }

        if ($user->isAkunOrganisasiHibah()) {
            return ['field' => 'email', 'message' => 'Akun organisasi hibah hanya dapat mengakses Panel Admin (/admin), tidak dapat mengakses SAKTI Mobile.'];
        }

        if (! Auth::attempt(['email' => $user->email, 'password' => $password], $remember)) {
            return ['field' => 'password', 'message' => 'Kata sandi yang Anda masukkan salah. Silakan periksa kembali.'];
        }

        $isAndroidApp = $request->hasHeader('X-Device-Id') || str_contains((string) $request->userAgent(), 'Capacitor');
        $deviceId = $request->header('X-Device-Id') ?: $request->cookie('sakti_device_id');
        if (blank($deviceId)) {
            $deviceId = ($isAndroidApp ? 'app-' : 'web-') . Str::uuid();
            cookie()->queue('sakti_device_id', $deviceId, 60 * 24 * 365);
        }

        $binding = DeviceBindingService::validateAndRegister(
            $user,
            $isAndroidApp ? 'android' : 'browser',
            $deviceId,
            $request->header('X-Device-Name'),
            $request
        );

        if (! $binding['allowed']) {
            Auth::logout();

            return ['field' => 'email', 'message' => $binding['message'] ?? 'Perangkat tidak diizinkan.'];
        }

        $request->session()->regenerate();
        $request->session()->forget('url.intended');

        return null;
    }
}
