<?php

namespace App\Livewire\Mobile\Auth;

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.mobile')]
#[Title('Login - Absensi LHK Mobile')]
class Login extends Component
{
    public string $email = '';
    public string $password = '';
    public bool $remember = true;

    protected array $rules = [
        'email' => 'required|email',
        'password' => 'required',
    ];

    protected array $messages = [
        'email.required' => 'Alamat email wajib diisi.',
        'email.email' => 'Format alamat email tidak valid.',
        'password.required' => 'Kata sandi wajib diisi.',
    ];

    public function mount()
    {
        \Illuminate\Support\Facades\Log::build(['driver' => 'single', 'path' => storage_path('logs/mobile-login.log'), 'level' => 'debug'])
            ->info('MOBILE_LOGIN_PAGE: open', [
                'auth' => Auth::check(),
                'session_id' => session()->getId(),
                'cookies' => array_keys(request()->cookies->all()),
                'session_cookie_count' => substr_count((string) request()->header('cookie'), config('session.cookie') . '='),
                'referer' => request()->header('referer'),
                'ua' => request()->userAgent(),
            ]);

        if (Auth::check()) {
            session()->forget('url.intended');
            return redirect()->route('mobile.dashboard');
        }
    }

    public function login()
    {
        $this->validate();

        $email = strtolower(trim($this->email));
        $user = \App\Models\User::findByLoginEmail($email);

        if (! $user) {
            $this->addError('email', "Email ({$email}) tidak terdaftar atau berbeda dengan email akun Anda. Silakan periksa kembali atau hubungi Admin Kepegawaian.");
            return;
        }

        if (! $user->aktif) {
            $this->addError('email', 'Akun pegawai Anda sedang dinonaktifkan. Silakan hubungi Administrator Kepegawaian.');
            return;
        }

        if (Auth::attempt(['email' => $user->email, 'password' => $this->password], $this->remember)) {
            $ua = (string) request()->userAgent();
            $isAndroidApp = request()->hasHeader('X-Device-Id') || str_contains($ua, 'Capacitor');
            $platform = $isAndroidApp ? 'android' : 'browser';
            $deviceId = request()->header('X-Device-Id') ?: request()->cookie('sakti_device_id');
            if (blank($deviceId)) {
                $deviceId = ($isAndroidApp ? 'app-' : 'web-') . \Illuminate\Support\Str::uuid();
                cookie()->queue('sakti_device_id', $deviceId, 60 * 24 * 365);
            }
            $deviceName = request()->header('X-Device-Name');

            $binding = \App\Services\DeviceBindingService::validateAndRegister(
                $user,
                $platform,
                $deviceId,
                $deviceName,
                request()
            );

            if (! $binding['allowed']) {
                Auth::logout();
                $this->addError('email', $binding['message'] ?? 'Perangkat tidak diizinkan.');
                return;
            }

            request()->session()->regenerate();
            session()->forget('url.intended');
            return redirect()->route('mobile.dashboard');
        }

        $this->addError('password', 'Kata sandi yang Anda masukkan salah. Silakan periksa kembali.');
    }

    public function render()
    {
        $pengaturan = \App\Models\PengaturanAplikasi::getPengaturan();
        $tema = request()->query('tema', $pengaturan->portal_theme ?? 'default');
        $hariLiburHariIni = \App\Models\HariLibur::whereDate('tanggal', today())->first();
        $hariLiburTerdekat = $hariLiburHariIni
            ? null
            : \App\Models\HariLibur::whereDate('tanggal', '>', today())
                ->whereDate('tanggal', '<=', today()->addDays(7))
                ->orderBy('tanggal')
                ->first();

        return view('livewire.mobile.auth.login-rhoe', [
            'pengaturan' => $pengaturan,
            'hariLiburHariIni' => $hariLiburHariIni,
            'hariLiburTerdekat' => $hariLiburTerdekat,
        ]);
    }
}
