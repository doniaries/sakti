<x-filament-panels::page>
    @php
        $eligible = \App\Filament\Pages\JadwalWfhPage::getEligiblePegawais();
        $info = \App\Filament\Pages\JadwalWfhPage::getActiveFridayInfo();
        $wfhCount = $eligible->where('wfh_group', $info['wfh_group'])->count();
        $wfoCount = $eligible->where('wfh_group', $info['wfo_group'])->count();
        $grupACount = $eligible->where('wfh_group', 'A')->count();
        $grupBCount = $eligible->where('wfh_group', 'B')->count();
        $kosongCount = $eligible->whereNull('wfh_group')->count();

        $tabs = [
            'semua' => "Semua ({$eligible->count()})",
            'wfh' => "WFH ({$wfhCount})",
            'wfo' => "WFO ({$wfoCount})",
            'A' => "Grup A ({$grupACount})",
            'B' => "Grup B ({$grupBCount})",
            'kosong' => "Belum Diatur ({$kosongCount})",
        ];
    @endphp
    <div class="space-y-4">
        <div class="text-xs text-gray-500 dark:text-gray-400">
            Jadwal aktif: <strong>Jumat, {{ $info['tanggal_label'] }} (Minggu ke-{{ $info['minggu_ke'] }})</strong> &mdash;
            WFH: <strong>Grup {{ $info['wfh_group'] }}</strong> &bull; WFO: <strong>Grup {{ $info['wfo_group'] }}</strong>
            <span class="ml-1">(rotasi otomatis tiap bulan ganjil/genap)</span>
        </div>

        <div class="flex flex-wrap items-center gap-2">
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
