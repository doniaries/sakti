<x-filament-panels::page>
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Aktifkan atau matikan setiap jenis notifikasi otomatis maupun notifikasi modul di seluruh sistem SAKTI.
            </p>
            <div class="flex items-center gap-2">
                <x-filament::button color="success" size="sm" wire:click="setSemua(true)">
                    Aktifkan Semua
                </x-filament::button>
                <x-filament::button color="danger" size="sm" wire:click="setSemua(false)">
                    Matikan Semua
                </x-filament::button>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach ($this->metaList as $key => $meta)
                @php
                    $isActive = (bool) ($notifikasiAktif[$key] ?? false);
                @endphp
                <div wire:key="fil-notif-{{ $key }}"
                    class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-4 flex items-center justify-between gap-4 shadow-xs">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="font-semibold text-sm text-gray-900 dark:text-white">{{ $meta['label'] }}</span>
                            <x-filament::badge :color="$isActive ? 'success' : 'gray'">
                                {{ $isActive ? 'Aktif' : 'Nonaktif' }}
                            </x-filament::badge>
                        </div>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">{{ $meta['deskripsi'] }}</p>
                    </div>

                    <x-filament::button
                        :color="$isActive ? 'success' : 'gray'"
                        size="sm"
                        wire:click="toggle('{{ $key }}')">
                        {{ $isActive ? 'Matikan' : 'Aktifkan' }}
                    </x-filament::button>
                </div>
            @endforeach
        </div>
    </div>
</x-filament-panels::page>
