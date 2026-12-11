<div class="p-4 pb-28 flex flex-col min-h-[calc(100vh-100px)] space-y-3.5 text-zinc-900 dark:text-zinc-100"
    x-data="absensiApp()">
    <!-- Hero Biru Gradient Melengkung + Kartu Mengambang -->
    <section class="-mx-4 -mt-4"
        data-sim-jam="{{ $modeSimulasi && !empty($simulasiJamAktif) ? substr($simulasiJamAktif, 0, 5) : '' }}"
        x-data="{
            hh: '--',
            mm: '--',
            ss: '--',
            blink: true,
            isSimClock: {{ $modeSimulasi && !empty($simulasiJamAktif) ? 'true' : 'false' }},
            clockTimer: null,
            initClock() {
                const pad = (n) => String(n).padStart(2, '0');
                const update = () => {
                    const d = new Date();
                    const rawSim = (this.$el.dataset.simJam || '').trim();
                    const match = rawSim.match(/^(\d{1,2})[:.](\d{2})/);
                    if (match) {
                        this.hh = pad(match[1]);
                        this.mm = match[2];
                        this.isSimClock = true;
                    } else {
                        this.hh = pad(d.getHours());
                        this.mm = pad(d.getMinutes());
                        this.isSimClock = false;
                    }
                    this.ss = pad(d.getSeconds());
                    this.blink = !this.blink;
                };
                update();
                clearInterval(this.clockTimer);
                this.clockTimer = setInterval(update, 1000);
                document.addEventListener('livewire:navigating', () => clearInterval(this.clockTimer), { once: true });
            }
        }" x-init="initClock()">

        <div
            class="relative overflow-hidden rounded-b-[28px] bg-gradient-to-br from-[#0F172A] via-[#0369A1] to-[#0284C7] px-5 pt-5 pb-12 text-white shadow-lg shadow-sky-950/20">
            <div class="flex items-center justify-between">
                <h1 class="text-lg md:text-2xl font-extrabold tracking-tight">Presensi Kehadiran</h1>
                <div class="flex items-center gap-2 pl-3 border-l-2 border-amber-400">
                    <span
                        class="text-3xl md:text-4xl font-black leading-none tracking-tighter tabular-nums">{{ now()->format('d') }}</span>
                    <div class="leading-tight">
                        <div class="text-xs md:text-sm font-extrabold text-amber-300">{{ now()->translatedFormat('l') }}
                        </div>
                        <div class="text-xs md:text-xs font-semibold uppercase tracking-wider text-sky-100">
                            {{ now()->translatedFormat('M Y') }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div
            class="relative z-10 -mt-8 mx-4 rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 p-4 shadow-xl shadow-slate-900/10 ring-1 ring-slate-900/5 space-y-3.5">
            <!-- Status Hari Libur / Bukan Jadwal Kerja / Selesai -->
            @if ($isBukanJadwalKerja)
                <div
                    class="p-3 rounded-2xl bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-500/30 text-rose-800 dark:text-rose-300 text-xs md:text-sm text-center space-y-0.5">
                    <div class="font-extrabold">
                        <i class="fa-solid fa-calendar-xmark mr-1"></i> {{ $infoLiburHariIni['label'] }}
                    </div>
                    <p class="text-[11px] md:text-xs font-medium opacity-90">
                        {{ $infoLiburHariIni['keterangan'] }}
                    </p>
                </div>
            @elseif ($sudahMasuk && $sudahPulang)
                <div
                    class="p-2.5 rounded-2xl bg-emerald-50 dark:bg-emerald-500/15 border border-emerald-200 dark:border-emerald-500/30 text-emerald-700 dark:text-emerald-300 text-xs md:text-sm font-bold text-center">
                    <i class="fa-solid fa-circle-check mr-1"></i> Presensi Datang &amp; Pulang Hari Ini Selesai
                </div>
            @endif

            <!-- Row 1: Live Clock (Tengah & Besar), Jadwal Kerja & Jarak -->
            <div class="flex flex-col items-center text-center gap-2 py-1">
                @if ($modeSimulasi)
                    <div
                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-amber-100 dark:bg-amber-500/20 border border-amber-300 dark:border-amber-500/40 text-amber-800 dark:text-amber-300 text-xs md:text-xs font-extrabold">
                        <i class="fa-solid fa-flask"></i>
                        <span>{{ !empty($simulasiJamAktif) ? 'Jam Simulasi: ' . substr($simulasiJamAktif, 0, 5) . ' WIB' : 'Mode Simulasi (Jam Real-Time)' }}</span>
                    </div>
                @endif
                <div class="flex items-baseline justify-center gap-1.5">
                    <div class="flex items-center text-4xl md:text-5xl font-black font-mono tracking-tight leading-none tabular-nums"
                        :class="isSimClock ? 'text-amber-600 dark:text-amber-400' : 'text-zinc-900 dark:text-white'">
                        <span x-text="hh">--</span>
                        <span class="transition-opacity duration-300"
                            :class="blink ? 'opacity-100' : 'opacity-20'">:</span>
                        <span x-text="mm">--</span>
                        <span class="transition-opacity duration-300"
                            :class="blink ? 'opacity-100' : 'opacity-20'">:</span>
                        <span x-text="ss">--</span>
                    </div>
                    <span class="text-xs md:text-sm font-extrabold text-zinc-400 font-mono">WIB</span>
                </div>
                <div class="flex flex-wrap items-center justify-center gap-2">
                    <p class="text-[13px] md:text-sm text-zinc-500 dark:text-zinc-400 font-medium">
                        <i class="fa-regular fa-clock text-sky-500 mr-1"></i>Jadwal {{ $jamMasukResmi }} -
                        {{ $jamPulangResmi }} WIB
                    </p>
                    <button type="button" @click="detectPosition(true)" title="Ketuk untuk refresh GPS"
                        class="shrink-0 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs md:text-xs font-bold border cursor-pointer active:scale-95 transition"
                        :class="(isWfh || modeSimulasi) ?
                        'bg-emerald-50 border-emerald-200 text-emerald-700 dark:bg-emerald-500/15 dark:border-emerald-500/30 dark:text-emerald-300' :
                        (isWithinRadius === false ?
                            'bg-rose-50 border-rose-200 text-rose-700 dark:bg-rose-500/15 dark:border-rose-500/30 dark:text-rose-300' :
                            'bg-emerald-50 border-emerald-200 text-emerald-700 dark:bg-emerald-500/15 dark:border-emerald-500/30 dark:text-emerald-300'
                            )">
                        <i class="fa-solid fa-location-dot text-xs"></i>
                        <span
                            x-text="modeSimulasi ? ('Bebas Lokasi • ' + currentDistanceText) : (isWfh ? 'Bebas WFH' : (currentDistanceText + ' / ' + activeRadius + 'm'))">Cek
                            GPS...</span>
                    </button>
                </div>
            </div>

            <!-- Row 3: Ringkasan Status Absen Datang & Pulang -->
            <div class="grid grid-cols-2 gap-2.5">
                <div
                    class="rounded-2xl border px-3 py-3 text-center {{ $sudahMasuk ? 'bg-emerald-50/90 dark:bg-emerald-500/15 border-emerald-200 dark:border-emerald-500/30' : 'bg-amber-50/80 dark:bg-amber-500/15 border-amber-200 dark:border-amber-500/30' }}">
                    <span
                        class="text-xs md:text-xs uppercase tracking-wider font-extrabold inline-flex items-center gap-1 {{ $sudahMasuk ? 'text-emerald-700 dark:text-emerald-300' : 'text-amber-700 dark:text-amber-300' }}">
                        <i
                            class="fa-solid {{ $sudahMasuk ? 'fa-circle-check text-emerald-600' : 'fa-clock text-amber-500' }}"></i>
                        <span>Datang</span>
                    </span>
                    <span
                        class="mt-1 text-lg md:text-xl font-black font-mono block leading-tight {{ $sudahMasuk ? 'text-emerald-950 dark:text-emerald-200' : 'text-amber-800 dark:text-amber-200' }}">
                        {{ $sudahMasuk ? substr($absenHarian->jam_masuk, 0, 5) . ' WIB' : '--:--' }}
                    </span>
                </div>
                <div
                    class="rounded-2xl border px-3 py-3 text-center {{ $sudahPulang ? 'bg-sky-50/90 dark:bg-sky-500/15 border-sky-200 dark:border-sky-500/30' : 'bg-amber-50/80 dark:bg-amber-500/15 border-amber-200 dark:border-amber-500/30' }}">
                    <span
                        class="text-xs md:text-xs uppercase tracking-wider font-extrabold inline-flex items-center gap-1 {{ $sudahPulang ? 'text-sky-700 dark:text-sky-300' : 'text-amber-700 dark:text-amber-300' }}">
                        <i
                            class="fa-solid {{ $sudahPulang ? 'fa-check-double text-sky-600' : 'fa-clock text-amber-500' }}"></i>
                        <span>Pulang</span>
                    </span>
                    <span
                        class="mt-1 text-lg md:text-xl font-black font-mono block leading-tight {{ $sudahPulang ? 'text-sky-950 dark:text-sky-200' : 'text-amber-800 dark:text-amber-200' }}">
                        {{ $sudahPulang ? substr($absenHarian->jam_pulang, 0, 5) . ' WIB' : '--:--' }}
                    </span>
                </div>
            </div>

            <!-- Warning GPS jika belum diizinkan -->
            <template x-if="gpsWarning">
                <div
                    class="p-2.5 rounded-2xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 text-[13px] text-amber-800 dark:text-amber-300 flex items-center justify-between">
                    <div class="flex items-center space-x-1.5">
                        <i class="fa-solid fa-triangle-exclamation text-amber-500"></i>
                        <span>Izin lokasi browser nonaktif.</span>
                    </div>
                    <button type="button" @click="detectPosition(true)"
                        class="underline font-bold text-amber-700 dark:text-amber-200 cursor-pointer">Aktifkan</button>
                </div>
            </template>

            <!-- Baris 4: Admin Tools (Hanya Tampil Jika Role SuperAdmin / Admin Dinas) -->
            @if ($isAdmin)
                <div
                    class="pt-3 border-t border-zinc-100 dark:border-zinc-800 flex flex-wrap items-center justify-between gap-2 text-xs md:text-xs">
                    <span
                        class="font-bold text-amber-600 dark:text-amber-400 uppercase tracking-wider flex items-center">
                        <i class="fa-solid fa-screwdriver-wrench mr-1.5 text-xs"></i> Mode Admin
                    </span>
                    <div class="flex flex-wrap items-center gap-1.5">
                        @if ($user->hasAnyRole(['super_admin', 'superadmin']))
                            <button type="button" @click="simulasiModal = true"
                                class="px-2.5 py-1 {{ $modeSimulasi ? 'bg-emerald-500 text-white' : 'bg-indigo-600 hover:bg-indigo-700 text-white' }} font-extrabold rounded-lg shadow-md shadow-slate-900/5 transition-transform duration-150 ease-out active:scale-[0.96] flex items-center gap-1 cursor-pointer">
                                <i class="fa-solid fa-flask text-xs"></i>
                                <span>{{ $modeSimulasi ? 'Simulasi ON' : 'Mode Simulasi' }}</span>
                            </button>
                        @endif
                        <a href="{{ route('mobile.pengaturan-lokasi') }}" wire:navigate
                            class="px-2.5 py-1 bg-amber-400 hover:bg-amber-300 text-slate-950 font-extrabold rounded-lg shadow-md shadow-slate-900/5 transition-transform duration-150 ease-out active:scale-[0.96] flex items-center gap-1 cursor-pointer">
                            <i class="fa-solid fa-map-location-dot text-xs"></i>
                            <span>Atur Peta & Titik</span>
                        </a>
                        <button wire:click="simulasiResetMasuk"
                            class="px-2.5 py-1 bg-zinc-100 hover:bg-zinc-200 dark:bg-zinc-800 dark:hover:bg-zinc-700 text-zinc-700 dark:text-zinc-200 font-bold rounded-lg transition-transform duration-150 ease-out active:scale-[0.96] cursor-pointer"
                            title="Kosongkan presensi hari ini untuk uji ulang">
                            Reset Hari Ini
                        </button>
                    </div>
                </div>
            @endif
        </div>
    </section>

    @php
        $lokasiAktifUser = auth()->user()
            ? \App\Models\LokasiAbsen::allowedForUser(auth()->user())->get(['nama', 'latitude', 'longitude', 'radius_meter', 'tanggal_mulai', 'tanggal_selesai', 'jam_mulai', 'jam_selesai', 'wajib_di_lokasi'])
            : collect();
        $wajibDiLokasiTambahan = $lokasiAktifUser->contains('wajib_di_lokasi', true);
        $lokasiWajibList = $wajibDiLokasiTambahan
            ? $lokasiAktifUser->where('wajib_di_lokasi', true)->values()
            : $lokasiAktifUser;
        $baseLocations = $wajibDiLokasiTambahan
            ? collect()
            : collect([[
                'nama' => 'Kantor Utama',
                'lat' => (float) $officeLat,
                'lng' => (float) $officeLng,
                'radius' => (int) $maxRadius,
            ]]);
        $allowedLocationsPayload = $baseLocations->merge($lokasiWajibList->map(fn ($l): array => [
            'nama' => (string) $l->nama,
            'lat' => (float) $l->latitude,
            'lng' => (float) $l->longitude,
            'radius' => (int) $l->radius_meter,
        ]))->values();
    @endphp
    @if ($lokasiAktifUser->isNotEmpty())
        <div class="rounded-2xl {{ $wajibDiLokasiTambahan ? 'bg-amber-50 dark:bg-amber-900/20 border-amber-200/80 dark:border-amber-800/60' : 'bg-sky-50 dark:bg-sky-900/20 border-sky-200/80 dark:border-sky-800/60' }} border px-3.5 py-2.5 space-y-1.5">
            <div class="flex items-center justify-between gap-2 text-[11px] font-extrabold {{ $wajibDiLokasiTambahan ? 'text-amber-900 dark:text-amber-200' : 'text-sky-800 dark:text-sky-200' }}">
                <span class="flex items-center gap-1.5">
                    <i class="fa-solid fa-location-dot {{ $wajibDiLokasiTambahan ? 'text-amber-600' : 'text-sky-600' }}"></i>
                    <span>{{ $wajibDiLokasiTambahan ? 'Lokasi Absen Wajib Saat Ini (Kantor Dinonaktifkan)' : 'Lokasi Absen Aktif Hari Ini' }}</span>
                </span>
            </div>
            <div class="flex flex-wrap gap-1.5">
                @foreach ($lokasiWajibList as $lok)
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-white dark:bg-zinc-900 border border-sky-200/70 dark:border-sky-800 text-[10px] font-bold text-slate-700 dark:text-zinc-200">
                        {{ $lok->nama }} ({{ $lok->radius_meter }}m)
                        @if ($lok->tanggal_mulai || $lok->tanggal_selesai)
                            <span class="text-sky-600">&bull; {{ $lok->tanggal_mulai?->format('d/m/Y') ?? '...' }}</span>
                        @endif
                        @if ($lok->jam_mulai || $lok->jam_selesai)
                            <span class="text-amber-600">&bull; {{ $lok->jam_mulai ? substr($lok->jam_mulai, 0, 5) : '00:00' }}-{{ $lok->jam_selesai ? substr($lok->jam_selesai, 0, 5) : '23:59' }}</span>
                        @endif
                    </span>
                @endforeach
            </div>
        </div>
    @endif

    @include('livewire.mobile.absensi.partials.peta-gps')
    <!-- TOMBOL ABSEN MELAYANG (SAMAR & NONAKTIF DI LUAR RADIUS, JELAS & AKTIF DI DALAM RADIUS) -->
    @if ($isBukanJadwalKerja && !$modeSimulasi)
        <div wire:key="punch-libur" class="fixed bottom-[116px] inset-x-0 z-30 flex justify-center pointer-events-none px-4">
            <button type="button" disabled
                class="pointer-events-auto max-w-[360px] w-full py-3 px-5 rounded-full bg-rose-600/85 text-white font-extrabold text-xs md:text-sm shadow-lg border border-white/25 flex items-center justify-center gap-2 opacity-85 cursor-not-allowed">
                <i class="fa-solid fa-calendar-xmark text-sm"></i>
                <span>{{ $infoLiburHariIni['label'] ?? 'Bukan Jadwal Kerja' }}</span>
            </button>
        </div>
    @elseif ((!$isBukanJadwalKerja || $modeSimulasi) && !$sudahMasuk && !$lewatBatasMasuk && !$belumBukaMasuk)
        <div wire:key="punch-masuk-aktif" class="fixed bottom-[116px] inset-x-0 z-30 flex justify-center pointer-events-none px-4">
            <div class="pointer-events-auto max-w-[440px] w-full flex items-center gap-3">
                <button type="button" @click="detectPosition(true)"
                    :class="(!isWfh && !modeSimulasi && isWithinRadius === false) ? 'bg-amber-500 hover:bg-amber-600 ring-4 ring-amber-300/80 animate-pulse shadow-amber-500/40' : 'bg-sky-600 hover:bg-sky-700 shadow-sky-600/30'"
                    class="shrink-0 py-3 px-4 rounded-full active:scale-95 text-white font-extrabold text-xs md:text-sm shadow-xl border border-white/25 flex items-center justify-center gap-1.5 transition cursor-pointer"
                    title="Perbarui Lokasi GPS Sekarang">
                    <i class="fa-solid fa-crosshairs text-sm"></i>
                    <span x-text="(!isWfh && !modeSimulasi && isWithinRadius === false) ? 'Perbarui GPS!' : 'Perbarui GPS'"></span>
                </button>
                <button type="button" @click="doPunch('masuk')"
                    :disabled="loadingMasuk || (!isWfh && !modeSimulasi && isWithinRadius !== true)"
                    :class="(!isWfh && !modeSimulasi && isWithinRadius !== true) ?
                    'opacity-40 grayscale cursor-not-allowed' :
                    'opacity-100 cursor-pointer active:scale-95 hover:from-emerald-500 hover:to-teal-400'"
                    class="flex-1 py-3 px-4 rounded-full bg-gradient-to-r from-emerald-600 to-teal-500 text-white font-extrabold text-xs md:text-sm shadow-xl shadow-emerald-600/35 border border-white/25 flex items-center justify-center gap-2 transition-all duration-300">
                    <i x-show="!loadingMasuk" class="fa-solid fa-fingerprint text-sm"></i>
                    <i x-show="loadingMasuk" x-cloak class="fa-solid fa-circle-notch fa-spin text-sm"></i>
                    <span
                        x-text="loadingMasuk ? 'Memproses Absen Datang...' : ((!isWfh && !modeSimulasi && isWithinRadius !== true) ? 'Di Luar Radius' : 'Tap Absen Datang')"></span>
                </button>
            </div>
        </div>
    @elseif ((!$isBukanJadwalKerja || $modeSimulasi) && !$sudahMasuk && ($lewatBatasMasuk || $belumBukaMasuk))
        <div wire:key="punch-masuk-disabled" class="fixed bottom-[116px] inset-x-0 z-30 flex justify-center pointer-events-none px-4">
            <button type="button" disabled
                class="pointer-events-auto max-w-[360px] w-full py-3 px-5 rounded-full bg-slate-500 text-white font-extrabold text-xs md:text-sm shadow-lg border border-white/25 flex items-center justify-center gap-2 opacity-50 grayscale cursor-not-allowed">
                <i class="fa-solid fa-clock text-sm"></i>
                <span>{{ $belumBukaMasuk ? 'Absen Datang (Belum Buka)' : 'Absen Datang (Di Luar Jam)' }}</span>
            </button>
        </div>
    @elseif ($sudahMasuk && !$sudahPulang && !$belumJamPulang && !$lewatBatasPulang)
        <div wire:key="punch-pulang-aktif" class="fixed bottom-[116px] inset-x-0 z-30 flex justify-center pointer-events-none px-4">
            <div class="pointer-events-auto max-w-[440px] w-full flex items-center gap-3">
                <button type="button" @click="detectPosition(true)"
                    :class="(!isWfh && !modeSimulasi && isWithinRadius === false) ? 'bg-amber-500 hover:bg-amber-600 ring-4 ring-amber-300/80 animate-pulse shadow-amber-500/40' : 'bg-sky-600 hover:bg-sky-700 shadow-sky-600/30'"
                    class="shrink-0 py-3 px-4 rounded-full active:scale-95 text-white font-extrabold text-xs shadow-xl border border-white/25 flex items-center justify-center gap-1.5 transition cursor-pointer"
                    title="Perbarui Lokasi GPS Sekarang">
                    <i class="fa-solid fa-crosshairs text-sm"></i>
                    <span x-text="(!isWfh && !modeSimulasi && isWithinRadius === false) ? 'Perbarui GPS!' : 'Perbarui GPS'"></span>
                </button>
                <button type="button" @click="doPunch('pulang')"
                    :disabled="loadingPulang || (!isWfh && !modeSimulasi && isWithinRadius !== true)"
                    :class="(!isWfh && !modeSimulasi && isWithinRadius !== true) ?
                    'opacity-40 grayscale cursor-not-allowed' :
                    'opacity-100 cursor-pointer active:scale-95 hover:from-amber-400 hover:to-orange-400'"
                    class="flex-1 py-3 px-4 rounded-full bg-gradient-to-r from-amber-500 to-orange-500 text-white font-extrabold text-xs md:text-sm shadow-xl shadow-amber-500/35 border border-white/25 flex items-center justify-center gap-2 transition-all duration-300">
                    <i x-show="!loadingPulang" class="fa-solid fa-fingerprint text-sm"></i>
                    <i x-show="loadingPulang" x-cloak class="fa-solid fa-circle-notch fa-spin text-sm"></i>
                    <span
                        x-text="loadingPulang ? 'Memproses Absen Pulang...' : ((!isWfh && !modeSimulasi && isWithinRadius !== true) ? 'Di Luar Radius' : 'Tap Absen Pulang')"></span>
                </button>
            </div>
        </div>
    @elseif ($sudahMasuk && !$sudahPulang && ($belumJamPulang || $lewatBatasPulang))
        <div wire:key="punch-pulang-disabled" class="fixed bottom-[116px] inset-x-0 z-30 flex justify-center pointer-events-none px-4">
            <button type="button" disabled
                class="pointer-events-auto max-w-[360px] w-full py-3 px-5 rounded-full bg-slate-500 text-white font-extrabold text-xs md:text-sm shadow-lg border border-white/25 flex items-center justify-center gap-2 opacity-60 grayscale cursor-not-allowed">
                <i class="fa-solid fa-clock text-sm"></i>
                <span>{{ $belumJamPulang ? "Absen Pulang (Mulai {$jamPulangResmi} WIB)" : 'Absen Pulang (Waktu Berakhir)' }}</span>
            </button>
        </div>
    @endif

    <div class="flex flex-col items-center mt-auto pt-1 pb-16 text-slate-400 text-center">
        <p class="text-xs md:text-xs text-slate-400">Akurasi GPS tinggi diwajibkan untuk presensi kedinasan.</p>
    </div>

    @if ($user->hasAnyRole(['super_admin', 'superadmin']))
        <!-- POPUP MODAL MODE SIMULASI -->
        <div x-show="simulasiModal" x-cloak @keydown.escape.window="simulasiModal = false"
            class="fixed inset-0 z-[100] flex items-end sm:items-center justify-center p-3 sm:p-4 bg-slate-950/60 backdrop-blur-xs"
            @click.self="simulasiModal = false">
            <div
                class="w-full max-w-md bg-white dark:bg-zinc-900 rounded-3xl p-5 shadow-2xl border border-slate-200/90 dark:border-zinc-700/80 space-y-4">
                <div class="flex items-center justify-between pb-2.5 border-b border-slate-100 dark:border-zinc-800">
                    <div class="flex items-center gap-2">
                        <div
                            class="w-8 h-8 rounded-xl bg-indigo-50 dark:bg-indigo-500/15 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                            <i class="fa-solid fa-flask text-sm"></i>
                        </div>
                        <div>
                            <h3 class="font-extrabold text-slate-800 dark:text-white text-sm md:text-base">Mode
                                Simulasi Presensi</h3>
                            <p class="text-[13px] md:text-xs text-slate-500 dark:text-slate-400">Uji presensi tanpa
                                batas lokasi dengan jam server simulasi</p>
                        </div>
                    </div>
                    <button type="button" @click="simulasiModal = false"
                        class="w-8 h-8 rounded-full bg-slate-100 dark:bg-zinc-800 text-slate-500 flex items-center justify-center cursor-pointer">
                        <i class="fa-solid fa-xmark text-xs"></i>
                    </button>
                </div>

                <!-- Toggle Mode Simulasi Bebas Lokasi -->
                <div
                    class="flex items-center justify-between gap-3 p-3.5 rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50/70 dark:bg-zinc-800/50">
                    <div>
                        <div class="text-xs md:text-sm font-extrabold text-slate-800 dark:text-white">Mode Simulasi
                            Bebas Lokasi</div>
                        <div class="text-[13px] md:text-xs text-slate-500 dark:text-slate-400">Izinkan presensi tanpa
                            batasan radius geofencing kantor.</div>
                    </div>
                    <button type="button" wire:click="toggleModeSimulasi"
                        class="relative inline-flex h-7 w-12 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 {{ $modeSimulasi ? 'bg-sky-600' : 'bg-slate-300 dark:bg-zinc-600' }}">
                        <span
                            class="pointer-events-none inline-block h-6 w-6 transform rounded-full bg-white shadow-sm transition duration-200 {{ $modeSimulasi ? 'translate-x-5' : 'translate-x-0' }}"></span>
                    </button>
                </div>

                <!-- Simulasi Jam Aktif Server -->
                <div
                    class="p-3.5 rounded-2xl border border-amber-200 dark:border-amber-500/30 bg-amber-50/70 dark:bg-amber-500/10 space-y-3 {{ $modeSimulasi ? '' : 'opacity-50 pointer-events-none' }}">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <div class="text-xs md:text-sm font-extrabold text-amber-800 dark:text-amber-300">Simulasi
                                Jam Aktif Server</div>
                            <div class="text-[13px] md:text-xs text-amber-700/80 dark:text-amber-300/80">Kosongkan
                                untuk memakai jam server asli.</div>
                        </div>
                        <div class="w-28 shrink-0">
                            <x-mobile.time-picker wire:model.live="simulasiJamAktif"
                                buttonClass="w-full rounded-xl px-3 py-1.5 text-xs md:text-sm font-bold font-mono bg-white dark:bg-zinc-900 border border-amber-300 dark:border-amber-500/40 text-slate-800 dark:text-white" />
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        <button type="button" wire:click="setSimulasiJam('07:25')"
                            class="px-2.5 py-1.5 rounded-xl bg-white dark:bg-zinc-900 border border-amber-300/80 dark:border-amber-500/30 text-[13px] md:text-xs font-bold text-amber-800 dark:text-amber-300 hover:bg-amber-100 cursor-pointer">
                            07:25 Masuk
                        </button>
                        <button type="button" wire:click="setSimulasiJam('08:05')"
                            class="px-2.5 py-1.5 rounded-xl bg-white dark:bg-zinc-900 border border-amber-300/80 dark:border-amber-500/30 text-[13px] md:text-xs font-bold text-amber-800 dark:text-amber-300 hover:bg-amber-100 cursor-pointer">
                            08:05 Terlambat
                        </button>
                        <button type="button" wire:click="setSimulasiJam('16:35')"
                            class="px-2.5 py-1.5 rounded-xl bg-white dark:bg-zinc-900 border border-amber-300/80 dark:border-amber-500/30 text-[13px] md:text-xs font-bold text-amber-800 dark:text-amber-300 hover:bg-amber-100 cursor-pointer">
                            16:35 Pulang
                        </button>
                        <button type="button" wire:click="setSimulasiJam(null)"
                            class="px-2.5 py-1.5 rounded-xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 text-[13px] md:text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-100 cursor-pointer">
                            Reset Real-Time
                        </button>
                    </div>
                </div>

                <button type="button" @click="simulasiModal = false"
                    class="w-full py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 dark:bg-sky-600 dark:hover:bg-sky-700 text-white font-bold text-xs md:text-sm cursor-pointer transition">
                    Selesai &amp; Terapkan
                </button>
            </div>
        </div>
    @endif

    @script
        <script>
            window.absensiApp = function() {
                return {
                    loadingMasuk: false,
                    loadingPulang: false,
                    settingOffice: false,
                    simulasiModal: false,
                    officeLat: {{ $officeLat }},
                    officeLng: {{ $officeLng }},
                    maxRadius: {{ $maxRadius }},
                    activeRadius: {{ $maxRadius }},
                    activeLocationName: 'Kantor Utama',
                    allowedLocations: @json($allowedLocationsPayload),
                    locationCircles: [],
                    isWfh: {{ $isWfh ? 'true' : 'false' }},
                    modeSimulasi: {{ $modeSimulasi ? 'true' : 'false' }},
                    currentDistance: null,
                    currentDistanceText: 'Mendeteksi...',
                    userCoordsText: '',
                    lastLat: null,
                    lastLng: null,
                    lastCoordsAt: 0,
                    isWithinRadius: null,
                    gpsWarning: false,
                    gpsStatus: 'checking',
                    gpsAccuracy: null,
                    map: null,
                    officeCircle: null,
                    userMarker: null,

                    init() {
                        this.$watch('$wire.modeSimulasi', (val) => {
                            this.modeSimulasi = Boolean(val);
                            this.isWithinRadius = this.modeSimulasi || this.isWfh || (this.currentDistance !==
                                null && this.currentDistance <= this.maxRadius);
                        });
                        this.$nextTick(() => {
                            this.initMap();
                            this.detectPosition();
                        });
                        document.addEventListener('livewire:navigating', () => {
                            if (this.map) {
                                this.map.remove();
                                this.map = null;
                            }
                        }, {
                            once: true
                        });
                    },

                    initMap() {
                        const el = document.getElementById('absensi-map');
                        if (!el || typeof L === 'undefined' || this.map) return;

                        this.map = L.map(el, {
                                zoomControl: true,
                                attributionControl: false
                            })
                            .setView([this.allowedLocations[0]?.lat ?? this.officeLat, this.allowedLocations[0]?.lng ?? this.officeLng], 17);

                        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                            maxZoom: 19
                        }).addTo(this.map);

                        this.locationCircles = [];
                        this.allowedLocations.forEach((loc, idx) => {
                            const isExtra = idx > 0;
                            const color = isExtra ? '#0284c7' : '#10b981';
                            L.marker([loc.lat, loc.lng]).addTo(this.map)
                                .bindPopup(loc.nama + ' (' + loc.radius + 'm)');

                            const circle = L.circle([loc.lat, loc.lng], {
                                color: color,
                                fillColor: color,
                                fillOpacity: 0.18,
                                weight: 2,
                                radius: loc.radius
                            }).addTo(this.map);

                            this.locationCircles.push({ loc, circle });
                            if (idx === 0) {
                                this.officeCircle = circle;
                            }
                        });
                    },

                    updateUserMarker(lat, lng) {
                        if (!this.map || typeof L === 'undefined') return;
                        if (this.userMarker) {
                            this.userMarker.setLatLng([lat, lng]);
                        } else {
                            const userIcon = L.divIcon({
                                className: 'custom-user-marker',
                                html: '<div class="w-8 h-8 rounded-full bg-sky-500 border-2 border-white shadow-lg flex items-center justify-center text-white"><i class="fa-solid fa-person text-sm"></i></div>',
                                iconSize: [32, 32],
                                iconAnchor: [16, 16]
                            });
                            this.userMarker = L.marker([lat, lng], {
                                    icon: userIcon
                                })
                                .addTo(this.map)
                                .bindPopup('Posisi Anda Sekarang');
                        }
                        const group = L.featureGroup([this.officeCircle, this.userMarker]);
                        this.map.fitBounds(group.getBounds(), {
                            padding: [24, 24],
                            maxZoom: 18
                        });
                    },

                    calcDistance(lat1, lon1, lat2, lon2) {
                        const R = 6371000;
                        const dLat = (lat2 - lat1) * Math.PI / 180;
                        const dLon = (lon2 - lon1) * Math.PI / 180;
                        const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                            Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
                            Math.sin(dLon / 2) * Math.sin(dLon / 2);
                        const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
                        return R * c;
                    },

                    detectPosition(manual = false) {
                        this.gpsStatus = 'checking';

                        if (!navigator.geolocation) {
                            this.gpsWarning = true;
                            this.gpsStatus = 'blocked';
                            this.currentDistanceText = 'GPS Tidak Didukung';
                            if (this.modeSimulasi) {
                                this.currentDistance = 0;
                                this.currentDistanceText = '0 meter (Simulasi)';
                                this.userCoordsText = `${this.officeLat.toFixed(5)}, ${this.officeLng.toFixed(5)}`;
                                this.isWithinRadius = true;
                                this.updateUserMarker(this.officeLat, this.officeLng);
                            }
                            if (manual) {
                                window.dispatchEvent(new CustomEvent('notify', {
                                    detail: {
                                        type: 'warning',
                                        title: 'GPS Tidak Didukung',
                                        message: 'Browser Anda tidak mendukung fitur geolokasi.'
                                    }
                                }));
                            }
                            return;
                        }

                        let bestPos = null;
                        let watchId = null;
                        let settled = false;

                        const applyPos = (pos, isFinal) => {
                            this.gpsWarning = false;
                            this.gpsStatus = 'ok';
                            this.gpsAccuracy = pos.coords.accuracy ? Math.round(pos.coords.accuracy) : null;
                            const uLat = pos.coords.latitude;
                            const uLng = pos.coords.longitude;
                            this.lastLat = uLat;
                            this.lastLng = uLng;
                            this.lastCoordsAt = Date.now();
                            this.userCoordsText = `${uLat.toFixed(5)}, ${uLng.toFixed(5)}`;
                            const gpsTolerance = Math.min(this.gpsAccuracy || 0, 50);

                            let bestLoc = this.allowedLocations[0] || {
                                nama: 'Kantor Utama',
                                lat: this.officeLat,
                                lng: this.officeLng,
                                radius: this.maxRadius
                            };
                            let bestDist = this.calcDistance(bestLoc.lat, bestLoc.lng, uLat, uLng);
                            let bestWithin = bestDist <= (bestLoc.radius + gpsTolerance);
                            let bestCircle = this.locationCircles[0]?.circle || this.officeCircle;

                            this.allowedLocations.forEach((loc, idx) => {
                                const d = this.calcDistance(loc.lat, loc.lng, uLat, uLng);
                                const within = d <= (loc.radius + gpsTolerance);
                                if ((within && !bestWithin) || (within === bestWithin && d < bestDist)) {
                                    bestLoc = loc;
                                    bestDist = d;
                                    bestWithin = within;
                                    bestCircle = this.locationCircles[idx]?.circle || bestCircle;
                                }
                            });

                            this.currentDistance = Math.round(bestDist);
                            this.currentDistanceText = `${this.currentDistance} meter`;
                            this.activeLocationName = bestLoc.nama;
                            this.activeRadius = bestLoc.radius;
                            if (bestCircle) {
                                this.officeCircle = bestCircle;
                            }
                            this.isWithinRadius = this.modeSimulasi || this.isWfh || bestWithin;
                            this.updateUserMarker(uLat, uLng);

                            if (isFinal && manual) {
                                const outOfRadius = !this.modeSimulasi && !this.isWfh && this.isWithinRadius === false;
                                window.dispatchEvent(new CustomEvent('notify', {
                                    detail: outOfRadius ?
                                        {
                                            type: 'warning',
                                            title: `Di Luar Radius ${this.activeLocationName}`,
                                            message: `Jarak Anda ${this.currentDistanceText} dari ${this.activeLocationName} (maksimal radius ${this.activeRadius} meter, akurasi ±${this.gpsAccuracy ?? '-'}m).${(this.gpsAccuracy && this.gpsAccuracy > 50) ? ' Pastikan GPS & Lokasi Tepat (Precise Location) aktif.' : ' Silakan mendekat ke lokasi absen.'}`
                                        } :
                                        {
                                            type: 'success',
                                            title: 'GPS OK',
                                            message: `Akurasi GPS ±${this.gpsAccuracy ?? '-'}m, jarak ${this.currentDistanceText} (${this.activeLocationName}).`
                                        }
                                }));
                            }
                        };

                        const finishWatch = () => {
                            if (settled) return;
                            settled = true;
                            document.removeEventListener('visibilitychange', onVisChange);
                            if (watchId !== null) {
                                navigator.geolocation.clearWatch(watchId);
                                watchId = null;
                            }
                            if (bestPos) {
                                applyPos(bestPos, true);
                            }
                        };

                        const timer = setTimeout(finishWatch, manual ? 2500 : 8000);

                        const onVisChange = () => {
                            if (document.hidden && watchId !== null) {
                                clearTimeout(timer);
                                navigator.geolocation.clearWatch(watchId);
                                watchId = null;
                                document.removeEventListener('visibilitychange', onVisChange);
                            }
                        };
                        document.addEventListener('visibilitychange', onVisChange);

                        watchId = navigator.geolocation.watchPosition(
                            (pos) => {
                                if (!bestPos || (pos.coords.accuracy && pos.coords.accuracy < (bestPos.coords
                                        .accuracy || 9999))) {
                                    bestPos = pos;
                                    applyPos(bestPos, false);
                                }
                                const fastManualOk = manual && (this.isWithinRadius === true || (pos.coords.accuracy && pos.coords.accuracy <= 50));
                                if (fastManualOk || (pos.coords.accuracy && pos.coords.accuracy <= 15)) {
                                    clearTimeout(timer);
                                    finishWatch();
                                }
                            },
                            (err) => {
                                clearTimeout(timer);
                                if (watchId !== null) navigator.geolocation.clearWatch(watchId);
                                if (bestPos) {
                                    applyPos(bestPos, true);
                                    return;
                                }
                                this.gpsStatus = 'error';
                                this.gpsWarning = true;
                                if (manual) {
                                    window.dispatchEvent(new CustomEvent('notify', {
                                        detail: {
                                            type: 'warning',
                                            title: 'GPS Tidak Aktif',
                                            message: 'Pastikan GPS/Lokasi perangkat aktif dan izinkan akses lokasi.'
                                        }
                                    }));
                                }
                            }, {
                                enableHighAccuracy: true,
                                timeout: 15000,
                                maximumAge: 0
                            }
                        );
                    },

                    setOfficeLocation() {
                        if (this.settingOffice) return;
                        this.settingOffice = true;

                        if (!navigator.geolocation) {
                            this.settingOffice = false;
                            return;
                        }

                        navigator.geolocation.getCurrentPosition(
                            (position) => {
                                const uLat = position.coords.latitude;
                                const uLng = position.coords.longitude;
                                $wire.setLokasiKantorKeSaya(uLat, uLng).then(() => {
                                    this.settingOffice = false;
                                    this.officeLat = uLat;
                                    this.officeLng = uLng;
                                    this.userCoordsText = `${uLat.toFixed(5)}, ${uLng.toFixed(5)}`;
                                    this.currentDistance = 0;
                                    this.currentDistanceText = '0 meter';
                                    this.isWithinRadius = true;
                                    this.gpsWarning = false;
                                });
                            },
                            (error) => {
                                this.settingOffice = false;
                                this.gpsWarning = true;
                            }, {
                                enableHighAccuracy: true,
                                timeout: 15000,
                                maximumAge: 0
                            }
                        );
                    },

                    getDeviceId() {
                        const cookieMatch = document.cookie.match(/(?:^|; )sakti_device_id=([^;]+)/);
                        let id = localStorage.getItem('sakti_device_id') || (cookieMatch ? decodeURIComponent(cookieMatch[1]) : '');
                        if (!id) {
                            id = (crypto?.randomUUID ? crypto.randomUUID() : `dev-${Date.now()}-${Math.random().toString(36).slice(2, 10)}`);
                        }
                        try { localStorage.setItem('sakti_device_id', id); } catch (e) {}
                        document.cookie = `sakti_device_id=${encodeURIComponent(id)}; max-age=31536000; path=/; SameSite=Lax`;
                        return id;
                    },

                    doPunch(jenis) {
                        if (jenis === 'masuk') this.loadingMasuk = true;
                        if (jenis === 'pulang') this.loadingPulang = true;

                        const resetBtn = () => {
                            this.loadingMasuk = false;
                            this.loadingPulang = false;
                        };

                        const saveOfflineQueue = (lat, lng) => {
                            try {
                                const q = JSON.parse(localStorage.getItem('sakti_offline_absen_queue') || '[]');
                                q.push({ jenis, latitude: lat, longitude: lng, waktu_absen: new Date().toISOString(), is_offline_sync: true });
                                localStorage.setItem('sakti_offline_absen_queue', JSON.stringify(q));
                            } catch (e) {}
                            window.dispatchEvent(new CustomEvent('notify', {
                                detail: {
                                    type: 'warning',
                                    title: 'Tersimpan Offline',
                                    message: 'Sinyal lemah/offline. Absen disimpan di perangkat dan akan dikirim saat sinyal kembali.'
                                }
                            }));
                        };

                        const executeCall = (lat, lng) => {
                            if (!navigator.onLine) {
                                saveOfflineQueue(lat, lng);
                                resetBtn();
                                return;
                            }
                            const devId = this.getDeviceId();
                            const call = (jenis === 'masuk')
                                ? $wire.punchMasuk(lat, lng, this.gpsAccuracy, devId)
                                : $wire.punchPulang(lat, lng, this.gpsAccuracy, devId);
                            call.then(() => {
                                resetBtn();
                            }).catch((err) => {
                                console.error('[ABSEN] Punch error:', err);
                                saveOfflineQueue(lat, lng);
                                resetBtn();
                            });
                        };

                        if (this.modeSimulasi) {
                            executeCall(this.lastLat ?? this.officeLat, this.lastLng ?? this.officeLng);
                            return;
                        }

                        if (!navigator.geolocation) {
                            resetBtn();
                            window.dispatchEvent(new CustomEvent('notify', {
                                detail: {
                                    type: 'warning',
                                    title: 'GPS Tidak Didukung',
                                    message: 'Perangkat Anda tidak mendukung fitur geolokasi.'
                                }
                            }));
                            return;
                        }

                        let bestPos = null;
                        let watchId = null;
                        let settled = false;

                        const commitPos = (pos) => {
                            const uLat = pos.coords.latitude;
                            const uLng = pos.coords.longitude;
                            this.lastLat = uLat;
                            this.lastLng = uLng;
                            this.lastCoordsAt = Date.now();
                            this.gpsAccuracy = pos.coords.accuracy ? Math.round(pos.coords.accuracy) : null;
                            this.userCoordsText = `${uLat.toFixed(5)}, ${uLng.toFixed(5)}`;
                            const d = this.calcDistance(this.officeLat, this.officeLng, uLat, uLng);
                            this.currentDistance = Math.round(d);
                            this.currentDistanceText = `${this.currentDistance} meter`;
                            this.isWithinRadius = this.isWfh || (this.currentDistance <= this.maxRadius);
                            this.updateUserMarker(uLat, uLng);
                            executeCall(uLat, uLng);
                        };

                        const finishPunchWatch = () => {
                            if (settled) return;
                            settled = true;
                            clearTimeout(punchTimer);
                            if (watchId !== null) {
                                navigator.geolocation.clearWatch(watchId);
                                watchId = null;
                            }
                            if (bestPos) {
                                commitPos(bestPos);
                                return;
                            }
                            const hasRecentFix = this.lastLat !== null && this.lastLng !== null && (Date.now() - this.lastCoordsAt) < 30000;
                            if (hasRecentFix) {
                                executeCall(this.lastLat, this.lastLng);
                                return;
                            }
                            resetBtn();
                            window.dispatchEvent(new CustomEvent('notify', {
                                detail: {
                                    type: 'warning',
                                    title: 'Gagal Mendapatkan Lokasi',
                                    message: 'Pastikan GPS/Lokasi perangkat aktif dan izinkan akses lokasi, lalu coba lagi.'
                                }
                            }));
                        };

                        const punchTimer = setTimeout(finishPunchWatch, 5000);

                        watchId = navigator.geolocation.watchPosition(
                            (pos) => {
                                if (!bestPos || (pos.coords.accuracy && pos.coords.accuracy < (bestPos.coords.accuracy || 9999))) {
                                    bestPos = pos;
                                }
                                const d = this.calcDistance(this.officeLat, this.officeLng, pos.coords.latitude, pos.coords.longitude);
                                const inRadius = this.isWfh || (Math.round(d) <= this.maxRadius);
                                if (inRadius || (pos.coords.accuracy && pos.coords.accuracy <= 25)) {
                                    bestPos = pos;
                                    finishPunchWatch();
                                }
                            },
                            (err) => {
                                console.warn('[ABSEN] GPS error:', err);
                                finishPunchWatch();
                            }, {
                                enableHighAccuracy: true,
                                timeout: 8000,
                                maximumAge: 0
                            }
                        );
                    }
                };
            };
        </script>
    @endscript
</div>
