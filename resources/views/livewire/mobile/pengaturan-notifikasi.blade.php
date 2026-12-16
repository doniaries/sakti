<div class="pb-24">
    <div class="flex items-center justify-between gap-2 mb-4">
        <div class="flex items-center gap-2.5">
            <a href="{{ route('mobile.profil') }}" wire:navigate
                class="w-9 h-9 rounded-xl bg-white border border-slate-200 flex items-center justify-center text-slate-600 shadow-xs active:scale-95 transition">
                <i class="fa-solid fa-arrow-left text-sm"></i>
            </a>
            <div>
                <h1 class="text-lg font-extrabold text-slate-800 tracking-tight">Pengaturan Notifikasi</h1>
                <p class="text-[11px] text-slate-500 font-medium">Aktif/nonaktifkan seluruh notifikasi sistem</p>
            </div>
        </div>

        @if (auth()->user()?->hasAnyRole(['super_admin', 'superadmin']))
            <button type="button" @click="window.__saktiUnlockNotifAudio?.()" wire:click="tesKirimNotif"
                class="px-3 py-2 rounded-xl bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200 text-xs font-extrabold flex items-center gap-1.5 cursor-pointer shrink-0">
                <i class="fa-solid fa-paper-plane"></i>
                <span>Tes Kirim Notif</span>
            </button>
        @endif
    </div>

    <div class="grid grid-cols-2 gap-2 mb-4">
        <button type="button" wire:click="setSemua(true)"
            class="py-2 px-3 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-extrabold cursor-pointer">
            <i class="fa-solid fa-bell mr-1"></i> Aktifkan Semua
        </button>
        <button type="button" wire:click="setSemua(false)"
            class="py-2 px-3 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-extrabold cursor-pointer">
            <i class="fa-solid fa-bell-slash mr-1"></i> Matikan Semua
        </button>
    </div>

    <div class="space-y-2.5">
        @foreach ($metaList as $key => $meta)
            @php
                $isActive = (bool) ($notifikasiAktif[$key] ?? false);
            @endphp
            <div wire:key="notif-toggle-{{ $key }}"
                class="bg-white rounded-2xl p-3.5 shadow-xs border border-slate-100 flex items-center justify-between gap-3">
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-2">
                        <h3 class="text-xs font-extrabold text-slate-800">{{ $meta['label'] }}</h3>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $isActive ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-500 border border-slate-200' }}">
                            {{ $isActive ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                    <p class="text-[11px] text-slate-500 mt-0.5 leading-snug">{{ $meta['deskripsi'] }}</p>
                </div>

                <button type="button" wire:click="toggle('{{ $key }}')"
                    role="switch" aria-checked="{{ $isActive ? 'true' : 'false' }}"
                    class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out {{ $isActive ? 'bg-emerald-500' : 'bg-slate-300' }}">
                    <span class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow-sm ring-0 transition duration-200 ease-in-out {{ $isActive ? 'translate-x-5' : 'translate-x-0' }}"></span>
                </button>
            </div>
        @endforeach
    </div>
</div>
