<div class="pb-24">
    <x-mobile.page-header title="Anggaran (DPA / RKA)" subtitle="Program, kegiatan, sub kegiatan &amp; pagu"
        :backUrl="route('mobile.dashboard')" />

    <div class="p-4 space-y-3">
        {{-- Filter Bidang --}}
        <div class="flex gap-1.5 overflow-x-auto pb-1 -mx-4 px-4 no-scrollbar snap-x snap-mandatory scroll-smooth">
            <button type="button" wire:click="setBidang(null)" wire:loading.attr="disabled" wire:target="setBidang"
                class="shrink-0 snap-start min-h-[34px] px-3.5 py-1.5 rounded-full text-xs font-bold whitespace-nowrap border transition-all duration-150 active:scale-95 cursor-pointer {{ $bidangId === null ? 'bg-slate-900 text-white border-slate-900 shadow-xs dark:bg-zinc-100 dark:text-zinc-900' : 'bg-white dark:bg-zinc-900 text-slate-600 dark:text-zinc-300 border-slate-200 dark:border-zinc-700 hover:border-slate-300' }}">
                Semua
            </button>
            @foreach ($bidangs as $bidang)
                <button type="button" wire:click="setBidang({{ $bidang->id }})" wire:loading.attr="disabled" wire:target="setBidang"
                    class="shrink-0 snap-start min-h-[34px] px-3.5 py-1.5 rounded-full text-xs font-bold whitespace-nowrap border transition-all duration-150 active:scale-95 cursor-pointer {{ $bidangId === $bidang->id ? 'bg-sky-600 text-white border-sky-600 shadow-xs' : 'bg-white dark:bg-zinc-900 text-slate-600 dark:text-zinc-300 border-slate-200 dark:border-zinc-700 hover:border-sky-300' }}">
                    {{ $bidang->nama }}
                </button>
            @endforeach
        </div>

        {{-- Pencarian --}}
        <div>
            <label for="search-anggaran" class="block text-[11px] font-bold text-slate-600 dark:text-zinc-400 mb-1">
                Cari Program, Kegiatan, atau Sub Kegiatan
            </label>
            <input id="search-anggaran" type="search" wire:model.live.debounce.300ms="search"
                placeholder="Ketik nama program / kegiatan..."
                class="w-full h-10 rounded-xl border border-slate-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 px-3 text-xs text-slate-800 dark:text-zinc-100 focus:border-sky-500 focus:outline-none">
        </div>

        {{-- Ringkasan Total --}}
        @php
            $persenTotal = $totalPagu > 0 ? round(($totalRealisasi / $totalPagu) * 100, 1) : 0;
        @endphp
        <div class="rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 p-3 space-y-2.5">
            <div class="grid grid-cols-3 gap-2">
                <div class="text-center">
                    <div class="text-[10px] font-bold uppercase text-slate-400">Tersedia (Pagu)</div>
                    <div class="text-xs font-extrabold text-slate-900 dark:text-white mt-0.5 truncate">
                        Rp {{ number_format($totalPagu, 0, ',', '.') }}
                    </div>
                </div>
                <div class="text-center">
                    <div class="text-[10px] font-bold uppercase text-sky-500">Realisasi</div>
                    <div class="text-xs font-extrabold text-sky-700 dark:text-sky-300 mt-0.5 truncate">
                        Rp {{ number_format($totalRealisasi, 0, ',', '.') }}
                    </div>
                </div>
                <div class="text-center">
                    <div class="text-[10px] font-bold uppercase text-emerald-500">Sisa</div>
                    <div class="text-xs font-extrabold {{ $totalSisa >= 0 ? 'text-emerald-700 dark:text-emerald-300' : 'text-rose-600' }} mt-0.5 truncate">
                        Rp {{ number_format($totalSisa, 0, ',', '.') }}
                    </div>
                </div>
            </div>
            <div class="space-y-1">
                <div class="flex items-center justify-between text-[11px]">
                    <span class="font-semibold text-slate-500">Serapan Anggaran</span>
                    <span class="font-extrabold text-sky-600 dark:text-sky-400">{{ number_format($persenTotal, 1, ',', '.') }}%</span>
                </div>
                <div class="w-full h-2 rounded-full bg-slate-100 dark:bg-zinc-800 overflow-hidden">
                    <div class="h-full rounded-full bg-sky-500 transition-all" style="width: {{ min(100, $persenTotal) }}%"></div>
                </div>
            </div>
        </div>

        {{-- Card per Nama Kegiatan --}}
        @forelse ($groupedKegiatan as $keg)
            <div wire:key="keg-{{ $keg['id'] }}"
                class="rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 p-3.5 shadow-xs space-y-2.5">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="text-[10px] font-bold uppercase tracking-wide text-amber-600 dark:text-amber-400">
                            {{ $keg['kode_program'] ? '[' . $keg['kode_program'] . '] ' : '' }}{{ $keg['program'] }}
                        </div>
                        <h3 class="text-xs font-extrabold text-slate-900 dark:text-white leading-snug mt-0.5">
                            {{ $keg['kode_kegiatan'] ? '[' . $keg['kode_kegiatan'] . '] ' : '' }}{{ $keg['nama_kegiatan'] }}
                        </h3>
                    </div>
                    <span class="shrink-0 px-2 py-0.5 rounded-lg bg-slate-100 dark:bg-zinc-800 text-[10px] font-bold text-slate-600 dark:text-zinc-300">
                        {{ $keg['bidang'] }}
                    </span>
                </div>

                @php
                    $kegRealisasi = (float) ($keg['realisasi'] ?? ($keg['pagu'] - $keg['sisa']));
                    $kegPersen = $keg['pagu'] > 0 ? round(($kegRealisasi / $keg['pagu']) * 100, 1) : 0;
                @endphp
                <div class="space-y-1.5 text-[11px] bg-slate-50 dark:bg-zinc-950 rounded-xl px-2.5 py-2 border border-slate-100 dark:border-zinc-800">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-slate-500">Tersedia: <strong class="text-slate-800 dark:text-zinc-100">Rp {{ number_format($keg['pagu'], 0, ',', '.') }}</strong></span>
                        <span class="font-extrabold text-sky-600 dark:text-sky-400">{{ number_format($kegPersen, 1, ',', '.') }}%</span>
                    </div>
                    <div class="w-full h-1.5 rounded-full bg-slate-200 dark:bg-zinc-800 overflow-hidden">
                        <div class="h-full rounded-full bg-sky-500" style="width: {{ min(100, $kegPersen) }}%"></div>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-sky-700 dark:text-sky-400 font-semibold">Realisasi: Rp {{ number_format($kegRealisasi, 0, ',', '.') }}</span>
                        <span class="text-emerald-700 dark:text-emerald-400 font-bold">Sisa: Rp {{ number_format($keg['sisa'], 0, ',', '.') }}</span>
                    </div>
                </div>

                <div class="divide-y divide-slate-100 dark:divide-zinc-800">
                    @foreach ($keg['subs'] as $sub)
                        <div class="py-2 first:pt-1 last:pb-0 space-y-1">
                            <div class="text-xs font-semibold text-slate-700 dark:text-zinc-200 leading-snug">
                                {{ $sub->kode_sub_kegiatan ? '[' . $sub->kode_sub_kegiatan . '] ' : '' }}{{ $sub->nama_sub_kegiatan }}
                            </div>
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-0.5 text-[11px]">
                                <span class="text-slate-500">Pagu: <strong class="text-slate-800 dark:text-zinc-100">Rp {{ number_format((float) $sub->total_pagu, 0, ',', '.') }}</strong></span>
                                <span class="text-sky-600 dark:text-sky-400">Realisasi: Rp {{ number_format((float) $sub->total_realisasi, 0, ',', '.') }}</span>
                                <span class="font-bold {{ $sub->sisa_pagu >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600' }}">Sisa: Rp {{ number_format((float) $sub->sisa_pagu, 0, ',', '.') }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 p-6 text-center space-y-1">
                <div class="text-xs font-bold text-slate-700 dark:text-zinc-200">Data anggaran tidak ditemukan</div>
                <div class="text-[11px] text-slate-400">Coba pilih bidang lain atau ubah kata kunci pencarian.</div>
            </div>
        @endforelse
    </div>
</div>
