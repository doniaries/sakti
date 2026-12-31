@php
    $tahunAktif = \App\Models\PengaturanAplikasi::getTahunAnggaranAktif();
    $rawTahun = request()->query('tahun');
    if (! filled($rawTahun) && request()->is('livewire/*') && request()->header('Referer')) {
        $refQuery = [];
        parse_str(parse_url(request()->header('Referer'), PHP_URL_QUERY) ?? '', $refQuery);
        $rawTahun = $refQuery['tahun'] ?? null;
    }
    $selectedTahun = filled($rawTahun) ? (int) $rawTahun : $tahunAktif;
    $daftarTahun = \App\Models\MasterSubKegiatan::query()
        ->distinct()
        ->pluck('tahun_anggaran')
        ->push($tahunAktif)
        ->push(2026)
        ->push(2027)
        ->filter()
        ->map(fn ($y) => (int) $y)
        ->unique()
        ->sortDesc()
        ->values();
@endphp

<div class="inline-flex items-center gap-1.5 rounded-lg border border-primary-500/30 bg-primary-500/10 px-3 py-1 text-xs font-semibold text-primary-600 shadow-sm dark:border-primary-400/30 dark:bg-primary-950/40 dark:text-primary-300" wire:key="toolbar-keterangan-tahun">
    <x-heroicon-m-calendar-days class="h-4 w-4 text-primary-600 dark:text-primary-400" />
    <span>Tahun Anggaran:</span>
    <select
        aria-label="Pilih Tahun Anggaran"
        onchange="const u = new URL(window.location.href); u.searchParams.set('tahun', this.value); u.searchParams.delete('page'); window.location.href = u.toString();"
        class="h-6 rounded-md border border-primary-400/50 bg-white px-2 text-xs font-bold text-primary-700 focus:border-primary-500 focus:outline-none dark:border-primary-500/40 dark:bg-zinc-900 dark:text-primary-200 cursor-pointer"
    >
        @foreach ($daftarTahun as $yr)
            <option value="{{ $yr }}" {{ $selectedTahun === $yr ? 'selected' : '' }}>{{ $yr }}</option>
        @endforeach
    </select>
</div>
