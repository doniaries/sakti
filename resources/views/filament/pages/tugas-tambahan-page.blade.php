<x-filament-panels::page>
    <div class="fi-ta-ctn divide-y divide-gray-200 overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:divide-white/10 dark:bg-gray-900 dark:ring-white/10">
        <div class="overflow-x-auto">
            <table class="fi-ta-table w-full table-auto divide-y divide-gray-200 text-start dark:divide-white/5">
                <thead class="divide-y divide-gray-200 dark:divide-white/5">
                    <tr class="bg-gray-50 dark:bg-white/5">
                        <th class="fi-ta-header-cell px-4 py-3.5 text-start text-sm font-semibold text-gray-950 dark:text-white">Tugas Tambahan</th>
                        <th class="fi-ta-header-cell px-4 py-3.5 text-start text-sm font-semibold text-gray-950 dark:text-white">Petugas Saat Ini</th>
                        <th class="fi-ta-header-cell px-4 py-3.5 text-end text-sm font-semibold text-gray-950 dark:text-white">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-white/5">
                    @foreach ($tasks as $task)
                        <tr class="transition duration-75 hover:bg-gray-50 dark:hover:bg-white/5">
                            <td class="px-4 py-3.5 align-top">
                                <div class="text-sm font-semibold text-gray-950 dark:text-white">{{ $task['label'] }}</div>
                                <div class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ $task['desc'] }}</div>
                            </td>
                            <td class="px-4 py-3.5 align-top">
                                @if ($task['users'] !== [])
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach ($task['users'] as $name)
                                            <x-filament::badge color="info">{{ $name }}</x-filament::badge>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-xs text-gray-400 italic">Belum ada petugas</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-end align-top whitespace-nowrap">
                                {{ ($this->aturPetugasAction)(['taskKey' => $task['key']]) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <x-filament-actions::modals />
</x-filament-panels::page>
