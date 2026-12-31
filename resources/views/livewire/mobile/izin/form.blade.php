<div class="p-5 pb-28" x-data="{ activeTab: 'pengajuan' }">
    <!-- Header Back Navigation -->
    <div class="flex items-center space-x-3 mb-5">
        <a href="{{ route('mobile.izin.index') }}" wire:navigate
            class="w-10 h-10 rounded-2xl bg-white border border-slate-200/80 shadow-xs flex items-center justify-center text-slate-600 hover:text-slate-800 active:scale-95 transition-all">
            <i class="fa-solid fa-arrow-left text-sm"></i>
        </a>
        <div>
            <h1 class="text-xl font-extrabold text-slate-800 tracking-tight">
                Form Pengajuan {{ ucfirst($kategoriFilter ?: 'Izin') }}
            </h1>
            <p class="text-xs text-slate-500 font-medium">Lengkapi data pengajuan di bawah ini</p>
        </div>
    </div>

    <!-- Tab Switcher (Buat Pengajuan vs Daftar & Surat PDF) -->
    <div class="grid grid-cols-2 gap-1.5 p-1 mb-5 bg-slate-100 rounded-2xl border border-slate-200/70">
        <button type="button" @click="activeTab = 'pengajuan'"
            :class="activeTab === 'pengajuan' ? 'bg-white text-slate-800 shadow-xs' : 'text-slate-500 hover:text-slate-700'"
            class="py-2 px-3 rounded-xl text-xs font-extrabold transition-all flex items-center justify-center gap-1.5">
            <i class="fa-solid fa-pen-to-square"></i>
            <span>Buat Pengajuan</span>
        </button>
        <button type="button" @click="activeTab = 'daftar'"
            :class="activeTab === 'daftar' ? 'bg-white text-slate-800 shadow-xs' : 'text-slate-500 hover:text-slate-700'"
            class="py-2 px-3 rounded-xl text-xs font-extrabold transition-all flex items-center justify-center gap-1.5">
            <i class="fa-solid fa-file-pdf text-rose-500"></i>
            <span>Daftar Pengajuan</span>
            <span
                class="px-1.5 py-0.5 rounded-full text-xs bg-sky-100 text-sky-700">{{ $riwayatPengajuan->count() }}</span>
        </button>
    </div>

    <!-- Daftar Pengajuan Izin, Cuti & Sakit + PDF -->
    <div x-show="activeTab === 'daftar'" x-cloak class="mb-5 space-y-3">
        <div class="flex items-center justify-between px-1">
            <h2 class="text-sm font-extrabold text-slate-800">Daftar Izin, Cuti & Sakit</h2>
            <a href="{{ route('mobile.izin.index') }}" class="text-xs font-bold text-sky-600 hover:underline">Lihat
                Semua</a>
        </div>

        @forelse($riwayatPengajuan as $item)
            @php
                $kat = $item->jenisIzin?->kategori ?? 'izin';
                $katBadge = match ($kat) {
                    'cuti' => 'bg-amber-50 text-amber-700 border-amber-200',
                    'sakit' => 'bg-rose-50 text-rose-700 border-rose-200',
                    default => 'bg-sky-50 text-sky-700 border-sky-200',
                };
                $statusBadge = match ($item->status) {
                    'disetujui' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    'ditolak' => 'bg-rose-50 text-rose-700 border-rose-200',
                    default => 'bg-amber-50 text-amber-700 border-amber-200',
                };
            @endphp
            <div class="bg-white rounded-2xl p-3.5 shadow-sm border border-slate-100 space-y-2.5">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span
                                class="px-2 py-0.5 rounded-md text-xs font-bold uppercase border {{ $katBadge }}">
                                {{ strtoupper($kat) }}
                            </span>
                            <span class="text-xs font-bold text-slate-800">
                                {{ $item->jenisIzin?->nama ?? 'Pengajuan' }}
                            </span>
                        </div>
                        <p class="text-[13px] text-slate-500 mt-1">
                            {{ $item->tanggal_mulai?->format('d/m/Y') ?? '-' }}
                            @if ($item->tanggal_selesai && $item->tanggal_selesai->ne($item->tanggal_mulai))
                                - {{ $item->tanggal_selesai->format('d/m/Y') }}
                            @endif
                            • <span class="font-semibold text-slate-700">{{ $item->jumlah_hari }} Hari</span>
                        </p>
                    </div>
                    <span
                        class="px-2 py-0.5 rounded-full text-xs font-extrabold uppercase border {{ $statusBadge }} shrink-0">
                        {{ ucfirst($item->status) }}
                    </span>
                </div>

                @if ($item->alasan)
                    <p class="text-xs text-slate-600 line-clamp-2">{{ $item->alasan }}</p>
                @endif

                <div class="pt-2 border-t border-slate-100 flex items-center justify-between gap-2 text-[13px]">
                    @if (\App\Services\CutiWorkflowService::canPrintSuratCuti($item, auth()->user()))
                        <a href="{{ route('pengajuan-izin.cetak-pdf', ['pengajuanIzin' => $item, 'preview' => 1]) }}"
                            target="_blank"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-rose-50 text-rose-700 border border-rose-200 font-bold hover:bg-rose-100 transition-colors">
                            <i class="fa-solid fa-file-pdf"></i>
                            <span>{{ $item->status === 'menunggu' ? 'Draft Surat PDF' : 'Lihat Surat PDF' }}</span>
                        </a>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-amber-50 text-amber-700 border border-amber-200 text-xs font-semibold">
                            <i class="fa-solid fa-lock"></i>
                            <span>Cetak tersedia setelah pertimbangan atasan</span>
                        </span>
                    @endif

                    @if ($item->lampiran)
                        <a href="{{ asset('storage/' . $item->lampiran) }}" target="_blank"
                            class="inline-flex items-center gap-1 text-sky-600 font-bold hover:underline">
                            <i class="fa-solid fa-paperclip"></i>
                            <span>Bukti Lampiran</span>
                        </a>
                    @endif
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl p-4 text-center text-xs text-slate-400 border border-slate-100">
                Belum ada riwayat pengajuan pada kategori ini.
            </div>
        @endforelse
    </div>

    <!-- Tab: Form Pengajuan -->
    <div x-show="activeTab === 'pengajuan'">
        <!-- Informasi Kuota Cuti Pegawai (Jika Kategori Cuti) -->
        @if ($kategoriFilter === 'cuti')
            @php
                $tahunAktif = (int) \App\Models\PengaturanAplikasi::getTahunAnggaranAktif();
                $tahunSebelumnya = $tahunAktif - 1;
                $sisaTahunLalu = (int) (auth()->user()?->sisa_cuti_n_1 ?? 0);
                $hakTahunAktif = (int) (auth()->user()?->kuota_cuti ?? 12);
                $totalHakTersedia = $sisaTahunLalu + $hakTahunAktif;
                $sisaTotalAktif = max(0, $totalHakTersedia - (int) $cutiTerpakai);
                $persenTerpakai = $totalHakTersedia > 0 ? min(100, (int) round(((int) $cutiTerpakai / $totalHakTersedia) * 100)) : 0;
                $sisaInt = $sisaTotalAktif;
                $sisaTheme = match (true) {
                    $sisaInt >= 11 => [
                        'box' => 'bg-emerald-50/70 dark:bg-emerald-950/40 border-emerald-200/70 dark:border-emerald-800/50',
                        'label' => 'text-emerald-700 dark:text-emerald-300',
                        'num' => 'text-emerald-700 dark:text-emerald-300',
                        'unit' => 'text-emerald-600/80 dark:text-emerald-400',
                        'bar' => 'bg-emerald-500',
                    ],
                    $sisaInt >= 8 => [
                        'box' => 'bg-sky-50/70 dark:bg-sky-950/40 border-sky-200/70 dark:border-sky-800/50',
                        'label' => 'text-sky-700 dark:text-sky-300',
                        'num' => 'text-sky-700 dark:text-sky-300',
                        'unit' => 'text-sky-600/80 dark:text-sky-400',
                        'bar' => 'bg-sky-500',
                    ],
                    $sisaInt >= 5 => [
                        'box' => 'bg-amber-50/70 dark:bg-amber-950/40 border-amber-200/70 dark:border-amber-800/50',
                        'label' => 'text-amber-700 dark:text-amber-300',
                        'num' => 'text-amber-700 dark:text-amber-300',
                        'unit' => 'text-amber-600/80 dark:text-amber-400',
                        'bar' => 'bg-amber-500',
                    ],
                    default => [
                        'box' => 'bg-rose-50/70 dark:bg-rose-950/40 border-rose-200/70 dark:border-rose-800/50',
                        'label' => 'text-rose-700 dark:text-rose-300',
                        'num' => 'text-rose-700 dark:text-rose-300',
                        'unit' => 'text-rose-600/80 dark:text-rose-400',
                        'bar' => 'bg-rose-500',
                    ],
                };
            @endphp
            <div class="mb-4 bg-white dark:bg-zinc-900 rounded-2xl p-4 border border-slate-200/80 dark:border-zinc-800 shadow-sm">
                <div class="flex items-center justify-between gap-2 mb-3">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="w-8 h-8 rounded-xl bg-sky-50 dark:bg-sky-950/60 text-sky-600 dark:text-sky-400 inline-flex items-center justify-center shrink-0">
                            <span class="material-symbols-rounded text-[18px]">event_available</span>
                        </span>
                        <div class="min-w-0">
                            <h2 class="text-xs font-extrabold text-slate-800 dark:text-zinc-100 leading-tight">Kuota Cuti Pegawai</h2>
                            <p class="text-[11px] text-slate-500 dark:text-zinc-400 font-medium">Tahun {{ $tahunAktif }}</p>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold shrink-0 {{ $sisaTotalAktif > 0 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200/80 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-rose-50 text-rose-700 border border-rose-200/80 dark:bg-rose-950/50 dark:text-rose-300 dark:border-rose-800/60' }}">
                        {{ $sisaTotalAktif > 0 ? 'Tersedia' : 'Habis' }}
                    </span>
                </div>

                <!-- Rincian Sisa Tahun Sebelumnya + Hak Tahun Aktif -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 mb-3">
                    <div class="rounded-xl bg-slate-50 dark:bg-zinc-800/70 border border-slate-100 dark:border-zinc-700/70 px-3 py-2">
                        <span class="text-[10px] font-semibold text-slate-500 dark:text-zinc-400 block">Sisa {{ $tahunSebelumnya }}</span>
                        <div class="flex items-baseline gap-1 mt-0.5">
                            <span class="text-lg font-extrabold text-slate-700 dark:text-zinc-200 leading-none">{{ $sisaTahunLalu }}</span>
                            <span class="text-[10px] font-semibold text-slate-400">hari</span>
                        </div>
                    </div>
                    <div class="rounded-xl bg-slate-50 dark:bg-zinc-800/70 border border-slate-100 dark:border-zinc-700/70 px-3 py-2">
                        <span class="text-[10px] font-semibold text-slate-500 dark:text-zinc-400 block">Hak {{ $tahunAktif }}</span>
                        <div class="flex items-baseline gap-1 mt-0.5">
                            <span class="text-lg font-extrabold text-slate-700 dark:text-zinc-200 leading-none">{{ $hakTahunAktif }}</span>
                            <span class="text-[10px] font-semibold text-slate-400">hari</span>
                        </div>
                    </div>
                    <div class="rounded-xl bg-slate-50 dark:bg-zinc-800/70 border border-slate-100 dark:border-zinc-700/70 px-3 py-2">
                        <span class="text-[10px] font-semibold text-slate-500 dark:text-zinc-400 block">Terpakai</span>
                        <div class="flex items-baseline gap-1 mt-0.5">
                            <span class="text-lg font-extrabold text-slate-800 dark:text-zinc-100 leading-none">{{ $cutiTerpakai }}</span>
                            <span class="text-[10px] font-semibold text-slate-400">hari</span>
                        </div>
                    </div>
                    <div class="rounded-xl border px-3 py-2 {{ $sisaTheme['box'] }}">
                        <span class="text-[10px] font-semibold block {{ $sisaTheme['label'] }}">Sisa Kuota</span>
                        <div class="flex items-baseline gap-1 mt-0.5">
                            <span class="text-lg font-extrabold leading-none {{ $sisaTheme['num'] }}">{{ $sisaTotalAktif }}</span>
                            <span class="text-[10px] font-semibold {{ $sisaTheme['unit'] }}">hari</span>
                        </div>
                    </div>
                </div>

                <div class="space-y-1">
                    <div class="w-full h-1.5 rounded-full bg-slate-100 dark:bg-zinc-800 overflow-hidden">
                        <div class="h-full rounded-full transition-all duration-300 {{ $sisaTheme['bar'] }}"
                            style="width: {{ $persenTerpakai }}%"></div>
                    </div>
                    <div class="flex items-center justify-between text-[10px] font-medium text-slate-400">
                        <span>Penggunaan {{ $persenTerpakai }}%</span>
                        <span>{{ $sisaTahunLalu }} + {{ $hakTahunAktif }} − {{ $cutiTerpakai }} = {{ $sisaTotalAktif }} hari</span>
                    </div>
                </div>

                @if ($sisaTotalAktif <= 0)
                    <div class="mt-3 p-2.5 bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 rounded-xl text-[11px] font-semibold text-rose-700 dark:text-rose-300 flex items-center gap-1.5">
                        <span class="material-symbols-rounded text-[16px] shrink-0">warning</span>
                        <span>Kuota cuti tahunan Anda telah habis untuk tahun ini.</span>
                    </div>
                @elseif($jumlah_hari > $sisaTotalAktif)
                    <div class="mt-3 p-2.5 bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 rounded-xl text-[11px] font-semibold text-amber-800 dark:text-amber-300 flex items-center gap-1.5">
                        <span class="material-symbols-rounded text-[16px] shrink-0">warning</span>
                        <span>Pengajuan ({{ $jumlah_hari }} hari) melebihi sisa kuota ({{ $sisaTotalAktif }} hari).</span>
                    </div>
                @endif
            </div>
        @endif

        <!-- Form Card -->
        <form wire:submit="save" class="bg-white rounded-3xl p-5 border border-slate-100 shadow-xs space-y-4">
            @if ($cutiAktifBelumSelesai)
                <div class="p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
                    <div class="font-extrabold flex items-center gap-1.5">
                        <i class="fa-solid fa-lock text-rose-600"></i>
                        <span>Pengajuan Cuti Baru Belum Dapat Dilakukan</span>
                    </div>
                    <p class="text-[11px] text-rose-700 leading-relaxed">
                        Anda masih memiliki <strong>{{ $cutiAktifBelumSelesai->jenisIzin?->nama ?? 'Cuti' }}</strong>
                        ({{ $cutiAktifBelumSelesai->tanggal_mulai?->format('d/m/Y') }}@if ($cutiAktifBelumSelesai->tanggal_selesai && $cutiAktifBelumSelesai->tanggal_selesai->ne($cutiAktifBelumSelesai->tanggal_mulai)) - {{ $cutiAktifBelumSelesai->tanggal_selesai->format('d/m/Y') }}@endif,
                        status: <strong>{{ \App\Services\CutiWorkflowService::STATUS_LABELS[$cutiAktifBelumSelesai->status] ?? $cutiAktifBelumSelesai->status }}</strong>)
                        yang belum selesai persetujuan atau pelaksanaannya.
                    </p>
                </div>
            @endif

            <!-- Error Banner -->
            @if ($errors->any())
                <div class="p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-xs">
                    <div class="font-bold flex items-center mb-1">
                        <i class="fa-solid fa-circle-exclamation mr-1.5"></i> Mohon lengkapi isian form:
                    </div>
                    <ul class="list-disc list-inside space-y-0.5 text-[13px] text-rose-600">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Jenis Izin / Cuti Select -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">
                    Jenis Permohonan <span class="text-rose-500">*</span>
                </label>
                <x-mobile.select
                    wire:key="jenis-izin-{{ $kategoriFilter }}"
                    wire:model.live="jenis_izin_id"
                    :value="$jenis_izin_id"
                    title="Pilih Jenis Permohonan"
                    emptyLabel="-- Pilih Jenis --"
                    :searchable="false"
                    :options="$jenisIzins->mapWithKeys(fn ($ji) => [(string) $ji->id => $ji->nama . ' (' . ucfirst($ji->kategori) . ($ji->kuota_hari ? ' - Max ' . $ji->kuota_hari . ' Hari' : '') . ')'])->all()"
                    buttonClass="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-medium text-slate-800 bg-slate-50/50 focus:bg-white focus:outline-hidden focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500 transition-all"
                />
                @if ($selectedJenis)
                    <div class="mt-1.5 flex items-center justify-between text-[13px] text-slate-500">
                        <span>
                            <i class="fa-solid fa-circle-info text-sky-500 mr-1"></i>
                            {{ $selectedJenis->keterangan ?: 'Kategori: ' . ucfirst($selectedJenis->kategori) }}
                        </span>
                        @if ($kategoriFilter !== 'cuti' && $selectedJenis->butuh_lampiran)
                            <span class="text-rose-600 font-bold"><i class="fa-solid fa-paperclip mr-0.5"></i> Wajib
                                Bukti</span>
                        @endif
                    </div>
                @endif
            </div>

            <!-- Tanggal Mulai & Tanggal Selesai Grid -->
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Tanggal Mulai <span class="text-rose-500">*</span>
                    </label>
                    <x-mobile.date-picker
                        wire:model.live="tanggal_mulai"
                        buttonClass="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-medium text-slate-800 bg-slate-50/50 focus:bg-white focus:outline-hidden focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500 transition-all"
                    />
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Tanggal Selesai <span class="text-rose-500">*</span>
                    </label>
                    <x-mobile.date-picker
                        wire:model.live="tanggal_selesai"
                        buttonClass="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-medium text-slate-800 bg-slate-50/50 focus:bg-white focus:outline-hidden focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500 transition-all"
                    />
                </div>
            </div>
            <p class="text-[11px] text-amber-700 bg-amber-50 border border-amber-200/70 rounded-xl px-3 py-2 flex items-center gap-1.5">
                <i class="fa-solid fa-circle-info text-amber-500 shrink-0"></i>
                <span>Pengajuan hanya dapat memilih tanggal mulai <strong>besok (H+1)</strong>. Hari ini dan tanggal sebelumnya tidak dapat dipilih.</span>
            </p>

            <!-- Summary Hari Kerja Badge -->
            <div class="bg-sky-50/70 border border-sky-100 rounded-2xl p-3 flex items-center justify-between">
                <div class="flex items-center space-x-2 text-sky-700">
                    <i class="fa-regular fa-calendar-check text-base"></i>
                    <span class="text-xs font-semibold">Total Hari Kerja Diambil</span>
                </div>
                <span class="px-2.5 py-1 rounded-xl bg-sky-600 text-white font-extrabold text-xs shadow-xs">
                    {{ $jumlah_hari }} Hari Kerja
                </span>
            </div>

            <!-- Info Pegawai yang Mengambil Cuti Bersamaan pada Tanggal / Rentang Tanggal Dipilih -->
            @if ($kategoriFilter === 'cuti' || $selectedJenis?->kategori === 'cuti')
                <div class="rounded-2xl p-3.5 border {{ $jumlahPegawaiCutiBersamaan > 0 ? 'bg-amber-50/80 border-amber-200' : 'bg-emerald-50/70 border-emerald-200' }}">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 {{ $jumlahPegawaiCutiBersamaan > 0 ? 'text-amber-800' : 'text-emerald-800' }}">
                            <i class="fa-solid {{ $jumlahPegawaiCutiBersamaan > 0 ? 'fa-users-viewfinder text-amber-600' : 'fa-circle-check text-emerald-600' }} text-sm"></i>
                            <span class="text-xs font-bold">
                                @if ($jumlahPegawaiCutiBersamaan > 0)
                                    Ada {{ $jumlahPegawaiCutiBersamaan }} pegawai lain mengambil cuti di tanggal ini
                                @else
                                    Belum ada pegawai lain yang cuti pada tanggal ini
                                @endif
                            </span>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-extrabold shrink-0 {{ $jumlahPegawaiCutiBersamaan > 0 ? 'bg-amber-200/80 text-amber-900' : 'bg-emerald-200/70 text-emerald-900' }}">
                            {{ $jumlahPegawaiCutiBersamaan }} Pegawai
                        </span>
                    </div>

                    @if ($cutiBersamaan->isNotEmpty())
                        <div class="mt-2.5 pt-2 border-t border-amber-200/70 space-y-1.5 max-h-32 overflow-y-auto">
                            @foreach ($cutiBersamaan as $cb)
                                <div class="flex items-center justify-between gap-2 text-[11px] text-amber-900 bg-white/70 rounded-xl px-2.5 py-1.5">
                                    <div class="min-w-0">
                                        <p class="font-bold truncate">{{ $cb->user?->name ?? '-' }}</p>
                                        <p class="text-[10px] text-amber-700">
                                            {{ $cb->tanggal_mulai?->format('d/m/Y') }}
                                            @if ($cb->tanggal_selesai && $cb->tanggal_selesai->ne($cb->tanggal_mulai))
                                                - {{ $cb->tanggal_selesai->format('d/m/Y') }}
                                            @endif
                                            @if ($cb->user?->bidang?->nama)
                                                • {{ $cb->user->bidang->nama }}
                                            @endif
                                        </p>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold shrink-0 {{ $cb->status === 'disetujui' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                        {{ $cb->status === 'disetujui' ? 'Disetujui' : 'Proses' }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                @if ($kuotaBidangStatus['penuh'] ?? false)
                    <div class="rounded-2xl p-3.5 border border-rose-300 bg-rose-50/90 space-y-2.5">
                        <div class="flex items-start gap-2 text-rose-800">
                            <i class="fa-solid fa-triangle-exclamation text-rose-600 mt-0.5 shrink-0"></i>
                            <div class="text-xs leading-relaxed">
                                <p class="font-extrabold">Kuota Cuti Bersamaan Bidang {{ $kuotaBidangStatus['bidang_nama'] }} Penuh</p>
                                <p class="text-[11px] text-rose-700 mt-0.5">
                                    Pada tanggal <strong>{{ $kuotaBidangStatus['tanggal_penuh'] }}</strong> sudah ada
                                    <strong>{{ $kuotaBidangStatus['jumlah_pada_tanggal'] }}/{{ $kuotaBidangStatus['max'] }} pegawai</strong> yang mengambil cuti.
                                    Silakan pilih tanggal lain, atau centang opsi di bawah jika memiliki alasan mendesak/penting untuk pertimbangan atasan.
                                </p>
                            </div>
                        </div>

                        <label class="flex items-center gap-2 text-xs font-bold text-rose-900 cursor-pointer">
                            <input type="checkbox" wire:model.live="alasanMendesak"
                                class="rounded border-rose-300 text-rose-600 focus:ring-rose-500">
                            <span>Ada Alasan Mendesak / Penting (tetap ajukan untuk pertimbangan atasan)</span>
                        </label>

                        @if ($alasanMendesak ?? false)
                            <div>
                                <textarea wire:model="alasanMendesakDetail" rows="2"
                                    placeholder="Jelaskan alasan mendesak/penting Anda (min. 10 karakter)..."
                                    class="w-full px-3 py-2 rounded-xl border border-rose-200 bg-white text-xs text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-rose-500/20"></textarea>
                                @error('alasanMendesakDetail')
                                    <span class="text-xs text-rose-600 font-semibold mt-1 block">{{ $message }}</span>
                                @enderror
                            </div>
                        @endif
                    </div>
                @endif
            @endif

            <!-- Alasan Pengajuan -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">
                    Alasan / Keperluan <span class="text-rose-500">*</span>
                </label>
                <textarea wire:model="alasan" rows="3" placeholder="Tuliskan keterangan detail alasan permohonan..."
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-medium text-slate-800 bg-slate-50/50 focus:bg-white focus:outline-hidden focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500 transition-all leading-relaxed"></textarea>
                @error('alasan')
                    <span class="text-[13px] text-rose-500">{{ $message }}</span>
                @enderror
            </div>

            <!-- Upload Lampiran / Bukti Dokumen (Hanya untuk Sakit dg Surat Dokter atau Cuti khusus) -->
            @if ($kategoriFilter === 'izin')
                <!-- Izin tidak memerlukan dokumen surat -->
                <div
                    class="p-3 bg-slate-50/80 border border-slate-200/80 rounded-2xl flex items-center space-x-2.5 text-slate-500 text-xs">
                    <i class="fa-solid fa-circle-check text-emerald-500 text-sm shrink-0"></i>
                    <span class="text-[13px] leading-tight">Pengajuan Izin tidak memerlukan lampiran berkas dokumen /
                        surat.</span>
                </div>
            @elseif($kategoriFilter === 'sakit' && !$selectedJenis?->butuh_lampiran)
                <!-- Sakit Tanpa Surat Dokter -->
                <div
                    class="p-3 bg-rose-50/60 border border-rose-200/80 rounded-2xl flex items-center space-x-2.5 text-rose-700 text-xs">
                    <i class="fa-solid fa-notes-medical text-rose-500 text-sm shrink-0"></i>
                    <span class="text-[13px] leading-tight">Kategori Sakit tanpa surat dokter tidak memerlukan berkas
                        surat keterangan dokter.</span>
                </div>
            @elseif($kategoriFilter !== 'cuti' && ($selectedJenis?->butuh_lampiran || $kategoriFilter === 'sakit'))
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Surat Keterangan Dokter / Bukti Pendukung <span class="text-rose-500">* (Wajib)</span>
                    </label>

                    <div
                        class="border-2 border-dashed border-slate-200 rounded-2xl p-4 text-center hover:border-sky-400 transition-all bg-slate-50/30">
                        <input type="file" wire:model="lampiran" id="lampiran" class="hidden"
                            accept=".pdf,.jpg,.jpeg,.png">
                        <label for="lampiran" class="cursor-pointer block">
                            <div
                                class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center mx-auto mb-2 text-base">
                                <i class="fa-solid fa-cloud-arrow-up"></i>
                            </div>
                            <span class="text-xs font-bold text-slate-700 block">Pilih Berkas / Foto Surat
                                Dokter</span>
                            <span class="text-xs text-slate-400 block mt-0.5">Format PDF, JPG, PNG (Maks.
                                2MB)</span>
                        </label>

                        <!-- Loading State Livewire -->
                        <div wire:loading wire:target="lampiran"
                            class="mt-2 text-xs font-bold text-sky-600 flex items-center justify-center space-x-1.5">
                            <i class="fa-solid fa-circle-notch fa-spin"></i>
                            <span>Mengunggah berkas...</span>
                        </div>

                        <!-- Preview File Uploaded -->
                        @if ($lampiran)
                            <div
                                class="mt-3 p-2 bg-emerald-50 border border-emerald-200 rounded-xl flex items-center justify-between text-xs text-emerald-800 font-semibold">
                                <div class="flex items-center space-x-2 truncate">
                                    <i class="fa-solid fa-file-check text-emerald-600"></i>
                                    <span class="truncate">{{ $lampiran->getClientOriginalName() }}</span>
                                </div>
                                <span class="text-xs bg-emerald-100 text-emerald-800 px-2 py-0.5 rounded-md">Siap
                                    Diunggah</span>
                            </div>
                        @endif
                    </div>
                    @error('lampiran')
                        <span class="text-[13px] text-rose-500 mt-1 block">{{ $message }}</span>
                    @enderror
                </div>
            @endif

            @if ($selectedJenis?->kategori === 'cuti')
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Selama Menjalankan Cuti <span class="text-rose-500">*</span></label>
                        <input type="text" wire:model="alamat_cuti" placeholder="Alamat lengkap selama cuti..."
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs">
                        @error('alamat_cuti') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">No. Telepon / HP <span class="text-rose-500">*</span></label>
                        <input type="text" wire:model="telepon_cuti" placeholder="08xxxxxxxxxx"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs">
                        @error('telepon_cuti') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                    </div>
                </div>

                @if (($isPppk ?? false) && ($saldoBkn['masa_kerja_tahun'] ?? 1) < 1 && $selectedJenis?->kode === 'cuti_tahunan')
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Alasan Pengecualian PPPK (&lt; 1 Tahun) <span class="text-rose-500">*</span></label>
                        <select wire:model="alasan_pengecualian_pppk" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs">
                            <option value="">-- Pilih Alasan Pengecualian (BKN 7/2022) --</option>
                            @foreach (\App\Services\CutiWorkflowService::PENGECUALIAN_PPPK_OPTIONS as $k => $lbl)
                                <option value="{{ $k }}">{{ $lbl }}</option>
                            @endforeach
                        </select>
                        @error('alasan_pengecualian_pppk') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                    </div>
                @endif

                @if (($isPppk ?? false) && $selectedJenis?->kode === 'cuti_melahirkan')
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Kelahiran Anak Ke- (PPPK Maks. Anak Ke-3) <span class="text-rose-500">*</span></label>
                        <select wire:model="kelahiran_anak_ke" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs">
                            <option value="1">Anak ke-1</option>
                            <option value="2">Anak ke-2</option>
                            <option value="3">Anak ke-3</option>
                        </select>
                        @error('kelahiran_anak_ke') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                    </div>
                @endif

                <div class="rounded-2xl bg-slate-50 border border-slate-200/80 p-3 text-xs space-y-1">
                    <div class="font-bold text-slate-700">Alur Persetujuan Resmi ({{ ($isPppk ?? false) ? 'PPPK - BKN 7/2022' : 'PNS - BKN 24/2017' }}):</div>
                    <div class="text-slate-600">1. Pertimbangan Atasan Langsung (Bag. VII): <strong>{{ $atasanLangsung?->name ?? 'Belum ditentukan' }}</strong></div>
                    <div class="text-slate-600">2. Keputusan Final PyBMC (Bag. VIII): <strong>{{ $pybmcInfo['user']?->name ?? $pybmcInfo['jabatan'] }}</strong></div>
                </div>
            @endif

            <!-- Submit Button -->
            <div class="pt-2">
                @php
                    $isCutiOverQuota = $kategoriFilter === 'cuti' && ($sisaCuti <= 0 || $jumlah_hari > $sisaCuti);
                @endphp
                <button type="submit" wire:loading.attr="disabled" @if ($isCutiOverQuota) disabled @endif
                    class="w-full py-3 px-4 rounded-2xl bg-gradient-to-r from-sky-600 to-sky-500 hover:from-sky-700 hover:to-sky-600 text-white font-extrabold text-sm shadow-lg shadow-sky-500/25 active:scale-98 transition-all flex items-center justify-center space-x-2 disabled:opacity-50 disabled:cursor-not-allowed disabled:shadow-none">
                    <span wire:loading.remove wire:target="save">
                        <i class="fa-solid fa-paper-plane mr-1.5"></i>
                        {{ $isCutiOverQuota ? 'Melebihi Sisa Kuota Cuti' : 'Kirim Pengajuan' }}
                    </span>
                    <span wire:loading wire:target="save"><i class="fa-solid fa-circle-notch fa-spin mr-1.5"></i>
                        Memproses Pengajuan...</span>
                </button>
            </div>
        </form>
    </div>
</div>
