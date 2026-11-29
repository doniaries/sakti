<div class="p-4 pb-28 text-slate-800 dark:text-slate-100">
    <div class="flex items-center gap-3 mb-5">
        <a href="{{ route('mobile.profil') }}" wire:navigate
            class="w-9 h-9 rounded-xl bg-white dark:bg-white/10 border border-slate-200 dark:border-white/15 flex items-center justify-center text-slate-600 dark:text-slate-200">
            <i class="fa-solid fa-arrow-left text-xs"></i>
        </a>
        <div>
            <h1 class="text-base font-extrabold text-slate-900 dark:text-white leading-tight">Pengaturan Modul Sistem</h1>
            <p class="text-[13px] text-slate-500 dark:text-slate-400">Khusus Super Admin • Web, Mobile &amp; Android</p>
        </div>
    </div>

    <div class="bg-white dark:bg-[#132338] rounded-3xl p-5 shadow-xs border border-slate-200/80 dark:border-slate-700/70">
        <x-mobile.pengaturan-modul-list />
    </div>
</div>
