<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class BlockOrganisasiFromMobile
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var User|null $user */
        $user = Auth::user();

        if ($user && $user->isAkunOrganisasiHibah()) {
            return redirect('/admin')->with('error', 'Akun organisasi hibah hanya dapat mengakses Panel Admin.');
        }

        return $next($request);
    }
}
