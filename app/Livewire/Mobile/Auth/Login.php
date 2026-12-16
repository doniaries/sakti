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
        if (Auth::check()) {
            session()->forget('url.intended');
            return redirect()->route('mobile.dashboard');
        }
    }

    public function login()
    {
        $this->validate();

        $error = \App\Services\MobileLoginService::attempt(request(), $this->email, $this->password, $this->remember);
        if ($error) {
            $this->addError($error['field'], $error['message']);
            return;
        }

        return redirect()->route('mobile.dashboard');
    }

    public function render()
    {
        $pengaturan = \App\Models\PengaturanAplikasi::getPengaturan();
        $tema = request()->query('tema', $pengaturan->portal_theme ?? 'default');
        $hariLiburHariIni = \App\Models\HariLibur::where('is_aktif', true)->whereDate('tanggal', today())->first();
        $hariLiburTerdekat = $hariLiburHariIni
            ? null
            : \App\Models\HariLibur::where('is_aktif', true)
                ->whereDate('tanggal', today()->addDay())
                ->orderBy('tanggal')
                ->first();

        return view('livewire.mobile.auth.login-rhoe', [
            'pengaturan' => $pengaturan,
            'hariLiburHariIni' => $hariLiburHariIni,
            'hariLiburTerdekat' => $hariLiburTerdekat,
        ]);
    }
}
