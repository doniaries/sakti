<div x-data="{
    show: localStorage.getItem('sakti_onboarding_done') !== '1',
    gpsOk: false,
    notifOk: false,
    camOk: false,
    statusMsg: '',
    bioOn: localStorage.getItem('sakti_bio_enabled') !== '0',
    isCap: !!(window.Capacitor && window.Capacitor.isNativePlatform && window.Capacitor.isNativePlatform()),
    isNative: !!window.SaktiNative,
    bioSupported: window.__saktiPerms?.biometricSupported !== false,
    async init() {
        window.addEventListener('sakti-device-permissions', (e) => {
            this.isNative = !!window.SaktiNative;
            this.applyNativePerms(e.detail);
        });
        if (!this.show) return;
        if (window.__saktiPerms) {
            this.applyNativePerms(window.__saktiPerms);
        }
        await this.refreshPermissions();
        if (this.gpsOk && this.notifOk && this.camOk) {
            localStorage.setItem('sakti_onboarding_done', '1');
            this.show = false;
        }
    },
    applyNativePerms(perms) {
        if (!perms) return;
        this.gpsOk = !!perms.location;
        this.notifOk = !!perms.notification;
        this.camOk = !!perms.camera;
        this.bioSupported = perms.biometricSupported !== false;
        if (typeof perms.biometricEnabled === 'boolean') {
            this.bioOn = perms.biometricEnabled;
        }
        if (this.gpsOk && this.notifOk && this.camOk) {
            this.statusMsg = '';
            localStorage.setItem('sakti_onboarding_done', '1');
            this.show = false;
        }
    },
    async refreshPermissions() {
        if (window.SaktiNative && window.__saktiPerms) {
            this.applyNativePerms(window.__saktiPerms);
            return;
        }
        if (window.Capacitor?.Plugins?.Geolocation?.checkPermissions) {
            try {
                const g = await window.Capacitor.Plugins.Geolocation.checkPermissions();
                this.gpsOk = g?.location === 'granted' || g?.coarseLocation === 'granted';
            } catch (e) {}
        } else if (navigator.permissions?.query) {
            try {
                const g = await navigator.permissions.query({ name: 'geolocation' });
                this.gpsOk = g.state === 'granted';
                g.onchange = () => { this.gpsOk = g.state === 'granted'; };
            } catch (e) {}
        }
        if (window.Capacitor?.Plugins?.Camera?.checkPermissions) {
            try {
                const c = await window.Capacitor.Plugins.Camera.checkPermissions();
                this.camOk = c?.camera === 'granted';
            } catch (e) {}
        } else if (navigator.permissions?.query) {
            try {
                const c = await navigator.permissions.query({ name: 'camera' });
                this.camOk = c.state === 'granted';
                c.onchange = () => { this.camOk = c.state === 'granted'; };
            } catch (e) {}
        }
        if (window.Capacitor?.Plugins?.PushNotifications?.checkPermissions) {
            try {
                const res = await window.Capacitor.Plugins.PushNotifications.checkPermissions();
                this.notifOk = res?.receive === 'granted';
            } catch (e) {}
        } else if ('Notification' in window) {
            this.notifOk = Notification.permission === 'granted';
        }
    },
    async allowGps() {
        this.statusMsg = '';
        if (window.SaktiNative) {
            window.SaktiNative.postMessage('request_location');
            return;
        }
        if (window.Capacitor?.Plugins?.Geolocation?.requestPermissions) {
            try {
                const res = await window.Capacitor.Plugins.Geolocation.requestPermissions();
                this.gpsOk = res?.location === 'granted' || res?.coarseLocation === 'granted';
                if (!this.gpsOk) this.statusMsg = 'Izin lokasi ditolak. Aktifkan di Pengaturan aplikasi.';
                return;
            } catch (e) {}
        }
        if (!navigator.geolocation) {
            this.statusMsg = 'Browser/perangkat tidak mendukung akses GPS.';
            return;
        }
        navigator.geolocation.getCurrentPosition(
            () => { this.gpsOk = true; },
            async (err) => {
                if (navigator.permissions?.query) {
                    try {
                        const g = await navigator.permissions.query({ name: 'geolocation' });
                        this.gpsOk = g.state === 'granted';
                        if (this.gpsOk) return;
                    } catch (e) {}
                }
                this.gpsOk = false;
                this.statusMsg = err?.code === 1 ?
                    'Izin lokasi ditolak. Aktifkan izin lokasi di pengaturan browser/HP.' :
                    'Gagal membaca GPS. Pastikan GPS aktif dan koneksi HTTPS.';
            }, { enableHighAccuracy: true, timeout: 8000, maximumAge: 0 }
        );
    },
    async allowNotif() {
        this.statusMsg = '';
        if (window.SaktiNative) {
            window.SaktiNative.postMessage('request_notification');
            return;
        }
        if (window.Capacitor?.Plugins?.PushNotifications) {
            try {
                const res = await window.Capacitor.Plugins.PushNotifications.requestPermissions();
                this.notifOk = res?.receive === 'granted';
                if (!this.notifOk) this.statusMsg = 'Izin notifikasi ditolak.';
                return;
            } catch (e) {}
        }
        if ('Notification' in window) {
            try {
                const p = await Notification.requestPermission();
                this.notifOk = p === 'granted';
                if (!this.notifOk) this.statusMsg = 'Izin notifikasi ditolak oleh browser.';
            } catch (e) {
                this.statusMsg = 'Gagal meminta izin notifikasi.';
            }
        } else {
            this.statusMsg = 'Browser ini tidak mendukung notifikasi web.';
        }
    },
    async allowCam() {
        this.statusMsg = '';
        if (window.SaktiNative) {
            window.SaktiNative.postMessage('request_camera');
            return;
        }
        if (window.Capacitor?.Plugins?.Camera?.requestPermissions) {
            try {
                const res = await window.Capacitor.Plugins.Camera.requestPermissions({ permissions: ['camera'] });
                this.camOk = res?.camera === 'granted';
                if (!this.camOk) this.statusMsg = 'Izin kamera ditolak. Aktifkan di Pengaturan aplikasi.';
                return;
            } catch (e) {}
        }
        if (navigator.mediaDevices?.getUserMedia) {
            try {
                const s = await navigator.mediaDevices.getUserMedia({ video: true });
                s.getTracks().forEach(t => t.stop());
                this.camOk = true;
            } catch (e) {
                this.statusMsg = 'Izin kamera ditolak atau kamera tidak tersedia.';
            }
        } else {
            this.statusMsg = 'Akses kamera memerlukan koneksi HTTPS.';
        }
    },
    allowAll() {
        this.statusMsg = '';
        if (window.SaktiNative) {
            window.SaktiNative.postMessage('request_all_permissions');
            return;
        }
        this.allowGps();
        this.allowNotif();
        this.allowCam();
    },
    toggleBio() {
        this.bioOn = !this.bioOn;
        localStorage.setItem('sakti_bio_enabled', this.bioOn ? '1' : '0');
        if (window.SaktiNative) {
            window.SaktiNative.postMessage(JSON.stringify({ action: 'set_biometric', enabled: this.bioOn }));
        }
    },
    finish() {
        localStorage.setItem('sakti_onboarding_done', '1');
        this.show = false;
    }
}" x-show="show" x-cloak
    class="fixed inset-0 z-[120] flex items-end sm:items-center justify-center bg-slate-950/75 backdrop-blur-xs p-0 sm:p-4">
    <div class="w-full max-w-md bg-white dark:bg-[#132338] rounded-t-[28px] sm:rounded-3xl px-5 pt-3 pb-5 shadow-2xl space-y-4">
        <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto sm:hidden"></div>
        <div>
            <span
                class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-sky-100 dark:bg-sky-900/40 text-sky-700 dark:text-sky-300 text-[11px] font-bold mb-1.5">
                <span class="material-symbols-rounded text-[14px]">verified_user</span>
                <span>Izin Aplikasi Android</span>
            </span>
            <h2 class="text-base font-extrabold text-slate-900 dark:text-white">Aktifkan Izin Perangkat</h2>
            <p x-show="statusMsg" x-cloak x-text="statusMsg"
                class="mt-2 px-3 py-2 rounded-xl bg-amber-50 dark:bg-amber-500/15 border border-amber-200 dark:border-amber-500/30 text-[11px] font-semibold text-amber-800 dark:text-amber-200">
            </p>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                Agar presensi, notifikasi, dan kamera berjalan lancar sebelum Anda masuk.
            </p>
        </div>

        <div class="space-y-2.5">
            <div
                class="p-3 rounded-2xl bg-slate-50 dark:bg-zinc-800/70 border border-slate-100 dark:border-zinc-700 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-full bg-sky-100 dark:bg-sky-900/40 text-sky-600 dark:text-sky-300 flex items-center justify-center shrink-0">
                        <span class="material-symbols-rounded text-[20px]">location_on</span>
                    </div>
                    <div class="min-w-0">
                        <div class="text-xs font-bold text-slate-800 dark:text-white">Lokasi / GPS <span
                                class="text-rose-500">*</span></div>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Membaca titik koordinat presensi.</p>
                    </div>
                </div>
                <span x-show="gpsOk"
                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-emerald-100 dark:bg-emerald-900/40 text-emerald-700 dark:text-emerald-300 text-[11px] font-bold shrink-0">
                    <span class="material-symbols-rounded text-[14px]">check_circle</span>
                    <span>Aktif</span>
                </span>
                <button type="button" x-show="!gpsOk" @click="allowGps()"
                    class="px-3.5 py-1.5 rounded-full bg-sky-600 active:scale-95 text-white text-[11px] font-bold shrink-0 cursor-pointer transition">Izinkan</button>
            </div>

            <div
                class="p-3 rounded-2xl bg-slate-50 dark:bg-zinc-800/70 border border-slate-100 dark:border-zinc-700 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-full bg-amber-100 dark:bg-amber-900/40 text-amber-600 dark:text-amber-300 flex items-center justify-center shrink-0">
                        <span class="material-symbols-rounded text-[20px]">notifications_active</span>
                    </div>
                    <div class="min-w-0">
                        <div class="text-xs font-bold text-slate-800 dark:text-white">Notifikasi</div>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Pengingat absen &amp; info persetujuan.</p>
                    </div>
                </div>
                <span x-show="notifOk"
                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-emerald-100 dark:bg-emerald-900/40 text-emerald-700 dark:text-emerald-300 text-[11px] font-bold shrink-0">
                    <span class="material-symbols-rounded text-[14px]">check_circle</span>
                    <span>Aktif</span>
                </span>
                <button type="button" x-show="!notifOk" @click="allowNotif()"
                    class="px-3.5 py-1.5 rounded-full bg-sky-600 active:scale-95 text-white text-[11px] font-bold shrink-0 cursor-pointer transition">Izinkan</button>
            </div>

            <div
                class="p-3 rounded-2xl bg-slate-50 dark:bg-zinc-800/70 border border-slate-100 dark:border-zinc-700 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-full bg-violet-100 dark:bg-violet-900/40 text-violet-600 dark:text-violet-300 flex items-center justify-center shrink-0">
                        <span class="material-symbols-rounded text-[20px]">photo_camera</span>
                    </div>
                    <div class="min-w-0">
                        <div class="text-xs font-bold text-slate-800 dark:text-white">Kamera</div>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Swafoto kehadiran &amp; lampiran LHK.</p>
                    </div>
                </div>
                <span x-show="camOk"
                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-emerald-100 dark:bg-emerald-900/40 text-emerald-700 dark:text-emerald-300 text-[11px] font-bold shrink-0">
                    <span class="material-symbols-rounded text-[14px]">check_circle</span>
                    <span>Aktif</span>
                </span>
                <button type="button" x-show="!camOk" @click="allowCam()"
                    class="px-3.5 py-1.5 rounded-full bg-sky-600 active:scale-95 text-white text-[11px] font-bold shrink-0 cursor-pointer transition">Izinkan</button>
            </div>

            <div x-show="isCap || (isNative && bioSupported)" x-cloak
                class="p-3 rounded-2xl bg-slate-50 dark:bg-zinc-800/70 border border-slate-100 dark:border-zinc-700 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-full bg-emerald-100 dark:bg-emerald-900/40 text-emerald-600 dark:text-emerald-300 flex items-center justify-center shrink-0">
                        <span class="material-symbols-rounded text-[20px]">fingerprint</span>
                    </div>
                    <div class="min-w-0">
                        <div class="text-xs font-bold text-slate-800 dark:text-white">Login Sidik Jari</div>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Masuk lebih cepat tanpa ketik password.</p>
                    </div>
                </div>
                <button type="button" @click="toggleBio()"
                    :class="bioOn ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-zinc-600'"
                    class="relative inline-flex h-6 w-11 shrink-0 rounded-full transition-colors cursor-pointer">
                    <span :class="bioOn ? 'translate-x-5' : 'translate-x-0.5'"
                        class="inline-block h-5 w-5 translate-y-0.5 transform rounded-full bg-white shadow transition-transform"></span>
                </button>
            </div>
        </div>

        <div class="space-y-2">
            <button type="button" x-show="isNative && (!gpsOk || !notifOk || !camOk)" x-cloak @click="allowAll()"
                class="w-full py-2.5 rounded-full bg-sky-600 hover:bg-sky-500 active:scale-[0.99] text-white text-xs font-extrabold shadow-sm cursor-pointer transition">
                Izinkan Semua Sekaligus
            </button>
            <button type="button" @click="finish()"
                class="w-full py-3 rounded-full bg-emerald-600 hover:bg-emerald-500 active:scale-[0.99] text-white text-xs font-extrabold shadow-md cursor-pointer transition">
                Lanjut ke Login
            </button>
        </div>
    </div>
</div>
