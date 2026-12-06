<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Cookie;

class MobileAuthResponse
{
    /**
     * WebView Android lama bisa menyimpan cookie sesi dengan path/domain lain.
     * Cookie itu terkirim lebih dulu dan dibaca PHP, sehingga sesi hasil login
     * tidak pernah dipakai. Hapus semua varian tersebut sebelum ke dashboard.
     */
    public static function toDashboard(Request $request): Response
    {
        $dashboardUrl = route('mobile.dashboard');
        $host = $request->getHost();
        $parentDomain = '.' . implode('.', array_slice(explode('.', $host), -2));

        Log::build(['driver' => 'single', 'path' => storage_path('logs/mobile-login.log'), 'level' => 'debug'])
            ->info('MOBILE_AUTH_SESSION', [
                'session_id' => $request->session()->getId(),
                'raw_cookie' => preg_replace('/=([^;]{12})[^;]*/', '=$1…', (string) $request->header('cookie')),
            ]);

        $response = response(
            "<!DOCTYPE html><html><head><meta http-equiv='refresh' content='0;url={$dashboardUrl}'></head>"
            . "<body><script>location.replace('{$dashboardUrl}');</script></body></html>"
        );

        $names = [config('session.cookie'), 'XSRF-TOKEN', auth()->guard()->getRecallerName()];
        $variants = [
            ['/mobile', null],
            ['/mobile/', null],
            ['/livewire', null],
            ['/', '.' . $host],
            ['/', $parentDomain],
            ['/mobile', '.' . $host],
            ['/mobile', $parentDomain],
        ];

        foreach ($names as $name) {
            foreach ($variants as [$path, $domain]) {
                $response->headers->setCookie(Cookie::create($name, '', 1, $path, $domain, true, true, false, 'lax'));
            }
        }

        return $response;
    }
}
