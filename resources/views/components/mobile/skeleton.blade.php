@php
    $variant = match (true) {
        request()->routeIs('mobile.dashboard') || request()->is('mobile', 'mobile/dashboard') => 'dashboard',
        request()->routeIs('*.create', '*.edit') || request()->is('*/create', '*/edit', '*/tambah', '*/ubah', '*/profil*', '*/pengaturan*') => 'form',
        request()->is('*/absen*', '*/presensi*') => 'absen',
        default => 'list',
    };
@endphp

<div class="sakti-inline-skeleton p-4 pt-5 space-y-4 animate-pulse" data-skeleton-variant="{{ $variant }}">
    @if ($variant === 'dashboard')
        {{-- Header sapaan & avatar --}}
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 flex-1 min-w-0">
                <div class="w-11 h-11 rounded-full bg-slate-200 dark:bg-zinc-800 shrink-0"></div>
                <div class="space-y-2 flex-1">
                    <div class="h-3 w-24 rounded-md bg-slate-200/80 dark:bg-zinc-800/80"></div>
                    <div class="h-4 w-40 rounded-lg bg-slate-200 dark:bg-zinc-800"></div>
                </div>
            </div>
            <div class="w-10 h-10 rounded-xl bg-slate-200 dark:bg-zinc-800 shrink-0"></div>
        </div>

        {{-- Hero card presensi --}}
        <div class="rounded-3xl bg-white dark:bg-zinc-900 border border-slate-200/70 dark:border-zinc-800 p-5 space-y-4">
            <div class="flex items-center justify-between">
                <div class="h-3.5 w-28 rounded-md bg-slate-200 dark:bg-zinc-800"></div>
                <div class="h-5 w-20 rounded-full bg-slate-200/80 dark:bg-zinc-800/80"></div>
            </div>
            <div class="h-8 w-36 rounded-lg bg-slate-200 dark:bg-zinc-800"></div>
            <div class="grid grid-cols-2 gap-3">
                <div class="h-11 rounded-xl bg-slate-200/90 dark:bg-zinc-800"></div>
                <div class="h-11 rounded-xl bg-slate-200/70 dark:bg-zinc-800/70"></div>
            </div>
        </div>

        {{-- Grid menu utama --}}
        <div class="grid grid-cols-4 gap-3 pt-1">
            @for ($i = 0; $i < 8; $i++)
                <div class="flex flex-col items-center gap-2">
                    <div class="w-12 h-12 rounded-2xl bg-slate-200 dark:bg-zinc-800"></div>
                    <div class="h-2.5 w-12 rounded bg-slate-200/80 dark:bg-zinc-800/80"></div>
                </div>
            @endfor
        </div>

        {{-- Card ringkasan agenda / info --}}
        <div class="rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200/70 dark:border-zinc-800 p-4 space-y-3">
            <div class="h-4 w-32 rounded-md bg-slate-200 dark:bg-zinc-800"></div>
            <div class="h-3 w-full rounded-md bg-slate-200/70 dark:bg-zinc-800/70"></div>
            <div class="h-3 w-2/3 rounded-md bg-slate-200/70 dark:bg-zinc-800/70"></div>
        </div>
    @elseif ($variant === 'form')
        {{-- Header halaman form --}}
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-slate-200 dark:bg-zinc-800 shrink-0"></div>
            <div class="space-y-2 flex-1">
                <div class="h-5 w-44 rounded-lg bg-slate-200 dark:bg-zinc-800"></div>
                <div class="h-3 w-56 rounded-md bg-slate-200/80 dark:bg-zinc-800/80"></div>
            </div>
        </div>

        {{-- Blok input form --}}
        <div class="rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200/70 dark:border-zinc-800 p-4 space-y-4">
            @for ($i = 0; $i < 4; $i++)
                <div class="space-y-2">
                    <div class="h-3 w-28 rounded bg-slate-200 dark:bg-zinc-800"></div>
                    <div class="h-11 w-full rounded-xl bg-slate-100 dark:bg-zinc-800/80 border border-slate-200/60 dark:border-zinc-700/50"></div>
                </div>
            @endfor
            <div class="space-y-2">
                <div class="h-3 w-36 rounded bg-slate-200 dark:bg-zinc-800"></div>
                <div class="h-24 w-full rounded-xl bg-slate-100 dark:bg-zinc-800/80 border border-slate-200/60 dark:border-zinc-700/50"></div>
            </div>
        </div>

        <div class="h-12 w-full rounded-2xl bg-slate-200 dark:bg-zinc-800"></div>
    @elseif ($variant === 'absen')
        {{-- Header presensi --}}
        <div class="space-y-2">
            <div class="h-5 w-36 rounded-lg bg-slate-200 dark:bg-zinc-800"></div>
            <div class="h-3 w-52 rounded-md bg-slate-200/80 dark:bg-zinc-800/80"></div>
        </div>

        {{-- Area peta / kamera --}}
        <div class="rounded-3xl bg-slate-200/80 dark:bg-zinc-800/80 h-60 w-full"></div>

        {{-- Status lokasi --}}
        <div class="rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200/70 dark:border-zinc-800 p-4 space-y-2.5">
            <div class="h-4 w-44 rounded-md bg-slate-200 dark:bg-zinc-800"></div>
            <div class="h-3 w-full rounded-md bg-slate-200/70 dark:bg-zinc-800/70"></div>
        </div>

        <div class="h-12 w-full rounded-2xl bg-slate-200 dark:bg-zinc-800"></div>
    @else
        {{-- Header halaman daftar --}}
        <div class="flex items-center justify-between gap-3">
            <div class="space-y-2 flex-1">
                <div class="h-5 w-40 rounded-lg bg-slate-200 dark:bg-zinc-800"></div>
                <div class="h-3 w-52 rounded-md bg-slate-200/80 dark:bg-zinc-800/80"></div>
            </div>
            <div class="h-9 w-24 rounded-xl bg-slate-200 dark:bg-zinc-800 shrink-0"></div>
        </div>

        {{-- Bar filter/tab --}}
        <div class="flex gap-2">
            <div class="h-8 w-20 rounded-full bg-slate-200 dark:bg-zinc-800"></div>
            <div class="h-8 w-24 rounded-full bg-slate-200/80 dark:bg-zinc-800/80"></div>
            <div class="h-8 w-20 rounded-full bg-slate-200/60 dark:bg-zinc-800/60"></div>
        </div>

        {{-- Daftar kartu --}}
        @for ($i = 0; $i < 3; $i++)
            <div class="rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200/70 dark:border-zinc-800 p-4 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <div class="h-5 w-16 rounded-md bg-slate-200 dark:bg-zinc-800"></div>
                    <div class="h-3 w-24 rounded-md bg-slate-200/80 dark:bg-zinc-800/80"></div>
                </div>
                <div class="h-4 w-3/4 rounded-md bg-slate-200 dark:bg-zinc-800"></div>
                <div class="h-3 w-full rounded-md bg-slate-200/70 dark:bg-zinc-800/70"></div>
                <div class="flex gap-2 pt-1">
                    <div class="h-6 w-20 rounded-lg bg-slate-100 dark:bg-zinc-800"></div>
                    <div class="h-6 w-24 rounded-lg bg-slate-100 dark:bg-zinc-800"></div>
                </div>
            </div>
        @endfor
    @endif
</div>
