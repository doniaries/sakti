@php
    $totalSemua = $pegawais->count();
    $totalBelum = $pegawais->filter(fn ($p) => $p['umum'] === 0 || ($p['jabatan'] !== 'Kepala Dinas' && $p['kegiatan'] === 0))->count();
    $totalLengkap = $totalSemua - $totalBelum;
@endphp
<div class="p-4 sm:p-5 pb-28 relative min-h-screen" x-data="{ q: '', status: 'all' }">
    <div class="flex items-center justify-between gap-3 mb-4">
        <div class="flex items-center gap-3">
            <a href="{{ route('mobile.lhk.bank-aktivitas') }}" wire:navigate.hover
                class="w-9 h-9 rounded-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 flex items-center justify-center text-slate-600 dark:text-slate-300 shadow-xs">
                <i class="fa-solid fa-arrow-left text-sm"></i>
            </a>
            <div>
                <h1 class="text-base font-extrabold text-slate-800 dark:text-white leading-tight">Rekap Bank Aktivitas</h1>
                <p class="text-xs text-slate-500 dark:text-slate-400">Kelengkapan aktivitas per pegawai (Admin)</p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-2.5 mb-3.5">
        <button type="button" @click="status = status === 'belum' ? 'all' : 'belum'"
            class="text-left rounded-2xl bg-rose-50 dark:bg-rose-500/15 border border-rose-200/80 dark:border-rose-500/30 p-3 transition cursor-pointer">
            <div class="text-[11px] font-bold text-rose-600 dark:text-rose-300 uppercase">Belum Lengkap</div>
            <div class="text-xl font-extrabold text-rose-700 dark:text-rose-200 mt-0.5">{{ $totalBelum }} <span class="text-xs font-semibold">Pegawai</span></div>
        </button>
        <button type="button" @click="status = status === 'lengkap' ? 'all' : 'lengkap'"
            class="text-left rounded-2xl bg-emerald-50 dark:bg-emerald-500/15 border border-emerald-200/80 dark:border-emerald-500/30 p-3 transition cursor-pointer">
            <div class="text-[11px] font-bold text-emerald-600 dark:text-emerald-300 uppercase">Sudah Lengkap</div>
            <div class="text-xl font-extrabold text-emerald-700 dark:text-emerald-200 mt-0.5">{{ $totalLengkap }} <span class="text-xs font-semibold">Pegawai</span></div>
        </button>
    </div>

    <div class="relative mb-3">
        <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
        <input type="text" x-model="q" placeholder="Cari nama, bidang, atau jabatan..."
            class="w-full pl-9 pr-4 py-2.5 rounded-xl bg-white dark:bg-[#132338]/90 border border-slate-200/80 dark:border-slate-700/60 text-xs text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-sky-500">
    </div>

    <div class="flex items-center gap-1.5 overflow-x-auto pb-1 mb-3 no-scrollbar">
        <button type="button" @click="status = 'all'"
            :class="status === 'all' ? 'bg-sky-600 text-white border-sky-600' : 'bg-white dark:bg-[#132338] text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700'"
            class="shrink-0 px-3 py-1.5 rounded-full text-xs font-bold border transition cursor-pointer">
            Semua ({{ $totalSemua }})
        </button>
        <button type="button" @click="status = 'belum'"
            :class="status === 'belum' ? 'bg-rose-600 text-white border-rose-600' : 'bg-white dark:bg-[#132338] text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700'"
            class="shrink-0 px-3 py-1.5 rounded-full text-xs font-bold border transition cursor-pointer">
            Belum Lengkap ({{ $totalBelum }})
        </button>
        <button type="button" @click="status = 'lengkap'"
            :class="status === 'lengkap' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white dark:bg-[#132338] text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700'"
            class="shrink-0 px-3 py-1.5 rounded-full text-xs font-bold border transition cursor-pointer">
            Lengkap ({{ $totalLengkap }})
        </button>
    </div>

    <div class="space-y-2.5">
        @foreach ($pegawais as $p)
            @php $isIncomplete = $p['umum'] === 0 || ($p['jabatan'] !== 'Kepala Dinas' && $p['kegiatan'] === 0); @endphp
            <div wire:key="rekap-pegawai-{{ $p['id'] }}"
                wire:click="openDetail({{ $p['id'] }})"
                data-search="{{ strtolower($p['name'] . ' ' . $p['nip'] . ' ' . $p['bidang'] . ' ' . $p['jabatan']) }}"
                data-status="{{ $isIncomplete ? 'belum' : 'lengkap' }}"
                x-show="(status === 'all' || $el.dataset.status === status) && (!q.trim() || $el.dataset.search.includes(q.trim().toLowerCase()))"
                class="bg-white dark:bg-[#132338]/95 rounded-2xl p-3.5 shadow-xs border border-slate-200/85 dark:border-slate-700/75 space-y-2 cursor-pointer hover:border-sky-300 transition">
                <div>
                    <div class="text-xs font-extrabold text-slate-800 dark:text-white">{{ $p['name'] }}</div>
                    <div class="text-[11px] text-slate-500 dark:text-slate-400">{{ $p['bidang'] }} • {{ $p['jabatan'] }}</div>
                </div>
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="px-2 py-0.5 rounded-md text-[11px] font-bold {{ $p['umum'] > 0 ? 'bg-sky-50 text-sky-700 dark:bg-sky-500/15 dark:text-sky-300' : 'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300' }}">
                        Umum: {{ $p['umum'] }}
                    </span>
                    <span class="px-2 py-0.5 rounded-md text-[11px] font-bold {{ $p['kegiatan'] > 0 ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' : 'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300' }}">
                        Sesuai Kegiatan: {{ $p['kegiatan'] }}
                    </span>
                    <span class="px-2 py-0.5 rounded-md text-[11px] font-bold {{ $p['tambahan'] > 0 ? 'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400' }}">
                        Tugas Tambahan: {{ $p['tambahan'] }}
                    </span>
                </div>
            </div>
        @endforeach
    </div>

    @if ($showDetailModal)
        <div x-data="{ tab: 'umum' }"
            @click.self="$wire.set('showDetailModal', false)"
            @keydown.escape.window="$wire.set('showDetailModal', false)"
            class="fixed inset-0 z-[9999] bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 pb-24 sm:pb-4">
            <div class="w-full max-w-md rounded-3xl bg-white dark:bg-[#132338] p-5 shadow-2xl space-y-3 max-h-[80vh] flex flex-col">
                <div class="flex items-center justify-between gap-2 shrink-0">
                    <h3 class="text-sm font-extrabold text-slate-800 dark:text-white truncate">{{ $detailUserName }}</h3>
                    <button type="button" wire:click="$set('showDetailModal', false)"
                        class="w-7 h-7 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-500 flex items-center justify-center cursor-pointer shrink-0">
                        <i class="fa-solid fa-xmark text-xs"></i>
                    </button>
                </div>
                <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar shrink-0 py-0.5">
                    <button type="button" @click="tab = 'umum'"
                        :class="tab === 'umum' ? 'bg-sky-600 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300'"
                        class="shrink-0 whitespace-nowrap px-3 py-1.5 rounded-full text-xs font-bold cursor-pointer">
                        Umum ({{ count($detailItems['umum']) }})
                    </button>
                    <button type="button" @click="tab = 'kegiatan'"
                        :class="tab === 'kegiatan' ? 'bg-emerald-600 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300'"
                        class="shrink-0 whitespace-nowrap px-3 py-1.5 rounded-full text-xs font-bold cursor-pointer">
                        Sesuai Kegiatan ({{ count($detailItems['kegiatan']) }})
                    </button>
                    <button type="button" @click="tab = 'tambahan'"
                        :class="tab === 'tambahan' ? 'bg-amber-600 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300'"
                        class="shrink-0 whitespace-nowrap px-3 py-1.5 rounded-full text-xs font-bold cursor-pointer">
                        Tugas Tambahan ({{ count($detailItems['tambahan']) }})
                    </button>
                </div>
                <div class="flex-1 min-h-0 overflow-y-auto space-y-2 pr-1">
                    <div x-show="tab === 'umum'" class="space-y-1.5">
                        @forelse ($detailItems['umum'] as $item)
                            <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 text-xs text-slate-700 dark:text-slate-200 flex items-start justify-between gap-2">
                                <span>{{ $item['nama'] }}</span>
                                <span class="shrink-0 font-bold text-sky-600">{{ $item['menit'] }} mnt</span>
                            </div>
                        @empty
                            <p class="py-6 text-center text-xs text-slate-400">Tidak ada aktivitas umum.</p>
                        @endforelse
                    </div>
                    <div x-show="tab === 'kegiatan'" class="space-y-1.5">
                        @forelse ($detailItems['kegiatan'] as $item)
                            <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 text-xs text-slate-700 dark:text-slate-200 flex items-start justify-between gap-2">
                                <span>{{ $item['nama'] }}</span>
                                <span class="shrink-0 font-bold text-emerald-600">{{ $item['menit'] }} mnt</span>
                            </div>
                        @empty
                            <p class="py-6 text-center text-xs text-slate-400">Tidak ada aktivitas sesuai kegiatan.</p>
                        @endforelse
                    </div>
                    <div x-show="tab === 'tambahan'" class="space-y-1.5">
                        @forelse ($detailItems['tambahan'] as $item)
                            <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 text-xs text-slate-700 dark:text-slate-200 flex items-start justify-between gap-2">
                                <span>{{ $item['nama'] }}</span>
                                <span class="shrink-0 font-bold text-amber-600">{{ $item['menit'] }} mnt</span>
                            </div>
                        @empty
                            <p class="py-6 text-center text-xs text-slate-400">Tidak ada tugas tambahan.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
