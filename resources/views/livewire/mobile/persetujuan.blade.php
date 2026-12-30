<div class="p-4 pb-28 text-slate-800 dark:text-slate-100" x-data="{
    activeTab: @js($tab),
    tabCounts: {
        izin: {{ $izinList->count() }},
        lhk: {{ $lhkList->count() }},
        spj: {{ $spjList->count() }},
        surat_tugas: {{ $suratTugasList->count() }},
    },
    tabLabels: {
        izin: 'Izin',
        lhk: 'LHK',
        spj: 'SPJ',
        surat_tugas: 'Surat Tugas',
    },
    get activeCount() { return this.tabCounts[this.activeTab] || 0; },
    get activeLabel() { return this.tabLabels[this.activeTab] || ''; }
}">
    {{-- Lightweight Auto-Dismiss Toast --}}
    <div x-data="{ show: false, title: '', message: '', type: 'success', timer: null }"
        @persetujuan-toast.window="
            const d = Array.isArray($event.detail) ? ($event.detail[0] || {}) : ($event.detail || {});
            title = d.title || 'Berhasil';
            message = d.message || '';
            type = d.type || 'success';
            show = true;
            clearTimeout(timer);
            timer = setTimeout(() => show = false, 2500);
        "
        x-show="show" x-cloak
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 -translate-y-2"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 -translate-y-2"
        class="fixed top-4 left-1/2 -translate-x-1/2 z-[999] w-[calc(100%-2rem)] max-w-sm pointer-events-none">
        <div :class="type === 'warning' || type === 'danger' ? 'bg-rose-600' : 'bg-emerald-600'"
            class="rounded-2xl px-4 py-3 text-white shadow-lg flex items-center gap-3 pointer-events-auto">
            <i :class="type === 'warning' || type === 'danger' ? 'fa-solid fa-circle-exclamation' : 'fa-solid fa-circle-check'" class="text-base shrink-0"></i>
            <div class="min-w-0 flex-1">
                <div class="text-xs font-extrabold" x-text="title"></div>
                <div class="text-[11px] opacity-90 truncate" x-text="message" x-show="message"></div>
            </div>
        </div>
    </div>
    @if ($wfhApprovals->isNotEmpty())
        <div class="mb-4 space-y-2.5">
            @foreach ($wfhApprovals as $wfhApp)
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-emerald-200 dark:border-emerald-800 p-4 shadow-xs space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 text-[10px] font-extrabold uppercase">Jadwal WFH Jumat</span>
                            <h3 class="text-xs font-extrabold text-slate-800 dark:text-white mt-1">
                                Jumat, {{ $wfhApp->tanggal_jumat->translatedFormat('d F Y') }} (Minggu ke-{{ $wfhApp->minggu_ke }})
                            </h3>
                            <p class="text-[11px] text-slate-500 mt-0.5">
                                Grup WFH: <strong>Grup {{ $wfhApp->wfh_group }}</strong>
                                @if ($wfhApp->pengaju) &bull; Diajukan oleh {{ $wfhApp->pengaju->name }} @endif
                            </p>
                        </div>
                        <a href="{{ route('cetak.jadwal-wfh') }}" target="_blank"
                            class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-[11px] font-bold shrink-0">
                            Lihat
                        </a>
                    </div>
                    <div x-data="{ rejectOpen: false, alasanTolak: '' }" class="space-y-2 pt-1">
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" @click="rejectOpen = !rejectOpen" wire:loading.attr="disabled"
                                class="py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold cursor-pointer disabled:opacity-50">
                                Tolak
                            </button>
                            <button type="button" @click="$dispatch('sakti-confirm', { title: 'Setujui Jadwal WFH?', message: 'Setujui Jadwal WFH ini dan kirim notifikasi ke pegawai WFH?', wireId: '{{ $this->getId() }}', method: 'approveJadwalWfh', params: [{{ $wfhApp->id }}] })" wire:loading.attr="disabled"
                                class="py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold cursor-pointer disabled:opacity-50">
                                Setujui &amp; Kirim Notif
                            </button>
                        </div>
                        <div x-show="rejectOpen" x-cloak class="space-y-1.5 pt-1">
                            <input type="text" x-model="alasanTolak" placeholder="Tulis catatan penolakan untuk pengaju..."
                                class="w-full rounded-xl border border-rose-300 dark:border-rose-700 bg-white dark:bg-zinc-950 px-3 py-1.5 text-xs text-zinc-900 dark:text-zinc-100">
                            <button type="button"
                                @click="if (!alasanTolak.trim()) { alert('Isi catatan penolakan terlebih dahulu.'); return; } $wire.rejectJadwalWfh({{ $wfhApp->id }}, alasanTolak); rejectOpen = false;"
                                class="w-full py-1.5 rounded-xl bg-rose-600 text-white text-xs font-bold cursor-pointer">
                                Kirim Penolakan &amp; Catatan
                            </button>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <div class="flex items-center justify-between mb-4">
        <div class="flex items-center gap-2.5">
            <a href="{{ route('mobile.dashboard') }}" wire:navigate
                class="w-9 h-9 rounded-xl bg-white dark:bg-white/10 border border-slate-200 dark:border-white/15 flex items-center justify-center text-slate-600 dark:text-slate-200">
                <i class="fa-solid fa-arrow-left text-xs"></i>
            </a>
            <div>
                <h1 class="text-base font-extrabold text-slate-900 dark:text-white leading-tight">Persetujuan Cepat</h1>
                <p class="text-[13px] text-slate-500 dark:text-slate-400">Approve Izin, LHK, SPJ & Surat Tugas dari HP</p>
            </div>
        </div>
    </div>

    <!-- Tab Selector -->
    @php
        $enabledTabCount = collect([$izinEnabled ?? true, $lhkEnabled ?? true, $spjEnabled ?? true, $stEnabled ?? true])->filter()->count();
        $gridColsClass = match ($enabledTabCount) {
            1 => 'grid-cols-1',
            2 => 'grid-cols-2',
            3 => 'grid-cols-3',
            default => 'grid-cols-4',
        };
    @endphp
    <div class="grid {{ $gridColsClass }} gap-1 p-1 rounded-xl bg-slate-100 dark:bg-[#132338] border border-slate-200 dark:border-slate-700/70 mb-4">
        @if ($izinEnabled ?? true)
        <button type="button" @click="activeTab = 'izin'"
            :class="activeTab === 'izin' ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:text-sky-700'"
            class="py-2.5 px-2 rounded-lg text-sm font-extrabold transition flex items-center justify-center gap-1.5 cursor-pointer">
            <span>Izin</span>
            @if (($izinCount ?? $izinList->count()) > 0)
                <span class="px-1.5 py-0.5 rounded-full bg-rose-600 text-white text-[10px] font-extrabold leading-none shrink-0">{{ $izinCount ?? $izinList->count() }}</span>
            @endif
        </button>
        @endif
        @if ($stEnabled ?? true)
        <button type="button" @click="activeTab = 'surat_tugas'"
            :class="activeTab === 'surat_tugas' ? 'bg-teal-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:text-teal-700'"
            class="py-2.5 px-2 rounded-lg text-xs sm:text-sm font-extrabold transition flex items-center justify-center gap-1 cursor-pointer whitespace-nowrap">
            <span>Surat Tugas</span>
            @if (($stCount ?? $suratTugasList->count()) > 0)
                <span class="px-1.5 py-0.5 rounded-full bg-rose-600 text-white text-[10px] font-extrabold leading-none shrink-0">{{ $stCount ?? $suratTugasList->count() }}</span>
            @endif
        </button>
        @endif
        @if ($lhkEnabled ?? true)
        <button type="button" @click="activeTab = 'lhk'"
            :class="activeTab === 'lhk' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:text-emerald-700'"
            class="py-2.5 px-2 rounded-lg text-sm font-extrabold transition flex items-center justify-center gap-1.5 cursor-pointer">
            <span>LHK</span>
            @if (($lhkCount ?? $lhkList->count()) > 0)
                <span class="px-1.5 py-0.5 rounded-full bg-rose-600 text-white text-[10px] font-extrabold leading-none shrink-0">{{ $lhkCount ?? $lhkList->count() }}</span>
            @endif
        </button>
        @endif
        @if ($spjEnabled ?? true)
        <button type="button" @click="activeTab = 'spj'"
            :class="activeTab === 'spj' ? 'bg-amber-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:text-amber-700'"
            class="py-2.5 px-2 rounded-lg text-sm font-extrabold transition flex items-center justify-center gap-1.5 cursor-pointer">
            <span>SPJ</span>
            @if (($spjCount ?? $spjList->count()) > 0)
                <span class="px-1.5 py-0.5 rounded-full bg-rose-600 text-white text-[10px] font-extrabold leading-none shrink-0">{{ $spjCount ?? $spjList->count() }}</span>
            @endif
        </button>
        @endif
    </div>

    <div x-show="activeCount > 0" x-cloak class="mb-3 px-3 py-2 rounded-xl bg-rose-50 dark:bg-rose-500/10 border border-rose-200/80 dark:border-rose-500/30 flex items-center justify-between text-xs text-rose-700 dark:text-rose-300">
        <span class="font-semibold" x-text="'Menunggu Persetujuan ' + activeLabel"></span>
        <span class="px-2 py-0.5 rounded-full bg-rose-600 text-white font-bold text-[11px]" x-text="activeCount + ' data'"></span>
    </div>

    <!-- Tab Izin & Cuti -->
    <div x-show="activeTab === 'izin'" x-cloak>
        <div class="space-y-3">
            @forelse ($izinList as $item)
                <x-mobile.approval-card
                    wire:key="izin-{{ $item->id }}"
                    :title="($item->user?->name ?? 'Pegawai') . ($item->user?->bidang?->nama ? ' • ' . $item->user->bidang->nama : '')"
                    :subtitle="($item->jenisIzin?->nama ?? 'Izin/Cuti') . ' • ' . $item->jumlah_hari . ' hari'"
                    :date="$item->tanggal_mulai?->format('d/m/Y')"
                    :summary="$item->alasan">
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500 dark:text-slate-400">Periode:</span>
                        <span class="font-semibold">{{ $item->tanggal_mulai?->format('d/m/Y') }} s.d {{ $item->tanggal_selesai?->format('d/m/Y') }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500 dark:text-slate-400">Durasi:</span>
                        <span class="font-semibold">{{ $item->jumlah_hari }} hari</span>
                    </div>
                    @if ($item->user?->sisa_cuti !== null)
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500 dark:text-slate-400">Sisa Cuti:</span>
                            <span class="font-semibold">{{ $item->user->sisa_cuti }} hari</span>
                        </div>
                    @endif
                    <div>
                        <span class="text-slate-500 dark:text-slate-400">Alasan:</span>
                        <p class="font-medium mt-0.5">{{ $item->alasan ?: '-' }}</p>
                    </div>
                    @if ($item->lampiran)
                        <div class="pt-1">
                            <a href="{{ \Illuminate\Support\Facades\Storage::url($item->lampiran) }}" target="_blank"
                                class="inline-flex items-center gap-1.5 text-[11px] font-bold text-sky-600 dark:text-cyan-400 hover:underline">
                                <i class="fa-solid fa-paperclip"></i> Lihat Lampiran
                            </a>
                        </div>
                    @endif

                    <x-slot:actions>
                        <button type="button" wire:click="approveIzin({{ $item->id }})"
                            class="py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition">
                            <i class="fa-solid fa-check mr-1"></i> Setujui
                        </button>
                        <button type="button" @click="$dispatch('open-koreksi-modal', { method: 'resetIzinStatus', id: {{ $item->id }}, title: 'Catatan Pengembalian Izin', btn: 'Kembalikan' })"
                            class="py-2 rounded-xl bg-amber-50 dark:bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-500/30 text-xs font-bold transition cursor-pointer">
                            <i class="fa-solid fa-rotate-left mr-1"></i> Kembalikan
                        </button>
                        <button type="button" @click="$dispatch('open-koreksi-modal', { method: 'rejectIzin', id: {{ $item->id }}, title: 'Alasan Penolakan Izin', btn: 'Tolak' })"
                            class="py-2 rounded-xl bg-rose-50 dark:bg-rose-500/15 text-rose-600 dark:text-rose-300 border border-rose-200 dark:border-rose-500/30 text-xs font-bold transition cursor-pointer">
                            <i class="fa-solid fa-xmark mr-1"></i> Tolak
                        </button>
                    </x-slot:actions>
                </x-mobile.approval-card>
            @empty
                <div class="p-8 text-center rounded-2xl bg-white dark:bg-[#132338] border border-slate-200 dark:border-slate-700/70">
                    <i class="fa-regular fa-circle-check text-2xl text-emerald-500 mb-2"></i>
                    <p class="text-xs font-bold text-slate-600 dark:text-slate-300">Tidak ada pengajuan izin yang menunggu.</p>
                </div>
            @endforelse

            @if ($recentIzinList->isNotEmpty())
                <div class="pt-3 border-t border-slate-200 dark:border-slate-700/70 space-y-2">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        Riwayat Persetujuan (Klik untuk Detail)
                    </p>
                    @foreach ($recentIzinList as $recent)
                        <div wire:key="recent-izin-{{ $recent->id }}" x-data="{ openDetail: false }"
                            class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200/80 dark:border-slate-700/60">
                            <div @click="openDetail = !openDetail" class="flex items-center justify-between gap-2 cursor-pointer">
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-slate-800 dark:text-slate-200 truncate">{{ $recent->user?->name ?? 'Pegawai' }}</p>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                        {{ $recent->jenisIzin?->nama ?? 'Izin/Cuti' }} •
                                        <span class="font-semibold {{ $recent->status === 'disetujui' ? 'text-emerald-600 dark:text-emerald-400' : ($recent->status === 'dikembalikan' ? 'text-amber-600 dark:text-amber-400' : 'text-rose-600 dark:text-rose-400') }}">
                                            {{ match ($recent->status) { 'tidak_disetujui', 'ditolak' => 'Ditolak', 'dikembalikan' => 'Dikembalikan', default => ucfirst($recent->status) } }}
                                        </span>
                                        @if ($recent->user?->bidang?->nama)
                                            • {{ $recent->user->bidang->nama }}
                                        @endif
                                    </p>
                                </div>
                                <button type="button" @click.stop="$dispatch('open-koreksi-modal', { method: 'resetIzinStatus', id: {{ $recent->id }}, title: 'Catatan Pengembalian Izin', btn: 'Kembalikan' })"
                                    class="shrink-0 px-2.5 py-1.5 rounded-xl bg-white dark:bg-slate-700 border border-slate-200 dark:border-slate-600 text-[11px] font-bold text-slate-700 dark:text-slate-200 hover:bg-amber-50 hover:text-amber-700 transition cursor-pointer">
                                    <i class="fa-solid fa-rotate-left mr-1"></i> Ubah
                                </button>
                            </div>
                            <div x-show="openDetail" x-cloak class="mt-2 pt-2 border-t border-slate-200/70 dark:border-slate-700 text-[11px] text-slate-600 dark:text-slate-300 space-y-1">
                                <div><span class="font-semibold">Tanggal:</span> {{ $recent->tanggal_mulai?->format('d/m/Y') }} s.d. {{ $recent->tanggal_selesai?->format('d/m/Y') }} ({{ $recent->jumlah_hari }} hari)</div>
                                <div><span class="font-semibold">Alasan:</span> {{ $recent->alasan ?: '-' }}</div>
                                @if ($recent->catatan_atasan)
                                    <div><span class="font-semibold">Catatan:</span> {{ $recent->catatan_atasan }}</div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <!-- Tab LHK -->
    <div x-show="activeTab === 'lhk'" x-cloak>
        <div class="space-y-3">
            @forelse ($lhkList as $item)
                <x-mobile.approval-card
                    wire:key="lhk-{{ $item->id }}"
                    :title="$item->lhk?->user?->name ?? 'Pegawai'"
                    :subtitle="$item->aktivitas?->nama_aktivitas ?? 'Kegiatan Harian'"
                    :date="$item->lhk?->tanggal ? \Carbon\Carbon::parse($item->lhk->tanggal)->format('d/m/Y') : '-'"
                    :summary="$item->hasil_pekerjaan">
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500 dark:text-slate-400">Aktivitas:</span>
                        <span class="font-semibold text-right">{{ $item->aktivitas?->nama_aktivitas ?? 'Kegiatan Harian' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-500 dark:text-slate-400">Hasil Pekerjaan:</span>
                        <p class="font-medium mt-0.5">{{ $item->hasil_pekerjaan ?: '-' }}</p>
                    </div>

                    <x-slot:actions>
                        <button type="button" wire:click="approveLhk({{ $item->id }})"
                            class="py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition">
                            <i class="fa-solid fa-check mr-1"></i> Setujui
                        </button>
                        <button type="button" @click="$dispatch('open-koreksi-modal', { method: 'rejectLhk', id: {{ $item->id }}, title: 'Alasan Penolakan LHK', btn: 'Tolak' })"
                            class="py-2 rounded-xl bg-rose-50 dark:bg-rose-500/15 text-rose-600 dark:text-rose-300 border border-rose-200 dark:border-rose-500/30 text-xs font-bold transition cursor-pointer">
                            <i class="fa-solid fa-xmark mr-1"></i> Tolak
                        </button>
                    </x-slot:actions>
                </x-mobile.approval-card>
            @empty
                <div class="p-8 text-center rounded-2xl bg-white dark:bg-[#132338] border border-slate-200 dark:border-slate-700/70">
                    <i class="fa-regular fa-circle-check text-2xl text-emerald-500 mb-2"></i>
                    <p class="text-xs font-bold text-slate-600 dark:text-slate-300">Tidak ada LHK yang menunggu verifikasi.</p>
                </div>
            @endforelse
        </div>

    @if ($recentLhkList->isNotEmpty())
        <div class="mt-4 pt-3 border-t border-slate-200 dark:border-slate-800 space-y-2">
            <div class="text-xs font-bold text-slate-500 uppercase tracking-wider">Riwayat LHK Hari Ini</div>
            @foreach ($recentLhkList as $rLhk)
                <div class="rounded-xl bg-white dark:bg-[#132338] border border-slate-200 dark:border-slate-700/70 px-3 py-2.5 flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <div class="text-xs font-bold text-slate-800 dark:text-white truncate">{{ $rLhk->lhk?->user?->name ?? '-' }}</div>
                        <div class="text-[11px] text-slate-500 truncate">{{ $rLhk->nama_kegiatan ?? 'Kegiatan LHK' }} • <span class="uppercase font-semibold">{{ $rLhk->status_verifikasi }}</span></div>
                    </div>
                    <button type="button" @click="$dispatch('open-koreksi-modal', { method: 'resetLhkStatus', id: {{ $rLhk->id }} })"
                        class="px-2.5 py-1.5 rounded-lg bg-amber-50 dark:bg-amber-500/15 text-amber-700 dark:text-amber-300 text-xs font-bold shrink-0 cursor-pointer hover:bg-amber-100">
                        <i class="fa-solid fa-rotate-left mr-1"></i>Kembalikan
                    </button>
                </div>
            @endforeach
        </div>
    @endif
    </div>

    <!-- Tab SPJ Keuangan -->
    <div x-show="activeTab === 'spj'" x-cloak>
        <div class="space-y-3">
            @forelse ($spjList as $item)
                @php
                    $nilaiSpj = (float) ($item->total_nilai_realisasi > 0 ? $item->total_nilai_realisasi : ($item->total_nilai_rencana ?? 0));
                @endphp
                <x-mobile.approval-card
                    wire:key="spj-{{ $item->id }}"
                    :title="$item->nomor_pengajuan"
                    :subtitle="($item->user?->name ?? 'Pemohon') . ' • ' . ($item->bidang?->nama ?? '-')"
                    :date="$item->status_label"
                    :summary="'Rp ' . number_format($nilaiSpj, 0, ',', '.')">
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500 dark:text-slate-400">Pemohon:</span>
                        <span class="font-semibold">{{ $item->user?->name ?? '-' }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500 dark:text-slate-400">Bidang:</span>
                        <span class="font-semibold">{{ $item->bidang?->nama ?? '-' }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500 dark:text-slate-400">Nilai Nota Pesanan:</span>
                        <span class="font-bold text-sky-700 dark:text-cyan-300">Rp {{ number_format($nilaiSpj, 0, ',', '.') }}</span>
                    </div>

                    <x-slot:actions>
                        <button type="button" @click="$dispatch('open-koreksi-modal', { method: 'revisiSpj', id: {{ $item->id }}, title: '{{ $item->status === 'diajukan' ? 'Catatan Penolakan Nota Pesanan' : 'Catatan Revisi SPJ' }}', btn: '{{ $item->status === 'diajukan' ? 'Tolak' : 'Kembalikan' }}' })"
                            class="py-2 rounded-xl bg-amber-50 dark:bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-500/30 text-xs font-bold transition cursor-pointer">
                            <i class="fa-solid fa-rotate-left mr-1"></i> {{ $item->status === 'diajukan' ? 'Tolak' : 'Revisi' }}
                        </button>
                        <button type="button" @click="$dispatch('sakti-confirm', { title: '{{ $item->status === 'diajukan' ? 'Setujui Nota Pesanan?' : 'Berkas Sudah Sesuai?' }}', message: '{{ $item->status === 'diajukan' ? 'Nota Pesanan ' . $item->nomor_pengajuan . ' akan disetujui dan diteruskan ke pengisian SPJ.' : 'Berkas ' . $item->nomor_pengajuan . ' akan ditandai sesuai dan diteruskan ke tahap berikutnya.' }}', wireId: '{{ $this->getId() }}', method: 'approveSpj', params: [{{ $item->id }}], confirmText: '{{ $item->status === 'diajukan' ? 'Ya, Setujui' : 'Ya, Sesuai' }}', variant: 'success' })"
                            class="py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition cursor-pointer">
                            <i class="fa-solid fa-check mr-1"></i> {{ $item->status === 'diajukan' ? 'Setujui' : 'Berkas Sesuai' }}
                        </button>
                    </x-slot:actions>
                </x-mobile.approval-card>
            @empty
                <div class="p-8 text-center rounded-2xl bg-white dark:bg-[#132338] border border-slate-200 dark:border-slate-700/70">
                    <i class="fa-regular fa-circle-check text-2xl text-emerald-500 mb-2"></i>
                    <p class="text-xs font-bold text-slate-600 dark:text-slate-300">Tidak ada SPJ yang menunggu persetujuan Anda.</p>
                </div>
            @endforelse
        </div>

    @if ($recentSpjList->isNotEmpty())
        <div class="mt-4 pt-3 border-t border-slate-200 dark:border-slate-800 space-y-2">
            <div class="text-xs font-bold text-slate-500 uppercase tracking-wider">Riwayat SPJ Hari Ini</div>
            @foreach ($recentSpjList as $rSpj)
                <div class="rounded-xl bg-white dark:bg-[#132338] border border-slate-200 dark:border-slate-700/70 px-3 py-2.5 flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <div class="text-xs font-bold text-slate-800 dark:text-white truncate">{{ $rSpj->nomor_pengajuan }} — {{ $rSpj->user?->name ?? '-' }}</div>
                        <div class="text-[11px] text-slate-500 truncate uppercase font-semibold">{{ $rSpj->status }}</div>
                    </div>
                    @if ($rSpj->status === 'revisi')
                        <span class="px-2.5 py-1 rounded-lg bg-rose-50 dark:bg-rose-500/15 text-rose-700 dark:text-rose-300 text-[11px] font-bold shrink-0">Dikembalikan</span>
                    @else
                        <button type="button" @click="$dispatch('open-koreksi-modal', { method: 'resetSpjStatus', id: {{ $rSpj->id }} })"
                            class="px-2.5 py-1.5 rounded-lg bg-amber-50 dark:bg-amber-500/15 text-amber-700 dark:text-amber-300 text-xs font-bold shrink-0 cursor-pointer hover:bg-amber-100">
                            <i class="fa-solid fa-rotate-left mr-1"></i>Kembalikan
                        </button>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
    </div>

    <!-- Tab Surat Tugas Tim Kreatif -->
    <div x-show="activeTab === 'surat_tugas'" x-cloak>
        @if ($suratTugasList->count() > 1)
            <div class="mb-3 flex justify-end">
                <button type="button" wire:click="approveAllSuratTugas" wire:loading.attr="disabled"
                    class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-xs transition cursor-pointer inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-check-double"></i>
                    <span>Setujui Semua ({{ $suratTugasList->count() }})</span>
                </button>
            </div>
        @endif
        <div class="space-y-3">
            @forelse ($suratTugasList as $item)
                <div wire:key="st-{{ $item->id }}" class="p-3.5 rounded-2xl bg-white dark:bg-[#132338] border border-slate-200 dark:border-slate-700/70 shadow-xs">
                    <div class="flex items-start justify-between gap-2 mb-1.5">
                        <div class="min-w-0">
                            <p class="text-xs font-extrabold text-slate-900 dark:text-white leading-snug">{{ $item->nama_kegiatan }}</p>
                            <p class="text-[13px] text-slate-500 dark:text-slate-400 mt-0.5">
                                {{ $item->lokasi ?: 'Lokasi belum diisi' }} • {{ $item->pegawais->count() }} anggota tim
                            </p>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-500/15 text-amber-700 dark:text-amber-300 shrink-0">
                            Draft
                        </span>
                    </div>
                    <p class="text-[13px] font-mono text-sky-700 dark:text-cyan-300 mb-3">
                        <i class="fa-regular fa-calendar mr-1"></i>
                        {{ $item->tanggal_mulai?->format('d/m/Y') }}
                        @if ($item->tanggal_selesai && $item->tanggal_selesai->ne($item->tanggal_mulai))
                            - {{ $item->tanggal_selesai->format('d/m/Y') }}
                        @endif
                    </p>
                    <div x-data="{ confirmApproveOpen: false, previewOpen: false }" @click.stop>
                        <div class="grid {{ $item->status === 'draft' ? 'grid-cols-1' : 'grid-cols-3' }} gap-2">
                            <button type="button" @click.stop="$dispatch('open-pdf-preview', { url: '{{ route('surat-tugas.cetak-pdf', [$item, 'preview' => 1]) }}' })"
                                class="py-2 rounded-xl bg-sky-50 dark:bg-sky-500/15 text-sky-700 dark:text-sky-300 border border-sky-200 dark:border-sky-500/30 text-xs font-bold text-center transition cursor-pointer">
                                <i class="fa-solid fa-eye mr-1"></i> Preview
                            </button>
                            @if ($item->status !== 'draft')
                                <button type="button" @click="$dispatch('open-koreksi-modal', { method: 'resetSuratTugasStatus', id: {{ $item->id }} })"
                                    class="py-2 rounded-xl bg-amber-50 dark:bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-500/30 text-xs font-bold transition cursor-pointer">
                                    <i class="fa-solid fa-rotate-left mr-1"></i> Koreksi
                                </button>
                                <button type="button" @click="confirmApproveOpen = true"
                                    class="py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition cursor-pointer">
                                    <i class="fa-solid fa-check mr-1"></i> Setujui & Terbitkan
                                </button>
                            @endif
                        </div>

                        <div x-show="confirmApproveOpen" x-cloak
                            x-transition:enter="transition ease-out duration-200"
                            x-transition:enter-start="opacity-0"
                            x-transition:enter-end="opacity-100"
                            x-transition:leave="transition ease-in duration-150"
                            x-transition:leave-start="opacity-100"
                            x-transition:leave-end="opacity-0"
                            class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs">
                            <div @click.outside="confirmApproveOpen = false"
                                x-show="confirmApproveOpen"
                                x-transition:enter="transition ease-out duration-200"
                                x-transition:enter-start="opacity-0 scale-90 translate-y-2"
                                x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                                x-transition:leave="transition ease-in duration-150"
                                x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                                x-transition:leave-end="opacity-0 scale-90 translate-y-2"
                                class="w-full max-w-sm rounded-3xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 p-5 shadow-2xl text-center">
                                <div class="mx-auto w-12 h-12 rounded-2xl bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 flex items-center justify-center text-xl mb-3">
                                    <i class="fa-solid fa-file-signature"></i>
                                </div>
                                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Setujui &amp; Terbitkan Surat Tugas?</h3>
                                <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">
                                    Surat tugas <strong>{{ $item->nama_kegiatan }}</strong> akan ditandatangani dan diterbitkan.
                                </p>
                                <div class="mt-4 grid grid-cols-2 gap-2">
                                    <button type="button" @click="confirmApproveOpen = false"
                                        class="py-2.5 rounded-xl bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200 text-xs font-bold cursor-pointer">
                                        Batal
                                    </button>
                                    <button type="button" wire:click="approveSuratTugas({{ $item->id }})" @click="confirmApproveOpen = false"
                                        class="py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-md shadow-emerald-600/25 cursor-pointer">
                                        Ya, Terbitkan
                                    </button>
                                </div>
                            </div>
                        </div>

                        <x-mobile.rhoe-modal model="previewOpen" :title="$item->nama_kegiatan" :subtitle="$item->nomor_surat ?? 'Draft'">
                            <div class="space-y-3">
                                <div class="grid grid-cols-2 gap-3 text-xs">
                                    <div>
                                        <div class="text-zinc-500 dark:text-zinc-400">Tanggal</div>
                                        <div class="font-semibold text-zinc-800 dark:text-zinc-200">{{ $item->tanggal_mulai?->format('d/m/Y') }} - {{ $item->tanggal_selesai?->format('d/m/Y') }}</div>
                                    </div>
                                    <div>
                                        <div class="text-zinc-500 dark:text-zinc-400">Jam Acara</div>
                                        <div class="font-semibold text-zinc-800 dark:text-zinc-200">{{ $item->jam_acara ?: '-' }}</div>
                                    </div>
                                    <div class="col-span-2">
                                        <div class="text-zinc-500 dark:text-zinc-400">Lokasi</div>
                                        <div class="font-semibold text-zinc-800 dark:text-zinc-200">{{ $item->lokasi ?: '-' }}</div>
                                    </div>
                                    <div class="col-span-2">
                                        <div class="text-zinc-500 dark:text-zinc-400">Dasar Surat</div>
                                        <div class="font-semibold text-zinc-800 dark:text-zinc-200">{{ $item->dasar_surat_undangan ?: '-' }}</div>
                                    </div>
                                </div>

                                <div>
                                    <div class="text-xs font-semibold text-zinc-500 dark:text-zinc-400 mb-1.5">Personil / Staf ({{ $item->pegawais->count() }})</div>
                                    <div class="flex flex-wrap gap-1.5">
                                        @forelse ($item->pegawais as $p)
                                            <span class="px-2.5 py-1 rounded-lg bg-zinc-100 dark:bg-zinc-800 text-xs font-medium text-zinc-700 dark:text-zinc-200">{{ $p->name }}</span>
                                        @empty
                                            <span class="text-xs text-zinc-400">Belum ada personil</span>
                                        @endforelse
                                    </div>
                                </div>
                            </div>

                            <x-slot:footer>
                                <div class="flex items-center gap-2">
                                    <button type="button" @click.stop="previewOpen = false; $dispatch('open-pdf-preview', { url: '{{ route('surat-tugas.cetak-pdf', [$item, 'preview' => 1]) }}' })"
                                        class="flex-1 py-2.5 px-2 rounded-xl bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-200 text-xs font-bold text-center whitespace-nowrap cursor-pointer">
                                        <i class="fa-solid fa-eye text-sky-600 mr-1"></i> Lihat PDF
                                    </button>
                                    <button type="button" @click.stop="previewOpen = false; $dispatch('open-pdf-preview', { url: '{{ route('surat-tugas.cetak-pdf', [$item]) }}' })"
                                        class="flex-1 py-2.5 px-2 rounded-xl bg-rose-50 dark:bg-rose-500/15 text-rose-700 dark:text-rose-300 text-xs font-bold text-center whitespace-nowrap cursor-pointer">
                                        <i class="fa-solid fa-download mr-1"></i> Unduh
                                    </button>
                                    <button type="button" @click.stop="previewOpen = false"
                                        class="py-2.5 px-4 rounded-xl bg-teal-600 text-white text-xs font-bold whitespace-nowrap cursor-pointer">
                                        Tutup
                                    </button>
                                </div>
                            </x-slot:footer>
                        </x-mobile.rhoe-modal>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center rounded-2xl bg-white dark:bg-[#132338] border border-slate-200 dark:border-slate-700/70">
                    <i class="fa-regular fa-circle-check text-2xl text-emerald-500 mb-2"></i>
                    <p class="text-xs font-bold text-slate-600 dark:text-slate-300">Tidak ada Surat Tugas yang menunggu persetujuan Anda.</p>
                </div>
            @endforelse
        </div>
        @if ($recentSuratTugasList->isNotEmpty())
        <div class="mt-4 pt-3 border-t border-slate-200 dark:border-slate-800 space-y-2">
            <div class="text-xs font-bold text-slate-500 uppercase tracking-wider">Riwayat Surat Tugas Hari Ini</div>
            @foreach ($recentSuratTugasList as $rSt)
                <div class="rounded-xl bg-white dark:bg-[#132338] border border-slate-200 dark:border-slate-700/70 px-3 py-2.5 flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <div class="text-xs font-bold text-slate-800 dark:text-white truncate">{{ $rSt->nomor_surat }} — {{ $rSt->nama_kegiatan }}</div>
                        <div class="text-[11px] text-slate-500 truncate uppercase font-semibold">{{ $rSt->status }}</div>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <button type="button" @click="$dispatch('open-pdf-preview', { url: '{{ route('surat-tugas.cetak-pdf', [$rSt, 'preview' => 1]) }}' })"
                            title="Lihat Surat PDF"
                            class="px-2.5 py-1.5 rounded-lg bg-sky-50 dark:bg-sky-500/15 text-sky-700 dark:text-sky-300 text-xs font-bold cursor-pointer hover:bg-sky-100">
                            <i class="fa-solid fa-eye"></i>
                        </button>
                        @if ($rSt->status === 'koreksi')
                            <span class="px-2.5 py-1 rounded-lg bg-rose-50 dark:bg-rose-500/15 text-rose-700 dark:text-rose-300 text-[11px] font-bold">Dikembalikan</span>
                        @else
                            <button type="button" @click="$dispatch('open-koreksi-modal', { method: 'resetSuratTugasStatus', id: {{ $rSt->id }} })"
                                class="px-2.5 py-1.5 rounded-lg bg-amber-50 dark:bg-amber-500/15 text-amber-700 dark:text-amber-300 text-xs font-bold cursor-pointer hover:bg-amber-100">
                                <i class="fa-solid fa-rotate-left mr-1"></i>Kembalikan
                            </button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
    </div>

    {{-- Modal Catatan Koreksi / Pengembalian (Global untuk Izin, LHK, SPJ, Surat Tugas) --}}
    <div x-data="{ open: false, method: '', itemId: null, catatan: '', errMsg: '', modalTitle: 'Catatan Koreksi / Pengembalian', btnLabel: 'Kembalikan' }"
        @open-koreksi-modal.window="method = $event.detail.method; itemId = $event.detail.id; catatan = ''; errMsg = ''; modalTitle = $event.detail.title || 'Catatan Koreksi / Pengembalian'; btnLabel = $event.detail.btn || 'Kembalikan'; open = true"
        x-show="open" x-cloak wire:ignore.self
        class="fixed inset-0 z-[999] flex items-center justify-center bg-slate-950/75 backdrop-blur-xs p-4">
        <div @click.outside="open = false"
            class="w-full max-w-sm bg-white dark:bg-zinc-900 rounded-3xl p-5 shadow-2xl border border-zinc-200 dark:border-zinc-800 space-y-3">
            <h3 class="text-sm font-extrabold text-zinc-900 dark:text-zinc-100" x-text="modalTitle"></h3>
            <div>
                <textarea x-model="catatan" @input="errMsg = ''" rows="3" placeholder="Tuliskan catatan / alasan (wajib diisi, min. 3 karakter)..."
                    class="w-full rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 p-3 text-xs text-zinc-900 dark:text-zinc-100 outline-none focus:border-amber-500"></textarea>
                <p x-show="errMsg" x-cloak x-text="errMsg" class="mt-1 text-[11px] font-semibold text-rose-600 dark:text-rose-400"></p>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <button type="button" @click="open = false"
                    class="py-2 rounded-xl bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-200 text-xs font-bold cursor-pointer">
                    Batal
                </button>
                <button type="button" @click="if (catatan.trim().length < 3) { errMsg = 'Catatan / alasan wajib diisi minimal 3 karakter.'; return; } $wire[method](itemId, catatan.trim()); open = false"
                    :class="btnLabel === 'Tolak' ? 'bg-rose-600 hover:bg-rose-700' : 'bg-amber-600 hover:bg-amber-700'"
                    class="py-2 rounded-xl text-white text-xs font-bold cursor-pointer" x-text="btnLabel">
                </button>
            </div>
        </div>
    </div>

    {{-- Modal Preview PDF Ringan (HTML) --}}
    <div x-data="{ previewPdfUrl: null, pdfLoading: false, pdfZoom: window.innerWidth < 640 ? 0.55 : 1 }"
        @open-pdf-preview.window="pdfLoading = true; pdfZoom = window.innerWidth < 640 ? 0.55 : 1; previewPdfUrl = $event.detail.url"
        x-show="!!previewPdfUrl" x-cloak wire:ignore.self
        class="fixed inset-0 z-[999] flex items-center justify-center bg-slate-950/75 backdrop-blur-xs p-2 sm:p-6">
        <div @click.outside="previewPdfUrl = null"
            class="w-full max-w-3xl h-[88vh] bg-white dark:bg-zinc-900 rounded-2xl shadow-2xl border border-zinc-200 dark:border-zinc-800 flex flex-col overflow-hidden">
            <div class="px-3 sm:px-4 py-2.5 border-b border-zinc-100 dark:border-zinc-800 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2 text-xs sm:text-sm font-bold text-zinc-900 dark:text-zinc-100 min-w-0">
                    <i class="fa-solid fa-file-pdf text-rose-500 shrink-0"></i>
                    <span class="truncate">Preview Dokumen</span>
                </div>
                <div class="flex items-center gap-1 shrink-0">
                    <button type="button" @click="pdfZoom = Math.max(0.4, +(pdfZoom - 0.15).toFixed(2))"
                        title="Perkecil"
                        class="w-7 h-7 rounded-lg bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-200 text-xs font-bold flex items-center justify-center hover:bg-zinc-200 cursor-pointer">
                        <i class="fa-solid fa-minus"></i>
                    </button>
                    <button type="button" @click="pdfZoom = window.innerWidth < 640 ? 0.55 : 1"
                        title="Fit ke Layar"
                        class="px-2 h-7 rounded-lg bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-200 text-[11px] font-bold flex items-center justify-center hover:bg-zinc-200 cursor-pointer"
                        x-text="Math.round(pdfZoom * 100) + '%'">
                    </button>
                    <button type="button" @click="pdfZoom = Math.min(2, +(pdfZoom + 0.15).toFixed(2))"
                        title="Perbesar"
                        class="w-7 h-7 rounded-lg bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-200 text-xs font-bold flex items-center justify-center hover:bg-zinc-200 cursor-pointer">
                        <i class="fa-solid fa-plus"></i>
                    </button>
                    <button type="button" @click="previewPdfUrl = null"
                        class="w-7 h-7 ml-1 rounded-lg bg-rose-50 dark:bg-rose-500/15 text-rose-600 dark:text-rose-300 flex items-center justify-center hover:bg-rose-100 cursor-pointer">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
            </div>
            <div class="relative flex-1 bg-zinc-100 dark:bg-zinc-950 overflow-auto">
                <div x-show="pdfLoading" class="absolute inset-0 flex flex-col items-center justify-center gap-2 text-zinc-500 dark:text-zinc-400 z-20">
                    <i class="fa-solid fa-spinner fa-spin text-2xl text-teal-600"></i>
                    <span class="text-xs font-semibold">Memuat preview...</span>
                </div>
                <div :style="'width: ' + (100 / pdfZoom) + '%; height: ' + (100 / pdfZoom) + '%; transform: scale(' + pdfZoom + '); transform-origin: top left;'" class="relative z-10">
                    <iframe :src="previewPdfUrl" @load="if (previewPdfUrl) pdfLoading = false" class="w-full h-full bg-white" frameborder="0"></iframe>
                </div>
            </div>
        </div>
    </div>
</div>

