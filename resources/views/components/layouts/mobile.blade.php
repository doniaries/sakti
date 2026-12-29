<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport"
        content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>{{ $title ?? 'SAKTI Mobile' }}</title>

    <!-- PWA Setup -->
    @php
        $pwaIconVer = @filemtime(public_path('icons/pwa-192x192.png')) ?: time();
        $faviconVer = @filemtime(public_path('favicon.png')) ?: time();
        $pengaturanLogo = \App\Models\PengaturanAplikasi::getPengaturan()?->logo;
        $faviconHref = $pengaturanLogo ? asset('storage/' . $pengaturanLogo) . '?v=' . $faviconVer : asset('favicon.png') . '?v=' . $faviconVer;
    @endphp
    <link rel="icon" type="image/png" href="{{ $faviconHref }}">
    <link rel="shortcut icon" href="{{ $faviconHref }}">
    <link rel="manifest" href="{{ asset('manifest.json') }}?v={{ $pwaIconVer }}">
    <meta name="theme-color" content="#1B6CA8">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="SAKTI Web">
    <link rel="apple-touch-icon" sizes="192x192" href="{{ asset('icons/pwa-192x192.png') }}?v={{ $pwaIconVer }}">
    <link rel="apple-touch-icon" sizes="512x512" href="{{ asset('icons/pwa-512x512.png') }}?v={{ $pwaIconVer }}">

    <!-- Fonts & CSS -->
    @php
        $manifestPath = public_path('build/manifest.json');
        $manifestData = is_file($manifestPath) ? json_decode((string) @file_get_contents($manifestPath), true) : null;
        $cssRel = is_array($manifestData) ? ($manifestData['resources/css/app.css']['file'] ?? null) : null;
        $jsRel = is_array($manifestData) ? ($manifestData['resources/js/app.js']['file'] ?? null) : null;
        $hasViteAppCss = is_string($cssRel) && is_file(public_path('build/' . $cssRel))
            && is_string($jsRel) && is_file(public_path('build/' . $jsRel));
    @endphp
    @if ($hasViteAppCss || (app()->environment('local') && file_exists(public_path('hot'))))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
        <script>
            tailwind.config = {
                darkMode: 'class'
            };
        </script>
    @endif
    <script>
        (function() {
            const apply = () => {
                const saved = localStorage.getItem('sakti_mobile_theme') || 'light';
                document.documentElement.classList.toggle('dark', saved === 'dark');
            };
            apply();
            document.addEventListener('livewire:navigated', apply);
        })();
        window.toggleMobileTheme = function() {
            const isDark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('sakti_mobile_theme', isDark ? 'dark' : 'light');
            window.dispatchEvent(new CustomEvent('mobile-theme-changed', {
                detail: {
                    dark: isDark
                }
            }));
        };
    </script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet"></noscript>

    @if (request()->routeIs('mobile.absensi', 'mobile.pengaturan-lokasi'))
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" defer></script>
    @endif

    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function() {
                navigator.serviceWorker.register('/sw.js').catch(function() {});
                navigator.serviceWorker.addEventListener('message', function(event) {
                    if (event.data && event.data.type === 'sakti-push-toast') {
                        window.dispatchEvent(new CustomEvent('notify', {
                            detail: {
                                type: 'info',
                                title: event.data.title || 'Notifikasi Baru',
                                message: event.data.body || '',
                                fromSw: true
                            }
                        }));
                    }
                });
            });
        }

        // Native Android/PWA Status Bar Notification + Web Push (VAPID) Bridge
        (function() {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            let audioCtx = null;
            let notifBuffer = null;
            let loadingBuffer = false;
            const saktiNotifAudio = new Audio('/sounds/sakti-notif.mp3');
            saktiNotifAudio.preload = 'auto';
            let lastSoundPlayedAt = 0;

            const loadNotifBuffer = () => {
                if (!AudioCtx || notifBuffer || loadingBuffer) return;
                loadingBuffer = true;
                try {
                    if (!audioCtx) audioCtx = new AudioCtx();
                    fetch('/sounds/sakti-notif.mp3')
                        .then((res) => res.arrayBuffer())
                        .then((buf) => audioCtx.decodeAudioData(buf))
                        .then((decoded) => {
                            notifBuffer = decoded;
                        })
                        .catch(() => {});
                } catch (e) {}
            };

            const unlockNotifAudio = () => {
                try {
                    if (AudioCtx) {
                        if (!audioCtx) audioCtx = new AudioCtx();
                        if (audioCtx.state === 'suspended') {
                            audioCtx.resume().catch(() => {});
                        }
                        loadNotifBuffer();
                    }
                } catch (e) {}
            };
            window.__saktiUnlockNotifAudio = unlockNotifAudio;
            window.addEventListener('pointerdown', unlockNotifAudio, { passive: true });
            window.addEventListener('keydown', unlockNotifAudio, { passive: true });

            const playSaktiNotifSound = () => {
                const now = Date.now();
                if (now - lastSoundPlayedAt < 1200) return;
                lastSoundPlayedAt = now;
                try {
                    if (audioCtx && notifBuffer) {
                        if (audioCtx.state === 'suspended') {
                            audioCtx.resume().catch(() => {});
                        }
                        const src = audioCtx.createBufferSource();
                        src.buffer = notifBuffer;
                        src.connect(audioCtx.destination);
                        src.start(0);
                        return;
                    }
                } catch (e) {}
                try {
                    saktiNotifAudio.muted = false;
                    saktiNotifAudio.currentTime = 0;
                    saktiNotifAudio.play().catch(() => {});
                } catch (e) {}
            };

            window.addEventListener('notify', (event) => {
                const raw = event.detail;
                const detail = Array.isArray(raw) ? (raw[0] || {}) : (raw || {});
                const title = detail.title || 'SAKTI Mobile';
                const body = detail.message || '';
                if (!body) return;
                window.Capacitor?.Plugins?.Toast?.show({ text: body, duration: 'short' });

                const hasNativeBridge = window.SaktiNative && typeof window.SaktiNative.postMessage === 'function';
                if (hasNativeBridge) {
                    try {
                        window.SaktiNative.postMessage(JSON.stringify({
                            action: 'notify',
                            title,
                            body
                        }));
                    } catch (e) {}
                }
                if (!hasNativeBridge || detail.forceWebAudio) {
                    playSaktiNotifSound();
                }

                if (!('Notification' in window) || detail.fromSw || Notification.permission !== 'granted') return;

                const options = {
                    body: body,
                    icon: '/icons/icon-192x192.png?v=2',
                    badge: '/icons/icon-192x192.png?v=2',
                    vibrate: [200, 100, 200],
                    silent: true,
                    tag: 'sakti-notif-' + Date.now(),
                    renotify: true
                };

                if ('serviceWorker' in navigator) {
                    navigator.serviceWorker.getRegistration()
                        .then((reg) => {
                            if (reg && reg.showNotification) {
                                return reg.showNotification(title, options);
                            }
                            new Notification(title, options);
                        })
                        .catch(() => {
                            try {
                                new Notification(title, options);
                            } catch (e) {}
                        });
                } else {
                    try {
                        new Notification(title, options);
                    } catch (e) {}
                }
            });

            if (!('Notification' in window)) return;

            const vapidPublicKey = @js(config('webpush.vapid.public_key'));
            const subscribeWebPush = async () => {
                if (!vapidPublicKey || Notification.permission !== 'granted' || !('serviceWorker' in
                    navigator) || !('PushManager' in window)) return;
                try {
                    const reg = await navigator.serviceWorker.ready;
                    let sub = await reg.pushManager.getSubscription();
                    if (!sub) {
                        const padding = '='.repeat((4 - vapidPublicKey.length % 4) % 4);
                        const base64 = (vapidPublicKey + padding).replace(/-/g, '+').replace(/_/g, '/');
                        const rawData = window.atob(base64);
                        const outputArray = new Uint8Array(rawData.length);
                        for (let i = 0; i < rawData.length; ++i) outputArray[i] = rawData.charCodeAt(i);
                        sub = await reg.pushManager.subscribe({
                            userVisibleOnly: true,
                            applicationServerKey: outputArray
                        });
                    }
                    @auth
                    await fetch(@js(route('mobile.push-subscribe')), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': @js(csrf_token()),
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify(sub.toJSON())
                    });
                    @endauth
                } catch (e) {}
            };

            const requestNotifPermission = () => {
                if (Notification.permission === 'default') {
                    Notification.requestPermission().then((perm) => {
                        if (perm === 'granted') subscribeWebPush();
                    }).catch(() => {});
                } else if (Notification.permission === 'granted') {
                    subscribeWebPush();
                }
            };
            if (Notification.permission === 'granted') {
                subscribeWebPush();
            }
            window.addEventListener('click', requestNotifPermission, {
                once: true,
                passive: true
            });
            window.addEventListener('touchstart', requestNotifPermission, {
                once: true,
                passive: true
            });
        })();
    </script>

    @include('components.layouts.partials.mobile-styles')
    <script>
        if (navigator.deviceMemory && navigator.deviceMemory <= 4) {
            document.documentElement.classList.add('sakti-lite');
        }
    </script>
</head>

<body>
    @auth
        @if (auth()->user()?->hasAnyRole(['super_admin', 'superadmin']))
            <div
                x-data="{ active: @js((bool) \App\Models\PengaturanAplikasi::getPengaturan()->mode_simulasi) }"
                x-on:mode-simulasi-updated.window="active = $event.detail.active"
                x-show="active"
                x-cloak
                class="bg-amber-400 text-slate-950 px-3 py-1.5 text-[11px] font-bold flex items-center justify-center gap-1.5 text-center shadow-xs">
                <i class="fa-solid fa-triangle-exclamation text-xs shrink-0"></i>
                <span>MODE SIMULASI AKTIF — Data simulasi tidak masuk laporan &amp; notif hanya ke Superadmin</span>
            </div>
        @endif
    @endauth
    <div class="mobile-container">
        @php
            $pengaturanMobile = \App\Models\PengaturanAplikasi::getPengaturan();
            $isSimulasiAktif = (bool) ($pengaturanMobile->mode_simulasi || session('mode_simulasi_absensi', false));
            $isRhoeMobile = request()->query('tema', $pengaturanMobile->portal_theme ?? 'default') === 'rhoe';
            $infoLiburNav = \App\Models\HariLibur::getInfoHariLibur(now()->format('Y-m-d'));
            $disablePresensiNav = $infoLiburNav['is_libur'] && !$isSimulasiAktif;
        @endphp
        <!-- Sticky Warning Mode Simulasi Aktif untuk Seluruh Pegawai -->
        <div
            x-data="{ active: @js($isSimulasiAktif) }"
            x-on:mode-simulasi-updated.window="active = $event.detail.active"
            x-show="active"
            x-cloak
            class="sticky top-0 z-50 bg-gradient-to-r from-amber-500 to-orange-500 text-white px-3 py-1.5 shadow-md flex items-center justify-between text-[11px] font-bold border-b border-amber-600/40">
            <div class="flex items-center space-x-1.5 min-w-0">
                <span class="w-2 h-2 rounded-full bg-white animate-ping shrink-0"></span>
                <span class="truncate">⚠️ MODE SIMULASI AKTIF: Presensi bebas lokasi untuk pengujian</span>
            </div>
            @if (auth()->check() &&
                    auth()->user()->hasAnyRole(['super_admin', 'admin']))
                <a href="{{ route('mobile.pengaturan-lokasi') }}" wire:navigate
                    class="px-2 py-0.5 rounded bg-black/20 hover:bg-black/30 text-[10px] uppercase font-extrabold shrink-0 ml-2">
                    Atur
                </a>
            @endif
        </div>


        <!-- Global Skeleton Trigger (deteksi varian tujuan agar sesuai & responsif) -->
        <div x-data="{}" x-init="
            let timer = null;
            let failSafeTimer = null;
            const detectVariant = (rawUrl) => {
                const path = (rawUrl || window.location.pathname || '').replace(/\/+$/, '') || '/';
                if (path === '/mobile' || path === '/mobile/dashboard') return 'dashboard';
                if (/\/(create|edit|tambah|ubah|profil|pengaturan)(\/|$)/.test(path)) return 'form';
                if (/\/(absen|presensi)(\/|$)/.test(path)) return 'absen';
                return 'list';
            };
            const applyVariant = (rawUrl) => {
                document.body.dataset.saktiSkeleton = detectVariant(rawUrl);
            };
            const isHeavyPage = (rawUrl) => {
                const path = (rawUrl || window.location.pathname || '').replace(/\/+$/, '') || '/';
                if (/\/(login|masuk|create|edit|tambah|ubah|profil|pengaturan)(\/|$)/.test(path)) return false;
                return true;
            };
            const show = (delay = 350, rawUrl = null, force = false) => {
                clearTimeout(timer);
                clearTimeout(failSafeTimer);
                if (!force && !isHeavyPage(rawUrl)) return;
                applyVariant(rawUrl);
                timer = setTimeout(() => {
                    document.body.classList.add('sakti-data-loading');
                }, delay);
                failSafeTimer = setTimeout(hide, 4500);
            };
            const hide = () => {
                clearTimeout(timer);
                clearTimeout(failSafeTimer);
                document.body.classList.remove('sakti-data-loading');
                applyVariant();
            };
            applyVariant();
            window.saktiShowSkeleton = (delay = 0) => show(delay, null, true);
            window.saktiHideSkeleton = hide;
            document.addEventListener('livewire:navigate', (e) => show(350, e.detail?.url?.pathname));
            document.addEventListener('livewire:navigated', hide);
            document.addEventListener('livewire:navigate-failed', hide);
            document.addEventListener('livewire:init', () => {
                if (window.Livewire?.hook) {
                    Livewire.hook('commit', ({ succeed, fail }) => {
                        show(400);
                        succeed(hide);
                        fail(hide);
                    });
                }
            });
        " class="hidden"></div>

        <!-- Indikator Status Koneksi Offline / Sinyal Lemah / Kuota Habis -->
        <div x-data="{
                netState: navigator.onLine ? 'ok' : 'offline',
                checking: false,
                evaluateConnection() {
                    if (!navigator.onLine) {
                        this.netState = 'offline';
                        return;
                    }
                    const conn = navigator.connection || navigator.mozConnection || navigator.webkitConnection;
                    const isSlowType = conn && (conn.effectiveType === 'slow-2g' || (conn.rtt && conn.rtt > 3000));
                    this.netState = isSlowType ? 'slow' : 'ok';
                },
                async probeServer() {
                    if (this.checking) return;
                    this.checking = true;
                    const ctrl = new AbortController();
                    const t = setTimeout(() => ctrl.abort(), 7000);
                    const start = Date.now();
                    try {
                        const res = await fetch('/manifest.json?_=' + Date.now(), { method: 'HEAD', cache: 'no-store', signal: ctrl.signal });
                        clearTimeout(t);
                        if (!res.ok) {
                            this.netState = 'offline';
                        } else {
                            this.netState = (Date.now() - start) > 2500 ? 'slow' : 'ok';
                        }
                    } catch (e) {
                        clearTimeout(t);
                        this.netState = navigator.onLine ? 'slow' : 'offline';
                    } finally {
                        this.checking = false;
                    }
                }
            }"
            x-init="
                evaluateConnection();
                window.addEventListener('offline', () => netState = 'offline');
                window.addEventListener('online', () => probeServer());
                window.addEventListener('livewire:navigate-failed', () => probeServer());
                (navigator.connection || navigator.mozConnection || navigator.webkitConnection)?.addEventListener?.('change', () => evaluateConnection());
            "
            x-show="netState !== 'ok'" x-cloak
            :class="netState === 'offline' ? 'bg-rose-600' : 'bg-amber-500'"
            class="sticky top-0 z-50 text-white text-[11px] font-bold py-1.5 px-3 shadow-xs flex items-center justify-between gap-2">
            <span x-text="netState === 'offline' ? 'Tidak ada internet / kuota habis. Periksa sinyal atau paket data Anda.' : 'Sinyal lemah atau kuota menipis — koneksi lambat.'"></span>
            <button type="button" @click="probeServer(); if (netState === 'ok') window.location.reload();"
                class="shrink-0 px-2 py-0.5 rounded-md bg-white/20 hover:bg-white/30 text-[10px] font-extrabold cursor-pointer">
                <span x-text="checking ? 'Cek...' : 'Coba Lagi'"></span>
            </button>
        </div>

        <!-- Global Livewire File Upload Progress (Agenda, Surat Tugas, Izin, LHK, Profil) -->
        <div x-data="{
                uploading: false,
                progress: 0,
                status: '',
                hideTimer: null,
                scheduleHide(ms) {
                    clearTimeout(this.hideTimer);
                    this.hideTimer = setTimeout(() => {
                        this.uploading = false;
                        this.status = '';
                        this.progress = 0;
                    }, ms);
                }
            }"
            x-on:livewire-upload-start.window="clearTimeout(hideTimer); uploading = true; progress = 0; status = 'uploading'"
            x-on:livewire-upload-progress.window="progress = $event.detail.progress; if (progress >= 100) { scheduleHide(2500); }"
            x-on:livewire-upload-finish.window="progress = 100; status = 'done'; scheduleHide(1200)"
            x-on:livewire-upload-error.window="status = 'error'; scheduleHide(2500)"
            x-on:livewire-upload-cancel.window="clearTimeout(hideTimer); uploading = false; status = ''; progress = 0"
            x-on:livewire:navigated.window="clearTimeout(hideTimer); uploading = false; status = ''; progress = 0"
            x-show="uploading" x-cloak
            class="fixed top-3 inset-x-0 z-50 flex justify-center px-4 pointer-events-none">
            <div class="w-full max-w-xs rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 shadow-lg px-3.5 py-2.5 space-y-1.5">
                <div class="flex items-center justify-between text-xs font-bold">
                    <span x-text="status === 'done' ? 'Upload berhasil!' : (status === 'error' ? 'Upload gagal!' : 'Mengunggah file...')"
                        :class="status === 'done' ? 'text-emerald-600' : (status === 'error' ? 'text-rose-600' : 'text-sky-600')"></span>
                    <span x-text="progress + '%'" class="text-slate-500 font-mono"></span>
                </div>
                <div class="w-full h-1.5 rounded-full bg-slate-100 dark:bg-zinc-800 overflow-hidden">
                    <div class="h-full transition-all duration-150"
                        :class="status === 'done' ? 'bg-emerald-500' : (status === 'error' ? 'bg-rose-500' : 'bg-sky-500')"
                        :style="`width: ${progress}%`"></div>
                </div>
            </div>
        </div>

        @auth
            @php
                $origSuperAdminId = (int) session('impersonate_original_id');
                $isImpersonatingFromSuperAdmin = $origSuperAdminId > 0
                    && \Illuminate\Support\Facades\Cache::remember(
                        "sakti_impersonator_is_sa:{$origSuperAdminId}",
                        now()->addMinutes(10),
                        fn () => \App\Models\User::whereKey($origSuperAdminId)->whereHas('roles', fn ($q) => $q->where('name', 'super_admin'))->exists()
                    );
            @endphp
            @if (auth()->user()?->hasRole('super_admin') || $isImpersonatingFromSuperAdmin)
                <div class="sticky top-0 z-[70] bg-slate-900 text-white px-4 py-1.5 flex items-center justify-between gap-2 text-[11px] border-b border-white/10">
                    <div class="flex items-center gap-1.5 min-w-0">
                        <i class="fa-solid fa-user-secret text-sky-400 shrink-0"></i>
                        <span class="truncate font-bold">{{ auth()->user()?->name }}</span>
                    </div>
                    <div class="flex items-center gap-2 shrink-0"
                        x-data="{ isDark: document.documentElement.classList.contains('dark') }"
                        @mobile-theme-changed.window="isDark = $event.detail.dark">
                        <button type="button"
                            @click="window.toggleMobileTheme && window.toggleMobileTheme(); isDark = document.documentElement.classList.contains('dark')"
                            title="Ubah Tema Terang / Gelap" aria-label="Ubah Tema Terang / Gelap"
                            class="w-7 h-7 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center active:scale-90 transition cursor-pointer">
                            <span x-show="!isDark" class="material-symbols-rounded text-[16px]">dark_mode</span>
                            <span x-show="isDark" x-cloak class="material-symbols-rounded text-[16px] text-amber-300">light_mode</span>
                        </button>
                        <button type="button" @click="$dispatch('open-logout-modal')" title="Keluar" aria-label="Keluar"
                            class="w-7 h-7 rounded-full bg-rose-500/20 hover:bg-rose-500/35 text-rose-200 flex items-center justify-center active:scale-90 transition cursor-pointer">
                            <span class="material-symbols-rounded text-[16px]">logout</span>
                        </button>
                        <a href="{{ route('mobile.profil', ['pindah_akun' => 1]) }}" wire:navigate
                            class="px-2.5 py-0.5 rounded-full bg-sky-500/20 hover:bg-sky-500/30 text-sky-200 font-extrabold transition">
                            Pindah Akun
                        </a>
                    </div>
                </div>
            @elseif (request()->routeIs('mobile.dashboard', 'mobile.profil'))
                <div class="sticky top-2.5 z-[70] h-0 flex justify-end gap-1.5 px-3 pointer-events-none"
                    x-data="{ isDark: document.documentElement.classList.contains('dark') }"
                    @mobile-theme-changed.window="isDark = $event.detail.dark">
                    <button type="button"
                        @click="window.toggleMobileTheme && window.toggleMobileTheme(); isDark = document.documentElement.classList.contains('dark')"
                        title="Ubah Tema Terang / Gelap" aria-label="Ubah Tema Terang / Gelap"
                        class="pointer-events-auto w-9 h-9 rounded-full bg-slate-900/75 dark:bg-zinc-800/90 backdrop-blur-md border border-white/20 text-white shadow-md flex items-center justify-center active:scale-90 transition cursor-pointer">
                        <span x-show="!isDark" class="material-symbols-rounded text-[18px]">dark_mode</span>
                        <span x-show="isDark" x-cloak class="material-symbols-rounded text-[18px] text-amber-300">light_mode</span>
                    </button>
                    <button type="button" @click="$dispatch('open-logout-modal')" title="Keluar" aria-label="Keluar"
                        class="pointer-events-auto w-9 h-9 rounded-full bg-rose-600/85 hover:bg-rose-700 backdrop-blur-md border border-white/20 text-white shadow-md flex items-center justify-center active:scale-90 transition cursor-pointer">
                        <span class="material-symbols-rounded text-[18px]">logout</span>
                    </button>
                </div>
            @endif
            <div x-data="{ open: false, loggingOut: false }" @open-logout-modal.window="loggingOut = false; open = true">
                <form id="sakti-logout-form" method="POST" action="{{ route('portal.logout') }}" class="hidden">@csrf</form>
                <x-mobile.rhoe-modal model="open" title="Keluar dari SAKTI" subtitle="Apakah Anda yakin ingin keluar dari akun ini?" maxWidth="max-w-xs">
                    <x-slot:icon>
                        <div class="w-9 h-9 rounded-xl bg-[#0A192F] border border-slate-200 dark:border-zinc-700 overflow-hidden flex items-center justify-center shrink-0">
                            <img src="{{ asset('images/logo-sakti.jpg') }}" alt="SAKTI" width="36" height="36" class="w-full h-full object-cover">
                        </div>
                    </x-slot:icon>
                    <p class="text-xs text-slate-600 dark:text-zinc-300 leading-relaxed">
                        Anda perlu masuk kembali untuk mengakses presensi, izin, dan layanan kepegawaian.
                    </p>
                    <x-slot:footer>
                        <div class="w-full grid grid-cols-2 gap-2">
                            <button type="button" @click="open = false" :disabled="loggingOut"
                                class="py-2 rounded-xl bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200 text-xs font-bold cursor-pointer disabled:opacity-50">
                                Batal
                            </button>
                            <button type="button" :disabled="loggingOut"
                                @click="loggingOut = true; document.getElementById('sakti-logout-form')?.submit()"
                                class="py-2 rounded-xl bg-rose-600 hover:bg-rose-700 disabled:opacity-60 text-white text-xs font-extrabold cursor-pointer">
                                <span x-text="loggingOut ? 'Keluar...' : 'Keluar'"></span>
                            </button>
                        </div>
                    </x-slot:footer>
                </x-mobile.rhoe-modal>
            </div>
        @endauth

        <!-- Content -->
        <style>
            .sakti-inline-skeleton,
            .sakti-skel { display: none; }
            body.sakti-data-loading .sakti-inline-skeleton { display: block; }
            body.sakti-data-loading .sakti-slot-content { display: none; }
            body[data-sakti-skeleton="dashboard"] .sakti-skel-dashboard,
            body[data-sakti-skeleton="form"] .sakti-skel-form,
            body[data-sakti-skeleton="absen"] .sakti-skel-absen,
            body[data-sakti-skeleton="list"] .sakti-skel-list,
            body:not([data-sakti-skeleton]) .sakti-skel-list { display: block; }
        </style>
        <div class="content-area {{ !auth()->check() ? '!pb-0 h-screen overflow-hidden' : '' }}">
            <x-mobile.skeleton />
            <div class="sakti-slot-content">
                {{ $slot }}
            </div>
        </div>

        <!-- Sticky Floating Bottom Navigation -->
        @auth
            <div class="bottom-nav-wrapper">
                <nav class="bottom-nav">
                    <!-- 1. Beranda (Halaman Awal) -->
                    <a href="{{ route('mobile.dashboard') }}"
                        class="nav-item {{ request()->routeIs('mobile.dashboard') ? 'active' : '' }}" wire:navigate>
                        <span class="material-symbols-rounded">home</span>
                        <span>Beranda</span>
                    </a>

                    <!-- 2. Riwayat & Izin -->
                    <a href="{{ route('mobile.riwayat') }}"
                        class="nav-item {{ request()->routeIs('mobile.riwayat') || request()->routeIs('mobile.izin.*') ? 'active' : '' }}"
                        wire:navigate>
                        <span class="material-symbols-rounded">calendar_month</span>
                        <span>Riwayat</span>
                    </a>

                    <!-- 3. TOMBOL NAVIGASI PRESENSI TENGAH -->
                    <a href="{{ route('mobile.absensi') }}" wire:navigate
                        class="flex flex-col items-center justify-end gap-0.5 -mt-5 group cursor-pointer active:scale-95 transition-transform"
                        title="Halaman Presensi Kehadiran">
                        <span class="relative w-12 h-12 rounded-full ring-4 {{ request()->routeIs('mobile.absensi') ? 'ring-sky-500 dark:ring-sky-400 shadow-sky-500/40' : 'ring-white dark:ring-zinc-800' }} shadow-lg flex items-center justify-center bg-sky-600 text-white overflow-hidden">
                            <img src="{{ asset('images/geopark-silokek-96.png') }}" alt="Presensi" decoding="async" onerror="this.style.display='none'" class="w-full h-full object-cover rounded-full relative z-10">
                            <i class="fa-solid fa-fingerprint text-lg text-white absolute"></i>
                        </span>
                        <span class="text-[10px] font-bold leading-none {{ request()->routeIs('mobile.absensi') ? 'text-sky-600 dark:text-sky-400' : 'text-slate-500 dark:text-zinc-400' }}">Presensi</span>
                    </a>

                    <!-- 4. Persetujuan (Atasan/Admin) atau LHK (Pegawai) -->
                    @if (auth()->user()
                            ?->hasAnyRole(['super_admin', 'superadmin', 'admin', 'pimpinan', 'kepala_dinas', 'kadis', 'pa', 'sekretaris', 'kabid', 'kepala_bidang', 'atasan'])
                            || auth()->user()?->isKepalaBidang())
                        <a href="{{ route('mobile.persetujuan') }}"
                            class="nav-item {{ request()->routeIs('mobile.persetujuan') ? 'active' : '' }}"
                            wire:navigate>
                            <span class="material-symbols-rounded">fact_check</span>
                            <span>Persetujuan</span>
                        </a>
                    @else
                        <a href="{{ route('mobile.lhk.index') }}"
                            class="nav-item {{ request()->routeIs('mobile.lhk.*') ? 'active' : '' }}" wire:navigate>
                            <span class="material-symbols-rounded">assignment</span>
                            <span>LHK</span>
                        </a>
                    @endif

                    <!-- 5. Profil (Halaman sama dengan data pegawai Filament & bisa diedit) -->
                    <a href="{{ route('mobile.profil') }}"
                        class="nav-item {{ request()->routeIs('mobile.profil') ? 'active' : '' }}" wire:navigate>
                        <span class="material-symbols-rounded">account_circle</span>
                        <span>Profil</span>
                    </a>
                </nav>
            </div>
        @endauth
    </div>

    <!-- Toast Stack Pop (notifikasi meluncur & menumpuk rapi di atas layar) -->
    <div x-data="{
        toasts: [],
        seq: 0,
        show(raw) {
            const detail = Array.isArray(raw) ? (raw[0] || {}) : (raw || {});
            const type = detail.type || 'info';
            const id = ++this.seq;
            const toast = {
                id,
                type,
                title: detail.title || (type === 'error' ? 'Peringatan!' : (type === 'success' ? 'Berhasil!' : 'Informasi')),
                message: detail.message || '',
                visible: false,
            };
            this.toasts.unshift(toast);
            if (this.toasts.length > 4) {
                this.toasts.pop();
            }
            this.$nextTick(() => {
                const t = this.toasts.find(i => i.id === id);
                if (t) t.visible = true;
            });
            if (detail.autoClose !== false) {
                const delay = Number(detail.duration) > 0 ? Number(detail.duration) : 3200;
                setTimeout(() => this.remove(id), delay);
            }
        },
        remove(id) {
            const t = this.toasts.find(i => i.id === id);
            if (!t) return;
            t.visible = false;
            setTimeout(() => {
                this.toasts = this.toasts.filter(i => i.id !== id);
            }, 220);
        },
        formattedMessage(msg) {
            const esc = String(msg || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');
            return esc
                .replace(/\(Tepat Waktu\)/g, '<strong class=\'font-extrabold text-emerald-500\'>(Tepat Waktu)</strong>')
                .replace(/\(Terlambat[^)]*\)/g, '<strong class=\'font-extrabold text-rose-500\'>$&</strong>')
                .replace(/\(Catatan:\s*Pulang Cepat\)/g, '<strong class=\'font-extrabold text-amber-500\'>(Pulang Cepat)</strong>')
                .replace(/\(Mode Simulasi\)/g, '<strong class=\'font-bold text-sky-400\'>(Mode Simulasi)</strong>');
        }
    }"
        x-on:notify.window="show(Array.isArray($event.detail) ? $event.detail[0] : $event.detail)" @if (session()->has('notify'))
        x-init="show({{ json_encode(session('notify')) }})"
        @endif
        class="fixed top-3 left-1/2 -translate-x-1/2 z-[150] w-[calc(100%-24px)] max-w-sm flex flex-col gap-2 pointer-events-none">

        <template x-for="toast in toasts" :key="toast.id">
            <div @click="remove(toast.id)"
                x-show="toast.visible"
                x-transition:enter="transition ease-[cubic-bezier(0.34,1.56,0.64,1)] duration-300"
                x-transition:enter-start="opacity-0 -translate-y-4 scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                x-transition:leave="transition ease-in duration-200"
                x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                x-transition:leave-end="opacity-0 -translate-y-3 scale-95"
                class="pointer-events-auto flex items-start gap-3 rounded-2xl bg-slate-900/95 dark:bg-zinc-900/95 text-white px-3.5 py-3 shadow-xl border cursor-pointer backdrop-blur-md"
                :class="{
                    'border-rose-500/50': toast.type === 'error',
                    'border-emerald-500/50': toast.type === 'success',
                    'border-amber-500/50': toast.type === 'warning',
                    'border-sky-500/50': toast.type === 'info'
                }">
                <div class="w-8 h-8 rounded-xl flex items-center justify-center shrink-0 text-sm text-white"
                    :class="{
                        'bg-rose-500': toast.type === 'error',
                        'bg-emerald-500': toast.type === 'success',
                        'bg-amber-500 text-slate-950': toast.type === 'warning',
                        'bg-sky-500': toast.type === 'info'
                    }">
                    <i class="fa-solid" :class="{
                        'fa-xmark': toast.type === 'error',
                        'fa-check': toast.type === 'success',
                        'fa-triangle-exclamation': toast.type === 'warning',
                        'fa-info': toast.type === 'info'
                    }"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="text-xs font-extrabold leading-tight" x-text="toast.title"></div>
                    <div class="text-[11px] text-slate-300 mt-0.5 leading-snug" x-html="formattedMessage(toast.message)"></div>
                </div>
            </div>
        </template>
    </div>

    <!-- PWA Install Banner (muncul di atas agar tidak menghalangi navbar) -->
    <div id="pwa-install-banner"
        class="hidden fixed top-4 left-1/2 -translate-x-1/2 z-[90] w-[calc(100%-2rem)] max-w-md bg-white/95 dark:bg-zinc-900/95 backdrop-blur-md border border-sky-200 dark:border-zinc-700 rounded-2xl shadow-2xl p-3.5 flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <img src="{{ asset('icons/pwa-192x192.png') }}?v={{ $pwaIconVer }}" alt="SAKTI Web"
                class="w-10 h-10 rounded-xl shrink-0 shadow-sm">
            <div class="min-w-0">
                <p class="text-xs font-extrabold text-slate-800 dark:text-white truncate">Pasang SAKTI Web</p>
                <p id="pwa-install-desc" class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">Akses cepat
                    langsung dari layar utama</p>
            </div>
        </div>
        <div class="flex items-center gap-1.5 shrink-0">
            <button type="button" id="pwa-install-btn"
                class="px-3 py-1.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold shadow-sm active:scale-95 transition">
                Pasang
            </button>
            <button type="button" id="pwa-install-close" title="Tutup"
                class="w-7 h-7 rounded-xl bg-slate-100 dark:bg-zinc-800 text-slate-500 dark:text-zinc-400 flex items-center justify-center text-xs hover:bg-slate-200">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
    </div>

    <script>
        (function() {
            const isStandalone = !!window.SaktiNative ||
                window.matchMedia('(display-mode: standalone)').matches ||
                window.matchMedia('(display-mode: minimal-ui)').matches ||
                window.matchMedia('(display-mode: fullscreen)').matches ||
                window.matchMedia('(display-mode: window-controls-overlay)').matches ||
                window.navigator.standalone === true;
            if (isStandalone) return;

            const banner = document.getElementById('pwa-install-banner');
            const installBtn = document.getElementById('pwa-install-btn');
            const closeBtn = document.getElementById('pwa-install-close');
            const descEl = document.getElementById('pwa-install-desc');
            if (!banner || !installBtn || !closeBtn) return;

            const showBanner = async () => {
                if (localStorage.getItem('sakti_pwa_installed') === '1') return;
                if (sessionStorage.getItem('sakti_pwa_dismissed') === '1') return;
                if (typeof navigator.getInstalledRelatedApps === 'function') {
                    try {
                        const relatedApps = await navigator.getInstalledRelatedApps();
                        if (relatedApps && relatedApps.length > 0) {
                            localStorage.setItem('sakti_pwa_installed', '1');
                            return;
                        }
                    } catch (err) {}
                }
                banner.classList.remove('hidden');
            };

            window.addEventListener('beforeinstallprompt', (e) => {
                e.preventDefault();
                window.__saktiInstallPrompt = e;
                showBanner();
            });

            if (window.__saktiInstallPrompt) {
                showBanner();
            }

            installBtn.addEventListener('click', async () => {
                const promptEvent = window.__saktiInstallPrompt;
                if (promptEvent) {
                    promptEvent.prompt();
                    const {
                        outcome
                    } = await promptEvent.userChoice;
                    window.__saktiInstallPrompt = null;
                    if (outcome === 'accepted') {
                        localStorage.setItem('sakti_pwa_installed', '1');
                        banner.classList.add('hidden');
                    }
                } else if (descEl) {
                    descEl.textContent =
                        'Buka menu browser (⋮ / Bagikan) lalu pilih "Instal aplikasi" atau "Tambah ke layar utama".';
                    descEl.classList.remove('truncate');
                }
            });

            closeBtn.addEventListener('click', () => {
                banner.classList.add('hidden');
                sessionStorage.setItem('sakti_pwa_dismissed', '1');
                localStorage.setItem('sakti_pwa_installed', '1');
            });

            window.addEventListener('appinstalled', () => {
                window.__saktiInstallPrompt = null;
                localStorage.setItem('sakti_pwa_installed', '1');
                banner.classList.add('hidden');
            });
        })();
    </script>

    @auth
        <div id="sakti-perm-modal"
            class="hidden fixed inset-0 z-[110] items-center justify-center p-4 bg-slate-950/75 backdrop-blur-xs">
            <div
                class="relative w-full max-w-sm rounded-3xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 p-6 shadow-2xl text-center">
                <button type="button" id="sakti-perm-close" aria-label="Tutup"
                    class="absolute top-4 right-4 w-8 h-8 rounded-full bg-slate-100 dark:bg-zinc-800 text-slate-500 hover:text-slate-700 dark:text-zinc-400 flex items-center justify-center cursor-pointer">
                    <i class="fa-solid fa-xmark text-xs"></i>
                </button>
                <div
                    class="mx-auto w-14 h-14 rounded-2xl bg-sky-50 dark:bg-sky-500/15 text-sky-600 dark:text-sky-400 flex items-center justify-center text-2xl mb-4">
                    <i class="fa-solid fa-shield-halved"></i>
                </div>
                <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Izin Notifikasi &amp; GPS</h3>
                <p id="sakti-perm-desc" class="text-xs text-slate-500 dark:text-zinc-400 mt-1.5 leading-relaxed">
                    SAKTI Mobile memerlukan izin <strong>Notifikasi</strong> dan <strong>Lokasi (GPS)</strong> agar presensi
                    dan pemberitahuan agenda berjalan normal.
                </p>
                <div class="mt-3.5 grid grid-cols-2 gap-2 text-[11px] font-bold">
                    <div
                        class="px-2.5 py-2 rounded-xl bg-slate-50 dark:bg-zinc-800/80 border border-slate-200 dark:border-zinc-700 flex items-center justify-between">
                        <span class="text-slate-600 dark:text-zinc-300"><i class="fa-solid fa-bell mr-1"></i>Notif</span>
                        <span id="sakti-perm-notif-status"
                            class="px-1.5 py-0.5 rounded-md bg-amber-100 text-amber-700">Belum</span>
                    </div>
                    <div
                        class="px-2.5 py-2 rounded-xl bg-slate-50 dark:bg-zinc-800/80 border border-slate-200 dark:border-zinc-700 flex items-center justify-between">
                        <span class="text-slate-600 dark:text-zinc-300"><i
                                class="fa-solid fa-location-dot mr-1"></i>GPS</span>
                        <span id="sakti-perm-gps-status"
                            class="px-1.5 py-0.5 rounded-md bg-amber-100 text-amber-700">Belum</span>
                    </div>
                </div>
                <div class="mt-5 flex items-center gap-2">
                    <button type="button" id="sakti-perm-later"
                        class="w-1/3 py-3 px-3 rounded-2xl bg-slate-100 hover:bg-slate-200 dark:bg-zinc-800 dark:hover:bg-zinc-700 text-slate-700 dark:text-zinc-200 text-xs font-bold transition cursor-pointer">
                        Tutup
                    </button>
                    <button type="button" id="sakti-perm-btn"
                        class="flex-1 py-3 px-4 rounded-2xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold shadow-lg shadow-sky-600/25 active:scale-95 transition cursor-pointer">
                        Aktifkan Sekarang
                    </button>
                </div>
            </div>
        </div>
        <script>
            (function() {
                const modal = document.getElementById('sakti-perm-modal');
                const btn = document.getElementById('sakti-perm-btn');
                const closeBtn = document.getElementById('sakti-perm-close');
                const laterBtn = document.getElementById('sakti-perm-later');
                const desc = document.getElementById('sakti-perm-desc');
                if (!modal || !btn) return;

                const setOpen = (show) => {
                    modal.classList.toggle('hidden', !show);
                    modal.classList.toggle('flex', show);
                };

                const applyBadge = (el, state) => {
                    if (!el) return;
                    if (state === 'granted') {
                        el.textContent = 'Aktif';
                        el.className = 'px-1.5 py-0.5 rounded-md bg-emerald-100 text-emerald-700';
                    } else if (state === 'denied') {
                        el.textContent = 'Diblokir';
                        el.className = 'px-1.5 py-0.5 rounded-md bg-rose-100 text-rose-700';
                    } else {
                        el.textContent = 'Belum';
                        el.className = 'px-1.5 py-0.5 rounded-md bg-amber-100 text-amber-700';
                    }
                };

                const dismissModal = () => {
                    sessionStorage.setItem('sakti_perm_dismissed', '1');
                    setOpen(false);
                };

                const checkPermissions = async (forceCheck = false) => {
                    if (window.SaktiNative) {
                        setOpen(false);
                        return;
                    }

                    const notifState = !('Notification' in window) ? 'granted' : Notification.permission;
                    let gpsState = !('geolocation' in navigator) ? 'granted' : 'prompt';
                    if (gpsState !== 'granted' && navigator.permissions && navigator.permissions.query) {
                        try {
                            const geo = await navigator.permissions.query({
                                name: 'geolocation'
                            });
                            gpsState = geo.state;
                        } catch (e) {
                            gpsState = 'prompt';
                        }
                    }

                    applyBadge(document.getElementById('sakti-perm-notif-status'), notifState);
                    applyBadge(document.getElementById('sakti-perm-gps-status'), gpsState);

                    const isAbsensiPage = window.location.pathname.includes('/mobile/absensi');
                    const needsGps = isAbsensiPage && gpsState !== 'granted';
                    const needsNotif = notifState !== 'granted';

                    if (!needsNotif && !needsGps) {
                        setOpen(false);
                        return;
                    }

                    const isBlocked = notifState === 'denied' || (isAbsensiPage && gpsState === 'denied');
                    if (isBlocked) {
                        if (desc) {
                            desc.innerHTML = !window.isSecureContext ?
                                'Browser memblokir Notifikasi &amp; GPS pada koneksi HTTP non-aman. Gunakan <strong>HTTPS</strong> (atau <code>127.0.0.1</code>) lalu muat ulang halaman.' :
                                'Izin diblokir oleh browser. Klik ikon <strong>Pengaturan Situs (gembok/tune di address bar)</strong> lalu aktifkan <strong>Notifikasi</strong> &amp; <strong>Lokasi</strong>, kemudian klik <strong>Muat Ulang Halaman</strong>.';
                        }
                        btn.dataset.mode = 'reload';
                        btn.textContent = 'Muat Ulang Halaman';
                    } else {
                        btn.dataset.mode = 'request';
                        btn.textContent = 'Aktifkan Sekarang';
                    }

                    if (!forceCheck && sessionStorage.getItem('sakti_perm_dismissed') === '1') {
                        setOpen(false);
                        return;
                    }

                    setOpen(true);
                };

                [closeBtn, laterBtn].forEach((el) => {
                    if (el) el.addEventListener('click', dismissModal);
                });
                modal.addEventListener('click', (e) => {
                    if (e.target === modal) dismissModal();
                });

                btn.addEventListener('click', async () => {
                    if (btn.dataset.mode === 'reload') {
                        window.location.reload();
                        return;
                    }

                    const originalText = btn.textContent;
                    btn.disabled = true;
                    btn.textContent = 'Meminta izin...';

                    let gpsGranted = false;
                    try {
                        if (window.Capacitor?.Plugins?.PushNotifications) {
                            try {
                                await window.Capacitor.Plugins.PushNotifications.requestPermissions();
                            } catch (e) {}
                        } else if ('Notification' in window && Notification.permission === 'default') {
                            try {
                                await Notification.requestPermission();
                            } catch (e) {}
                        }

                        const isAbsensiPage = window.location.pathname.includes('/mobile/absensi');
                        if (isAbsensiPage && 'geolocation' in navigator) {
                            gpsGranted = await new Promise((resolve) => {
                                navigator.geolocation.getCurrentPosition(
                                    () => resolve(true),
                                    () => resolve(false), {
                                        enableHighAccuracy: true,
                                        timeout: 10000,
                                        maximumAge: 0
                                    }
                                );
                            });
                        } else {
                            gpsGranted = true;
                        }
                    } finally {
                        btn.disabled = false;
                        if (gpsGranted) {
                            applyBadge(document.getElementById('sakti-perm-gps-status'), 'granted');
                        }
                        await checkPermissions(true);

                        const notifOk = !('Notification' in window) || Notification.permission === 'granted';
                        if (notifOk && gpsGranted) {
                            if (desc) {
                                desc.textContent = 'Izin Notifikasi & GPS sudah aktif.';
                            }
                            btn.textContent = 'Izin Aktif ✓';
                            btn.className =
                                'flex-1 py-3 px-4 rounded-2xl bg-emerald-600 text-white text-xs font-bold shadow-lg shadow-emerald-600/25 transition';
                            setTimeout(() => {
                                setOpen(false);
                                btn.textContent = originalText;
                                btn.className =
                                    'flex-1 py-3 px-4 rounded-2xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold shadow-lg shadow-sky-600/25 active:scale-95 transition cursor-pointer';
                            }, 900);
                        } else {
                            btn.textContent = originalText;
                            if (!gpsGranted && desc) {
                                desc.textContent =
                                    'Izin lokasi (GPS) belum aktif. Pastikan GPS perangkat menyala dan izinkan akses lokasi.';
                            }
                        }
                    }
                });

                window.addEventListener('load', () => checkPermissions(false));
                document.addEventListener('livewire:navigated', () => checkPermissions(false));

            <script src="{{ asset('js/sakti-capacitor.js') }}?v={{ filemtime(public_path('js/sakti-capacitor.js')) }}" defer></script>
        </script>
    @endauth

    <!-- Global Tailwind/Flutter-style Delete Confirmation Modal -->
    <div x-data="{
        open: false,
        title: 'Konfirmasi Hapus',
        message: 'Yakin ingin menghapus data ini?',
        wireId: null,
        method: null,
        params: [],
        confirmText: 'Ya, Hapus',
        variant: 'danger'
    }"
        @sakti-confirm.window="
            title = $event.detail?.title || 'Konfirmasi Hapus';
            message = $event.detail?.message || 'Yakin ingin menghapus data ini?';
            wireId = $event.detail?.wireId || null;
            method = $event.detail?.method || null;
            params = $event.detail?.params || [];
            confirmText = $event.detail?.confirmText || 'Ya, Hapus';
            variant = $event.detail?.variant || 'danger';
            open = true;
        "
        x-show="open" x-cloak
        class="fixed inset-0 z-[9999] flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs"
        style="display: none;">
        <div x-show="open" x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95" @click.outside="open = false"
            class="w-full max-w-xs bg-white dark:bg-slate-900 rounded-3xl p-6 shadow-2xl border border-slate-100 dark:border-slate-800 text-center">
            <div
                class="w-12 h-12 rounded-2xl flex items-center justify-center mx-auto mb-3 text-lg"
                :class="variant === 'success' ? 'bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600' : (variant === 'primary' ? 'bg-sky-50 dark:bg-sky-500/15 text-sky-600' : 'bg-rose-50 dark:bg-rose-500/15 text-rose-500')">
                <i class="fa-solid" :class="variant === 'success' ? 'fa-paper-plane' : (variant === 'primary' ? 'fa-circle-check' : 'fa-trash-can')"></i>
            </div>
            <h3 class="text-base font-bold text-slate-800 dark:text-slate-100" x-text="title"></h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1.5 leading-relaxed" x-text="message"></p>
            <div class="grid grid-cols-2 gap-2.5 mt-5">
                <button type="button" @click="open = false"
                    class="py-2.5 px-4 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-xs font-bold hover:bg-slate-200 dark:hover:bg-slate-700 transition cursor-pointer">
                    Batal
                </button>
                <button type="button"
                    @click="open = false; if (wireId && method && window.Livewire) { window.Livewire.find(wireId)?.call(method, ...params); }"
                    class="py-2.5 px-4 rounded-xl text-white text-xs font-bold shadow-sm transition cursor-pointer"
                    :class="variant === 'success' ? 'bg-emerald-600 hover:bg-emerald-700 shadow-emerald-500/30' : (variant === 'primary' ? 'bg-sky-600 hover:bg-sky-700 shadow-sky-500/30' : 'bg-rose-600 hover:bg-rose-700 shadow-rose-500/30')"
                    x-text="confirmText">
                </button>
            </div>
        </div>
    </div>

    @livewireScripts
    @auth
        <script>
            try {
                localStorage.setItem('sakti_bio_token', @json(\App\Http\Controllers\Auth\MobileLoginController::issueBioToken(auth()->user())));
            } catch (e) {}
        </script>
    @endauth

    <!-- Pull-to-Refresh (hanya di paling atas, butuh tarikan dalam >240px, cooldown 10 detik) -->
    <div id="sakti-ptr-backdrop"
        class="fixed inset-0 z-[9997] hidden bg-slate-900/10 pointer-events-none"></div>
    <div id="sakti-ptr-indicator"
        class="fixed top-4 left-1/2 -translate-x-1/2 z-[9998] hidden items-center justify-center min-w-[44px] h-10 px-3 rounded-full bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 shadow-lg pointer-events-none transition-transform duration-150">
        <span id="sakti-ptr-spinner" class="flex items-center justify-center">
            <i class="fa-solid fa-arrow-down text-sky-600 text-sm transition-transform duration-150"
                id="sakti-ptr-icon"></i>
            <span id="sakti-ptr-dots" class="hidden sp-15">
                <span class="sp-15__row">
                    <span class="sp-15__dot"></span>
                    <span class="sp-15__dot"></span>
                    <span class="sp-15__dot"></span>
                </span>
            </span>
        </span>
    </div>
    <script>
        (function() {
            let startX = 0;
            let startY = 0;
            let pulling = false;
            let refreshing = false;
            let deltaY = 0;
            let lastRefreshAt = 0;
            const SHOW_THRESHOLD = 120;
            const THRESHOLD = 240;
            const COOLDOWN_MS = 10000;
            const isPtrAllowed = () => {
                const p = window.location.pathname.replace(/\/+$/, '') || '/';
                if (p.includes('/login') || p.includes('/masuk') || /\/(create|edit|tambah|ubah|form)(\/|$)/.test(p)) {
                    return false;
                }
                return true;
            };
            const indicator = document.getElementById('sakti-ptr-indicator');
            const backdrop = document.getElementById('sakti-ptr-backdrop');
            const spinner = document.getElementById('sakti-ptr-spinner');
            const icon = document.getElementById('sakti-ptr-icon');

            const hasScrolledParent = (el) => {
                let node = el;
                while (node && node !== document.body && node !== document.documentElement) {
                    const style = window.getComputedStyle(node);
                    const overflowY = style.overflowY;
                    if ((overflowY === 'auto' || overflowY === 'scroll') && node.scrollTop > 0) {
                        return true;
                    }
                    node = node.parentElement;
                }
                return false;
            };

            const hideIndicator = () => {
                indicator.style.transform = 'translate(-50%, 0px)';
                indicator.classList.add('hidden');
                indicator.classList.remove('flex');
                backdrop.classList.add('hidden');
            };

            document.addEventListener('touchstart', (e) => {
                if (refreshing || !isPtrAllowed()) {
                    pulling = false;
                    return;
                }
                const target = e.target;
                const isFormEl = target && ['INPUT', 'TEXTAREA', 'SELECT', 'OPTION'].includes(target.tagName);
                if (
                    window.scrollY <= 0 &&
                    e.touches.length === 1 &&
                    !isFormEl &&
                    !target?.closest?.('[data-no-ptr]') &&
                    !hasScrolledParent(target)
                ) {
                    startX = e.touches[0].clientX;
                    startY = e.touches[0].clientY;
                    pulling = true;
                    deltaY = 0;
                } else {
                    pulling = false;
                }
            }, {
                passive: true
            });

            document.addEventListener('touchmove', (e) => {
                if (refreshing || !pulling || window.scrollY > 0) {
                    pulling = false;
                    if (!refreshing) hideIndicator();
                    return;
                }
                const deltaX = e.touches[0].clientX - startX;
                deltaY = e.touches[0].clientY - startY;

                if (Math.abs(deltaX) > Math.abs(deltaY) && Math.abs(deltaX) > 12) {
                    pulling = false;
                    hideIndicator();
                    return;
                }

                if (deltaY > SHOW_THRESHOLD) {
                    const pullDistance = deltaY - SHOW_THRESHOLD;
                    const offset = Math.min(pullDistance * 0.45, 64);
                    const progress = Math.min(pullDistance / (THRESHOLD - SHOW_THRESHOLD), 1);
                    indicator.classList.remove('hidden');
                    indicator.classList.add('flex');
                    indicator.style.transform = `translate(-50%, ${offset}px)`;

                    if (deltaY >= THRESHOLD) {
                        icon.className =
                            'fa-solid fa-rotate-right text-emerald-600 text-sm transition-transform duration-150';
                        icon.style.transform = 'rotate(180deg)';
                    } else {
                        icon.className =
                            'fa-solid fa-arrow-down text-sky-600 text-sm transition-transform duration-150';
                        icon.style.transform = `rotate(${Math.round(progress * 180)}deg)`;
                    }
                } else {
                    hideIndicator();
                }
            }, {
                passive: true
            });

            document.addEventListener('touchend', () => {
                if (refreshing || !pulling) return;
                pulling = false;

                if (deltaY >= THRESHOLD) {
                    const now = Date.now();
                    if (now - lastRefreshAt < COOLDOWN_MS) {
                        hideIndicator();
                        deltaY = 0;
                        return;
                    }

                    refreshing = true;
                    lastRefreshAt = now;
                    hideIndicator();
                    window.saktiShowSkeleton?.(0);

                    setTimeout(() => {
                        window.location.reload();
                    }, 120);

                    setTimeout(() => {
                        refreshing = false;
                        window.saktiHideSkeleton?.();
                        hideIndicator();
                    }, 5000);
                } else {
                    hideIndicator();
                }
                deltaY = 0;
            }, {
                passive: true
            });

            window.addEventListener('pageshow', () => {
                refreshing = false;
                hideIndicator();
            });
        })();

        // Reload otomatis saat CSRF token berubah (misalnya setelah pindah/switch akun di tab lain)
        document.addEventListener('livewire:init', () => {
            Livewire.hook('request', ({
                fail
            }) => {
                fail(({
                    status,
                    preventDefault
                }) => {
                    if (status === 419) {
                        preventDefault();
                        window.location.reload();
                    }
                });
            });
        });
    </script>
    <script>
        (function () {
            let lastCsrfRefresh = Date.now();
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState !== 'visible') return;
                if (Date.now() - lastCsrfRefresh < 300000) return;
                lastCsrfRefresh = Date.now();
                fetch('{{ route('mobile.csrf-refresh') }}', { credentials: 'same-origin' })
                    .then((r) => (r.ok ? r.json() : null))
                    .then((data) => {
                        if (!data?.token) return;
                        const meta = document.querySelector('meta[name="csrf-token"]');
                        if (meta) meta.setAttribute('content', data.token);
                        document.querySelectorAll('input[name="_token"]').forEach((el) => {
                            el.value = data.token;
                        });
                    })
                    .catch(() => {});
            });
        })();
    </script>

    <!-- Ripple Click global untuk semua tombol & link aksi -->
    <style>
        .sakti-ripple-host {
            position: relative !important;
            overflow: hidden !important;
        }
        .sakti-ripple {
            position: absolute;
            border-radius: 9999px;
            background: currentColor;
            opacity: 0.22;
            pointer-events: none;
            transform: scale(0);
            animation: sakti-ripple-anim 500ms ease-out forwards;
            z-index: 1;
        }
        @keyframes sakti-ripple-anim {
            to {
                transform: scale(2.6);
                opacity: 0;
            }
        }
        @media (prefers-reduced-motion: reduce) {
            .sakti-ripple { display: none; }
        }

        /* Toggle Morph: transisi warna & bentuk sakelar halus */
        input[type="checkbox"].peer + div,
        [role="switch"] {
            transition: background-color 260ms cubic-bezier(0.22, 1, 0.36, 1),
                        border-color 260ms cubic-bezier(0.22, 1, 0.36, 1),
                        box-shadow 260ms ease !important;
        }
        input[type="checkbox"].peer + div::after,
        [role="switch"] > span {
            transition: transform 280ms cubic-bezier(0.34, 1.56, 0.64, 1),
                        width 180ms ease,
                        background-color 240ms ease !important;
        }
        input[type="checkbox"].peer:active + div::after,
        [role="switch"]:active > span {
            transform: scaleX(1.18);
        }

        /* Navbar button ripple & press morph */
        .bottom-nav a,
        .bottom-nav button {
            position: relative;
            border-radius: 16px;
            transition: transform 200ms cubic-bezier(0.34, 1.56, 0.64, 1),
                        background-color 220ms ease,
                        color 220ms ease;
        }
        .bottom-nav a:active,
        .bottom-nav button:active {
            transform: scale(0.92);
        }

        /* Skeleton Shimmer: kilau menyapu cepat kiri ke kanan */
        .sakti-inline-skeleton [class*="bg-slate-200"],
        .sakti-inline-skeleton [class*="bg-slate-100"],
        .sakti-inline-skeleton [class*="dark:bg-zinc-800"] {
            position: relative;
            overflow: hidden;
        }
        .sakti-inline-skeleton [class*="bg-slate-200"]::after,
        .sakti-inline-skeleton [class*="bg-slate-100"]::after,
        .sakti-inline-skeleton [class*="dark:bg-zinc-800"]::after {
            content: "";
            position: absolute;
            inset: 0;
            transform: translateX(-100%);
            background: linear-gradient(
                90deg,
                rgba(255, 255, 255, 0) 0%,
                rgba(255, 255, 255, 0.55) 50%,
                rgba(255, 255, 255, 0) 100%
            );
            animation: sakti-shimmer 1.05s linear infinite;
            pointer-events: none;
        }
        .dark .sakti-inline-skeleton [class*="bg-slate-200"]::after,
        .dark .sakti-inline-skeleton [class*="bg-slate-100"]::after,
        .dark .sakti-inline-skeleton [class*="dark:bg-zinc-800"]::after {
            background: linear-gradient(
                90deg,
                rgba(255, 255, 255, 0) 0%,
                rgba(255, 255, 255, 0.14) 50%,
                rgba(255, 255, 255, 0) 100%
            );
        }
        @keyframes sakti-shimmer {
            to {
                transform: translateX(100%);
            }
        }
        @media (prefers-reduced-motion: reduce) {
            .sakti-inline-skeleton [class*="bg-slate-200"]::after,
            .sakti-inline-skeleton [class*="bg-slate-100"]::after,
            .sakti-inline-skeleton [class*="dark:bg-zinc-800"]::after {
                animation: none;
                display: none;
            }
        }
    </style>
    <script>
        (function () {
            if (window.__saktiRippleBound) return;
            window.__saktiRippleBound = true;
            document.addEventListener('pointerdown', (e) => {
                if (e.button !== 0 && e.pointerType === 'mouse') return;
                const el = e.target?.closest?.('button, [role="button"], a[href]');
                if (!el || el.disabled || el.hasAttribute('data-no-ripple')) return;
                const rect = el.getBoundingClientRect();
                if (rect.width < 12 || rect.height < 12) return;
                const size = Math.max(rect.width, rect.height);
                const ripple = document.createElement('span');
                ripple.className = 'sakti-ripple';
                ripple.style.width = `${size}px`;
                ripple.style.height = `${size}px`;
                ripple.style.left = `${e.clientX - rect.left - size / 2}px`;
                ripple.style.top = `${e.clientY - rect.top - size / 2}px`;
                if (getComputedStyle(el).position === 'static') {
                    el.classList.add('sakti-ripple-host');
                }
                const prevOverflow = el.style.overflow;
                el.style.overflow = 'hidden';
                el.appendChild(ripple);
                setTimeout(() => {
                    ripple.remove();
                    if (!el.querySelector('.sakti-ripple')) {
                        el.style.overflow = prevOverflow;
                        el.classList.remove('sakti-ripple-host');
                    }
                }, 520);
            }, { passive: true });
        })();
    </script>
</body>

</html>
