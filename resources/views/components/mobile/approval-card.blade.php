@props([
    'title',
    'subtitle' => null,
    'date' => null,
    'summary' => null,
    'copyable' => false,
])

<div {{ $attributes->merge(['class' => 'p-3.5 rounded-2xl bg-white dark:bg-[#132338] border border-slate-200 dark:border-slate-700/70 shadow-xs cursor-pointer transition hover:border-sky-300 dark:hover:border-cyan-500/50']) }}
    x-data="{ openDetail: false }"
    @click="openDetail = !openDetail">
    <div class="flex items-start justify-between gap-2 mb-1.5">
        <div class="min-w-0 flex-1 space-y-0.5">
            <div class="flex items-center gap-1.5 flex-wrap">
                <p class="text-xs font-extrabold text-slate-900 dark:text-white leading-snug break-words">{{ $title }}</p>
                @if ($copyable)
                    <button type="button" x-data="{ copied: false }"
                        @click.stop="navigator.clipboard?.writeText(@js((string) $title)); copied = true; setTimeout(() => copied = false, 1500); $dispatch('notify', { type: 'success', title: 'Disalin', message: 'Nomor ' + @js((string) $title) + ' berhasil disalin.' });"
                        title="Salin nomor" aria-label="Salin nomor"
                        class="inline-flex items-center justify-center w-6 h-6 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-500 hover:text-sky-600 dark:text-slate-400 cursor-pointer shrink-0">
                        <i class="fa-regular text-[11px]" :class="copied ? 'fa-circle-check text-emerald-600' : 'fa-copy'"></i>
                    </button>
                @endif
            </div>
            @if ($subtitle)
                <p class="text-[13px] font-semibold text-sky-600 dark:text-cyan-400 leading-snug break-words">{{ $subtitle }}</p>
            @endif
            @if ($date)
                <span class="inline-block text-[11px] font-medium text-slate-500 dark:text-slate-400">{{ $date }}</span>
            @endif
        </div>
        <div class="flex items-center shrink-0 pt-0.5">
            <i class="fa-solid text-[10px] text-slate-400" :class="openDetail ? 'fa-chevron-up' : 'fa-chevron-down'"></i>
        </div>
    </div>

    @if ($summary)
        <p class="text-xs text-slate-600 dark:text-slate-300" :class="openDetail ? 'mb-2.5' : ''">{{ $summary }}</p>
    @endif

    <div x-show="openDetail" x-collapse @click.stop class="mt-2.5 space-y-3">
        @if (trim($slot))
            <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700/60 text-xs space-y-1.5 text-slate-700 dark:text-slate-300">
                {{ $slot }}
            </div>
        @endif

        @isset($actions)
            <div class="flex items-center gap-2">
                {{ $actions }}
            </div>
        @endisset
    </div>
</div>
