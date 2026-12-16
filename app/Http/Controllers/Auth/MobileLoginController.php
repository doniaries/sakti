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

        if ($user->isAkunOrganisasiHibah()) {
            return $this->failed('Akun organisasi hibah hanya dapat mengakses Panel Admin (/admin), tidak dapat mengakses SAKTI Mobile.');
        }

        Auth::login($user, true);
        $request->session()->regenerate();
        $request->session()->put('password_hash_web', $user->getAuthPassword());
        $request->session()->forget('impersonate_original_id');
        cookie()->queue(cookie()->forget('sakti_impersonator_id'));

        return redirect()->route('mobile.dashboard');
    }

    public function biometric(Request $request): RedirectResponse
    {
        $raw = (string) $request->input('token', '');
        $data = json_decode((string) base64_decode($raw, true), true);

        if (! is_array($data) || empty($data['uid']) || empty($data['exp']) || empty($data['sig'])) {
            return $this->failed('Sesi sidik jari tidak valid. Silakan login ulang.');
        }

        if ((int) $data['exp'] < time()) {
            return $this->failed('Sesi sidik jari kedaluwarsa. Silakan login ulang.');
        }

        $user = User::find((int) $data['uid']);
        if (! $user || ! $user->aktif) {
            return $this->failed('Akun tidak ditemukan atau nonaktif.');
        }

        if ($user->isAkunOrganisasiHibah()) {
            return $this->failed('Akun organisasi hibah hanya dapat mengakses Panel Admin (/admin), tidak dapat mengakses SAKTI Mobile.');
        }

        $expected = self::signBioPayload((int) $data['uid'], (int) $data['exp'], $user->email);
        if (! hash_equals($expected, (string) $data['sig'])) {
            return $this->failed('Verifikasi sidik jari tidak valid. Silakan login ulang.');
        }

        Auth::login($user, true);
        $request->session()->regenerate();
        $request->session()->put('password_hash_web', $user->getAuthPassword());
        $request->session()->forget(['url.intended', 'impersonate_original_id']);
        cookie()->queue(cookie()->forget('sakti_impersonator_id'));

        return redirect()->route('mobile.dashboard');
    }

    public static function issueBioToken(User $user): string
    {
        $exp = time() + (60 * 60 * 24 * 90);
        $sig = self::signBioPayload((int) $user->id, $exp, $user->email);

        return base64_encode(json_encode(['uid' => $user->id, 'exp' => $exp, 'sig' => $sig]));
    }

    private static function signBioPayload(int $uid, int $exp, string $email): string
    {
        return hash_hmac('sha256', "{$uid}|{$exp}|" . strtolower($email), (string) config('app.key'));
    }

    private function failed(string $message): RedirectResponse
    {
        return redirect()->route('mobile.login')
            ->with('notify', ['type' => 'error', 'title' => 'Gagal Masuk', 'message' => $message]);
    }
}
