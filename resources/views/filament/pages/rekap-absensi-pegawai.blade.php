<x-filament-panels::page>
    <div class="space-y-4">
        <div class="rounded-xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-4 space-y-3">
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" wire:click="$set('mode', 'harian')"
                    class="px-4 py-2 rounded-lg text-sm font-semibold transition {{ $mode === 'harian' ? 'bg-primary-600 text-white' : 'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300' }}">
                    Per Hari
                </button>
                <button type="button" wire:click="$set('mode', 'bulanan')"
                    class="px-4 py-2 rounded-lg text-sm font-semibold transition {{ $mode === 'bulanan' ? 'bg-primary-600 text-white' : 'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300' }}">
                    Per Bulan
                </button>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                @if ($mode === 'harian')
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1">Tanggal</label>
                        <input type="date" wire:model.live="tanggal" max="{{ now()->toDateString() }}"
                            class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-950 text-sm">
                    </div>
                @else
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1">Tahun</label>
                        <select wire:model.live="tahun"
                            class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-950 text-sm">
                            @for ($y = (int) now()->format('Y'); $y >= 2024; $y--)
                                <option value="{{ $y }}">{{ $y }}</option>
                            @endfor
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1">Bulan</label>
                        <select wire:model.live="bulan"
                            class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-950 text-sm">
                            <option value="0">Semua Bulan (Tahunan)</option>
                            @foreach ([1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'] as $mNum => $mName)
                                <option value="{{ $mNum }}">{{ $mName }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1">Bidang</label>
                    <select wire:model.live="bidangId"
                        class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-950 text-sm">
                        <option value="">Semua Bidang</option>
                        @foreach ($bidangs as $bidang)
                            <option value="{{ $bidang->id }}">{{ $bidang->nama }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1">Cari Pegawai</label>
                    <input type="text" wire:model.live.debounce.300ms="search" placeholder="Ketik nama pegawai..."
                        class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-950 text-sm">
                </div>
            </div>
        </div>

        <div class="rounded-xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 overflow-x-auto">
            @if ($mode === 'harian')
                <table class="w-full text-sm text-left">
                    <thead class="bg-gray-50 dark:bg-gray-800/60 text-xs uppercase text-gray-600 dark:text-gray-400">
                        <tr>
                            <th class="px-4 py-3">Pegawai</th>
                            <th class="px-4 py-3">Bidang</th>
                            <th class="px-4 py-3">Jam Masuk</th>
                            <th class="px-4 py-3">Jam Pulang</th>
                            <th class="px-4 py-3">Durasi</th>
                            <th class="px-4 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($rows as $row)
                            <tr>
                                <td class="px-4 py-2.5 font-medium text-gray-900 dark:text-white">{{ $row['name'] }}</td>
                                <td class="px-4 py-2.5 text-gray-600 dark:text-gray-400">{{ $row['bidang'] }}</td>
                                <td class="px-4 py-2.5 font-mono">{{ $row['jam_masuk'] }}</td>
                                <td class="px-4 py-2.5 font-mono">{{ $row['jam_pulang'] }}</td>
                                <td class="px-4 py-2.5">{{ $row['durasi'] }}</td>
                                <td class="px-4 py-2.5 uppercase text-xs font-bold">{{ str_replace('_', ' ', $row['status']) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-gray-500">Tidak ada data pegawai.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @else
                <table class="w-full text-sm text-left">
                    <thead class="bg-gray-50 dark:bg-gray-800/60 text-xs uppercase text-gray-600 dark:text-gray-400">
                        <tr>
                            <th class="px-4 py-3">Pegawai</th>
                            <th class="px-4 py-3">Bidang</th>
                            <th class="px-3 py-3 text-center">Hadir</th>
                            <th class="px-3 py-3 text-center">Telat</th>
                            <th class="px-3 py-3 text-center">Izin</th>
                            <th class="px-3 py-3 text-center">Sakit</th>
                            <th class="px-3 py-3 text-center">Cuti</th>
                            <th class="px-3 py-3 text-center">DL</th>
                            <th class="px-3 py-3 text-center">Alpa</th>
                            <th class="px-3 py-3 text-center">%</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($rows as $row)
                            <tr>
                                <td class="px-4 py-2.5 font-medium text-gray-900 dark:text-white">{{ $row['name'] }}</td>
                                <td class="px-4 py-2.5 text-gray-600 dark:text-gray-400">{{ $row['bidang'] }}</td>
                                <td class="px-3 py-2.5 text-center font-semibold text-emerald-600">{{ $row['hadir'] }}</td>
                                <td class="px-3 py-2.5 text-center font-semibold text-amber-600">{{ $row['terlambat'] }}</td>
                                <td class="px-3 py-2.5 text-center">{{ $row['izin'] }}</td>
                                <td class="px-3 py-2.5 text-center">{{ $row['sakit'] }}</td>
                                <td class="px-3 py-2.5 text-center">{{ $row['cuti'] }}</td>
                                <td class="px-3 py-2.5 text-center">{{ $row['dinas_luar'] }}</td>
                                <td class="px-3 py-2.5 text-center font-semibold text-rose-600">{{ $row['tidak_hadir'] }}</td>
                                <td class="px-3 py-2.5 text-center font-bold">{{ $row['persen'] }}%</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="px-4 py-8 text-center text-gray-500">Tidak ada data pegawai.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @endif
        </div>
    </div>
</x-filament-panels::page>
