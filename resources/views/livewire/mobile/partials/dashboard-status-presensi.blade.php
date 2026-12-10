    <!-- 3. STATUS PRESENSI HARI INI -->
    @if (\App\Models\PengaturanAplikasi::isModuleEnabled('card_status_presensi'))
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
        @endif
    @endif

    @if (\App\Models\PengaturanAplikasi::isModuleEnabled('card_riwayat_absen'))
        @include('livewire.mobile.dashboard.partials.riwayat-dan-surat-tugas')
    @endif
    @include('livewire.mobile.dashboard.partials.modals')
