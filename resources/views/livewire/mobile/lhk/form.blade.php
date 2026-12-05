<div class="p-4 md:p-6 pb-28 max-w-3xl mx-auto space-y-5">
    @php
        $totalMenitLhk = collect($pekerjaans)->sum(fn($p) => (int) ($p['lama_menit'] ?? 0));
        $totalJamLhk = intdiv($totalMenitLhk, 60);
        $sisaMenitLhk = $totalMenitLhk % 60;
        $totalDurasiText =
            $totalMenitLhk > 0
                ? ($totalJamLhk > 0 && $sisaMenitLhk > 0
                    ? "{$totalJamLhk}j {$sisaMenitLhk}m"
                    : ($totalJamLhk > 0
                        ? "{$totalJamLhk} jam"
                        : "{$sisaMenitLhk} mnt"))
                : '0 jam';
    @endphp

    <!-- Header -->
    <div class="flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <a href="{{ route('mobile.lhk.index') }}" wire:navigate
                class="w-10 h-10 rounded-xl bg-white dark:bg-[#132338] border border-slate-200/90 dark:border-slate-700/80 shadow-2xs flex items-center justify-center text-slate-600 dark:text-slate-300 hover:text-sky-600 hover:border-sky-300 transition shrink-0">
                <i class="fa-solid fa-arrow-left text-sm"></i>
            </a>
            <div class="min-w-0">
                <h1 class="text-lg md:text-xl font-extrabold text-slate-900 dark:text-white tracking-tight truncate">
                    {{ $existingLhk ? 'Edit LHK' : 'Buat LHK' }}
                </h1>
                <p class="text-xs text-slate-500 dark:text-slate-400">Laporan Harian Kinerja Pegawai</p>
            </div>
        </div>
        @if ($absenHariIni || $existingLhk)
            <div
                class="shrink-0 inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-sky-50 dark:bg-sky-500/15 border border-sky-200/80 dark:border-sky-500/30 text-sky-700 dark:text-sky-300 text-xs font-bold">
                <i class="fa-regular fa-clock text-[13px]"></i>
                <span>{{ count($pekerjaans) }} kegiatan</span>
                <span class="text-sky-300 dark:text-sky-600">•</span>
                <span class="font-mono">{{ $totalDurasiText }}</span>
            </div>
        @endif
    </div>

    <!-- Informasi Kehadiran -->
    <section
        class="bg-white dark:bg-[#132338]/95 rounded-2xl p-4 md:p-5 shadow-xs border border-slate-200/80 dark:border-slate-700/70 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3">
            <div class="flex items-center gap-2">
                <span
                    class="w-7 h-7 rounded-lg bg-sky-50 dark:bg-sky-500/15 text-sky-600 dark:text-sky-400 flex items-center justify-center text-xs">
                    <i class="fa-regular fa-calendar-check"></i>
                </span>
                <h2 class="text-sm font-bold text-slate-800 dark:text-white">Informasi Kehadiran</h2>
            </div>
            @if ($bisaIsiLhk)
                <span
                    class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 text-xs font-bold border border-emerald-200/70 dark:border-emerald-500/30">
                    <i class="fa-solid fa-circle-check text-[11px]"></i> Siap Diisi
                </span>
            @endif
        </div>

        <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
            <div class="md:col-span-6">
                <label
                    class="block text-[13px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Tanggal
                    LHK</label>
                <x-mobile.date-picker wire:model.live="tanggal"
                    buttonClass="w-full bg-slate-50 dark:bg-[#0F1E33] border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2.5 text-sm font-medium text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-sky-500/30 transition" />
            </div>

            @if ($absenHariIni || $existingLhk)
                <div
                    class="md:col-span-3 rounded-xl bg-amber-50/70 dark:bg-amber-500/10 border border-amber-200/70 dark:border-amber-500/25 px-3 py-2 flex md:flex-col items-center md:items-start justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-amber-700 dark:text-amber-400">Jam
                        Masuk</span>
                    <span class="text-base md:text-lg font-extrabold font-mono text-amber-700 dark:text-amber-300">
                        {{ $absenHariIni?->jam_masuk ?? $existingLhk?->jam_masuk ? substr((string) ($absenHariIni?->jam_masuk ?? $existingLhk?->jam_masuk), 0, 5) : '-' }}
                    </span>
                </div>
                <div
                    class="md:col-span-3 rounded-xl bg-emerald-50/70 dark:bg-emerald-500/10 border border-emerald-200/70 dark:border-emerald-500/25 px-3 py-2 flex md:flex-col items-center md:items-start justify-between">
                    <span
                        class="text-xs font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">Jam
                        Pulang</span>
                    <span class="text-base md:text-lg font-extrabold font-mono text-emerald-700 dark:text-emerald-300">
                        {{ $absenHariIni?->jam_pulang ?? $existingLhk?->jam_pulang ? substr((string) ($absenHariIni?->jam_pulang ?? $existingLhk?->jam_pulang), 0, 5) : 'Belum' }}
                    </span>
                </div>
            @endif
        </div>

        @if (($absenHariIni || $existingLhk) && !$bisaIsiLhk)
            <div
                class="rounded-xl bg-rose-50 dark:bg-rose-500/10 text-rose-700 dark:text-rose-300 p-3 text-xs flex items-center gap-2.5 border border-rose-200 dark:border-rose-500/30 font-semibold">
                <i class="fa-solid fa-triangle-exclamation shrink-0"></i>
                <span>Anda harus melakukan absen masuk (pagi) terlebih dahulu untuk mengisi LHK.</span>
            </div>
        @elseif ($absenHariIni || $existingLhk)
            <div
                class="rounded-xl bg-sky-50/80 dark:bg-sky-500/10 text-sky-800 dark:text-cyan-200 px-3.5 py-2.5 text-[13px] flex items-start gap-2.5 border border-sky-200/80 dark:border-sky-500/30 leading-relaxed">
                <i class="fa-solid fa-circle-info mt-0.5 text-sky-600 dark:text-cyan-400 shrink-0"></i>
                <span>
                    Mulai pukul <strong class="font-mono">{{ $waktuAwalKegiatan }} WIB</strong>.
                    Pilih <strong>Rencana Aksi</strong> lalu <strong>Aktivitas</strong> agar jam terisi otomatis.
                    @if (!($absenHariIni?->jam_pulang ?? $existingLhk?->jam_pulang))
                        Anda sudah dapat mengisi LHK walau belum absen pulang.
                    @endif
                </span>
            </div>
        @endif
    </section>

    @if (!$absenHariIni && !$existingLhk)
        @php
            $randomVector = collect([
                'images/vectors/kantor-1.png',
                'images/vectors/kantor-2.png',
                'images/vectors/perkampungan-adat.png',
            ])->random();
        @endphp
        <section class="rounded-3xl bg-white dark:bg-[#132338]/90 border border-slate-200/80 dark:border-slate-700/60 shadow-sm p-5 sm:p-6 text-center space-y-4">
            <div class="max-w-md mx-auto rounded-2xl {{ $isHariLibur ? 'bg-amber-50/80 dark:bg-amber-500/10 border border-amber-200/80 dark:border-amber-500/30' : 'bg-rose-50/80 dark:bg-rose-500/10 border border-rose-200/80 dark:border-rose-500/30' }} px-4 py-3 text-left flex items-start gap-3">
                <span class="mt-0.5 w-8 h-8 rounded-xl {{ $isHariLibur ? 'bg-amber-100 dark:bg-amber-500/20 text-amber-600 dark:text-amber-300' : 'bg-rose-100 dark:bg-rose-500/20 text-rose-600 dark:text-rose-300' }} flex items-center justify-center shrink-0 text-sm">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </span>
                <div class="space-y-0.5">
                    <h3 class="text-xs sm:text-sm font-extrabold {{ $isHariLibur ? 'text-amber-900 dark:text-amber-200' : 'text-rose-900 dark:text-rose-200' }}">
                        {{ $isHariLibur ? 'Bukan Hari Kerja' : 'Belum Ada Data Absensi Masuk' }}
                    </h3>
                    <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                        @if ($isHariLibur)
                            <strong>{{ $alasanNonKerja }}</strong> — LHK tidak perlu diisi.
                        @else
                            Anda belum melakukan absen masuk pada tanggal
                            <strong>{{ \Carbon\Carbon::parse($tanggal)->translatedFormat('d F Y') }}</strong>.
                            Silakan ambil presensi masuk terlebih dahulu sebelum mengisi LHK.
                        @endif
                    </p>
                </div>
            </div>

            <div class="max-w-[360px] mx-auto">
                <img src="{{ asset($randomVector) }}" alt="Ilustrasi Sijunjung" class="w-full h-auto object-contain mx-auto">
            </div>

            @if (!$isHariLibur)
                <a href="{{ route('mobile.absensi') }}" wire:navigate
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#1B6CA8] hover:bg-[#155685] text-white text-xs font-bold shadow-sm active:scale-95 transition">
                    <i class="fa-solid fa-fingerprint"></i>
                    <span>Ambil Presensi Sekarang</span>
                </a>
            @endif
        </section>
    @endif

    @if ($absenHariIni || $existingLhk)
        <!-- Rincian Pekerjaan -->
        <section class="space-y-4">
            <div class="flex items-center justify-between px-1">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-800 dark:text-white">Rincian Pekerjaan</h2>
                    <p class="text-[13px] text-slate-500 dark:text-slate-400">Isi kegiatan harian sesuai Rencana Aksi
                        atau Umum</p>
                </div>
                @if (collect($pekerjaans)->contains(fn ($p) => filled($p['hasil_pekerjaan'] ?? null) || filled($p['aktivitas_id'] ?? null) || filled($p['rencana_aksi_id'] ?? null)))
                    <button type="button" wire:click="addPekerjaan" wire:loading.attr="disabled" wire:target="addPekerjaan"
                        class="inline-flex items-center gap-1.5 text-xs font-bold text-white bg-sky-600 hover:bg-sky-700 active:scale-95 px-3.5 py-2 rounded-xl shadow-xs transition cursor-pointer">
                        <i class="fa-solid fa-plus text-[13px]" wire:loading.remove wire:target="addPekerjaan"></i>
                        <i class="fa-solid fa-circle-notch fa-spin text-[13px]" wire:loading wire:target="addPekerjaan"></i>
                        <span>Tambah</span>
                    </button>
                @else
                    <button type="button" @click="$dispatch('open-kegiatan-modal', { index: 0 })"
                        class="inline-flex items-center gap-1.5 text-xs font-bold text-white bg-sky-600 hover:bg-sky-700 active:scale-95 px-3.5 py-2 rounded-xl shadow-xs transition cursor-pointer">
                        <i class="fa-solid fa-plus text-[13px]"></i>
                        <span>Tambah</span>
                    </button>
                @endif
            </div>

            @if (empty($pekerjaans))
                <div
                    class="bg-white dark:bg-[#132338]/95 rounded-2xl border border-dashed border-slate-300 dark:border-slate-700 p-8 text-center">
                    <div
                        class="w-12 h-12 mx-auto rounded-2xl bg-sky-50 dark:bg-sky-500/15 text-sky-600 dark:text-cyan-300 flex items-center justify-center text-lg mb-3">
                        <i class="fa-solid fa-clipboard-list"></i>
                    </div>
                    <p class="text-xs font-semibold text-slate-600 dark:text-slate-300">Belum ada kegiatan.</p>
                    <p class="text-[13px] text-slate-400 mt-1">Ketuk tombol <strong>Tambah</strong> untuk mencatat
                        aktivitas.</p>
                </div>
            @else
                <div x-data="{ modalOpen: false, modalIndex: 0 }"
                    @open-kegiatan-modal.window="modalIndex = $event.detail.index; modalOpen = true"
                    @close-kegiatan-modal.window="modalOpen = false">
                    @php
                        $totalMenitTerisi = 0;
                        foreach ($pekerjaans as $pItem) {
                            $jm = trim((string) ($pItem['jam_mulai'] ?? ''));
                            $js = trim((string) ($pItem['jam_selesai'] ?? ''));
                            if ($jm !== '' && $js !== '') {
                                try {
                                    $diff = \Carbon\Carbon::parse($jm)->diffInMinutes(\Carbon\Carbon::parse($js), false);
                                    if ($diff > 0) {
                                        $totalMenitTerisi += $diff;
                                    }
                                } catch (\Throwable) {
                                }
                            }
                        }
                        $totalJamTerisi = round($totalMenitTerisi / 60, 1);
                        $targetJam = 7.5;
                        $kurangJam = max(0, round($targetJam - $totalJamTerisi, 1));
                        $persenJam = min(100, (int) round(($totalJamTerisi / $targetJam) * 100));
                        $sudahCukup = $totalJamTerisi >= $targetJam;
                    @endphp
                    <div class="mb-3 rounded-2xl bg-white dark:bg-[#132338]/95 border border-slate-200/85 dark:border-slate-700/75 p-3.5 shadow-xs space-y-2">
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span class="font-bold text-slate-700 dark:text-slate-200">
                                Total Jam Kerja: <span class="font-extrabold {{ $sudahCukup ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">{{ str_replace('.', ',', (string) $totalJamTerisi) }} / 7,5 jam</span>
                            </span>
                            @if ($sudahCukup)
                                <span class="px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 text-[11px] font-bold">
                                    Terpenuhi
                                </span>
                            @else
                                <span class="px-2 py-0.5 rounded-full bg-amber-50 dark:bg-amber-500/15 text-amber-700 dark:text-amber-300 text-[11px] font-bold">
                                    Kurang {{ str_replace('.', ',', (string) $kurangJam) }} jam
                                </span>
                            @endif
                        </div>
                        <div class="w-full h-2 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                            <div class="h-full rounded-full transition-all duration-300 {{ $sudahCukup ? 'bg-emerald-500' : 'bg-amber-500' }}"
                                style="width: {{ $persenJam }}%"></div>
                        </div>
                    </div>
                    {{-- Compact List of Kegiatan (hanya tampilkan yang sudah diisi) --}}
                    @php
                        $hasAnyFilled = collect($pekerjaans)->contains(fn ($p) => filled($p['hasil_pekerjaan'] ?? null) || filled($p['aktivitas_id'] ?? null) || filled($p['rencana_aksi_id'] ?? null));
                    @endphp
                    <div class="space-y-2.5">
                        @foreach ($pekerjaans as $index => $pekerjaan)
                            @php
                                $isFilled = filled($pekerjaan['hasil_pekerjaan'] ?? null) || filled($pekerjaan['aktivitas_id'] ?? null) || filled($pekerjaan['rencana_aksi_id'] ?? null);
                                if (! $isFilled) {
                                    continue;
                                }
                                $aktItem = ! empty($pekerjaan['aktivitas_id'])
                                    ? collect($aktivitasList)->firstWhere('id', (int) $pekerjaan['aktivitas_id'])
                                    : null;
                                $aktName = $aktItem?->nama_aktivitas;
                                $uraianText = trim((string) ($pekerjaan['hasil_pekerjaan'] ?? ''));
                                $jamMulai = trim((string) ($pekerjaan['jam_mulai'] ?? ''));
                                $jamSelesai = trim((string) ($pekerjaan['jam_selesai'] ?? ''));
                                $jamRange = ($jamMulai !== '' && $jamSelesai !== '') ? "{$jamMulai} - {$jamSelesai}" : trim("{$jamMulai} - {$jamSelesai}", ' -');
                                $durasiLabel = '';
                                if ($jamMulai !== '' && $jamSelesai !== '') {
                                    try {
                                        $diffMnt = \Carbon\Carbon::parse($jamMulai)->diffInMinutes(\Carbon\Carbon::parse($jamSelesai), false);
                                        if ($diffMnt > 0) {
                                            $durasiLabel = str_replace('.', ',', (string) round($diffMnt / 60, 1)) . ' jam';
                                        }
                                    } catch (\Throwable) {
                                    }
                                }
                                $hasBukti = filled($pekerjaan['drive_link'] ?? null) || filled($pekerjaan['bukti_url'] ?? null);
                            @endphp
                            <div wire:key="pekerjaan-list-{{ $index }}"
                                class="bg-white dark:bg-[#132338]/95 rounded-2xl p-3.5 shadow-xs border border-slate-200/85 dark:border-slate-700/75 flex items-center justify-between gap-3">
                                <div @click="modalIndex = {{ $index }}; modalOpen = true"
                                    class="flex items-start gap-3 min-w-0 flex-1 cursor-pointer">
                                    <span
                                        class="inline-flex items-center justify-center w-7 h-7 rounded-xl bg-sky-600 text-white text-xs font-extrabold shrink-0 mt-0.5">
                                        {{ $index + 1 }}
                                    </span>
                                    <div class="min-w-0 flex-1 space-y-0.5 overflow-hidden">
                                        <div class="flex flex-wrap items-center gap-2 min-w-0">
                                            <span class="min-w-0 max-w-full break-words text-xs font-extrabold text-slate-800 dark:text-white" style="overflow-wrap: anywhere;">
                                                {{ $aktName ?: 'Kegiatan ' . ($index + 1) }}
                                            </span>
                                            @if ($jamRange !== '')
                                                <span class="text-[11px] font-semibold text-sky-600 dark:text-cyan-400">
                                                    {{ $jamRange }}{{ $durasiLabel !== '' ? ' (' . $durasiLabel . ')' : '' }}
                                                </span>
                                            @endif
                                            @if ($hasBukti)
                                                <span class="px-1.5 py-0.5 rounded bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 text-[10px] font-bold">
                                                    Evidence: Ada
                                                </span>
                                            @endif
                                        </div>
                                        @if ($uraianText !== '')
                                            <p class="text-[11px] text-slate-500 dark:text-slate-400 line-clamp-2 break-words" style="overflow-wrap: anywhere;">
                                                {{ $uraianText }}
                                            </p>
                                        @endif
                                    </div>
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <button type="button" @click="modalIndex = {{ $index }}; modalOpen = true"
                                        class="px-2.5 py-1.5 rounded-lg text-xs font-semibold text-sky-700 dark:text-cyan-300 bg-sky-50 dark:bg-sky-500/10 hover:bg-sky-100 dark:hover:bg-sky-500/20 transition cursor-pointer">
                                        Edit
                                    </button>
                                    <button type="button" wire:click="removePekerjaan({{ $index }})"
                                        class="p-1.5 rounded-lg text-rose-600 dark:text-rose-400 bg-rose-50 dark:bg-rose-500/10 hover:bg-rose-100 dark:hover:bg-rose-500/20 transition cursor-pointer"
                                        title="Hapus kegiatan">
                                        <i class="fa-solid fa-trash-can text-xs"></i>
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- Modal Form Kegiatan (tidak menutup saat klik luar modal) --}}
                    <div x-show="modalOpen" x-cloak
                        class="fixed inset-0 z-[100] flex items-end sm:items-center justify-center bg-black/50 backdrop-blur-[1px] p-0 sm:p-4">
                        <div class="w-full max-w-lg bg-white dark:bg-[#132338] rounded-t-3xl sm:rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-700 flex flex-col max-h-[85vh] overflow-hidden">
                            <div class="flex items-center justify-between px-4 py-3.5 border-b border-slate-100 dark:border-slate-800 shrink-0">
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-lg bg-sky-600 text-white text-xs font-extrabold"
                                        x-text="modalIndex + 1"></span>
                                    <span class="text-sm font-extrabold text-slate-800 dark:text-white">
                                        Isi Kegiatan <span x-text="modalIndex + 1"></span>
                                    </span>
                                </div>
                                <button type="button" @click="modalOpen = false"
                                    class="px-2.5 py-1 rounded-lg text-xs font-bold text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200 bg-slate-100 dark:bg-slate-800 cursor-pointer">
                                    Tutup
                                </button>
                            </div>

                            <div class="flex-1 min-h-0 overflow-y-auto p-4 space-y-4">
                    @foreach ($pekerjaans as $index => $pekerjaan)
                        <div wire:key="pekerjaan-{{ $index }}" x-show="modalIndex === {{ $index }}"
                            x-data="{ raKategori: 'umum' }" class="space-y-4">

                            <!-- 1. Rencana Aksi (3 Kategori) -->
                            @php
                                $aktCol = collect($aktivitasList);
                                $countUmum = $aktCol->filter(fn($a) => is_null($a->rencana_aksi_id) || mb_strtolower((string) $a->rencanaAksi?->sasaran_sub_kegiatan) === 'umum')->count();
                                $countTambahan = $aktCol->filter(fn($a) => $a->rencanaAksi?->sasaran_sub_kegiatan === 'Tugas Tambahan')->count();
                                $countKegiatan = $aktCol->filter(fn($a) => ! is_null($a->rencana_aksi_id) && mb_strtolower((string) $a->rencanaAksi?->sasaran_sub_kegiatan) !== 'umum' && $a->rencanaAksi?->sasaran_sub_kegiatan !== 'Tugas Tambahan')->count();
                            @endphp
                            <div>
                                <label class="block text-[13px] font-bold text-slate-600 dark:text-slate-300 mb-1.5">
                                    <span class="text-sky-600 dark:text-cyan-400">1.</span> Rencana Aksi
                                </label>
                                <div class="grid grid-cols-3 gap-2">
                                    <button type="button" @click="raKategori = 'umum'"
                                        :class="raKategori === 'umum' ? 'bg-sky-600 text-white border-sky-600 shadow-xs' : 'bg-slate-50 dark:bg-slate-800/70 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-700'"
                                        class="py-2.5 px-2 rounded-xl border text-xs font-bold text-center transition cursor-pointer inline-flex items-center justify-center gap-1.5">
                                        <span>Umum</span>
                                        <span class="inline-flex items-center justify-center min-w-[18px] h-[18px] px-1 rounded-full bg-rose-500 text-white text-[10px] font-extrabold leading-none">{{ $countUmum }}</span>
                                    </button>
                                    <button type="button" @click="raKategori = 'kegiatan'"
                                        :class="raKategori === 'kegiatan' ? 'bg-sky-600 text-white border-sky-600 shadow-xs' : 'bg-slate-50 dark:bg-slate-800/70 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-700'"
                                        class="py-2.5 px-2 rounded-xl border text-xs font-bold text-center transition cursor-pointer inline-flex items-center justify-center gap-1.5">
                                        <span>Sesuai Kegiatan</span>
                                        <span class="inline-flex items-center justify-center min-w-[18px] h-[18px] px-1 rounded-full bg-rose-500 text-white text-[10px] font-extrabold leading-none">{{ $countKegiatan }}</span>
                                    </button>
                                    <button type="button" @click="raKategori = 'tambahan'"
                                        :class="raKategori === 'tambahan' ? 'bg-sky-600 text-white border-sky-600 shadow-xs' : 'bg-slate-50 dark:bg-slate-800/70 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-700'"
                                        class="py-2.5 px-2 rounded-xl border text-xs font-bold text-center transition cursor-pointer inline-flex items-center justify-center gap-1.5">
                                        <span>Tugas Tambahan</span>
                                        <span class="inline-flex items-center justify-center min-w-[18px] h-[18px] px-1 rounded-full bg-rose-500 text-white text-[10px] font-extrabold leading-none">{{ $countTambahan }}</span>
                                    </button>
                                </div>
                            </div>

                            <!-- 2. Aktivitas -->
                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <label class="block text-[13px] font-bold text-slate-600 dark:text-slate-300">
                                        <span class="text-sky-600 dark:text-cyan-400">2.</span> Pilih Aktivitas (Bank
                                        Aktivitas)
                                    </label>
                                    <a href="{{ route('mobile.lhk.bank-aktivitas') }}" wire:navigate
                                        class="text-[13px] font-bold text-sky-600 dark:text-cyan-400 hover:underline inline-flex items-center gap-1">
                                        <i class="fa-solid fa-sliders text-xs"></i> Kelola Bank Aktivitas
                                    </a>
                                </div>
                                @php
                                    $buildAktGroups = function ($items) {
                                        return $items
                                            ->groupBy(function ($a) {
                                                if (is_null($a->user_id) && is_null($a->jabatan_id)) {
                                                    return 'Umum (Semua Pegawai)';
                                                }
                                                if ($a->rencanaAksi?->sasaran_sub_kegiatan === 'Tugas Tambahan') {
                                                    return 'Tim Kreatif';
                                                }

                                                return $a->bidang?->nama ?: 'Aktivitas Pegawai';
                                            })
                                            ->map(fn($aktItems, $aktGroup) => [
                                                'label' => $aktGroup,
                                                'options' => $aktItems
                                                    ->unique(fn($a) => mb_strtolower(trim((string) ($a->nama_aktivitas ?? $a->nama))))
                                                    ->map(function ($a) {
                                                        $jamLabel = $a->menit
                                                            ? str_replace(
                                                                    '.',
                                                                    ',',
                                                                    (string) (float) round($a->menit / 60, 2),
                                                                ) . ' jam'
                                                            : null;

                                                        return [
                                                            'value' => $a->id,
                                                            'label' => $a->nama_aktivitas ?? $a->nama,
                                                            'badge' => $jamLabel,
                                                        ];
                                                    })
                                                    ->values()
                                                    ->all(),
                                            ])
                                            ->values()
                                            ->all();
                                    };

                                    $aktAll = collect($aktivitasList);
                                    $aktGroupsUmum = $buildAktGroups(
                                        $aktAll->filter(fn($a) => is_null($a->rencana_aksi_id) || mb_strtolower((string) $a->rencanaAksi?->sasaran_sub_kegiatan) === 'umum')
                                    );
                                    $aktGroupsTambahan = $buildAktGroups(
                                        $aktAll->filter(fn($a) => $a->rencanaAksi?->sasaran_sub_kegiatan === 'Tugas Tambahan')
                                    );
                                    $aktGroupsKegiatan = $buildAktGroups(
                                        $aktAll->filter(fn($a) => ! is_null($a->rencana_aksi_id) && mb_strtolower((string) $a->rencanaAksi?->sasaran_sub_kegiatan) !== 'umum' && $a->rencanaAksi?->sasaran_sub_kegiatan !== 'Tugas Tambahan')
                                    );
                                @endphp
                                <div x-show="raKategori === 'umum'">
                                    <x-mobile.select :wire-model="'pekerjaans.' . $index . '.aktivitas_id'" :value="$pekerjaan['aktivitas_id'] ?? ''"
                                        placeholder="- Pilih Aktivitas Umum -"
                                        empty-label="- Pilih Aktivitas Umum -"
                                        search-placeholder="Cari aktivitas umum..." :groups="$aktGroupsUmum" />
                                </div>
                                <div x-show="raKategori === 'kegiatan'" x-cloak>
                                    <x-mobile.select :wire-model="'pekerjaans.' . $index . '.aktivitas_id'" :value="$pekerjaan['aktivitas_id'] ?? ''"
                                        placeholder="- Pilih Aktivitas Sesuai Kegiatan -"
                                        empty-label="- Pilih Aktivitas Sesuai Kegiatan -"
                                        search-placeholder="Cari aktivitas kegiatan..." :groups="$aktGroupsKegiatan" />
                                </div>
                                <div x-show="raKategori === 'tambahan'" x-cloak>
                                    <x-mobile.select :wire-model="'pekerjaans.' . $index . '.aktivitas_id'" :value="$pekerjaan['aktivitas_id'] ?? ''"
                                        placeholder="- Pilih Aktivitas Tugas Tambahan -"
                                        empty-label="- Pilih Aktivitas Tugas Tambahan -"
                                        search-placeholder="Cari aktivitas tugas tambahan..." :groups="$aktGroupsTambahan" />
                                </div>
                            </div>

                            <!-- Jam Mulai, Jam Selesai, Lama -->
                            <div class="grid grid-cols-3 gap-2.5">
                                <div>
                                    <label
                                        class="block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">Jam
                                        Mulai</label>
                                    <x-mobile.time-picker wire:model.live="pekerjaans.{{ $index }}.jam_mulai"
                                        buttonClass="w-full bg-slate-50 dark:bg-[#0F1E33] border border-slate-200 dark:border-slate-700 rounded-xl px-2.5 py-2 text-xs font-mono font-semibold text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:border-sky-500" />
                                    @error('pekerjaans.' . $index . '.jam_mulai')
                                        <span class="text-rose-500 text-xs mt-1 block">{{ $message }}</span>
                                    @enderror
                                </div>
                                <div>
                                    <label
                                        class="block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">Jam
                                        Selesai</label>
                                    <x-mobile.time-picker wire:model.live="pekerjaans.{{ $index }}.jam_selesai"
                                        buttonClass="w-full bg-slate-50 dark:bg-[#0F1E33] border border-slate-200 dark:border-slate-700 rounded-xl px-2.5 py-2 text-xs font-mono font-semibold text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:border-sky-500" />
                                    @error('pekerjaans.' . $index . '.jam_selesai')
                                        <span class="text-rose-500 text-xs mt-1 block">{{ $message }}</span>
                                    @enderror
                                </div>
                                <div>
                                    <label
                                        class="block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">Durasi</label>
                                    <div
                                        class="w-full bg-sky-50 dark:bg-sky-500/15 border border-sky-200/80 dark:border-sky-500/30 rounded-xl px-2.5 py-2 text-xs font-mono font-extrabold text-sky-700 dark:text-cyan-300 text-center">
                                        {{ str_replace('.', ',', (string) (float) round(((int) ($pekerjaan['lama_menit'] ?? 0)) / 60, 2)) }}
                                        jam
                                    </div>
                                </div>
                            </div>

                            <!-- 3. Hasil Pekerjaan -->
                            @php
                                $riwayatHasil = \App\Models\LhkPekerjaan::query()
                                    ->whereHas('lhk', fn ($q) => $q->where('user_id', auth()->id()))
                                    ->whereNotNull('hasil_pekerjaan')
                                    ->where('hasil_pekerjaan', '!=', '')
                                    ->when(! empty($pekerjaan['aktivitas_id']), fn ($q) => $q->where('aktivitas_id', $pekerjaan['aktivitas_id']))
                                    ->when(empty($pekerjaan['aktivitas_id']) && ! empty($pekerjaan['jam_mulai']), fn ($q) => $q->where('jam_mulai', 'like', substr((string) $pekerjaan['jam_mulai'], 0, 2) . ':%'))
                                    ->selectRaw('hasil_pekerjaan, COUNT(*) as total')
                                    ->groupBy('hasil_pekerjaan')
                                    ->orderByDesc('total')
                                    ->limit(4)
                                    ->pluck('hasil_pekerjaan');
                            @endphp
                            <div>
                                <label class="block text-[13px] font-bold text-slate-600 dark:text-slate-300 mb-1.5">
                                    <span class="text-sky-600 dark:text-cyan-400">3.</span> Hasil Pekerjaan
                                </label>
                                @if ($riwayatHasil->isNotEmpty())
                                    <div class="flex flex-wrap gap-1.5 mb-2">
                                        @foreach ($riwayatHasil as $riwayat)
                                            <button type="button"
                                                @click="$wire.set('pekerjaans.{{ $index }}.hasil_pekerjaan', @js($riwayat))"
                                                class="max-w-full truncate px-2.5 py-1 rounded-lg bg-sky-50 hover:bg-sky-100 dark:bg-sky-500/15 dark:hover:bg-sky-500/25 text-sky-700 dark:text-cyan-300 border border-sky-200/70 dark:border-sky-500/30 text-[11px] font-semibold transition cursor-pointer"
                                                title="{{ $riwayat }}">
                                                {{ \Illuminate\Support\Str::limit($riwayat, 45) }}
                                            </button>
                                        @endforeach
                                    </div>
                                @endif
                                <textarea wire:model="pekerjaans.{{ $index }}.hasil_pekerjaan" rows="2"
                                    placeholder="Uraikan hasil pekerjaan yang dilaksanakan..."
                                    class="w-full bg-slate-50 dark:bg-[#0F1E33] border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2.5 text-xs md:text-sm text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:border-sky-500 transition"></textarea>
                                @error('pekerjaans.' . $index . '.hasil_pekerjaan')
                                    <span class="text-rose-500 text-xs mt-1 block">{{ $message }}</span>
                                @enderror
                            </div>

                            <!-- 4. Bukti Google Drive (2 Cara: Kamera Langsung ke Drive / Tempel Link) -->
                            <div class="space-y-2.5">
                                <div class="flex items-center justify-between">
                                    <label class="block text-[13px] font-bold text-slate-600 dark:text-slate-300">
                                        <span class="text-sky-600 dark:text-cyan-400">4.</span> Bukti Kegiatan Google Drive
                                        (Opsional)
                                    </label>
                                    @if (
                                        !empty($pekerjaan['bukti_url']) &&
                                            in_array(strtolower((string) parse_url($pekerjaan['bukti_url'], PHP_URL_HOST)),
                                                ['drive.google.com', 'docs.google.com'],
                                                true))
                                        <a href="{{ $pekerjaan['bukti_url'] }}" target="_blank"
                                            rel="noopener noreferrer"
                                            class="text-[13px] font-bold text-sky-600 dark:text-cyan-400 hover:underline flex items-center gap-1">
                                            <i class="fa-brands fa-google-drive"></i> Buka Drive
                                        </a>
                                    @endif
                                </div>

                                <!-- Cara 1: Kamera HP -> Upload ke Google Drive Sendiri -->
                                <div
                                    class="rounded-xl border border-slate-200/80 dark:border-slate-700/80 bg-slate-50/70 dark:bg-[#0F1E33]/80 p-3 space-y-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <span
                                            class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                            Cara 1 • Kamera HP ke Google Drive
                                        </span>
                                        @if (auth()->user()?->hasGoogleDriveConnected())
                                            <span
                                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 text-xs font-bold">
                                                <i class="fa-solid fa-link text-[11px]"></i> Drive Terhubung
                                            </span>
                                        @endif
                                    </div>

                                    @if (auth()->user()?->hasGoogleDriveConnected())
                                        <div class="flex flex-wrap items-center gap-2">
                                            <label
                                                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold shadow-2xs transition cursor-pointer">
                                                <i class="fa-solid fa-camera"></i>
                                                <span>Ambil Foto / Pilih Gambar</span>
                                                <input type="file" accept="image/*" capture="environment"
                                                    wire:model="evidencePhotos.{{ $index }}" class="hidden">
                                            </label>
                                            <a href="{{ route('auth.google.drive', ['return_url' => route('mobile.lhk.create', ['tanggal' => $tanggal])]) }}"
                                                class="text-xs font-semibold text-slate-500 dark:text-slate-400 hover:text-sky-600 underline">
                                                Ganti akun Drive
                                            </a>
                                        </div>
                                        <div class="text-[11px] text-slate-500 dark:text-slate-400 flex items-center gap-1.5">
                                            <i class="fa-regular fa-folder-open text-sky-600 dark:text-cyan-400"></i>
                                            @php
                                                $tglObj = \Carbon\Carbon::parse($tanggal)->locale('id');
                                                $driveFolderPath = 'Sakti/Evidence/' . $tglObj->format('Y') . '/' . $tglObj->translatedFormat('m - F') . '/' . $tglObj->format('d');
                                            @endphp
                                            <span>Folder Drive:
                                                <a href="https://drive.google.com/drive/search?q=type:folder%20Sakti"
                                                    target="_blank" rel="noopener noreferrer"
                                                    class="font-mono font-bold text-sky-600 dark:text-cyan-400 hover:underline">
                                                    {{ $driveFolderPath }}
                                                </a>
                                            </span>
                                        </div>
                                        <div wire:loading wire:target="evidencePhotos.{{ $index }}"
                                            class="text-[13px] text-sky-600 dark:text-cyan-400 flex items-center gap-1.5 font-semibold">
                                            <i class="fa-solid fa-circle-notch fa-spin"></i>
                                            <span>Mengunggah foto ke folder
                                                <strong>sakti-lhk-evidence-{{ $tanggal }}</strong> &amp; membuka akses
                                                publik...</span>
                                        </div>
                                        @error('evidencePhotos.' . $index)
                                            <span class="text-rose-500 text-xs font-semibold block">{{ $message }}</span>
                                        @enderror
                                    @else
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <p class="text-[13px] text-slate-600 dark:text-slate-300 leading-snug">
                                                Hubungkan Google Drive agar foto kamera otomatis tersimpan di folder
                                                <strong class="font-mono">sakti-lhk-evidence-{{ $tanggal }}</strong>.
                                            </p>
                                            <a href="{{ route('auth.google.drive', ['return_url' => route('mobile.lhk.create', ['tanggal' => $tanggal])]) }}"
                                                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white dark:bg-[#132338] border border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-700 dark:text-slate-200 hover:border-sky-400 hover:text-sky-600 shadow-2xs transition">
                                                <i class="fa-brands fa-google-drive text-sky-600"></i>
                                                <span>Hubungkan Google Drive</span>
                                            </a>
                                        </div>
                                    @endif
                                </div>

                                <!-- Cara 2: Tempel Link Google Drive Manual -->
                                <div>
                                    <label
                                        class="block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
                                        Cara 2 • Atau Tempel Link Google Drive
                                    </label>
                                    <input type="url"
                                        wire:model.live.debounce.500ms="pekerjaans.{{ $index }}.bukti_url"
                                        placeholder="https://drive.google.com/file/d/..."
                                        class="w-full bg-slate-50 dark:bg-[#0F1E33] border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2.5 text-xs md:text-sm text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:border-sky-500 transition">
                                    <div wire:loading wire:target="pekerjaans.{{ $index }}.bukti_url"
                                        class="text-xs text-sky-600 dark:text-cyan-400 mt-1 flex items-center gap-1 font-medium">
                                        <i class="fa-solid fa-circle-notch fa-spin"></i> Memeriksa akses publik Google
                                        Drive...
                                    </div>
                                    @error('pekerjaans.' . $index . '.bukti_url')
                                        <span
                                            class="text-rose-500 text-xs font-semibold block mt-1">{{ $message }}</span>
                                    @else
                                        <p class="text-xs text-slate-400 dark:text-slate-500 mt-1">
                                            Pastikan akses berbagi Google Drive sudah diubah ke <strong>Siapa saja yang
                                                memiliki link</strong>.
                                        </p>
                                    @enderror
                                </div>

                                @php
                                    $previewUrl = $this->getGoogleDrivePreviewUrl($pekerjaan['bukti_url'] ?? null);
                                @endphp
                                @if (!empty($pekerjaan['bukti_url']) && !$previewUrl)
                                    <p class="text-xs text-rose-500 mt-1.5">
                                        Link harus berupa tautan file/folder Google Drive (`drive.google.com` atau
                                        `docs.google.com`).
                                    </p>
                                @elseif ($previewUrl)
                                    <div
                                        class="mt-2.5 rounded-xl overflow-hidden border border-slate-200 dark:border-slate-700 bg-white dark:bg-[#132338]">
                                        <iframe src="{{ $previewUrl }}" class="w-full h-48 border-0"
                                            loading="lazy" allowfullscreen></iframe>
                                        <div
                                            class="px-3 py-2 bg-amber-50 dark:bg-amber-500/10 border-t border-amber-200 dark:border-amber-500/20 text-xs text-amber-800 dark:text-amber-300">
                                            Jika preview tidak tampak, pastikan akses file/folder Google Drive diubah ke
                                            <strong>Siapa saja yang memiliki link</strong>.
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                            </div>

                            <div class="px-4 py-3 border-t border-slate-100 dark:border-slate-800 shrink-0">
                                <button type="button" wire:click="save" wire:loading.attr="disabled" wire:target="save"
                                    class="w-full py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 disabled:opacity-50 text-white text-xs font-extrabold cursor-pointer flex items-center justify-center gap-1.5">
                                    <i class="fa-solid fa-floppy-disk"></i>
                                    <span wire:loading.remove wire:target="save">Simpan</span>
                                    <span wire:loading wire:target="save">Menyimpan...</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </section>
    @endif
</div>
