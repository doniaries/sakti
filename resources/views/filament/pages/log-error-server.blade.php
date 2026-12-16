<x-filament-panels::page>
    <div class="space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800">
            <div>
                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">File Log</label>
                <select wire:model.live="selectedFile" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-950 text-sm">
                    @foreach($this->getLogFiles() as $file => $label)
                        <option value="{{ $file }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Level Log</label>
                <select wire:model.live="levelFilter" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-950 text-sm">
                    <option value="ERROR">ERROR</option>
                    <option value="CRITICAL">CRITICAL</option>
                    <option value="WARNING">WARNING</option>
                    <option value="INFO">INFO</option>
                    <option value="ALL">Semua Level</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Cari Pesan / File</label>
                <input type="text" wire:model.live.debounce.350ms="search" placeholder="Contoh: isModulAktif, SQLSTATE, Route..." class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-950 text-sm">
            </div>
        </div>

        <div class="space-y-2.5">
            @forelse($this->entries as $idx => $entry)
                @php
                    $badgeColor = match ($entry['level']) {
                        'ERROR', 'CRITICAL', 'EMERGENCY', 'ALERT' => 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-300',
                        'WARNING' => 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300',
                        default => 'bg-sky-100 text-sky-800 dark:bg-sky-950 dark:text-sky-300',
                    };
                @endphp
                <div x-data="{ open: false }" class="rounded-xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded-md text-xs font-bold {{ $badgeColor }}">{{ $entry['level'] }}</span>
                            <span class="text-xs font-mono text-gray-500 dark:text-gray-400">{{ $entry['timestamp'] }} ({{ $entry['env'] }})</span>
                        </div>
                        @if($entry['trace'] !== '')
                            <button type="button" @click="open = !open" class="text-xs font-semibold text-primary-600 hover:underline">
                                <span x-show="!open">Lihat Stack Trace</span>
                                <span x-show="open">Tutup Stack Trace</span>
                            </button>
                        @endif
                    </div>
                    <p class="mt-2 text-sm font-mono text-gray-900 dark:text-gray-100 break-words">{{ $entry['message'] }}</p>
                    @if($entry['trace'] !== '')
                        <pre x-show="open" x-cloak class="mt-3 p-3 rounded-lg bg-gray-950 text-gray-100 text-xs overflow-x-auto max-h-80">{{ $entry['trace'] }}</pre>
                    @endif
                </div>
            @empty
                <div class="rounded-xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-8 text-center text-sm text-gray-500 dark:text-gray-400">
                    Tidak ada entri log untuk filter saat ini.
                </div>
            @endforelse
        </div>
    </div>
</x-filament-panels::page>
