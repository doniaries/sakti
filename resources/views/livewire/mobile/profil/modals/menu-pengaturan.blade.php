<div class="col-span-full rounded-3xl bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 p-4 shadow-sm space-y-4">
    <div>
        <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Pengaturan</h3>
        <p class="text-[11px] text-slate-500">Kelola sistem, presensi, dan preferensi aplikasi</p>
    </div>

    @if (auth()->user()?->hasRole('super_admin') || auth()->user()?->can('ViewAny:Role') || auth()->user()?->hasAnyRole(['super_admin', 'admin']))
        <div class="space-y-1.5">
            <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400 px-1">Sistem &amp; Akses</div>
            <div class="grid grid-cols-1 gap-1.5">
                @if (auth()->user()?->hasRole('super_admin') || auth()->user()?->can('ViewAny:Role'))
                    <button type="button" @click="$dispatch('open-peran-modal')"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70 hover:bg-slate-100 flex items-center justify-between text-left cursor-pointer">
                        <span class="text-xs font-bold text-slate-800 dark:text-zinc-200"><i class="fa-solid fa-user-shield text-teal-600 mr-2"></i>Peran &amp; Akses</span>
                        <i class="fa-solid fa-chevron-right text-xs text-slate-400"></i>
                    </button>
                @endif
                @if (auth()->user()?->hasAnyRole(['super_admin', 'admin']))
                    <button type="button" @click="$dispatch('open-instansi-modal')"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70 hover:bg-slate-100 flex items-center justify-between text-left cursor-pointer">
                        <span class="text-xs font-bold text-slate-800 dark:text-zinc-200"><i class="fa-solid fa-building text-slate-600 mr-2"></i>Pengaturan Instansi</span>
                        <i class="fa-solid fa-chevron-right text-xs text-slate-400"></i>
                    </button>
                    <button type="button" @click="$dispatch('open-modul-modal')"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70 hover:bg-slate-100 flex items-center justify-between text-left cursor-pointer">
                        <span class="text-xs font-bold text-slate-800 dark:text-zinc-200"><i class="fa-solid fa-sliders text-emerald-600 mr-2"></i>Pengaturan Modul</span>
                        <i class="fa-solid fa-chevron-right text-xs text-slate-400"></i>
                    </button>
                    <button type="button" @click="$dispatch('open-log-aktivitas-modal')"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70 hover:bg-slate-100 flex items-center justify-between text-left cursor-pointer">
                        <span class="text-xs font-bold text-slate-800 dark:text-zinc-200"><i class="fa-solid fa-clipboard-list text-rose-600 mr-2"></i>Log Aktivitas &amp; Login Gagal</span>
                        <i class="fa-solid fa-chevron-right text-xs text-slate-400"></i>
                    </button>
                    <button type="button" wire:click="$set('showKelengkapanModal', true)"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70 hover:bg-slate-100 flex items-center justify-between text-left cursor-pointer">
                        <span class="text-xs font-bold text-slate-800 dark:text-zinc-200"><i class="fa-solid fa-clipboard-check text-sky-600 mr-2"></i>Rekap Kelengkapan Pegawai</span>
                        <i class="fa-solid fa-chevron-right text-xs text-slate-400"></i>
                    </button>
                @endif
                @if (\App\Livewire\Mobile\PengaturanNotifikasi::canAccess(auth()->user()))
                    <a href="{{ route('mobile.pengaturan-notifikasi') }}" wire:navigate
                        class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70 hover:bg-slate-100 flex items-center justify-between text-left">
                        <span class="text-xs font-bold text-slate-800 dark:text-zinc-200"><i class="fa-solid fa-bell text-indigo-600 mr-2"></i>Pengaturan Notifikasi</span>
                        <i class="fa-solid fa-chevron-right text-xs text-slate-400"></i>
                    </a>
                @endif
                @if (auth()->user()?->hasAnyRole(['super_admin', 'superadmin']))
                    @php
                        $schedulePath = storage_path(\App\Console\Commands\SendScheduledAppUpdateCommand::SCHEDULE_FILE);
                        $scheduleData = \Illuminate\Support\Facades\File::exists($schedulePath)
                            ? json_decode((string) \Illuminate\Support\Facades\File::get($schedulePath), true)
                            : null;
                        $chgPath = public_path('changelog.json');
                        $chgData = \Illuminate\Support\Facades\File::exists($chgPath)
                            ? json_decode((string) \Illuminate\Support\Facades\File::get($chgPath), true)
                            : null;
                        $latestRel = $chgData['releases'][0] ?? null;
                    @endphp
                    <div x-data="{ openNotifMenu: false }" class="rounded-xl border border-sky-200/70 dark:border-sky-800/60 bg-sky-50/40 dark:bg-sky-950/20 overflow-hidden">
                        <button type="button" @click="openNotifMenu = !openNotifMenu"
                            class="w-full px-3.5 py-2.5 flex items-center justify-between text-left cursor-pointer hover:bg-sky-50 dark:hover:bg-sky-950/40">
                            <span class="text-xs font-bold text-sky-900 dark:text-sky-200"><i class="fa-solid fa-paper-plane text-sky-600 mr-2"></i>Kirim Notifikasi</span>
                            <i class="fa-solid fa-chevron-down text-xs text-sky-600 transition-transform duration-150" :class="{ 'rotate-180': openNotifMenu }"></i>
                        </button>
                        <div x-show="openNotifMenu" x-cloak class="px-2.5 pb-2.5 space-y-2">
                            <button type="button" @click="window.__saktiUnlockNotifAudio?.()" wire:click="tesKirimNotif"
                                class="w-full px-3 py-2 rounded-lg bg-white dark:bg-zinc-900 hover:bg-sky-50 flex items-center justify-between text-left cursor-pointer border border-sky-200/70 dark:border-sky-800/60">
                                <span class="text-xs font-bold text-sky-800 dark:text-sky-200"><i class="fa-solid fa-paper-plane text-sky-600 mr-2"></i>Tes Kirim Notif (Simulasi Superadmin)</span>
                                <i class="fa-solid fa-bolt text-xs text-sky-500"></i>
                            </button>
                            <div class="grid grid-cols-2 gap-1.5">
                                <button type="button" @click="window.__saktiUnlockNotifAudio?.()" wire:click="tesKirimNotif('cuti')"
                                    class="px-2.5 py-2 rounded-lg bg-white dark:bg-zinc-900 hover:bg-sky-50 text-[11px] font-bold text-slate-700 dark:text-zinc-200 border border-slate-200/80 dark:border-zinc-700 cursor-pointer text-left">
                                    Tes Cuti/Izin
                                </button>
                                <button type="button" @click="window.__saktiUnlockNotifAudio?.()" wire:click="tesKirimNotif('lhk')"
                                    class="px-2.5 py-2 rounded-lg bg-white dark:bg-zinc-900 hover:bg-sky-50 text-[11px] font-bold text-slate-700 dark:text-zinc-200 border border-slate-200/80 dark:border-zinc-700 cursor-pointer text-left">
                                    Tes LHK
                                </button>
                                <button type="button" @click="window.__saktiUnlockNotifAudio?.()" wire:click="tesKirimNotif('spj')"
                                    class="px-2.5 py-2 rounded-lg bg-white dark:bg-zinc-900 hover:bg-sky-50 text-[11px] font-bold text-slate-700 dark:text-zinc-200 border border-slate-200/80 dark:border-zinc-700 cursor-pointer text-left">
                                    Tes SPJ
                                </button>
                                <button type="button" @click="window.__saktiUnlockNotifAudio?.()" wire:click="tesKirimNotif('surat_tugas')"
                                    class="px-2.5 py-2 rounded-lg bg-white dark:bg-zinc-900 hover:bg-sky-50 text-[11px] font-bold text-slate-700 dark:text-zinc-200 border border-slate-200/80 dark:border-zinc-700 cursor-pointer text-left">
                                    Tes Surat Tugas
                                </button>
                                <button type="button" @click="window.__saktiUnlockNotifAudio?.()" wire:click="tesKirimNotif('agenda')"
                                    class="col-span-2 px-2.5 py-2 rounded-lg bg-white dark:bg-zinc-900 hover:bg-sky-50 text-[11px] font-bold text-slate-700 dark:text-zinc-200 border border-slate-200/80 dark:border-zinc-700 cursor-pointer text-left">
                                    Tes Disposisi Agenda
                                </button>
                            </div>
                            <button type="button" @click="$dispatch('sakti-confirm', { title: 'Kirim Pengingat Kelengkapan Data?', message: 'Kirim notifikasi pengingat kelengkapan data ke seluruh pegawai aktif?', wireId: '{{ $this->getId() }}', method: 'kirimNotifKelengkapanData', params: [], confirmText: 'Ya, Kirim', variant: 'success' })"
                                class="w-full px-3 py-2 rounded-lg bg-white dark:bg-zinc-900 hover:bg-indigo-50 flex items-center justify-between text-left cursor-pointer border border-indigo-200/70 dark:border-indigo-800/60">
                                <span class="text-xs font-bold text-indigo-800 dark:text-indigo-200"><i class="fa-solid fa-user-check text-indigo-600 mr-2"></i>Ingatkan Kelengkapan Data Pegawai</span>
                                <i class="fa-solid fa-bell text-xs text-indigo-500"></i>
                            </button>
                            <button type="button" @click="$dispatch('sakti-confirm', { title: 'Kirim Notifikasi Update?', message: 'Kirim notifikasi update aplikasi SAKTI Mobile terbaru ke seluruh pegawai aktif?', wireId: '{{ $this->getId() }}', method: 'kirimNotifUpdateApk', params: [], confirmText: 'Ya, Kirim', variant: 'success' })"
                                class="w-full px-3 py-2 rounded-lg bg-white dark:bg-zinc-900 hover:bg-emerald-50 flex items-center justify-between text-left cursor-pointer border border-emerald-200/70 dark:border-emerald-800/60">
                                <span class="text-xs font-bold text-emerald-800 dark:text-emerald-200"><i class="fa-solid fa-cloud-arrow-down text-emerald-600 mr-2"></i>Kirim Notif Update APK ke Semua User</span>
                                <i class="fa-solid fa-bullhorn text-xs text-emerald-600"></i>
                            </button>
                            <div class="rounded-lg bg-amber-50/80 dark:bg-amber-950/30 border border-amber-200/70 dark:border-amber-800/60 p-2.5 space-y-2">
                                @if (is_array($chgData))
                                    <div class="rounded-lg bg-white/80 dark:bg-zinc-900/80 border border-amber-200/60 dark:border-zinc-700 px-2.5 py-2 text-[11px] space-y-0.5">
                                        <div class="font-extrabold text-slate-800 dark:text-zinc-100">
                                            Rilis Aktif: v{{ $chgData['latest_version'] ?? '-' }} (build {{ $chgData['latest_build'] ?? '-' }})
                                            @if (! empty($chgData['force_update']))
                                                <span class="ml-1 px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 text-[10px] font-bold">Wajib</span>
                                            @endif
                                        </div>
                                        @if (! empty($latestRel['title']))
                                            <div class="text-slate-600 dark:text-zinc-300 font-semibold">{{ $latestRel['title'] }}</div>
                                        @endif
                                        @if (! empty($latestRel['changes']) && is_array($latestRel['changes']))
                                            <ol class="list-decimal pl-4 space-y-0.5 text-slate-600 dark:text-zinc-300 pt-0.5">
                                                @foreach ($latestRel['changes'] as $changeItem)
                                                    <li>{{ $changeItem }}</li>
                                                @endforeach
                                            </ol>
                                        @endif
                                        @if (! empty($chgData['publish_at']))
                                            <div class="text-amber-700 dark:text-amber-300 font-semibold">
                                                Modal muncul: {{ \Illuminate\Support\Carbon::parse($chgData['publish_at'])->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB
                                            </div>
                                        @endif
                                    </div>
                                @endif
                                <label class="block text-[11px] font-bold text-amber-900 dark:text-amber-200">
                                    <i class="fa-regular fa-calendar-check mr-1"></i> Jadwalkan Notif Update (Tanggal &amp; Jam WIB)
                                </label>
                                @if (! empty($scheduleData['scheduled_at']))
                                    <div class="text-[11px] {{ ! empty($scheduleData['sent_at']) ? 'text-emerald-700 dark:text-emerald-300' : 'text-amber-800 dark:text-amber-300' }} font-semibold">
                                        @if (! empty($scheduleData['sent_at']))
                                            Sudah terkirim: {{ \Illuminate\Support\Carbon::parse($scheduleData['sent_at'])->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB
                                        @else
                                            Terjadwal: {{ \Illuminate\Support\Carbon::parse($scheduleData['scheduled_at'])->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB
                                        @endif
                                    </div>
                                @endif
                                <div class="flex gap-2">
                                    <input type="datetime-local" wire:model="jadwalUpdateApk"
                                        class="flex-1 h-9 rounded-lg border border-amber-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 px-2.5 text-xs text-slate-800 dark:text-zinc-100">
                                    <button type="button" wire:click="simpanJadwalUpdateApk"
                                        class="px-3 h-9 rounded-lg bg-amber-500 hover:bg-amber-600 text-slate-950 text-xs font-bold cursor-pointer shrink-0">
                                        Simpan
                                    </button>
                                    @if (! empty($scheduleData['scheduled_at']) && empty($scheduleData['sent_at']))
                                        <button type="button" wire:click="batalJadwalUpdateApk"
                                            class="px-2.5 h-9 rounded-lg bg-rose-100 hover:bg-rose-200 text-rose-700 text-xs font-bold cursor-pointer shrink-0">
                                            Batal
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @endif

    <div class="space-y-1.5">
        <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400 px-1">Presensi &amp; Aplikasi</div>
        <div class="grid grid-cols-1 gap-1.5">
            @if (auth()->user()?->hasAnyRole(['super_admin', 'admin']))
                <a href="{{ route('mobile.pengaturan-lokasi') }}" wire:navigate
                    class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70 hover:bg-slate-100 flex items-center justify-between text-left">
                    <span class="text-xs font-bold text-slate-800 dark:text-zinc-200"><i class="fa-solid fa-map-location-dot text-rose-600 mr-2"></i>Lokasi, Peta &amp; Jam Absensi</span>
                    <i class="fa-solid fa-chevron-right text-xs text-slate-400"></i>
                </a>
            @endif
            <button type="button" @click="appSettingsOpen = true; checkGps()"
                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70 hover:bg-slate-100 flex items-center justify-between text-left cursor-pointer">
                <span class="text-xs font-bold text-slate-800 dark:text-zinc-200"><i class="fa-solid fa-mobile-screen text-indigo-600 mr-2"></i>Pengaturan Aplikasi</span>
                <i class="fa-solid fa-chevron-right text-xs text-slate-400"></i>
            </button>
        </div>
    </div>

    @if (auth()->user()?->hasAnyRole(['super_admin', 'admin']))
        @php
            $recentLogs = \App\Models\ActivityLog::query()
                ->latest('created_at')
                ->limit(50)
                ->get(['id', 'user_name', 'user_role', 'event', 'module', 'description', 'ip_address', 'device', 'created_at']);
        @endphp
        <div x-data="{ openLog: false, logFilter: 'all', q: '' }"
            @open-log-aktivitas-modal.window="openLog = true"
            x-show="openLog" x-cloak
            class="fixed inset-0 z-[90] flex items-end sm:items-center justify-center bg-slate-950/60 backdrop-blur-xs p-0 sm:p-4">
            <div @click.outside="openLog = false"
                class="w-full sm:max-w-lg max-h-[85dvh] flex flex-col bg-white dark:bg-zinc-900 rounded-t-3xl sm:rounded-3xl p-5 shadow-2xl border border-slate-200 dark:border-zinc-800 space-y-3">
                <div class="flex items-center justify-between shrink-0">
                    <div>
                        <h4 class="text-sm font-black text-slate-900 dark:text-white">Log Aktivitas &amp; Login Gagal</h4>
                        <p class="text-[11px] text-slate-500">50 aktivitas terbaru pengguna</p>
                    </div>
                    <button type="button" @click="openLog = false"
                        class="w-7 h-7 rounded-full bg-slate-100 dark:bg-zinc-800 text-slate-500 flex items-center justify-center text-xs cursor-pointer">
                        &times;
                    </button>
                </div>

                <div class="space-y-2 shrink-0">
                    <input type="text" x-model="q" placeholder="Cari nama user, keterangan, atau IP..."
                        class="w-full rounded-xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-800 px-3 py-1.5 text-xs outline-none focus:ring-2 focus:ring-sky-500">
                    <div class="flex flex-wrap gap-1.5 text-[11px] font-bold">
                        <button type="button" @click="logFilter = 'all'"
                            :class="logFilter === 'all' ? 'bg-slate-800 text-white' : 'bg-slate-100 text-slate-600'"
                            class="px-2.5 py-1 rounded-lg cursor-pointer">Semua</button>
                        <button type="button" @click="logFilter = 'login_failed'"
                            :class="logFilter === 'login_failed' ? 'bg-rose-600 text-white' : 'bg-rose-50 text-rose-700'"
                            class="px-2.5 py-1 rounded-lg cursor-pointer">Login Gagal</button>
                        <button type="button" @click="logFilter = 'login'"
                            :class="logFilter === 'login' ? 'bg-emerald-600 text-white' : 'bg-emerald-50 text-emerald-700'"
                            class="px-2.5 py-1 rounded-lg cursor-pointer">Login Berhasil</button>
                    </div>
                </div>

                <div class="overflow-y-auto space-y-2 pr-1">
                    @forelse ($recentLogs as $log)
                        <div x-show="(logFilter === 'all' || logFilter === '{{ $log->event }}') && (q.trim() === '' || '{{ addslashes(mb_strtolower($log->user_name . ' ' . $log->description . ' ' . ($log->ip_address ?? ''))) }}'.includes(q.trim().toLowerCase()))"
                            class="p-3 rounded-2xl bg-slate-50 dark:bg-zinc-800/70 border border-slate-200/70 dark:border-zinc-700 space-y-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-extrabold text-slate-900 dark:text-white truncate">{{ $log->user_name }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0 {{ $log->event === 'login_failed' ? 'bg-rose-100 text-rose-700' : ($log->event === 'login' ? 'bg-emerald-100 text-emerald-700' : 'bg-sky-100 text-sky-700') }}">
                                    {{ $log->event === 'login_failed' ? 'Login Gagal' : ($log->event === 'login' ? 'Login' : ucfirst($log->event)) }}
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-700 dark:text-zinc-300">{{ $log->description }}</p>
                            <div class="text-[10px] text-slate-400 flex flex-wrap gap-2">
                                <span>{{ $log->created_at?->format('d/m/Y H:i') }}</span>
                                @if ($log->ip_address)
                                    <span>&bull; IP: {{ $log->ip_address }}</span>
                                @endif
                                @if ($log->device)
                                    <span>&bull; {{ $log->device }}</span>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="py-8 text-center text-xs text-slate-400">Belum ada log aktivitas.</div>
                    @endforelse
                </div>
            </div>
        </div>
    @endif
</div>
