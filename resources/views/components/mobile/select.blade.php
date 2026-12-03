@props([
    'options' => [],
    'groups' => [],
    'placeholder' => '-- Pilih --',
    'searchable' => null,
    'searchPlaceholder' => 'Cari...',
    'inline' => false,
    'value' => null,
    'wireModel' => null,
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

    $normalizedGroups = [];
    foreach ($groups as $grp) {
        $grpOpts = [];
        foreach ($grp['options'] ?? [] as $opt) {
            $grpOpts[] = [
                'value' => (string) ($opt['value'] ?? ''),
                'label' => (string) ($opt['label'] ?? ''),
                'badge' => (string) ($opt['badge'] ?? ''),
            ];
        }
        if ($grpOpts !== []) {
            $normalizedGroups[] = [
                'label' => (string) ($grp['label'] ?? ''),
                'options' => $grpOpts,
            ];
        }
    }

    $totalCount = count($normalized) + array_sum(array_map(fn ($g) => count($g['options']), $normalizedGroups));
    $isSearchable = $searchable ?? ($totalCount > 6);
@endphp

<div x-data="{
        open: false,
        search: '',
        activeGroup: 'all',
        value: @js($value !== null ? (string) $value : ''),
        options: @js($normalized),
        groups: @js($normalizedGroups),
        wireModel: @js($wireModel),
        get allOptions() {
            return this.options.concat(this.groups.flatMap(g => g.options));
        },
        get selectedLabel() {
            if (!this.value && @js($emptyLabel)) {
                return @js($emptyLabel);
            }
            const found = this.allOptions.find(o => String(o.value) === String(this.value ?? ''));
            return found ? found.label : @js($placeholder);
        },
        get filteredOptions() {
            if (!this.search.trim()) return this.options;
            const q = this.search.toLowerCase();
            return this.options.filter(o => o.label.toLowerCase().includes(q));
        },
        get filteredGroups() {
            const q = this.search.trim().toLowerCase();
            return this.groups
                .filter(g => this.activeGroup === 'all' || g.label === this.activeGroup)
                .map(g => ({
                    label: g.label,
                    options: !q
                        ? g.options
                        : g.options.filter(o => o.label.toLowerCase().includes(q) || g.label.toLowerCase().includes(q))
                }))
                .filter(g => g.options.length > 0);
        },
        choose(val) {
            this.value = val;
            this.open = false;
            this.search = '';
            if (this.wireModel && typeof $wire !== 'undefined') {
                $wire.set(this.wireModel, val === '' ? null : val);
            }
        }
    }"
    x-modelable="value"
    {{ $attributes->merge(['class' => 'relative']) }}
    @click.outside="open = false">
    <button type="button" @click="open = !open"
        class="w-full px-3 py-2.5 rounded-xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 text-xs font-semibold text-left flex items-center justify-between gap-2 focus:outline-none focus:border-sky-500 cursor-pointer {{ $buttonClass }}">
        <span class="truncate" :class="value ? 'text-slate-800 dark:text-white' : 'text-slate-400'" x-text="selectedLabel"></span>
        <i class="fa-solid fa-chevron-down text-[10px] text-slate-400 shrink-0 transition-transform" :class="open ? 'rotate-180' : ''"></i>
    </button>

    <div x-show="open" x-cloak x-transition
        class="absolute z-50 mt-1.5 w-full rounded-2xl bg-white dark:bg-[#132338] border border-slate-200 dark:border-slate-700 shadow-xl overflow-hidden">
        @if ($isSearchable)
            <div class="p-2 border-b border-slate-100 dark:border-slate-700/70">
                <input type="text" x-model="search" placeholder="{{ $searchPlaceholder }}"
                    class="w-full px-2.5 py-1.5 rounded-lg bg-slate-50 dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 text-xs text-slate-800 dark:text-white focus:outline-none focus:border-sky-500">
            </div>
        @endif
        <template x-if="groups.length > 1">
            <div class="flex items-center gap-1.5 px-2 py-1.5 border-b border-slate-100 dark:border-slate-700/70 overflow-x-auto no-scrollbar">
                <button type="button" @click="activeGroup = 'all'"
                    :class="activeGroup === 'all' ? 'bg-sky-600 text-white' : 'bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-slate-300'"
                    class="px-2.5 py-1 rounded-full text-[11px] font-bold whitespace-nowrap shrink-0 cursor-pointer transition-colors">
                    Semua
                </button>
                <template x-for="grp in groups" :key="'tab-' + grp.label">
                    <button type="button" @click="activeGroup = grp.label"
                        :class="activeGroup === grp.label ? 'bg-sky-600 text-white' : 'bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-slate-300'"
                        class="px-2.5 py-1 rounded-full text-[11px] font-bold whitespace-nowrap shrink-0 max-w-[160px] truncate cursor-pointer transition-colors"
                        x-text="grp.label">
                    </button>
                </template>
            </div>
        </template>
        <div class="max-h-60 overflow-y-auto p-1 space-y-0.5">
            <button type="button" @click="choose('')"
                :class="String(value ?? '') === '' ? 'bg-sky-50 dark:bg-sky-900/40 text-sky-700 dark:text-sky-300 font-bold' : 'text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-white/5'"
                class="w-full px-2.5 py-2 rounded-xl text-left text-xs flex items-center justify-between gap-2 cursor-pointer">
                <span>{{ $emptyLabel ?? $placeholder }}</span>
                <i x-show="String(value ?? '') === ''" class="fa-solid fa-check text-[10px] text-sky-600 shrink-0"></i>
            </button>
            <template x-for="opt in filteredOptions" :key="opt.value">
                <button type="button" @click="choose(opt.value)"
                    :class="String(value ?? '') === String(opt.value) ? 'bg-sky-50 dark:bg-sky-900/40 text-sky-700 dark:text-sky-300 font-bold' : 'text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-white/5'"
                    class="w-full px-2.5 py-2 rounded-xl text-left text-xs flex items-center justify-between gap-2 cursor-pointer">
                    <span class="truncate" x-text="opt.label"></span>
                    <i x-show="String(value ?? '') === String(opt.value)" class="fa-solid fa-check text-[10px] text-sky-600 shrink-0"></i>
                </button>
            </template>
            <template x-for="grp in filteredGroups" :key="grp.label">
                <div class="pt-1.5 first:pt-0">
                    <div class="px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-wider text-slate-400 dark:text-slate-500" x-text="grp.label"></div>
                    <template x-for="opt in grp.options" :key="opt.value">
                        <button type="button" @click="choose(opt.value)"
                            :class="String(value ?? '') === String(opt.value) ? 'bg-sky-50 dark:bg-sky-900/40 text-sky-700 dark:text-sky-300 font-bold' : 'text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-white/5'"
                            class="w-full px-2.5 py-2 rounded-xl text-left text-xs flex items-center justify-between gap-2 cursor-pointer">
                            <span class="truncate" x-text="opt.label"></span>
                            <span class="flex items-center gap-1.5 shrink-0">
                                <span x-show="opt.badge" class="text-[10px] px-1.5 py-0.5 rounded-md bg-slate-100 dark:bg-white/10 text-slate-500 dark:text-slate-300 font-semibold" x-text="opt.badge"></span>
                                <i x-show="String(value ?? '') === String(opt.value)" class="fa-solid fa-check text-[10px] text-sky-600"></i>
                            </span>
                        </button>
                    </template>
                </div>
            </template>
        </div>
    </div>
</div>
