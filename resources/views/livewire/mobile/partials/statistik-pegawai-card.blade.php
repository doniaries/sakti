@php
    $initials = collect(explode(' ', trim($row['name'])))
        ->filter()
        ->take(2)
        ->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))
        ->implode('');
    $chartTotal = max(1, $row['hadir'] + $row['terlambat'] + $row['izin'] + $row['sakit'] + $row['cuti'] + $row['tidak_hadir']);
    $segments = [
        ['label' => 'Hadir', 'count' => $row['hadir'], 'color' => 'bg-emerald-500', 'hex' => '#10b981'],
        ['label' => 'Telat', 'count' => $row['terlambat'], 'color' => 'bg-amber-500', 'hex' => '#f59e0b'],
        ['label' => 'Izin', 'count' => $row['izin'], 'color' => 'bg-sky-500', 'hex' => '#0ea5e9'],
        ['label' => 'Sakit', 'count' => $row['sakit'], 'color' => 'bg-purple-500', 'hex' => '#a855f7'],
        ['label' => 'Cuti', 'count' => $row['cuti'], 'color' => 'bg-teal-500', 'hex' => '#14b8a6'],
        ['label' => 'Alpa', 'count' => $row['tidak_hadir'], 'color' => 'bg-rose-500', 'hex' => '#f43f5e'],
    ];

    $stops = [];
    $acc = 0.0;
    foreach ($segments as $seg) {
        if ($seg['count'] <= 0) {
            continue;
        }
        $pct = ($seg['count'] / $chartTotal) * 100;
        $end = min(100, $acc + $pct);
        $stops[] = "{$seg['hex']} {$acc}% {$end}%";
        $acc = $end;
    }
    $pieBg = count($stops) > 0 ? 'conic-gradient(' . implode(', ', $stops) . ')' : 'conic-gradient(#e4e4e7 0% 100%)';
@endphp
<div wire:key="stat-user-{{ $row['id'] }}"
    class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 p-4 shadow-xs space-y-3">
    <div class="flex items-start gap-3">
        @if ($row['avatar_url'])
            <img src="{{ $row['avatar_url'] }}" alt="{{ $row['name'] }}"
                class="w-12 h-12 rounded-2xl object-cover shrink-0 border border-zinc-200 dark:border-zinc-700" />
        @else
            <div
                class="w-12 h-12 rounded-2xl bg-indigo-100 dark:bg-indigo-500/20 text-indigo-700 dark:text-indigo-300 font-extrabold text-sm flex items-center justify-center shrink-0">
                {{ $initials }}
            </div>
        @endif

        <div class="min-w-0 flex-1">
            <div class="flex items-start justify-between gap-2">
                <div class="text-sm font-bold text-zinc-900 dark:text-zinc-100 truncate">
                    {{ $row['name'] }}</div>
                <span
                    class="shrink-0 px-2.5 py-0.5 rounded-full text-[11px] font-extrabold {{ $row['persen'] >= 90 ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300' : ($row['persen'] >= 75 ? 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300' : 'bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300') }}">
                    {{ $row['persen'] }}% Hadir
                </span>
            </div>
            <div class="mt-1 space-y-0.5 text-[11px] text-zinc-500 dark:text-zinc-400">
                <div class="truncate"><span class="font-semibold text-zinc-700 dark:text-zinc-300">Jabatan:</span> {{ $row['jabatan'] }}</div>
                <div class="truncate"><span class="font-semibold text-zinc-700 dark:text-zinc-300">Bidang:</span> {{ $row['bidang'] }}</div>
                <div class="truncate font-mono"><span class="font-sans font-semibold text-zinc-700 dark:text-zinc-300">NIP:</span> {{ $row['nip'] }}</div>
            </div>
        </div>
    </div>

    <div class="rounded-xl bg-zinc-50 dark:bg-zinc-950/70 border border-zinc-100 dark:border-zinc-800/80 p-3">
        <div class="flex items-center justify-between text-[11px] mb-2.5">
            <span class="font-bold text-zinc-600 dark:text-zinc-300 uppercase tracking-wide">Grafik Kehadiran</span>
            <span class="font-semibold text-zinc-500 dark:text-zinc-400">{{ $row['total'] }} tercatat • {{ $chartTotal }} hari kerja</span>
        </div>
        <div class="flex items-center gap-4">
            <div class="w-16 h-16 rounded-full shrink-0 shadow-inner border border-zinc-200/70 dark:border-zinc-800"
                style="background: {{ $pieBg }};"></div>
            <div class="flex flex-wrap gap-x-3 gap-y-1.5 text-[11px] font-semibold text-zinc-600 dark:text-zinc-300">
                @foreach ($segments as $seg)
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full {{ $seg['color'] }}"></span>
                        {{ $seg['label'] }} ({{ round(($seg['count'] / $chartTotal) * 100) }}%)
                    </span>
                @endforeach
            </div>
        </div>
    </div>

    @if (($row['tidak_hadir'] > 0 || $row['persen'] < 75) && Route::has('mobile.disiplin'))
        <div class="pt-1 flex justify-end">
            <a href="{{ route('mobile.disiplin', ['tab' => 'kasus']) }}" wire:navigate
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-rose-50 dark:bg-rose-500/15 hover:bg-rose-100 text-rose-700 dark:text-rose-300 border border-rose-200/80 dark:border-rose-500/30 text-xs font-bold transition active:scale-95">
                <span class="material-symbols-rounded text-[16px]">verified_user</span>
                <span>Pembinaan Pegawai</span>
            </a>
        </div>
    @endif
</div>
