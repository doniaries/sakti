<div class="p-4 sm:p-5 pb-36 overflow-x-clip">
    <!-- Hero Biru Gradient Melengkung -->
    <div class="-mx-4 sm:-mx-5 -mt-4 sm:-mt-5 mb-3 rounded-b-[24px] bg-gradient-to-br from-[#0F172A] via-[#0369A1] to-[#0284C7] px-4 sm:px-5 pt-4 pb-8 text-white shadow-lg shadow-sky-950/20">
        <div>
            <h1 class="text-lg sm:text-xl font-extrabold tracking-tight">Pengajuan Izin Cuti DL</h1>
            <p class="text-[11px] sm:text-xs text-sky-100 font-medium">Layanan Izin, Cuti, Dinas Luar & Persetujuan Pimpinan</p>
        </div>
    </div>

    <!-- Pimpinan Tab Navigation (Mengambang di atas lengkungan) -->
    @if ($isPimpinan)
        <div x-data="{ tab: @entangle('activeTab') }"
            class="relative z-10 -mt-8 flex rounded-2xl bg-white p-1 mb-3 shadow-lg shadow-slate-900/10 ring-1 ring-slate-900/5 border border-slate-200/80">
            @if($izinTabStatus['saya'] ?? true)
                <button type="button" @click="tab = 'saya'; $wire.setTab('saya')"
                    :class="tab === 'saya' ? 'bg-gradient-to-r from-amber-400 to-amber-500 text-slate-950 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                    class="flex-1 py-2 px-2 rounded-xl text-xs font-extrabold whitespace-nowrap transition-all flex items-center justify-center gap-1.5">
                    <i class="fa-solid fa-user text-[11px]"></i>
                    <span>Saya</span>
                </button>
            @endif
            @if($izinTabStatus['verifikasi'] ?? true)
                <button type="button" @click="tab = 'verifikasi'; $wire.setTab('verifikasi')"
                    :class="tab === 'verifikasi' ? 'bg-gradient-to-r from-amber-400 to-amber-500 text-slate-950 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                    class="flex-1 py-2 px-2 rounded-xl text-xs font-extrabold whitespace-nowrap transition-all flex items-center justify-center gap-1.5">
                    <i class="fa-solid fa-clipboard-check text-[11px]"></i>
                    <span>Verifikasi</span>
                    @if ($countMenungguBawahan > 0)
                        <span
                            :class="tab === 'verifikasi' ? 'bg-white text-sky-700' : 'bg-rose-500 text-white animate-pulse'"
                            class="px-1.5 py-0.2 rounded-full text-[10px] font-extrabold">
                            {{ $countMenungguBawahan }}
                        </span>
                    @endif
                </button>
            @endif
            @if($izinTabStatus['semua_pegawai'] ?? true)
                <button type="button" @click="tab = 'semua_pegawai'; $wire.setTab('semua_pegawai')"
                    :class="tab === 'semua_pegawai' ? 'bg-gradient-to-r from-amber-400 to-amber-500 text-slate-950 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                    class="flex-1 py-2 px-2 rounded-xl text-xs font-extrabold whitespace-nowrap transition-all flex items-center justify-center gap-1.5">
                    <i class="fa-solid fa-users text-[11px]"></i>
                    <span>Daftar</span>
                    @if (($countDaftar ?? 0) > 0)
                        <span
                            :class="tab === 'semua_pegawai' ? 'bg-white text-sky-700' : 'bg-sky-100 text-sky-700'"
                            class="px-1.5 py-0.2 rounded-full text-[10px] font-extrabold">
                            {{ $countDaftar }}
                        </span>
                    @endif
                </button>
            @endif
        </div>
    @endif

    <!-- Quick Action Menu (Compact 4-Column Tile Bar, Material 3 style) -->
    @if ($activeTab === 'saya' && ($izinTabStatus['saya'] ?? true))
        @php
            $cntIzin = (int) ($myCategoryCounts['izin'] ?? 0);
            $cntSakit = (int) ($myCategoryCounts['sakit'] ?? 0);
            $cntCuti = (int) ($myCategoryCounts['cuti'] ?? 0);
        @endphp
        <div class="grid grid-cols-4 gap-2 mb-3">
            <a href="{{ route('mobile.izin.create', ['kategori' => 'izin']) }}" wire:navigate
                class="relative bg-white py-2.5 px-1 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col items-center justify-center gap-1 hover:bg-sky-50/70 active:scale-95 transition-all">
                <span class="absolute top-1.5 right-1.5 min-w-[18px] h-[18px] px-1 rounded-full bg-sky-600 text-white text-[10px] font-extrabold inline-flex items-center justify-center">{{ $cntIzin }}</span>
                <span class="w-9 h-9 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center">
                    <i class="fa-solid fa-envelope-open-text text-sm"></i>
                </span>
                <span class="text-[11px] font-bold text-slate-700 leading-tight">Izin</span>
            </a>

            <a href="{{ route('mobile.izin.create', ['kategori' => 'sakit']) }}" wire:navigate
                class="relative bg-white py-2.5 px-1 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col items-center justify-center gap-1 hover:bg-rose-50/70 active:scale-95 transition-all">
                <span class="absolute top-1.5 right-1.5 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-600 text-white text-[10px] font-extrabold inline-flex items-center justify-center">{{ $cntSakit }}</span>
                <span class="w-9 h-9 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                    <i class="fa-solid fa-notes-medical text-sm"></i>
                </span>
                <span class="text-[11px] font-bold text-slate-700 leading-tight">Sakit</span>
            </a>

            <a href="{{ route('mobile.izin.create', ['kategori' => 'cuti']) }}" wire:navigate
                class="relative bg-white py-2.5 px-1 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col items-center justify-center gap-1 hover:bg-amber-50/70 active:scale-95 transition-all">
                <span class="absolute top-1.5 right-1.5 min-w-[18px] h-[18px] px-1 rounded-full bg-amber-600 text-white text-[10px] font-extrabold inline-flex items-center justify-center">{{ $cntCuti }}</span>
                <span class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i class="fa-solid fa-umbrella-beach text-sm"></i>
                </span>
                <span class="text-[11px] font-bold text-slate-700 leading-tight">Cuti</span>
            </a>

            @if (Route::has('mobile.dinas-luar'))
                <a href="{{ route('mobile.dinas-luar') }}" wire:navigate
                    class="relative bg-white py-2.5 px-1 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col items-center justify-center gap-1 hover:bg-indigo-50/70 active:scale-95 transition-all">
                    <span class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                        <i class="fa-solid fa-suitcase-rolling text-sm"></i>
                    </span>
                    <span class="text-[11px] font-bold text-slate-700 leading-tight">Dinas Luar</span>
                </a>
            @endif
        </div>
    @endif

    <!-- Filter Bidang, Nama Pegawai, Jenis Izin / Cuti & Status -->
    @php
        $pegawaiOptions = \App\Models\User::query()
            ->when(filled($bidangFilter), fn ($q) => $q->where('bidang_id', (int) $bidangFilter))
            ->orderBy('name')
            ->get(['id', 'name']);
    @endphp
    <div class="bg-white dark:bg-zinc-900 rounded-2xl border border-slate-200/80 dark:border-zinc-800 p-2.5 sm:p-3 shadow-sm mb-4">
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
            <div class="min-w-0">
                <label for="izin-filter-bidang" class="block text-[10px] font-semibold text-slate-500 dark:text-zinc-400 mb-1">Bidang</label>
                <select id="izin-filter-bidang" wire:model.live="bidangFilter"
                    class="w-full h-9 rounded-lg border border-slate-200 dark:border-zinc-700 bg-slate-50/70 dark:bg-zinc-800/70 px-2.5 text-[11px] font-semibold text-slate-700 dark:text-zinc-100 hover:border-slate-300 focus:bg-white focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition cursor-pointer">
                    <option value="">Semua Bidang</option>
                    @foreach (\App\Models\Bidang::orderBy('nama')->get(['id', 'nama']) as $bd)
                        <option value="{{ $bd->id }}">{{ $bd->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-0">
                <label for="izin-filter-pegawai" class="block text-[10px] font-semibold text-slate-500 dark:text-zinc-400 mb-1">Nama Pegawai</label>
                <select id="izin-filter-pegawai" wire:model.live="pegawaiFilter"
                    class="w-full h-9 rounded-lg border border-slate-200 dark:border-zinc-700 bg-slate-50/70 dark:bg-zinc-800/70 px-2.5 text-[11px] font-semibold text-slate-700 dark:text-zinc-100 hover:border-slate-300 focus:bg-white focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition cursor-pointer">
                    <option value="">Semua Pegawai</option>
                    @foreach ($pegawaiOptions as $pg)
                        <option value="{{ $pg->id }}">{{ $pg->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-0">
                <label for="izin-filter-jenis" class="block text-[10px] font-semibold text-slate-500 dark:text-zinc-400 mb-1">Jenis Izin / Cuti</label>
                <select id="izin-filter-jenis" wire:model.live="jenisFilter"
                    class="w-full h-9 rounded-lg border border-slate-200 dark:border-zinc-700 bg-slate-50/70 dark:bg-zinc-800/70 px-2.5 text-[11px] font-semibold text-slate-700 dark:text-zinc-100 hover:border-slate-300 focus:bg-white focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition cursor-pointer">
                    <option value="">Semua Jenis</option>
                    @foreach (\App\Models\JenisIzin::orderBy('nama')->get(['id', 'nama']) as $ji)
                        <option value="{{ $ji->id }}">{{ $ji->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-0">
                <label for="izin-filter-status" class="block text-[10px] font-semibold text-slate-500 dark:text-zinc-400 mb-1">Status</label>
                <select id="izin-filter-status" wire:model.live="statusFilter"
                    class="w-full h-9 rounded-lg border border-slate-200 dark:border-zinc-700 bg-slate-50/70 dark:bg-zinc-800/70 px-2.5 text-[11px] font-semibold text-slate-700 dark:text-zinc-100 hover:border-slate-300 focus:bg-white focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition cursor-pointer">
                    <option value="semua">Semua Status</option>
                    <option value="menunggu">Menunggu</option>
                    <option value="disetujui">Disetujui</option>
                    <option value="ditangguhkan">Ditangguhkan</option>
                    <option value="ditolak">Ditolak</option>
                </select>
            </div>
        </div>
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
                $authUser = auth()->user();
                $atasanItemId = $item->atasan_langsung_id ?? $item->user?->atasan_id;
                $pybmcInfoItem = \App\Services\CutiWorkflowService::resolvePybmc();
                $pybmcItemId = $item->pybmc_id ?? $pybmcInfoItem['user']?->id;
                $isLegacyAtasan = ! $item->pertimbangan_atasan && $item->status === 'disetujui' && $item->disetujui_oleh && (int) $item->disetujui_oleh === (int) $atasanItemId;
                $isLegacyPybmc = ! $item->keputusan_pybmc && $item->status === 'disetujui' && $item->disetujui_oleh && ((int) $item->disetujui_oleh === (int) $pybmcItemId || ($item->approver?->hasAnyRole(['pa', 'kepala_dinas']) ?? false));
                $itemBentrokPayload = collect($cutiBentrokMap[$item->id] ?? [])->map(fn ($b) => [
                    'name' => $b->user?->name ?? '-',
                    'bidang' => $b->user?->bidang?->nama,
                    'tanggal' => ($b->tanggal_mulai?->format('d/m/Y') ?? '-') . ($b->tanggal_selesai && $b->tanggal_selesai->ne($b->tanggal_mulai) ? ' - ' . $b->tanggal_selesai->format('d/m/Y') : ''),
                    'status' => $b->status === 'disetujui' ? 'Disetujui' : 'Proses',
                    'approved' => $b->status === 'disetujui',
                ])->values()->all();
                $detailPayload = [
                    'id' => $item->id,
                    'created_at' => $item->created_at?->format('d/m/Y H:i') ?? '-',
                    'user_name' => $item->user?->name ?? '-',
                    'user_initials' => strtoupper(substr($item->user?->name ?? 'P', 0, 2)),
                    'jabatan' => $item->user?->jabatan?->nama ?? 'Pegawai',
                    'nip' => $item->user?->nip ?? '-',
                    'jenis' => $item->jenisIzin?->nama ?? 'Izin',
                    'durasi' => $item->jumlah_hari . ' Hari Kerja',
                    'rentang' => ($item->tanggal_mulai ? $item->tanggal_mulai->translatedFormat('l, d F Y') : '-') . ' s.d ' . ($item->tanggal_selesai ? $item->tanggal_selesai->translatedFormat('l, d F Y') : '-'),
                    'alasan' => $item->alasan ?? '-',
                    'lampiran_url' => $item->lampiran ? asset('storage/' . $item->lampiran) : null,
                    'catatan_atasan' => $item->catatan_atasan,
                    'status' => $item->status,
                    'status_label' => ucfirst($item->status),
                    'atasan_nama' => $item->atasanLangsung?->name ?? ($item->user?->atasan?->name ?? '-'),
                    'pertimbangan_label' => $item->pertimbangan_atasan ? (\App\Services\CutiWorkflowService::PILIHAN_PERTIMBANGAN[$item->pertimbangan_atasan] ?? $item->pertimbangan_atasan) : null,
                    'tanggal_pertimbangan' => $item->tanggal_pertimbangan_atasan?->format('d/m/Y H:i'),
                    'alasan_pertimbangan' => $item->alasan_pertimbangan_atasan,
                    'legacy_atasan' => $isLegacyAtasan,
                    'pybmc_nama' => $item->pybmc?->name ?? ($isLegacyPybmc ? $item->approver?->name : null) ?? ($pybmcInfoItem['jabatan'] ?? 'Kepala Dinas'),
                    'keputusan_label' => $item->keputusan_pybmc ? (\App\Services\CutiWorkflowService::PILIHAN_PERTIMBANGAN[$item->keputusan_pybmc] ?? $item->keputusan_pybmc) : null,
                    'tanggal_keputusan' => $item->tanggal_keputusan_pybmc?->format('d/m/Y H:i'),
                    'alasan_keputusan' => $item->alasan_keputusan_pybmc,
                    'legacy_pybmc' => $isLegacyPybmc,
                    'disetujui_at' => $item->disetujui_at?->format('d/m/Y H:i'),
                    'can_pertimbangan' => $authUser && \App\Services\CutiWorkflowService::canProvidePertimbangan($authUser, $item),
                    'can_pybmc' => $authUser && \App\Services\CutiWorkflowService::canProvideKeputusanPybmc($authUser, $item),
                    'can_return' => $authUser && \App\Services\CutiWorkflowService::canReturnToPegawai($authUser, $item),
                    'bentrok' => $itemBentrokPayload,
                ];
            @endphp
            <div @click="$dispatch('izin-detail-open', @js($detailPayload))"
                class="w-full max-w-full min-w-0 bg-white rounded-3xl p-4 border border-slate-100 shadow-md shadow-slate-900/5 hover:border-sky-300 active:scale-[0.99] cursor-pointer transition-all">
                <!-- Header Card: Pegawai -->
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
                        $atasanCache ??= [];
                        $itemUserId = $item->user?->id;
                        $atasanTarget = $item->atasanLangsung;
                        if (! $atasanTarget && $itemUserId) {
                            if (! array_key_exists($itemUserId, $atasanCache)) {
                                $atasanCache[$itemUserId] = \App\Services\CutiWorkflowService::resolveAtasanLangsung($item->user);
                            }
                            $atasanTarget = $atasanCache[$itemUserId];
                        }
                        $bidangAsal = $item->user?->bidang?->nama ?? $atasanTarget?->bidang?->nama;
                        $approverName = $item->approver?->name ?? $item->pybmc?->name;
                        $statusBadgeText = match ($item->status) {
                            'menunggu', 'menunggu_pertimbangan_atasan', 'diajukan' => 'Menunggu Pertimbangan: '
                                . ($atasanTarget?->name ?? 'Atasan Langsung'),
                            'menunggu_keputusan_pybmc', 'menunggu_kadis' => 'Menunggu Persetujuan: '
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
                            class="px-2.5 py-1 rounded-xl text-[11px] font-extrabold tracking-wide border {{ $statusColor }} inline-flex items-center gap-1.5 max-w-full leading-snug">
                            <i class="fa-solid {{ $statusIcon }} shrink-0"></i>
                            <span class="break-words">{{ $statusBadgeText }}</span>
                        </span>
                        @if ($pertimbanganLabel && $item->atasanLangsung?->name)
                            <span
                                class="px-2.5 py-1 rounded-xl text-[11px] font-bold bg-sky-50 text-sky-800 border border-sky-200 inline-flex items-center gap-1.5 max-w-full leading-snug">
                                <i class="fa-solid fa-clipboard-check text-sky-600 shrink-0"></i>
                                <span class="break-words">Pertimbangan: {{ $item->atasanLangsung->name }} ({{ $pertimbanganLabel }})</span>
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

                <!-- Timeline Proses & Isian Pertimbangan (Android-style) -->
                @php
                    $tlAtasanName = $item->atasanLangsung?->name ?? ($atasanTarget?->name ?? 'Atasan Langsung');
                    $tlPybmcName = $item->pybmc?->name
                        ?? ($isLegacyPybmc ? $item->approver?->name : null)
                        ?? (($pybmcInfoItem['user'] ?? null)?->name ?? 'Kepala Dinas');
                    $tlAtasanDone = (bool) ($item->pertimbangan_atasan || $isLegacyAtasan);
                    $tlAtasanIconBg = match ($item->pertimbangan_atasan) {
                        'disetujui' => 'bg-emerald-100 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-400',
                        'tidak_disetujui', 'ditolak' => 'bg-rose-100 text-rose-600 dark:bg-rose-950/60 dark:text-rose-400',
                        'perubahan', 'ditangguhkan' => 'bg-amber-100 text-amber-600 dark:bg-amber-950/60 dark:text-amber-400',
                        default => $isLegacyAtasan
                            ? 'bg-emerald-100 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-400'
                            : 'bg-slate-100 text-slate-400 dark:bg-zinc-800 dark:text-zinc-500',
                    };
                    $tlPybmcDone = (bool) ($item->keputusan_pybmc || $isLegacyPybmc || in_array($item->status, ['disetujui', 'ditolak', 'tidak_disetujui', 'ditangguhkan'], true));
                    $tlPybmcIconBg = match ($item->keputusan_pybmc ?? $item->status) {
                        'disetujui' => 'bg-emerald-100 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-400',
                        'tidak_disetujui', 'ditolak' => 'bg-rose-100 text-rose-600 dark:bg-rose-950/60 dark:text-rose-400',
                        'perubahan', 'ditangguhkan' => 'bg-amber-100 text-amber-600 dark:bg-amber-950/60 dark:text-amber-400',
                        default => 'bg-amber-50 text-amber-500 dark:bg-amber-950/40 dark:text-amber-400',
                    };
                    $tlAtasanNote = $item->alasan_pertimbangan_atasan
                        ?: ($item->status !== 'dikembalikan' ? $item->catatan_atasan : null);
                    $tlPybmcNote = $item->alasan_keputusan_pybmc ?: null;
                @endphp
                <div class="mb-2.5 rounded-2xl bg-slate-50/80 dark:bg-zinc-800/40 border border-slate-100 dark:border-zinc-800 px-3 py-2.5">
                    <div class="relative space-y-2.5 before:content-[''] before:absolute before:left-[11px] before:top-3 before:bottom-3 before:w-[1.5px] before:bg-slate-200 dark:before:bg-zinc-700">
                        <!-- Step 1: Diajukan -->
                        <div class="relative flex items-start gap-2.5">
                            <span class="relative z-10 w-6 h-6 rounded-full bg-sky-100 text-sky-600 dark:bg-sky-950/60 dark:text-sky-400 inline-flex items-center justify-center shrink-0">
                                <span class="material-symbols-rounded text-[14px]">edit_document</span>
                            </span>
                            <div class="min-w-0 flex-1 pt-0.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[11px] font-bold text-slate-700 dark:text-zinc-200">Diajukan</span>
                                    <span class="text-[10px] text-slate-400 shrink-0">{{ $item->created_at?->format('d/m/Y H:i') }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Step 2: Pertimbangan Atasan Langsung -->
                        <div class="relative flex items-start gap-2.5">
                            <span class="relative z-10 w-6 h-6 rounded-full {{ $tlAtasanIconBg }} inline-flex items-center justify-center shrink-0">
                                <span class="material-symbols-rounded text-[14px]">{{ $tlAtasanDone ? 'fact_check' : 'schedule' }}</span>
                            </span>
                            <div class="min-w-0 flex-1 pt-0.5">
                                <div class="flex items-center justify-between gap-2 flex-wrap">
                                    <span class="text-[11px] font-bold text-slate-700 dark:text-zinc-200 break-words">
                                        Pertimbangan: {{ $tlAtasanName }}
                                    </span>
                                    @php
                                        $tlAtasanTime = $item->tanggal_pertimbangan_atasan ?? ($isLegacyAtasan ? $item->disetujui_at : null);
                                    @endphp
                                    @if ($tlAtasanTime)
                                        <span class="text-[10px] text-slate-500 dark:text-zinc-400 font-medium shrink-0">{{ $tlAtasanTime->format('d/m/Y H:i') }}</span>
                                    @else
                                        <span class="text-[10px] text-slate-300 dark:text-zinc-600 shrink-0">-</span>
                                    @endif
                                </div>
                                <p class="text-[10px] font-semibold {{ $tlAtasanDone ? 'text-slate-600 dark:text-zinc-300' : 'text-amber-600 dark:text-amber-400' }}">
                                    {{ $pertimbanganLabel ?? ($isLegacyAtasan ? 'Disetujui' : 'Menunggu pertimbangan') }}
                                </p>
                                @if ($tlAtasanNote)
                                    <p class="mt-0.5 text-[11px] leading-snug text-slate-700 dark:text-zinc-200 bg-white dark:bg-zinc-900 rounded-lg border border-slate-200/70 dark:border-zinc-700 px-2 py-1 break-words">
                                        {{ $tlAtasanNote }}
                                    </p>
                                @endif
                            </div>
                        </div>

                        <!-- Step 3: Keputusan PyBMC / Kadis -->
                        <div class="relative flex items-start gap-2.5">
                            <span class="relative z-10 w-6 h-6 rounded-full {{ $tlPybmcIconBg }} inline-flex items-center justify-center shrink-0">
                                <span class="material-symbols-rounded text-[14px]">{{ $tlPybmcDone ? 'verified' : 'hourglass_top' }}</span>
                            </span>
                            <div class="min-w-0 flex-1 pt-0.5">
                                <div class="flex items-center justify-between gap-2 flex-wrap">
                                    <span class="text-[11px] font-bold text-slate-700 dark:text-zinc-200 break-words">
                                        Keputusan: {{ $tlPybmcName }}
                                    </span>
                                    @php
                                        $tlPybmcTime = $item->tanggal_keputusan_pybmc ?? ($tlPybmcDone ? $item->disetujui_at : null);
                                    @endphp
                                    @if ($tlPybmcTime)
                                        <span class="text-[10px] text-slate-500 dark:text-zinc-400 font-medium shrink-0">{{ $tlPybmcTime->format('d/m/Y H:i') }}</span>
                                    @else
                                        <span class="text-[10px] text-slate-300 dark:text-zinc-600 shrink-0">-</span>
                                    @endif
                                </div>
                                <p class="text-[10px] font-semibold {{ $tlPybmcDone ? 'text-slate-600 dark:text-zinc-300' : 'text-amber-600 dark:text-amber-400' }}">
                                    {{ $item->keputusan_pybmc ? (\App\Services\CutiWorkflowService::PILIHAN_PERTIMBANGAN[$item->keputusan_pybmc] ?? ucfirst($item->keputusan_pybmc)) : ($tlPybmcDone ? ucfirst(str_replace('_', ' ', $item->status)) : 'Menunggu persetujuan') }}
                                </p>
                                @if ($tlPybmcNote)
                                    <p class="mt-0.5 text-[11px] leading-snug text-slate-700 dark:text-zinc-200 bg-white dark:bg-zinc-900 rounded-lg border border-slate-200/70 dark:border-zinc-700 px-2 py-1 break-words">
                                        {{ $tlPybmcNote }}
                                    </p>
                                @endif
                            </div>
                        </div>
                    </div>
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
                        class="mb-2.5 rounded-2xl p-2.5 border {{ $jumlahBentrok > 0 ? 'bg-amber-50/80 dark:bg-amber-950/50 border-amber-200 dark:border-amber-800/70' : 'bg-emerald-50/60 dark:bg-emerald-950/50 border-emerald-200 dark:border-emerald-800/70' }}">
                        <button type="button" @click.stop="open = !open"
                            class="w-full flex items-center justify-between gap-2 text-left cursor-pointer">
                            <span class="flex items-center gap-1.5 text-[11px] font-bold {{ $jumlahBentrok > 0 ? 'text-amber-800 dark:text-amber-200' : 'text-emerald-800 dark:text-emerald-200' }}">
                                <i class="fa-solid {{ $jumlahBentrok > 0 ? 'fa-users-viewfinder text-amber-600 dark:text-amber-400' : 'fa-circle-check text-emerald-600 dark:text-emerald-400' }}"></i>
                                <span>Cuti Bersamaan:</span>
                            </span>

                            <div class="flex items-center gap-1.5 shrink-0">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $jumlahBentrokBidang > 0 ? 'bg-amber-200/80 dark:bg-amber-900/70 text-amber-900 dark:text-amber-100' : 'bg-emerald-200/70 dark:bg-emerald-900/70 text-emerald-900 dark:text-emerald-100' }}">
                                    Bidang: {{ $jumlahBentrokBidang }}
                                </span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $jumlahBentrok > 0 ? 'bg-amber-100 dark:bg-amber-900/60 text-amber-900 dark:text-amber-100 border border-amber-200 dark:border-amber-700' : 'bg-emerald-100 dark:bg-emerald-900/60 text-emerald-900 dark:text-emerald-100 border border-emerald-200 dark:border-emerald-700' }}">
                                    Semua: {{ $jumlahBentrok }}
                                </span>
                                @if ($bentrokList->isNotEmpty())
                                    <i class="fa-solid text-[10px] text-amber-700 dark:text-amber-300 transition-transform"
                                        :class="open ? 'fa-chevron-up' : 'fa-chevron-down'"></i>
                                @endif
                            </div>
                        </button>

                        @if ($bentrokList->isNotEmpty())
                            <div x-show="open" x-cloak class="mt-2 pt-2 border-t border-amber-200/70 dark:border-amber-800/60 space-y-2">
                                <div class="inline-flex items-center gap-1 p-0.5 rounded-xl bg-white/80 dark:bg-zinc-900 border border-amber-200/70 dark:border-amber-800/60 text-[10px] font-extrabold">
                                    <button type="button" @click.stop="scope = 'bidang'"
                                        :class="scope === 'bidang' ? 'bg-amber-500 text-white shadow-xs' : 'text-amber-800 dark:text-amber-200 hover:bg-amber-100/70 dark:hover:bg-amber-900/40'"
                                        class="px-2 py-0.5 rounded-lg transition cursor-pointer">
                                        Bidang ({{ $jumlahBentrokBidang }})
                                    </button>
                                    <button type="button" @click.stop="scope = 'semua'"
                                        :class="scope === 'semua' ? 'bg-amber-500 text-white shadow-xs' : 'text-amber-800 dark:text-amber-200 hover:bg-amber-100/70 dark:hover:bg-amber-900/40'"
                                        class="px-2 py-0.5 rounded-lg transition cursor-pointer">
                                        Semua ({{ $jumlahBentrok }})
                                    </button>
                                </div>

                                <div x-show="scope === 'bidang'" class="space-y-1 max-h-28 overflow-y-auto">
                                    @forelse ($bentrokBidang as $bl)
                                        <div class="flex items-center justify-between gap-2 text-[11px] bg-white/80 dark:bg-zinc-900/90 rounded-lg px-2 py-1 text-amber-950 dark:text-zinc-100">
                                            <div class="min-w-0">
                                                <span class="font-bold truncate block">{{ $bl->user?->name ?? '-' }}</span>
                                                <span class="text-[10px] text-amber-700 dark:text-amber-300">
                                                    {{ $bl->tanggal_mulai?->format('d/m/Y') }}@if ($bl->tanggal_selesai && $bl->tanggal_selesai->ne($bl->tanggal_mulai)) - {{ $bl->tanggal_selesai->format('d/m/Y') }}@endif
                                                    @if ($bl->user?->bidang?->nama) • {{ $bl->user->bidang->nama }}@endif
                                                </span>
                                            </div>
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold shrink-0 {{ $bl->status === 'disetujui' ? 'bg-emerald-100 dark:bg-emerald-900/60 text-emerald-700 dark:text-emerald-200' : 'bg-amber-100 dark:bg-amber-900/60 text-amber-700 dark:text-amber-200' }}">
                                                {{ $bl->status === 'disetujui' ? 'Disetujui' : 'Proses' }}
                                            </span>
                                        </div>
                                    @empty
                                        <p class="text-[11px] text-amber-700 dark:text-amber-300 px-1 py-0.5">Tidak ada pegawai di bidang ini yang cuti di tanggal tersebut.</p>
                                    @endforelse
                                </div>

                                <div x-show="scope === 'semua'" x-cloak class="space-y-1 max-h-28 overflow-y-auto">
                                    @foreach ($bentrokList as $bl)
                                        <div class="flex items-center justify-between gap-2 text-[11px] bg-white/80 dark:bg-zinc-900/90 rounded-lg px-2 py-1 text-amber-950 dark:text-zinc-100">
                                            <div class="min-w-0">
                                                <span class="font-bold truncate block">{{ $bl->user?->name ?? '-' }}</span>
                                                <span class="text-[10px] text-amber-700 dark:text-amber-300">
                                                    {{ $bl->tanggal_mulai?->format('d/m/Y') }}@if ($bl->tanggal_selesai && $bl->tanggal_selesai->ne($bl->tanggal_mulai)) - {{ $bl->tanggal_selesai->format('d/m/Y') }}@endif
                                                    @if ($bl->user?->bidang?->nama) • {{ $bl->user->bidang->nama }}@endif
                                                </span>
                                            </div>
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold shrink-0 {{ $bl->status === 'disetujui' ? 'bg-emerald-100 dark:bg-emerald-900/60 text-emerald-700 dark:text-emerald-200' : 'bg-amber-100 dark:bg-amber-900/60 text-amber-700 dark:text-amber-200' }}">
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
                <div class="pt-2 border-t border-slate-100 dark:border-zinc-800 flex items-center justify-between gap-2 text-[13px]">
                    @if (\App\Services\CutiWorkflowService::canPrintSuratCuti($item, auth()->user()))
                        <button type="button"
                            title="{{ $item->status === 'menunggu' ? 'Draft PDF' : 'Cetak Surat PDF' }}"
                            aria-label="{{ $item->status === 'menunggu' ? 'Draft PDF' : 'Cetak Surat PDF' }}"
                            @click.stop="window.dispatchEvent(new CustomEvent('buka-preview-cuti', { detail: { id: {{ $item->id }}, url: '{{ route('pengajuan-izin.cetak-pdf', ['pengajuanIzin' => $item, 'preview' => 1]) }}' } }))"
                            class="w-9 h-9 rounded-full inline-flex items-center justify-center bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400 active:scale-90 transition cursor-pointer shrink-0">
                            <span class="material-symbols-rounded text-[19px]">print</span>
                        </button>
                    @else
                        <span title="Belum dapat dicetak" class="w-9 h-9 rounded-full inline-flex items-center justify-center bg-slate-100 dark:bg-zinc-800 text-slate-400 shrink-0">
                            <span class="material-symbols-rounded text-[18px]">lock</span>
                        </span>
                    @endif
                    <div class="flex items-center gap-2 min-w-0">
                        @if ($item->lampiran)
                            <a href="{{ asset('storage/' . $item->lampiran) }}" target="_blank"
                                @click.stop title="Lampiran" aria-label="Lampiran"
                                class="w-9 h-9 rounded-full inline-flex items-center justify-center bg-sky-50 dark:bg-sky-900/40 text-sky-600 dark:text-sky-300 active:scale-90 transition shrink-0">
                                <span class="material-symbols-rounded text-[18px]">attach_file</span>
                            </a>
                        @endif
                    </div>

                    <div class="flex items-center gap-1.5">
                        <button type="button" @click.stop="$dispatch('izin-detail-open', @js($detailPayload))"
                            title="Rincian" aria-label="Rincian"
                            class="w-8 h-8 rounded-full inline-flex items-center justify-center text-slate-400 hover:text-sky-600 hover:bg-sky-50 cursor-pointer transition">
                            <span class="material-symbols-rounded text-[20px]">chevron_right</span>
                        </button>
                    </div>
                </div>

                @if ($item->status === 'dikembalikan' && $item->catatan_atasan)
                    <div class="mt-2.5 p-2.5 rounded-xl bg-orange-50 dark:bg-orange-950/40 border border-orange-200 dark:border-orange-800/60 text-xs text-orange-900 dark:text-orange-200 flex items-start gap-2">
                        <i class="fa-solid fa-reply text-orange-600 dark:text-orange-400 mt-0.5 shrink-0"></i>
                        <div class="min-w-0">
                            <span class="font-bold block text-[11px] uppercase tracking-wide text-orange-700 dark:text-orange-300">Pesan Pengembalian</span>
                            <span class="leading-snug break-words">{{ $item->catatan_atasan }}</span>
                        </div>
                    </div>
                @endif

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
                            <button type="button"
                                @click.stop="$dispatch('sakti-confirm', { title: 'Tolak Pembatalan?', message: 'Tolak permohonan pembatalan ini? Cuti tetap berlaku.', wireId: '{{ $this->getId() }}', method: 'prosesPembatalan', params: [{{ $item->id }}, false] })"
                                class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold active:scale-95 transition flex items-center gap-1 cursor-pointer">
                                <i class="fa-solid fa-xmark"></i> Tolak Batal
                            </button>
                            <button type="button"
                                @click.stop="$dispatch('sakti-confirm', { title: 'Setujui Pembatalan?', message: 'Setujui pembatalan cuti ini? Saldo cuti & jadwal absensi akan dipulihkan.', wireId: '{{ $this->getId() }}', method: 'prosesPembatalan', params: [{{ $item->id }}, true] })"
                                class="px-4 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-sm active:scale-95 transition flex items-center gap-1 cursor-pointer">
                                <i class="fa-solid fa-check"></i> Setujui Pembatalan
                            </button>
                        @elseif ($canPybmcCard || ($isKadisActor && $canPertimbanganCard))
                            <button type="button" @click.stop="$dispatch('izin-aksi-open', { id: {{ $item->id }}, tipe: 'tolak', bentrok: @js($itemBentrokPayload) })"
                                class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold active:scale-95 transition flex items-center gap-1 cursor-pointer">
                                <i class="fa-solid fa-xmark"></i> Tolak
                            </button>
                            @if ($item->jenisIzin?->kode === 'cuti_tahunan' && $item->user && ! \App\Services\CutiWorkflowService::isPppk($item->user))
                                <button type="button" @click.stop="$dispatch('izin-aksi-open', { id: {{ $item->id }}, tipe: 'ditangguhkan', bentrok: @js($itemBentrokPayload) })"
                                    class="px-3 py-1.5 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-xs font-bold active:scale-95 transition flex items-center gap-1 cursor-pointer">
                                    <i class="fa-solid fa-pause"></i> Tangguhkan
                                </button>
                            @endif
                            <button type="button" @click.stop="$dispatch('izin-aksi-open', { id: {{ $item->id }}, tipe: 'pybmc', bentrok: @js($itemBentrokPayload) })"
                                class="px-4 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-sm active:scale-95 transition flex items-center gap-1 cursor-pointer">
                                <i class="fa-solid fa-gavel"></i> Persetujuan
                            </button>
                        @elseif ($canPertimbanganCard)
                            <button type="button" @click.stop="$dispatch('izin-aksi-open', { id: {{ $item->id }}, tipe: 'tolak', bentrok: @js($itemBentrokPayload) })"
                                class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold active:scale-95 transition flex items-center gap-1 cursor-pointer">
                                <i class="fa-solid fa-xmark"></i> Tolak
                            </button>
                            <button type="button" @click.stop="$dispatch('izin-aksi-open', { id: {{ $item->id }}, tipe: 'pertimbangan', bentrok: @js($itemBentrokPayload) })"
                                class="px-4 py-1.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-extrabold shadow-sm active:scale-95 transition flex items-center gap-1 cursor-pointer">
                                <i class="fa-solid fa-clipboard-check"></i> Pertimbangan
                            </button>
                        @endif
                    </div>
                @endif

                <!-- Tombol SK Penangguhan & Ubah Keputusan (setelah status diputuskan) -->
                @if (in_array($item->status, ['disetujui', 'ditangguhkan', 'ditolak', 'tidak_disetujui'], true))
                    @php
                        $canEditKeputusan = ((int) $item->pybmc_id === (int) auth()->id())
                            || (auth()->user()?->hasAnyRole(['super_admin', 'superadmin', 'admin']) ?? false);
                    @endphp
                    @if ($item->status === 'ditangguhkan' || $canEditKeputusan)
                        <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-end gap-2 flex-wrap">
                            @if ($item->status === 'ditangguhkan')
                                <a href="{{ route('mobile.izin.sk-penangguhan', $item) }}" target="_blank"
                                    class="px-3 py-1.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-xs font-bold active:scale-95 transition flex items-center gap-1.5">
                                    <i class="fa-solid fa-file-pdf"></i>
                                    <span>SK Penangguhan</span>
                                </a>
                            @endif
                            @if ($canEditKeputusan)
                                <button type="button" @click.stop="$dispatch('izin-aksi-open', { id: {{ $item->id }}, tipe: 'pybmc', bentrok: @js($itemBentrokPayload) })"
                                    class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 text-xs font-bold active:scale-95 transition flex items-center gap-1.5 cursor-pointer">
                                    <i class="fa-solid fa-pen"></i>
                                    <span>Ubah Keputusan</span>
                                </button>
                            @endif
                        </div>
                    @endif
                @endif

                <!-- Tombol & Info Pembatalan Cuti (Pegawai sebelum tanggal mulai, atau Pimpinan kapan saja) -->
                @if ($activeTab === 'saya' && $item->status === 'disetujui')
                    @if (auth()->user() && \App\Services\CutiWorkflowService::canSelfCancelApproved(auth()->user(), $item))
                        <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between gap-2 flex-wrap">
                            <span class="text-[11px] text-slate-500 flex items-center gap-1.5">
                                <i class="fa-solid fa-circle-info text-sky-500"></i>
                                <span>Batal ambil? Bisa dibatalkan langsung sebelum tanggal mulai.</span>
                            </span>
                            <button type="button" @click.stop="$dispatch('izin-batal-open', { id: {{ $item->id }}, direct: false })"
                                title="Batalkan Cuti" aria-label="Batalkan Cuti"
                                class="w-9 h-9 rounded-full inline-flex items-center justify-center bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400 active:scale-90 transition cursor-pointer shrink-0">
                                <span class="material-symbols-rounded text-[19px]">block</span>
                            </button>
                        </div>
                    @else
                        <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center gap-1.5 text-[11px] text-slate-400">
                            <i class="fa-solid fa-circle-info text-slate-400"></i>
                            <span>Sudah memasuki/melewati tanggal cuti — pembatalan hanya oleh Kabid, Sekretaris, atau Kepala Dinas.</span>
                        </div>
                    @endif
                @elseif (in_array($activeTab, ['verifikasi', 'semua_pegawai'], true) && auth()->user() && \App\Services\CutiWorkflowService::canDirectCancelByLeader(auth()->user(), $item))
                    <div class="mt-3 pt-2 border-t border-slate-100 dark:border-zinc-800 flex items-center justify-end flex-wrap gap-2">
                        <button type="button" @click.stop="$dispatch('izin-batal-open', { id: {{ $item->id }}, direct: true })"
                            title="Batalkan Cuti" aria-label="Batalkan Cuti"
                            class="w-9 h-9 rounded-full inline-flex items-center justify-center bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400 active:scale-90 transition cursor-pointer">
                            <span class="material-symbols-rounded text-[19px]">block</span>
                        </button>
                    </div>
                @endif

                <!-- Tombol Batalkan Pengajuan Saya (Hanya sebelum diputuskan PyBMC) -->
                @if ($activeTab === 'saya' && in_array($item->status, ['draft', 'diajukan', 'menunggu', 'menunggu_pertimbangan_atasan', 'dikembalikan'], true))
                    <div class="mt-3 pt-2 border-t border-slate-100 dark:border-zinc-800 flex items-center justify-end gap-2">
                        <a href="{{ route('mobile.izin.create', ['edit' => $item->id]) }}"
                            @click.stop title="Edit Pengajuan" aria-label="Edit Pengajuan"
                            class="w-9 h-9 rounded-full inline-flex items-center justify-center bg-sky-50 dark:bg-sky-500/15 text-sky-600 dark:text-sky-400 active:scale-90 transition">
                            <span class="material-symbols-rounded text-[19px]">edit</span>
                        </a>
                        <button type="button" title="Batalkan & Hapus Pengajuan" aria-label="Batalkan & Hapus Pengajuan"
                            @click.stop.prevent="$dispatch('sakti-confirm', { message: 'Yakin ingin membatalkan dan menghapus pengajuan izin ini?', wireId: '{{ $this->getId() }}', method: 'batalkanPengajuan', params: [{{ $item->id }}] })"
                            class="w-9 h-9 rounded-full inline-flex items-center justify-center bg-rose-50 dark:bg-rose-500/15 text-rose-600 dark:text-rose-400 active:scale-90 transition cursor-pointer">
                            <span class="material-symbols-rounded text-[19px]">delete</span>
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
                        class="hidden"></a>
                @endif
            </div>
        @endforelse
    </x-mobile.scroll-list>
    @if ($pengajuans->hasPages())
        <div class="mt-4">
            {{ $pengajuans->links() }}
        </div>
    @endif
    </div>

    @include('livewire.mobile.izin.partials.modals')
