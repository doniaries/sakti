@php
    $items = $items ?? [];
    $missingRequired = collect($items)->where('is_required', true)->where('uploaded', false)->count();
@endphp

<div class="space-y-2 text-xs">
    @if ($missingRequired > 0)
        <div style="background-color:#fef2f2;border:1px solid #fca5a5;color:#991b1b;" class="rounded-lg px-3 py-2 font-bold">
            ⚠️ Dokumen Belum Lengkap ({{ $missingRequired }} syarat wajib belum diunggah)
        </div>
    @elseif (count($items) > 0)
        <div style="background-color:#ecfdf5;border:1px solid #6ee7b7;color:#065f46;" class="rounded-lg px-3 py-2 font-bold">
            ✓ Syarat Dokumen Wajib Sudah Lengkap
        </div>
    @endif

    <ul class="divide-y divide-gray-200 dark:divide-white/10 rounded-lg border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900">
        @forelse ($items as $item)
            <li class="px-3 py-2 flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <div class="font-semibold text-gray-900 dark:text-gray-100">
                        <span class="text-[11px] font-bold {{ $item['is_required'] ? 'text-rose-600' : 'text-gray-500' }}">
                            [{{ $item['is_required'] ? 'Wajib' : 'Opsional' }}]
                        </span>
                        {{ $item['nama'] }}
                    </div>
                    @if (! empty($item['keterangan']))
                        <div class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">{{ $item['keterangan'] }}</div>
                    @endif
                </div>
                <span
                    class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-bold"
                    style="{{ $item['uploaded'] ? 'background-color:#ecfdf5;color:#047857;border:1px solid #6ee7b7;' : 'background-color:#fef2f2;color:#b91c1c;border:1px solid #fca5a5;' }}"
                >
                    {{ $item['uploaded'] ? '✓ Ada' : 'Belum Lengkap' }}
                </span>
            </li>
        @empty
            <li class="px-3 py-2 text-gray-500">Tidak ada daftar syarat khusus untuk jenis belanja ini.</li>
        @endforelse
    </ul>
</div>
