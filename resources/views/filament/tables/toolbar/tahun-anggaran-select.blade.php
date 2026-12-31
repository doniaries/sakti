@php
    $tahunAktif = \App\Models\PengaturanAplikasi::getTahunAnggaranAktif();
    $selectedTahun = (int) (request()->query('tahun') ?: $tahunAktif);
    $totalAktif = \App\Models\MasterSubKegiatan::where('tahun_anggaran', $tahunAktif)->count();
    $isLocked = $totalAktif > 0
        && \App\Models\MasterSubKegiatan::where('tahun_anggaran', $tahunAktif)->where('is_locked', false)->doesntExist();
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
    @if ($isLocked)
        <strong class="font-bold text-primary-700 dark:text-primary-200">{{ $tahunAktif }}</strong>
    @else
        <select
            aria-label="Pilih Tahun Anggaran"
            onchange="const u = new URL(window.location.href); u.searchParams.set('tahun', this.value); u.searchParams.delete('page'); window.location.href = u.toString();"
            class="h-6 rounded-md border border-primary-400/50 bg-white px-2 text-xs font-bold text-primary-700 focus:border-primary-500 focus:outline-none dark:border-primary-500/40 dark:bg-zinc-900 dark:text-primary-200 cursor-pointer"
        >
            @foreach ($daftarTahun as $yr)
                <option value="{{ $yr }}" {{ $selectedTahun === $yr ? 'selected' : '' }}>{{ $yr }}</option>
            @endforeach
        </select>
    @endif
</div>
