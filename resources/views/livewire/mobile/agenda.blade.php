<div x-data="{ detailItem: null }" class="pb-24">
    <x-mobile.page-header title="Agenda Kegiatan" subtitle="Jadwal kegiatan &amp; disposisi Anda">
        <x-slot:actions>
            <a href="{{ route('mobile.agenda.create') }}" wire:navigate.hover
                class="shrink-0 whitespace-nowrap inline-flex items-center gap-1 px-3 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold shadow-sm active:scale-95 transition-all cursor-pointer">
                <span class="material-symbols-rounded text-[16px]">add</span>
                <span>Tambah Agenda</span>
            </a>
        </x-slot:actions>
    </x-mobile.page-header>

    <div class="p-4 space-y-4">

        @if ($todayAgendas->isEmpty() && $upcomingAgendas->isEmpty() && $pastAgendas->isEmpty())
            <div
                class="rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 p-6 text-center">
                <span class="material-symbols-rounded text-4xl text-sky-500 mb-2">event_available</span>
                <p class="text-sm font-bold text-slate-800 dark:text-white">Belum ada agenda kegiatan</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Jadwal kegiatan dan disposisi Anda akan
                    tampil di sini.</p>
                <template x-if="detailItem">
                    <x-mobile.detail-modal show="detailItem" close="detailItem = null" badge="x:detailItem.badge"
                        title="x:detailItem.judul">
                        <div class="grid grid-cols-2 gap-2">
                            <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                                <div class="text-[11px] text-slate-400">Nomor Surat</div>
                                <div class="font-bold text-slate-800 dark:text-white" x-text="detailItem.nomor_surat">
                                </div>
                            </div>
                            <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                                <div class="text-[11px] text-slate-400">Tanggal &amp; Sifat</div>
                                <div class="font-bold text-slate-800 dark:text-white"
                                    x-text="detailItem.tanggal_surat + ' • ' + detailItem.sifat_surat"></div>
                            </div>
                        </div>
                        <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70 space-y-1">
                            <div><span class="text-slate-400">Tanggal:</span> <strong
                                    class="text-slate-800 dark:text-white" x-text="detailItem.tanggal"></strong></div>
                            <div><span class="text-slate-400">Waktu:</span> <strong
                                    class="text-slate-800 dark:text-white" x-text="detailItem.jam"></strong></div>
                            <div><span class="text-slate-400">Tempat:</span> <strong
                                    class="text-slate-800 dark:text-white" x-text="detailItem.tempat"></strong></div>
                            <div><span class="text-slate-400">Asal Undangan:</span> <strong
                                    class="text-slate-800 dark:text-white" x-text="detailItem.asal_undangan"></strong>
                            </div>
                        </div>
                        <template x-if="detailItem.unsur_peserta">
                            <div class="p-2.5 rounded-xl bg-sky-50/70 dark:bg-zinc-800/70">
                                <div class="text-[11px] text-sky-700 font-bold mb-0.5">Keterangan Tambahan Surat</div>
                                <div class="text-slate-700 dark:text-zinc-200 whitespace-pre-line"
                                    x-text="detailItem.unsur_peserta"></div>
                            </div>
                        </template>
                        <div class="p-2.5 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200/70">
                            <div class="text-[11px] text-amber-700 font-bold mb-0.5">Instruksi Disposisi</div>
                            <div class="text-amber-900 dark:text-amber-200 font-semibold" x-text="detailItem.instruksi">
                            </div>
                        </div>
                        <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                            <div class="text-[11px] text-slate-400 mb-1">Penerima Disposisi</div>
                            <div class="flex flex-wrap gap-1.5">
                                <template x-for="nama in detailItem.disposisi" :key="nama">
                                    <span
                                        class="px-2 py-0.5 rounded-lg bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 text-[11px] font-semibold text-slate-700 dark:text-zinc-200"
                                        x-text="nama"></span>
                                </template>
                            </div>
                        </div>
                        <template x-if="detailItem.lampiran">
                            <a :href="detailItem.lampiran" target="_blank"
                                class="w-full py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold flex items-center justify-center gap-2 transition">
                                <i class="fa-solid fa-file-pdf"></i>
                                <span>Lihat Surat Undangan</span>
                            </a>
                        </template>
                    </x-mobile.detail-modal>
                </template>
            </div>
        @endif

        @php
            $sections = [
                [
                    'title' => 'Agenda Hari Ini',
                    'badge' => 'HARI INI',
                    'headingClass' => 'text-emerald-600 dark:text-emerald-400',
                    'badgeClass' => 'bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-400',
                    'cardClass' => '',
                    'items' => $todayAgendas,
                ],
                [
                    'title' => 'Agenda Mendatang',
                    'badge' => 'MENDATANG',
                    'headingClass' => 'text-sky-600 dark:text-sky-400',
                    'badgeClass' => 'bg-sky-50 dark:bg-sky-500/15 text-sky-600 dark:text-sky-400',
                    'cardClass' => '',
                    'items' => $upcomingAgendas,
                ],
                [
                    'title' => 'Riwayat Agenda',
                    'badge' => 'SELESAI',
                    'headingClass' => 'text-slate-500 dark:text-slate-400',
                    'badgeClass' => 'bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300',
                    'cardClass' => 'opacity-90',
                    'items' => $pastAgendas,
                ],
            ];
        @endphp

        @foreach ($sections as $section)
            @if ($section['items']->isNotEmpty())
                <div class="space-y-2.5">
                    <h2 class="text-xs font-extrabold uppercase tracking-wider {{ $section['headingClass'] }}">
                        {{ $section['title'] }} ({{ $section['items']->count() }})
                    </h2>
                    @foreach ($section['items'] as $item)
                        @php
                            $myDisposisi = $item->disposisis->firstWhere('user_id', auth()->id());
                            $sharedInstruksi =
                                $myDisposisi?->instruksi ?: $item->disposisis->pluck('instruksi')->filter()->first();
                            $jam =
                                substr((string) $item->jam_mulai, 0, 5) .
                                ($item->jam_selesai ? ' - ' . substr((string) $item->jam_selesai, 0, 5) : ' - Selesai');
                            $tglRange =
                                $item->tanggal_selesai && $item->tanggal_selesai->ne($item->tanggal)
                                    ? $item->tanggal?->translatedFormat('d M Y') .
                                        ' – ' .
                                        $item->tanggal_selesai?->translatedFormat('d M Y')
                                    : $item->tanggal?->translatedFormat('d M Y') ?? '-';
                            $detailPayload = [
                                'judul' => $item->judul,
                                'badge' => $section['badge'],
                                'tanggal' => $tglRange,
                                'jam' => $jam,
                                'tempat' => $item->tempat ?: '-',
                                'asal_undangan' => $item->asal_undangan ?: '-',
                                'nomor_surat' => $item->nomor_surat ?: '-',
                                'tanggal_surat' => $item->tanggal_surat?->translatedFormat('d M Y') ?: '-',
                                'sifat_surat' => $item->sifat_surat ?: 'Biasa',
                                'unsur_peserta' => $item->unsur_peserta ?: '',
                                'instruksi' => $sharedInstruksi ?: '-',
                                'lampiran' => $item->lampiran_file ? asset('storage/' . $item->lampiran_file) : null,
                                'disposisi' => $item->disposisis
                                    ->map(fn($d) => $d->user?->name)
                                    ->filter()
                                    ->values()
                                    ->all(),
                            ];
                        @endphp
                        <div @click="detailItem = {{ Js::from($detailPayload) }}"
                            class="rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 p-4 space-y-2 shadow-sm cursor-pointer active:scale-[0.99] transition {{ $section['cardClass'] }}">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span
                                        class="px-2 py-0.5 rounded-md text-xs font-extrabold {{ $section['badgeClass'] }}">
                                        {{ $section['badge'] }}
                                    </span>
                                    <span class="text-xs font-extrabold text-slate-900 dark:text-white truncate">
                                        {{ $item->tanggal?->translatedFormat('d M Y') }} • {{ $jam }}
                                    </span>
                                    <template x-if="detailItem">
                                        <x-mobile.detail-modal show="detailItem" close="detailItem = null"
                                            badge="x:detailItem.badge" title="x:detailItem.judul">
                                            <div class="grid grid-cols-2 gap-2">
                                                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                                                    <div class="text-[11px] text-slate-400">Nomor Surat</div>
                                                    <div class="font-bold text-slate-800 dark:text-white"
                                                        x-text="detailItem.nomor_surat"></div>
                                                </div>
                                                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                                                    <div class="text-[11px] text-slate-400">Tanggal &amp; Sifat</div>
                                                    <div class="font-bold text-slate-800 dark:text-white"
                                                        x-text="detailItem.tanggal_surat + ' • ' + detailItem.sifat_surat">
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70 space-y-1">
                                                <div><span class="text-slate-400">Tanggal:</span> <strong
                                                        class="text-slate-800 dark:text-white"
                                                        x-text="detailItem.tanggal"></strong></div>
                                                <div><span class="text-slate-400">Waktu:</span> <strong
                                                        class="text-slate-800 dark:text-white"
                                                        x-text="detailItem.jam"></strong></div>
                                                <div><span class="text-slate-400">Tempat:</span> <strong
                                                        class="text-slate-800 dark:text-white"
                                                        x-text="detailItem.tempat"></strong></div>
                                                <div><span class="text-slate-400">Asal Undangan:</span> <strong
                                                        class="text-slate-800 dark:text-white"
                                                        x-text="detailItem.asal_undangan"></strong></div>
                                            </div>
                                            <template x-if="detailItem.unsur_peserta">
                                                <div class="p-2.5 rounded-xl bg-sky-50/70 dark:bg-zinc-800/70">
                                                    <div class="text-[11px] text-sky-700 font-bold mb-0.5">Keterangan
                                                        Tambahan Surat</div>
                                                    <div class="text-slate-700 dark:text-zinc-200 whitespace-pre-line"
                                                        x-text="detailItem.unsur_peserta"></div>
                                                </div>
                                            </template>
                                            <div
                                                class="p-2.5 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200/70">
                                                <div class="text-[11px] text-amber-700 font-bold mb-0.5">Instruksi
                                                    Disposisi</div>
                                                <div class="text-amber-900 dark:text-amber-200 font-semibold"
                                                    x-text="detailItem.instruksi"></div>
                                            </div>
                                            <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                                                <div class="text-[11px] text-slate-400 mb-1">Penerima Disposisi</div>
                                                <div class="flex flex-wrap gap-1.5">
                                                    <template x-for="nama in detailItem.disposisi"
                                                        :key="nama">
                                                        <span
                                                            class="px-2 py-0.5 rounded-lg bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 text-[11px] font-semibold text-slate-700 dark:text-zinc-200"
                                                            x-text="nama"></span>
                                                    </template>
                                                </div>
                                            </div>
                                            <template x-if="detailItem.lampiran">
                                                <a :href="detailItem.lampiran" target="_blank"
                                                    class="w-full py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold flex items-center justify-center gap-2 transition">
                                                    <i class="fa-solid fa-file-pdf"></i>
                                                    <span>Lihat Surat Undangan</span>
                                                </a>
                                            </template>
                                        </x-mobile.detail-modal>
                                    </template>
                                </div>
                                @if ($isKadisOrAdmin || (int) $item->created_by === (int) auth()->id())
                                    <div class="flex items-center gap-1 shrink-0" @click.stop>
                                        <a href="{{ route('mobile.agenda.edit', $item->id) }}" wire:navigate.hover
                                            title="Ubah Agenda"
                                            class="w-8 h-8 rounded-xl bg-slate-100 dark:bg-zinc-800 hover:bg-sky-50 text-slate-600 dark:text-zinc-300 hover:text-sky-600 flex items-center justify-center transition">
                                            <span class="material-symbols-rounded text-[18px]">edit_square</span>
                                        </a>
                                        <button type="button" title="Hapus Agenda"
                                            @click="$dispatch('sakti-confirm', { title: 'Hapus Agenda?', message: 'Agenda kegiatan beserta daftar disposisinya akan dihapus.', wireId: '{{ $this->getId() }}', method: 'hapusAgenda', params: [{{ $item->id }}] })"
                                            class="w-8 h-8 rounded-xl bg-slate-100 dark:bg-zinc-800 hover:bg-rose-50 text-slate-600 dark:text-zinc-300 hover:text-rose-600 flex items-center justify-center transition cursor-pointer">
                                            <span class="material-symbols-rounded text-[18px]">delete</span>
                                        </button>
                                        <template x-if="detailItem">
                                            <x-mobile.detail-modal show="detailItem" close="detailItem = null"
                                                badge="x:detailItem.badge" title="x:detailItem.judul">
                                                <div class="grid grid-cols-2 gap-2">
                                                    <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                                                        <div class="text-[11px] text-slate-400">Nomor Surat</div>
                                                        <div class="font-bold text-slate-800 dark:text-white"
                                                            x-text="detailItem.nomor_surat"></div>
                                                    </div>
                                                    <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                                                        <div class="text-[11px] text-slate-400">Tanggal &amp; Sifat
                                                        </div>
                                                        <div class="font-bold text-slate-800 dark:text-white"
                                                            x-text="detailItem.tanggal_surat + ' • ' + detailItem.sifat_surat">
                                                        </div>
                                                    </div>
                                                </div>
                                                <div
                                                    class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70 space-y-1">
                                                    <div><span class="text-slate-400">Tanggal:</span> <strong
                                                            class="text-slate-800 dark:text-white"
                                                            x-text="detailItem.tanggal"></strong></div>
                                                    <div><span class="text-slate-400">Waktu:</span> <strong
                                                            class="text-slate-800 dark:text-white"
                                                            x-text="detailItem.jam"></strong></div>
                                                    <div><span class="text-slate-400">Tempat:</span> <strong
                                                            class="text-slate-800 dark:text-white"
                                                            x-text="detailItem.tempat"></strong></div>
                                                    <div><span class="text-slate-400">Asal Undangan:</span> <strong
                                                            class="text-slate-800 dark:text-white"
                                                            x-text="detailItem.asal_undangan"></strong></div>
                                                </div>
                                                <template x-if="detailItem.unsur_peserta">
                                                    <div class="p-2.5 rounded-xl bg-sky-50/70 dark:bg-zinc-800/70">
                                                        <div class="text-[11px] text-sky-700 font-bold mb-0.5">
                                                            Keterangan Tambahan Surat</div>
                                                        <div class="text-slate-700 dark:text-zinc-200 whitespace-pre-line"
                                                            x-text="detailItem.unsur_peserta"></div>
                                                    </div>
                                                </template>
                                                <div
                                                    class="p-2.5 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200/70">
                                                    <div class="text-[11px] text-amber-700 font-bold mb-0.5">Instruksi
                                                        Disposisi</div>
                                                    <div class="text-amber-900 dark:text-amber-200 font-semibold"
                                                        x-text="detailItem.instruksi"></div>
                                                </div>
                                                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                                                    <div class="text-[11px] text-slate-400 mb-1">Penerima Disposisi
                                                    </div>
                                                    <div class="flex flex-wrap gap-1.5">
                                                        <template x-for="nama in detailItem.disposisi"
                                                            :key="nama">
                                                            <span
                                                                class="px-2 py-0.5 rounded-lg bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 text-[11px] font-semibold text-slate-700 dark:text-zinc-200"
                                                                x-text="nama"></span>
                                                        </template>
                                                    </div>
                                                </div>
                                                <template x-if="detailItem.lampiran">
                                                    <a :href="detailItem.lampiran" target="_blank"
                                                        class="w-full py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold flex items-center justify-center gap-2 transition">
                                                        <i class="fa-solid fa-file-pdf"></i>
                                                        <span>Lihat Surat Undangan</span>
                                                    </a>
                                                </template>
                                            </x-mobile.detail-modal>
                                        </template>
                                    </div>
                                @endif
                                <template x-if="detailItem">
                                    <x-mobile.detail-modal show="detailItem" close="detailItem = null"
                                        badge="x:detailItem.badge" title="x:detailItem.judul">
                                        <div class="grid grid-cols-2 gap-2">
                                            <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                                                <div class="text-[11px] text-slate-400">Nomor Surat</div>
                                                <div class="font-bold text-slate-800 dark:text-white"
                                                    x-text="detailItem.nomor_surat"></div>
                                            </div>
                                            <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                                                <div class="text-[11px] text-slate-400">Tanggal &amp; Sifat</div>
                                                <div class="font-bold text-slate-800 dark:text-white"
                                                    x-text="detailItem.tanggal_surat + ' • ' + detailItem.sifat_surat">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70 space-y-1">
                                            <div><span class="text-slate-400">Tanggal:</span> <strong
                                                    class="text-slate-800 dark:text-white"
                                                    x-text="detailItem.tanggal"></strong></div>
                                            <div><span class="text-slate-400">Waktu:</span> <strong
                                                    class="text-slate-800 dark:text-white"
                                                    x-text="detailItem.jam"></strong></div>
                                            <div><span class="text-slate-400">Tempat:</span> <strong
                                                    class="text-slate-800 dark:text-white"
                                                    x-text="detailItem.tempat"></strong></div>
                                            <div><span class="text-slate-400">Asal Undangan:</span> <strong
                                                    class="text-slate-800 dark:text-white"
                                                    x-text="detailItem.asal_undangan"></strong></div>
                                        </div>
                                        <template x-if="detailItem.unsur_peserta">
                                            <div class="p-2.5 rounded-xl bg-sky-50/70 dark:bg-zinc-800/70">
                                                <div class="text-[11px] text-sky-700 font-bold mb-0.5">Keterangan
                                                    Tambahan Surat</div>
                                                <div class="text-slate-700 dark:text-zinc-200 whitespace-pre-line"
                                                    x-text="detailItem.unsur_peserta"></div>
                                            </div>
                                        </template>
                                        <div
                                            class="p-2.5 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200/70">
                                            <div class="text-[11px] text-amber-700 font-bold mb-0.5">Instruksi
                                                Disposisi</div>
                                            <div class="text-amber-900 dark:text-amber-200 font-semibold"
                                                x-text="detailItem.instruksi"></div>
                                        </div>
                                        <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                                            <div class="text-[11px] text-slate-400 mb-1">Penerima Disposisi</div>
                                            <div class="flex flex-wrap gap-1.5">
                                                <template x-for="nama in detailItem.disposisi" :key="nama">
                                                    <span
                                                        class="px-2 py-0.5 rounded-lg bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 text-[11px] font-semibold text-slate-700 dark:text-zinc-200"
                                                        x-text="nama"></span>
                                                </template>
                                            </div>
                                        </div>
                                        <template x-if="detailItem.lampiran">
                                            <a :href="detailItem.lampiran" target="_blank"
                                                class="w-full py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold flex items-center justify-center gap-2 transition">
                                                <i class="fa-solid fa-file-pdf"></i>
                                                <span>Lihat Surat Undangan</span>
                                            </a>
                                        </template>
                                    </x-mobile.detail-modal>
                                </template>
                            </div>
                            <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">{{ $item->judul }}</h3>
                            @if ($item->keterangan)
                                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $item->keterangan }}</p>
                            @endif
                            <div class="flex items-start justify-between gap-3">
                                <div class="text-xs text-slate-600 dark:text-slate-300 space-y-1 min-w-0">
                                    <div class="flex items-center gap-1.5"><span
                                            class="material-symbols-rounded text-[16px] text-slate-400">location_on</span><span>{{ $item->tempat }}</span>
                                        <template x-if="detailItem">
                                            <x-mobile.detail-modal show="detailItem" close="detailItem = null"
                                                badge="x:detailItem.badge" title="x:detailItem.judul">
                                                <div class="grid grid-cols-2 gap-2">
                                                    <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                                                        <div class="text-[11px] text-slate-400">Nomor Surat</div>
                                                        <div class="font-bold text-slate-800 dark:text-white"
                                                            x-text="detailItem.nomor_surat"></div>
                                                    </div>
                                                    <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                                                        <div class="text-[11px] text-slate-400">Tanggal &amp; Sifat
                                                        </div>
                                                        <div class="font-bold text-slate-800 dark:text-white"
                                                            x-text="detailItem.tanggal_surat + ' • ' + detailItem.sifat_surat">
                                                        </div>
                                                    </div>
                                                </div>
                                                <div
                                                    class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70 space-y-1">
                                                    <div><span class="text-slate-400">Tanggal:</span> <strong
                                                            class="text-slate-800 dark:text-white"
                                                            x-text="detailItem.tanggal"></strong></div>
                                                    <div><span class="text-slate-400">Waktu:</span> <strong
                                                            class="text-slate-800 dark:text-white"
                                                            x-text="detailItem.jam"></strong></div>
                                                    <div><span class="text-slate-400">Tempat:</span> <strong
                                                            class="text-slate-800 dark:text-white"
                                                            x-text="detailItem.tempat"></strong></div>
                                                    <div><span class="text-slate-400">Asal Undangan:</span> <strong
                                                            class="text-slate-800 dark:text-white"
                                                            x-text="detailItem.asal_undangan"></strong></div>
                                                </div>
                                                <template x-if="detailItem.unsur_peserta">
                                                    <div class="p-2.5 rounded-xl bg-sky-50/70 dark:bg-zinc-800/70">
                                                        <div class="text-[11px] text-sky-700 font-bold mb-0.5">
                                                            Keterangan Tambahan Surat</div>
                                                        <div class="text-slate-700 dark:text-zinc-200 whitespace-pre-line"
                                                            x-text="detailItem.unsur_peserta"></div>
                                                    </div>
                                                </template>
                                                <div
                                                    class="p-2.5 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200/70">
                                                    <div class="text-[11px] text-amber-700 font-bold mb-0.5">Instruksi
                                                        Disposisi</div>
                                                    <div class="text-amber-900 dark:text-amber-200 font-semibold"
                                                        x-text="detailItem.instruksi"></div>
                                                </div>
                                                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                                                    <div class="text-[11px] text-slate-400 mb-1">Penerima Disposisi
                                                    </div>
                                                    <div class="flex flex-wrap gap-1.5">
                                                        <template x-for="nama in detailItem.disposisi"
                                                            :key="nama">
                                                            <span
                                                                class="px-2 py-0.5 rounded-lg bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 text-[11px] font-semibold text-slate-700 dark:text-zinc-200"
                                                                x-text="nama"></span>
                                                        </template>
                                                    </div>
                                                </div>
                                                <template x-if="detailItem.lampiran">
                                                    <a :href="detailItem.lampiran" target="_blank"
                                                        class="w-full py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold flex items-center justify-center gap-2 transition">
                                                        <i class="fa-solid fa-file-pdf"></i>
                                                        <span>Lihat Surat Undangan</span>
                                                    </a>
                                                </template>
                                            </x-mobile.detail-modal>
                                        </template>
                                    </div>
                                    @if ($item->asal_undangan)
                                        <div class="flex items-center gap-1.5"><span
                                                class="material-symbols-rounded text-[16px] text-slate-400">apartment</span><span>{{ $item->asal_undangan }}</span>
                                            <template x-if="detailItem">
                                                <x-mobile.detail-modal show="detailItem" close="detailItem = null"
                                                    badge="x:detailItem.badge" title="x:detailItem.judul">
                                                    <div class="grid grid-cols-2 gap-2">
                                                        <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                                                            <div class="text-[11px] text-slate-400">Nomor Surat</div>
                                                            <div class="font-bold text-slate-800 dark:text-white"
                                                                x-text="detailItem.nomor_surat"></div>
                                                        </div>
                                                        <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                                                            <div class="text-[11px] text-slate-400">Tanggal &amp; Sifat
                                                            </div>
                                                            <div class="font-bold text-slate-800 dark:text-white"
                                                                x-text="detailItem.tanggal_surat + ' • ' + detailItem.sifat_surat">
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div
                                                        class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70 space-y-1">
                                                        <div><span class="text-slate-400">Tanggal:</span> <strong
                                                                class="text-slate-800 dark:text-white"
                                                                x-text="detailItem.tanggal"></strong></div>
                                                        <div><span class="text-slate-400">Waktu:</span> <strong
                                                                class="text-slate-800 dark:text-white"
                                                                x-text="detailItem.jam"></strong></div>
                                                        <div><span class="text-slate-400">Tempat:</span> <strong
                                                                class="text-slate-800 dark:text-white"
                                                                x-text="detailItem.tempat"></strong></div>
                                                        <div><span class="text-slate-400">Asal Undangan:</span> <strong
                                                                class="text-slate-800 dark:text-white"
                                                                x-text="detailItem.asal_undangan"></strong></div>
                                                    </div>
                                                    <template x-if="detailItem.unsur_peserta">
                                                        <div class="p-2.5 rounded-xl bg-sky-50/70 dark:bg-zinc-800/70">
                                                            <div class="text-[11px] text-sky-700 font-bold mb-0.5">
                                                                Keterangan Tambahan Surat</div>
                                                            <div class="text-slate-700 dark:text-zinc-200 whitespace-pre-line"
                                                                x-text="detailItem.unsur_peserta"></div>
                                                        </div>
                                                    </template>
                                                    <div
                                                        class="p-2.5 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200/70">
                                                        <div class="text-[11px] text-amber-700 font-bold mb-0.5">
                                                            Instruksi Disposisi</div>
                                                        <div class="text-amber-900 dark:text-amber-200 font-semibold"
                                                            x-text="detailItem.instruksi"></div>
                                                    </div>
                                                    <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                                                        <div class="text-[11px] text-slate-400 mb-1">Penerima Disposisi
                                                        </div>
                                                        <div class="flex flex-wrap gap-1.5">
                                                            <template x-for="nama in detailItem.disposisi"
                                                                :key="nama">
                                                                <span
                                                                    class="px-2 py-0.5 rounded-lg bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 text-[11px] font-semibold text-slate-700 dark:text-zinc-200"
                                                                    x-text="nama"></span>
                                                            </template>
                                                        </div>
                                                    </div>
                                                    <template x-if="detailItem.lampiran">
                                                        <a :href="detailItem.lampiran" target="_blank"
                                                            class="w-full py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold flex items-center justify-center gap-2 transition">
                                                            <i class="fa-solid fa-file-pdf"></i>
                                                            <span>Lihat Surat Undangan</span>
                                                        </a>
                                                    </template>
                                                </x-mobile.detail-modal>
                                            </template>
                                        </div>
                                    @endif
                                    <template x-if="detailItem">
                                        <x-mobile.detail-modal show="detailItem" close="detailItem = null"
                                            badge="x:detailItem.badge" title="x:detailItem.judul">
                                            <div class="grid grid-cols-2 gap-2">
                                                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                                                    <div class="text-[11px] text-slate-400">Nomor Surat</div>
                                                    <div class="font-bold text-slate-800 dark:text-white"
                                                        x-text="detailItem.nomor_surat"></div>
                                                </div>
                                                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                                                    <div class="text-[11px] text-slate-400">Tanggal &amp; Sifat</div>
                                                    <div class="font-bold text-slate-800 dark:text-white"
                                                        x-text="detailItem.tanggal_surat + ' • ' + detailItem.sifat_surat">
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70 space-y-1">
                                                <div><span class="text-slate-400">Tanggal:</span> <strong
                                                        class="text-slate-800 dark:text-white"
                                                        x-text="detailItem.tanggal"></strong></div>
                                                <div><span class="text-slate-400">Waktu:</span> <strong
                                                        class="text-slate-800 dark:text-white"
                                                        x-text="detailItem.jam"></strong></div>
                                                <div><span class="text-slate-400">Tempat:</span> <strong
                                                        class="text-slate-800 dark:text-white"
                                                        x-text="detailItem.tempat"></strong></div>
                                                <div><span class="text-slate-400">Asal Undangan:</span> <strong
                                                        class="text-slate-800 dark:text-white"
                                                        x-text="detailItem.asal_undangan"></strong></div>
                                            </div>
                                            <template x-if="detailItem.unsur_peserta">
                                                <div class="p-2.5 rounded-xl bg-sky-50/70 dark:bg-zinc-800/70">
                                                    <div class="text-[11px] text-sky-700 font-bold mb-0.5">Keterangan
                                                        Tambahan Surat</div>
                                                    <div class="text-slate-700 dark:text-zinc-200 whitespace-pre-line"
                                                        x-text="detailItem.unsur_peserta"></div>
                                                </div>
                                            </template>
                                            <div
                                                class="p-2.5 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200/70">
                                                <div class="text-[11px] text-amber-700 font-bold mb-0.5">Instruksi
                                                    Disposisi</div>
                                                <div class="text-amber-900 dark:text-amber-200 font-semibold"
                                                    x-text="detailItem.instruksi"></div>
                                            </div>
                                            <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                                                <div class="text-[11px] text-slate-400 mb-1">Penerima Disposisi</div>
                                                <div class="flex flex-wrap gap-1.5">
                                                    <template x-for="nama in detailItem.disposisi"
                                                        :key="nama">
                                                        <span
                                                            class="px-2 py-0.5 rounded-lg bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 text-[11px] font-semibold text-slate-700 dark:text-zinc-200"
                                                            x-text="nama"></span>
                                                    </template>
                                                </div>
                                            </div>
                                            <template x-if="detailItem.lampiran">
                                                <a :href="detailItem.lampiran" target="_blank"
                                                    class="w-full py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold flex items-center justify-center gap-2 transition">
                                                    <i class="fa-solid fa-file-pdf"></i>
                                                    <span>Lihat Surat Undangan</span>
                                                </a>
                                            </template>
                                        </x-mobile.detail-modal>
                                    </template>
                                </div>
                                @if ($item->lampiran_file)
                                    @php
                                        $suratUrl = url('/media-file/' . ltrim((string) $item->lampiran_file, '/'));
                                    @endphp
                                    <a href="{{ $suratUrl }}" download target="_blank" rel="noopener"
                                        class="shrink-0 inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-sky-50 dark:bg-sky-500/15 border border-sky-200 dark:border-sky-500/30 text-sky-700 dark:text-sky-300 hover:bg-sky-100 text-xs font-bold transition">
                                        <span class="material-symbols-rounded text-[16px]">download</span>
                                        <span>Surat Undangan</span>
                                    </a>
                                @endif
                                <template x-if="detailItem">
                                    <x-mobile.detail-modal show="detailItem" close="detailItem = null"
                                        badge="x:detailItem.badge" title="x:detailItem.judul">
                                        <div class="grid grid-cols-2 gap-2">
                                            <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                                                <div class="text-[11px] text-slate-400">Nomor Surat</div>
                                                <div class="font-bold text-slate-800 dark:text-white"
                                                    x-text="detailItem.nomor_surat"></div>
                                            </div>
                                            <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                                                <div class="text-[11px] text-slate-400">Tanggal &amp; Sifat</div>
                                                <div class="font-bold text-slate-800 dark:text-white"
                                                    x-text="detailItem.tanggal_surat + ' • ' + detailItem.sifat_surat">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70 space-y-1">
                                            <div><span class="text-slate-400">Tanggal:</span> <strong
                                                    class="text-slate-800 dark:text-white"
                                                    x-text="detailItem.tanggal"></strong></div>
                                            <div><span class="text-slate-400">Waktu:</span> <strong
                                                    class="text-slate-800 dark:text-white"
                                                    x-text="detailItem.jam"></strong></div>
                                            <div><span class="text-slate-400">Tempat:</span> <strong
                                                    class="text-slate-800 dark:text-white"
                                                    x-text="detailItem.tempat"></strong></div>
                                            <div><span class="text-slate-400">Asal Undangan:</span> <strong
                                                    class="text-slate-800 dark:text-white"
                                                    x-text="detailItem.asal_undangan"></strong></div>
                                        </div>
                                        <template x-if="detailItem.unsur_peserta">
                                            <div class="p-2.5 rounded-xl bg-sky-50/70 dark:bg-zinc-800/70">
                                                <div class="text-[11px] text-sky-700 font-bold mb-0.5">Keterangan
                                                    Tambahan Surat</div>
                                                <div class="text-slate-700 dark:text-zinc-200 whitespace-pre-line"
                                                    x-text="detailItem.unsur_peserta"></div>
                                            </div>
                                        </template>
                                        <div
                                            class="p-2.5 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200/70">
                                            <div class="text-[11px] text-amber-700 font-bold mb-0.5">Instruksi
                                                Disposisi</div>
                                            <div class="text-amber-900 dark:text-amber-200 font-semibold"
                                                x-text="detailItem.instruksi"></div>
                                        </div>
                                        <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                                            <div class="text-[11px] text-slate-400 mb-1">Penerima Disposisi</div>
                                            <div class="flex flex-wrap gap-1.5">
                                                <template x-for="nama in detailItem.disposisi" :key="nama">
                                                    <span
                                                        class="px-2 py-0.5 rounded-lg bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 text-[11px] font-semibold text-slate-700 dark:text-zinc-200"
                                                        x-text="nama"></span>
                                                </template>
                                            </div>
                                        </div>
                                        <template x-if="detailItem.lampiran">
                                            <a :href="detailItem.lampiran" target="_blank"
                                                class="w-full py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold flex items-center justify-center gap-2 transition">
                                                <i class="fa-solid fa-file-pdf"></i>
                                                <span>Lihat Surat Undangan</span>
                                            </a>
                                        </template>
                                    </x-mobile.detail-modal>
                                </template>
                            </div>
                            @if ($sharedInstruksi)
                                <div
                                    class="rounded-lg bg-amber-50 dark:bg-amber-500/15 border border-amber-200/70 dark:border-amber-500/30 px-3 py-1.5 text-[13px] font-bold text-amber-800 dark:text-amber-300">
                                    Instruksi: {{ $sharedInstruksi }}
                                    <template x-if="detailItem">
                                        <x-mobile.detail-modal show="detailItem" close="detailItem = null"
                                            badge="x:detailItem.badge" title="x:detailItem.judul">
                                            <div class="grid grid-cols-2 gap-2">
                                                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                                                    <div class="text-[11px] text-slate-400">Nomor Surat</div>
                                                    <div class="font-bold text-slate-800 dark:text-white"
                                                        x-text="detailItem.nomor_surat"></div>
                                                </div>
                                                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                                                    <div class="text-[11px] text-slate-400">Tanggal &amp; Sifat</div>
                                                    <div class="font-bold text-slate-800 dark:text-white"
                                                        x-text="detailItem.tanggal_surat + ' • ' + detailItem.sifat_surat">
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70 space-y-1">
                                                <div><span class="text-slate-400">Tanggal:</span> <strong
                                                        class="text-slate-800 dark:text-white"
                                                        x-text="detailItem.tanggal"></strong></div>
                                                <div><span class="text-slate-400">Waktu:</span> <strong
                                                        class="text-slate-800 dark:text-white"
                                                        x-text="detailItem.jam"></strong></div>
                                                <div><span class="text-slate-400">Tempat:</span> <strong
                                                        class="text-slate-800 dark:text-white"
                                                        x-text="detailItem.tempat"></strong></div>
                                                <div><span class="text-slate-400">Asal Undangan:</span> <strong
                                                        class="text-slate-800 dark:text-white"
                                                        x-text="detailItem.asal_undangan"></strong></div>
                                            </div>
                                            <template x-if="detailItem.unsur_peserta">
                                                <div class="p-2.5 rounded-xl bg-sky-50/70 dark:bg-zinc-800/70">
                                                    <div class="text-[11px] text-sky-700 font-bold mb-0.5">Keterangan
                                                        Tambahan Surat</div>
                                                    <div class="text-slate-700 dark:text-zinc-200 whitespace-pre-line"
                                                        x-text="detailItem.unsur_peserta"></div>
                                                </div>
                                            </template>
                                            <div
                                                class="p-2.5 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200/70">
                                                <div class="text-[11px] text-amber-700 font-bold mb-0.5">Instruksi
                                                    Disposisi</div>
                                                <div class="text-amber-900 dark:text-amber-200 font-semibold"
                                                    x-text="detailItem.instruksi"></div>
                                            </div>
                                            <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                                                <div class="text-[11px] text-slate-400 mb-1">Penerima Disposisi</div>
                                                <div class="flex flex-wrap gap-1.5">
                                                    <template x-for="nama in detailItem.disposisi"
                                                        :key="nama">
                                                        <span
                                                            class="px-2 py-0.5 rounded-lg bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 text-[11px] font-semibold text-slate-700 dark:text-zinc-200"
                                                            x-text="nama"></span>
                                                    </template>
                                                </div>
                                            </div>
                                            <template x-if="detailItem.lampiran">
                                                <a :href="detailItem.lampiran" target="_blank"
                                                    class="w-full py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold flex items-center justify-center gap-2 transition">
                                                    <i class="fa-solid fa-file-pdf"></i>
                                                    <span>Lihat Surat Undangan</span>
                                                </a>
                                            </template>
                                        </x-mobile.detail-modal>
                                    </template>
                                </div>
                            @endif
                            @if ($item->disposisis->isNotEmpty())
                                <div class="pt-1.5 border-t border-slate-100 dark:border-zinc-800 space-y-1.5">
                                    <div
                                        class="text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-zinc-500">
                                        Penerima Disposisi ({{ $item->disposisis->count() }})
                                        <template x-if="detailItem">
                                            <x-mobile.detail-modal show="detailItem" close="detailItem = null"
                                                badge="x:detailItem.badge" title="x:detailItem.judul">
                                                <div class="grid grid-cols-2 gap-2">
                                                    <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                                                        <div class="text-[11px] text-slate-400">Nomor Surat</div>
                                                        <div class="font-bold text-slate-800 dark:text-white"
                                                            x-text="detailItem.nomor_surat"></div>
                                                    </div>
                                                    <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                                                        <div class="text-[11px] text-slate-400">Tanggal &amp; Sifat
                                                        </div>
                                                        <div class="font-bold text-slate-800 dark:text-white"
                                                            x-text="detailItem.tanggal_surat + ' • ' + detailItem.sifat_surat">
                                                        </div>
                                                    </div>
                                                </div>
                                                <div
                                                    class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70 space-y-1">
                                                    <div><span class="text-slate-400">Tanggal:</span> <strong
                                                            class="text-slate-800 dark:text-white"
                                                            x-text="detailItem.tanggal"></strong></div>
                                                    <div><span class="text-slate-400">Waktu:</span> <strong
                                                            class="text-slate-800 dark:text-white"
                                                            x-text="detailItem.jam"></strong></div>
                                                    <div><span class="text-slate-400">Tempat:</span> <strong
                                                            class="text-slate-800 dark:text-white"
                                                            x-text="detailItem.tempat"></strong></div>
                                                    <div><span class="text-slate-400">Asal Undangan:</span> <strong
                                                            class="text-slate-800 dark:text-white"
                                                            x-text="detailItem.asal_undangan"></strong></div>
                                                </div>
                                                <template x-if="detailItem.unsur_peserta">
                                                    <div class="p-2.5 rounded-xl bg-sky-50/70 dark:bg-zinc-800/70">
                                                        <div class="text-[11px] text-sky-700 font-bold mb-0.5">
                                                            Keterangan Tambahan Surat</div>
                                                        <div class="text-slate-700 dark:text-zinc-200 whitespace-pre-line"
                                                            x-text="detailItem.unsur_peserta"></div>
                                                    </div>
                                                </template>
                                                <div
                                                    class="p-2.5 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200/70">
                                                    <div class="text-[11px] text-amber-700 font-bold mb-0.5">Instruksi
                                                        Disposisi</div>
                                                    <div class="text-amber-900 dark:text-amber-200 font-semibold"
                                                        x-text="detailItem.instruksi"></div>
                                                </div>
                                                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                                                    <div class="text-[11px] text-slate-400 mb-1">Penerima Disposisi
                                                    </div>
                                                    <div class="flex flex-wrap gap-1.5">
                                                        <template x-for="nama in detailItem.disposisi"
                                                            :key="nama">
                                                            <span
                                                                class="px-2 py-0.5 rounded-lg bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 text-[11px] font-semibold text-slate-700 dark:text-zinc-200"
                                                                x-text="nama"></span>
                                                        </template>
                                                    </div>
                                                </div>
                                                <template x-if="detailItem.lampiran">
                                                    <a :href="detailItem.lampiran" target="_blank"
                                                        class="w-full py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold flex items-center justify-center gap-2 transition">
                                                        <i class="fa-solid fa-file-pdf"></i>
                                                        <span>Lihat Surat Undangan</span>
                                                    </a>
                                                </template>
                                            </x-mobile.detail-modal>
                                        </template>
                                    </div>
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach ($item->disposisis as $disp)
                                            <span
                                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-slate-100 dark:bg-zinc-800 text-xs font-semibold text-slate-700 dark:text-zinc-200">
                                                <span
                                                    class="material-symbols-rounded text-[14px] text-sky-500">person</span>
                                                <span>{{ $disp->user?->name ?? 'Pegawai' }}</span>
                                            </span>
                                        @endforeach
                                        <template x-if="detailItem">
                                            <x-mobile.detail-modal show="detailItem" close="detailItem = null"
                                                badge="x:detailItem.badge" title="x:detailItem.judul">
                                                <div class="grid grid-cols-2 gap-2">
                                                    <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                                                        <div class="text-[11px] text-slate-400">Nomor Surat</div>
                                                        <div class="font-bold text-slate-800 dark:text-white"
                                                            x-text="detailItem.nomor_surat"></div>
                                                    </div>
                                                    <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                                                        <div class="text-[11px] text-slate-400">Tanggal &amp; Sifat
                                                        </div>
                                                        <div class="font-bold text-slate-800 dark:text-white"
                                                            x-text="detailItem.tanggal_surat + ' • ' + detailItem.sifat_surat">
                                                        </div>
                                                    </div>
                                                </div>
                                                <div
                                                    class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70 space-y-1">
                                                    <div><span class="text-slate-400">Tanggal:</span> <strong
                                                            class="text-slate-800 dark:text-white"
                                                            x-text="detailItem.tanggal"></strong></div>
                                                    <div><span class="text-slate-400">Waktu:</span> <strong
                                                            class="text-slate-800 dark:text-white"
                                                            x-text="detailItem.jam"></strong></div>
                                                    <div><span class="text-slate-400">Tempat:</span> <strong
                                                            class="text-slate-800 dark:text-white"
                                                            x-text="detailItem.tempat"></strong></div>
                                                    <div><span class="text-slate-400">Asal Undangan:</span> <strong
                                                            class="text-slate-800 dark:text-white"
                                                            x-text="detailItem.asal_undangan"></strong></div>
                                                </div>
                                                <template x-if="detailItem.unsur_peserta">
                                                    <div class="p-2.5 rounded-xl bg-sky-50/70 dark:bg-zinc-800/70">
                                                        <div class="text-[11px] text-sky-700 font-bold mb-0.5">
                                                            Keterangan Tambahan Surat</div>
                                                        <div class="text-slate-700 dark:text-zinc-200 whitespace-pre-line"
                                                            x-text="detailItem.unsur_peserta"></div>
                                                    </div>
                                                </template>
                                                <div
                                                    class="p-2.5 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200/70">
                                                    <div class="text-[11px] text-amber-700 font-bold mb-0.5">Instruksi
                                                        Disposisi</div>
                                                    <div class="text-amber-900 dark:text-amber-200 font-semibold"
                                                        x-text="detailItem.instruksi"></div>
                                                </div>
                                                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                                                    <div class="text-[11px] text-slate-400 mb-1">Penerima Disposisi
                                                    </div>
                                                    <div class="flex flex-wrap gap-1.5">
                                                        <template x-for="nama in detailItem.disposisi"
                                                            :key="nama">
                                                            <span
                                                                class="px-2 py-0.5 rounded-lg bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 text-[11px] font-semibold text-slate-700 dark:text-zinc-200"
                                                                x-text="nama"></span>
                                                        </template>
                                                    </div>
                                                </div>
                                                <template x-if="detailItem.lampiran">
                                                    <a :href="detailItem.lampiran" target="_blank"
                                                        class="w-full py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold flex items-center justify-center gap-2 transition">
                                                        <i class="fa-solid fa-file-pdf"></i>
                                                        <span>Lihat Surat Undangan</span>
                                                    </a>
                                                </template>
                                            </x-mobile.detail-modal>
                                        </template>
                                    </div>
                                    <template x-if="detailItem">
                                        <x-mobile.detail-modal show="detailItem" close="detailItem = null"
                                            badge="x:detailItem.badge" title="x:detailItem.judul">
                                            <div class="grid grid-cols-2 gap-2">
                                                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                                                    <div class="text-[11px] text-slate-400">Nomor Surat</div>
                                                    <div class="font-bold text-slate-800 dark:text-white"
                                                        x-text="detailItem.nomor_surat"></div>
                                                </div>
                                                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                                                    <div class="text-[11px] text-slate-400">Tanggal &amp; Sifat</div>
                                                    <div class="font-bold text-slate-800 dark:text-white"
                                                        x-text="detailItem.tanggal_surat + ' • ' + detailItem.sifat_surat">
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70 space-y-1">
                                                <div><span class="text-slate-400">Tanggal:</span> <strong
                                                        class="text-slate-800 dark:text-white"
                                                        x-text="detailItem.tanggal"></strong></div>
                                                <div><span class="text-slate-400">Waktu:</span> <strong
                                                        class="text-slate-800 dark:text-white"
                                                        x-text="detailItem.jam"></strong></div>
                                                <div><span class="text-slate-400">Tempat:</span> <strong
                                                        class="text-slate-800 dark:text-white"
                                                        x-text="detailItem.tempat"></strong></div>
                                                <div><span class="text-slate-400">Asal Undangan:</span> <strong
                                                        class="text-slate-800 dark:text-white"
                                                        x-text="detailItem.asal_undangan"></strong></div>
                                            </div>
                                            <template x-if="detailItem.unsur_peserta">
                                                <div class="p-2.5 rounded-xl bg-sky-50/70 dark:bg-zinc-800/70">
                                                    <div class="text-[11px] text-sky-700 font-bold mb-0.5">Keterangan
                                                        Tambahan Surat</div>
                                                    <div class="text-slate-700 dark:text-zinc-200 whitespace-pre-line"
                                                        x-text="detailItem.unsur_peserta"></div>
                                                </div>
                                            </template>
                                            <div
                                                class="p-2.5 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200/70">
                                                <div class="text-[11px] text-amber-700 font-bold mb-0.5">Instruksi
                                                    Disposisi</div>
                                                <div class="text-amber-900 dark:text-amber-200 font-semibold"
                                                    x-text="detailItem.instruksi"></div>
                                            </div>
                                            <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                                                <div class="text-[11px] text-slate-400 mb-1">Penerima Disposisi</div>
                                                <div class="flex flex-wrap gap-1.5">
                                                    <template x-for="nama in detailItem.disposisi"
                                                        :key="nama">
                                                        <span
                                                            class="px-2 py-0.5 rounded-lg bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 text-[11px] font-semibold text-slate-700 dark:text-zinc-200"
                                                            x-text="nama"></span>
                                                    </template>
                                                </div>
                                            </div>
                                            <template x-if="detailItem.lampiran">
                                                <a :href="detailItem.lampiran" target="_blank"
                                                    class="w-full py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold flex items-center justify-center gap-2 transition">
                                                    <i class="fa-solid fa-file-pdf"></i>
                                                    <span>Lihat Surat Undangan</span>
                                                </a>
                                            </template>
                                        </x-mobile.detail-modal>
                                    </template>
                                </div>
                            @endif
                            <template x-if="detailItem">
                                <x-mobile.detail-modal show="detailItem" close="detailItem = null"
                                    badge="x:detailItem.badge" title="x:detailItem.judul">
                                    <div class="grid grid-cols-2 gap-2">
                                        <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                                            <div class="text-[11px] text-slate-400">Nomor Surat</div>
                                            <div class="font-bold text-slate-800 dark:text-white"
                                                x-text="detailItem.nomor_surat"></div>
                                        </div>
                                        <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                                            <div class="text-[11px] text-slate-400">Tanggal &amp; Sifat</div>
                                            <div class="font-bold text-slate-800 dark:text-white"
                                                x-text="detailItem.tanggal_surat + ' • ' + detailItem.sifat_surat">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70 space-y-1">
                                        <div><span class="text-slate-400">Tanggal:</span> <strong
                                                class="text-slate-800 dark:text-white"
                                                x-text="detailItem.tanggal"></strong></div>
                                        <div><span class="text-slate-400">Waktu:</span> <strong
                                                class="text-slate-800 dark:text-white"
                                                x-text="detailItem.jam"></strong></div>
                                        <div><span class="text-slate-400">Tempat:</span> <strong
                                                class="text-slate-800 dark:text-white"
                                                x-text="detailItem.tempat"></strong></div>
                                        <div><span class="text-slate-400">Asal Undangan:</span> <strong
                                                class="text-slate-800 dark:text-white"
                                                x-text="detailItem.asal_undangan"></strong></div>
                                    </div>
                                    <template x-if="detailItem.unsur_peserta">
                                        <div class="p-2.5 rounded-xl bg-sky-50/70 dark:bg-zinc-800/70">
                                            <div class="text-[11px] text-sky-700 font-bold mb-0.5">Keterangan Tambahan
                                                Surat</div>
                                            <div class="text-slate-700 dark:text-zinc-200 whitespace-pre-line"
                                                x-text="detailItem.unsur_peserta"></div>
                                        </div>
                                    </template>
                                    <div
                                        class="p-2.5 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200/70">
                                        <div class="text-[11px] text-amber-700 font-bold mb-0.5">Instruksi Disposisi
                                        </div>
                                        <div class="text-amber-900 dark:text-amber-200 font-semibold"
                                            x-text="detailItem.instruksi"></div>
                                    </div>
                                    <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                                        <div class="text-[11px] text-slate-400 mb-1">Penerima Disposisi</div>
                                        <div class="flex flex-wrap gap-1.5">
                                            <template x-for="nama in detailItem.disposisi" :key="nama">
                                                <span
                                                    class="px-2 py-0.5 rounded-lg bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 text-[11px] font-semibold text-slate-700 dark:text-zinc-200"
                                                    x-text="nama"></span>
                                            </template>
                                        </div>
                                    </div>
                                    <template x-if="detailItem.lampiran">
                                        <a :href="detailItem.lampiran" target="_blank"
                                            class="w-full py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold flex items-center justify-center gap-2 transition">
                                            <i class="fa-solid fa-file-pdf"></i>
                                            <span>Lihat Surat Undangan</span>
                                        </a>
                                    </template>
                                </x-mobile.detail-modal>
                            </template>
                        </div>
                    @endforeach
                    <template x-if="detailItem">
                        <x-mobile.detail-modal show="detailItem" close="detailItem = null" badge="x:detailItem.badge"
                            title="x:detailItem.judul">
                            <div class="grid grid-cols-2 gap-2">
                                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                                    <div class="text-[11px] text-slate-400">Nomor Surat</div>
                                    <div class="font-bold text-slate-800 dark:text-white"
                                        x-text="detailItem.nomor_surat"></div>
                                </div>
                                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                                    <div class="text-[11px] text-slate-400">Tanggal &amp; Sifat</div>
                                    <div class="font-bold text-slate-800 dark:text-white"
                                        x-text="detailItem.tanggal_surat + ' • ' + detailItem.sifat_surat"></div>
                                </div>
                            </div>
                            <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70 space-y-1">
                                <div><span class="text-slate-400">Tanggal:</span> <strong
                                        class="text-slate-800 dark:text-white" x-text="detailItem.tanggal"></strong>
                                </div>
                                <div><span class="text-slate-400">Waktu:</span> <strong
                                        class="text-slate-800 dark:text-white" x-text="detailItem.jam"></strong></div>
                                <div><span class="text-slate-400">Tempat:</span> <strong
                                        class="text-slate-800 dark:text-white" x-text="detailItem.tempat"></strong>
                                </div>
                                <div><span class="text-slate-400">Asal Undangan:</span> <strong
                                        class="text-slate-800 dark:text-white"
                                        x-text="detailItem.asal_undangan"></strong></div>
                            </div>
                            <template x-if="detailItem.unsur_peserta">
                                <div class="p-2.5 rounded-xl bg-sky-50/70 dark:bg-zinc-800/70">
                                    <div class="text-[11px] text-sky-700 font-bold mb-0.5">Keterangan Tambahan Surat
                                    </div>
                                    <div class="text-slate-700 dark:text-zinc-200 whitespace-pre-line"
                                        x-text="detailItem.unsur_peserta"></div>
                                </div>
                            </template>
                            <div class="p-2.5 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200/70">
                                <div class="text-[11px] text-amber-700 font-bold mb-0.5">Instruksi Disposisi</div>
                                <div class="text-amber-900 dark:text-amber-200 font-semibold"
                                    x-text="detailItem.instruksi"></div>
                            </div>
                            <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                                <div class="text-[11px] text-slate-400 mb-1">Penerima Disposisi</div>
                                <div class="flex flex-wrap gap-1.5">
                                    <template x-for="nama in detailItem.disposisi" :key="nama">
                                        <span
                                            class="px-2 py-0.5 rounded-lg bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 text-[11px] font-semibold text-slate-700 dark:text-zinc-200"
                                            x-text="nama"></span>
                                    </template>
                                </div>
                            </div>
                            <template x-if="detailItem.lampiran">
                                <a :href="detailItem.lampiran" target="_blank"
                                    class="w-full py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold flex items-center justify-center gap-2 transition">
                                    <i class="fa-solid fa-file-pdf"></i>
                                    <span>Lihat Surat Undangan</span>
                                </a>
                            </template>
                        </x-mobile.detail-modal>
                    </template>
                </div>
            @endif
        @endforeach
        <template x-if="detailItem">
            <x-mobile.detail-modal show="detailItem" close="detailItem = null" badge="x:detailItem.badge"
                title="x:detailItem.judul">
                <div class="grid grid-cols-2 gap-2">
                    <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                        <div class="text-[11px] text-slate-400">Nomor Surat</div>
                        <div class="font-bold text-slate-800 dark:text-white" x-text="detailItem.nomor_surat"></div>
                    </div>
                    <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                        <div class="text-[11px] text-slate-400">Tanggal &amp; Sifat</div>
                        <div class="font-bold text-slate-800 dark:text-white"
                            x-text="detailItem.tanggal_surat + ' • ' + detailItem.sifat_surat"></div>
                    </div>
                </div>
                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70 space-y-1">
                    <div><span class="text-slate-400">Tanggal:</span> <strong class="text-slate-800 dark:text-white"
                            x-text="detailItem.tanggal"></strong></div>
                    <div><span class="text-slate-400">Waktu:</span> <strong class="text-slate-800 dark:text-white"
                            x-text="detailItem.jam"></strong></div>
                    <div><span class="text-slate-400">Tempat:</span> <strong class="text-slate-800 dark:text-white"
                            x-text="detailItem.tempat"></strong></div>
                    <div><span class="text-slate-400">Asal Undangan:</span> <strong
                            class="text-slate-800 dark:text-white" x-text="detailItem.asal_undangan"></strong></div>
                </div>
                <template x-if="detailItem.unsur_peserta">
                    <div class="p-2.5 rounded-xl bg-sky-50/70 dark:bg-zinc-800/70">
                        <div class="text-[11px] text-sky-700 font-bold mb-0.5">Keterangan Tambahan Surat</div>
                        <div class="text-slate-700 dark:text-zinc-200 whitespace-pre-line"
                            x-text="detailItem.unsur_peserta"></div>
                    </div>
                </template>
                <div class="p-2.5 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200/70">
                    <div class="text-[11px] text-amber-700 font-bold mb-0.5">Instruksi Disposisi</div>
                    <div class="text-amber-900 dark:text-amber-200 font-semibold" x-text="detailItem.instruksi"></div>
                </div>
                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                    <div class="text-[11px] text-slate-400 mb-1">Penerima Disposisi</div>
                    <div class="flex flex-wrap gap-1.5">
                        <template x-for="nama in detailItem.disposisi" :key="nama">
                            <span
                                class="px-2 py-0.5 rounded-lg bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 text-[11px] font-semibold text-slate-700 dark:text-zinc-200"
                                x-text="nama"></span>
                        </template>
                    </div>
                </div>
                <template x-if="detailItem.lampiran">
                    <a :href="detailItem.lampiran" target="_blank"
                        class="w-full py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold flex items-center justify-center gap-2 transition">
                        <i class="fa-solid fa-file-pdf"></i>
                        <span>Lihat Surat Undangan</span>
                    </a>
                </template>
            </x-mobile.detail-modal>
        </template>

        <template x-if="detailItem">
            <x-mobile.detail-modal show="detailItem" close="detailItem = null" badge="x:detailItem.badge"
                title="x:detailItem.judul">
                <div class="grid grid-cols-2 gap-2">
                    <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                        <div class="text-[11px] text-slate-400">Nomor Surat</div>
                        <div class="font-bold text-slate-800 dark:text-white" x-text="detailItem.nomor_surat"></div>
                    </div>
                    <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                        <div class="text-[11px] text-slate-400">Tanggal &amp; Sifat</div>
                        <div class="font-bold text-slate-800 dark:text-white"
                            x-text="detailItem.tanggal_surat + ' • ' + detailItem.sifat_surat"></div>
                    </div>
                </div>
                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70 space-y-1">
                    <div><span class="text-slate-400">Tanggal:</span> <strong class="text-slate-800 dark:text-white"
                            x-text="detailItem.tanggal"></strong></div>
                    <div><span class="text-slate-400">Waktu:</span> <strong class="text-slate-800 dark:text-white"
                            x-text="detailItem.jam"></strong></div>
                    <div><span class="text-slate-400">Tempat:</span> <strong class="text-slate-800 dark:text-white"
                            x-text="detailItem.tempat"></strong></div>
                    <div><span class="text-slate-400">Asal Undangan:</span> <strong
                            class="text-slate-800 dark:text-white" x-text="detailItem.asal_undangan"></strong></div>
                </div>
                <template x-if="detailItem.unsur_peserta">
                    <div class="p-2.5 rounded-xl bg-sky-50/70 dark:bg-zinc-800/70">
                        <div class="text-[11px] text-sky-700 font-bold mb-0.5">Keterangan Tambahan Surat</div>
                        <div class="text-slate-700 dark:text-zinc-200 whitespace-pre-line"
                            x-text="detailItem.unsur_peserta"></div>
                    </div>
                </template>
                <div class="p-2.5 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200/70">
                    <div class="text-[11px] text-amber-700 font-bold mb-0.5">Instruksi Disposisi</div>
                    <div class="text-amber-900 dark:text-amber-200 font-semibold" x-text="detailItem.instruksi"></div>
                </div>
                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                    <div class="text-[11px] text-slate-400 mb-1">Penerima Disposisi</div>
                    <div class="flex flex-wrap gap-1.5">
                        <template x-for="nama in detailItem.disposisi" :key="nama">
                            <span
                                class="px-2 py-0.5 rounded-lg bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 text-[11px] font-semibold text-slate-700 dark:text-zinc-200"
                                x-text="nama"></span>
                        </template>
                    </div>
                </div>
                <template x-if="detailItem.lampiran">
                    <a :href="detailItem.lampiran" target="_blank"
                        class="w-full py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold flex items-center justify-center gap-2 transition">
                        <i class="fa-solid fa-file-pdf"></i>
                        <span>Lihat Surat Undangan</span>
                    </a>
                </template>
            </x-mobile.detail-modal>
        </template>

        <template x-if="detailItem">
            <x-mobile.detail-modal show="detailItem" close="detailItem = null" badge="x:detailItem.badge"
                title="x:detailItem.judul">
                <div class="grid grid-cols-2 gap-2">
                    <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                        <div class="text-[11px] text-slate-400">Nomor Surat</div>
                        <div class="font-bold text-slate-800 dark:text-white" x-text="detailItem.nomor_surat"></div>
                    </div>
                    <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                        <div class="text-[11px] text-slate-400">Tanggal &amp; Sifat</div>
                        <div class="font-bold text-slate-800 dark:text-white"
                            x-text="detailItem.tanggal_surat + ' • ' + detailItem.sifat_surat"></div>
                    </div>
                </div>
                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70 space-y-1">
                    <div><span class="text-slate-400">Tanggal:</span> <strong class="text-slate-800 dark:text-white"
                            x-text="detailItem.tanggal"></strong></div>
                    <div><span class="text-slate-400">Waktu:</span> <strong class="text-slate-800 dark:text-white"
                            x-text="detailItem.jam"></strong></div>
                    <div><span class="text-slate-400">Tempat:</span> <strong class="text-slate-800 dark:text-white"
                            x-text="detailItem.tempat"></strong></div>
                    <div><span class="text-slate-400">Asal Undangan:</span> <strong
                            class="text-slate-800 dark:text-white" x-text="detailItem.asal_undangan"></strong></div>
                </div>
                <template x-if="detailItem.unsur_peserta">
                    <div class="p-2.5 rounded-xl bg-sky-50/70 dark:bg-zinc-800/70">
                        <div class="text-[11px] text-sky-700 font-bold mb-0.5">Keterangan Tambahan Surat</div>
                        <div class="text-slate-700 dark:text-zinc-200 whitespace-pre-line"
                            x-text="detailItem.unsur_peserta"></div>
                    </div>
                </template>
                <div class="p-2.5 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200/70">
                    <div class="text-[11px] text-amber-700 font-bold mb-0.5">Instruksi Disposisi</div>
                    <div class="text-amber-900 dark:text-amber-200 font-semibold" x-text="detailItem.instruksi"></div>
                </div>
                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                    <div class="text-[11px] text-slate-400 mb-1">Penerima Disposisi</div>
                    <div class="flex flex-wrap gap-1.5">
                        <template x-for="nama in detailItem.disposisi" :key="nama">
                            <span
                                class="px-2 py-0.5 rounded-lg bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 text-[11px] font-semibold text-slate-700 dark:text-zinc-200"
                                x-text="nama"></span>
                        </template>
                    </div>
                </div>
                <template x-if="detailItem.lampiran">
                    <a :href="detailItem.lampiran" target="_blank"
                        class="w-full py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold flex items-center justify-center gap-2 transition">
                        <i class="fa-solid fa-file-pdf"></i>
                        <span>Lihat Surat Undangan</span>
                    </a>
                </template>
            </x-mobile.detail-modal>
        </template>
    </div>
    <template x-if="detailItem">
        <x-mobile.detail-modal show="detailItem" close="detailItem = null" badge="x:detailItem.badge"
            title="x:detailItem.judul">
            <div class="grid grid-cols-2 gap-2">
                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                    <div class="text-[11px] text-slate-400">Nomor Surat</div>
                    <div class="font-bold text-slate-800 dark:text-white" x-text="detailItem.nomor_surat"></div>
                </div>
                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                    <div class="text-[11px] text-slate-400">Tanggal &amp; Sifat</div>
                    <div class="font-bold text-slate-800 dark:text-white"
                        x-text="detailItem.tanggal_surat + ' • ' + detailItem.sifat_surat"></div>
                </div>
            </div>
            <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70 space-y-1">
                <div><span class="text-slate-400">Tanggal:</span> <strong class="text-slate-800 dark:text-white"
                        x-text="detailItem.tanggal"></strong></div>
                <div><span class="text-slate-400">Waktu:</span> <strong class="text-slate-800 dark:text-white"
                        x-text="detailItem.jam"></strong></div>
                <div><span class="text-slate-400">Tempat:</span> <strong class="text-slate-800 dark:text-white"
                        x-text="detailItem.tempat"></strong></div>
                <div><span class="text-slate-400">Asal Undangan:</span> <strong class="text-slate-800 dark:text-white"
                        x-text="detailItem.asal_undangan"></strong></div>
            </div>
            <template x-if="detailItem.unsur_peserta">
                <div class="p-2.5 rounded-xl bg-sky-50/70 dark:bg-zinc-800/70">
                    <div class="text-[11px] text-sky-700 font-bold mb-0.5">Keterangan Tambahan Surat</div>
                    <div class="text-slate-700 dark:text-zinc-200 whitespace-pre-line"
                        x-text="detailItem.unsur_peserta"></div>
                </div>
            </template>
            <div class="p-2.5 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200/70">
                <div class="text-[11px] text-amber-700 font-bold mb-0.5">Instruksi Disposisi</div>
                <div class="text-amber-900 dark:text-amber-200 font-semibold" x-text="detailItem.instruksi"></div>
            </div>
            <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                <div class="text-[11px] text-slate-400 mb-1">Penerima Disposisi</div>
                <div class="flex flex-wrap gap-1.5">
                    <template x-for="nama in detailItem.disposisi" :key="nama">
                        <span
                            class="px-2 py-0.5 rounded-lg bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 text-[11px] font-semibold text-slate-700 dark:text-zinc-200"
                            x-text="nama"></span>
                    </template>
                </div>
            </div>
            <template x-if="detailItem.lampiran">
                <a :href="detailItem.lampiran" target="_blank"
                    class="w-full py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold flex items-center justify-center gap-2 transition">
                    <i class="fa-solid fa-file-pdf"></i>
                    <span>Lihat Surat Undangan</span>
                </a>
            </template>
        </x-mobile.detail-modal>
    </template>
</div>
