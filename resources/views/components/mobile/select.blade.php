@props([
    'options' => [],
    'groups' => [],
    'placeholder' => '-- Pilih --',
    'searchable' => null,
    'inline' => false,
    'value' => null,
    'title' => null,
    'emptyLabel' => null,
    'buttonClass' => null,
])

@php
    $normalized = [];
    $isList = is_array($options) && array_is_list($options);
    foreach ($options as $key => $val) {
        if ($isList) {
            $normalized[] = ['value' => (string) $val, 'label' => (string) $val];
        } else {
            $normalized[] = ['value' => (string) $key, 'label' => (string) $val];
        }
    }
    $isSearchable = $searchable ?? (count($normalized) > 6);
@endphp

<div x-data="{
        open: false,
        search: '',
        value: null,
        options: @js($normalized),
        get selectedLabel() {
            const found = this.options.find(o => String(o.value) === String(this.value ?? ''));
            return found ? found.label : @js($placeholder);
        },
        get filteredOptions() {
            if (!this.search.trim()) return this.options;
            const q = this.search.toLowerCase();
            return this.options.filter(o => o.label.toLowerCase().includes(q));
        },
        choose(val) {
            this.value = val;
            this.open = false;
            this.search = '';
        }
    }"
    x-modelable="value"
    {{ $attributes->merge(['class' => 'relative']) }}
    @click.outside="open = false">
    <button type="button" @click="open = !open"
        class="w-full px-3 py-2.5 rounded-xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 text-xs font-semibold text-left flex items-center justify-between gap-2 focus:outline-none focus:border-sky-500 cursor-pointer">
        <span class="truncate" :class="value ? 'text-slate-800 dark:text-white' : 'text-slate-400'" x-text="selectedLabel"></span>
        <i class="fa-solid fa-chevron-down text-[10px] text-slate-400 shrink-0 transition-transform" :class="open ? 'rotate-180' : ''"></i>
    </button>

    <div x-show="open" x-cloak x-transition
        class="absolute z-50 mt-1.5 w-full rounded-2xl bg-white dark:bg-[#132338] border border-slate-200 dark:border-slate-700 shadow-xl overflow-hidden">
        @if ($isSearchable)
            <div class="p-2 border-b border-slate-100 dark:border-slate-700/70">
                <input type="text" x-model="search" placeholder="Cari..."
                    class="w-full px-2.5 py-1.5 rounded-lg bg-slate-50 dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 text-xs text-slate-800 dark:text-white focus:outline-none focus:border-sky-500">
            </div>
        @endif
        <div class="max-h-52 overflow-y-auto p-1 space-y-0.5">
            <button type="button" @click="choose('')"
                class="w-full px-2.5 py-2 rounded-xl text-left text-xs text-slate-400 hover:bg-slate-50 dark:hover:bg-white/5 cursor-pointer">
                {{ $placeholder }}
            </button>
            <template x-for="opt in filteredOptions" :key="opt.value">
                <button type="button" @click="choose(opt.value)"
                    :class="String(value ?? '') === String(opt.value) ? 'bg-sky-50 dark:bg-sky-900/40 text-sky-700 dark:text-sky-300 font-bold' : 'text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-white/5'"
                    class="w-full px-2.5 py-2 rounded-xl text-left text-xs flex items-center justify-between gap-2 cursor-pointer">
                    <span class="truncate" x-text="opt.label"></span>
                    <i x-show="String(value ?? '') === String(opt.value)" class="fa-solid fa-check text-[10px] text-sky-600 shrink-0"></i>
                </button>
            </template>
        </div>
    </div>
</div>
