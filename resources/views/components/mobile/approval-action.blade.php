@props([
    'variant' => 'approve', // approve | revisi | reject
    'icon' => null,
])

@php
    $styles = match ($variant) {
        'approve' => 'bg-emerald-600 hover:bg-emerald-700 text-white',
        'revisi' => 'bg-amber-50 dark:bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-500/30 hover:bg-amber-100',
        'reject' => 'bg-rose-50 dark:bg-rose-500/15 text-rose-600 dark:text-rose-300 border border-rose-200 dark:border-rose-500/30 hover:bg-rose-100',
        default => 'bg-slate-100 text-slate-700',
    };
    $defaultIcon = match ($variant) {
        'approve' => 'fa-check',
        'revisi' => 'fa-rotate-left',
        'reject' => 'fa-xmark',
        default => null,
    };
    $iconClass = $icon ?? $defaultIcon;
@endphp

<button type="button" {{ $attributes->merge(['class' => "flex-1 py-2 px-2 rounded-xl text-xs font-bold transition cursor-pointer flex items-center justify-center gap-1 {$styles}"]) }}>
    @if ($iconClass)
        <i class="fa-solid {{ $iconClass }}"></i>
    @endif
    <span>{{ $slot }}</span>
</button>
