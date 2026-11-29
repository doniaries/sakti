<div x-data="{
    showPassword: false,
    loginSheet: {{ $errors->any() || session('notify') ? 'true' : 'false' }},
    helpSheet: false,
    jam: '--:--',
    detik: '--',
    tanggal: '',
    hasBioCreds: !!localStorage.getItem('sakti_bio_creds'),
    bioEnabled: localStorage.getItem('sakti_bio_enabled') !== '0',
    isCapacitor: !!(window.Capacitor && window.Capacitor.isNativePlatform && window.Capacitor.isNativePlatform()),
    bioAvailable: false,
    async init() {
        if (window.PublicKeyCredential && typeof PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable === 'function') {
            try {
                this.bioAvailable = await PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable();
            } catch (e) {
                this.bioAvailable = false;
            }
        }
    },
    async biometricLogin() {
            const raw = localStorage.getItem('sakti_bio_creds');
            if (!raw) {
                this.loginSheet = true;
                return;
            }
            try {
                const creds = JSON.parse(atob(raw));
                let verified = false;
                const bioPlugin = window.Capacitor?.Plugins?.BiometricAuthNative || window.Capacitor?.Plugins?.BiometricAuth;
                if (window.AndroidBiometric && typeof window.AndroidBiometric.authenticate === 'function') {
                    if (typeof window.AndroidBiometric.isAvailable === 'function' && !window.AndroidBiometric.isAvailable()) {
                        this.loginSheet = true;
                        return;
                    }
                    await new Promise((resolve, reject) => {
                        window.__onBiometricSuccess = () => {
                            delete window.__onBiometricSuccess;
                            delete window.__onBiometricError;
                            resolve();
                        };
                        window.__onBiometricError = (code) => {
                            delete window.__onBiometricSuccess;
                            delete window.__onBiometricError;
                            reject({ name: 'NotAllowedError', code });
                        };
                        window.AndroidBiometric.authenticate();
                    });
                    verified = true;
                } else if (bioPlugin?.authenticate) {
                                    await bioPlugin.authenticate({
                                        reason: 'Verifikasi sidik jari untuk masuk ke SAKTI',
                                        androidTitle: 'Login SAKTI Mobile',
                                        androidSubtitle: 'Tempelkan jari pada sensor sidik jari',
                                        allowDeviceCredential: true,
                                    });
                                    verified = true;
                                } else if (window.PublicKeyCredential && creds.cid) {
                                    const cidBytes = Uint8Array.from(atob(creds.cid), c => c.charCodeAt(0));
                                    const challenge = new Uint8Array(32);
                                    crypto.getRandomValues(challenge);
                                    await navigator.credentials.get({
                                        publicKey: {
                                            challenge,
                                            allowCredentials: [{ id: cidBytes, type: 'public-key' }],
                                            userVerification: 'required',
                                            timeout: 60000,
                                        }
                                    });
                                    verified = true;
                                }
                                if (!verified) {
                                    this.loginSheet = true;
                                    return;
                                }
                                $wire.set('email', creds.e);
                                $wire.set('password', creds.p);
                                $wire.set('remember', true);
                                $wire.login();
                            }
                            catch (e) {
                                if (e && e.name !== 'NotAllowedError') {
                                    this.loginSheet = true;
                                }
                            }
                        },
                        async saveBioCreds(ev) {
                                const form = ev?.target?.closest?.('form') || document.querySelector('form');
                                const e = form?.querySelector('input[type=email]')?.value?.trim() || $wire.get('email');
                                const p = form?.querySelector('input[type=password]')?.value || form?.querySelector('input[type=text]')?.value || $wire.get('password');
                                const rememberEl = form?.querySelector('input[type=checkbox]');
                                const remember = rememberEl ? rememberEl.checked : !!$wire.get('remember');
                                if (!e || !p) return;

                                if (remember) {
                                    localStorage.setItem('sakti_saved_login', btoa(JSON.stringify({ e, p })));
                                } else {
                                    localStorage.removeItem('sakti_saved_login');
                                }

                                if (!this.bioEnabled) return;
                                const existing = localStorage.getItem('sakti_bio_creds');
                                let cid = null;
                                try {
                                    if (existing) cid = JSON.parse(atob(existing)).cid || null;
                                } catch (err) {}

                                localStorage.setItem('sakti_bio_creds', btoa(JSON.stringify({ e, p, cid })));
                                this.hasBioCreds = true;

                                if (!cid && window.PublicKeyCredential && !window.Capacitor?.Plugins?.BiometricAuth) {
                                    try {
                                        const challenge = new Uint8Array(32);
                                        crypto.getRandomValues(challenge);
                                        const cred = await navigator.credentials.create({
                                            publicKey: {
                                                challenge,
                                                rp: { name: 'SAKTI Mobile' },
                                                user: {
                                                    id: new TextEncoder().encode(e),
                                                    name: e,
                                                    displayName: e,
                                                },
                                                pubKeyCredParams: [{ type: 'public-key', alg: -7 }, { type: 'public-key', alg: -257 }],
                                                authenticatorSelection: {
                                                    authenticatorAttachment: 'platform',
                                                    userVerification: 'required',
                                                },
                                                timeout: 60000,
                                            }
                                        });
                                        if (cred && cred.rawId) {
                                            cid = btoa(String.fromCharCode(...new Uint8Array(cred.rawId)));
                                            localStorage.setItem('sakti_bio_creds', btoa(JSON.stringify({ e, p, cid })));
                                        }
                                    } catch (err) {}
                                }
                            },
                            init() {
                                const savedRaw = localStorage.getItem('sakti_saved_login');
                                if (savedRaw) {
                                    try {
                                        const saved = JSON.parse(atob(savedRaw));
                                        if (saved.e && saved.p) {
                                            $wire.set('email', saved.e, false);
                                            $wire.set('password', saved.p, false);
                                            $wire.set('remember', true, false);
                                        }
                                    } catch (err) {}
                                }
                                const updateClock = () => {
                                    const now = new Date();
                                    const pad = (n) => String(n).padStart(2, '0');
                                    this.jam = `${pad(now.getHours())}:${pad(now.getMinutes())}`;
                                    this.detik = pad(now.getSeconds());
                                    this.tanggal = now.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
                                };
                                updateClock();
                                setInterval(updateClock, 1000);
                            }
                }"
    class="min-h-[100dvh] flex flex-col bg-slate-50 dark:bg-zinc-950 text-zinc-900 dark:text-zinc-100">

    <!-- Top Blue Hero -->
    <div
        class="relative bg-gradient-to-br from-[#0A2540] via-[#0E4A7B] to-[#0284C7] text-white px-5 pt-3 pb-4 rounded-b-[28px] shadow-xl overflow-hidden shrink-0">
        <div class="flex items-center justify-between mb-2.5">
            <a href="{{ route('portal') }}"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white/15 border border-white/20 text-white text-xs font-semibold backdrop-blur-md">
                <i class="fa-solid fa-arrow-left text-xs"></i>
                <span>Portal</span>
            </a>
            <button type="button" @click="helpSheet = true" title="Bantuan Login"
                class="w-8 h-8 rounded-full bg-white/15 border border-white/20 text-white flex items-center justify-center text-xs cursor-pointer">
                <i class="fa-solid fa-circle-question"></i>
            </button>
        </div>

        <div class="flex flex-col items-center text-center">
            <!-- Dual Emblem Pill -->
            <div
                class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/15 border border-white/20 backdrop-blur-md mb-3">
                <img src="{{ asset('images/logo-kabupaten.png') }}" alt="Kab. Sijunjung" width="20" height="20"
                    style="width:20px;height:20px" class="w-5 h-5 object-contain">
                <span class="w-px h-3.5 bg-white/30"></span>
                <img src="{{ asset('images/geopark-silokek.png') }}" alt="Geopark Silokek" width="20" height="20"
                    style="width:20px;height:20px" class="w-5 h-5 object-contain rounded-full">
            </div>

            <!-- SAKTI Circle Logo -->
            @php
                $loginLogoVer = @filemtime(public_path('icons/pwa-192x192.png')) ?: time();
            @endphp
            <div class="w-16 h-16 rounded-full bg-[#0A192F] border-2 border-white/30 shadow-xl overflow-hidden flex items-center justify-center mb-2.5"
                style="width:64px;height:64px">
                <img src="{{ asset('icons/pwa-192x192.png') }}?v={{ $loginLogoVer }}" alt="SAKTI Web" width="64"
                    height="64" style="width:64px;height:64px" class="w-full h-full object-cover">
            </div>

            <div x-data="{ openUpdateModal: false }" class="inline-block">
                <button type="button" @click="openUpdateModal = true"
                    class="inline-flex items-center gap-1 px-3 py-0.5 rounded-full bg-white/15 hover:bg-white/25 border border-white/25 text-sky-100 text-xs font-extrabold uppercase tracking-wider mb-1 cursor-pointer transition">
                    <span>SAKTI MOBILE</span>
                    <span class="opacity-80">{{ $pengaturan->app_version ?? '' }}</span>
                </button>
                <template x-teleport="body">
                    <div x-show="openUpdateModal" x-cloak @keydown.escape.window="openUpdateModal = false"
                        class="fixed inset-0 z-[100] bg-slate-900/65 backdrop-blur-xs flex items-center justify-center p-4 text-left"
                        @click.self="openUpdateModal = false">
                        <div
                            class="w-full max-w-sm rounded-3xl bg-white dark:bg-zinc-900 p-5 shadow-2xl border border-slate-100 dark:border-zinc-800 space-y-3">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h3 class="text-sm font-extrabold text-slate-800 dark:text-white">
                                        {{ $pengaturan->nama_aplikasi ?? 'SAKTI Mobile' }}</h3>
                                    <span class="text-xs font-bold text-sky-600 dark:text-sky-400">
                                        Versi
                                        {{ $pengaturan->app_version ?? ($pengaturan->versi_aplikasi ?? 'v1.0.0') }}
                                    </span>
                                </div>
                                <button type="button" @click="openUpdateModal = false"
                                    class="w-8 h-8 rounded-full bg-slate-100 dark:bg-zinc-800 text-slate-500 flex items-center justify-center cursor-pointer">
                                    <i class="fa-solid fa-xmark text-xs"></i>
                                </button>
                            </div>
                            <div
                                class="rounded-2xl bg-slate-50 dark:bg-zinc-950 p-3.5 text-xs text-slate-600 dark:text-zinc-300 leading-relaxed whitespace-pre-line max-h-64 overflow-y-auto">
                                {{ trim($pengaturan->update_notes ?? ($pengaturan->catatan_rilis ?? 'Belum ada catatan pembaruan.')) }}
                            </div>
                            <button type="button" @click="openUpdateModal = false"
                                class="w-full h-10 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold cursor-pointer">
                                Tutup
                            </button>
                        </div>
                    </div>
                </template>
            </div>
            <p class="text-[13px] text-sky-100/90 font-semibold mb-2">Sistem Administrasi Kinerja Terintegrasi</p>

            <p class="text-xs text-sky-100/90 mb-0.5">
                {{ $pengaturan->nama_dinas ?? ($pengaturan->nama_instansi ?? 'Disparpora Kabupaten Sijunjung') }}</p>
            @php
                $jam = now('Asia/Jakarta')->hour;
                $sapaan = match (true) {
                    $jam >= 4 && $jam < 11 => 'Selamat Pagi!',
                    $jam >= 11 && $jam < 15 => 'Selamat Siang!',
                    $jam >= 15 && $jam < 18 => 'Selamat Sore!',
                    default => 'Selamat Malam!',
                };
            @endphp
            <h1 class="text-xl font-black tracking-tight">{{ $sapaan }}</h1>

            <!-- Live Clock Box -->
            <div class="mt-4 px-5 py-2.5 rounded-2xl bg-white/10 border border-white/20 backdrop-blur-md">
                <div class="flex items-baseline justify-center gap-1 font-black tracking-tight">
                    <span class="text-3xl" x-text="jam"></span>
                    <span class="text-sm text-sky-200" x-text="':' + detik"></span>
                    <span class="text-[13px] font-bold text-sky-300 ml-1">WIB</span>
                </div>
                <div class="text-[13px] text-sky-100/90 font-medium mt-0.5" x-text="tanggal"></div>
            </div>
        </div>
    </div>

    <!-- Bottom Content: Hari Besar Card / Random Illustration + Login Button -->
    <div class="flex-1 px-5 pt-3 pb-4 flex flex-col justify-between max-w-md mx-auto w-full min-h-0">
        @if (($hariLiburHariIni ?? null) || ($hariLiburTerdekat ?? null))
            @php
                $holidayItem = $hariLiburHariIni ?? null ?: $hariLiburTerdekat ?? null;
            @endphp
            <div
                class="rounded-3xl bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 p-4 shadow-sm text-center">
                <div
                    class="rounded-2xl bg-sky-50/80 dark:bg-sky-500/10 border border-sky-100 dark:border-sky-500/20 py-5 px-4 mb-4">
                    <div
                        class="mx-auto w-14 h-14 rounded-full bg-sky-600 text-white flex items-center justify-center text-xl shadow-md mb-2.5">
                        <i class="fa-solid fa-calendar-day"></i>
                    </div>
                    <div class="text-xs font-semibold text-slate-600 dark:text-zinc-300" x-text="tanggal"></div>
                </div>

                <span
                    class="inline-block px-3 py-1 rounded-full bg-sky-50 dark:bg-sky-500/15 border border-sky-200 dark:border-sky-500/30 text-sky-700 dark:text-sky-300 text-xs font-extrabold uppercase tracking-wider">
                    {{ \Carbon\Carbon::parse($holidayItem->tanggal)->translatedFormat('l, d F Y') }}
                </span>
                <h2 class="text-base font-black text-slate-900 dark:text-white mt-2">{{ $holidayItem->nama }}</h2>
            </div>
        @else
            @php
                $randomImg = asset('images/login-bg/' . rand(1, 3) . '.png');
            @endphp
            <div class="flex-1 flex items-center justify-center min-h-0 py-2 overflow-hidden">
                <img src="{{ $randomImg }}" alt="Ilustrasi Sijunjung" style="max-height: 155px; width: auto;"
                    class="object-contain rounded-2xl">
            </div>
        @endif

        <div class="shrink-0 pt-2">
            <div class="flex items-center gap-2.5">
                <button type="button" @click="loginSheet = true"
                    class="flex-1 py-3.5 px-5 rounded-2xl bg-[#0284C7] hover:bg-[#0369A1] text-white font-bold text-sm shadow-lg shadow-sky-600/25 active:scale-[0.98] transition cursor-pointer">
                    Login
                </button>
                <button type="button" x-show="isCapacitor" x-cloak @click="biometricLogin()" title="Masuk dengan Sidik Jari"
                    aria-label="Masuk dengan Sidik Jari"
                    class="w-[52px] h-[48px] rounded-2xl bg-sky-50 dark:bg-zinc-800 hover:bg-sky-100 dark:hover:bg-zinc-700 border border-sky-200 dark:border-zinc-700 text-[#0284C7] dark:text-sky-400 flex items-center justify-center shadow-sm active:scale-[0.96] transition cursor-pointer shrink-0">
                    <i class="fa-solid fa-fingerprint text-xl"></i>
                </button>
            </div>
            <p class="text-[11px] text-center text-slate-400 dark:text-zinc-500 mt-2.5">
                Gunakan akun kedinasan atau sidik jari perangkat
            </p>
        </div>
    </div>

    <!-- Bottom Sheet Login Modal -->
    <div x-show="loginSheet" x-cloak x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-950/60 backdrop-blur-xs">
        <div @click.outside="loginSheet = false" x-show="loginSheet"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="translate-y-full sm:translate-y-4 sm:scale-95 opacity-0"
            x-transition:enter-end="translate-y-0 sm:scale-100 opacity-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="translate-y-0 sm:scale-100 opacity-100"
            x-transition:leave-end="translate-y-full sm:translate-y-4 sm:scale-95 opacity-0"
            class="w-full max-w-md bg-white dark:bg-zinc-900 rounded-t-[28px] sm:rounded-3xl p-6 shadow-2xl">
            <div class="w-10 h-1 bg-slate-200 dark:bg-zinc-700 rounded-full mx-auto mb-4 sm:hidden"></div>

            <div class="flex items-center gap-3 mb-4">
                <img src="{{ asset('images/logo-kabupaten.png') }}" alt="Logo" width="36" height="36"
                    style="width:36px;height:36px"
                    class="w-9 h-9 rounded-xl object-contain bg-slate-100 dark:bg-zinc-800 p-1">
                <div>
                    <h3 class="text-base font-extrabold text-slate-900 dark:text-white leading-tight">Masuk ke Akun
                        Pegawai</h3>
                    <p class="text-xs text-slate-500 dark:text-zinc-400">Gunakan email kedinasan atau akun Google</p>
                </div>
            </div>

            @if (session('notify'))
                @php
                    $notify = session('notify');
                    $isWarning = ($notify['type'] ?? 'error') === 'warning';
                @endphp
                <div
                    class="mb-3 p-3 rounded-xl border text-xs {{ $isWarning ? 'bg-amber-50 border-amber-200 text-amber-800' : 'bg-rose-50 border-rose-200 text-rose-800' }}">
                    <div class="font-bold">{{ $notify['title'] ?? 'Peringatan Login' }}</div>
                    <p class="text-[13px]">{{ $notify['message'] ?? '' }}</p>
                </div>
            @endif

            <form wire:submit="login" @submit="saveBioCreds($event)" class="space-y-3.5">
                <div>
                    <div class="relative">
                        <i
                            class="fa-regular fa-envelope absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                        <input type="email" wire:model="email" placeholder="Email / Username" required
                            class="w-full h-11 pl-10 pr-3.5 rounded-xl bg-slate-100 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 text-sm text-slate-900 dark:text-white focus:bg-white dark:focus:bg-zinc-900 focus:border-sky-500 outline-none">
                    </div>
                    @error('email')
                        <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <div class="relative">
                        <i
                            class="fa-solid fa-lock absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                        <input :type="showPassword ? 'text' : 'password'" wire:model="password"
                            placeholder="Kata Sandi" required
                            class="w-full h-11 pl-10 pr-10 rounded-xl bg-slate-100 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 text-sm text-slate-900 dark:text-white focus:bg-white dark:focus:bg-zinc-900 focus:border-sky-500 outline-none">
                        <button type="button" @click="showPassword = !showPassword"
                            class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 cursor-pointer">
                            <i class="fa-regular" :class="showPassword ? 'fa-eye-slash' : 'fa-eye'"></i>
                        </button>
                    </div>
                    @error('password')
                        <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <label class="flex items-center gap-2 text-xs text-slate-600 dark:text-zinc-300 cursor-pointer">
                    <input type="checkbox" wire:model="remember"
                        class="rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                    <span>Ingat email &amp; kata sandi</span>
                </label>

                <button type="submit" wire:loading.attr="disabled"
                    class="w-full py-3 rounded-xl bg-[#0284C7] hover:bg-[#0369A1] text-white font-bold text-sm shadow-md cursor-pointer">
                    <span wire:loading.remove wire:target="login">Masuk Sekarang</span>
                    <span wire:loading wire:target="login">Memproses...</span>
                </button>
            </form>

            @if (Route::has('auth.google'))
                <div class="my-3 flex items-center gap-2 text-xs font-bold text-slate-400 uppercase">
                    <span class="flex-1 h-px bg-slate-200 dark:bg-zinc-800"></span>
                    <span>ATAU</span>
                    <span class="flex-1 h-px bg-slate-200 dark:bg-zinc-800"></span>
                </div>
                <a href="{{ route('auth.google', ['from' => 'mobile']) }}"
                    @click="if (window.SaktiNative) { $event.preventDefault(); window.SaktiNative.postMessage('google_login'); }"
                    class="w-full py-2.5 px-4 rounded-xl border border-slate-200 dark:border-zinc-700 bg-white dark:bg-zinc-800 text-slate-700 dark:text-zinc-200 text-xs font-bold flex items-center justify-center gap-2.5 shadow-xs hover:bg-slate-50 transition">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                        <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z"/>
                        <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24Z"/>
                        <path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14Z"/>
                        <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96Z"/>
                    </svg>
                    <span>Masuk dengan Akun Google</span>
                </a>
            @endif
            <div x-data="{
                showBio: !!window.SaktiNative && (window.__saktiPerms?.biometricEnrolled === true) && (window.__saktiPerms?.biometricEnabled !== false) && (window.__saktiPerms?.biometricSupported !== false)
            }"
                @sakti-device-permissions.window="showBio = !!window.SaktiNative && ($event.detail?.biometricEnrolled === true) && ($event.detail?.biometricEnabled !== false) && ($event.detail?.biometricSupported !== false)"
                x-show="showBio" x-cloak class="mt-2.5">
                <button type="button" @click="window.SaktiNative?.postMessage('biometric_login')"
                    class="w-full py-2.5 px-4 rounded-xl border border-sky-200 dark:border-sky-800 bg-sky-50 dark:bg-sky-900/30 text-sky-700 dark:text-sky-300 text-xs font-bold flex items-center justify-center gap-2 cursor-pointer active:scale-[0.99] transition">
                    <i class="fa-solid fa-fingerprint text-sm"></i>
                    <span>Masuk dengan Sidik Jari</span>
                </button>
            </div>
        </div>
    </div>
    @include('livewire.mobile.auth.partials.onboarding-checklist')
</div>
