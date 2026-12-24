<div class="pb-24" x-data="{ previewOpen: false, previewUrl: null, pdfLoading: false }">
    <x-mobile.page-header title="Statistik Absensi" subtitle="Rekap kehadiran harian, bulanan &amp; tahunan"
        :backUrl="route('mobile.dashboard')" />

    <div class="p-4 space-y-4">
        {{-- Filter Card --}}
        <div
            class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 p-3.5 shadow-xs space-y-2.5">
            <div class="grid grid-cols-2 gap-1.5 p-1 rounded-xl bg-zinc-100 dark:bg-zinc-800">
                <button type="button" wire:click="$set('mode', 'harian')"
                    class="h-9 rounded-lg text-xs font-bold transition cursor-pointer {{ $mode === 'harian' ? 'bg-white dark:bg-zinc-900 text-sky-600 dark:text-sky-400 shadow-xs' : 'text-zinc-600 dark:text-zinc-400' }}">
                    Per Hari
                </button>
                <button type="button" wire:click="$set('mode', 'bulanan')"
                    class="h-9 rounded-lg text-xs font-bold transition cursor-pointer {{ $mode === 'bulanan' ? 'bg-white dark:bg-zinc-900 text-sky-600 dark:text-sky-400 shadow-xs' : 'text-zinc-600 dark:text-zinc-400' }}">
                    Per Bulan
                </button>
            </div>

            @if ($mode === 'harian')
                <div>
                    <label class="block text-[11px] font-bold text-zinc-500 uppercase mb-1">Tanggal</label>
                    <input type="date" wire:model.live="tanggal" max="{{ now()->toDateString() }}"
                        class="w-full h-10 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-3 text-xs font-semibold text-zinc-800 dark:text-zinc-100 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
                </div>
            @else
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-[11px] font-bold text-zinc-500 uppercase mb-1">Tahun</label>
                        <select wire:model.live="tahun"
                            class="w-full h-10 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-3 text-xs font-semibold text-zinc-800 dark:text-zinc-100 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
                            @for ($y = (int) now()->format('Y'); $y >= 2024; $y--)
                                <option value="{{ $y }}">{{ $y }}</option>
                            @endfor
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-zinc-500 uppercase mb-1">Bulan</label>
                        <select wire:model.live="bulan"
                            class="w-full h-10 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-3 text-xs font-semibold text-zinc-800 dark:text-zinc-100 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
                            <option value="0">Semua Bulan (Tahunan)</option>
                            @foreach ([1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'] as $mNum => $mName)
                                <option value="{{ $mNum }}">{{ $mName }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            @endif

            @if ($isPimpinan)
                <div class="grid {{ $isAllAccess ? 'grid-cols-2' : 'grid-cols-1' }} gap-2">
                    @if ($isAllAccess)
                        <div>
                            <label class="block text-[11px] font-bold text-zinc-500 uppercase mb-1">Bidang</label>
                            <select wire:model.live="bidangId"
                                class="w-full h-10 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-3 text-xs font-semibold text-zinc-800 dark:text-zinc-100 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
                                <option value="">Semua Bidang</option>
                                @foreach ($bidangs as $b)
                                    <option value="{{ $b->id }}">{{ $b->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div>
                        <label class="block text-[11px] font-bold text-zinc-500 uppercase mb-1">Pilih Pegawai</label>
                        <select wire:model.live="selectedUserId"
                            class="w-full h-10 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-3 text-xs font-semibold text-zinc-800 dark:text-zinc-100 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
                            <option value="">Semua Pegawai</option>
                            @foreach ($pegawaiOptions as $opt)
                                <option value="{{ $opt->id }}">{{ $opt->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-zinc-500 uppercase mb-1">Urutkan</label>
                    <div class="relative">
                        <select wire:model.live="sortBy"
                            class="w-full h-10 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-3 text-xs font-semibold text-zinc-800 dark:text-zinc-100 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
                            <option value="semua">Semua Status</option>
                            <option value="terlambat">Sering Terlambat</option>
                            <option value="tidak_hadir">Sering Tidak Hadir</option>
                            <option value="izin">Sering Izin</option>
                            <option value="sakit">Sering Sakit</option>
                            <option value="hadir">Kehadiran Tertinggi</option>
                        </select>
                    </div>
                </div>
            @endif

            @php
                $cetakParams = array_filter(
                    [
                        'tahun' => $tahun,
                        'bulan' => $bulan,
                        'sortBy' => $sortBy,
                        'bidangId' => $bidangId,
                        'selectedUserId' => $selectedUserId,
                    ],
                    fn($v) => $v !== null && $v !== '',
                );
                $isFiltered =
                    $selectedUserId ||
                    $bidangId ||
                    $sortBy !== 'semua' ||
                    $bulan !== (int) now()->format('n') ||
                    $tahun !== (int) now()->format('Y');
            @endphp
            <div class="flex items-center gap-2 pt-1">
                <button type="button"
                    @click="previewOpen = true; pdfLoading = true; previewUrl = '{{ route('mobile.statistik-absensi.cetak', $cetakParams + ['preview' => 1]) }}'"
                    class="flex-1 h-10 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold flex items-center justify-center gap-1.5 cursor-pointer">
                    <i class="fa-solid fa-file-pdf"></i>
                    <span>Cetak / Preview PDF</span>
                </button>
                @if ($isFiltered)
                    <button type="button" wire:click="resetFilter"
                        class="h-10 px-3.5 rounded-xl bg-zinc-100 hover:bg-zinc-200 dark:bg-zinc-800 dark:hover:bg-zinc-700 text-zinc-700 dark:text-zinc-200 text-xs font-bold flex items-center justify-center gap-1.5 shrink-0 cursor-pointer">
                        <i class="fa-solid fa-rotate-left"></i>
                        <span>Reset</span>
                    </button>
                @endif
            </div>
        </div>

        @if ($mode === 'harian' && $dailySummary)
            <div class="grid grid-cols-5 gap-1.5">
                <div
                    class="rounded-2xl bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200/70 p-2 text-center">
                    <div class="text-[10px] font-bold text-emerald-600 uppercase">Hadir</div>
                    <div class="text-sm font-extrabold text-emerald-700 dark:text-emerald-300">
                        {{ $dailySummary['hadir'] }}</div>
                </div>
                <div class="rounded-2xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200/70 p-2 text-center">
                    <div class="text-[10px] font-bold text-amber-600 uppercase">Telat</div>
                    <div class="text-sm font-extrabold text-amber-700 dark:text-amber-300">
                        {{ $dailySummary['terlambat'] }}</div>
                </div>
                <div class="rounded-2xl bg-sky-50 dark:bg-sky-500/10 border border-sky-200/70 p-2 text-center">
                    <div class="text-[10px] font-bold text-sky-600 uppercase">Izin</div>
                    <div class="text-sm font-extrabold text-sky-700 dark:text-sky-300">
                        {{ $dailySummary['izin_cuti_sakit'] }}</div>
                </div>
                <div class="rounded-2xl bg-indigo-50 dark:bg-indigo-500/10 border border-indigo-200/70 p-2 text-center">
                    <div class="text-[10px] font-bold text-indigo-600 uppercase">DL</div>
                    <div class="text-sm font-extrabold text-indigo-700 dark:text-indigo-300">
                        {{ $dailySummary['dinas_luar'] }}</div>
                </div>
                <div class="rounded-2xl bg-rose-50 dark:bg-rose-500/10 border border-rose-200/70 p-2 text-center">
                    <div class="text-[10px] font-bold text-rose-600 uppercase">Belum</div>
                    <div class="text-sm font-extrabold text-rose-700 dark:text-rose-300">
                        {{ $dailySummary['belum_alpa'] }}</div>
                </div>
            </div>

            <div class="space-y-2">
                @forelse ($dailyRows as $d)
                    @php
                        $badgeColor = match ($d['status']) {
                            'hadir' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300',
                            'terlambat' => 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300',
                            'dinas_luar' => 'bg-indigo-100 text-indigo-700 dark:bg-indigo-500/20 dark:text-indigo-300',
                            'izin', 'cuti', 'sakit' => 'bg-sky-100 text-sky-700 dark:bg-sky-500/20 dark:text-sky-300',
                            'tidak_hadir' => 'bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300',
                            default => 'bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400',
                        };
                    @endphp
                    <div
                        class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 p-3 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-zinc-900 dark:text-white truncate">{{ $d['name'] }}
                            </div>
                            <div class="text-[11px] text-zinc-500 truncate">{{ $d['bidang'] }}</div>
                            <div class="mt-1 flex items-center gap-3 text-[11px] text-zinc-600 dark:text-zinc-400">
                                <span>Masuk: <strong>{{ $d['jam_masuk'] }}</strong></span>
                                <span>Pulang: <strong>{{ $d['jam_pulang'] }}</strong></span>
                            </div>
                        </div>
                        <span
                            class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase shrink-0 {{ $badgeColor }}">
                            {{ str_replace('_', ' ', $d['status']) }}
                        </span>
                    </div>
                @empty
                    <div
                        class="p-8 text-center rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 space-y-1">
                        <div class="text-xs font-semibold text-zinc-700 dark:text-zinc-200">Pegawai tidak ditemukan</div>
                        <div class="text-[11px] text-zinc-500">Coba ubah kata kunci pencarian atau filter periode.</div>
                    </div>
                @endforelse
            </div>
        @else
            @if ($selectedUserId && count($rows) > 0)
                <div class="space-y-2.5">
                    @foreach ($rows as $row)
                        @include('livewire.mobile.partials.statistik-pegawai-card', ['row' => $row])
                    @endforeach
                </div>
            @endif

            @php
                $highlightCategories = [
                    'terlambat' => [
                        'label' => 'Sering Terlambat',
                        'icon' => 'fa-clock',
                        'accent' => 'border-l-amber-500',
                        'iconBg' => 'bg-amber-100 text-amber-700',
                        'title' => 'text-amber-700 dark:text-amber-300',
                        'pill' => 'bg-amber-100 text-amber-800',
                        'sub' => '> 3x / bulan',
                        'sortKey' => 'terlambat',
                        'isJam' => false,
                    ],
                    'izin' => [
                        'label' => 'Sering Izin',
                        'icon' => 'fa-envelope-open-text',
                        'accent' => 'border-l-sky-500',
                        'iconBg' => 'bg-sky-100 text-sky-700',
                        'title' => 'text-sky-700 dark:text-sky-300',
                        'pill' => 'bg-sky-100 text-sky-800',
                        'sub' => '> 3x / bulan',
                        'sortKey' => 'izin',
                        'isJam' => false,
                    ],
                    'sakit' => [
                        'label' => 'Sering Sakit',
                        'icon' => 'fa-notes-medical',
                        'accent' => 'border-l-purple-500',
                        'iconBg' => 'bg-purple-100 text-purple-700',
                        'title' => 'text-purple-700 dark:text-purple-300',
                        'pill' => 'bg-purple-100 text-purple-800',
                        'sub' => '> 3x / bulan',
                        'sortKey' => 'sakit',
                    ],
                    'tidak_hadir' => [
                        'label' => 'Sering Tidak Hadir',
                        'icon' => 'fa-triangle-exclamation',
                        'accent' => 'border-l-rose-500',
                        'iconBg' => 'bg-rose-100 text-rose-700',
                        'title' => 'text-rose-700 dark:text-rose-300',
                        'pill' => 'bg-rose-100 text-rose-800',
                        'sub' => '> 3x / bulan',
                        'sortKey' => 'tidak_hadir',
                    ],
                ];
            @endphp
            {{-- Ringkasan Total Kehadiran Periode --}}
            <div class="rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 p-3.5 shadow-xs space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-extrabold text-slate-800 dark:text-zinc-100">Ringkasan Periode</span>
                    <span class="text-[11px] font-semibold text-slate-500 dark:text-zinc-400">{{ $summary['pegawai'] ?? 0 }} pegawai • {{ $hariKerja ?? 0 }} hari kerja</span>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    @foreach ([
                        ['key' => 'hadir', 'label' => 'Hadir', 'val' => $summary['hadir'] ?? 0, 'cls' => 'bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 border-emerald-200/70 dark:border-emerald-500/20'],
                        ['key' => 'terlambat', 'label' => 'Telat', 'val' => $summary['terlambat'] ?? 0, 'cls' => 'bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-300 border-amber-200/70 dark:border-amber-500/20'],
                        ['key' => 'izin', 'label' => 'Izin', 'val' => $summary['izin'] ?? 0, 'cls' => 'bg-sky-50 dark:bg-sky-500/10 text-sky-700 dark:text-sky-300 border-sky-200/70 dark:border-sky-500/20'],
                        ['key' => 'sakit', 'label' => 'Sakit', 'val' => $summary['sakit'] ?? 0, 'cls' => 'bg-purple-50 dark:bg-purple-500/10 text-purple-700 dark:text-purple-300 border-purple-200/70 dark:border-purple-500/20'],
                        ['key' => 'cuti', 'label' => 'Cuti', 'val' => $summary['cuti'] ?? 0, 'cls' => 'bg-teal-50 dark:bg-teal-500/10 text-teal-700 dark:text-teal-300 border-teal-200/70 dark:border-teal-500/20'],
                        ['key' => 'tidak_hadir', 'label' => 'Alpa', 'val' => $summary['tidak_hadir'] ?? 0, 'cls' => 'bg-rose-50 dark:bg-rose-500/10 text-rose-700 dark:text-rose-300 border-rose-200/70 dark:border-rose-500/20'],
                    ] as $kpi)
                        <button type="button" wire:click="selectCategory('{{ $kpi['key'] }}')"
                            class="rounded-xl border px-2.5 py-2 text-center transition active:scale-95 cursor-pointer {{ $kpi['cls'] }} {{ $sortBy === $kpi['key'] ? 'ring-2 ring-sky-500/40' : '' }}">
                            <div class="text-base font-black leading-tight">{{ $kpi['val'] }}</div>
                            <div class="text-[10px] font-bold uppercase tracking-wide mt-0.5">{{ $kpi['label'] }}</div>
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="flex items-center justify-between pt-1">
                <span class="text-xs font-extrabold uppercase tracking-wider text-slate-600 dark:text-zinc-300">Perlu Perhatian (&gt; 3x / bulan)</span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                @foreach ($highlightCategories as $catKey => $catMeta)
                    @php
                        $sKey = $catMeta['sortKey'];
                        $topPegawai = $rows
                            ->filter(fn($r) => (int) ($r[$sKey] ?? 0) > 3)
                            ->sortByDesc($sKey)
                            ->take(3);
                    @endphp
                    <button type="button" wire:click="selectCategory('{{ $catKey }}')"
                        @click="$nextTick(() => document.getElementById('daftar-statistik-pegawai')?.scrollIntoView({ behavior: 'smooth', block: 'start' }))"
                        class="rounded-2xl bg-white dark:bg-zinc-900 border {{ $sortBy === $catKey ? 'border-sky-500 ring-2 ring-sky-500/30 shadow-md' : 'border-slate-200/80 dark:border-zinc-800 shadow-xs hover:shadow-md' }} border-l-4 {{ $catMeta['accent'] }} p-3.5 text-left space-y-2.5 transition cursor-pointer flex flex-col justify-start">
                        <div class="flex items-center gap-2">
                            <span
                                class="w-6 h-6 rounded-lg flex items-center justify-center text-[11px] shrink-0 {{ $catMeta['iconBg'] }}">
                                <i class="fa-solid {{ $catMeta['icon'] }}"></i>
                            </span>
                            <span
                                class="text-[11px] font-black uppercase tracking-wide {{ $catMeta['title'] }}">{{ $catMeta['label'] }}</span>
                            <span class="text-[10px] text-slate-400 font-medium ml-auto">{{ $catMeta['sub'] }}</span>
                        </div>
                        @if ($topPegawai->isNotEmpty())
                            <div class="space-y-1.5 w-full">
                                @foreach ($topPegawai as $tp)
                                    <div class="flex items-center justify-between gap-2 text-xs">
                                        <span
                                            class="font-bold text-slate-800 dark:text-zinc-200 truncate">{{ $tp['name'] }}</span>
                                        <div class="flex items-center gap-1.5 shrink-0">
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $catMeta['pill'] }}">{{ $tp[$sKey] }}x</span>
                                            @if ($isAllAccess && \App\Models\PengaturanAplikasi::isModuleEnabled('pembinaan_disiplin'))
                                                <a href="{{ route('mobile.disiplin', ['buat_klarifikasi' => 1, 'pegawai_id' => $tp['id']]) }}"
                                                    onclick="event.stopPropagation()"
                                                    class="px-1.5 py-0.5 rounded-md bg-sky-600 text-white text-[9px] font-bold hover:bg-sky-700">
                                                    Klarifikasi
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="text-[11px] text-slate-400 italic">Tidak ada pegawai ({{ $catMeta['sub'] }})
                            </div>
                        @endif
                    </button>
                @endforeach
            </div>

            {{-- Daftar Statistik Per Pegawai --}}
            @unless ($selectedUserId)
                <div id="daftar-statistik-pegawai" class="space-y-2.5 scroll-mt-16">
                    @if ($sortBy !== 'semua')
                        @php
                            $sortLabels = [
                                'terlambat' => 'Paling Banyak Terlambat',
                                'izin' => 'Paling Banyak Izin',
                                'sakit' => 'Paling Banyak Sakit',
                                'tidak_hadir' => 'Paling Banyak Tidak Hadir',
                                'cuti' => 'Paling Banyak Cuti',
                                'dinas_luar' => 'Paling Banyak Dinas Luar',
                                'hadir' => 'Persentase Hadir Tertinggi',
                            ];
                        @endphp
                        <div class="flex items-center justify-between gap-2 px-3.5 py-2 rounded-xl bg-sky-50 dark:bg-sky-950/40 border border-sky-200 dark:border-sky-800/60 text-xs">
                            <span class="font-bold text-sky-900 dark:text-sky-200">
                                Urutan: {{ $sortLabels[$sortBy] ?? ucfirst($sortBy) }} ({{ $rows->count() }} pegawai)
                            </span>
                            <button type="button" wire:click="$set('sortBy', 'semua')"
                                class="px-2.5 py-1 rounded-lg bg-white dark:bg-zinc-800 text-sky-700 dark:text-sky-300 font-bold border border-sky-200 dark:border-zinc-700 cursor-pointer shrink-0">
                                Tampilkan Semua
                            </button>
                        </div>
                    @endif
                    @forelse ($rows as $row)
                        @include('livewire.mobile.partials.statistik-pegawai-card', ['row' => $row])
                    @empty
                        <div
                            class="p-8 text-center rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 space-y-1">
                            <div class="text-xs font-semibold text-zinc-700 dark:text-zinc-200">Pegawai tidak ditemukan</div>
                            <div class="text-[11px] text-zinc-500">Coba ubah kata kunci pencarian atau filter periode.</div>
                        </div>
                    @endforelse
                </div>
            @endunless
        @endif
    </div>

    {{-- Modal Print Preview --}}
    <div x-show="previewOpen" x-cloak
        x-effect="if (previewOpen) { pdfLoading = true; previewUrl = '{{ route('mobile.statistik-absensi.cetak', $cetakParams + ['preview' => 1]) }}'; }"
        class="fixed inset-0 z-[999] flex items-center justify-center bg-slate-950/75 backdrop-blur-xs p-3 sm:p-6">
        <div @click.outside="previewOpen = false; previewUrl = null"
            class="w-full max-w-4xl h-[88vh] bg-white dark:bg-zinc-900 rounded-2xl shadow-2xl border border-zinc-200 dark:border-zinc-800 flex flex-col overflow-hidden">
            <div class="px-4 py-3 border-b border-zinc-100 dark:border-zinc-800 flex items-center justify-between">
                <div class="flex items-center gap-2 text-sm font-bold text-zinc-900 dark:text-zinc-100">
                    <i class="fa-solid fa-file-pdf text-rose-500"></i>
                    <span>Preview Statistik Absensi</span>
                </div>
                <div class="flex items-center gap-2">
                    <a :href="previewUrl ? previewUrl.replace('preview=1', 'download=1') : '#'" target="_blank"
                        class="px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold flex items-center gap-1.5">
                        <i class="fa-solid fa-download"></i>
                        <span>Simpan PDF</span>
                    </a>
                    <button type="button" @click="previewOpen = false; previewUrl = null"
                        class="w-8 h-8 rounded-lg bg-zinc-100 dark:bg-zinc-800 text-zinc-600 dark:text-zinc-300 flex items-center justify-center hover:bg-zinc-200 dark:hover:bg-zinc-700 cursor-pointer">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
            </div>
            <div
                class="px-3 py-2 bg-zinc-50 dark:bg-zinc-900/80 border-b border-zinc-200 dark:border-zinc-800 grid grid-cols-2 sm:grid-cols-5 gap-1.5">
                <select wire:key="preview-tahun" wire:model.live="tahun"
                    class="h-8 rounded-lg border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-950 px-2 text-[11px] font-semibold text-zinc-800 dark:text-zinc-100">
                    @for ($y = (int) now()->format('Y'); $y >= 2024; $y--)
                        <option value="{{ $y }}">{{ $y }}</option>
                    @endfor
                </select>
                <select wire:key="preview-bulan" wire:model.live="bulan"
                    class="h-8 rounded-lg border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-950 px-2 text-[11px] font-semibold text-zinc-800 dark:text-zinc-100">
                    <option value="0">Semua Bulan</option>
                    @foreach ([1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'] as $mNum => $mName)
                        <option value="{{ $mNum }}">{{ $mName }}</option>
                    @endforeach
                </select>
                @if ($isPimpinan)
                    <select wire:model.live="sortBy"
                        class="h-8 rounded-lg border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-950 px-2 text-[11px] font-semibold text-zinc-800 dark:text-zinc-100">
                        <option value="semua">Semua Status</option>
                        <option value="terlambat">Sering Terlambat</option>
                        <option value="tidak_hadir">Sering Tidak Hadir</option>
                        <option value="izin">Sering Izin</option>
                        <option value="sakit">Sering Sakit</option>
                        <option value="hadir">Kehadiran Tertinggi</option>
                    </select>
                    @if ($isAllAccess && !$selectedUserId)
                        <select wire:model.live="bidangId"
                            class="h-8 rounded-lg border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-950 px-2 text-[11px] font-semibold text-zinc-800 dark:text-zinc-100">
                            <option value="">Semua Bidang</option>
                            @foreach ($bidangs as $b)
                                <option value="{{ $b->id }}">{{ $b->nama }}</option>
                            @endforeach
                        </select>
                    @endif
                    <select wire:model.live="selectedUserId"
                        class="h-8 rounded-lg border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-950 px-2 text-[11px] font-semibold text-zinc-800 dark:text-zinc-100">
                        <option value="">Semua Pegawai</option>
                        @foreach ($pegawaiOptions as $opt)
                            <option value="{{ $opt->id }}">{{ $opt->name }}</option>
                        @endforeach
                    </select>
                @endif
            </div>
            <div class="relative flex-1 bg-zinc-100 dark:bg-zinc-950">
                <div x-show="pdfLoading"
                    class="absolute inset-0 flex flex-col items-center justify-center gap-2 text-zinc-500 dark:text-zinc-400">
                    <i class="fa-solid fa-spinner fa-spin text-2xl text-teal-600"></i>
                    <span class="text-xs font-semibold">Memuat preview...</span>
                </div>
                <iframe :src="previewUrl" @load="if (previewUrl) pdfLoading = false"
                    class="w-full h-full relative z-10" frameborder="0"></iframe>
            </div>
        </div>
    </div>
</div>
