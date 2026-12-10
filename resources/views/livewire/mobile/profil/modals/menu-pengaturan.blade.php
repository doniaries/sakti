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
                    <span class="text-xs font-bold text-slate-800 dark:text-zinc-200"><i class="fa-solid fa-map-location-dot text-rose-600 mr-2"></i>Pengaturan Lokasi &amp; Peta</span>
                    <i class="fa-solid fa-chevron-right text-xs text-slate-400"></i>
                </a>
                <button type="button" @click="$wire.loadJamAbsensi(); $dispatch('open-jam-absensi-modal')"
                    class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70 hover:bg-slate-100 flex items-center justify-between text-left cursor-pointer">
                    <span class="text-xs font-bold text-slate-800 dark:text-zinc-200"><i class="fa-solid fa-clock text-sky-600 mr-2"></i>Pengaturan Jam Absensi</span>
                    <i class="fa-solid fa-chevron-right text-xs text-slate-400"></i>
                </button>
            @endif
            <button type="button" @click="appSettingsOpen = true; checkGps()"
                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70 hover:bg-slate-100 flex items-center justify-between text-left cursor-pointer">
                <span class="text-xs font-bold text-slate-800 dark:text-zinc-200"><i class="fa-solid fa-mobile-screen text-indigo-600 mr-2"></i>Pengaturan Aplikasi</span>
                <i class="fa-solid fa-chevron-right text-xs text-slate-400"></i>
            </button>
        </div>
    </div>
</div>
