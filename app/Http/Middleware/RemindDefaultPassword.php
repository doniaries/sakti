<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Joaopaulolndev\FilamentEditProfile\Pages\EditProfilePage;
use Symfony\Component\HttpFoundation\Response;

class RemindDefaultPassword
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        if ($user && $user->must_change_password && ! str_contains($request->path(), 'edit-profile')) {
            Notification::make()
                ->warning()
                ->title('Segera Ubah Password Default')
                ->body('Demi keamanan akun, harap segera ubah password Anda.')
                ->actions([
                    Action::make('ubah_password')
                        ->label('Ubah Password')
                        ->url(EditProfilePage::getUrl()),
                ])
                ->persistent()
                ->send();
        }

        return $next($request);
    }
}
