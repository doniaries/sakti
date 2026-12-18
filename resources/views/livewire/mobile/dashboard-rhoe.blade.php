@php
    $aksiUtama = !$hariIni['sudah_masuk'] ? 'masuk' : (!$hariIni['sudah_pulang'] ? 'pulang' : 'selesai');
@endphp

<div wire:poll.visible.60s x-data="{
    avatarPreview: false,
    notifSheet: false,
    suratTugasSheet: false,
    konfirmasiSuccessModal: false,
    logoutConfirmModal: false,
    remindConfirmModal: false,
    jam: '{{ now('Asia/Jakarta')->format('H:i') }}',
    detik: '{{ now('Asia/Jakarta')->format('s') }}',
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
        $nowWib = now('Asia/Jakarta');
        $hour = (int) $nowWib->format('H');
        $hourFloat = $hour + ((int) $nowWib->format('i')) / 60;
        $isDaytime = $hourFloat >= 6 && $hourFloat <= 18;
        $skyProgress = $isDaytime
            ? ($hourFloat - 6) / 12
            : (($hourFloat >= 18 ? $hourFloat - 18 : $hourFloat + 6) / 12);
        $skyLeftPct = round(68 + ($skyProgress * 22), 1);
        $skyTopPx = round(38 - (sin($skyProgress * M_PI) * 26), 1);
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
            @if ($isDaytime)
                <div aria-hidden="true"
                    style="left: {{ $skyLeftPct }}%; top: {{ $skyTopPx }}px;"
                    class="absolute z-0 -translate-x-1/2 -translate-y-1/4 w-14 h-14 flex items-center justify-center pointer-events-none">
                    <div style="background: radial-gradient(circle, rgba(253,224,71,0.42) 0%, rgba(251,191,36,0.16) 45%, rgba(251,191,36,0) 72%);"
                        class="absolute inset-0 rounded-full"></div>
                    <svg class="w-11 h-11 text-amber-200/75" viewBox="0 0 48 48" fill="none">
                        <g stroke="currentColor" stroke-width="1.6" stroke-linecap="round">
                            <line x1="24" y1="3" x2="24" y2="8" />
                            <line x1="24" y1="40" x2="24" y2="45" />
                            <line x1="3" y1="24" x2="8" y2="24" />
                            <line x1="40" y1="24" x2="45" y2="24" />
                            <line x1="9.2" y1="9.2" x2="12.8" y2="12.8" />
                            <line x1="35.2" y1="35.2" x2="38.8" y2="38.8" />
                            <line x1="38.8" y1="9.2" x2="35.2" y2="12.8" />
                            <line x1="12.8" y1="35.2" x2="9.2" y2="38.8" />
                        </g>
                        <defs>
                            <linearGradient id="saktiSunGrad" x1="14" y1="14" x2="34" y2="34" gradientUnits="userSpaceOnUse">
                                <stop stop-color="#FEF08A" />
                                <stop offset="1" stop-color="#F59E0B" />
                            </linearGradient>
                        </defs>
                        <circle cx="24" cy="24" r="10.5" fill="url(#saktiSunGrad)" />
                    </svg>
                </div>
            @else
                <div aria-hidden="true"
                    style="left: {{ $skyLeftPct }}%; top: {{ $skyTopPx }}px;"
                    class="absolute z-0 -translate-x-1/2 -translate-y-1/4 w-14 h-14 flex items-center justify-center pointer-events-none">
                    <div style="background: radial-gradient(circle, rgba(224,242,254,0.34) 0%, rgba(186,230,253,0.12) 48%, rgba(186,230,253,0) 74%);"
                        class="absolute inset-0 rounded-full"></div>
                    <svg class="w-10 h-10" viewBox="0 0 48 48" fill="none">
                        <defs>
                            <linearGradient id="saktiMoonGrad" x1="14" y1="12" x2="34" y2="36" gradientUnits="userSpaceOnUse">
                                <stop stop-color="#F8FAFC" />
                                <stop offset="1" stop-color="#BAE6FD" />
                            </linearGradient>
                        </defs>
                        <circle cx="11" cy="14" r="1.2" fill="#E0F2FE" opacity="0.85" />
                        <circle cx="38" cy="11" r="1.5" fill="#FEF08A" opacity="0.85" />
                        <circle cx="40" cy="30" r="1" fill="#E0F2FE" opacity="0.7" />
                        <path d="M28.5 13.2A11.5 11.5 0 1 0 36.8 31.8A9.2 9.2 0 0 1 28.5 13.2Z"
                            fill="url(#saktiMoonGrad)" />
                    </svg>
                </div>
            @endif

            <!-- Top Brand Bar: Logo SAKTI + Kepanjangan -->
            <div class="w-full flex items-center justify-start sm:justify-center gap-2.5 mb-3 relative z-10">
                <img src="{{ asset('images/logo-instansi-96.png') }}" alt="SAKTI" decoding="async"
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
                            <i class="fa-solid fa-camera text-[8px]"></i>
                        </span>
                    </button>
                    <div class="min-w-0">
                        <div class="text-[13px] sm:text-sm text-sky-100 font-medium">{{ $sapaan }},</div>
                        <h1 class="text-sm sm:text-lg font-extrabold tracking-tight leading-snug">{{ $user->name }}
                        </h1>
                    </div>
                </div>
                <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
                    <div class="flex items-center gap-1.5 px-2 py-1 rounded-xl bg-white/95 shadow-sm border border-white/60 shrink-0">
                        <img src="{{ asset('images/berakhlak-header.webp') }}" alt="BerAKHLAK" decoding="async"
                            class="h-4 sm:h-5 w-auto object-contain">
                        <span class="w-px h-4 bg-slate-200"></span>
                        <img src="{{ asset('images/bangga-melayani-bangsa.png') }}" alt="#BanggaMelayaniBangsa" decoding="async"
                            class="h-5 sm:h-6 w-auto object-contain">
                    </div>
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
                            <i class="fa-solid text-base"
                                :class="(isNative && !perms.notification) ? 'fa-bell-slash text-rose-300' :
                                'fa-bell {{ $unreadNotifCount > 0 ? 'text-amber-300' : 'text-white' }}'"></i>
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
                    </div>
                    @if ($unreadNotifCount > 0)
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
                    class="min-w-0 md:absolute md:left-1/2 md:-translate-x-1/2 md:-top-4 md:text-center bg-slate-950/25 backdrop-blur-md border border-white/25 rounded-2xl px-4 py-2 shadow-lg shadow-sky-950/15">
                    @php
                        $statusKerjaLabel = $user->isWfhHariIni() ? 'WFH' : 'WFO';
                    @endphp
                    <div
                        class="text-[12px] text-sky-100/90 font-semibold tracking-wide flex items-center gap-1.5 md:justify-center">
                        <span class="text-amber-200">{{ now()->translatedFormat('l, d M Y') }}</span>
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
                    'module' => 'presensi',
                    'icon' => 'fingerprint',
                    'label' => 'Presensi',
                    'color' => 'bg-emerald-500 text-white shadow-md',
                    'gradient' => 'linear-gradient(135deg, #10b981 0%, #059669 100%)',
                ],
                [
                    'route' => 'mobile.lhk.index',
                    'module' => 'lhk',
                    'icon' => 'edit_note',
                    'label' => 'LHK',
                    'color' => 'bg-sky-500 text-white shadow-md',
                    'gradient' => 'linear-gradient(135deg, #0ea5e9 0%, #2563eb 100%)',
                ],
                [
                    'route' => 'mobile.izin.index',
                    'module' => 'izin',
                    'icon' => 'mark_email_read',
                    'label' => 'Izin & Cuti',
                    'count' => $menuCounts['izin'] ?? 0,
                    'color' => 'bg-amber-500 text-white shadow-md',
                    'gradient' => 'linear-gradient(135deg, #f59e0b 0%, #ea580c 100%)',
                ],
                [
                    'route' => 'mobile.riwayat',
                    'module' => 'riwayat',
                    'icon' => 'history',
                    'label' => 'Riwayat',
                    'color' => 'bg-violet-500 text-white shadow-md',
                    'gradient' => 'linear-gradient(135deg, #8b5cf6 0%, #6d28d9 100%)',
                ],
                [
                    'route' => 'mobile.statistik-absensi',
                    'module' => 'statistik',
                    'icon' => 'bar_chart',
                    'label' => 'Statistik',
                    'color' => 'bg-teal-500 text-white shadow-md',
                    'gradient' => 'linear-gradient(135deg, #14b8a6 0%, #0d9488 100%)',
                ],
                [
                    'route' => 'mobile.disiplin',
                    'params' => (!empty($kasusDisiplinAktif) && $kasusDisiplinAktif->isNotEmpty()) ? ['tab' => 'kasus'] : [],
                    'module' => 'pembinaan_disiplin',
                    'icon' => 'verified_user',
                    'image' => asset('images/berakhlak-logo.png'),
                    'label' => 'BerAKHLAK',
                    'count' => !empty($kasusDisiplinAktif) ? $kasusDisiplinAktif->count() : 0,
                    'color' => 'bg-white text-rose-700 shadow-md',
                    'gradient' => 'linear-gradient(135deg, #ffffff 0%, #f8fafc 100%)',
                ],
                [
                    'route' => 'mobile.hari-libur',
                    'module' => 'hari_libur',
                    'icon' => 'event_busy',
                    'label' => 'Hari Libur',
                    'color' => 'bg-rose-500 text-white shadow-md',
                    'gradient' => 'linear-gradient(135deg, #f43f5e 0%, #e11d48 100%)',
                ],
                [
                    'route' => 'mobile.lhk.bank-aktivitas',
                    'module' => 'bank_aktivitas',
                    'icon' => 'inventory_2',
                    'label' => 'Bank Aktivitas',
                    'count' => $menuCounts['bank_aktivitas'] ?? 0,
                    'color' => 'bg-indigo-500 text-white shadow-md',
                    'gradient' => 'linear-gradient(135deg, #6366f1 0%, #4338ca 100%)',
                ],
                [
                    'route' => 'mobile.reputasi',
                    'module' => 'reputasi',
                    'icon' => 'military_tech',
                    'label' => 'Reputasi',
                    'color' => 'bg-amber-500 text-white shadow-md',
                    'gradient' => 'linear-gradient(135deg, #fbbf24 0%, #d97706 100%)',
                ],
                [
                    'route' => 'mobile.agenda',
                    'module' => 'agenda',
                    'icon' => 'event_available',
                    'label' => 'Agenda',
                    'count' => $menuCounts['agenda'] ?? 0,
                    'color' => 'bg-cyan-500 text-white shadow-md',
                    'gradient' => 'linear-gradient(135deg, #06b6d4 0%, #0284c7 100%)',
                ],
                [
                    'route' => 'mobile.pegawai',
                    'module' => 'pegawai',
                    'icon' => 'groups',
                    'label' => 'Pegawai',
                    'count' => $menuCounts['pegawai'] ?? 0,
                    'color' => 'bg-teal-500 text-white shadow-md',
                    'gradient' => 'linear-gradient(135deg, #14b8a6 0%, #0f766e 100%)',
                ],
                [
                    'route' => 'mobile.persetujuan',
                    'module' => 'persetujuan',
                    'allow' => $user->isKepalaBidang(),
                    'roles' => [
                        'super_admin',
                        'superadmin',
                        'admin',
                        'admin_kepegawaian',
                        'admin_keuangan',
                        'pimpinan',
                        'kepala_dinas',
                        'kadis',
                        'sekretaris',
                        'kabid',
                        'kepala_bidang',
                        'atasan',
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
                    'Presensi', 'LHK', 'Izin & Cuti', 'Riwayat',
                    'Hari Libur', 'Bank Aktivitas', 'Reputasi', 'Agenda',
                    'Pegawai', 'Persetujuan', 'Surat Tugas'
                ],
                hidden: JSON.parse(localStorage.getItem('sakti_hidden_modules') || '[]'),
                order: JSON.parse(localStorage.getItem('sakti_dashboard_order') || 'null') || [
                    'Presensi', 'LHK', 'Izin & Cuti', 'Riwayat',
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
                            ((! empty($item['allow'])) || empty($item['roles']) || $user->hasAnyRole($item['roles'])))
                        @php
                            $isDisabledPresensi =
                                $item['route'] === 'mobile.absensi' && $infoLiburHariIni['is_libur'] && !$modeSimulasi;
                        @endphp
                        @if ($isDisabledPresensi)
                            <div x-show="!hidden.includes('{{ $item['module'] ?? '' }}')"
                                :style="{ order: getOrder(@js($item['label'])) }" aria-disabled="true"
                                title="{{ $infoLiburHariIni['label'] ?? 'Bukan Jadwal Kerja' }}"
                                class="flex flex-col items-center gap-1.5 opacity-75 cursor-not-allowed select-none">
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
                                href="{{ route($item['route'], $item['params'] ?? []) }}" wire:navigate.hover x-data="{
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
                                <div style="background: {{ $item['gradient'] ?? 'linear-gradient(135deg, #ec4899 0%, #be185d 100%)' }}; color: #ffffff; border-radius: 16px;"
                                    class="relative w-14 h-14 md:w-16 md:h-16 shadow-md flex items-center justify-center transition-transform {{ !empty($item['image']) ? 'border border-zinc-200/80 p-1.5' : '' }}">
                                    @if (!empty($item['image']))
                                        <img src="{{ $item['image'] }}" alt="{{ $item['label'] }}" class="w-full h-full object-contain">
                                    @else
                                        <span class="material-symbols-rounded text-[28px] md:text-[32px]"
                                            style="font-variation-settings: 'FILL' 1, 'wght' 500;">{{ $item['icon'] }}</span>
                                    @endif
                                    @if (($item['count'] ?? 0) > 0)
                                        @if (($item['module'] ?? '') === 'pegawai')
                                            <span style="position: absolute; top: -6px; right: -6px;"
                                                class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full bg-blue-600 text-white text-[10px] font-extrabold shadow-md ring-2 ring-white dark:ring-zinc-900">
                                                {{ $item['count'] }}
                                            </span>
                                        @elseif (in_array(($item['module'] ?? ''), ['pembinaan_disiplin', 'persetujuan', 'izin', 'agenda', 'surat_tugas'], true))
                                            <span style="position: absolute; top: -6px; right: -6px;"
                                                class="inline-flex items-center justify-center min-w-[20px] h-5">
                                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-500 opacity-75"></span>
                                                <span class="relative inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full bg-rose-600 text-white text-[10px] font-extrabold shadow-md ring-2 ring-white dark:ring-zinc-900">
                                                    {{ $item['count'] }}
                                                </span>
                                            </span>
                                        @else
                                            <span x-show="isUnseen" x-cloak style="position: absolute; top: -6px; right: -6px;"
                                                class="inline-flex items-center justify-center min-w-[20px] h-5">
                                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-500 opacity-75"></span>
                                                <span class="relative inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full bg-rose-600 text-white text-[10px] font-extrabold shadow-md ring-2 ring-white dark:ring-zinc-900"
                                                    x-text="currentCount > 99 ? '99+' : currentCount">
                                                </span>
                                            </span>
                                        @endif
                                    @endif
                                </div>
                                <span
                                    class="text-xs md:text-sm font-bold text-slate-700 dark:text-zinc-200 text-center leading-tight">{{ $item['label'] }}</span>
                            </a>
                        @endif
                    @endif
                @endforeach
                @if (Route::has('mobile.dinas-luar'))
                    <a href="{{ route('mobile.dinas-luar') }}" wire:navigate.hover
                        class="flex flex-col items-center gap-1.5 active:scale-95 transition-transform">
                        <div style="background: linear-gradient(135deg, #6366f1 0%, #4338ca 100%); color: #ffffff; border-radius: 16px;"
                            class="relative w-14 h-14 md:w-16 md:h-16 shadow-md flex items-center justify-center transition-transform">
                            <span class="material-symbols-rounded text-[28px] md:text-[32px]"
                                style="font-variation-settings: 'FILL' 1, 'wght' 500;">luggage</span>
                        </div>
                        <span
                            class="text-xs md:text-sm font-bold text-slate-700 dark:text-zinc-200 text-center leading-tight">Dinas
                            Luar</span>
                    </a>
                @endif
                @if (Route::has('mobile.surat-tugas.index'))
                    <a href="{{ route('mobile.surat-tugas.index') }}" wire:navigate.hover
                        class="flex flex-col items-center gap-1.5 active:scale-95 transition-transform">
                        <div style="background: linear-gradient(135deg, #0ea5e9 0%, #0369a1 100%); color: #ffffff; border-radius: 16px;"
                            class="relative w-14 h-14 md:w-16 md:h-16 shadow-md flex items-center justify-center transition-transform">
                            <span class="material-symbols-rounded text-[28px] md:text-[32px]"
                                style="font-variation-settings: 'FILL' 1, 'wght' 500;">assignment</span>
                            @if (($menuCounts['surat_tugas'] ?? 0) > 0)
                                <span style="position: absolute; top: -6px; right: -6px;"
                                    class="inline-flex items-center justify-center min-w-[20px] h-5">
                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-500 opacity-75"></span>
                                    <span class="relative inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full bg-rose-600 text-white text-[10px] font-extrabold shadow-md ring-2 ring-white dark:ring-zinc-900">
                                        {{ $menuCounts['surat_tugas'] > 99 ? '99+' : $menuCounts['surat_tugas'] }}
                                    </span>
                                </span>
                            @endif
                        </div>
                        <span
                            class="text-xs md:text-sm font-bold text-slate-700 dark:text-zinc-200 text-center leading-tight">Surat
                            Tugas</span>
                    </a>
                @endif
            </div>
        </div>
    </section>

    <!-- Tombol Cepat Absen Masuk & Absen Pulang -->
    @php
        $dalamJadwalKerja = (($hariIni['is_hari_kerja'] ?? true) && ! ($hariIni['is_libur'] ?? false)) || ($modeSimulasi ?? false);
        $bisaAbsenMasuk = $dalamJadwalKerja
            && ! ($hariIni['sudah_masuk'] ?? false)
            && ((! ($hariIni['belum_buka_masuk'] ?? false) && ! ($hariIni['lewat_batas_masuk'] ?? false)) || ($modeSimulasi ?? false));
        $bisaAbsenPulang = $dalamJadwalKerja
            && ($hariIni['sudah_masuk'] ?? false)
            && ! ($hariIni['sudah_pulang'] ?? false)
            && (! ($hariIni['lewat_batas_pulang'] ?? false) || ($modeSimulasi ?? false));
    @endphp
    @php
        /** @var \App\Models\User|null $authUserDash */
        $authUserDash = auth()->user();
        $isAjudanDash = $authUserDash?->isAjudan() ?? false;
    @endphp
    @if ($isAjudanDash)
        <section class="rounded-2xl bg-gradient-to-r from-sky-600 to-indigo-600 text-white p-3.5 shadow-md flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0">
                <div class="text-xs font-extrabold">Absen Cepat Kepala Dinas</div>
                <div class="text-[11px] text-sky-100">
                    Masuk: <span class="font-bold text-white">{{ $kadisAbsenInfo['jam_masuk'] ?? '--:--' }}</span>
                    &bull;
                    Pulang: <span class="font-bold text-white">{{ $kadisAbsenInfo['jam_pulang'] ?? '--:--' }}</span>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <div class="w-32">
                    <x-mobile.date-picker
                        wire:model="kadisAbsenTanggal"
                        :max="now()->format('Y-m-d')"
                        buttonClass="w-full h-8 px-2.5 rounded-xl bg-white/95 text-slate-800 text-[11px] font-bold border-0"
                    />
                </div>
                <button type="button" wire:click="absenCepatKadis('masuk')" wire:loading.attr="disabled"
                    class="px-3 py-1.5 rounded-xl bg-white text-sky-700 text-xs font-extrabold shadow-xs active:scale-95 transition cursor-pointer">
                    Masuk
                </button>
                <button type="button" wire:click="absenCepatKadis('pulang')" wire:loading.attr="disabled"
                    class="px-3 py-1.5 rounded-xl bg-amber-400 text-slate-950 text-xs font-extrabold shadow-xs active:scale-95 transition cursor-pointer">
                    Pulang
                </button>
            </div>
        </section>
    @endif

    @if (\App\Models\PengaturanAplikasi::isModuleEnabled('card_tombol_absen') && ($bisaAbsenMasuk || $bisaAbsenPulang))
        <div class="grid {{ $bisaAbsenMasuk && $bisaAbsenPulang ? 'grid-cols-2' : 'grid-cols-1' }} gap-2.5">
            @if ($bisaAbsenMasuk)
                <a href="{{ route('mobile.absensi') }}" wire:navigate
                    style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: #ffffff;"
                    class="rounded-2xl p-3.5 shadow-sm flex items-center gap-2.5 active:scale-[0.98] transition-transform absen-shimmer absen-nudge">
                    <span class="w-9 h-9 rounded-xl bg-white/20 flex items-center justify-center shrink-0">
                        <span class="material-symbols-rounded text-[20px] absen-icon-bounce" style="font-variation-settings: 'FILL' 1, 'wght' 500;">login</span>
                    </span>
                    <div class="min-w-0">
                        <div class="text-xs font-extrabold leading-tight">Absen Masuk</div>
                        <div class="text-[11px] text-emerald-100 font-semibold truncate">
                            Ketuk untuk absen sebelum {{ $hariIni['tutup_masuk'] ?? '-' }} WIB
                        </div>
                    </div>
                </a>
            @endif
            @if ($bisaAbsenPulang)
                <a href="{{ route('mobile.absensi') }}" wire:navigate
                    style="background: linear-gradient(135deg, #ec4899 0%, #e11d48 100%); color: #ffffff;"
                    class="rounded-2xl p-3.5 shadow-sm flex items-center gap-2.5 active:scale-[0.98] transition-transform">
                    <span class="w-9 h-9 rounded-xl bg-white/20 flex items-center justify-center shrink-0">
                        <span class="material-symbols-rounded text-[20px]" style="font-variation-settings: 'FILL' 1, 'wght' 500;">logout</span>
                    </span>
                    <div class="min-w-0">
                        <div class="text-xs font-extrabold leading-tight">Absen Pulang</div>
                        <div class="text-[11px] text-rose-100 font-semibold truncate">
                            Masuk {{ $hariIni['jam_masuk'] ? \Carbon\Carbon::parse($hariIni['jam_masuk'])->format('H:i') . ' WIB' : '-' }} • Jadwal pulang {{ $hariIni['jam_pulang_resmi'] ?? '16:00' }} WIB • Ketuk untuk pulang
                        </div>
                    </div>
                </a>
            @endif
        </div>
    @endif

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
        $pegawaiTickerAll = $todaySnap['pegawai'] ?? collect();
        $absenTickerAll = $todaySnap['absen'];
        $tickerPegawai = [];
        $sudahJamMasuk = now()->format('H:i') >= ($hariIni['buka_masuk'] ?? '06:30');

        if ($sudahJamMasuk && empty($infoLiburHariIni) && ! ($hariIni['is_libur'] ?? false) && ! now()->isWeekend()) {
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
        openRekapModal: false,
        rekapModalTab: 'bulanan',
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
    }" x-show="items.length > 0" x-cloak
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
                        <div class="text-xs font-extrabold text-slate-800 dark:text-white leading-tight">Ringkasan
                            Absensi • {{ now()->translatedFormat('d M Y') }}</div>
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

            <template x-if="items.length > 0 && !showAllToday">
                <div class="min-h-[38px] flex items-center justify-between gap-2 rounded-xl bg-amber-50/80 dark:bg-amber-950/30 border border-amber-200/70 dark:border-amber-800/50 px-3 py-2 transition-opacity duration-200"
                    :class="visible ? 'opacity-100' : 'opacity-0'">
                    <span class="text-xs font-extrabold text-slate-900 dark:text-white tracking-tight truncate"
                        x-text="items[idx].name"></span>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold shrink-0" :class="items[idx].badge"
                        x-text="items[idx].kategori"></span>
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

        </div>

    @if (\App\Models\PengaturanAplikasi::isModuleEnabled('card_ringkasan_absensi'))
        @include('livewire.mobile.partials.dashboard-ringkasan-absensi')
    @endif

    @include('livewire.mobile.partials.dashboard-status-presensi')
</div>
