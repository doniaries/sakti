<div class="p-5 pb-28">
    <!-- Hero Biru Gradient Melengkung -->
    <div class="-mx-5 -mt-5 mb-4 rounded-b-[28px] bg-gradient-to-br from-[#0F172A] via-[#0369A1] to-[#0284C7] px-5 pt-5 pb-10 text-white shadow-lg shadow-sky-950/20">
        <div>
            <h1 class="text-xl font-extrabold tracking-tight">Pengajuan Izin & Cuti</h1>
            <p class="text-xs text-sky-100 font-medium">Layanan Izin, Cuti & Persetujuan Pimpinan</p>
        </div>
    </div>

    <!-- Pimpinan Tab Navigation (Mengambang di atas lengkungan) -->
    @if ($isPimpinan)
        <div class="relative z-10 -mt-10 flex rounded-2xl bg-white p-1.5 mb-5 shadow-xl shadow-slate-900/10 ring-1 ring-slate-900/5 border border-slate-200/80">
            <button type="button" wire:click="setTab('saya')"
                class="flex-1 py-2 rounded-xl text-xs font-extrabold transition-all flex items-center justify-center gap-1.5 {{ $activeTab === 'saya' ? 'bg-gradient-to-r from-amber-400 to-amber-500 text-slate-950 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                <i class="fa-solid fa-user text-[13px]"></i>
                <span>Pengajuan Saya</span>
            </button>
            <button type="button" wire:click="setTab('verifikasi')"
                class="flex-1 py-2 rounded-xl text-xs font-extrabold transition-all flex items-center justify-center gap-1.5 {{ $activeTab === 'verifikasi' ? 'bg-gradient-to-r from-amber-400 to-amber-500 text-slate-950 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                <i class="fa-solid fa-clipboard-check text-[13px]"></i>
                <span>Verifikasi Bawahan</span>
                @if ($countMenungguBawahan > 0)
                    <span
                        class="px-1.5 py-0.2 rounded-full text-xs font-extrabold {{ $activeTab === 'verifikasi' ? 'bg-white text-sky-700' : 'bg-rose-500 text-white animate-pulse' }}">
                        {{ $countMenungguBawahan }}
                    </span>
                @endif
            </button>
            <button type="button" wire:click="setTab('semua_pegawai')"
                class="flex-1 py-2 rounded-xl text-xs font-extrabold transition-all flex items-center justify-center gap-1.5 {{ $activeTab === 'semua_pegawai' ? 'bg-gradient-to-r from-amber-400 to-amber-500 text-slate-950 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                <i class="fa-solid fa-users text-[13px]"></i>
                <span>Daftar Izin</span>
            </button>
        </div>
    @endif

    <!-- Quick Category Action Buttons (Hanya di Tab Pengajuan Saya) -->
    @if ($activeTab === 'saya')
        <div class="grid grid-cols-3 gap-2 mb-5">
            <a href="{{ route('mobile.izin.create', ['kategori' => 'izin']) }}" wire:navigate
                class="bg-white p-3 rounded-2xl border border-slate-100 shadow-md shadow-slate-900/5 flex flex-col items-center hover:bg-sky-50/50 active:scale-95 transition-all text-center">
                <div
                    class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center text-base mb-1.5 shadow-md shadow-slate-900/5">
                    <i class="fa-solid fa-envelope-open-text"></i>
                </div>
                <span class="text-xs font-bold text-slate-700">Izin</span>
                <span class="text-[11px] text-slate-400 font-medium">Pribadi</span>
            </a>

            <a href="{{ route('mobile.izin.create', ['kategori' => 'sakit']) }}" wire:navigate
                class="bg-white p-3 rounded-2xl border border-slate-100 shadow-md shadow-slate-900/5 flex flex-col items-center hover:bg-rose-50/50 active:scale-95 transition-all text-center">
                <div
                    class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center text-base mb-1.5 shadow-md shadow-slate-900/5">
                    <i class="fa-solid fa-notes-medical"></i>
                </div>
                <span class="text-xs font-bold text-slate-700">Sakit</span>
                <span class="text-[11px] text-slate-400 font-medium">Dokter/Non</span>
            </a>

            <a href="{{ route('mobile.izin.create', ['kategori' => 'cuti']) }}" wire:navigate
                class="bg-white p-3 rounded-2xl border border-slate-100 shadow-md shadow-slate-900/5 flex flex-col items-center hover:bg-amber-50/50 active:scale-95 transition-all text-center">
                <div
                    class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-base mb-1.5 shadow-md shadow-slate-900/5">
                    <i class="fa-solid fa-umbrella-beach"></i>
                </div>
                <span class="text-xs font-bold text-slate-700">Cuti</span>
                <span class="text-[11px] text-slate-400 font-medium">Tahunan/dll</span>
            </a>
        </div>
    @endif

    @if ($activeTab === 'verifikasi' && auth()->user()?->hasAnyRole(['super_admin', 'superadmin']))
        <div x-data="{ showSuperadminWarn: !sessionStorage.getItem('sakti_hide_sa_izin_warn') }"
            x-show="showSuperadminWarn" x-cloak
            class="mb-4 p-3.5 rounded-2xl bg-amber-50 border border-amber-300 text-amber-900 text-xs flex items-start justify-between gap-2.5">
            <div class="flex items-start gap-2 min-w-0">
                <i class="fa-solid fa-triangle-exclamation text-amber-600 mt-0.5 shrink-0"></i>
                <div>
                    <p class="font-extrabold">Peringatan Akun Superadmin</p>
                    <p class="text-[11px] text-amber-800 mt-0.5 leading-snug">
                        Anda sedang login sebagai <strong>Superadmin</strong>. Gunakan akun <strong>Kepala Bidang / Kepala Dinas</strong> melalui menu Pindah Akun sebelum memberikan pertimbangan atau persetujuan agar nama penandatanganan di surat cuti sesuai.
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <a href="{{ route('mobile.profil', ['pindah_akun' => 1]) }}" wire:navigate
                    class="px-2.5 py-1.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-[11px] font-extrabold">
                    Pindah Akun
                </a>
                <button type="button"
                    @click="showSuperadminWarn = false; sessionStorage.setItem('sakti_hide_sa_izin_warn', '1')"
                    aria-label="Tutup peringatan"
                    class="w-7 h-7 rounded-xl bg-amber-200/70 hover:bg-amber-300/80 text-amber-900 flex items-center justify-center transition cursor-pointer">
                    <i class="fa-solid fa-xmark text-xs"></i>
                </button>
            </div>
        </div>
    @endif

    <!-- Status Tabs Filter -->
    <div class="flex space-x-2 overflow-x-auto pb-2 mb-4 no-scrollbar">
        <button wire:click="setFilter('semua')"
            class="px-3.5 py-1.5 rounded-xl text-xs font-bold whitespace-nowrap transition-all shadow-md shadow-slate-900/5 {{ $statusFilter === 'semua' ? 'bg-slate-800 text-white' : 'bg-white text-slate-600 border border-slate-200' }}">
            Semua
        </button>
        <button wire:click="setFilter('menunggu')"
            class="px-3.5 py-1.5 rounded-xl text-xs font-bold whitespace-nowrap transition-all shadow-md shadow-slate-900/5 {{ $statusFilter === 'menunggu' ? 'bg-amber-500 text-white' : 'bg-white text-slate-600 border border-slate-200' }}">
            <i class="fa-solid fa-hourglass-half mr-1 text-xs"></i> Menunggu
        </button>
        <button wire:click="setFilter('disetujui')"
            class="px-3.5 py-1.5 rounded-xl text-xs font-bold whitespace-nowrap transition-all shadow-md shadow-slate-900/5 {{ $statusFilter === 'disetujui' ? 'bg-emerald-600 text-white' : 'bg-white text-slate-600 border border-slate-200' }}">
            <i class="fa-solid fa-circle-check mr-1 text-xs"></i> Disetujui
        </button>
        <button wire:click="setFilter('ditangguhkan')"
            class="px-3.5 py-1.5 rounded-xl text-xs font-bold whitespace-nowrap transition-all shadow-md shadow-slate-900/5 {{ $statusFilter === 'ditangguhkan' ? 'bg-indigo-600 text-white' : 'bg-white text-slate-600 border border-slate-200' }}">
            <i class="fa-solid fa-pause-circle mr-1 text-xs"></i> Ditangguhkan
        </button>
        <button wire:click="setFilter('ditolak')"
            class="px-3.5 py-1.5 rounded-xl text-xs font-bold whitespace-nowrap transition-all shadow-md shadow-slate-900/5 {{ $statusFilter === 'ditolak' ? 'bg-rose-600 text-white' : 'bg-white text-slate-600 border border-slate-200' }}">
            <i class="fa-solid fa-circle-xmark mr-1 text-xs"></i> Ditolak
        </button>
    </div>

    <!-- List Pengajuan Izin -->
    <div class="space-y-3">
    <x-mobile.scroll-list :count="$pengajuans->count()" label="Daftar Pengajuan">
        @forelse($pengajuans as $item)
            @php
                $statusColor = match ($item->status) {
                    'disetujui' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    'ditolak' => 'bg-rose-50 text-rose-700 border-rose-200',
                    default => 'bg-amber-50 text-amber-700 border-amber-200',
                };
                $statusIcon = match ($item->status) {
                    'disetujui' => 'fa-circle-check text-emerald-600',
                    'ditolak' => 'fa-circle-xmark text-rose-600',
                    default => 'fa-hourglass-half text-amber-600',
                };
                $kategoriColor = match ($item->jenisIzin?->kategori) {
                    'sakit' => 'from-rose-500 to-rose-600',
                    'cuti' => 'from-amber-500 to-amber-600',
                    'wfh' => 'from-teal-500 to-teal-600',
                    default => 'from-sky-500 to-sky-600',
                };
            @endphp
            <div wire:click="bukaDetail({{ $item->id }})"
                class="bg-white rounded-3xl p-4 border border-slate-100 shadow-md shadow-slate-900/5 hover:border-sky-300 active:scale-[0.99] cursor-pointer transition-all">
                <!-- Header Card: Pegawai (jika Verifikasi) atau Jenis Izin -->
                <div class="space-y-2 mb-2.5">
                    <div class="flex items-start space-x-2.5 min-w-0">
                        <div
                            class="w-9 h-9 rounded-xl bg-gradient-to-tr {{ $kategoriColor }} text-white flex items-center justify-center text-sm shadow-md shadow-slate-900/5 shrink-0">
                            @if ($item->jenisIzin?->kategori === 'sakit')
                                <i class="fa-solid fa-notes-medical"></i>
                            @elseif($item->jenisIzin?->kategori === 'cuti')
                                <i class="fa-solid fa-umbrella-beach"></i>
                            @elseif($item->jenisIzin?->kategori === 'wfh')
                                <i class="fa-solid fa-house-laptop"></i>
                            @else
                                <i class="fa-solid fa-envelope-open-text"></i>
                            @endif
                        </div>
                        <div class="min-w-0 flex-1">
                            <h3 class="text-xs font-extrabold text-slate-800 leading-snug">
                                {{ $item->user->name ?? 'Pegawai' }}</h3>
                            @if (in_array($activeTab, ['verifikasi', 'semua_pegawai'], true))
                                <p class="text-[11px] text-slate-500 font-semibold leading-snug mt-0.5">
                                    {{ $item->jenisIzin->nama ?? 'Izin' }} •
                                    {{ $item->user->jabatan->nama ?? 'Staf' }}@if ($item->user?->bidang?->nama) • {{ $item->user->bidang->nama }}@endif</p>
                            @else
                                <p class="text-[11px] text-slate-500 font-semibold leading-snug mt-0.5">
                                    {{ $item->jenisIzin->nama ?? 'Izin' }} • Diajukan:
                                    {{ $item->created_at->format('d/m/Y H:i') }}@if ($item->user?->bidang?->nama) • {{ $item->user->bidang->nama }}@endif</p>
                            @endif
                        </div>
                    </div>
                    @php
                        $atasanTarget = $item->atasanLangsung ?? ($item->user ? \App\Services\CutiWorkflowService::resolveAtasanLangsung($item->user) : null);
                        $bidangAsal = $item->user?->bidang?->nama ?? $atasanTarget?->bidang?->nama;
                        $approverName = $item->approver?->name ?? $item->pybmc?->name;
                        $statusBadgeText = match ($item->status) {
                            'menunggu', 'menunggu_pertimbangan_atasan', 'diajukan' => 'Menunggu Pertimbangan: '
                                . ($atasanTarget?->name ?? 'Atasan Langsung')
                                . ($bidangAsal ? " ({$bidangAsal})" : ''),
                            'menunggu_keputusan_pybmc', 'menunggu_kadis' => 'Menunggu Keputusan PyBMC: '
                                . (($item->pybmc ?? (\App\Services\CutiWorkflowService::resolvePybmc()['user'] ?? null))?->name ?? 'Kepala Dinas'),
                            'disetujui' => 'Disetujui' . ($approverName ? ' oleh: ' . $approverName : ''),
                            'ditolak', 'tidak_disetujui' => 'Ditolak' . (($approverName ?? $item->atasanLangsung?->name) ? ' oleh: ' . ($approverName ?? $item->atasanLangsung?->name) : ''),
                            default => \App\Services\CutiWorkflowService::STATUS_LABELS[$item->status] ?? ucfirst(str_replace('_', ' ', $item->status)),
                        };
                        $pertimbanganLabel = $item->pertimbangan_atasan
                            ? (\App\Services\CutiWorkflowService::PILIHAN_PERTIMBANGAN[$item->pertimbangan_atasan] ?? ucfirst($item->pertimbangan_atasan))
                            : null;
                    @endphp
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span
                            class="px-2.5 py-1 rounded-xl text-[11px] font-extrabold tracking-wide border {{ $statusColor }} inline-flex items-center gap-1.5 max-w-full leading-tight">
                            <i class="fa-solid {{ $statusIcon }} shrink-0"></i>
                            <span class="truncate">{{ $statusBadgeText }}</span>
                        </span>
                        @if ($pertimbanganLabel && $item->atasanLangsung?->name)
                            <span
                                class="px-2.5 py-1 rounded-xl text-[11px] font-bold bg-sky-50 text-sky-800 border border-sky-200 inline-flex items-center gap-1.5 max-w-full leading-tight">
                                <i class="fa-solid fa-clipboard-check text-sky-600 shrink-0"></i>
                                <span class="truncate">Pertimbangan: {{ $item->atasanLangsung->name }} ({{ $pertimbanganLabel }})</span>
                            </span>
                        @endif
                    </div>
                </div>

                <!-- Rentang Tanggal & Durasi -->
                <div
                    class="bg-slate-50/80 rounded-2xl p-3 my-2.5 border border-slate-100/80 flex items-center justify-between text-xs">
                    <div class="flex items-center space-x-2">
                        <i class="fa-regular fa-calendar-days text-sky-600"></i>
                        <span class="font-bold text-slate-700">
                            {{ $item->tanggal_mulai ? $item->tanggal_mulai->format('d/m/Y') : '-' }}
                            @if ($item->tanggal_selesai && $item->tanggal_selesai->ne($item->tanggal_mulai))
                                - {{ $item->tanggal_selesai->format('d/m/Y') }}
                            @endif
                        </span>
                    </div>
                    <span class="px-2 py-0.5 rounded-lg bg-sky-100 text-sky-800 font-extrabold text-xs">
                        {{ $item->jumlah_hari }} Hari Kerja
                    </span>
                </div>

                <!-- Alasan Pengajuan -->
                <div class="text-xs text-slate-600 mb-2 leading-relaxed">
                    <span class="text-slate-400 font-medium">Keterangan:</span> {{ $item->alasan }}
                </div>

                <!-- Info Pegawai Cuti Bersamaan (Khusus Tab Verifikasi Pimpinan) -->
                @php
                    $bentrokList = $cutiBentrokMap[$item->id] ?? collect();
                    $jumlahBentrok = $bentrokList->pluck('user_id')->unique()->count();
                    $bidangPemohonId = $item->user?->bidang_id;
                    $bentrokBidang = $bidangPemohonId
                        ? $bentrokList->filter(fn ($bl): bool => (int) $bl->user?->bidang_id === (int) $bidangPemohonId)->values()
                        : collect();
                    $jumlahBentrokBidang = $bentrokBidang->pluck('user_id')->unique()->count();
                @endphp
                @if ($activeTab === 'verifikasi' && $item->jenisIzin?->kategori === 'cuti')
                    <div x-data="{ open: false, scope: 'bidang' }" @click.stop
                        class="mb-2.5 rounded-2xl p-2.5 border {{ $jumlahBentrok > 0 ? 'bg-amber-50/80 border-amber-200' : 'bg-emerald-50/60 border-emerald-200' }}">
                        <button type="button" @click.stop="open = !open"
                            class="w-full flex items-center justify-between gap-2 text-left cursor-pointer">
                            <span class="flex items-center gap-1.5 text-[11px] font-bold {{ $jumlahBentrok > 0 ? 'text-amber-800' : 'text-emerald-800' }}">
                                <i class="fa-solid {{ $jumlahBentrok > 0 ? 'fa-users-viewfinder text-amber-600' : 'fa-circle-check text-emerald-600' }}"></i>
                                <span>Cuti Bersamaan:</span>
                            </span>

                            <div class="flex items-center gap-1.5 shrink-0">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $jumlahBentrokBidang > 0 ? 'bg-amber-200/80 text-amber-900' : 'bg-emerald-200/70 text-emerald-900' }}">
                                    Bidang: {{ $jumlahBentrokBidang }}
                                </span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $jumlahBentrok > 0 ? 'bg-amber-100 text-amber-900 border border-amber-200' : 'bg-emerald-100 text-emerald-900 border border-emerald-200' }}">
                                    Semua: {{ $jumlahBentrok }}
                                </span>
                                @if ($bentrokList->isNotEmpty())
                                    <i class="fa-solid text-[10px] text-amber-700 transition-transform"
                                        :class="open ? 'fa-chevron-up' : 'fa-chevron-down'"></i>
                                @endif
                            </div>
                        </button>

                        @if ($bentrokList->isNotEmpty())
                            <div x-show="open" x-cloak class="mt-2 pt-2 border-t border-amber-200/70 space-y-2">
                                <div class="inline-flex items-center gap-1 p-0.5 rounded-xl bg-white/80 border border-amber-200/70 text-[10px] font-extrabold">
                                    <button type="button" @click.stop="scope = 'bidang'"
                                        :class="scope === 'bidang' ? 'bg-amber-500 text-white shadow-xs' : 'text-amber-800 hover:bg-amber-100/70'"
                                        class="px-2 py-0.5 rounded-lg transition cursor-pointer">
                                        Bidang ({{ $jumlahBentrokBidang }})
                                    </button>
                                    <button type="button" @click.stop="scope = 'semua'"
                                        :class="scope === 'semua' ? 'bg-amber-500 text-white shadow-xs' : 'text-amber-800 hover:bg-amber-100/70'"
                                        class="px-2 py-0.5 rounded-lg transition cursor-pointer">
                                        Semua ({{ $jumlahBentrok }})
                                    </button>
                                </div>

                                <div x-show="scope === 'bidang'" class="space-y-1 max-h-28 overflow-y-auto">
                                    @forelse ($bentrokBidang as $bl)
                                        <div class="flex items-center justify-between gap-2 text-[11px] bg-white/80 rounded-lg px-2 py-1 text-amber-950">
                                            <div class="min-w-0">
                                                <span class="font-bold truncate block">{{ $bl->user?->name ?? '-' }}</span>
                                                <span class="text-[10px] text-amber-700">
                                                    {{ $bl->tanggal_mulai?->format('d/m/Y') }}@if ($bl->tanggal_selesai && $bl->tanggal_selesai->ne($bl->tanggal_mulai)) - {{ $bl->tanggal_selesai->format('d/m/Y') }}@endif
                                                    @if ($bl->user?->bidang?->nama) • {{ $bl->user->bidang->nama }}@endif
                                                </span>
                                            </div>
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold shrink-0 {{ $bl->status === 'disetujui' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                                {{ $bl->status === 'disetujui' ? 'Disetujui' : 'Proses' }}
                                            </span>
                                        </div>
                                    @empty
                                        <p class="text-[11px] text-amber-700 px-1 py-0.5">Tidak ada pegawai di bidang ini yang cuti di tanggal tersebut.</p>
                                    @endforelse
                                </div>

                                <div x-show="scope === 'semua'" x-cloak class="space-y-1 max-h-28 overflow-y-auto">
                                    @foreach ($bentrokList as $bl)
                                        <div class="flex items-center justify-between gap-2 text-[11px] bg-white/80 rounded-lg px-2 py-1 text-amber-950">
                                            <div class="min-w-0">
                                                <span class="font-bold truncate block">{{ $bl->user?->name ?? '-' }}</span>
                                                <span class="text-[10px] text-amber-700">
                                                    {{ $bl->tanggal_mulai?->format('d/m/Y') }}@if ($bl->tanggal_selesai && $bl->tanggal_selesai->ne($bl->tanggal_mulai)) - {{ $bl->tanggal_selesai->format('d/m/Y') }}@endif
                                                    @if ($bl->user?->bidang?->nama) • {{ $bl->user->bidang->nama }}@endif
                                                </span>
                                            </div>
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold shrink-0 {{ $bl->status === 'disetujui' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                                {{ $bl->status === 'disetujui' ? 'Disetujui' : 'Proses' }}
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                @endif

                <!-- Lampiran & Detail Status -->
                <div class="pt-2 border-t border-slate-100 flex items-center justify-between gap-2 text-[13px]">
                    @if (\App\Services\CutiWorkflowService::canPrintSuratCuti($item, auth()->user()))
                        <button type="button"
                            @click.stop="window.dispatchEvent(new CustomEvent('buka-preview-cuti', { detail: { id: {{ $item->id }}, url: '{{ route('pengajuan-izin.cetak-pdf', ['pengajuanIzin' => $item, 'preview' => 1]) }}' } }))"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-rose-50 text-rose-700 border border-rose-200 font-bold hover:bg-rose-100 transition-colors cursor-pointer">
                            <i class="fa-solid fa-file-pdf"></i>
                            <span>{{ $item->status === 'menunggu' ? 'Draft Surat PDF' : 'Lihat Surat PDF' }}</span>
                        </button>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-amber-50 text-amber-700 border border-amber-200 text-xs font-semibold">
                            <i class="fa-solid fa-lock"></i>
                            <span>Belum dapat dicetak</span>
                        </span>
                    @endif
                    <div>
                        @if ($item->lampiran)
                            <a href="{{ asset('storage/' . $item->lampiran) }}" target="_blank"
                                @click.stop
                                class="text-sky-600 hover:text-sky-700 font-bold flex items-center">
                                <i class="fa-solid fa-paperclip mr-1"></i> Bukti Lampiran
                            </a>
                        @else
                            <span class="text-slate-400 font-medium">Tanpa Lampiran</span>
                        @endif
                    </div>

                    <div class="flex items-center space-x-2">
                        @if ($item->catatan_atasan)
                            <div class="text-xs text-amber-700 bg-amber-50 px-2 py-0.5 rounded-lg border border-amber-200/60 max-w-[140px] truncate"
                                title="{{ $item->catatan_atasan }}">
                                <i class="fa-solid fa-comment-dots mr-1"></i>{{ $item->catatan_atasan }}
                            </div>
                        @endif

                        <button type="button" wire:click.stop="bukaDetail({{ $item->id }})"
                            class="text-xs font-bold text-sky-600 hover:text-sky-800 flex items-center gap-0.5">
                            <span>Detail</span>
                            <i class="fa-solid fa-chevron-right text-[8px]"></i>
                        </button>
                    </div>
                </div>

                <!-- Tombol Aksi Verifikasi Pimpinan (Bagian VII / VIII) -->
                @php
                    $isKadisActor = auth()->user()?->hasAnyRole(['pa', 'kepala_dinas']) ?? false;
                    $canPertimbanganCard = $activeTab === 'verifikasi' && auth()->user() && \App\Services\CutiWorkflowService::canProvidePertimbangan(auth()->user(), $item);
                    $canPybmcCard = $activeTab === 'verifikasi' && auth()->user() && \App\Services\CutiWorkflowService::canProvideKeputusanPybmc(auth()->user(), $item);
                    $canApproveBatalCard = $activeTab === 'verifikasi' && auth()->user() && \App\Services\CutiWorkflowService::canApprovePembatalan(auth()->user(), $item);
                @endphp
                @if ($canPertimbanganCard || $canPybmcCard || $canApproveBatalCard)
                    <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-end flex-wrap gap-2">
                        @if ($item->jenisIzin?->kategori === 'cuti')
                            <button type="button"
                                @click.stop="window.dispatchEvent(new CustomEvent('buka-preview-cuti', { detail: { id: {{ $item->id }}, url: '{{ route('pengajuan-izin.cetak-pdf', ['pengajuanIzin' => $item->id, 'preview' => 1]) }}' } }))"
                                class="px-3 py-1.5 rounded-xl bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200 text-xs font-bold flex items-center gap-1 active:scale-95 transition">
                                <i class="fa-solid fa-file-pdf"></i> Preview Surat
                            </button>
                        @endif
                        @if ($canApproveBatalCard)
                            <button type="button" wire:click.stop="prosesPembatalan({{ $item->id }}, false)"
                                wire:confirm="Tolak permohonan pembatalan ini? Cuti tetap berlaku."
                                class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold active:scale-95 transition flex items-center gap-1">
                                <i class="fa-solid fa-xmark"></i> Tolak Batal
                            </button>
                            <button type="button" wire:click.stop="prosesPembatalan({{ $item->id }}, true)"
                                wire:confirm="Setujui pembatalan cuti ini? Saldo cuti & jadwal absensi akan dipulihkan."
                                class="px-4 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-sm active:scale-95 transition flex items-center gap-1">
                                <i class="fa-solid fa-check"></i> Setujui Pembatalan
                            </button>
                        @elseif ($canPybmcCard || ($isKadisActor && $canPertimbanganCard))
                            <button type="button" wire:click.stop="bukaModalAksi({{ $item->id }}, 'tolak')"
                                class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold active:scale-95 transition flex items-center gap-1">
                                <i class="fa-solid fa-xmark"></i> Tolak
                            </button>
                            <button type="button" wire:click.stop="bukaModalAksi({{ $item->id }}, 'pybmc')"
                                class="px-4 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-sm active:scale-95 transition flex items-center gap-1">
                                <i class="fa-solid fa-gavel"></i> Persetujuan
                            </button>
                        @elseif ($canPertimbanganCard)
                            <button type="button" wire:click.stop="bukaModalAksi({{ $item->id }}, 'tolak')"
                                class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold active:scale-95 transition flex items-center gap-1">
                                <i class="fa-solid fa-xmark"></i> Tolak
                            </button>
                            <button type="button" wire:click.stop="bukaModalAksi({{ $item->id }}, 'pertimbangan')"
                                class="px-4 py-1.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-extrabold shadow-sm active:scale-95 transition flex items-center gap-1">
                                <i class="fa-solid fa-clipboard-check"></i> Berikan Pertimbangan
                            </button>
                        @endif
                    </div>
                @endif

                <!-- Tombol & Info Pembatalan Cuti (Pegawai sebelum tanggal mulai, atau Pimpinan kapan saja) -->
                @if ($activeTab === 'saya' && $item->status === 'disetujui')
                    @if (auth()->user() && \App\Services\CutiWorkflowService::canSelfCancelApproved(auth()->user(), $item))
                        <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between gap-2 flex-wrap">
                            <span class="text-[11px] text-slate-500 flex items-center gap-1.5">
                                <i class="fa-solid fa-circle-info text-sky-500"></i>
                                <span>Batal ambil? Bisa dibatalkan langsung sebelum tanggal mulai.</span>
                            </span>
                            <button type="button" wire:click.stop="bukaModalBatal({{ $item->id }})"
                                title="Batalkan langsung tanpa persetujuan sebelum tanggal mulai cuti"
                                class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold flex items-center gap-1.5 transition cursor-pointer shrink-0">
                                <i class="fa-solid fa-ban text-xs"></i> Batalkan Cuti
                            </button>
                        </div>
                    @else
                        <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center gap-1.5 text-[11px] text-slate-400">
                            <i class="fa-solid fa-circle-info text-slate-400"></i>
                            <span>Sudah memasuki/melewati tanggal cuti — pembatalan hanya oleh Kabid, Sekretaris, atau Kepala Dinas.</span>
                        </div>
                    @endif
                @elseif (in_array($activeTab, ['verifikasi', 'semua_pegawai'], true) && auth()->user() && (\App\Services\CutiWorkflowService::canDirectCancelByLeader(auth()->user(), $item) || \App\Services\CutiWorkflowService::canReturnToPegawai(auth()->user(), $item) || \App\Services\CutiWorkflowService::canDeleteByAdmin(auth()->user())))
                    <div class="mt-3 pt-2 border-t border-slate-100 flex items-center justify-end flex-wrap gap-2">
                        @if (\App\Services\CutiWorkflowService::canReturnToPegawai(auth()->user(), $item))
                            <button type="button" wire:click.stop="kembalikanKePegawai({{ $item->id }})"
                                wire:confirm="Kembalikan pengajuan ini ke pegawai untuk diperbaiki?"
                                class="px-3 py-1.5 rounded-xl bg-orange-50 hover:bg-orange-100 text-orange-800 border border-orange-200 text-xs font-bold flex items-center gap-1.5 transition cursor-pointer">
                                <i class="fa-solid fa-reply text-xs"></i> Kembalikan ke Pegawai
                            </button>
                        @endif
                        @if (\App\Services\CutiWorkflowService::canDirectCancelByLeader(auth()->user(), $item))
                            <button type="button" wire:click.stop="bukaModalBatal({{ $item->id }}, true)"
                                class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold flex items-center gap-1.5 transition cursor-pointer">
                                <i class="fa-solid fa-ban text-xs"></i> Batalkan Cuti
                            </button>
                        @endif
                        @if (\App\Services\CutiWorkflowService::canDeleteByAdmin(auth()->user()))
                            <button type="button" wire:click.stop="hapusOlehAdmin({{ $item->id }})"
                                wire:confirm="Hapus permanen data pengajuan cuti/izin ini beserta jadwal absensinya?"
                                class="px-3 py-1.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold flex items-center gap-1.5 transition cursor-pointer">
                                <i class="fa-solid fa-trash text-xs"></i> Hapus
                            </button>
                        @endif
                    </div>
                @endif

                <!-- Tombol Batalkan Pengajuan Saya (Hanya sebelum diputuskan PyBMC) -->
                @if ($activeTab === 'saya' && in_array($item->status, ['draft', 'diajukan', 'menunggu', 'menunggu_pertimbangan_atasan', 'dikembalikan'], true))
                    <div class="mt-3 pt-2 border-t border-slate-100 flex items-center justify-end gap-4">
                        <a href="{{ route('mobile.izin.create', ['edit' => $item->id]) }}"
                            @click.stop
                            class="text-[13px] font-bold text-sky-600 hover:text-sky-800 flex items-center gap-1 transition">
                            <i class="fa-solid fa-pen-to-square text-xs"></i> Edit
                        </a>
                        <button type="button"
                            @click.stop.prevent="$dispatch('sakti-confirm', { message: 'Yakin ingin membatalkan dan menghapus pengajuan izin ini?', wireId: '{{ $this->getId() }}', method: 'batalkanPengajuan', params: [{{ $item->id }}] })"
                            class="text-[13px] font-bold text-rose-600 hover:text-rose-800 flex items-center gap-1 transition">
                            <i class="fa-solid fa-trash-can text-xs"></i> Batalkan Pengajuan
                        </button>
                    </div>
                @endif
            </div>
        @empty
            <div class="bg-white rounded-3xl p-8 border border-slate-100 text-center shadow-md shadow-slate-900/5">
                <div
                    class="w-16 h-16 rounded-full bg-sky-50 text-sky-500 flex items-center justify-center text-2xl mx-auto mb-3 shadow-inner">
                    <i class="fa-solid fa-folder-open"></i>
                </div>
                <h4 class="text-sm font-bold text-slate-800 mb-1">
                    {{ $activeTab === 'verifikasi' ? 'Tidak Ada Pengajuan Bawahan' : 'Belum Ada Pengajuan' }}
                </h4>
                <p class="text-xs text-slate-400 max-w-xs mx-auto mb-4">
                    {{ $activeTab === 'verifikasi' ? 'Seluruh pengajuan izin dan cuti bawahan telah diproses.' : 'Anda belum memiliki riwayat pengajuan izin pada filter ini.' }}
                </p>
                @if ($activeTab === 'saya')
                    <a href="{{ route('mobile.izin.create') }}" wire:navigate
                        class="inline-flex items-center space-x-1.5 px-4 py-2 bg-sky-600 text-white rounded-xl text-xs font-bold shadow-sm hover:bg-sky-700 active:scale-95 transition-all">
                        <i class="fa-solid fa-plus"></i>
                        <span>Buat Pengajuan Baru</span>
                    </a>
                @endif
            </div>
        @endforelse
    </x-mobile.scroll-list>
    </div>

    <!-- MODAL DETAIL LENGKAP PENGAJUAN -->
    @if ($showDetailModal && $selectedPengajuan)
        <div class="fixed inset-0 z-[100] flex items-end sm:items-center justify-center p-3 sm:p-4 bg-slate-950/60 backdrop-blur-xs"
            x-data @keydown.escape.window="$wire.tutupDetail()">
            <div
                class="w-full max-w-[408px] bg-white rounded-3xl p-5 shadow-2xl border border-slate-200/90 max-h-[85vh] overflow-y-auto space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div class="flex items-center space-x-2">
                        <div
                            class="w-9 h-9 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center text-sm">
                            <i class="fa-solid fa-file-lines"></i>
                        </div>
                        <div>
                            <h3 class="font-extrabold text-slate-800 text-sm">Rincian Pengajuan</h3>
                            <p class="text-[13px] text-slate-400 font-medium">ID #{{ $selectedPengajuan->id }} •
                                {{ $selectedPengajuan->created_at->format('d/m/Y H:i') }}</p>
                        </div>
                    </div>
                    <button wire:click="tutupDetail"
                        class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-500 flex items-center justify-center cursor-pointer transition">
                        <i class="fa-solid fa-xmark text-xs"></i>
                    </button>
                </div>

                <!-- Info Pegawai Pemohon -->
                <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100 flex items-center space-x-3">
                    <div
                        class="w-10 h-10 rounded-xl bg-sky-600 text-white font-bold text-xs flex items-center justify-center uppercase">
                        {{ substr($selectedPengajuan->user->name ?? 'P', 0, 2) }}
                    </div>
                    <div>
                        <h4 class="font-extrabold text-slate-800 text-xs">{{ $selectedPengajuan->user->name ?? '-' }}
                        </h4>
                        <p class="text-xs text-slate-500 font-medium">
                            {{ $selectedPengajuan->user->jabatan->nama ?? 'Pegawai' }} • NIP:
                            {{ $selectedPengajuan->user->nip ?? '-' }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3 text-xs">
                    <div class="p-3 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block mb-1">Jenis
                            Permohonan</span>
                        <span
                            class="font-black text-slate-800">{{ $selectedPengajuan->jenisIzin->nama ?? 'Izin' }}</span>
                    </div>

                    <div class="p-3 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block mb-1">Durasi
                            Hari</span>
                        <span class="font-black text-slate-800">{{ $selectedPengajuan->jumlah_hari }} Hari
                            Kerja</span>
                    </div>
                </div>

                <div class="p-3 rounded-2xl bg-slate-50 border border-slate-100 text-xs">
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block mb-1">Rentang
                        Tanggal</span>
                    <span class="font-bold text-slate-800">
                        {{ $selectedPengajuan->tanggal_mulai ? $selectedPengajuan->tanggal_mulai->translatedFormat('l, d F Y') : '-' }}
                        s.d
                        {{ $selectedPengajuan->tanggal_selesai ? $selectedPengajuan->tanggal_selesai->translatedFormat('l, d F Y') : '-' }}
                    </span>
                </div>

                <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100 text-xs">
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block mb-1">Alasan
                        Permohonan</span>
                    <p class="text-slate-700 leading-relaxed">{{ $selectedPengajuan->alasan }}</p>
                </div>

                @if ($selectedPengajuan->lampiran)
                    <div
                        class="p-3.5 rounded-2xl bg-sky-50 border border-sky-100 flex items-center justify-between text-xs">
                        <span class="text-sky-800 font-bold flex items-center gap-1.5">
                            <i class="fa-solid fa-paperclip"></i> Dokumen Bukti Pendukung
                        </span>
                        <a href="{{ asset('storage/' . $selectedPengajuan->lampiran) }}" target="_blank"
                            class="px-3 py-1 rounded-xl bg-sky-600 text-white font-extrabold text-[13px] shadow-md shadow-slate-900/5 hover:bg-sky-700">
                            Buka Berkas
                        </a>
                    </div>
                @endif

                @if ($selectedPengajuan->status !== 'menunggu')
                    <div
                        class="p-3.5 rounded-2xl {{ $selectedPengajuan->status === 'disetujui' ? 'bg-emerald-50 border-emerald-100' : 'bg-rose-50 border-rose-100' }} text-xs">
                        <span
                            class="text-xs font-bold {{ $selectedPengajuan->status === 'disetujui' ? 'text-emerald-700' : 'text-rose-700' }} uppercase tracking-wider block mb-1">
                            Status: {{ ucfirst($selectedPengajuan->status) }}
                        </span>
                        <div class="space-y-1.5 text-xs">
                            <p class="text-slate-700">
                                1. Pemohon: <strong>{{ $selectedPengajuan->user->name ?? '-' }}</strong>
                                ({{ $selectedPengajuan->created_at?->format('d/m/Y H:i') }})
                            </p>
                            @php
                                $atasanDetailId = $selectedPengajuan->atasan_langsung_id ?? $selectedPengajuan->user?->atasan_id;
                                $pybmcInfoDetail = \App\Services\CutiWorkflowService::resolvePybmc();
                                $pybmcDetailId = $selectedPengajuan->pybmc_id ?? $pybmcInfoDetail['user']?->id;
                                $isLegacyApprovedByAtasan = ! $selectedPengajuan->pertimbangan_atasan
                                    && $selectedPengajuan->status === 'disetujui'
                                    && $selectedPengajuan->disetujui_oleh
                                    && (int) $selectedPengajuan->disetujui_oleh === (int) $atasanDetailId;
                                $isLegacyApprovedByPybmc = ! $selectedPengajuan->keputusan_pybmc
                                    && $selectedPengajuan->status === 'disetujui'
                                    && $selectedPengajuan->disetujui_oleh
                                    && ((int) $selectedPengajuan->disetujui_oleh === (int) $pybmcDetailId || ($selectedPengajuan->approver?->hasAnyRole(['pa', 'kepala_dinas']) ?? false));
                            @endphp
                            <p class="text-slate-700">
                                2. Pertimbangan Atasan (Bag. VII):
                                <strong>{{ $selectedPengajuan->atasanLangsung->name ?? ($selectedPengajuan->user->atasan->name ?? '-') }}</strong>
                                @if ($selectedPengajuan->pertimbangan_atasan)
                                    — <span class="font-bold uppercase">{{ \App\Services\CutiWorkflowService::PILIHAN_PERTIMBANGAN[$selectedPengajuan->pertimbangan_atasan] ?? $selectedPengajuan->pertimbangan_atasan }}</span>
                                    ({{ $selectedPengajuan->tanggal_pertimbangan_atasan?->format('d/m/Y H:i') }})
                                    @if ($selectedPengajuan->alasan_pertimbangan_atasan)
                                        <br><span class="italic text-slate-500">"{{ $selectedPengajuan->alasan_pertimbangan_atasan }}"</span>
                                    @endif
                                @elseif ($isLegacyApprovedByAtasan)
                                    — <span class="font-bold uppercase text-emerald-700">Disetujui</span>
                                    @if ($selectedPengajuan->disetujui_at)
                                        ({{ $selectedPengajuan->disetujui_at->format('d/m/Y H:i') }})
                                    @endif
                                @elseif (in_array($selectedPengajuan->status, ['disetujui', 'ditolak', 'tidak_disetujui', 'dibatalkan'], true))
                                    — <span class="text-slate-500">Persetujuan langsung</span>
                                @else
                                    — <span class="text-amber-600">Menunggu</span>
                                @endif
                            </p>
                            <p class="text-slate-700">
                                3. Keputusan PyBMC (Bag. VIII):
                                <strong>{{ $selectedPengajuan->pybmc->name ?? ($isLegacyApprovedByPybmc ? $selectedPengajuan->approver?->name : null) ?? $pybmcInfoDetail['jabatan'] }}</strong>
                                @if ($selectedPengajuan->keputusan_pybmc)
                                    — <span class="font-bold uppercase">{{ \App\Services\CutiWorkflowService::PILIHAN_PERTIMBANGAN[$selectedPengajuan->keputusan_pybmc] ?? $selectedPengajuan->keputusan_pybmc }}</span>
                                    ({{ $selectedPengajuan->tanggal_keputusan_pybmc?->format('d/m/Y H:i') }})
                                    @if ($selectedPengajuan->alasan_keputusan_pybmc)
                                        <br><span class="italic text-slate-500">"{{ $selectedPengajuan->alasan_keputusan_pybmc }}"</span>
                                    @endif
                                @elseif ($isLegacyApprovedByPybmc)
                                    — <span class="font-bold uppercase text-emerald-700">Disetujui</span>
                                    @if ($selectedPengajuan->disetujui_at)
                                        ({{ $selectedPengajuan->disetujui_at->format('d/m/Y H:i') }})
                                    @endif
                                @else
                                    — <span class="text-slate-400">Belum diputuskan PyBMC</span>
                                @endif
                            </p>
                        </div>
                    </div>
                @endif

                @php
                    $canPertimbanganSelected = auth()->user() && \App\Services\CutiWorkflowService::canProvidePertimbangan(auth()->user(), $selectedPengajuan);
                    $canPybmcSelected = auth()->user() && \App\Services\CutiWorkflowService::canProvideKeputusanPybmc(auth()->user(), $selectedPengajuan);
                @endphp

                <div class="pt-2 space-y-2">
                    @if ($canPertimbanganSelected)
                        <button type="button" wire:click="bukaModalAksi({{ $selectedPengajuan->id }}, 'pertimbangan')"
                            class="w-full py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-extrabold text-xs shadow-sm transition flex items-center justify-center gap-1.5">
                            <i class="fa-solid fa-clipboard-check"></i>
                            <span>Berikan Pertimbangan (Bagian VII)</span>
                        </button>
                    @elseif ($canPybmcSelected)
                        <button type="button" wire:click="bukaModalAksi({{ $selectedPengajuan->id }}, 'pybmc')"
                            class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs shadow-sm transition flex items-center justify-center gap-1.5">
                            <i class="fa-solid fa-gavel"></i>
                            <span>Tetapkan Keputusan PyBMC (Bagian VIII)</span>
                        </button>
                    @endif

                    @if (auth()->user() && \App\Services\CutiWorkflowService::canDeleteByAdmin(auth()->user()))
                        <button type="button" wire:click="hapusOlehAdmin({{ $selectedPengajuan->id }})"
                            wire:confirm="Hapus permanen data pengajuan cuti/izin ini beserta jadwal absensinya?"
                            class="w-full py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs transition flex items-center justify-center gap-1.5 cursor-pointer">
                            <i class="fa-solid fa-trash"></i>
                            <span>Hapus Pengajuan</span>
                        </button>
                    @endif

                    <button type="button" wire:click="tutupDetail"
                        class="w-full py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition">
                        Tutup Rincian
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- MODAL AJUKAN PEMBATALAN CUTI / IZIN DISETUJUI -->
    @if ($batalTargetId)
        <div class="fixed inset-0 z-[110] flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs" x-data
            @keydown.escape.window="$wire.tutupModalBatal()">
            <div class="w-full max-w-sm bg-white rounded-3xl p-5 shadow-2xl border border-slate-200/90 space-y-4">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center text-lg shrink-0">
                        <i class="fa-solid fa-ban"></i>
                    </div>
                    <div>
                        <h3 class="font-extrabold text-slate-800 text-sm">
                            {{ $isDirectLeaderCancel ? 'Batalkan Cuti Pegawai' : 'Batalkan Cuti' }}
                        </h3>
                        <p class="text-[12px] text-slate-500">
                            {{ $isDirectLeaderCancel
                                ? 'Pembatalan langsung oleh Kabid / Sekretaris / Kepala Dinas akan memulihkan saldo cuti & jadwal absensi pegawai.'
                                : 'Cuti akan langsung dibatalkan (sebelum tanggal mulai) dan saldo cuti serta jadwal absensi Anda otomatis dipulihkan.' }}
                        </p>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1.5">Alasan Pembatalan <span class="text-rose-500">*</span></label>
                    <textarea wire:model="alasanBatal" rows="3" placeholder="Contoh: Tugas dinas mendadak / batal berangkat..."
                        class="w-full p-3 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:ring-2 focus:ring-rose-500/30"></textarea>
                    @error('alasanBatal') <span class="text-xs font-semibold text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                </div>
                <div class="grid grid-cols-2 gap-2 pt-1">
                    <button type="button" wire:click="tutupModalBatal"
                        class="py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition cursor-pointer">
                        Tutup
                    </button>
                    <button type="button" wire:click="ajukanPembatalanCuti"
                        class="py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-extrabold text-xs shadow-md transition cursor-pointer">
                        Batalkan Cuti
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- MODAL PERTIMBANGAN ATASAN / KEPUTUSAN PyBMC -->
    @if ($showKonfirmasiModal)
        <div class="fixed inset-0 z-[110] flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs" x-data
            @keydown.escape.window="$wire.tutupModalAksi()">
            <div class="w-full max-w-sm bg-white rounded-3xl shadow-2xl border border-slate-200/90 max-h-[88dvh] flex flex-col overflow-hidden">
                <div class="px-5 pt-5 pb-3.5 border-b border-slate-100 flex items-center space-x-3 shrink-0">
                    <div
                        class="w-10 h-10 rounded-2xl {{ $tipeAksi === 'tolak' ? 'bg-rose-100 text-rose-600' : ($tipeAksi === 'pybmc' ? 'bg-emerald-100 text-emerald-600' : 'bg-amber-100 text-amber-600') }} flex items-center justify-center text-lg shrink-0">
                        <i class="fa-solid {{ $tipeAksi === 'tolak' ? 'fa-ban' : ($tipeAksi === 'pybmc' ? 'fa-gavel' : 'fa-clipboard-check') }}"></i>
                    </div>
                    <div class="min-w-0">
                        <h3 class="font-extrabold text-slate-800 text-sm">
                            {{ $tipeAksi === 'tolak' ? 'Tolak Pengajuan' : ($tipeAksi === 'pybmc' ? 'Persetujuan Kepala Dinas' : 'Pertimbangan Atasan') }}
                        </h3>
                        <p class="text-[12px] text-slate-500 leading-snug">
                            {{ $tipeAksi === 'tolak' ? 'Tuliskan alasan penolakan yang jelas untuk pegawai.' : ($tipeAksi === 'pybmc' ? 'Keputusan final menentukan status & pengurangan saldo cuti.' : 'Pertimbangan diteruskan ke pimpinan untuk keputusan final.') }}
                        </p>
                    </div>
                </div>

                <div class="px-5 py-4 overflow-y-auto space-y-3.5 flex-1 min-h-0">
                    @if (auth()->user()?->hasAnyRole(['super_admin', 'superadmin']))
                        <div class="p-3 rounded-2xl bg-amber-50 border border-amber-300 text-amber-900 text-xs flex items-start gap-2">
                            <i class="fa-solid fa-triangle-exclamation text-amber-600 mt-0.5 shrink-0"></i>
                            <div class="leading-snug">
                                <p class="font-extrabold">Peringatan: Anda login sebagai Superadmin</p>
                                <p class="text-[11px] text-amber-800 mt-0.5">Gunakan akun <strong>Kepala Bidang / Kepala Dinas</strong> lewat Pindah Akun saat memberikan pertimbangan atau persetujuan resmi.</p>
                            </div>
                        </div>
                    @endif

                    @if ($aksiBentrokList->isNotEmpty())
                        @php
                            $bentrokTotal = $aksiBentrokList->pluck('user_id')->unique()->count();
                            $bentrokDisetujui = $aksiBentrokList->where('status', 'disetujui')->pluck('user_id')->unique()->count();
                            $bentrokProses = max(0, $bentrokTotal - $bentrokDisetujui);
                        @endphp
                        <div x-data="{ openBentrok: false }" class="rounded-2xl bg-amber-50 border border-amber-200 overflow-hidden">
                            <button type="button" @click="openBentrok = !openBentrok"
                                class="w-full px-3 py-2.5 flex items-center justify-between gap-2 text-left cursor-pointer hover:bg-amber-100/50 transition">
                                <div class="min-w-0">
                                    <p class="text-xs font-extrabold text-amber-900">Pegawai Lain Cuti Bersamaan</p>
                                    <p class="text-[11px] text-amber-800 mt-0.5">
                                        {{ $bentrokDisetujui }} Disetujui &bull; {{ $bentrokProses }} Proses
                                    </p>
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <span class="px-2 py-0.5 rounded-full bg-amber-200 text-amber-950 text-[11px] font-extrabold">
                                        {{ $bentrokTotal }} Pegawai
                                    </span>
                                    <i class="fa-solid fa-chevron-down text-[11px] text-amber-800 transition-transform duration-200"
                                        :class="{ 'rotate-180': openBentrok }"></i>
                                </div>
                            </button>
                            <div x-show="openBentrok" x-cloak class="px-3 pb-3 pt-1 border-t border-amber-200/70">
                                <div class="max-h-36 overflow-y-auto space-y-1 pr-0.5">
                                    @foreach ($aksiBentrokList as $ab)
                                        <div class="flex items-center justify-between gap-2 text-[11px] bg-white rounded-lg px-2 py-1.5 text-slate-800">
                                            <div class="min-w-0">
                                                <p class="font-bold truncate">{{ $ab->user?->name ?? '-' }}</p>
                                                <p class="text-[10px] text-slate-500">
                                                    {{ $ab->tanggal_mulai?->format('d/m/Y') }}@if ($ab->tanggal_selesai && $ab->tanggal_selesai->ne($ab->tanggal_mulai)) - {{ $ab->tanggal_selesai->format('d/m/Y') }}@endif
                                                    @if ($ab->user?->bidang?->nama) • {{ $ab->user->bidang->nama }}@endif
                                                </p>
                                            </div>
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold shrink-0 {{ $ab->status === 'disetujui' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                                {{ $ab->status === 'disetujui' ? 'Disetujui' : 'Proses' }}
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif

                    @if ($tipeAksi !== 'tolak')
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1.5">Pilihan</label>
                            <select wire:model.live="pilihanBkn" class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800">
                                @foreach (\App\Services\CutiWorkflowService::PILIHAN_PERTIMBANGAN as $kVal => $kLbl)
                                    <option value="{{ $kVal }}">{{ $kLbl }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1.5">
                            Alasan / Catatan {{ ($tipeAksi === 'tolak' || $pilihanBkn !== 'disetujui') ? '(Wajib diisi)' : '(Opsional)' }}
                        </label>
                        @if ($tipeAksi === 'tolak' || $pilihanBkn !== 'disetujui')
                            <div class="flex flex-wrap gap-1.5 mb-2">
                                @foreach ([
                                    'Tanggal cuti banyak pegawai yang mengambil',
                                    'Beban kerja / agenda dinas sedang padat',
                                    'Jadwal cuti perlu disesuaikan ulang',
                                ] as $presetAlasan)
                                    <button type="button" wire:click="$set('catatanAksi', '{{ $presetAlasan }}')"
                                        class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-[11px] font-semibold cursor-pointer text-left">
                                        {{ $presetAlasan }}
                                    </button>
                                @endforeach
                            </div>
                        @endif
                        <textarea wire:model="catatanAksi" rows="3" placeholder="Tuliskan alasan atau pertimbangan dinas..."
                            class="w-full p-3 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:ring-2 focus:ring-sky-500/30"></textarea>
                        @error('catatanAksi') <span class="text-xs font-semibold text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="px-5 py-3.5 border-t border-slate-100 bg-white grid grid-cols-2 gap-2 shrink-0">
                    <button type="button" wire:click="tutupModalAksi"
                        class="py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition cursor-pointer">
                        Batal
                    </button>
                    <button type="button" wire:click="eksekusiAksi"
                        class="py-2.5 rounded-xl {{ $tipeAksi === 'tolak' ? 'bg-rose-600 hover:bg-rose-700' : ($tipeAksi === 'pybmc' ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-amber-600 hover:bg-amber-700') }} text-white font-extrabold text-xs shadow-md transition cursor-pointer">
                        {{ $tipeAksi === 'tolak' ? 'Tolak Pengajuan' : 'Simpan' }}
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal Preview Surat Cuti (Mobile) -->
    <div x-data="{ open: false, previewId: null, previewUrl: '' }"
         @buka-preview-cuti.window="open = true; previewId = $event.detail.id; previewUrl = $event.detail.url"
         x-show="open"
         x-cloak
         class="fixed inset-0 z-50 bg-slate-900/70 backdrop-blur-xs flex items-center justify-center p-3">
        <div class="bg-white rounded-2xl w-full max-w-lg h-[85vh] flex flex-col overflow-hidden shadow-2xl">
            <div class="px-4 py-3 border-b border-slate-200 flex items-center justify-between gap-2">
                <h3 class="text-sm font-extrabold text-slate-800">Preview Surat Cuti</h3>
                <div class="flex items-center gap-1.5">
                    <button type="button" @click="$refs.cutiFrame?.contentWindow?.print()"
                        class="px-2.5 py-1.5 rounded-lg bg-sky-50 text-sky-700 border border-sky-200 text-xs font-bold hover:bg-sky-100 cursor-pointer">
                        <i class="fa-solid fa-print mr-1"></i>Print
                    </button>
                    <a :href="previewUrl.replace('preview=1', 'download=1')" target="_blank"
                        class="px-2.5 py-1.5 rounded-lg bg-rose-600 text-white text-xs font-bold hover:bg-rose-700">
                        <i class="fa-solid fa-file-pdf mr-1"></i>Simpan PDF
                    </a>
                    <button type="button" @click="open = false" class="w-7 h-7 rounded-full bg-slate-100 text-slate-500 hover:text-slate-700 flex items-center justify-center text-sm cursor-pointer">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
            </div>
            <div class="flex-1 bg-slate-100">
                <iframe x-ref="cutiFrame" :src="previewUrl" class="w-full h-full border-0 bg-white"></iframe>
            </div>
            <div class="px-4 py-3 border-t border-slate-200 flex items-center justify-end gap-2 bg-white">
                <button type="button" @click="open = false; $wire.bukaModalAksi(previewId, 'tolak')"
                    class="px-3.5 py-2 rounded-xl bg-rose-50 text-rose-700 border border-rose-200 text-xs font-bold flex items-center gap-1">
                    <i class="fa-solid fa-xmark"></i> Tolak
                </button>
                <button type="button" @click="open = false; $wire.bukaModalAksi(previewId, 'setujui')"
                    class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-extrabold flex items-center gap-1">
                    <i class="fa-solid fa-check"></i> Setujui
                </button>
            </div>
        </div>
    </div>
</div>
