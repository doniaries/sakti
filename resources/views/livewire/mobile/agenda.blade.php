<div x-data="{ detailItem: null, previewSuratUrl: null }" class="pb-24">
    <x-mobile.page-header title="Agenda Kegiatan" subtitle="Jadwal kegiatan &amp; disposisi Anda">
        <x-slot:actions>
            @php
                $uAgenda = auth()->user();
                $canManageAgenda = $uAgenda && ($uAgenda->hasAnyRole(['super_admin', 'superadmin', 'admin', 'ajudan']) || str_contains(strtolower($uAgenda->jabatan_tim_kreatif?->value ?? ''), 'ajudan'));
            @endphp
            @if ($canManageAgenda)
                <a href="{{ route('mobile.agenda.create') }}" wire:navigate.hover
                    class="shrink-0 whitespace-nowrap inline-flex items-center gap-1 px-3 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold shadow-sm active:scale-95 transition-all cursor-pointer">
                    <span class="material-symbols-rounded text-[16px]">add</span>
                    <span>Tambah Agenda</span>
                </a>
            @endif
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
                    @include('livewire.mobile.agenda.modals.detail-agenda')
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
                            $delegasiNotes = $item->disposisis
                                ->pluck('instruksi')
                                ->filter(fn ($t) => str_contains((string) $t, '(menggantikan '))
                                ->unique()
                                ->values();
                            $detailPayload = [
                                'id' => $item->id,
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
                                'delegasi' => $delegasiNotes->all(),
                                'lampiran' => $item->lampiran_file ? asset('storage/' . $item->lampiran_file) : null,
                                'disposisi' => $item->disposisis
                                    ->map(function ($d) {
                                        $nama = $d->user?->name;
                                        if (! $nama) {
                                            return null;
                                        }
                                        $ins = (string) ($d->instruksi ?? '');
                                        if (preg_match('/\(menggantikan ([^)]+)\)/i', $ins, $m)) {
                                            return "{$nama} (menggantikan {$m[1]})";
                                        }
                                        return $nama;
                                    })
                                    ->filter()
                                    ->values()
                                    ->all(),
                            ];
                            $endDate = ($item->tanggal_selesai ?? $item->tanggal)?->copy();
                            $isSelesai = false;
                            if ($endDate) {
                                $endTime =
                                    !$item->sampai_selesai && $item->jam_selesai
                                        ? substr((string) $item->jam_selesai, 0, 5)
                                        : '23:59';
                                $isSelesai = \Illuminate\Support\Carbon::parse(
                                    $endDate->format('Y-m-d') . ' ' . $endTime,
                                )->isPast();
                            }
                        @endphp
                        <div @click="detailItem = {{ Js::from($detailPayload) }}"
                            class="rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 p-4 space-y-2 shadow-sm cursor-pointer active:scale-[0.99] transition {{ $section['cardClass'] }}">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2 min-w-0">
                                    @if ($isSelesai)
                                        <span
                                            class="px-2 py-0.5 rounded-md text-xs font-extrabold bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">
                                            Selesai
                                        </span>
                                    @else
                                        <span
                                            class="px-2 py-0.5 rounded-md text-xs font-extrabold {{ $section['badgeClass'] }}">
                                            {{ $section['badge'] }}
                                        </span>
                                    @endif
                                    <span class="text-xs font-extrabold text-slate-900 dark:text-white truncate">
                                        {{ $item->tanggal?->translatedFormat('d M Y') }} • {{ $jam }}
                                    </span>
                                    <template x-if="detailItem">
                                    </template>
                                </div>
                                @php
                                    $canRemind =
                                        auth()
                                            ->user()
                                            ?->hasAnyRole(['ajudan', 'super_admin', 'sekretaris', 'admin', 'kabid']) ??
                                        false;
                                    $canManage =
                                        auth()
                                            ->user()
                                            ?->hasAnyRole(['super_admin', 'superadmin', 'admin', 'ajudan']) ?? false;
                                @endphp
                                @if ($canRemind || $canManage)
                                    <div class="flex items-center gap-1 shrink-0" @click.stop>
                                        @if ($canRemind)
                                            <button type="button" title="Ingatkan Agenda"
                                                @click="$dispatch('open-remind-confirm', { id: {{ $item->id }}, title: @js($item->judul) })"
                                                class="w-8 h-8 rounded-xl bg-amber-50 dark:bg-amber-900/30 hover:bg-amber-100 text-amber-600 dark:text-amber-400 flex items-center justify-center transition cursor-pointer">
                                                <span
                                                    class="material-symbols-rounded text-[18px]">notifications_active</span>
                                            </button>
                                        @endif
                                        @if ($canManage)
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
                                        @endif
                                        <template x-if="detailItem">
                                        </template>
                                    </div>
                                @endif
                                <template x-if="detailItem">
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
                                        </template>
                                    </div>
                                    @if ($item->asal_undangan)
                                        <div class="flex items-center gap-1.5"><span
                                                class="material-symbols-rounded text-[16px] text-slate-400">apartment</span><span>{{ $item->asal_undangan }}</span>
                                            <template x-if="detailItem">
                                            </template>
                                        </div>
                                    @endif
                                    <template x-if="detailItem">
                                    </template>
                                </div>
                                @if ($item->lampiran_file)
                                    @php
                                        $suratUrl = url('/media-file/' . ltrim((string) $item->lampiran_file, '/'));
                                    @endphp
                                    <button type="button" @click.stop="previewSuratUrl = '{{ $suratUrl }}'"
                                        class="shrink-0 inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-sky-50 dark:bg-sky-500/15 border border-sky-200 dark:border-sky-500/30 text-sky-700 dark:text-sky-300 hover:bg-sky-100 text-xs font-bold transition cursor-pointer">
                                        <span class="material-symbols-rounded text-[16px]">visibility</span>
                                        <span>Surat Undangan</span>
                                    </button>
                                @endif
                                <template x-if="detailItem">
                                </template>
                            </div>
                            @if ($sharedInstruksi)
                                <div
                                    class="rounded-lg bg-amber-50 dark:bg-amber-500/15 border border-amber-200/70 dark:border-amber-500/30 px-3 py-1.5 text-[13px] font-bold text-amber-800 dark:text-amber-300">
                                    Instruksi: {{ $sharedInstruksi }}
                                    <template x-if="detailItem">
                                    </template>
                                </div>
                            @endif
                            @if ($delegasiNotes->isNotEmpty())
                                <div
                                    class="rounded-lg bg-sky-50 dark:bg-sky-500/15 border border-sky-200/70 dark:border-sky-500/30 px-3 py-1.5 text-[12px] font-semibold text-sky-800 dark:text-sky-200 space-y-0.5">
                                    @foreach ($delegasiNotes as $catatanDelegasi)
                                        <div class="flex items-center gap-1.5">
                                            <span class="material-symbols-rounded text-[15px] text-sky-600 dark:text-sky-400 shrink-0">swap_horiz</span>
                                            <span>{{ $catatanDelegasi }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                            @if ($item->disposisis->isNotEmpty())
                                <div class="pt-1.5 border-t border-slate-100 dark:border-zinc-800 space-y-1.5">
                                    <div
                                        class="text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-zinc-500">
                                        Dihadiri Oleh ({{ $item->disposisis->count() }})
                                        <template x-if="detailItem">
                                        </template>
                                    </div>
                                    <div class="flex flex-wrap gap-1.5">
                                        @if ($item->disposisis->count() >= 10)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-sky-50 dark:bg-sky-900/30 border border-sky-200/70 dark:border-sky-800 text-xs font-bold text-sky-700 dark:text-sky-300">
                                                <span class="material-symbols-rounded text-[15px]">groups</span>
                                                <span>Semua Pegawai ({{ $item->disposisis->count() }})</span>
                                            </span>
                                        @else
                                            @foreach ($item->disposisis as $disp)
                                                @php
                                                    $penggantiDari = null;
                                                    if (preg_match('/\(menggantikan ([^)]+)\)/i', (string) ($disp->instruksi ?? ''), $mDisp)) {
                                                        $penggantiDari = $mDisp[1];
                                                    }
                                                @endphp
                                                <span
                                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg {{ $penggantiDari ? 'bg-sky-50 dark:bg-sky-900/30 border border-sky-200/70 dark:border-sky-800 text-sky-800 dark:text-sky-200' : 'bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200' }} text-xs font-semibold">
                                                    <span
                                                        class="material-symbols-rounded text-[14px] text-sky-500">{{ $penggantiDari ? 'swap_horiz' : 'person' }}</span>
                                                    <span>{{ $disp->user?->name ?? 'Pegawai' }}</span>
                                                    @if ($penggantiDari)
                                                        <span class="text-[11px] font-normal text-sky-700 dark:text-sky-300">(menggantikan {{ $penggantiDari }})</span>
                                                    @endif
                                                </span>
                                            @endforeach
                                        @endif
                                        <template x-if="detailItem">
                                        </template>
                                    </div>
                                    <template x-if="detailItem">
                                    </template>
                                </div>
                            @endif
                            <template x-if="detailItem">
                            </template>
                        </div>
                    @endforeach
                    <template x-if="detailItem">
                    </template>
                </div>
            @endif
        @endforeach
        <template x-if="detailItem">
        </template>

        <template x-if="detailItem">
        </template>

        <template x-if="detailItem">
        </template>
    </div>
    <template x-if="detailItem">
        @include('livewire.mobile.agenda.modals.detail-agenda')
    </template>

    <div x-data="{ open: false, agendaId: null, agendaTitle: '' }"
        @open-remind-confirm.window="open = true; agendaId = $event.detail.id; agendaTitle = $event.detail.title"
        x-show="open" x-cloak
        class="fixed inset-0 z-[9999] bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 pb-24 sm:pb-4">
        <div @click.outside="open = false"
            class="w-full max-w-sm rounded-3xl bg-white dark:bg-zinc-900 p-5 shadow-2xl text-center space-y-3">
            <div
                class="w-12 h-12 rounded-2xl bg-amber-50 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400 flex items-center justify-center mx-auto">
                <span class="material-symbols-rounded text-2xl">notifications_active</span>
            </div>
            <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Kirim Pengingat Agenda?</h3>
            <p class="text-xs text-slate-600 dark:text-zinc-300 leading-relaxed">
                Notifikasi pengingat untuk <strong x-text="agendaTitle"></strong> akan dikirim ke perangkat pegawai.
            </p>
            <div class="grid grid-cols-2 gap-2 pt-1">
                <button type="button" @click="open = false"
                    class="py-2.5 rounded-xl bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200 text-xs font-bold cursor-pointer">
                    Batal
                </button>
                <button type="button" @click="$wire.ingatkanAgenda(agendaId); open = false"
                    class="py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold cursor-pointer">
                    Ya, Kirim
                </button>
            </div>
        </div>
    </div>

<!-- In-App Preview Modal Surat Undangan -->
<template x-if="previewSuratUrl">
    <div @click.self="previewSuratUrl = null"
        class="fixed inset-0 z-50 bg-slate-950/75 backdrop-blur-xs flex items-center justify-center p-3 sm:p-6">
        <div class="w-full max-w-2xl bg-white dark:bg-zinc-900 rounded-2xl overflow-hidden shadow-2xl border border-slate-200 dark:border-zinc-700 flex flex-col max-h-[88vh]">
            <div class="px-4 py-3 border-b border-slate-200 dark:border-zinc-800 flex items-center justify-between gap-2">
                <span class="text-sm font-extrabold text-slate-900 dark:text-white">Preview Surat Undangan</span>
                <div class="flex items-center gap-2">
                    <a :href="previewSuratUrl" download
                        class="px-3 py-1.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold inline-flex items-center gap-1">
                        <span class="material-symbols-rounded text-[15px]">download</span>
                        <span>Unduh</span>
                    </a>
                    <button type="button" @click="previewSuratUrl = null"
                        class="w-8 h-8 rounded-full bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300 font-bold cursor-pointer">&times;</button>
                </div>
            </div>
            <div class="flex-1 overflow-auto bg-slate-100 dark:bg-zinc-950 p-2 flex items-center justify-center">
                <template x-if="/\.(jpe?g|png|webp)(\?|$)/i.test(previewSuratUrl)">
                    <img :src="previewSuratUrl" alt="Surat Undangan" class="max-w-full max-h-[72vh] rounded-lg object-contain">
                </template>
                <template x-if="!/\.(jpe?g|png|webp)(\?|$)/i.test(previewSuratUrl)">
                    <iframe :src="previewSuratUrl" class="w-full h-[72vh] rounded-lg bg-white border-0"></iframe>
                </template>
            </div>
        </div>
    </div>
</template>
</div>
