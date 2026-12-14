    <!-- 5. RIWAYAT ABSEN -->
    @php
        /** @var \App\Models\User|null $authUserRiwayat */
        $authUserRiwayat = auth()->user();
        $canCetakRekap = $authUserRiwayat !== null && (
            $authUserRiwayat->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_kepegawaian', 'pimpinan', 'pa', 'pptk', 'ppk'])
            || $authUserRiwayat->isKepalaBidang()
        );
        $daftarBidangRekap = $canCetakRekap
            ? \Illuminate\Support\Facades\Cache::remember('rekap_absensi_bidang_list', 300, fn () => \App\Models\Bidang::orderBy('nama')->get(['id', 'nama']))
            : collect();
    @endphp
    <section x-data="{ riwayatTab: 'semua' }"
        class="rounded-2xl bg-white dark:bg-zinc-900/90 border border-zinc-200/90 dark:border-zinc-800 p-4 shadow-md shadow-slate-900/5">
        <div class="flex items-center justify-between gap-2 mb-2">
            <h2 class="text-xs font-extrabold text-zinc-900 dark:text-white">Riwayat Absen</h2>
            <div class="flex items-center gap-2">
                <div class="inline-flex rounded-lg bg-slate-100 dark:bg-zinc-800 p-0.5 text-[11px] font-bold">
                    <button type="button" @click="riwayatTab = 'saya'"
                        :class="riwayatTab === 'saya' ? 'bg-white dark:bg-zinc-700 text-sky-600 dark:text-sky-400 shadow-xs' : 'text-slate-500'"
                        class="px-2 py-0.5 rounded-md transition cursor-pointer">
                        Saya
                    </button>
                    <button type="button" @click="riwayatTab = 'semua'"
                        :class="riwayatTab === 'semua' ? 'bg-white dark:bg-zinc-700 text-sky-600 dark:text-sky-400 shadow-xs' : 'text-slate-500'"
                        class="px-2 py-0.5 rounded-md transition cursor-pointer">
                        Semua Pegawai
                    </button>
                </div>
                <a href="{{ route('mobile.riwayat') }}" wire:navigate
                    class="text-[13px] font-bold text-sky-600 dark:text-sky-400 hover:underline">
                    Lihat Semua &rarr;
                </a>
            </div>
        </div>
        <div x-show="riwayatTab === 'saya'">
        <x-mobile.scroll-list maxHeight="max-h-[260px]">
            <ul class="divide-y divide-zinc-100 dark:divide-zinc-800">
                @foreach ($riwayat7Hari as $item)
                    @php
                        $rawStatus = $item['status'] ?? null;
                        $st =
                            $rawStatus instanceof \BackedEnum
                                ? (string) $rawStatus->value
                                : (string) ($rawStatus ?? '');
                        $stLabel =
                            $rawStatus instanceof \Filament\Support\Contracts\HasLabel
                                ? (string) $rawStatus->getLabel()
                                : ($st !== ''
                                    ? ucfirst(str_replace('_', ' ', $st))
                                    : 'Belum ada');
                        $badgeClass = match ($st) {
                            'hadir' => 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300',
                            'terlambat' => 'bg-amber-500/15 text-amber-700 dark:text-amber-300',
                            'izin', 'cuti', 'dinas_luar' => 'bg-sky-500/15 text-sky-700 dark:text-sky-300',
                            'alpha', 'tidak_hadir' => 'bg-rose-500/15 text-rose-700 dark:text-rose-300',
                            default => 'bg-zinc-100 dark:bg-zinc-800 text-zinc-500',
                        };
                    @endphp
                    <li class="py-2.5 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-zinc-900 dark:text-white">{{ $item['hari'] }}</div>
                            <div class="text-xs text-zinc-400">{{ $item['tanggal'] }}</div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <span class="text-[13px] font-mono text-zinc-600 dark:text-zinc-300">
                                {{ $item['jam_masuk'] ? substr($item['jam_masuk'], 0, 5) : '--:--' }}
                                <span class="text-zinc-300 dark:text-zinc-600">–</span>
                                {{ $item['jam_pulang'] ? substr($item['jam_pulang'], 0, 5) : '--:--' }}
                            </span>
                            <span
                                class="px-2 py-0.5 rounded-full text-xs font-bold {{ $badgeClass }}">{{ $stLabel }}</span>
                        </div>
                    </li>
                @endforeach
            </ul>
        </x-mobile.scroll-list>
        </div>

        @php
            /** @var \App\Models\User|null $authUser */
            $authUser = auth()->user();
            $canFilterPejabat = $authUser?->hasAnyRole(['super_admin', 'superadmin', 'pengelola_absensi', 'admin_kepegawaian']) ?? false;
            $canAbsenSemua = $authUser?->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_kepegawaian', 'pengelola_absensi']) ?? false;
            $isAjudan = $authUser?->isAjudan() ?? false;

            $selectedTanggal = $riwayatSemuaTanggal ?? now()->toDateString();
            $allPegawaiToday = \App\Models\User::query()
                ->bukanSuperAdmin()
                ->where('aktif', true)
                ->with(['jabatan:id,nama', 'roles:id,name'])
                ->orderBy('name')
                ->get(['id', 'name', 'jabatan_id', 'eselon']);

            $kepalaBidangUserIds = \App\Models\Bidang::whereNotNull('kepala_id')->pluck('kepala_id')->flip();
            $pejabatMap = [];
            $sumPejabat = 0;

            $absenTodayMap = \App\Models\AbsensiHarian::query()
                ->whereDate('tanggal', $selectedTanggal)
                ->get(['user_id', 'status', 'jam_masuk', 'jam_pulang'])
                ->keyBy('user_id');

            $sumHadir = 0;
            $sumTelat = 0;
            $sumIzin = 0;
            $sumBelum = 0;

            foreach ($allPegawaiToday as $pgw) {
                $jabLower = strtolower((string) ($pgw->jabatan?->nama ?? ''));
                $eselonVal = $pgw->eselon instanceof \App\Enums\Eselon ? $pgw->eselon->value : (string) ($pgw->eselon ?? '');
                $hasEselon = $eselonVal !== '' && $eselonVal !== \App\Enums\Eselon::NON_ESELON->value;
                $isPj = $hasEselon
                    || $pgw->hasAnyRole(['pa', 'kadis', 'sekretaris', 'kabid', 'kepala_bidang', 'kepala_dinas'])
                    || $kepalaBidangUserIds->has($pgw->id)
                    || str_contains($jabLower, 'kepala dinas')
                    || str_contains($jabLower, 'sekretaris')
                    || str_contains($jabLower, 'kepala bidang')
                    || str_contains($jabLower, 'kepala sub')
                    || str_contains($jabLower, 'kasubag');
                $pejabatMap[$pgw->id] = $isPj;
                if ($isPj) {
                    $sumPejabat++;
                }

                $ab = $absenTodayMap->get($pgw->id);
                $stVal = $ab?->status instanceof \BackedEnum ? (string) $ab->status->value : (string) ($ab?->status ?? '');
                if ($stVal === 'hadir') {
                    $sumHadir++;
                } elseif ($stVal === 'terlambat') {
                    $sumTelat++;
                } elseif (in_array($stVal, ['izin', 'sakit', 'cuti', 'dinas_luar', 'dl'], true)) {
                    $sumIzin++;
                } else {
                    $sumBelum++;
                }
            }
        @endphp
            <div x-show="riwayatTab === 'semua'" x-cloak x-data="{
                statusFilter: 'all',
                pejabatOnly: false,
                cetakMode: 'harian',
                cetakBidang: '',
                cetakStatus: '',
                cetakTanggal: @entangle('riwayatSemuaTanggal').live,
                cetakBulan: {{ (int) now()->month }},
                cetakTahun: {{ (int) now()->year }},
                previewOpen: false,
                cetakUrl(isDownload) {
                    const base = '/admin/rekap-absensi/cetak';
                    const params = new URLSearchParams({
                        mode: this.cetakMode,
                        tanggal: this.cetakTanggal,
                        bulan: this.cetakBulan,
                        tahun: this.cetakTahun,
                    });
                    if (this.cetakBidang) {
                        params.set('bidang_id', this.cetakBidang);
                    }
                    if (this.cetakStatus) {
                        params.set('status', this.cetakStatus);
                    }
                    params.set(isDownload ? 'download' : 'preview', '1');
                    return `${base}?${params.toString()}`;
                }
            }">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                    <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-bold">
                        <button type="button" @click="statusFilter = statusFilter === 'hadir' ? 'all' : 'hadir'"
                            :class="statusFilter === 'hadir' ? 'ring-2 ring-emerald-500' : 'opacity-85 hover:opacity-100'"
                            class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 cursor-pointer transition">
                            Hadir: {{ $sumHadir }}
                        </button>
                        <button type="button" @click="statusFilter = statusFilter === 'telat' ? 'all' : 'telat'"
                            :class="statusFilter === 'telat' ? 'ring-2 ring-orange-500' : 'opacity-85 hover:opacity-100'"
                            class="px-2 py-0.5 rounded-md bg-orange-50 text-orange-700 cursor-pointer transition">
                            Telat: {{ $sumTelat }}
                        </button>
                        <button type="button" @click="statusFilter = statusFilter === 'izin' ? 'all' : 'izin'"
                            :class="statusFilter === 'izin' ? 'ring-2 ring-sky-500' : 'opacity-85 hover:opacity-100'"
                            class="px-2 py-0.5 rounded-md bg-sky-50 text-sky-700 cursor-pointer transition">
                            Izin/Cuti: {{ $sumIzin }}
                        </button>
                        <button type="button" @click="statusFilter = statusFilter === 'belum' ? 'all' : 'belum'"
                            :class="statusFilter === 'belum' ? 'ring-2 ring-rose-500' : 'opacity-85 hover:opacity-100'"
                            class="px-2 py-0.5 rounded-md bg-rose-50 text-rose-700 cursor-pointer transition">
                            Belum: {{ $sumBelum }}
                        </button>
                        @if ($canFilterPejabat)
                            <button type="button" @click="pejabatOnly = !pejabatOnly"
                                :class="pejabatOnly ? 'bg-indigo-600 text-white ring-2 ring-indigo-400' : 'bg-indigo-50 text-indigo-700 opacity-85 hover:opacity-100'"
                                class="px-2 py-0.5 rounded-md cursor-pointer transition inline-flex items-center gap-1">
                                <i class="fa-solid fa-user-tie text-[10px]"></i>
                                <span>Pejabat & JF Eselon: {{ $sumPejabat }}</span>
                            </button>
                        @endif
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                        <select x-model="cetakMode" class="rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 font-bold text-slate-700">
                            <option value="harian">Per Hari</option>
                            <option value="bulanan">Per Bulan</option>
                        </select>
                        <input x-show="cetakMode === 'harian'" type="date" x-model="cetakTanggal" @click="$el.showPicker?.()"
                            class="rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 font-semibold text-slate-700 cursor-pointer">
                        <select x-show="cetakMode === 'bulanan'" x-model.number="cetakBulan"
                            class="rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 font-semibold text-slate-700">
                            @foreach ([1=>'Jan',2=>'Feb',3=>'Mar',4=>'Apr',5=>'Mei',6=>'Jun',7=>'Jul',8=>'Agu',9=>'Sep',10=>'Okt',11=>'Nov',12=>'Des'] as $bNum => $bLbl)
                                <option value="{{ $bNum }}">{{ $bLbl }}</option>
                            @endforeach
                        </select>
                        <input x-show="cetakMode === 'bulanan'" type="number" x-model.number="cetakTahun" min="2024" max="2035"
                            class="w-16 rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 font-semibold text-slate-700 text-center">
                        @if ($canCetakRekap)
                            <button type="button" @click="previewOpen = true"
                                class="px-2.5 py-1 rounded-lg bg-sky-50 text-sky-700 border border-sky-200 font-bold hover:bg-sky-100 cursor-pointer">
                                <i class="fa-solid fa-eye mr-1"></i>Preview
                            </button>
                            <a :href="cetakUrl(true)" target="_blank"
                                class="px-2.5 py-1 rounded-lg bg-rose-600 text-white font-bold hover:bg-rose-700">
                                <i class="fa-solid fa-file-pdf mr-1"></i>Save PDF
                            </a>
                        @endif
                    </div>
                </div>
                <x-mobile.scroll-list maxHeight="max-h-[260px]">
                    <ul class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        @foreach ($allPegawaiToday as $pgw)
                            @php
                                $ab = $absenTodayMap->get($pgw->id);
                                $rawSt = $ab?->status ?? null;
                                $st = $rawSt instanceof \BackedEnum ? (string) $rawSt->value : (string) ($rawSt ?? '');
                                $stLabel = $rawSt instanceof \Filament\Support\Contracts\HasLabel
                                    ? (string) $rawSt->getLabel()
                                    : ($st !== '' ? ucfirst(str_replace('_', ' ', $st)) : 'Belum ada');
                                $badgeClass = match ($st) {
                                    'hadir' => 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300',
                                    'terlambat' => 'bg-orange-500/15 text-orange-700 dark:text-orange-300',
                                    'izin', 'sakit', 'cuti', 'dinas_luar', 'dl' => 'bg-sky-500/15 text-sky-700 dark:text-sky-300',
                                    default => 'bg-rose-500/15 text-rose-700 dark:text-rose-300',
                                };
                                $jamMasuk = $ab?->jam_masuk ? \Illuminate\Support\Str::substr((string) $ab->jam_masuk, 0, 5) : '--:--';
                                $jamPulang = $ab?->jam_pulang ? \Illuminate\Support\Str::substr((string) $ab->jam_pulang, 0, 5) : '--:--';
                                $filterGroup = match (true) {
                                    $st === 'hadir' => 'hadir',
                                    $st === 'terlambat' => 'telat',
                                    in_array($st, ['izin', 'sakit', 'cuti', 'dinas_luar', 'dl'], true) => 'izin',
                                    default => 'belum',
                                };
                            @endphp
                            @php
                                $isPejabatRow = $pejabatMap[$pgw->id] ?? false;
                            @endphp
                            <li x-show="(statusFilter === 'all' || statusFilter === '{{ $filterGroup }}') && (!pejabatOnly || {{ $isPejabatRow ? 'true' : 'false' }})"
                                class="py-2 flex items-center justify-between gap-2 text-xs">
                                <span class="font-bold text-zinc-800 dark:text-zinc-200 truncate">
                                    {{ $pgw->name }}
                                    @if ($canFilterPejabat && $isPejabatRow)
                                        <span class="ml-1 text-[10px] font-semibold text-indigo-600 dark:text-indigo-400">({{ $pgw->jabatan?->nama ?? 'Pejabat' }})</span>
                                    @endif
                                </span>
                                <div class="flex items-center gap-2 shrink-0">
                                    <span class="font-mono text-[11px] text-zinc-500">{{ $jamMasuk }} - {{ $jamPulang }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $badgeClass }}">{{ $stLabel }}</span>
                                    @php
                                        $isTargetKadis = $pgw->hasRole('pa') || str_contains(strtolower((string) ($pgw->jabatan?->nama ?? '')), 'kepala dinas');
                                        $isIzinLike = in_array($st, ['izin', 'sakit', 'cuti', 'dinas_luar', 'dl'], true);
                                        $canIsiPulang = $ab && ! empty($ab->jam_masuk) && empty($ab->jam_pulang) && ! $isIzinLike;
                                    @endphp
                                    @if (($st === '' || $canIsiPulang) && ($canAbsenSemua || ($isAjudan && $isTargetKadis)))
                                        <button type="button" wire:click="openAbsenCepat({{ $pgw->id }}, @js($pgw->name))"
                                            class="px-2 py-0.5 rounded-lg {{ $canIsiPulang ? 'bg-amber-500 hover:bg-amber-600' : 'bg-sky-600 hover:bg-sky-700' }} text-white text-[10px] font-bold cursor-pointer transition">
                                            {{ $canIsiPulang ? '+ Pulang' : '+ Absen' }}
                                        </button>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </x-mobile.scroll-list>

                @if ($canCetakRekap)
                    <div x-show="previewOpen" x-cloak style="z-index: 9999;"
                        class="fixed inset-0 flex items-center justify-center bg-slate-950/70 backdrop-blur-xs p-2 sm:p-4">
                        <div @click.outside="previewOpen = false" style="height: 85vh;"
                            class="w-full max-w-4xl flex flex-col bg-white dark:bg-zinc-900 rounded-2xl sm:rounded-3xl p-4 shadow-2xl border border-slate-200 dark:border-zinc-800 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2 shrink-0">
                                <h4 class="text-sm font-black text-slate-900 dark:text-white">Preview Rekap Absensi</h4>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <select x-model="cetakMode"
                                        class="rounded-xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-800 px-2.5 py-1.5 text-xs font-bold text-slate-700 dark:text-zinc-200 cursor-pointer">
                                        <option value="harian">Per Hari</option>
                                        <option value="bulanan">Per Bulan</option>
                                    </select>
                                    <input type="date" x-show="cetakMode === 'harian'" x-model="cetakTanggal"
                                        class="rounded-xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-800 px-2.5 py-1 text-xs font-bold text-slate-700 dark:text-zinc-200 cursor-pointer">
                                    <select x-show="cetakMode === 'bulanan'" x-model="cetakBulan"
                                        class="rounded-xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-800 px-2.5 py-1.5 text-xs font-bold text-slate-700 dark:text-zinc-200 cursor-pointer">
                                        @foreach ([1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'] as $mNum => $mLabel)
                                            <option value="{{ $mNum }}">{{ $mLabel }}</option>
                                        @endforeach
                                    </select>
                                    <select x-model="cetakBidang"
                                        class="rounded-xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-800 px-2.5 py-1.5 text-xs font-bold text-slate-700 dark:text-zinc-200 cursor-pointer">
                                        <option value="">Semua Bidang</option>
                                        @foreach ($daftarBidangRekap as $bidangRekap)
                                            <option value="{{ $bidangRekap->id }}">{{ $bidangRekap->nama }}</option>
                                        @endforeach
                                    </select>
                                    <select x-model="cetakStatus"
                                        class="rounded-xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-800 px-2.5 py-1.5 text-xs font-bold text-slate-700 dark:text-zinc-200 cursor-pointer">
                                        <option value="">Semua Status</option>
                                        <option value="hadir">Hadir</option>
                                        <option value="terlambat">Terlambat</option>
                                        <option value="izin">Izin</option>
                                        <option value="sakit">Sakit</option>
                                        <option value="cuti">Cuti</option>
                                        <option value="dinas_luar">Dinas Luar</option>
                                        <option value="tidak_hadir">Alpa / Belum Absen</option>
                                    </select>
                                    <button type="button" @click="$refs.rekapFrame?.contentWindow?.print()"
                                        class="px-3 py-1.5 rounded-xl bg-sky-50 text-sky-700 border border-sky-200 text-xs font-bold hover:bg-sky-100 cursor-pointer">
                                        <i class="fa-solid fa-print mr-1"></i>Print
                                    </button>
                                    <a :href="cetakUrl(true)" target="_blank"
                                        class="px-3 py-1.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold">
                                        <i class="fa-solid fa-file-pdf mr-1"></i>Simpan PDF
                                    </a>
                                    <button type="button" @click="previewOpen = false"
                                        class="w-7 h-7 rounded-full bg-slate-100 dark:bg-zinc-800 text-slate-500 flex items-center justify-center text-xs cursor-pointer">
                                        &times;
                                    </button>
                                </div>
                            </div>
                            <div class="flex-1 w-full rounded-2xl overflow-hidden border border-slate-200 dark:border-zinc-700 bg-slate-50" style="min-height: 0;">
                                <template x-if="previewOpen">
                                    <iframe x-ref="rekapFrame" :src="cetakUrl(false)" class="w-full h-full border-0" style="width: 100%; height: 100%;"></iframe>
                                </template>
                            </div>
                        </div>
                    </div>
                @endif
                @if ($showAbsenCepatModal)
                    <div class="fixed inset-0 z-[9999] bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4"
                        @click.self="$wire.set('showAbsenCepatModal', false)">
                        <div class="w-full max-w-sm rounded-3xl bg-white dark:bg-zinc-900 p-5 shadow-2xl border border-slate-200 dark:border-zinc-800 space-y-3">
                            <div class="flex items-center justify-between">
                                <h3 class="text-sm font-extrabold text-slate-800 dark:text-white truncate pr-2">Absen Cepat: {{ $absenUserName }}</h3>
                                <button type="button" wire:click="$set('showAbsenCepatModal', false)"
                                    class="w-7 h-7 rounded-full bg-slate-100 dark:bg-zinc-800 text-slate-500 flex items-center justify-center text-xs cursor-pointer shrink-0">
                                    &times;
                                </button>
                            </div>
                            <div class="space-y-2.5 text-xs">
                                <div>
                                    <label class="block font-bold text-slate-600 dark:text-zinc-300 mb-1">Tanggal</label>
                                    <input type="date" wire:model="absenTanggal"
                                        class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-zinc-700 bg-white dark:bg-zinc-800 text-slate-800 dark:text-white">
                                </div>
                                <div class="grid grid-cols-2 gap-1.5 p-1 rounded-xl bg-slate-100 dark:bg-zinc-800">
                                    <button type="button" wire:click="$set('absenTipe', 'masuk')"
                                        class="py-1.5 rounded-lg text-xs font-bold transition cursor-pointer {{ $absenTipe === 'masuk' ? 'bg-white dark:bg-zinc-900 text-emerald-600 shadow-xs' : 'text-slate-500 dark:text-zinc-400' }}">
                                        Absen Masuk
                                    </button>
                                    <button type="button" wire:click="$set('absenTipe', 'pulang')"
                                        class="py-1.5 rounded-lg text-xs font-bold transition cursor-pointer {{ $absenTipe === 'pulang' ? 'bg-white dark:bg-zinc-900 text-sky-600 shadow-xs' : 'text-slate-500 dark:text-zinc-400' }}">
                                        Absen Pulang
                                    </button>
                                </div>
                                @if ($absenTipe === 'masuk')
                                    <div>
                                        <label class="block font-bold text-slate-600 dark:text-zinc-300 mb-1">Jam Masuk</label>
                                        <input type="time" wire:model="absenJamMasuk"
                                            class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-zinc-700 bg-white dark:bg-zinc-800 text-slate-800 dark:text-white">
                                    </div>
                                @else
                                    <div>
                                        <label class="block font-bold text-slate-600 dark:text-zinc-300 mb-1">Jam Pulang</label>
                                        <input type="time" wire:model="absenJamPulang"
                                            class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-zinc-700 bg-white dark:bg-zinc-800 text-slate-800 dark:text-white">
                                    </div>
                                @endif
                                <div>
                                    <label class="block font-bold text-slate-600 dark:text-zinc-300 mb-1">Status</label>
                                    <select wire:model="absenStatus"
                                        class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-zinc-700 bg-white dark:bg-zinc-800 text-slate-800 dark:text-white">
                                        <option value="hadir">Hadir</option>
                                        <option value="terlambat">Terlambat</option>
                                        <option value="dinas_luar">Dinas Luar</option>
                                    </select>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 pt-2">
                                <button type="button" wire:click="$set('showAbsenCepatModal', false)"
                                    class="flex-1 py-2.5 rounded-xl bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-300 text-xs font-bold cursor-pointer">Batal</button>
                                <button type="button" wire:click="saveAbsenCepat"
                                    class="flex-1 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold cursor-pointer">Simpan Absen</button>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
    </section>

