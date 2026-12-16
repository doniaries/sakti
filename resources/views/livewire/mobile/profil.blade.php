@php
    $appCfg = \App\Models\PengaturanAplikasi::getPengaturan();
    $heroNik = $user->nik
        ? (str_contains(strtoupper((string) $user->nik), 'E')
            ? number_format((float) $user->nik, 0, '', '')
            : $user->nik)
        : '-';
    $heroKk = $user->no_kk
        ? (str_contains(strtoupper((string) $user->no_kk), 'E')
            ? number_format((float) $user->no_kk, 0, '', '')
            : $user->no_kk)
        : '-';
@endphp
<div class="p-5 pb-28" x-data="{ confirmLogout: false }">
    @include('livewire.mobile.profil.partials.hero')

    <!-- Menu Grid Card Profil (ala MyASN) atau Tombol Kembali -->
    @if (!$isEditing)
        @if ($activeTab === 'menu')
            <div class="grid grid-cols-3 gap-2.5 mb-5">
                @foreach ([
        ['key' => 'utama', 'label' => 'Data Utama', 'desc' => 'Biodata & Kontak', 'icon' => 'fa-user', 'color' => 'bg-sky-50 text-sky-600 border-sky-100'],
        ['key' => 'administrasi', 'label' => 'Administrasi', 'desc' => 'NPWP, BPJS, NIK', 'icon' => 'fa-id-card', 'color' => 'bg-indigo-50 text-indigo-600 border-indigo-100'],
        ['key' => 'golongan', 'label' => 'Pangkat & Gol.', 'desc' => 'Riwayat Kepangkatan', 'icon' => 'fa-shield-halved', 'color' => 'bg-emerald-50 text-emerald-600 border-emerald-100'],
        ['key' => 'jabatan', 'label' => 'Riwayat Jabatan', 'desc' => 'Jabatan & Unit Kerja', 'icon' => 'fa-briefcase', 'color' => 'bg-amber-50 text-amber-600 border-amber-100'],
        ['key' => 'pendidikan', 'label' => 'Pendidikan', 'desc' => 'Riwayat Ijazah', 'icon' => 'fa-graduation-cap', 'color' => 'bg-violet-50 text-violet-600 border-violet-100'],
        ['key' => 'keluarga', 'label' => 'Data Kependudukan', 'desc' => 'NIK, KK & Keluarga', 'icon' => 'fa-people-roof', 'color' => 'bg-rose-50 text-rose-600 border-rose-100'],
    ] as $card)
                    <button type="button" wire:click="setTab('{{ $card['key'] }}')"
                        class="bg-white rounded-2xl p-3 border border-slate-100 shadow-xs hover:-translate-y-0.5 hover:shadow-md hover:border-sky-300 active:scale-[0.98] transition-all duration-150 text-left flex flex-col items-start gap-2 cursor-pointer min-w-0 overflow-hidden">
                        <div
                            class="w-10 h-10 rounded-xl {{ $card['color'] }} border flex items-center justify-center text-base">
                            <i class="fa-solid {{ $card['icon'] }}"></i>
                        </div>
                        <div>
                            <div class="text-xs font-extrabold text-slate-800 leading-tight">{{ $card['label'] }}
                            </div>
                            <div class="text-xs text-slate-400 mt-0.5">{{ $card['desc'] }}</div>
                        </div>
                    </button>
                @endforeach
                @if (auth()->user()
                        ?->hasAnyRole(['super_admin', 'admin']) || auth()->user()?->can('ViewAny:Role'))
                    <div x-data="{
                        pengaturanOpen: false,
                        appSettingsOpen: false,
                        isDark: document.documentElement.classList.contains('dark'),
                        notifOk: !('Notification' in window) || Notification.permission === 'granted',
                        gpsOk: false,
                        async checkGps() {
                            if (!('geolocation' in navigator)) { this.gpsOk = true; return; }
                            if (navigator.permissions && navigator.permissions.query) {
                                try {
                                    const g = await navigator.permissions.query({ name: 'geolocation' });
                                    this.gpsOk = g.state === 'granted';
                                } catch (e) {}
                            }
                        },
                        requestGps() {
                            if ('geolocation' in navigator) {
                                navigator.geolocation.getCurrentPosition(() => this.checkGps(), () => this.checkGps(), { enableHighAccuracy: true, timeout: 10000 });
                            }
                        },
                        toggleTheme() {
                            if (window.toggleMobileTheme) {
                                window.toggleMobileTheme();
                                this.isDark = document.documentElement.classList.contains('dark');
                            }
                        },
                        async requestNotif() {
                            if ('Notification' in window) {
                                try {
                                    const p = await Notification.requestPermission();
                                    this.notifOk = p === 'granted';
                                } catch (e) {}
                            }
                        }
                    }" class="contents">

                        @if (auth()->user()
                                ?->hasAnyRole(['super_admin', 'superadmin', 'admin']))
                            <button type="button" wire:click="$set('showKelengkapanModal', true)"
                                class="col-span-3 bg-white rounded-2xl p-3.5 border border-slate-100 shadow-xs hover:shadow-md hover:border-sky-300 active:scale-[0.99] transition-all duration-150 text-left flex items-center justify-between gap-3 cursor-pointer">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div
                                        class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 border border-sky-100 flex items-center justify-center text-base shrink-0">
                                        <i class="fa-solid fa-clipboard-check"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="text-xs font-extrabold text-slate-800 leading-tight">Rekap
                                            Kelengkapan Pegawai</div>
                                        <div class="text-xs text-slate-400 mt-0.5 truncate">Cek data &amp; riwayat
                                            pendidikan (SD–PT)</div>
                                    </div>
                                </div>
                                <i class="fa-solid fa-chevron-right text-slate-300 text-xs shrink-0"></i>
                            </button>
                        @endif

                        <button type="button" wire:click="$set('showPasswordModal', true)"
                            class="col-span-3 w-full bg-white p-3.5 rounded-2xl border border-amber-200/80 shadow-md shadow-slate-900/5 hover:border-amber-400 active:scale-[0.99] transition-all flex items-center justify-between text-left cursor-pointer">
                            <div class="flex items-center space-x-3 min-w-0">
                                <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 border border-amber-100 flex items-center justify-center text-base shrink-0">
                                    <i class="fa-solid fa-key"></i>
                                </div>
                                <div class="min-w-0">
                                    <div class="text-xs font-extrabold text-slate-800 leading-tight">Ganti Password</div>
                                    <div class="text-xs text-slate-400 mt-0.5 truncate">Perbarui kata sandi akun Anda</div>
                                </div>
                            </div>
                            <i class="fa-solid fa-chevron-right text-slate-300 text-xs shrink-0"></i>
                        </button>

                        @if (\App\Livewire\Mobile\PengaturanNotifikasi::canAccess(auth()->user()))
                            <a href="{{ route('mobile.pengaturan-notifikasi') }}" wire:navigate
                                class="col-span-3 w-full bg-white p-3.5 rounded-2xl border border-slate-100 shadow-md shadow-slate-900/5 hover:border-sky-300 active:scale-[0.99] transition-all flex items-center justify-between text-left">
                                <div class="flex items-center space-x-3 min-w-0">
                                    <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 border border-indigo-100 flex items-center justify-center text-base shrink-0">
                                        <i class="fa-solid fa-bell"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="text-xs font-extrabold text-slate-800 leading-tight">Pengaturan Notifikasi</div>
                                        <div class="text-xs text-slate-400 mt-0.5 truncate">Atur semua notifikasi sistem</div>
                                    </div>
                                </div>
                                <i class="fa-solid fa-chevron-right text-slate-300 text-xs shrink-0"></i>
                            </a>
                        @endif

                        @if (auth()->user()?->hasAnyRole(['super_admin', 'superadmin']))
                            <button type="button" wire:click="tesKirimNotif"
                                class="col-span-3 w-full bg-sky-50/70 p-3.5 rounded-2xl border border-sky-200 shadow-md shadow-slate-900/5 hover:border-sky-400 active:scale-[0.99] transition-all flex items-center justify-between text-left cursor-pointer">
                                <div class="flex items-center space-x-3 min-w-0">
                                    <div class="w-10 h-10 rounded-xl bg-sky-100 text-sky-600 border border-sky-200 flex items-center justify-center text-base shrink-0">
                                        <i class="fa-solid fa-paper-plane"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="text-xs font-extrabold text-sky-900 leading-tight">Tes Kirim Notif (Superadmin)</div>
                                        <div class="text-xs text-sky-700/80 mt-0.5 truncate">Simulasikan suara, toast &amp; push notifikasi</div>
                                    </div>
                                </div>
                                <i class="fa-solid fa-bolt text-sky-500 text-xs shrink-0"></i>
                            </button>
                        @endif

                        @if (
                            $showKelengkapanModal &&
                                auth()->user()
                                    ?->hasAnyRole(['super_admin', 'superadmin', 'admin']))
                            <div
                                class="fixed inset-0 z-[90] flex items-end sm:items-center justify-center bg-slate-950/60 backdrop-blur-xs">
                                <div @click.outside="$wire.set('showKelengkapanModal', false)"
                                    class="w-full max-w-md bg-white dark:bg-zinc-900 rounded-t-[28px] sm:rounded-3xl p-5 shadow-2xl max-h-[88dvh] flex flex-col">
                                    <div
                                        class="w-10 h-1 bg-slate-200 dark:bg-zinc-700 rounded-full mx-auto mb-3 sm:hidden shrink-0">
                                    </div>
                                    <div
                                        class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-zinc-800 shrink-0">
                                        <div>
                                            <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Rekap
                                                Kelengkapan Pegawai</h3>
                                            <p class="text-xs text-slate-400">Menampilkan
                                                {{ $rekapKelengkapan->count() }} pegawai aktif</p>
                                        </div>
                                        <div class="flex items-center gap-1.5">
                                            <a href="{{ route('mobile.rekap-kelengkapan.pdf') }}" target="_blank"
                                                class="px-2.5 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-bold inline-flex items-center gap-1 transition">
                                                <i class="fa-solid fa-file-pdf"></i>
                                                <span>PDF</span>
                                            </a>
                                            <button type="button" wire:click="$set('showKelengkapanModal', false)"
                                                class="w-8 h-8 rounded-full bg-slate-100 dark:bg-zinc-800 text-slate-500 flex items-center justify-center cursor-pointer">
                                                <i class="fa-solid fa-xmark text-xs"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-1.5 py-2.5 shrink-0 flex-wrap">
                                        @foreach (['all' => 'Semua', 'belum' => 'Belum Lengkap', 'lengkap' => 'Lengkap'] as $fk => $fl)
                                            <button type="button"
                                                wire:click="$set('filterKelengkapan', '{{ $fk }}')"
                                                class="px-3 py-1.5 rounded-xl text-xs font-bold transition cursor-pointer {{ $filterKelengkapan === $fk ? 'bg-sky-600 text-white' : 'bg-slate-100 text-slate-600' }}">
                                                {{ $fl }} ({{ $kelengkapanCounts[$fk] ?? 0 }})
                                            </button>
                                        @endforeach
                                    </div>

                                    <div class="flex-1 overflow-y-auto space-y-2.5 pr-0.5">
                                        @forelse ($rekapKelengkapan as $item)
                                            <div
                                                class="p-3 rounded-2xl bg-slate-50 dark:bg-zinc-800/80 border border-slate-100 dark:border-zinc-700 space-y-2">
                                                <div class="flex items-start justify-between gap-2">
                                                    <div class="min-w-0">
                                                        <div
                                                            class="text-xs font-extrabold text-slate-800 dark:text-white truncate">
                                                            {{ $item['name'] }}</div>
                                                        <div class="text-[11px] text-slate-400">NIP:
                                                            {{ $item['nip'] }}</div>
                                                    </div>
                                                    <span
                                                        class="px-2 py-0.5 rounded-lg text-[11px] font-extrabold shrink-0 {{ $item['pct'] === 100 ? 'bg-emerald-100 text-emerald-700' : ($item['pct'] >= 50 ? 'bg-amber-100 text-amber-700' : 'bg-rose-100 text-rose-700') }}">
                                                        {{ $item['pct'] }}%
                                                    </span>
                                                </div>

                                                <div class="flex items-center gap-1.5 flex-wrap text-[10px] font-bold">
                                                    @foreach (['sd' => 'SD', 'sltp' => 'SLTP', 'slta' => 'SLTA', 'pt' => 'PT'] as $jKey => $jLabel)
                                                        <span
                                                            class="px-1.5 py-0.5 rounded-md {{ $item[$jKey] ? 'bg-sky-100 text-sky-700' : 'bg-slate-200/70 text-slate-400' }}">
                                                            {{ $jLabel }} {{ $item[$jKey] ? '✓' : '–' }}
                                                        </span>
                                                    @endforeach
                                                </div>

                                                @if (!empty($item['missing']))
                                                    <div class="text-[11px] text-rose-600 font-medium">
                                                        Belum: {{ implode(', ', $item['missing']) }}
                                                    </div>
                                                @endif
                                            </div>
                                        @empty
                                            <div class="py-8 text-center text-xs text-slate-400">Tidak ada data pegawai
                                                pada filter ini.</div>
                                        @endforelse
                                    </div>
                                </div>
                            </div>
                        @endif

    <div class="col-span-full shrink-0 w-full space-y-3" style="width: 100%; grid-column: 1 / -1; flex: 0 0 100%;">
        @include('livewire.mobile.profil.modals.menu-pengaturan')

        <a href="{{ route('panduan') }}" target="_blank"
        class="col-span-full w-full flex items-center justify-between p-3.5 rounded-2xl bg-sky-50 dark:bg-sky-900/20 border border-sky-200/80 dark:border-sky-800/60 text-sky-800 dark:text-sky-200 hover:bg-sky-100/70 transition">
        <div class="flex items-center gap-3">
            <span class="w-9 h-9 rounded-xl bg-sky-600 text-white flex items-center justify-center shrink-0">
                <i class="fa-solid fa-book-open text-sm"></i>
            </span>
            <div>
                <div class="text-xs font-extrabold">Panduan Pengguna SAKTI</div>
                <div class="text-[11px] text-sky-600 dark:text-sky-400">Urutan lengkap login, absen, cuti &amp; LHK</div>
            </div>
        </div>
        <i class="fa-solid fa-chevron-right text-xs text-sky-500"></i>
    </a>
    </div>

    @if ($showPasswordModal)
        <div class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4">
            <div class="w-full sm:max-w-md bg-white dark:bg-zinc-900 rounded-t-3xl sm:rounded-3xl p-5 space-y-4 shadow-2xl border border-slate-200 dark:border-zinc-800">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Ganti Password</h3>
                    <button type="button" wire:click="$set('showPasswordModal', false)" class="w-8 h-8 rounded-full bg-slate-100 dark:bg-zinc-800 text-slate-500 flex items-center justify-center cursor-pointer">&times;</button>
                </div>
                <form wire:submit="ubahPassword" class="space-y-3" x-data="{ showNew: false, showConfirm: false }">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1">Password Baru (min. 6 karakter)</label>
                        <div class="relative">
                            <input :type="showNew ? 'text' : 'password'" wire:model="password_baru" required
                                class="w-full h-10 pl-3 pr-10 rounded-xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 text-sm">
                            <button type="button" @click="showNew = !showNew"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer">
                                <i class="fa-solid text-xs" :class="showNew ? 'fa-eye-slash' : 'fa-eye'"></i>
                            </button>
                        </div>
                        @error('password_baru') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-zinc-300 mb-1">Ulangi Konfirmasi Password Baru</label>
                        <div class="relative">
                            <input :type="showConfirm ? 'text' : 'password'" wire:model="password_baru_confirmation" required
                                class="w-full h-10 pl-3 pr-10 rounded-xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 text-sm">
                            <button type="button" @click="showConfirm = !showConfirm"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer">
                                <i class="fa-solid text-xs" :class="showConfirm ? 'fa-eye-slash' : 'fa-eye'"></i>
                            </button>
                        </div>
                    </div>
                    <div class="flex gap-2 pt-2">
                        <button type="button" wire:click="$set('showPasswordModal', false)"
                            class="flex-1 py-2.5 rounded-xl bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-300 text-xs font-bold cursor-pointer">Batal</button>
                        <button type="submit"
                            class="flex-1 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold cursor-pointer">Simpan Password</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
                        @include('livewire.mobile.profil.modals.pengaturan-aplikasi')
                        <div x-show="appSettingsOpen" x-cloak x-transition:enter="transition ease-out duration-200"
                            x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                            x-transition:leave="transition ease-in duration-150"
                            x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                            class="fixed inset-0 z-[80] flex items-end sm:items-center justify-center bg-slate-950/60 backdrop-blur-xs">
                            <div @click.outside="appSettingsOpen = false" x-show="appSettingsOpen"
                                x-transition:enter="transition ease-out duration-200"
                                x-transition:enter-start="translate-y-full sm:translate-y-4 sm:scale-95 opacity-0"
                                x-transition:enter-end="translate-y-0 sm:scale-100 opacity-100"
                                x-transition:leave="transition ease-in duration-150"
                                x-transition:leave-start="translate-y-0 sm:scale-100 opacity-100"
                                x-transition:leave-end="translate-y-full sm:translate-y-4 sm:scale-95 opacity-0"
                                class="w-full max-w-md max-h-[85dvh] overflow-y-auto bg-white rounded-t-[28px] sm:rounded-3xl p-5 shadow-2xl space-y-3">
                                <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                                    <div class="flex items-center gap-2">
                                        <button type="button" @click.stop="appSettingsOpen = false; $dispatch('open-pengaturan-menu')"
                                            title="Kembali ke Menu Pengaturan"
                                            class="w-7 h-7 rounded-full bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300 flex items-center justify-center cursor-pointer">
                                            <i class="fa-solid fa-arrow-left text-xs"></i>
                                        </button>
                                        <h3 class="text-sm font-extrabold text-slate-900">Pengaturan Aplikasi</h3>
                                    </div>
                                    <button type="button" @click="appSettingsOpen = false"
                                        class="w-7 h-7 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center text-xs cursor-pointer">
                                        <i class="fa-solid fa-xmark"></i>
                                    </button>
                                </div>

                                <div class="p-3 rounded-xl bg-slate-50 flex items-center justify-between">
                                    <div>
                                        <div class="text-xs font-bold text-slate-800">Mode Tema</div>
                                        <div class="text-xs text-slate-400"
                                            x-text="isDark ? 'Mode Gelap aktif' : 'Mode Terang aktif'"></div>
                                    </div>
                                    <button type="button" @click="toggleTheme()"
                                        class="px-3 py-1.5 rounded-lg bg-sky-600 text-white text-xs font-bold cursor-pointer">
                                        <span x-text="isDark ? 'Ubah ke Terang' : 'Ubah ke Gelap'"></span>
                                    </button>
                                </div>

                                <div class="p-3 rounded-xl bg-slate-50 flex items-center justify-between">
                                    <div>
                                        <div class="text-xs font-bold text-slate-800">Izin Notifikasi Perangkat</div>
                                        <div class="text-xs"
                                            :class="notifOk ? 'text-emerald-600 font-bold' : 'text-amber-600 font-bold'"
                                            x-text="notifOk ? 'Sudah Diizinkan' : 'Belum Diizinkan'"></div>
                                    </div>
                                    <button type="button" x-show="!notifOk" @click="requestNotif()"
                                        class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-bold cursor-pointer">
                                        Izinkan
                                    </button>
                                </div>

                                <div
                                    class="p-3 rounded-xl bg-slate-50 dark:bg-zinc-800/80 flex items-center justify-between">
                                    <div>
                                        <div class="text-xs font-bold text-slate-800 dark:text-white">Izin GPS / Lokasi
                                            Perangkat</div>
                                        <div class="text-xs"
                                            :class="gpsOk ? 'text-emerald-600 font-bold' : 'text-amber-600 font-bold'"
                                            x-text="gpsOk ? 'Sudah Diizinkan' : 'Belum Diizinkan'"></div>
                                    </div>
                                    <button type="button" x-show="!gpsOk" @click="requestGps()"
                                        class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-bold cursor-pointer">
                                        Izinkan
                                    </button>
                                </div>

                                <div x-data="{
                                    camOk: false,
                                    async init() {
                                        const cam = window.Capacitor?.Plugins?.Camera;
                                        if (cam?.checkPermissions) {
                                            try {
                                                const res = await cam.checkPermissions();
                                                this.camOk = res?.camera === 'granted' && (res?.photos === 'granted' || res?.photos === 'limited' || !res?.photos);
                                            } catch (e) {}
                                        } else if (navigator.permissions?.query) {
                                            try {
                                                const p = await navigator.permissions.query({ name: 'camera' });
                                                this.camOk = p.state === 'granted';
                                            } catch (e) {}
                                        }
                                    },
                                    async requestCam() {
                                        const cam = window.Capacitor?.Plugins?.Camera;
                                        if (cam?.requestPermissions) {
                                            try {
                                                const res = await cam.requestPermissions({ permissions: ['camera', 'photos'] });
                                                this.camOk = res?.camera === 'granted';
                                            } catch (e) {}
                                        } else if (navigator.mediaDevices?.getUserMedia) {
                                            try {
                                                const s = await navigator.mediaDevices.getUserMedia({ video: true });
                                                s.getTracks().forEach(t => t.stop());
                                                this.camOk = true;
                                            } catch (e) {}
                                        }
                                    }
                                }"
                                    class="p-3 rounded-xl bg-slate-50 dark:bg-zinc-800/80 flex items-center justify-between">
                                    <div>
                                        <div class="text-xs font-bold text-slate-800 dark:text-white">Izin Kamera &amp;
                                            Galeri</div>
                                        <div class="text-xs"
                                            :class="camOk ? 'text-emerald-600 font-bold' : 'text-amber-600 font-bold'"
                                            x-text="camOk ? 'Sudah Diizinkan' : 'Belum Diizinkan'"></div>
                                    </div>
                                    <button type="button" x-show="!camOk" @click="requestCam()"
                                        class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-bold cursor-pointer">
                                        Izinkan
                                    </button>
                                </div>

                                <div x-data="{ bioOn: localStorage.getItem('sakti_bio_enabled') !== '0', isCap: !!(window.Capacitor && window.Capacitor.isNativePlatform && window.Capacitor.isNativePlatform()) }" x-show="isCap" x-cloak
                                    class="p-3 rounded-xl bg-slate-50 dark:bg-zinc-800/80 flex items-center justify-between">
                                    <div>
                                        <div class="text-xs font-bold text-slate-800 dark:text-white">Login Sidik Jari
                                            (Biometrik)</div>
                                        <div class="text-xs"
                                            :class="bioOn ? 'text-emerald-600 font-bold' : 'text-slate-400'"
                                            x-text="bioOn ? 'Aktif di perangkat ini' : 'Nonaktif'"></div>
                                    </div>
                                    <button type="button"
                                        @click="bioOn = !bioOn; localStorage.setItem('sakti_bio_enabled', bioOn ? '1' : '0');"
                                        :class="bioOn ? 'bg-emerald-600' : 'bg-slate-300 dark:bg-zinc-600'"
                                        class="relative inline-flex h-6 w-11 items-center rounded-full transition-colors cursor-pointer">
                                        <span :class="bioOn ? 'translate-x-6' : 'translate-x-1'"
                                            class="inline-block h-4 w-4 transform rounded-full bg-white transition-transform"></span>
                                    </button>
                                </div>

                                @if (auth()->user()
                                        ?->hasAnyRole(['super_admin', 'superadmin', 'admin']))
                                    <div
                                        class="p-3 rounded-xl bg-slate-50 dark:bg-zinc-800/80 flex items-center justify-between">
                                        <div>
                                            <div class="text-xs font-bold text-slate-800 dark:text-white">Pembatasan
                                                Device (Binding)</div>
                                            <div class="text-xs text-slate-400">Sinkron dengan Admin Filament</div>
                                        </div>
                                        <button type="button" wire:click="toggleDeviceBinding"
                                            class="relative inline-flex h-6 w-11 items-center rounded-full transition-colors cursor-pointer {{ $appCfg->device_binding_enabled ?? false ? 'bg-emerald-600' : 'bg-slate-300 dark:bg-zinc-600' }}">
                                            <span
                                                class="inline-block h-4 w-4 transform rounded-full bg-white transition-transform {{ $appCfg->device_binding_enabled ?? false ? 'translate-x-6' : 'translate-x-1' }}"></span>
                                        </button>
                                    </div>
                                @endif

                                <div
                                    class="p-3.5 rounded-xl bg-sky-50/70 dark:bg-zinc-800/90 border border-sky-100 dark:border-zinc-700 space-y-1 text-xs">
                                    <div class="font-extrabold text-slate-900 dark:text-white">
                                        {{ $appCfg->nama_aplikasi ?? 'SAKTI' }}</div>
                                    <div class="text-[13px] text-slate-600 dark:text-zinc-300">
                                        {{ $appCfg->sub_nama ?? 'Sistem Administrasi Kinerja Terintegrasi' }}</div>
                                    <div class="text-[13px] text-sky-700 dark:text-sky-400 font-bold pt-1">
                                        Versi: {{ $appCfg->versi_aplikasi ?? ($appCfg->app_version ?? '1.0.0') }}
                                    </div>
                                    @if (!empty($appCfg->update_notes ?? $appCfg->catatan_rilis))
                                        <div class="text-[13px] text-slate-500 dark:text-zinc-400 pt-0.5">
                                            {{ $appCfg->update_notes ?? $appCfg->catatan_rilis }}
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        @else
            <div class="flex items-center justify-between mb-3">
                <button type="button" wire:click="setTab('menu')"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white border border-slate-200 text-slate-700 text-xs font-bold shadow-2xs active:scale-95 transition cursor-pointer">
                    <i class="fa-solid fa-arrow-left text-[13px]"></i>
                    <span>Kembali ke Menu Profil</span>
                </button>
            </div>
        @endif
    @else
        <div class="mb-4 px-4 py-2.5 rounded-2xl text-xs font-bold bg-sky-600 text-white shadow-xs">
            <i
                class="fa-solid fa-pen-to-square mr-1.5"></i>{{ match ($activeTab) {
                    'administrasi' => 'Mode Edit Administrasi',
                    'golongan' => 'Mode Edit Pangkat / Golongan',
                    'jabatan' => 'Mode Edit Jabatan',
                    'pendidikan' => 'Mode Edit Pendidikan',
                    'keluarga' => 'Mode Edit Keluarga',
                    default => 'Mode Edit Data Utama',
                } }}
        </div>
    @endif

    @if (
        !$isEditing &&
            $activeTab !== 'menu' &&
            !in_array($activeTab, ['golongan', 'jabatan', 'pendidikan', 'peran', 'sistem']))
        <div class="flex justify-end mb-3">
            <button type="button" wire:click="toggleEdit(true)"
                class="px-3 py-1.5 rounded-xl bg-sky-50 hover:bg-sky-100 text-sky-600 text-xs font-bold flex items-center gap-1.5 border border-sky-200/70 transition active:scale-95 cursor-pointer">
                <i class="fa-solid fa-pen-to-square text-[13px]"></i>
                <span>{{ match ($activeTab) {
                    'administrasi' => 'Ubah Data Administrasi',
                    'golongan' => 'Ubah Pangkat / Golongan',
                    'jabatan' => 'Ubah Jabatan',
                    'pendidikan' => 'Ubah Pendidikan',
                    'keluarga' => 'Ubah Data Keluarga',
                    default => 'Ubah Data Utama',
                } }}</span>
            </button>
        </div>
    @endif

    <!-- FORM EDIT / VIEW -->
    @if ($isEditing)
        @include('livewire.mobile.profil.partials.form-edit')
    @else
        <!-- TAB 0: STATISTIK KEHADIRAN (8-CARD & NAVIGASI BULAN) -->
        @include('livewire.mobile.profil.tabs.statistik')
        @include('livewire.mobile.profil.tabs.utama')
        @include('livewire.mobile.profil.modals.pengaturan-peran')
        @include('livewire.mobile.profil.modals.pengaturan-instansi')
        @include('livewire.mobile.profil.modals.pengaturan-modul')
@if ($activeTab === 'administrasi')
    <div x-data="{
            copiedKey: null,
            copyText(key, val) {
                if (!val || val === '-') return;
                navigator.clipboard?.writeText(val);
                this.copiedKey = key;
                setTimeout(() => { if (this.copiedKey === key) this.copiedKey = null; }, 1800);
            }
        }"
        class="bg-white dark:bg-[#132338] rounded-3xl p-4 shadow-sm border border-slate-100 dark:border-slate-700/70 space-y-3">
        <h3 class="text-xs font-extrabold text-sky-700 dark:text-sky-400 uppercase tracking-wider">Administrasi &amp; Nomor</h3>
        @php
            $adminFields = [
                ['key' => 'nik', 'label' => 'NIK', 'val' => $heroNik, 'mono' => true, 'copy' => true, 'full' => true],
                ['key' => 'kk', 'label' => 'No. KK', 'val' => $heroKk, 'mono' => true, 'copy' => true, 'full' => true],
                ['key' => 'npwp', 'label' => 'NPWP', 'val' => $user->npwp ?: '-', 'mono' => true, 'copy' => true, 'full' => false],
                ['key' => 'tgl_npwp', 'label' => 'Tanggal NPWP', 'val' => $user->tanggal_npwp ? \Carbon\Carbon::parse($user->tanggal_npwp)->format('d/m/Y') : '-', 'mono' => false, 'copy' => false, 'full' => false],
                ['key' => 'bpjs', 'label' => 'No. BPJS', 'val' => $user->no_bpjs ?: '-', 'mono' => true, 'copy' => true, 'full' => false],
                ['key' => 'taspen', 'label' => 'Nomor Taspen', 'val' => $user->no_taspen ?: '-', 'mono' => true, 'copy' => true, 'full' => false],
            ];
        @endphp
        <div class="grid grid-cols-1 gap-2.5">
            @foreach ($adminFields as $f)
                <div class="p-3 rounded-2xl bg-slate-50 dark:bg-zinc-800/60 border border-slate-100 dark:border-zinc-700/70 flex items-center justify-between gap-2">
                    <div class="min-w-0 flex-1">
                        <div class="text-[11px] font-medium text-slate-400">{{ $f['label'] }}</div>
                        @if ($f['val'] === '-')
                            <span class="inline-block mt-1 px-2 py-0.5 rounded-md bg-amber-100/80 dark:bg-amber-900/30 text-amber-700 dark:text-amber-300 text-[11px] font-bold">Belum diisi</span>
                        @else
                            <div class="text-xs font-bold text-slate-800 dark:text-white mt-0.5 break-all {{ $f['mono'] ? 'font-mono' : '' }}">{{ $f['val'] }}</div>
                        @endif
                    </div>
                    @if ($f['copy'] && $f['val'] !== '-')
                        <button type="button" @click="copyText('{{ $f['key'] }}', @js($f['val']))"
                            class="shrink-0 px-2 py-1 rounded-lg bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 text-[10px] font-bold text-sky-600 dark:text-sky-400 cursor-pointer active:scale-95 transition">
                            <span x-text="copiedKey === '{{ $f['key'] }}' ? 'Tersalin!' : 'Salin'"></span>
                        </button>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
@endif

@include('livewire.mobile.profil.tabs.golongan')
@include('livewire.mobile.profil.tabs.jabatan')
@include('livewire.mobile.profil.tabs.pendidikan')
@include('livewire.mobile.profil.tabs.keluarga')

{{-- <p class="text-center text-xs text-slate-400 mt-6">SAKTI Mobile v1.0 &bull; Kabupaten Sijunjung</p> --}}

@include('livewire.mobile.profil.modals.impersonate-logout')
@if ($activeTab === 'menu')
            @php
                $appInfo = \App\Models\PengaturanAplikasi::getPengaturan();
            @endphp
            <div x-data="{ openUpdateModal: false }">
                <button type="button" @click="openUpdateModal = true"
                    class="w-full text-left mt-3 p-3.5 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-100 dark:border-zinc-800 shadow-xs space-y-1 text-xs hover:border-sky-200 dark:hover:border-sky-800 active:scale-[0.99] transition cursor-pointer">
                    <div class="flex items-center justify-between">
                        <span class="font-extrabold text-slate-800 dark:text-white flex items-center gap-1.5">
                            <span>{{ $appInfo->nama_aplikasi ?? 'SAKTI' }}</span>
                            <i class="fa-solid fa-circle-info text-sky-500 text-[13px]"></i>
                        </span>
                        <span
                            class="px-2 py-0.5 rounded-full bg-sky-50 dark:bg-sky-500/15 text-sky-700 dark:text-sky-300 text-xs font-bold">
                            {{ $appInfo->versi_aplikasi ?? ($appInfo->app_version ?? 'v1.0.0') }}
                        </span>
                    </div>
                    <p class="text-[13px] text-slate-400 dark:text-zinc-500">Ketuk untuk melihat catatan pembaruan
                        aplikasi</p>
                </button>

                <template x-teleport="body">
                    <div x-show="openUpdateModal" x-cloak @keydown.escape.window="openUpdateModal = false"
                        class="fixed inset-0 z-[100] bg-slate-900/65 backdrop-blur-xs flex items-center justify-center p-4"
                        @click.self="openUpdateModal = false">
                        <div
                            class="w-full max-w-sm rounded-3xl bg-white dark:bg-zinc-900 p-5 shadow-2xl border border-slate-100 dark:border-zinc-800 space-y-3">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <div
                                        class="w-9 h-9 rounded-2xl bg-sky-50 dark:bg-sky-500/15 text-sky-600 dark:text-sky-400 flex items-center justify-center">
                                        <i class="fa-solid fa-sparkles"></i>
                                    </div>
                                    <div>
                                        <h3 class="text-sm font-extrabold text-slate-800 dark:text-white">
                                            {{ $appInfo->nama_aplikasi ?? 'SAKTI' }}</h3>
                                        <span class="text-xs font-bold text-sky-600 dark:text-sky-400">
                                            Versi {{ $appInfo->versi_aplikasi ?? ($appInfo->app_version ?? 'v1.0.0') }}
                                        </span>
                                    </div>
                                </div>
                                <button type="button" @click="openUpdateModal = false"
                                    class="w-8 h-8 rounded-full bg-slate-100 dark:bg-zinc-800 text-slate-500 flex items-center justify-center cursor-pointer">
                                    <i class="fa-solid fa-xmark text-xs"></i>
                                </button>
                            </div>
                            <div
                                class="rounded-2xl bg-slate-50 dark:bg-zinc-950 p-3.5 text-xs text-slate-600 dark:text-zinc-300 leading-relaxed whitespace-pre-line max-h-64 overflow-y-auto">
                                {{ trim($appInfo->info_update ?? ($appInfo->update_notes ?? ($appInfo->catatan_rilis ?? 'Belum ada catatan pembaruan.'))) }}
                            </div>
                            <div class="flex items-center gap-2">
                                @if (auth()->user()?->hasAnyRole(['super_admin', 'admin']))
                                    <button type="button" wire:click="syncAppInfo" wire:loading.attr="disabled"
                                        class="flex-1 h-10 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-zinc-800 dark:hover:bg-zinc-700 text-slate-700 dark:text-zinc-200 text-xs font-bold flex items-center justify-center gap-1.5 cursor-pointer">
                                        <i class="fa-solid fa-rotate text-[11px]" wire:loading.class="fa-spin" wire:target="syncAppInfo"></i>
                                        <span>Sync Info</span>
                                    </button>
                                @endif
                                <button type="button" @click="openUpdateModal = false"
                                    class="flex-1 h-10 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold cursor-pointer">
                                    Tutup
                                </button>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
@endif
@endif
</div>
