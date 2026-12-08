<div class="mt-6">
    <div class="relative flex items-center justify-center">
        <div class="w-full border-t border-gray-200 dark:border-white/10"></div>
        <span class="absolute bg-white px-3 text-xs font-medium text-gray-500 dark:bg-gray-900 dark:text-gray-400">
            atau masuk menggunakan
        </span>
    </div>

    <div class="mt-5">
        <a href="{{ route('auth.google') }}"
           class="inline-flex w-full items-center justify-center gap-3 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-center text-sm font-semibold text-gray-700 shadow-sm transition duration-150 ease-in-out hover:bg-gray-50 hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 dark:border-white/15 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700/80 dark:focus:ring-offset-gray-900">
            <svg class="h-5 w-5" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/>
                <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/>
                <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z" fill="#FBBC05"/>
                <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z" fill="#EA4335"/>
            </svg>
            <span>Masuk dengan Google</span>
        </a>
    </div>

    <div class="mt-3">
        <a href="{{ url('/') }}"
           class="inline-flex w-full items-center justify-center gap-2.5 rounded-lg border border-gray-200 bg-gray-50/80 px-4 py-2.5 text-center text-sm font-semibold text-gray-700 shadow-sm transition duration-150 ease-in-out hover:bg-gray-100 hover:text-primary-700 hover:border-gray-300 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 dark:border-white/10 dark:bg-white/5 dark:text-gray-300 dark:hover:bg-white/10 dark:hover:text-white">
            <svg class="h-4 w-4 text-gray-500 dark:text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            <span>Kembali ke Beranda Portal Layanan</span>
        </a>
    </div>
</div>


<div class="mt-4 text-center">
    <a href="{{ route('panduan.filament') }}" target="_blank" class="inline-flex items-center gap-1.5 text-xs font-semibold text-primary-600 hover:underline">
        <span>Baca Panduan Pengguna Filament</span>
    </a>
</div>
