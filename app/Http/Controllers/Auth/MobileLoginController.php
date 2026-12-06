<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\MobileLoginService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;

class MobileLoginController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $error = MobileLoginService::attempt(
            $request,
            $validated['email'],
            $validated['password'],
            $request->boolean('remember', true)
        );

        if ($error) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([$error['field'] => $error['message']]);
        }

        return redirect()->route('mobile.dashboard');
    }

    public function google(Request $request): RedirectResponse
    {
        $idToken = (string) $request->query('id_token', '');
        if ($idToken === '') {
            return redirect()->route('mobile.login');
        }

        $res = Http::get('https://oauth2.googleapis.com/tokeninfo', ['id_token' => $idToken]);
        $expectedAud = (string) config('services.google.client_id', '');
        $audValid = $expectedAud === '' || $res->json('aud') === $expectedAud;
        $emailVerified = filter_var($res->json('email_verified'), FILTER_VALIDATE_BOOLEAN);

        if (! $res->ok() || ! $audValid || ! $emailVerified) {
            return $this->failed('Token Google tidak valid.');
        }

        $user = User::findByLoginEmail(strtolower((string) $res->json('email')));
        if (! $user || ! $user->aktif) {
            return $this->failed('Akun Google belum terdaftar atau nonaktif.');
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->route('mobile.dashboard');
    }

    private function failed(string $message): RedirectResponse
    {
        return redirect()->route('mobile.login')
            ->with('notify', ['type' => 'error', 'title' => 'Gagal Masuk', 'message' => $message]);
    }
}
