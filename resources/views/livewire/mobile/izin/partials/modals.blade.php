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

                @if ($selectedPengajuan->catatan_atasan)
                    <div class="p-3.5 rounded-2xl bg-orange-50 border border-orange-200 text-xs">
                        <span class="text-xs font-bold text-orange-700 uppercase tracking-wider block mb-1">
                            Catatan / Pesan Pimpinan
                        </span>
                        <p class="text-orange-900 leading-relaxed font-medium">{{ $selectedPengajuan->catatan_atasan }}</p>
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
                                2. Pertimbangan Atasan:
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
                                3. Persetujuan Kepala Dinas:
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
                                    — <span class="text-slate-400">Belum diputuskan Kepala Dinas</span>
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
                            <span>Berikan Pertimbangan</span>
                        </button>
                    @elseif ($canPybmcSelected)
                        <button type="button" wire:click="bukaModalAksi({{ $selectedPengajuan->id }}, 'pybmc')"
                            class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs shadow-sm transition flex items-center justify-center gap-1.5">
                            <i class="fa-solid fa-gavel"></i>
                            <span>Persetujuan Kepala Dinas</span>
                        </button>
                    @endif

                    @if (auth()->user() && \App\Services\CutiWorkflowService::canReturnToPegawai(auth()->user(), $selectedPengajuan))
                        <button type="button" wire:click="bukaModalAksi({{ $selectedPengajuan->id }}, 'kembalikan')"
                            class="w-full py-2.5 rounded-xl bg-orange-50 dark:bg-orange-950/50 hover:bg-orange-100 text-orange-800 dark:text-orange-200 border border-orange-200 dark:border-orange-700/60 font-bold text-xs transition flex items-center justify-center gap-1.5 cursor-pointer">
                            <i class="fa-solid fa-reply"></i>
                            <span>Kembalikan ke Pegawai</span>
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

    <!-- MODAL PERTIMBANGAN ATASAN / PERSETUJUAN KEPALA DINAS -->
    @if ($showKonfirmasiModal)
        <div class="fixed inset-0 z-[110] flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs" x-data
            @keydown.escape.window="$wire.tutupModalAksi()">
            <div class="w-full max-w-sm bg-white rounded-3xl shadow-2xl border border-slate-200/90 max-h-[88dvh] flex flex-col overflow-hidden">
                <div class="px-5 pt-5 pb-3.5 border-b border-slate-100 flex items-center space-x-3 shrink-0">
                    <div
                        class="w-10 h-10 rounded-2xl {{ $tipeAksi === 'tolak' ? 'bg-rose-100 text-rose-600' : ($tipeAksi === 'kembalikan' ? 'bg-orange-100 text-orange-600' : ($tipeAksi === 'pybmc' ? 'bg-emerald-100 text-emerald-600' : 'bg-amber-100 text-amber-600')) }} flex items-center justify-center text-lg shrink-0">
                        <i class="fa-solid {{ $tipeAksi === 'tolak' ? 'fa-ban' : ($tipeAksi === 'kembalikan' ? 'fa-reply' : ($tipeAksi === 'pybmc' ? 'fa-gavel' : 'fa-clipboard-check')) }}"></i>
                    </div>
                    <div class="min-w-0">
                        <h3 class="font-extrabold text-slate-800 text-sm">
                            {{ $tipeAksi === 'tolak' ? 'Tolak Pengajuan' : ($tipeAksi === 'kembalikan' ? 'Kembalikan ke Pegawai' : ($tipeAksi === 'pybmc' ? 'Persetujuan Kepala Dinas' : 'Pertimbangan Atasan')) }}
                        </h3>
                        <p class="text-[12px] text-slate-500 leading-snug">
                            {{ $tipeAksi === 'tolak' ? 'Tuliskan alasan penolakan yang jelas untuk pegawai.' : ($tipeAksi === 'kembalikan' ? 'Tuliskan pesan perbaikan agar pegawai tahu bagian yang harus diperbaiki.' : ($tipeAksi === 'pybmc' ? 'Keputusan final menentukan status & pengurangan saldo cuti.' : 'Pertimbangan diteruskan ke pimpinan untuk keputusan final.')) }}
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

                    @if (! in_array($tipeAksi, ['tolak', 'kembalikan'], true))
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
                            {{ $tipeAksi === 'kembalikan' ? 'Pesan Perbaikan (Wajib diisi)' : 'Alasan / Catatan ' . (($tipeAksi === 'tolak' || $pilihanBkn !== 'disetujui') ? '(Wajib diisi)' : '(Opsional)') }}
                        </label>
                        @if ($tipeAksi === 'kembalikan')
                            <div class="flex flex-wrap gap-1.5 mb-2">
                                @foreach ([
                                    'Tanggal cuti perlu disesuaikan ulang',
                                    'Alasan atau keterangan cuti mohon dilengkapi',
                                    'Lampiran / dokumen pendukung belum lengkap',
                                ] as $presetAlasan)
                                    <button type="button" wire:click="$set('catatanAksi', '{{ $presetAlasan }}')"
                                        class="px-2.5 py-1 rounded-lg bg-orange-50 hover:bg-orange-100 text-orange-700 border border-orange-200 text-[11px] font-semibold cursor-pointer text-left">
                                        {{ $presetAlasan }}
                                    </button>
                                @endforeach
                            </div>
                        @elseif ($tipeAksi === 'tolak' || $pilihanBkn !== 'disetujui')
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
                        class="py-2.5 rounded-xl {{ $tipeAksi === 'tolak' ? 'bg-rose-600 hover:bg-rose-700' : ($tipeAksi === 'kembalikan' ? 'bg-orange-600 hover:bg-orange-700' : ($tipeAksi === 'pybmc' ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-amber-600 hover:bg-amber-700')) }} text-white font-extrabold text-xs shadow-md transition cursor-pointer">
                        {{ $tipeAksi === 'tolak' ? 'Tolak Pengajuan' : ($tipeAksi === 'kembalikan' ? 'Kembalikan ke Pegawai' : 'Simpan') }}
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
