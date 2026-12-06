@php
    $previewUrl = route('admin.rekap-absensi.cetak', array_filter([
        'mode' => $mode ?? 'bulanan',
        'tanggal' => $tanggal ?? now()->toDateString(),
        'tahun' => $tahun ?? now()->format('Y'),
        'bulan' => $bulan ?? now()->format('n'),
        'bidang_id' => $bidang_id ?? $bidangId ?? null,
        'search' => $search ?? '',
        'preview' => 1,
    ], fn ($v) => $v !== null && $v !== ''));
@endphp

<div class="w-full h-[78vh] rounded-xl overflow-hidden border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900">
    <iframe src="{{ $previewUrl }}" class="w-full h-full border-0" title="Pratinjau Rekap Absensi"></iframe>
</div>
