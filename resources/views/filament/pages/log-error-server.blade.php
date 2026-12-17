<x-filament-panels::page>
    <div class="space-y-4" x-data="{
        copiedAll: false,
        copyText(text) {
            if (navigator.clipboard && window.isSecureContext) {
                return navigator.clipboard.writeText(text);
            }
            const ta = document.createElement('textarea');
            ta.value = text;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            document.execCommand('copy');
            document.body.removeChild(ta);
            return Promise.resolve();
        }
    }">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-3 bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 items-end">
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
            <div>
                @php
                    $top5Text = collect($this->entries)->take(5)->map(function ($e) {
                        $traceShort = $e['trace'] !== '' ? implode("\n", array_slice(explode("\n", $e['trace']), 0, 10)) : '';
                        return "[{$e['timestamp']}] ({$e['env']}) {$e['level']}:\n{$e['message']}" . ($traceShort !== '' ? "\nTrace:\n{$traceShort}" : '');
                    })->implode("\n\n---\n\n");
                @endphp
                <button type="button"
                    @click="copyText(@js($top5Text)).then(() => { copiedAll = true; setTimeout(() => copiedAll = false, 2000); })"
                    @disabled($this->entries->isEmpty())
                    class="w-full px-3 py-2 rounded-lg bg-primary-600 hover:bg-primary-700 disabled:opacity-50 text-white text-xs font-bold cursor-pointer transition">
                    <span x-show="!copiedAll">Salin 5 Log Terbaru (untuk AI)</span>
                    <span x-show="copiedAll" x-cloak>Tersalin!</span>
                </button>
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
                    $traceRingkas = $entry['trace'] !== '' ? implode("\n", array_slice(explode("\n", $entry['trace']), 0, 15)) : '';
                    $copyPayload = "[{$entry['timestamp']}] ({$entry['env']}) {$entry['level']}:\n{$entry['message']}"
                        . ($traceRingkas !== '' ? "\n\nStack Trace:\n{$traceRingkas}" : '');
                @endphp
                <div x-data="{ open: false, copied: false }" class="rounded-xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded-md text-xs font-bold {{ $badgeColor }}">{{ $entry['level'] }}</span>
                            <span class="text-xs font-mono text-gray-500 dark:text-gray-400">{{ $entry['timestamp'] }} ({{ $entry['env'] }})</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <button type="button"
                                @click="copyText(@js($copyPayload)).then(() => { copied = true; setTimeout(() => copied = false, 2000); })"
                                class="px-2.5 py-1 rounded-lg bg-gray-100 dark:bg-gray-800 hover:bg-primary-50 dark:hover:bg-primary-950 text-xs font-bold text-gray-700 dark:text-gray-200 cursor-pointer transition">
                                <span x-show="!copied">Salin Log</span>
                                <span x-show="copied" x-cloak class="text-emerald-600 dark:text-emerald-400">Tersalin ✓</span>
                            </button>
                            @if($entry['trace'] !== '')
                                <button type="button" @click="open = !open" class="text-xs font-semibold text-primary-600 hover:underline cursor-pointer">
                                    <span x-show="!open">Lihat Stack Trace</span>
                                    <span x-show="open">Tutup Stack Trace</span>
                                </button>
                            @endif
                        </div>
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
