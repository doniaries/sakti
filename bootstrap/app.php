<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: '*');
        $middleware->validateCsrfTokens(except: ['portal/logout']);
        $middleware->alias([
            'module' => \App\Http\Middleware\EnsureModuleEnabled::class,
        ]);
        $middleware->web(append: [
            \App\Http\Middleware\SanitizeLivewireUploadFilename::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $redirectAksesDitolak = static function (\Illuminate\Http\Request $request, ?string $customMessage = null) {
            $pesan = $customMessage && trim($customMessage) !== ''
                ? $customMessage
                : 'Halaman sebelumnya tidak tersedia untuk diakses oleh akun Anda. Anda dialihkan ke halaman yang dapat diakses.';

            if ($request->expectsJson() && ! $request->hasHeader('X-Livewire-Navigate')) {
                return response()->json([
                    'message' => $pesan,
                ], 403);
            }

            $user = $request->user();
            if (! $user) {
                if ($request->hasSession()) {
                    $request->session()->flash('notify', [
                        'type' => 'warning',
                        'title' => 'Login Diperlukan',
                        'message' => 'Silakan login terlebih dahulu untuk mengakses halaman tersebut.',
                    ]);
                }

                return new \Illuminate\Http\RedirectResponse(url('/portal'));
            }

            $bolehAdmin = method_exists($user, 'hasAnyRole') && $user->hasAnyRole([
                'super_admin',
                'superadmin',
                'admin',
                'admin_kepegawaian',
                'admin_keuangan',
                'pengelola_absensi',
                'pengelola_aset',
            ]);

            if (($request->is('admin') || $request->is('admin/*')) && $bolehAdmin && $request->path() !== 'admin') {
                if (class_exists(\Filament\Notifications\Notification::class)) {
                    \Filament\Notifications\Notification::make()
                        ->title('Halaman Tidak Tersedia')
                        ->body($pesan)
                        ->warning()
                        ->send();
                }

                return new \Illuminate\Http\RedirectResponse(url('/admin'));
            }

            if ($request->routeIs('mobile.dashboard')) {
                return response()->view('errors.403', [], 403);
            }

            if ($request->hasSession()) {
                $request->session()->flash('notify', [
                    'type' => 'warning',
                    'title' => 'Halaman Tidak Tersedia',
                    'message' => $pesan,
                ]);
            }

            return new \Illuminate\Http\RedirectResponse(route('mobile.dashboard'));
        };

        $exceptions->render(function (\Illuminate\Auth\Access\AuthorizationException $e, $request) use ($redirectAksesDitolak) {
            return $redirectAksesDitolak($request);
        });

        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, $request) use ($redirectAksesDitolak) {
            if ($e->getStatusCode() === 403) {
                return $redirectAksesDitolak($request, $e->getMessage());
            }

            if ($e->getStatusCode() === 419) {
                if ($request->expectsJson()) {
                    return response()->json(['message' => 'Sesi diperbarui, silakan ulangi.'], 419);
                }

                if ($request->is('portal/logout')) {
                    \Illuminate\Support\Facades\Auth::logout();
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();

                    return redirect()->route('login');
                }

                $request->session()->regenerateToken();

                return redirect()->back()
                    ->withInput($request->except('password', 'password_confirmation', '_token'))
                    ->with('notify', [
                        'type' => 'warning',
                        'title' => 'Sesi Diperbarui',
                        'message' => 'Sesi keamanan telah diperbarui otomatis. Silakan ulangi kembali.',
                    ]);
            }
        });
    })->create();
