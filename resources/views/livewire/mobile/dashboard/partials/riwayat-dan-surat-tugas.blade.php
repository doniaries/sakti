    <!-- 5. RIWAYAT ABSEN 7 HARI -->
    <section
        class="rounded-2xl bg-white dark:bg-zinc-900/90 border border-zinc-200/90 dark:border-zinc-800 p-4 shadow-md shadow-slate-900/5">
        <div class="flex items-center justify-between mb-2">
            <h2 class="text-xs font-extrabold text-zinc-900 dark:text-white">Riwayat Absen</h2>
            <a href="{{ route('mobile.riwayat') }}" wire:navigate
                class="text-[13px] font-bold text-sky-600 dark:text-sky-400 hover:underline">
                Lihat Semua &rarr;
            </a>
        </div>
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
    </section>

    <!-- Card: Surat Tugas Tim Kreatif -->
    @if (filled(auth()->user()?->jabatan_tim_kreatif))
        @php
            $uid = auth()->id();
            $suratTugasSaya = \App\Models\SuratTugas::query()
                ->with(['laporans' => fn($q) => $q->where('user_id', $uid)])
                ->where('status', 'terbit')
                ->where(function ($q) use ($uid): void {
                    $q->whereHas('pegawais', fn($p) => $p->where('users.id', $uid))
                        ->orWhereJsonContains('penanggung_jawab_ids', $uid)
                        ->orWhereJsonContains('penanggung_jawab_ids', (string) $uid)
                        ->orWhereJsonContains('koordinator_acara_ids', $uid)
                        ->orWhereJsonContains('koordinator_acara_ids', (string) $uid)
                        ->orWhere('penanggung_jawab_id', $uid);
                })
                ->latest('tanggal_mulai')
                ->take(10)
                ->get();
        @endphp
        <div id="card-surat-tugas"
            class="rounded-3xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 p-4 shadow-sm space-y-3">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-extrabold text-zinc-900 dark:text-white">Surat Tugas Tim Kreatif</h3>
                    <p class="text-[13px] text-zinc-500">Konfirmasi kehadiran & kirim laporan kegiatan</p>
                </div>
                <span
                    class="px-2.5 py-1 rounded-full bg-teal-50 dark:bg-teal-500/15 text-teal-700 dark:text-teal-300 text-[13px] font-bold">
                    {{ $suratTugasSaya->count() }}
                </span>
            </div>

            <div class="space-y-2.5">
                @forelse ($suratTugasSaya as $st)
                    @php
                        $pivotSt = $st->pegawais()->where('users.id', $uid)->first()?->pivot;
                        $statusHadir = $pivotSt?->status_kehadiran ?? 'belum_konfirmasi';
                    @endphp
                    <div class="p-3 rounded-2xl border border-zinc-200/80 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950/60 space-y-2"
                        x-data="{ openLapor: false, ringkasan: 'Peliputan, dokumentasi foto/video, dan publikasi kegiatan telah dilaksanakan dengan baik dan lancar.' }">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="text-xs font-bold text-zinc-900 dark:text-white">{{ $st->nama_kegiatan }}
                                </div>
                                <div class="text-xs text-zinc-500 mt-0.5">
                                    {{ $st->tanggal_mulai?->translatedFormat('d M Y') }}
                                    @if (filled($st->jam_acara))
                                        • {{ \Illuminate\Support\Carbon::parse($st->jam_acara)->format('H.i') }} WIB
                                    @endif
                                    @if (filled($st->lokasi))
                                        • {{ $st->lokasi }}
                                    @endif
                                </div>
                            </div>
                            <span
                                class="px-2 py-0.5 rounded-full text-xs font-semibold shrink-0 {{ $statusHadir === 'hadir' ? 'bg-emerald-100 text-emerald-700' : 'bg-zinc-200 text-zinc-600' }}">
                                {{ $statusHadir === 'hadir' ? 'Hadir' : 'Belum Konfirmasi' }}
                            </span>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            @if ($statusHadir !== 'hadir')
                                <button type="button"
                                    wire:click="konfirmasiSuratTugas({{ $st->id }}, 'hadir', '')"
                                    class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-[13px] font-semibold">
                                    Konfirmasi Hadir
                                </button>
                            @endif
                            @if ($statusHadir === 'hadir')
                                <button type="button" @click="openLapor = !openLapor"
                                    class="px-3 py-1.5 rounded-lg bg-sky-600 text-white text-[13px] font-semibold">
                                    {{ $st->laporans->isNotEmpty() ? 'Tambah Laporan' : 'Buat Laporan' }}
                                </button>
                            @endif
                            <a href="{{ route('surat-tugas.cetak-pdf', ['suratTugas' => $st->id]) }}" target="_blank"
                                rel="noopener"
                                class="px-2.5 py-1.5 rounded-lg bg-zinc-200 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-200 text-[13px] font-semibold">
                                Lihat
                            </a>
                            <a href="{{ route('surat-tugas.cetak-pdf', ['suratTugas' => $st->id]) }}" target="_blank"
                                rel="noopener"
                                class="px-2.5 py-1.5 rounded-lg bg-zinc-200 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-200 text-[13px] font-semibold">
                                Unduh / Print
                            </a>
                            <a href="https://wa.me/?text={{ urlencode("Surat Tugas: {$st->nama_kegiatan}\n" . route('surat-tugas.cetak-pdf', ['suratTugas' => $st->id])) }}"
                                target="_blank" rel="noopener"
                                class="px-2.5 py-1.5 rounded-lg bg-green-600 text-white text-[13px] font-semibold">
                                Share WA
                            </a>
                            @if ($st->laporans->isNotEmpty())
                                <a href="{{ route('surat-tugas.laporan-pdf', ['suratTugas' => $st->id]) }}"
                                    target="_blank" rel="noopener"
                                    class="px-2.5 py-1.5 rounded-lg bg-indigo-600 text-white text-[13px] font-semibold">
                                    Laporan PDF
                                </a>
                                <a href="https://wa.me/?text={{ urlencode("Laporan Kegiatan: {$st->nama_kegiatan}\n" . route('surat-tugas.laporan-pdf', ['suratTugas' => $st->id])) }}"
                                    target="_blank" rel="noopener"
                                    class="px-2.5 py-1.5 rounded-lg bg-green-700 text-white text-[13px] font-semibold">
                                    Share Laporan WA
                                </a>
                            @endif
                        </div>

                        <div x-show="openLapor" x-cloak
                            class="pt-2 space-y-2 border-t border-zinc-200 dark:border-zinc-800">
                            <textarea x-model="ringkasan" rows="3" placeholder="Ringkasan hasil kegiatan..."
                                class="w-full rounded-xl border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-900 px-3 py-2 text-xs"></textarea>
                            <button type="button"
                                @click="if (ringkasan.trim() !== '') { $wire.simpanLaporanSuratTugas({{ $st->id }}, ringkasan); openLapor = false; }"
                                class="w-full py-2 rounded-xl bg-teal-600 text-white text-xs font-semibold">
                                Kirim Laporan
                            </button>
                        </div>
                    </div>
                @empty
                    <div class="py-6 text-center text-xs text-zinc-400">
                        Belum ada surat tugas aktif.
                    </div>
                @endforelse
            </div>
        </div>
    @endif

