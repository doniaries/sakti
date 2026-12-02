@php
    $aksiUtama = !$hariIni['sudah_masuk'] ? 'masuk' : (!$hariIni['sudah_pulang'] ? 'pulang' : 'selesai');
@endphp

<div wire:poll.10s x-data="{
    avatarPreview: false,
    notifSheet: false,
    suratTugasSheet: false,
    konfirmasiSuccessModal: false,
    logoutConfirmModal: false,
    remindConfirmModal: false,
    jam: '--:--',
    detik: '--',
    punching: false,
    init() {
        const tick = () => {
            const d = new Date();
            this.jam = String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');
            this.detik = String(d.getSeconds()).padStart(2, '0');
        };
        tick();
        setInterval(tick, 1000);
    },
    doPunch(jenis) {
        if (this.punching || jenis === 'selesai') return;
        this.punching = true;
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                (pos) => $wire.ambilAbsen(jenis, pos.coords.latitude, pos.coords.longitude).finally(() => this.punching = false),
                () => $wire.ambilAbsen(jenis, null, null).finally(() => this.punching = false), { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
            );
        } else {
            $wire.ambilAbsen(jenis, null, null).finally(() => this.punching = false);
        }
    }
}" @open-notif-sheet.window="notifSheet = true"
    @avatar-updated.window="avatarPreview = false"
    @konfirmasi-hadir-sukses.window="notifSheet = false; konfirmasiSuccessModal = true"
    class="pb-28 px-4 pt-4 space-y-4 text-zinc-900 dark:text-zinc-100">

    <!-- 1. HERO HIJAU EMERALD + KARTU AKSI MENGAMBANG (Referensi) -->
    @php
        $hour = (int) now()->format('H');
        $sapaan = match (true) {
            $hour >= 4 && $hour < 11 => 'Selamat pagi',
            $hour >= 11 && $hour < 15 => 'Selamat siang',
            $hour >= 15 && $hour < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };
    @endphp
    <section class="-mx-4 -mt-4">
        <div
            class="relative overflow-hidden rounded-b-[28px] bg-gradient-to-br from-[#0F172A] via-[#0369A1] to-[#0284C7] px-5 pt-5 pb-12 text-white shadow-lg shadow-sky-950/20">
            <div class="absolute -right-10 -top-10 w-40 h-40 rounded-full bg-white/10 blur-2xl pointer-events-none">
            </div>

            <!-- Top Brand Bar: Logo SAKTI + Kepanjangan -->
            <div class="flex items-center gap-2.5 mb-3 relative z-10">
                <img src="{{ asset('images/logo-instansi.png') }}" alt="SAKTI"
                    class="h-7 w-7 sm:h-8 sm:w-8 rounded-lg object-contain shrink-0 bg-white/10 p-0.5">
                <div class="min-w-0">
                    <div class="text-[11px] sm:text-xs font-extrabold tracking-wide text-white leading-tight">SAKTI
                    </div>
                    <div class="text-[10px] sm:text-[11px] text-sky-200/90 font-medium leading-tight truncate">Sistem
                        Administrasi Kinerja Terintegrasi</div>
                </div>
            </div>

            <!-- Row 1: Avatar + Sapaan + Bell -->
            <div class="flex items-center justify-between gap-3 relative z-10">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button" @click="avatarPreview = true" class="relative shrink-0 cursor-pointer group"
                        title="Lihat atau ganti foto profil">
                        <img src="{{ $user->avatar_image_url }}" alt="{{ $user->name }}"
                            class="w-10 h-10 rounded-full object-cover ring-2 ring-white/50 group-active:scale-95 transition">
                        <span
                            class="absolute -bottom-0.5 -right-0.5 w-4 h-4 rounded-full bg-sky-500 border border-white text-white flex items-center justify-center shadow-xs">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                                <path fill="#1D9BF0"
                                    d="M22.25 12c0-1.43-.88-2.67-2.19-3.34.46-1.39.2-2.9-.81-3.91s-2.52-1.27-3.91-.81c-.66-1.31-1.91-2.19-3.34-2.19s-2.67.88-3.33 2.19c-1.4-.46-2.91-.2-3.92.81s-1.26 2.52-.8 3.91c-1.31.67-2.2 1.91-2.2 3.34s.89 2.67 2.2 3.34c-.46 1.39-.21 2.9.8 3.91s2.52 1.26 3.91.81c.67 1.31 1.91 2.19 3.34 2.19s2.68-.88 3.34-2.19c1.39.45 2.9.2 3.91-.81s1.27-2.52.81-3.91c1.31-.67 2.19-1.91 2.19-3.34z" />
                                <path fill="#FFFFFF"
                                    d="M10.5 16.5l-3.5-3.5 1.41-1.41L10.5 13.67l5.59-5.59L17.5 9.5l-7 7z" />
                            </svg>
                        </span>
                    </button>
                    <div class="min-w-0">
                        <div class="text-[13px] sm:text-sm text-sky-100 font-medium">{{ $sapaan }},</div>
                        <h1 class="text-sm sm:text-lg font-extrabold tracking-tight leading-snug">{{ $user->name }}
                        </h1>
                        @php
                            $isSuperAdmin = $user->hasRole('super_admin');
                            $jabatanNama = $isSuperAdmin ? null : $user->jabatan?->nama;
                            $bidangNama = $isSuperAdmin ? null : $user->bidang?->nama;
                            $jabatanBidang =
                                strcasecmp((string) $jabatanNama, 'Sekretaris') === 0 &&
                                strcasecmp((string) $bidangNama, 'Sekretariat') === 0
                                    ? 'Sekretaris'
                                    : collect([$jabatanNama, $bidangNama])
                                        ->filter()
                                        ->implode(' | ');
                        @endphp
                        @if ($jabatanBidang)
                            <div class="text-xs text-sky-100/90 font-medium leading-tight mt-0.5">{{ $jabatanBidang }}
                            </div>
                        @endif
                        <div class="text-[11px] text-sky-200/85 font-medium leading-tight mt-0.5 truncate">
                            {{ $pengaturan->nama_dinas ?? 'Dinas Pariwisata, Pemuda dan Olah Raga' }}
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-1.5 shrink-0">
                    <div x-data="{
                        isNative: !!window.SaktiNative,
                        perms: window.__saktiPerms || { location: true, notification: true, battery: true }
                    }" @sakti-device-permissions.window="perms = $event.detail || perms"
                        class="flex items-center gap-1.5 shrink-0">
                        <button type="button"
                            @click="(isNative && !perms.notification) ? window.SaktiNative?.postMessage('open_app_settings') : (notifSheet = true)"
                            class="relative w-9 h-9 rounded-full bg-white/15 hover:bg-white/25 flex items-center justify-center transition cursor-pointer shrink-0"
                            :title="(isNative && !perms.notification) ?
                            'Izin Notifikasi belum aktif — ketuk untuk mengaktifkan' : 'Notifikasi'">
                            <span class="material-symbols-rounded text-[20px]"
                                :class="(isNative && !perms.notification) ? 'text-rose-300' :
                                '{{ $unreadNotifCount > 0 ? 'text-amber-300 notif-bell-ring' : '' }}'"
                                x-text="(isNative && !perms.notification) ? 'notifications_off' : 'notifications'"></span>
                            @if ($unreadNotifCount > 0)
                                <span x-show="!isNative || perms.notification"
                                    class="absolute top-0.5 right-0.5 flex h-2.5 w-2.5 notif-dot-move">
                                    <span
                                        class="notif-dot-ping absolute inline-flex h-full w-full rounded-full bg-rose-400 opacity-75"></span>
                                    <span
                                        class="relative inline-flex rounded-full h-2.5 w-2.5 bg-rose-500 ring-2 ring-sky-800"></span>
                                </span>
                            @endif
                            <span x-show="isNative && !perms.notification" x-cloak
                                class="absolute -top-0.5 -right-0.5 w-2.5 h-2.5 rounded-full bg-rose-500 ring-2 ring-sky-800"></span>
                        </button>
                        <button type="button" @click="logoutConfirmModal = true"
                            class="w-9 h-9 rounded-full bg-white/15 hover:bg-rose-500/80 text-white flex items-center justify-center transition cursor-pointer shrink-0"
                            title="Keluar" aria-label="Keluar">
                            <span class="material-symbols-rounded text-[20px]">logout</span>
                        </button>
                        <template x-teleport="body">
                            <div x-show="logoutConfirmModal" x-cloak @keydown.escape.window="logoutConfirmModal = false"
                                x-transition.opacity.duration.150ms
                                class="fixed inset-0 z-[120] bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-5"
                                @click.self="logoutConfirmModal = false">
                                <div x-show="logoutConfirmModal" x-transition:enter="transition ease-out duration-150"
                                    x-transition:enter-start="opacity-0 scale-95"
                                    x-transition:enter-end="opacity-100 scale-100"
                                    class="w-full max-w-xs rounded-[28px] bg-white dark:bg-zinc-900 p-6 shadow-2xl border border-slate-200/70 dark:border-zinc-800 space-y-4">
                                    <div
                                        class="w-12 h-12 mx-auto rounded-2xl bg-rose-50 dark:bg-rose-500/15 text-rose-600 dark:text-rose-400 flex items-center justify-center text-xl">
                                        <i class="fa-solid fa-right-from-bracket"></i>
                                    </div>
                                    <div class="text-center space-y-1.5">
                                        <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Keluar dari
                                            Aplikasi?</h3>
                                        <p class="text-xs text-slate-500 dark:text-zinc-400 leading-relaxed">
                                            Sesi Anda akan diakhiri dan Anda perlu masuk kembali untuk mengakses SAKTI.
                                        </p>
                                    </div>
                                    <div class="flex items-center justify-end gap-2 pt-2">
                                        <button type="button" @click="logoutConfirmModal = false"
                                            class="px-4 py-2.5 rounded-full text-xs font-bold text-slate-600 dark:text-zinc-300 hover:bg-slate-100 dark:hover:bg-zinc-800 transition cursor-pointer">
                                            Batal
                                        </button>
                                        <form method="POST" action="{{ route('portal.logout') }}" class="inline">
                                            @csrf
                                            <button type="submit"
                                                class="px-5 py-2.5 rounded-full bg-rose-600 hover:bg-rose-700 text-white text-xs font-extrabold shadow-md shadow-rose-600/25 active:scale-95 transition cursor-pointer">
                                                Ya, Keluar
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                    @if ($unreadNotifCount > 0)
                        <style>
                            @keyframes notifBellRing {

                                0%,
                                100% {
                                    transform: rotate(0deg);
                                }

                                15% {
                                    transform: rotate(16deg);
                                }

                                30% {
                                    transform: rotate(-14deg);
                                }

                                45% {
                                    transform: rotate(10deg);
                                }

                                60% {
                                    transform: rotate(-8deg);
                                }

                                75% {
                                    transform: rotate(4deg);
                                }
                            }

                            @keyframes notifDotMove {

                                0%,
                                100% {
                                    transform: translateY(0) scale(1);
                                }

                                50% {
                                    transform: translateY(-2px) scale(1.18);
                                }
                            }

                            @keyframes notifDotPing {
                                0% {
                                    transform: scale(1);
                                    opacity: 0.8;
                                }

                                75%,
                                100% {
                                    transform: scale(2.2);
                                    opacity: 0;
                                }
                            }

                            .notif-bell-ring {
                                transform-origin: top center;
                                animation: notifBellRing 1.6s ease-in-out infinite;
                            }

                            .notif-dot-move {
                                animation: notifDotMove 1.1s ease-in-out infinite;
                            }

                            .notif-dot-ping {
                                animation: notifDotPing 1.4s cubic-bezier(0, 0, 0.2, 1) infinite;
                            }
                        </style>
                    @endif
                </div>
            </div>

            <!-- Row 1.5: Baris Ikon Aksi Cepat di bawah tombol Notifikasi & Keluar -->
            <div class="mt-2 flex items-center justify-end gap-2 relative z-10">
                @if ($user->hasRole('pengelola_aset'))
                    <a href="/admin/buku-inventaris" target="_blank" rel="noopener"
                        class="w-8 h-8 rounded-full bg-emerald-400 hover:bg-emerald-300 text-slate-950 inline-flex items-center justify-center shadow-sm transition cursor-pointer shrink-0"
                        title="Panel Aset & Inventaris" aria-label="Panel Aset & Inventaris">
                        <i class="fa-solid fa-boxes-stacked text-xs"></i>
                    </a>
                @endif
                @if (
                    $user->hasAnyRole([
                        'super_admin',
                        'admin',
                        'admin_kepegawaian',
                        'admin_keuangan',
                        'operator_kepegawaian',
                        'operator_spj',
                        'pa',
                        'ppk',
                        'pptk',
                        'kabid',
                        'kepala_bidang',
                        'sekretaris',
                        'pimpinan',
                        'jf',
                        'bendahara',
                    ]))
                    <a href="/admin" target="_blank" rel="noopener"
                        class="w-8 h-8 rounded-full bg-amber-400 hover:bg-amber-300 text-slate-950 inline-flex items-center justify-center shadow-sm transition cursor-pointer shrink-0"
                        title="Panel Admin SAKTI" aria-label="Panel Admin SAKTI">
                        <i class="fa-solid fa-shield-halved text-xs"></i>
                    </a>
                @endif
                @if ($user->canRemindPegawai())
                    <button type="button" @click="remindConfirmModal = true"
                        class="w-8 h-8 rounded-full bg-rose-500 hover:bg-rose-400 text-white inline-flex items-center justify-center shadow-sm transition cursor-pointer shrink-0"
                        title="Ingatkan Pegawai Lengkapi Data Kepegawaian"
                        aria-label="Ingatkan Pegawai Lengkapi Data Kepegawaian">
                        <i class="fa-solid fa-bullhorn text-xs"></i>
                    </button>
                    <template x-teleport="body">
                        <div x-show="remindConfirmModal" x-cloak @keydown.escape.window="remindConfirmModal = false"
                            x-transition.opacity.duration.150ms
                            class="fixed inset-0 z-[120] bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-5"
                            @click.self="remindConfirmModal = false">
                            <div x-show="remindConfirmModal" x-transition:enter="transition ease-out duration-150"
                                x-transition:enter-start="opacity-0 scale-95"
                                x-transition:enter-end="opacity-100 scale-100"
                                class="w-full max-w-xs rounded-[28px] bg-white dark:bg-zinc-900 p-6 shadow-2xl border border-slate-200/70 dark:border-zinc-800 space-y-4">
                                <div
                                    class="w-12 h-12 mx-auto rounded-2xl bg-rose-50 dark:bg-rose-500/15 text-rose-600 dark:text-rose-400 flex items-center justify-center text-xl">
                                    <i class="fa-solid fa-bullhorn"></i>
                                </div>
                                <div class="text-center space-y-1.5">
                                    <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Ingatkan
                                        Pegawai?</h3>
                                    <p class="text-xs text-slate-500 dark:text-zinc-400 leading-relaxed">
                                        Kirim notifikasi pengingat ke semua pegawai aktif yang data kepegawaiannya belum
                                        lengkap?
                                    </p>
                                </div>
                                <div class="flex items-center justify-end gap-2 pt-2">
                                    <button type="button" @click="remindConfirmModal = false"
                                        class="px-4 py-2.5 rounded-full text-xs font-bold text-slate-600 dark:text-zinc-300 hover:bg-slate-100 dark:hover:bg-zinc-800 transition cursor-pointer">
                                        Batal
                                    </button>
                                    <button type="button"
                                        @click="remindConfirmModal = false; $wire.ingatkanPegawai()"
                                        class="px-5 py-2.5 rounded-full bg-rose-600 hover:bg-rose-700 text-white text-xs font-extrabold shadow-md shadow-rose-600/25 active:scale-95 transition cursor-pointer">
                                        Ya, Kirim
                                    </button>
                                </div>
                            </div>
                        </div>
                    </template>
                @endif
                @if ($user->hasAnyRole(['super_admin', 'superadmin']))
                    <button type="button" wire:click="toggleSimulasi"
                        class="w-8 h-8 rounded-full {{ $modeSimulasi ? 'bg-emerald-400 text-slate-950' : 'bg-white/15 hover:bg-white/25 text-white' }} inline-flex items-center justify-center shadow-sm transition cursor-pointer shrink-0"
                        title="{{ $modeSimulasi ? 'Mode Simulasi ON (klik untuk nonaktifkan)' : 'Aktifkan Mode Simulasi (Khusus Superadmin)' }}"
                        aria-label="Toggle Mode Simulasi">
                        <i class="fa-solid fa-flask text-xs"></i>
                    </button>
                @endif
            </div>

            <!-- Row 2: Jam Live & Status Masuk/Pulang -->
            <div class="mt-3 md:mt-1 flex items-center justify-between gap-3 relative z-10">
                <div
                    class="min-w-0 md:absolute md:left-1/2 md:-translate-x-1/2 md:-top-4 md:text-center bg-white/15 backdrop-blur-md border border-white/25 rounded-2xl px-4 py-2 shadow-lg shadow-sky-950/15">
                    @php
                        $statusKerjaLabel = strtoupper(
                            (string) ($user->status_kerja instanceof \BackedEnum
                                ? $user->status_kerja->value
                                : $user->status_kerja ?? 'WFO'),
                        );
                    @endphp
                    <div
                        class="text-[12px] text-sky-100/90 font-semibold tracking-wide flex items-center gap-1.5 md:justify-center">
                        <span>{{ now()->translatedFormat('l, d M Y') }}</span>
                        <span
                            class="px-1.5 py-0.5 rounded-md text-[10px] font-extrabold {{ $statusKerjaLabel === 'WFH' ? 'bg-emerald-400/25 text-emerald-100 border border-emerald-300/30' : 'bg-sky-400/25 text-white border border-white/25' }}">{{ $statusKerjaLabel }}</span>
                    </div>
                    <div class="flex items-baseline gap-1 font-sans tabular-nums mt-0.5 md:justify-center">
                        <span x-text="jam"
                            class="text-3xl font-bold tracking-tight leading-none text-white drop-shadow-xs">--:--</span>
                        <span x-text="':' + detik" class="text-sm font-semibold text-sky-100/90"></span>
                        <span class="text-[11px] font-semibold text-sky-200/90 ml-0.5">WIB</span>
                    </div>
                </div>
                <div class="flex items-center gap-3 pl-3.5 border-l border-white/25 text-right shrink-0">
                    <div>
                        <div class="text-[13px] font-semibold text-sky-100">Masuk</div>
                        <div class="text-base sm:text-lg font-black font-mono leading-tight">
                            {{ $hariIni['jam_masuk'] ? \Carbon\Carbon::parse($hariIni['jam_masuk'])->format('H:i') : '--:--' }}
                        </div>
                    </div>
                    <div class="w-px h-8 bg-white/20"></div>
                    <div>
                        <div class="text-[13px] font-semibold text-sky-100">Pulang</div>
                        <div class="text-base sm:text-lg font-black font-mono leading-tight">
                            {{ $hariIni['jam_pulang'] ? \Carbon\Carbon::parse($hariIni['jam_pulang'])->format('H:i') : '--:--' }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Overlapping White Quick Action Card (Semua Layanan) -->
        @php
            $layanan = [
                [
                    'route' => 'mobile.absensi',
                    'icon' => 'fingerprint',
                    'label' => 'Presensi',
                    'color' => 'bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-400',
                ],
                [
                    'route' => 'mobile.lhk.create',
                    'module' => 'lhk',
                    'icon' => 'edit_note',
                    'label' => 'Isi LHK',
                    'color' => 'bg-sky-50 dark:bg-sky-500/15 text-sky-600 dark:text-sky-400',
                ],
                [
                    'route' => 'mobile.izin.index',
                    'module' => 'izin',
                    'icon' => 'mark_email_read',
                    'label' => 'Izin & Cuti',
                    'count' => $menuCounts['izin'] ?? 0,
                    'color' => 'bg-amber-50 dark:bg-amber-500/15 text-amber-600 dark:text-amber-400',
                ],
                [
                    'route' => 'mobile.riwayat',
                    'icon' => 'history',
                    'label' => 'Riwayat',
                    'color' => 'bg-violet-50 dark:bg-violet-500/15 text-violet-600 dark:text-violet-400',
                ],
                [
                    'route' => 'mobile.hari-libur',
                    'icon' => 'event_busy',
                    'label' => 'Hari Libur',
                    'color' => 'bg-rose-50 dark:bg-rose-500/15 text-rose-600 dark:text-rose-400',
                ],
                [
                    'route' => 'mobile.lhk.bank-aktivitas',
                    'module' => 'lhk',
                    'icon' => 'inventory_2',
                    'label' => 'Bank Aktivitas',
                    'count' => $menuCounts['bank_aktivitas'] ?? 0,
                    'color' => 'bg-indigo-50 dark:bg-indigo-500/15 text-indigo-600 dark:text-indigo-400',
                ],
                [
                    'route' => 'mobile.reputasi',
                    'module' => 'reputasi',
                    'icon' => 'military_tech',
                    'label' => 'Reputasi',
                    'color' => 'bg-yellow-50 dark:bg-yellow-500/15 text-yellow-600 dark:text-yellow-400',
                ],
                [
                    'route' => 'mobile.agenda',
                    'module' => 'agenda',
                    'icon' => 'event_available',
                    'label' => 'Agenda',
                    'count' => $menuCounts['agenda'] ?? 0,
                    'color' => 'bg-sky-50 dark:bg-sky-500/15 text-sky-600 dark:text-sky-400',
                ],
                [
                    'route' => 'mobile.pegawai',
                    'icon' => 'groups',
                    'label' => 'Pegawai',
                    'count' => $menuCounts['pegawai'] ?? 0,
                    'color' => 'bg-cyan-50 dark:bg-cyan-500/15 text-cyan-600 dark:text-cyan-400',
                ],
                [
                    'route' => 'mobile.persetujuan',
                    'roles' => [
                        'super_admin',
                        'admin',
                        'admin_kepegawaian',
                        'admin_keuangan',
                        'kabid',
                        'pptk',
                        'ppk',
                        'pa',
                    ],
                    'icon' => 'fact_check',
                    'label' => 'Persetujuan',
                    'count' => $menuCounts['persetujuan'] ?? 0,
                    'badgeColor' => 'bg-rose-500',
                    'color' => 'bg-teal-50 dark:bg-teal-500/15 text-teal-600 dark:text-teal-400',
                ],
            ];
        @endphp
        <div
            class="relative z-10 -mt-8 mx-4 rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 p-3.5 shadow-xl shadow-slate-900/10 ring-1 ring-slate-900/5">
            <div x-data="{
                defaultOrder: [
                    'Presensi', 'Isi LHK', 'Izin & Cuti', 'Riwayat',
                    'Hari Libur', 'Bank Aktivitas', 'Reputasi', 'Agenda',
                    'Pegawai', 'Persetujuan', 'Surat Tugas'
                ],
                hidden: JSON.parse(localStorage.getItem('sakti_hidden_modules') || '[]'),
                order: JSON.parse(localStorage.getItem('sakti_dashboard_order') || 'null') || [
                    'Presensi', 'Isi LHK', 'Izin & Cuti', 'Riwayat',
                    'Hari Libur', 'Bank Aktivitas', 'Reputasi', 'Agenda',
                    'Pegawai', 'Persetujuan', 'Surat Tugas'
                ],
                syncPrefs() {
                    this.hidden = JSON.parse(localStorage.getItem('sakti_hidden_modules') || '[]');
                    this.order = JSON.parse(localStorage.getItem('sakti_dashboard_order') || 'null') || this.defaultOrder;
                },
                getOrder(label) {
                    const idx = this.order.indexOf(label);
                    return idx === -1 ? 99 : idx;
                }
            }" x-init="syncPrefs()" x-on:livewire:navigated.window="syncPrefs()"
                class="grid grid-cols-4 gap-x-2 gap-y-3">
                @foreach ($layanan as $item)
                    @if (Route::has($item['route']) &&
                            (empty($item['module']) || \App\Models\PengaturanAplikasi::isModuleEnabled($item['module'])) &&
                            (empty($item['roles']) || $user->hasAnyRole($item['roles'])))
                        @php
                            $isDisabledPresensi =
                                $item['route'] === 'mobile.absensi' && $infoLiburHariIni['is_libur'] && !$modeSimulasi;
                        @endphp
                        @if ($isDisabledPresensi)
                            <div x-show="!hidden.includes('{{ $item['module'] ?? '' }}')"
                                :style="{ order: getOrder(@js($item['label'])) }" aria-disabled="true"
                                title="{{ $infoLiburHariIni['label'] ?? 'Bukan Jadwal Kerja' }}"
                                class="flex flex-col items-center gap-1.5 opacity-45 grayscale cursor-not-allowed select-none">
                                <div
                                    class="relative w-12 h-12 md:w-16 md:h-16 rounded-2xl {{ $item['color'] }} border border-slate-200/80 dark:border-zinc-700/70 flex items-center justify-center">
                                    <span
                                        class="material-symbols-rounded text-[24px] md:text-[28px]">{{ $item['icon'] }}</span>
                                </div>
                                <span
                                    class="text-[13px] md:text-sm font-bold text-zinc-500 dark:text-zinc-500 text-center leading-tight">{{ $item['label'] }}</span>
                            </div>
                        @else
                            @php
                                $isAgendaItem = ($item['module'] ?? '') === 'agenda';
                                $hasAgenda = $isAgendaItem && ($item['count'] ?? 0) > 0;
                            @endphp
                            <a x-show="!hidden.includes('{{ $item['module'] ?? '' }}')"
                                :style="{ order: getOrder(@js($item['label'])) }"
                                href="{{ route($item['route']) }}" wire:navigate.hover x-data="{
                                    moduleKey: @js($item['module'] ?? $item['route']),
                                    currentCount: {{ (int) ($item['count'] ?? 0) }},
                                    isUnseen: false,
                                    init() {
                                        const seen = parseInt(localStorage.getItem('sakti_seen_' + this.moduleKey) || '0', 10);
                                        this.isUnseen = this.currentCount > seen;
                                    },
                                    markSeen() {
                                        localStorage.setItem('sakti_seen_' + this.moduleKey, String(this.currentCount));
                                        this.isUnseen = false;
                                    }
                                }"
                                @click="markSeen()"
                                class="flex flex-col items-center gap-1.5 active:scale-95 transition-transform">
                                <div
                                    class="relative w-12 h-12 md:w-16 md:h-16 rounded-2xl {{ $item['color'] }} border border-slate-200/80 dark:border-zinc-700/70 flex items-center justify-center">
                                    <span
                                        class="material-symbols-rounded text-[24px] md:text-[28px]">{{ $item['icon'] }}</span>
                                    @php
                                        $hasCount = ($item['count'] ?? 0) > 0;
                                    @endphp
                                </div>
                                <span
                                    class="text-[13px] md:text-sm font-bold text-zinc-700 dark:text-zinc-300 text-center leading-tight">{{ $item['label'] }}</span>
                                @if ($hasCount)
                                    <span
                                        class="px-1.5 py-0.5 rounded-full bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300 text-[10px] leading-none font-bold">
                                        {{ $item['count'] > 99 ? '99+' : $item['count'] }}
                                    </span>
                                @endif
                            </a>
                        @endif
                    @endif
                @endforeach
                @if (Route::has('mobile.surat-tugas.index'))
                    @php $stCount = $menuCounts['surat_tugas'] ?? 0; @endphp
                    <a href="{{ route('mobile.surat-tugas.index') }}" wire:navigate.hover
                        class="flex flex-col items-center gap-1.5 active:scale-95 transition-transform">
                        <div
                            class="relative w-12 h-12 md:w-16 md:h-16 rounded-2xl bg-teal-50 dark:bg-teal-500/15 text-teal-600 dark:text-teal-400 border border-slate-200/80 dark:border-zinc-700/70 flex items-center justify-center">
                            <span class="material-symbols-rounded text-[24px] md:text-[28px]">assignment</span>
                        </div>
                        <span
                            class="text-[13px] md:text-sm font-bold text-zinc-700 dark:text-zinc-300 text-center leading-tight">Surat
                            Tugas</span>
                        @if ($stCount > 0)
                            <span
                                class="px-1.5 py-0.5 rounded-full bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300 text-[10px] leading-none font-bold">
                                {{ $stCount > 99 ? '99+' : $stCount }}
                            </span>
                        @endif
                    </a>
                @endif
            </div>
        </div>
    </section>

    @php
        /** @var \App\Models\User|null $dashUser */
        $dashUser = auth()->user();
        if ($dashUser) {
            $dashUser->loadCount(['riwayatGolongan', 'riwayatJabatan', 'riwayatPendidikan']);
            $dashChecks = [
                'Data Utama' =>
                    !empty($dashUser->name) &&
                    !empty($dashUser->nip) &&
                    !empty($dashUser->email) &&
                    !empty($dashUser->no_hp),
                'Administrasi' => !empty($dashUser->nik) && !empty($dashUser->npwp),
                'Golongan' => (int) ($dashUser->riwayat_golongan_count ?? 0) > 0,
                'Jabatan' => (int) ($dashUser->riwayat_jabatan_count ?? 0) > 0,
                'Pendidikan' => (int) ($dashUser->riwayat_pendidikan_count ?? 0) > 0,
                'Keluarga' => !empty($dashUser->no_kk),
            ];
            $dashDone = collect($dashChecks)->filter()->count();
            $dashPct = (int) round(($dashDone / count($dashChecks)) * 100);
            $dashMissing = collect($dashChecks)->reject()->keys()->values()->all();
        } else {
            $dashPct = 0;
            $dashMissing = [];
        }
    @endphp
    @php
        $todaySnap = \Illuminate\Support\Facades\Cache::remember(
            'dashboard_absensi_hari_ini_v3_' . today()->format('Y-m-d'),
            60,
            static function (): array {
                $pegawai = \App\Models\User::query()
                    ->bukanSuperAdmin()
                    ->where('aktif', true)
                    ->where('name', 'not like', '%Afrineldi%')
                    ->whereDoesntHave('jabatan', fn($q) => $q->where('nama', 'like', '%Kepala Dinas%'))
                    ->whereDoesntHave('roles', fn($q) => $q->where('name', 'pa'))
                    ->orderBy('name')
                    ->get(['id', 'name', 'status_kerja']);
                $absen = \App\Models\AbsensiHarian::query()
                    ->whereDate('tanggal', today())
                    ->get(['user_id', 'status', 'jam_masuk', 'jam_pulang'])
                    ->keyBy('user_id');
                return ['pegawai' => $pegawai, 'absen' => $absen];
            },
        );
        $pegawaiTickerAll = $todaySnap['pegawai'];
        $absenTickerAll = $todaySnap['absen'];
        $tickerPegawai = [];

        foreach ($pegawaiTickerAll as $pgw) {
            $ab = $absenTickerAll->get($pgw->id);
            $stVal = $ab?->status instanceof \BackedEnum ? (string) $ab->status->value : (string) ($ab?->status ?? '');
            $jamMasuk = $ab?->jam_masuk ? substr((string) $ab->jam_masuk, 0, 5) : '';

            if ($stVal === 'terlambat') {
                $tickerPegawai[] = [
                    'name' => $pgw->name,
                    'kategori' => 'Terlambat',
                    'badge' => 'bg-orange-100 text-orange-700',
                ];
            } elseif (in_array($stVal, ['alpa', 'alpha', 'tidak_hadir'], true)) {
                $tickerPegawai[] = [
                    'name' => $pgw->name,
                    'kategori' => 'Tidak Hadir',
                    'badge' => 'bg-rose-100 text-rose-700',
                ];
            } elseif (
                $jamMasuk === '' &&
                !in_array($stVal, ['hadir', 'terlambat', 'cuti', 'izin', 'sakit', 'dinas_luar', 'dl'], true)
            ) {
                $tickerPegawai[] = [
                    'name' => $pgw->name,
                    'kategori' => 'Belum Absen Masuk/Pulang',
                    'badge' => 'bg-amber-100 text-amber-700',
                ];
            }
        }

        $rekapBulanMap = \Illuminate\Support\Facades\Cache::remember(
            'dashboard_rekap_bulanan_v7_' . today()->format('Y-m-d'),
            120,
            static function () use ($pegawaiTickerAll): array {
                $usersMap = $pegawaiTickerAll->keyBy('id');
                $out = [];
                for ($m = 0; $m < 12; $m++) {
                    $dt = now()->subMonths($m);
                    $ym = $dt->format('Y-m');
                    $start = $dt->copy()->startOfMonth()->format('Y-m-d');
                    $end = $dt->copy()->endOfMonth()->format('Y-m-d');

                    $rows = \App\Models\AbsensiHarian::query()
                        ->whereBetween('tanggal', [$start, $end])
                        ->where(function ($q) {
                            $q->whereIn('status', [
                                'terlambat',
                                'alpa',
                                'alpha',
                                'tidak_hadir',
                                'izin',
                                'sakit',
                            ])->orWhere(function ($sub) {
                                $sub->whereNotNull('jam_masuk')
                                    ->whereNull('jam_pulang')
                                    ->whereDate('tanggal', '<', today());
                            });
                        })
                        ->get(['user_id', 'status', 'jam_masuk', 'jam_pulang', 'tanggal']);

                    $grouped = [];
                    foreach ($rows as $r) {
                        $uid = $r->user_id;
                        if (!$usersMap->has($uid)) {
                            continue;
                        }
                        if (!isset($grouped[$uid])) {
                            $grouped[$uid] = [
                                'name' => $usersMap->get($uid)->name,
                                'telat' => 0,
                                'alpa' => 0,
                                'izin' => 0,
                                'tdk_pulang' => 0,
                                'total' => 0,
                            ];
                        }
                        $st = $r->status instanceof \BackedEnum ? (string) $r->status->value : (string) $r->status;
                        if ($st === 'terlambat') {
                            $grouped[$uid]['telat']++;
                            $grouped[$uid]['total']++;
                        } elseif (in_array($st, ['alpa', 'alpha', 'tidak_hadir'], true)) {
                            $grouped[$uid]['alpa']++;
                            $grouped[$uid]['total']++;
                        }
                        if (
                            $r->jam_masuk !== null &&
                            $r->jam_pulang === null &&
                            $r->tanggal < today()->format('Y-m-d')
                        ) {
                            $grouped[$uid]['tdk_pulang']++;
                            $grouped[$uid]['total']++;
                        }
                    }

                    $grouped = array_values(array_filter($grouped, static fn($g) => $g['total'] >= 2));
                    usort($grouped, static fn($a, $b) => $b['total'] <=> $a['total']);
                    $out[$ym] = ['label' => $dt->translatedFormat('M Y'), 'items' => $grouped];
                }
                return $out;
            },
        );
        $defaultRekapYm = now()->format('Y-m');
    @endphp
    <div x-data="{
        items: @js($tickerPegawai),
        rekapMap: @js($rekapBulanMap),
        rekapYm: @js($defaultRekapYm),
        get rekapItems() { return (this.rekapMap[this.rekapYm]?.items) || []; },
        rekapIdx: 0,
        rekapVisible: true,
        showAllToday: false,
        showAllRekap: false,
        idx: 0,
        visible: true,
        init() {
            if (this.items.length > 1) {
                setInterval(() => {
                    if (this.showAllToday) return;
                    this.visible = false;
                    setTimeout(() => {
                        this.idx = (this.idx + 1) % this.items.length;
                        this.visible = true;
                    }, 200);
                }, 2000);
            }
            if (this.rekapItems.length > 1) {
                setInterval(() => {
                    if (this.showAllRekap) return;
                    this.rekapVisible = false;
                    setTimeout(() => {
                        this.rekapIdx = (this.rekapIdx + 1) % this.rekapItems.length;
                        this.rekapVisible = true;
                    }, 200);
                }, 2400);
            }
        }
    }"
        class="rounded-2xl bg-gradient-to-br from-amber-50/90 via-white to-sky-50/80 dark:from-amber-950/30 dark:via-zinc-900 dark:to-sky-950/20 border border-amber-200/80 dark:border-amber-800/40 p-3.5 shadow-sm space-y-3">
        {{-- 1A. PERLU PERHATIAN HARI INI --}}
            <div
                class="rounded-xl bg-amber-100/40 dark:bg-amber-950/25 border border-amber-200/60 dark:border-amber-800/30 p-3">
                <div class="flex items-center justify-between gap-2 mb-2.5">
                    <div class="flex items-center gap-2 min-w-0">
                        <span
                            class="w-7 h-7 rounded-xl bg-amber-100 dark:bg-amber-500/15 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-triangle-exclamation text-xs"></i>
                        </span>
                        <div class="min-w-0">
                            <div class="text-xs font-extrabold text-slate-800 dark:text-white leading-tight">Perlu
                                Perhatian Hari Ini</div>
                            <div class="text-[10px] text-slate-500 dark:text-zinc-400 leading-tight">Terlambat • Belum
                                Absen • Tidak Hadir</div>
                        </div>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <span
                            class="px-2 py-0.5 rounded-lg bg-amber-100 dark:bg-amber-500/20 text-amber-800 dark:text-amber-300 text-xs font-extrabold"
                            x-text="items.length + ' Org'"></span>
                        <template x-if="items.length > 1">
                            <button type="button" @click="showAllToday = !showAllToday"
                                class="px-2 py-0.5 rounded-lg bg-slate-100 dark:bg-zinc-800 hover:bg-slate-200 text-slate-600 dark:text-zinc-300 text-[10px] font-bold transition cursor-pointer"
                                x-text="showAllToday ? 'Tutup' : 'Semua'"></button>
                        </template>
                    </div>
                </div>

                <template x-if="items.length === 0">
                    <div
                        class="flex items-center gap-2 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200/70 dark:border-emerald-800/40 px-3 py-2 text-xs text-emerald-700 dark:text-emerald-300 font-semibold">
                        <i class="fa-solid fa-circle-check"></i>
                        <span>Seluruh pegawai sudah hadir tepat waktu.</span>
                    </div>
                </template>

                <template x-if="items.length > 0 && !showAllToday">
                    <div class="min-h-[38px] flex items-center justify-between gap-2 rounded-xl bg-amber-50/80 dark:bg-amber-950/30 border border-amber-200/70 dark:border-amber-800/50 px-3 py-2 transition-opacity duration-200"
                        :class="visible ? 'opacity-100' : 'opacity-0'">
                        <span class="text-xs font-extrabold text-slate-900 dark:text-white tracking-tight truncate"
                            x-text="items[idx].name"></span>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold shrink-0"
                            :class="items[idx].badge" x-text="items[idx].kategori"></span>
                    </div>
                </template>

                <template x-if="items.length > 0 && showAllToday">
                    <div class="max-h-56 overflow-y-auto space-y-1.5 pr-1">
                        <template x-for="(item, i) in items" :key="i">
                            <div
                                class="flex items-center justify-between gap-2 rounded-xl bg-amber-50/60 dark:bg-amber-950/20 border border-amber-200/50 dark:border-amber-800/40 px-3 py-1.5">
                                <span class="text-xs font-bold text-slate-800 dark:text-zinc-100 truncate"
                                    x-text="item.name"></span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0"
                                    :class="item.badge" x-text="item.kategori"></span>
                            </div>
                        </template>
                    </div>
                </template>
            </div>

            {{-- 1B. REKAP ABSENSI BULANAN --}}
                <div
                    class="rounded-xl bg-sky-100/40 dark:bg-sky-950/25 border border-sky-200/60 dark:border-sky-800/30 p-3 space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <span
                                class="w-7 h-7 rounded-xl bg-sky-100 dark:bg-sky-500/15 text-sky-600 dark:text-sky-400 flex items-center justify-center shrink-0">
                                <i class="fa-solid fa-calendar-check text-xs"></i>
                            </span>
                            <div class="min-w-0">
                                <div class="text-xs font-extrabold text-slate-800 dark:text-white leading-tight">Rekap
                                    Absensi Bulanan</div>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <select x-model="rekapYm" @change="rekapIdx = 0"
                                class="px-2 py-1 rounded-lg bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200 text-[10px] font-bold border-0 focus:ring-1 focus:ring-sky-500 cursor-pointer">
                                @foreach ($rekapBulanMap as $ymKey => $ymVal)
                                    <option value="{{ $ymKey }}">{{ $ymVal['label'] }}</option>
                                @endforeach
                            </select>
                            <span
                                class="px-2 py-1 rounded-lg bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300 text-[10px] font-extrabold"
                                x-text="rekapItems.length + ' Org'"></span>
                            <template x-if="rekapItems.length > 1">
                                <button type="button" @click="showAllRekap = !showAllRekap"
                                    class="px-2 py-1 rounded-lg bg-sky-50 dark:bg-sky-500/15 hover:bg-sky-100 text-sky-700 dark:text-sky-300 text-[10px] font-bold transition cursor-pointer"
                                    x-text="showAllRekap ? 'Tutup' : 'Semua'"></button>
                            </template>
                        </div>
                    </div>

                    <template x-if="rekapItems.length === 0">
                        <div class="text-[11px] text-slate-400 px-1">Tidak ada catatan terlambat, alpa, izin, atau
                            tidak ambil absen pulang pada bulan ini.</div>
                    </template>

                    <template x-if="rekapItems.length > 0 && !showAllRekap">
                        <div class="min-h-[36px] flex items-center justify-between gap-2 rounded-xl bg-slate-50 dark:bg-zinc-800/70 border border-slate-200/60 dark:border-zinc-700/50 px-3 py-2 transition-opacity duration-200"
                            :class="rekapVisible ? 'opacity-100' : 'opacity-0'">
                            <span class="text-xs font-extrabold text-slate-800 dark:text-zinc-100 truncate"
                                x-text="rekapItems[rekapIdx]?.name ?? ''"></span>
                            <div class="flex flex-wrap items-center justify-end gap-1 shrink-0 text-[10px] font-bold">
                                <template x-if="(rekapItems[rekapIdx]?.telat ?? 0) > 0">
                                    <span class="px-1.5 py-0.5 rounded-md bg-orange-100 text-orange-700"
                                        x-text="rekapItems[rekapIdx].telat + 'x Telat'"></span>
                                </template>
                                <template x-if="(rekapItems[rekapIdx]?.alpa ?? 0) > 0">
                                    <span class="px-1.5 py-0.5 rounded-md bg-rose-100 text-rose-700"
                                        x-text="rekapItems[rekapIdx].alpa + 'x Alpa'"></span>
                                </template>
                                <template x-if="(rekapItems[rekapIdx]?.tdk_pulang ?? 0) > 0">
                                    <span class="px-1.5 py-0.5 rounded-md bg-amber-100 text-amber-800"
                                        x-text="rekapItems[rekapIdx].tdk_pulang + 'x Tdk Absen Pulang'"></span>
                                </template>
                                <template x-if="(rekapItems[rekapIdx]?.izin ?? 0) > 0">
                                    <span class="px-1.5 py-0.5 rounded-md bg-sky-100 text-sky-700"
                                        x-text="rekapItems[rekapIdx].izin + 'x Izin'"></span>
                                </template>
                            </div>
                        </div>
                    </template>

                    <template x-if="rekapItems.length > 0 && showAllRekap">
                        <div class="max-h-60 overflow-y-auto space-y-1.5 pr-1">
                            <template x-for="(rk, rIdx) in rekapItems" :key="rIdx">
                                <div
                                    class="flex items-center justify-between gap-2 rounded-xl bg-slate-50 dark:bg-zinc-800/60 border border-slate-200/50 dark:border-zinc-700/40 px-3 py-1.5">
                                    <span class="text-xs font-bold text-slate-800 dark:text-zinc-100 truncate"
                                        x-text="rk.name"></span>
                                    <div
                                        class="flex flex-wrap items-center justify-end gap-1 shrink-0 text-[10px] font-bold">
                                        <template x-if="rk.telat > 0">
                                            <span class="px-1.5 py-0.5 rounded-md bg-orange-100 text-orange-700"
                                                x-text="rk.telat + 'x Telat'"></span>
                                        </template>
                                        <template x-if="rk.alpa > 0">
                                            <span class="px-1.5 py-0.5 rounded-md bg-rose-100 text-rose-700"
                                                x-text="rk.alpa + 'x Alpa'"></span>
                                        </template>
                                        <template x-if="rk.tdk_pulang > 0">
                                            <span class="px-1.5 py-0.5 rounded-md bg-amber-100 text-amber-800"
                                                x-text="rk.tdk_pulang + 'x Tdk Absen Pulang'"></span>
                                        </template>
                                        <template x-if="rk.izin > 0">
                                            <span class="px-1.5 py-0.5 rounded-md bg-sky-100 text-sky-700"
                                                x-text="rk.izin + 'x Izin'"></span>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>
            </div>

            <!-- 2. RINGKASAN ABSENSI HARI INI (SEMUA PEGAWAI) -->
            @php
                $pegawaiAktifAll = $pegawaiTickerAll;
                $absenHariIniAll = $absenTickerAll;

                $statGroups = [
                    'masuk' => [
                        'label' => 'Absen Masuk',
                        'bg' => 'text-white shadow-sm',
                        'gradient' => 'linear-gradient(135deg, #10b981 0%, #059669 100%)',
                        'items' => [],
                    ],
                    'pulang' => [
                        'label' => 'Absen Pulang',
                        'bg' => 'text-white shadow-sm',
                        'gradient' => 'linear-gradient(135deg, #14b8a6 0%, #0f766e 100%)',
                        'items' => [],
                    ],
                    'terlambat' => [
                        'label' => 'Terlambat',
                        'bg' => 'text-white shadow-sm',
                        'gradient' => 'linear-gradient(135deg, #f97316 0%, #c2410c 100%)',
                        'items' => [],
                    ],
                    'belum_absen' => [
                        'label' => 'Belum Absen',
                        'bg' => 'text-white shadow-sm',
                        'gradient' => 'linear-gradient(135deg, #f59e0b 0%, #b45309 100%)',
                        'items' => [],
                    ],
                    'wfh' => [
                        'label' => 'WFH',
                        'bg' => 'text-white shadow-sm',
                        'gradient' => 'linear-gradient(135deg, #06b6d4 0%, #0e7490 100%)',
                        'items' => [],
                    ],
                    'cuti' => [
                        'label' => 'Cuti',
                        'bg' => 'text-white shadow-sm',
                        'gradient' => 'linear-gradient(135deg, #8b5cf6 0%, #6d28d9 100%)',
                        'items' => [],
                    ],
                    'izin' => [
                        'label' => 'Izin',
                        'bg' => 'text-white shadow-sm',
                        'gradient' => 'linear-gradient(135deg, #0ea5e9 0%, #0369a1 100%)',
                        'items' => [],
                    ],
                    'tanpa_keterangan' => [
                        'label' => 'Tanpa Keterangan',
                        'bg' => 'text-white shadow-sm',
                        'gradient' => 'linear-gradient(135deg, #f43f5e 0%, #be123c 100%)',
                        'items' => [],
                    ],
                ];

                foreach ($pegawaiAktifAll as $pgw) {
                    if (strtolower((string) ($pgw->status_kerja ?? '')) === 'wfh') {
                        $statGroups['wfh']['items'][] = ['name' => $pgw->name, 'info' => 'WFH'];
                    }
                    $ab = $absenHariIniAll->get($pgw->id);
                    $stVal =
                        $ab?->status instanceof \BackedEnum
                            ? (string) $ab->status->value
                            : (string) ($ab?->status ?? '');
                    $jamMasuk = $ab?->jam_masuk ? substr((string) $ab->jam_masuk, 0, 5) : '';
                    $jamPulang = $ab?->jam_pulang ? substr((string) $ab->jam_pulang, 0, 5) : '';

                    if ($jamMasuk !== '' || in_array($stVal, ['hadir', 'terlambat'], true)) {
                        $statGroups['masuk']['items'][] = [
                            'name' => $pgw->name,
                            'info' => $jamMasuk ?: ucfirst($stVal),
                        ];
                    }
                    if ($jamPulang !== '') {
                        $statGroups['pulang']['items'][] = ['name' => $pgw->name, 'info' => $jamPulang];
                    }
                    if ($stVal === 'terlambat') {
                        $statGroups['terlambat']['items'][] = [
                            'name' => $pgw->name,
                            'info' => $jamMasuk ?: 'Terlambat',
                        ];
                    }

                    if ($stVal === 'cuti') {
                        $statGroups['cuti']['items'][] = ['name' => $pgw->name, 'info' => 'Cuti'];
                    } elseif (in_array($stVal, ['izin', 'sakit', 'dinas_luar', 'dl'], true)) {
                        $statGroups['izin']['items'][] = [
                            'name' => $pgw->name,
                            'info' => ucfirst(str_replace('_', ' ', $stVal)),
                        ];
                    } elseif (in_array($stVal, ['alpa', 'alpha', 'tidak_hadir'], true)) {
                        $statGroups['tanpa_keterangan']['items'][] = [
                            'name' => $pgw->name,
                            'info' => 'Tanpa Keterangan',
                        ];
                    } elseif ($jamMasuk === '' && !in_array($stVal, ['hadir', 'terlambat'], true)) {
                        $statGroups['belum_absen']['items'][] = ['name' => $pgw->name, 'info' => 'Belum absen'];
                    }
                }
            @endphp
            <section x-data="{ activeStatKey: null }" class="space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-1 px-0.5">
                    <span class="text-xs font-extrabold text-slate-700 dark:text-slate-200">Ringkasan Absensi Hari
                        Ini</span>
                    <span class="text-[11px] text-slate-400">Ketuk kartu untuk lihat pegawai</span>
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    @foreach ($statGroups as $key => $grp)
                        <button type="button" @click="activeStatKey = '{{ $key }}'"
                            style="background: {{ $grp['gradient'] }}; border-color: transparent; color: #ffffff;"
                            class="{{ $loop->last ? 'col-span-2' : '' }} rounded-2xl border p-3 text-left shadow-sm active:scale-[0.98] transition cursor-pointer {{ $grp['bg'] }}">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-extrabold">{{ $grp['label'] }}</span>
                                <span class="text-base font-black font-mono">{{ count($grp['items']) }}</span>
                            </div>
                        </button>
                    @endforeach
                </div>

                <div x-show="activeStatKey !== null" x-cloak
                    class="fixed inset-0 z-[999] flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs"
                    @click.self="activeStatKey = null">
                    <div
                        class="w-full max-w-md rounded-3xl bg-white dark:bg-zinc-900 p-4 shadow-xl border border-slate-200 dark:border-zinc-800 max-h-[75vh] flex flex-col">
                        <div
                            class="flex items-center justify-between pb-2 border-b border-slate-100 dark:border-zinc-800">
                            <h3 class="text-sm font-extrabold text-slate-800 dark:text-white"
                                x-text="activeStatKey ? ({ masuk: 'Absen Masuk', pulang: 'Absen Pulang', terlambat: 'Terlambat', belum_absen: 'Belum Absen', wfh: 'Pegawai WFH', cuti: 'Cuti', izin: 'Izin', tanpa_keterangan: 'Tanpa Keterangan' }[activeStatKey]) : ''">
                            </h3>
                            <button type="button" @click="activeStatKey = null"
                                class="w-7 h-7 rounded-full bg-slate-100 dark:bg-zinc-800 text-slate-600 flex items-center justify-center text-xs cursor-pointer">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>
                        <div class="overflow-y-auto divide-y divide-slate-100 dark:divide-zinc-800 mt-2">
                            @foreach ($statGroups as $key => $grp)
                                <template x-if="activeStatKey === '{{ $key }}'">
                                    <div>
                                        @forelse ($grp['items'] as $row)
                                            <div class="py-2 flex items-center justify-between gap-2 text-xs">
                                                <span
                                                    class="font-bold text-slate-800 dark:text-zinc-200">{{ $row['name'] }}</span>
                                                <span
                                                    class="font-mono text-[11px] text-slate-500 shrink-0">{{ $row['info'] }}</span>
                                            </div>
                                        @empty
                                            <div class="py-6 text-center text-xs text-slate-400">Tidak ada pegawai.
                                            </div>
                                        @endforelse
                                    </div>
                                </template>
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>

            <!-- 3. STATUS PRESENSI HARI INI -->
            @if ($infoLiburHariIni['is_libur'] && !$hariIni['sudah_masuk'] && !$modeSimulasi)
                <div
                    class="rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200/80 dark:border-rose-800/60 p-4 flex items-center gap-3 shadow-sm">
                    <div
                        class="w-11 h-11 rounded-xl bg-rose-500/15 text-rose-600 dark:text-rose-400 flex items-center justify-center text-lg shrink-0">
                        <i class="fa-solid fa-calendar-xmark"></i>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="text-sm font-extrabold text-rose-900 dark:text-rose-200">
                            {{ $infoLiburHariIni['label'] }}
                        </div>
                        <div class="text-[13px] text-rose-700/90 dark:text-rose-300/80 font-medium">
                            {{ $infoLiburHariIni['keterangan'] }}</div>
                    </div>
                </div>
            @elseif (!$hariIni['sudah_masuk'])
                @if ($hariIni['belum_buka_masuk'] && !$modeSimulasi)
                    <div aria-disabled="true"
                        class="rounded-2xl bg-slate-200/80 dark:bg-zinc-800/90 border border-slate-300/80 dark:border-zinc-700 text-slate-500 dark:text-zinc-400 p-4 flex items-center gap-3 opacity-75 cursor-not-allowed select-none">
                        <div
                            class="w-11 h-11 rounded-xl bg-slate-300/60 dark:bg-zinc-700/70 flex items-center justify-center text-lg shrink-0 text-slate-500 dark:text-zinc-400">
                            <i class="fa-solid fa-clock"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="text-sm font-extrabold">Absen Masuk Belum Dibuka</div>
                            <div class="text-[13px] font-medium truncate">
                                Dibuka pukul {{ $hariIni['buka_masuk'] }} WIB
                            </div>
                        </div>
                        <i class="fa-solid fa-lock text-xs opacity-60"></i>
                    </div>
                @elseif ($hariIni['lewat_batas_masuk'] && !$modeSimulasi)
                    <div aria-disabled="true"
                        class="rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/60 text-rose-700 dark:text-rose-300 p-4 flex items-center gap-3 opacity-85 cursor-not-allowed select-none">
                        <div
                            class="w-11 h-11 rounded-xl bg-rose-500/15 flex items-center justify-center text-lg shrink-0 text-rose-600 dark:text-rose-400">
                            <i class="fa-solid fa-lock"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="text-sm font-extrabold">Batas Absen Masuk Terlewat</div>
                            <div class="text-[13px] font-medium">
                                Jadwal absen masuk ({{ $hariIni['tutup_masuk'] }} WIB) telah berakhir.
                            </div>
                        </div>
                        <i class="fa-solid fa-ban text-xs opacity-60"></i>
                    </div>
                @else
                    <a href="{{ route('mobile.absensi') }}" wire:navigate
                        class="rounded-2xl bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500 text-white p-4 flex items-center gap-3 shadow-md shadow-amber-900/15 active:scale-[0.98] transition-transform">
                        <div
                            class="w-11 h-11 rounded-xl bg-white/15 border border-white/25 flex items-center justify-center text-lg shrink-0 text-white">
                            <i class="fa-solid fa-fingerprint"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="text-sm font-extrabold">Anda Belum Ambil Absen Masuk</div>
                            <div class="text-[13px] text-amber-50 font-medium truncate">
                                Ketuk untuk ambil absen sebelum {{ $hariIni['tutup_masuk'] }} WIB
                            </div>
                        </div>
                        <i class="fa-solid fa-chevron-right text-xs text-white/80"></i>
                    </a>
                @endif
            @elseif (!$hariIni['sudah_pulang'] && now()->format('H:i') >= ($hariIni['jam_pulang_resmi'] ?? '16:00'))
                <a href="{{ route('mobile.absensi') }}" wire:navigate
                    class="rounded-2xl bg-gradient-to-r from-[#0F172A] via-[#0369A1] to-[#0284C7] text-white p-4 flex items-center gap-3 shadow-md shadow-sky-900/15 active:scale-[0.98] transition-transform">
                    <div
                        class="w-11 h-11 rounded-xl bg-white/15 border border-white/20 flex items-center justify-center text-lg shrink-0 text-white">
                        <i class="fa-solid fa-clock"></i>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="text-sm font-extrabold">Belum Ambil Absen Pulang</div>
                        <div class="text-[13px] text-sky-100 font-medium truncate">
                            Masuk {{ substr((string) $hariIni['jam_masuk'], 0, 5) }} WIB &bull; Jadwal pulang
                            {{ $hariIni['jam_pulang_resmi'] }} WIB
                        </div>
                    </div>
                    <i class="fa-solid fa-chevron-right text-xs text-sky-200"></i>
                </a>
            @else
                <div
                    class="rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200/80 dark:border-emerald-800/60 p-4 flex items-center gap-3 shadow-sm">
                    <div
                        class="w-11 h-11 rounded-xl bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 flex items-center justify-center text-lg shrink-0">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>
                    <div class="min-w-0 flex-1">
                        @if (!empty($hariIni['jam_pulang']))
                            <div class="text-sm font-extrabold text-emerald-900 dark:text-emerald-200">Presensi Hari
                                Ini Lengkap
                            </div>
                            <div class="text-[13px] text-emerald-700/90 dark:text-emerald-300/80 font-medium truncate">
                                Masuk {{ substr((string) $hariIni['jam_masuk'], 0, 5) }} WIB &bull; Pulang
                                {{ substr((string) $hariIni['jam_pulang'], 0, 5) }} WIB
                            </div>
                        @else
                            <div class="text-sm font-extrabold text-emerald-900 dark:text-emerald-200">Sudah Absen
                                Masuk
                            </div>
                            <div class="text-[13px] text-emerald-700/90 dark:text-emerald-300/80 font-medium truncate">
                                Masuk {{ substr((string) $hariIni['jam_masuk'], 0, 5) }} WIB &bull; Jadwal pulang
                                {{ $hariIni['jam_pulang_resmi'] ?? '16:00' }} WIB
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            @include('livewire.mobile.dashboard.partials.riwayat-dan-surat-tugas')
            @include('livewire.mobile.dashboard.partials.modals')
        </div>
