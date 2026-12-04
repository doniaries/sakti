<div class="pb-24" x-data="{ previewOpen: false, previewUrl: null, pdfLoading: false }">
    <x-mobile.page-header title="Statistik Absensi" subtitle="Rekap kehadiran bulanan &amp; tahunan" :backUrl="route('mobile.dashboard')" />

    <div class="p-4 space-y-4">
        {{-- Filter Card --}}
        <div
            class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 p-3.5 shadow-xs space-y-2.5">
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-[11px] font-bold text-zinc-500 uppercase mb-1">Bulan</label>
                    <select wire:model.live="bulan"
                        class="w-full h-10 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-2.5 text-xs font-semibold text-zinc-800 dark:text-zinc-100">
                        <option value="0">Semua Bulan (Tahunan)</option>
                        @foreach ([1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'] as $mNum => $mName)
                            <option value="{{ $mNum }}">{{ $mName }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-zinc-500 uppercase mb-1">Tahun</label>
                    <select wire:model.live="tahun"
                        class="w-full h-10 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-2.5 text-xs font-semibold text-zinc-800 dark:text-zinc-100">
                        @for ($y = (int) now()->format('Y'); $y >= 2024; $y--)
                            <option value="{{ $y }}">{{ $y }}</option>
                        @endfor
                    </select>
                </div>
            </div>

            @if ($isPimpinan)
                <div x-data="{
                        open: false,
                        search: '',
                        selectedId: @entangle('selectedUserId').live,
                        options: {{ Js::from($pegawaiOptions->map(fn ($o) => ['id' => (string) $o->id, 'name' => $o->name])->values()) }},
                        get selectedName() {
                            if (!this.selectedId) return '';
                            const found = this.options.find(o => o.id === String(this.selectedId));
                            return found ? found.name : '';
                        },
                        get filteredOptions() {
                            const q = this.search.trim().toLowerCase();
                            if (!q) return this.options;
                            return this.options.filter(o => o.name.toLowerCase().includes(q));
                        },
                        openSheet() {
                            this.search = '';
                            this.open = true;
                            this.$nextTick(() => this.$refs.pegawaiSearch?.focus());
                        },
                        selectOption(id) {
                            this.selectedId = id;
                            this.search = '';
                            this.open = false;
                        }
                    }">
                    <label class="block text-[11px] font-bold text-zinc-500 uppercase mb-1">Pilih Pegawai</label>
                    <button type="button" @click="openSheet()"
                        class="w-full h-11 rounded-2xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-3 flex items-center justify-between text-xs font-semibold text-zinc-800 dark:text-zinc-100 active:scale-[0.99] transition">
                        <span class="truncate" :class="selectedName ? 'text-zinc-900 dark:text-zinc-100' : 'text-zinc-500 dark:text-zinc-400'"
                            x-text="selectedName || 'Semua Pegawai'"></span>
                        <span class="flex items-center gap-1.5 shrink-0">
                            <span x-show="selectedId" @click.stop="selectOption('')"
                                class="w-5 h-5 rounded-full bg-zinc-200 dark:bg-zinc-800 text-zinc-600 dark:text-zinc-300 flex items-center justify-center text-xs font-bold">&times;</span>
                            <svg class="w-4 h-4 text-zinc-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </span>
                    </button>

                    {{-- Android Material 3 Bottom Sheet --}}
                    <div x-show="open" x-cloak
                        class="fixed inset-0 z-50 flex items-end justify-center bg-black/50 backdrop-blur-[1px]"
                        @click.self="open = false"
                        x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0"
                        x-transition:enter-end="opacity-100"
                        x-transition:leave="transition ease-in duration-150"
                        x-transition:leave-start="opacity-100"
                        x-transition:leave-end="opacity-0">
                        <div class="w-full max-w-md bg-white dark:bg-zinc-900 rounded-t-3xl shadow-2xl border-t border-zinc-200 dark:border-zinc-800 flex flex-col max-h-[78vh]"
                            x-show="open"
                            x-transition:enter="transition ease-out duration-200"
                            x-transition:enter-start="translate-y-full"
                            x-transition:enter-end="translate-y-0"
                            x-transition:leave="transition ease-in duration-150"
                            x-transition:leave-start="translate-y-0"
                            x-transition:leave-end="translate-y-full">
                            <div class="pt-3 pb-2 px-4 flex flex-col items-center border-b border-zinc-100 dark:border-zinc-800">
                                <div class="w-10 h-1 rounded-full bg-zinc-300 dark:bg-zinc-700 mb-3"></div>
                                <div class="w-full flex items-center justify-between mb-2.5">
                                    <span class="text-sm font-bold text-zinc-900 dark:text-zinc-100">Pilih Pegawai</span>
                                    <button type="button" @click="open = false" class="text-xs font-semibold text-zinc-500 px-2 py-1">Tutup</button>
                                </div>
                                <div class="relative w-full">
                                    <svg class="w-4 h-4 text-zinc-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z" />
                                    </svg>
                                    <input type="text" x-ref="pegawaiSearch" x-model="search"
                                        placeholder="Cari nama pegawai..."
                                        class="w-full h-10 rounded-full bg-zinc-100 dark:bg-zinc-800 pl-9 pr-8 text-xs font-medium text-zinc-900 dark:text-zinc-100 placeholder:text-zinc-400 border-0 focus:ring-2 focus:ring-indigo-500" />
                                    <button type="button" x-show="search" @click="search = ''"
                                        class="absolute right-2.5 top-1/2 -translate-y-1/2 text-zinc-400 hover:text-zinc-600 text-sm font-bold px-1">&times;</button>
                                </div>
                            </div>

                            <div class="overflow-y-auto px-2 py-2 space-y-1">
                                <button type="button" @click="selectOption('')"
                                    :class="!selectedId ? 'bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400 font-bold' : 'text-zinc-700 dark:text-zinc-200'"
                                    class="w-full flex items-center justify-between px-3.5 py-3 rounded-2xl text-xs active:bg-zinc-100 dark:active:bg-zinc-800 transition">
                                    <span>Semua Pegawai</span>
                                    <span x-show="!selectedId" class="w-2.5 h-2.5 rounded-full bg-indigo-600 dark:bg-indigo-400"></span>
                                </button>
                                <template x-for="opt in filteredOptions" :key="opt.id">
                                    <button type="button" @click="selectOption(opt.id)"
                                        :class="String(selectedId) === opt.id ? 'bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400 font-bold' : 'text-zinc-700 dark:text-zinc-200'"
                                        class="w-full flex items-center justify-between px-3.5 py-3 rounded-2xl text-xs text-left active:bg-zinc-100 dark:active:bg-zinc-800 transition">
                                        <span class="truncate pr-2" x-text="opt.name"></span>
                                        <span x-show="String(selectedId) === opt.id" class="w-2.5 h-2.5 rounded-full bg-indigo-600 dark:bg-indigo-400 shrink-0"></span>
                                    </button>
                                </template>
                                <div x-show="filteredOptions.length === 0" class="py-6 text-center text-xs text-zinc-400">
                                    Pegawai tidak ditemukan
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                    <div class="grid {{ ($isAllAccess && ! $selectedUserId) ? 'grid-cols-2' : 'grid-cols-1' }} gap-2">
                        <div>
                            <label class="block text-[11px] font-bold text-zinc-500 uppercase mb-1">Urutkan</label>
                            <select wire:model.live="sortBy"
                                class="w-full h-10 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-2.5 text-xs font-semibold text-zinc-800 dark:text-zinc-100">
                                <option value="semua">Semua Status</option>
                                <option value="terlambat">Sering Terlambat</option>
                                <option value="tidak_hadir">Sering Tidak Hadir</option>
                                <option value="izin">Sering Izin</option>
                                <option value="sakit">Sering Sakit</option>
                                <option value="cuti">Sering Cuti</option>
                                <option value="dinas_luar">Sering Dinas Luar</option>
                                <option value="hadir">Kehadiran Tertinggi</option>
                            </select>
                        </div>
                        @if ($isAllAccess && ! $selectedUserId)
                            <div>
                                <label class="block text-[11px] font-bold text-zinc-500 uppercase mb-1">Bidang</label>
                                <select wire:model.live="bidangId"
                                    class="w-full h-10 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-2.5 text-xs font-semibold text-zinc-800 dark:text-zinc-100">
                                    <option value="">Semua Bidang</option>
                                    @foreach ($bidangs as $b)
                                        <option value="{{ $b->id }}">{{ $b->nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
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
                $isFiltered = $selectedUserId || $bidangId || $sortBy !== 'semua' || $bulan !== (int) now()->format('n') || $tahun !== (int) now()->format('Y');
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

        {{-- Ringkasan KPI (Atas: Jumlah Pegawai & Bidang/Pegawai, Bawah: 7 Status) --}}
        @php
            $filterLabel = $selectedUserId
                ? ($pegawaiOptions->firstWhere('id', $selectedUserId)?->name ?? 'Pegawai Terpilih')
                : ($bidangId ? ($bidangs->firstWhere('id', $bidangId)?->nama ?? 'Bidang Terpilih') : 'Semua Bidang');
        @endphp
        <div class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 px-4 py-3 shadow-xs flex items-center justify-between gap-3">
            <div class="min-w-0">
                <div class="text-[10px] font-bold text-zinc-400 uppercase tracking-wider">Cakupan Data</div>
                <div class="text-sm font-extrabold text-zinc-900 dark:text-white truncate">{{ $filterLabel }}</div>
            </div>
            <div class="flex items-center gap-4 shrink-0 text-right">
                <div>
                    <div class="text-[10px] font-bold text-zinc-400 uppercase tracking-wider">Hari Kerja</div>
                    <div class="text-base font-extrabold text-zinc-800 dark:text-zinc-100">{{ $hariKerja }} <span class="text-xs font-semibold text-zinc-500">hr</span></div>
                </div>
                <div>
                    <div class="text-[10px] font-bold text-zinc-400 uppercase tracking-wider">Jumlah Pegawai</div>
                    <div class="text-base font-extrabold text-teal-600 dark:text-teal-400">{{ $summary['pegawai'] }} <span class="text-xs font-semibold text-zinc-500">org</span></div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-4 sm:grid-cols-7 gap-2">
            <div class="rounded-2xl bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200/70 dark:border-emerald-500/30 p-2.5 text-center">
                <div class="text-[10px] font-bold text-emerald-600 uppercase">Hadir</div>
                <div class="text-base font-extrabold text-emerald-700 dark:text-emerald-300">{{ $summary['hadir'] }}</div>
            </div>
            <div class="rounded-2xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200/70 dark:border-amber-500/30 p-2.5 text-center">
                <div class="text-[10px] font-bold text-amber-600 uppercase">Telat</div>
                <div class="text-base font-extrabold text-amber-700 dark:text-amber-300">{{ $summary['terlambat'] }}</div>
            </div>
            <div class="rounded-2xl bg-sky-50 dark:bg-sky-500/10 border border-sky-200/70 dark:border-sky-500/30 p-2.5 text-center">
                <div class="text-[10px] font-bold text-sky-600 uppercase">Izin</div>
                <div class="text-base font-extrabold text-sky-700 dark:text-sky-300">{{ $summary['izin'] }}</div>
            </div>
            <div class="rounded-2xl bg-purple-50 dark:bg-purple-500/10 border border-purple-200/70 dark:border-purple-500/30 p-2.5 text-center">
                <div class="text-[10px] font-bold text-purple-600 uppercase">Sakit</div>
                <div class="text-base font-extrabold text-purple-700 dark:text-purple-300">{{ $summary['sakit'] }}</div>
            </div>
            <div class="rounded-2xl bg-teal-50 dark:bg-teal-500/10 border border-teal-200/70 dark:border-teal-500/30 p-2.5 text-center">
                <div class="text-[10px] font-bold text-teal-600 uppercase">Cuti</div>
                <div class="text-base font-extrabold text-teal-700 dark:text-teal-300">{{ $summary['cuti'] }}</div>
            </div>
            <div class="rounded-2xl bg-indigo-50 dark:bg-indigo-500/10 border border-indigo-200/70 dark:border-indigo-500/30 p-2.5 text-center">
                <div class="text-[10px] font-bold text-indigo-600 uppercase">DL</div>
                <div class="text-base font-extrabold text-indigo-700 dark:text-indigo-300">{{ $summary['dinas_luar'] }}</div>
            </div>
            <div class="rounded-2xl bg-rose-50 dark:bg-rose-500/10 border border-rose-200/70 dark:border-rose-500/30 p-2.5 text-center">
                <div class="text-[10px] font-bold text-rose-600 uppercase">Alpa</div>
                <div class="text-base font-extrabold text-rose-700 dark:text-rose-300">{{ $summary['tidak_hadir'] }}</div>
            </div>
        </div>

        {{-- Daftar Statistik Per Pegawai --}}
        <div class="space-y-2.5">
            @forelse ($rows as $row)
                <div wire:key="stat-user-{{ $row['id'] }}"
                    class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 p-3.5 shadow-xs space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="text-sm font-bold text-zinc-900 dark:text-zinc-100 truncate">
                                {{ $row['name'] }}</div>
                            <div class="text-[11px] text-zinc-500 dark:text-zinc-400 truncate">{{ $row['bidang'] }}
                            </div>
                        </div>
                        <span
                            class="shrink-0 px-2.5 py-0.5 rounded-full text-xs font-extrabold {{ $row['persen'] >= 90 ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300' : ($row['persen'] >= 75 ? 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300' : 'bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300') }}">
                            {{ $row['persen'] }}% Hadir
                        </span>
                    </div>

                    <div class="w-full h-1.5 rounded-full bg-zinc-100 dark:bg-zinc-800 overflow-hidden">
                        <div class="h-full rounded-full {{ $row['persen'] >= 90 ? 'bg-emerald-500' : ($row['persen'] >= 75 ? 'bg-amber-500' : 'bg-rose-500') }}"
                            style="width: {{ $row['persen'] }}%"></div>
                    </div>

                    <div class="flex flex-wrap gap-1.5 text-[11px] font-bold">
                        <span
                            class="px-2 py-0.5 rounded-lg bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300">Hadir:
                            {{ $row['hadir'] }}</span>
                        <span
                            class="px-2 py-0.5 rounded-lg bg-amber-50 dark:bg-amber-500/15 text-amber-700 dark:text-amber-300">Telat:
                            {{ $row['terlambat'] }}</span>
                        <span
                            class="px-2 py-0.5 rounded-lg bg-sky-50 dark:bg-sky-500/15 text-sky-700 dark:text-sky-300">Izin:
                            {{ $row['izin'] }}</span>
                        <span
                            class="px-2 py-0.5 rounded-lg bg-purple-50 dark:bg-purple-500/15 text-purple-700 dark:text-purple-300">Sakit:
                            {{ $row['sakit'] }}</span>
                        <span
                            class="px-2 py-0.5 rounded-lg bg-teal-50 dark:bg-teal-500/15 text-teal-700 dark:text-teal-300">Cuti:
                            {{ $row['cuti'] }}</span>
                        <span
                            class="px-2 py-0.5 rounded-lg bg-indigo-50 dark:bg-indigo-500/15 text-indigo-700 dark:text-indigo-300">DL:
                            {{ $row['dinas_luar'] }}</span>
                        <span
                            class="px-2 py-0.5 rounded-lg bg-rose-50 dark:bg-rose-500/15 text-rose-700 dark:text-rose-300">Alpa:
                            {{ $row['tidak_hadir'] }}</span>
                    </div>
                </div>
            @empty
                <div
                    class="p-8 text-center rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 text-xs text-zinc-500">
                    Tidak ada data pegawai ditemukan.
                </div>
            @endforelse
        </div>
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
            <div class="px-3 py-2 bg-zinc-50 dark:bg-zinc-900/80 border-b border-zinc-200 dark:border-zinc-800 grid grid-cols-2 sm:grid-cols-5 gap-1.5">
                <select wire:model.live="bulan" class="h-8 rounded-lg border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-950 px-2 text-[11px] font-semibold text-zinc-800 dark:text-zinc-100">
                    <option value="0">Semua Bulan</option>
                    @foreach ([1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'] as $mNum => $mName)
                        <option value="{{ $mNum }}">{{ $mName }}</option>
                    @endforeach
                </select>
                <select wire:model.live="tahun" class="h-8 rounded-lg border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-950 px-2 text-[11px] font-semibold text-zinc-800 dark:text-zinc-100">
                    @for ($y = (int) now()->format('Y'); $y >= 2024; $y--)
                        <option value="{{ $y }}">{{ $y }}</option>
                    @endfor
                </select>
                @if ($isPimpinan)
                    <select wire:model.live="sortBy" class="h-8 rounded-lg border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-950 px-2 text-[11px] font-semibold text-zinc-800 dark:text-zinc-100">
                        <option value="semua">Semua Status</option>
                        <option value="terlambat">Sering Terlambat</option>
                        <option value="tidak_hadir">Sering Tidak Hadir</option>
                        <option value="izin">Sering Izin</option>
                        <option value="sakit">Sering Sakit</option>
                        <option value="cuti">Sering Cuti</option>
                        <option value="dinas_luar">Sering Dinas Luar</option>
                        <option value="hadir">Kehadiran Tertinggi</option>
                    </select>
                    @if ($isAllAccess && ! $selectedUserId)
                        <select wire:model.live="bidangId" class="h-8 rounded-lg border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-950 px-2 text-[11px] font-semibold text-zinc-800 dark:text-zinc-100">
                            <option value="">Semua Bidang</option>
                            @foreach ($bidangs as $b)
                                <option value="{{ $b->id }}">{{ $b->nama }}</option>
                            @endforeach
                        </select>
                    @endif
                    <select wire:model.live="selectedUserId" class="h-8 rounded-lg border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-950 px-2 text-[11px] font-semibold text-zinc-800 dark:text-zinc-100">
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
