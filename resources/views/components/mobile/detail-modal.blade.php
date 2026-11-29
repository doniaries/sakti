@props([
    'show' => 'false',
    'close' => '',
    'badge' => null,
    'title' => 'Detail Informasi',
])

<div x-show="{{ $show }}" x-cloak
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    @click.self="{{ $close }}"
    class="fixed inset-0 z-[90] flex items-end sm:items-center justify-center bg-slate-950/60 backdrop-blur-xs">
    <div x-show="{{ $show }}"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="translate-y-full sm:translate-y-4 sm:scale-95 opacity-0"
        x-transition:enter-end="translate-y-0 sm:scale-100 opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="translate-y-0 sm:scale-100 opacity-100"
        x-transition:leave-end="translate-y-full sm:translate-y-4 sm:scale-95 opacity-0"
        class="w-full max-w-md bg-white dark:bg-zinc-900 rounded-t-[28px] sm:rounded-3xl p-5 shadow-2xl max-h-[86dvh] flex flex-col">
        <div class="w-10 h-1 bg-slate-200 dark:bg-zinc-700 rounded-full mx-auto mb-3 sm:hidden shrink-0"></div>
        <div class="flex items-start justify-between gap-2 pb-3 border-b border-slate-100 dark:border-zinc-800 shrink-0">
            <div class="min-w-0">
                @if ($badge)
                    <span class="inline-block px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-sky-100 text-sky-700 mb-1"
                        {!! is_string($badge) && str_starts_with($badge, 'x:') ? 'x-text="' . substr($badge, 2) . '"' : '' !!}>
                        {{ is_string($badge) && str_starts_with($badge, 'x:') ? '' : $badge }}
                    </span>
                @endif
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white leading-snug"
                    {!! is_string($title) && str_starts_with($title, 'x:') ? 'x-text="' . substr($title, 2) . '"' : '' !!}>
                    {{ is_string($title) && str_starts_with($title, 'x:') ? '' : $title }}
                </h3>
            </div>
            <button type="button" @click="{{ $close }}"
                class="w-8 h-8 rounded-full bg-slate-100 dark:bg-zinc-800 text-slate-500 flex items-center justify-center shrink-0 cursor-pointer">
                <i class="fa-solid fa-xmark text-xs"></i>
            </button>
        </div>

        <div class="flex-1 overflow-y-auto py-3 space-y-2.5 text-xs">
            {{ $slot }}
        </div>
    </div>
</div>
