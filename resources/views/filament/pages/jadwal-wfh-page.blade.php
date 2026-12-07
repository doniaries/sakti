<x-filament-panels::page>
    <div class="space-y-4">
        <div class="flex flex-wrap items-center gap-2">
            @php
                $tabs = [
                    'semua' => 'Semua Pegawai',
                    'A' => 'Grup A (Jumat Minggu ke-2)',
                    'B' => 'Grup B (Jumat Minggu ke-3)',
                    'kosong' => 'Belum Diatur',
                ];
            @endphp
            @foreach ($tabs as $key => $label)
                <button
                    type="button"
                    wire:click="setTab('{{ $key }}')"
                    @class([
                        'px-3.5 py-2 rounded-lg text-xs font-semibold transition cursor-pointer border',
                        'bg-primary-600 text-white border-primary-600 shadow-xs' => $activeTab === $key,
                        'bg-white dark:bg-gray-900 text-gray-700 dark:text-gray-200 border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800' => $activeTab !== $key,
                    ])
                >
                    {{ $label }}
                </button>
            @endforeach
        </div>

        {{ $this->table }}
    </div>
</x-filament-panels::page>
