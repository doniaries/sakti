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
            'semua' => ['label' => "Semua ({$eligible->count()})", 'bg' => '#1f2937'],
            'wfh' => ['label' => "WFH ({$wfhCount})", 'bg' => '#059669'],
            'wfo' => ['label' => "WFO ({$wfoCount})", 'bg' => '#0284c7'],
            'A' => ['label' => "Grup A ({$grupACount})", 'bg' => '#4f46e5'],
            'B' => ['label' => "Grup B ({$grupBCount})", 'bg' => '#d97706'],
            'kosong' => ['label' => "Belum Diatur ({$kosongCount})", 'bg' => '#e11d48'],
        ];
    @endphp
    <div class="space-y-4">
        <div class="text-xs text-gray-500 dark:text-gray-400">
            Jadwal aktif: <strong>Jumat, {{ $info['tanggal_label'] }} (Minggu ke-{{ $info['minggu_ke'] }})</strong> &mdash;
            WFH: <strong>Grup {{ $info['wfh_group'] }}</strong> &bull; WFO: <strong>Grup {{ $info['wfo_group'] }}</strong>
            <span class="ml-1">(rotasi otomatis tiap bulan ganjil/genap)</span>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @foreach ($tabs as $key => $tab)
                @php $isActive = $activeTab === $key; @endphp
                <button
                    type="button"
                    wire:click="setTab('{{ $key }}')"
                    @if ($isActive)
                        style="background-color: {{ $tab['bg'] }}; border-color: {{ $tab['bg'] }}; color: #ffffff;"
                    @endif
                    @class([
                        'px-3.5 py-2 rounded-lg text-xs font-semibold transition cursor-pointer border shadow-xs',
                        'bg-white dark:bg-gray-900 text-gray-700 dark:text-gray-200 border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800' => ! $isActive,
                    ])
                >
                    {{ $tab['label'] }}
                </button>
            @endforeach
        </div>

        {{ $this->table }}
    </div>
</x-filament-panels::page>
