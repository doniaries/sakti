@props([
    'maxHeight' => 'max-h-[360px]',
    'label' => null,
    'count' => null,
])

<div>
    @if ($label || !is_null($count))
        <div class="flex items-center justify-between mb-2 px-1">
            <span class="text-xs font-extrabold text-slate-700 dark:text-zinc-200">{{ $label }}</span>
            @if (!is_null($count))
                <span class="px-2 py-0.5 rounded-full bg-amber-100 dark:bg-amber-900/60 text-amber-800 dark:text-amber-200 text-xs font-extrabold">
                    {{ $count }} Data
                </span>
            @endif
        </div>
    @endif
    <div {{ $attributes->merge(['class' => $maxHeight . ' overflow-y-auto overflow-x-hidden pr-1 space-y-3']) }}>
        {{ $slot }}
    </div>
</div>
