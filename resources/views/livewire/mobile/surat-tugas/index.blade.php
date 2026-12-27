<div class="pb-24" x-data="{ previewPdfUrl: null, pdfLoading: false }">
    <x-mobile.page-header title="Surat Tugas" subtitle="Daftar Penugasan Tim Kreatif">
        @if ($canCreate)
            <x-slot:actions>
                <a href="{{ route('mobile.surat-tugas.create') }}" wire:navigate.hover
                    class="shrink-0 whitespace-nowrap inline-flex items-center gap-1 px-3 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold shadow-sm active:scale-95 transition-all">
                    <span class="material-symbols-rounded text-[16px]">add</span>
                    <span>Buat Surat Tugas</span>
                </a>
            </x-slot:actions>
        @endif
    </x-mobile.page-header>

    <div class="p-4 space-y-3">
        @if ($canCreate)
            <div x-data="{
                    draftKey: 'sakti_surat_tugas_draft_{{ auth()->id() }}',
                    draft: null,
                    init() {
                        try {
                            const raw = localStorage.getItem(this.draftKey);
                            if (raw) {
                                const parsed = JSON.parse(raw);
                                if (parsed && (parsed.perihal_surat_undangan || parsed.tempat_acara || parsed.dasar_surat_undangan || (Array.isArray(parsed.pegawai_ids) && parsed.pegawai_ids.length))) {
                                    this.draft = parsed;
                                }
                            }
                        } catch (e) {}
                    },
                    removeDraft() {
                        localStorage.removeItem(this.draftKey);
                        this.draft = null;
                    }
                }"
                x-show="draft" x-cloak
                class="rounded-2xl bg-amber-50/90 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 p-3.5 shadow-xs space-y-2">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <span class="inline-block px-2 py-0.5 rounded-full bg-amber-200/80 dark:bg-amber-500/25 text-amber-900 dark:text-amber-200 text-[10px] font-extrabold uppercase tracking-wider mb-1">
                            Draft Belum Selesai
                        </span>
                        <div class="text-sm font-bold text-zinc-900 dark:text-zinc-100 truncate"
                            x-text="draft?.perihal_surat_undangan || 'Surat Tugas (Tanpa Judul)'"></div>
                        <div class="text-xs text-zinc-600 dark:text-zinc-400 truncate mt-0.5"
                            x-text="[draft?.tanggal_acara, draft?.jam_acara ? draft.jam_acara + ' WIB' : null, draft?.tempat_acara].filter(Boolean).join(' • ') || 'Ketuk Lanjutkan Edit untuk melengkapi isian'"></div>
                    </div>
                </div>
                <div class="flex items-center gap-2 pt-1">
                    <a href="{{ route('mobile.surat-tugas.create') }}" wire:navigate.hover
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold transition-colors">
                        <i class="fa-solid fa-pen-to-square"></i>
                        <span>Lanjutkan Edit</span>
                    </a>
                    <button type="button" @click="removeDraft()"
                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-white dark:bg-zinc-900 border border-rose-200 dark:border-rose-800 text-rose-600 dark:text-rose-400 text-xs font-semibold hover:bg-rose-50 dark:hover:bg-rose-500/10">
                        <i class="fa-solid fa-trash-can"></i>
                        <span>Hapus Draft</span>
                    </button>
                </div>
            </div>
        @endif

        {{-- Ringkasan Penugasan Pribadi --}}
        <div class="grid grid-cols-2 gap-2.5">
            <div
                class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 p-3 flex items-center gap-3 shadow-xs">
                <div
                    class="w-9 h-9 rounded-xl bg-teal-50 dark:bg-teal-500/15 text-teal-600 dark:text-teal-400 flex items-center justify-center shrink-0">
                    <span class="material-symbols-rounded text-[20px]">task</span>
                </div>
                <div class="min-w-0">
                    <div class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
                        Tugas Saya</div>
                    <div class="text-base font-extrabold text-zinc-900 dark:text-zinc-100 leading-tight">
                        {{ $myTotalTerbit }} <span class="text-[13px] font-medium text-zinc-500">kali</span></div>
                </div>
            </div>
            <div
                class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 p-3 flex items-center gap-3 shadow-xs">
                <div
                    class="w-9 h-9 rounded-xl bg-sky-50 dark:bg-sky-500/15 text-sky-600 dark:text-sky-400 flex items-center justify-center shrink-0">
                    <span class="material-symbols-rounded text-[20px]">calendar_month</span>
                </div>
                <div class="min-w-0">
                    <div class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
                        Bulan Ini</div>
                    <div class="text-base font-extrabold text-zinc-900 dark:text-zinc-100 leading-tight">
                        {{ $myBulanIni }} <span class="text-[13px] font-medium text-zinc-500">kali</span></div>
                </div>
            </div>
        </div>

        {{-- Tab Switcher Daftar Surat Tugas vs Keikutsertaan Pegawai --}}
        @if ($canCreate)
            <div class="grid grid-cols-2 gap-1.5 p-1 rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 shadow-xs">
                <button type="button" wire:click="$set('activeTab', 'daftar')"
                    class="h-9 rounded-xl text-xs font-bold transition cursor-pointer {{ $activeTab === 'daftar' ? 'bg-teal-600 text-white shadow-xs' : 'text-zinc-600 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800' }}">
                    Daftar Surat Tugas
                </button>
                <button type="button" wire:click="$set('activeTab', 'keikutsertaan')"
                    class="h-9 rounded-xl text-xs font-bold transition cursor-pointer flex items-center justify-center gap-1.5 {{ $activeTab === 'keikutsertaan' ? 'bg-teal-600 text-white shadow-xs' : 'text-zinc-600 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800' }}">
                    <span>Keikutsertaan Pegawai</span>
                    @if ($belumPernahCount > 0)
                        <span class="px-1.5 py-0.2 rounded-full text-[10px] font-extrabold {{ $activeTab === 'keikutsertaan' ? 'bg-white text-teal-700' : 'bg-rose-500 text-white' }}">
                            {{ $belumPernahCount }}
                        </span>
                    @endif
                </button>
            </div>
        @endif

        @if ($canCreate && $activeTab === 'keikutsertaan')
            <div class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 p-3.5 space-y-3 shadow-xs">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h3 class="text-xs font-extrabold text-zinc-900 dark:text-zinc-100">Pemerataan Keikutsertaan Acara</h3>
                        <p class="text-[11px] text-zinc-500 dark:text-zinc-400">Diurutkan dari yang belum pernah ikut agar pembagian merata</p>
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-1.5">
                    <button type="button" wire:click="$set('filterIkut', 'semua')"
                        class="py-1.5 px-2 rounded-xl text-[11px] font-bold border transition cursor-pointer {{ $filterIkut === 'semua' ? 'bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-900 border-zinc-900' : 'bg-zinc-50 dark:bg-zinc-950 text-zinc-600 dark:text-zinc-300 border-zinc-200 dark:border-zinc-800' }}">
                        Semua ({{ $belumPernahCount + $sudahIkutCount }})
                    </button>
                    <button type="button" wire:click="$set('filterIkut', 'belum')"
                        class="py-1.5 px-2 rounded-xl text-[11px] font-bold border transition cursor-pointer {{ $filterIkut === 'belum' ? 'bg-rose-600 text-white border-rose-600' : 'bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 border-rose-200 dark:border-rose-800' }}">
                        Belum Pernah ({{ $belumPernahCount }})
                    </button>
                    <button type="button" wire:click="$set('filterIkut', 'sudah')"
                        class="py-1.5 px-2 rounded-xl text-[11px] font-bold border transition cursor-pointer {{ $filterIkut === 'sudah' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800' }}">
                        Sudah Ikut ({{ $sudahIkutCount }})
                    </button>
                </div>

                <input type="text" wire:model.live.debounce.250ms="searchPegawai" placeholder="Cari nama pegawai atau bidang..."
                    class="w-full h-9 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-3 text-xs text-zinc-900 dark:text-zinc-100 outline-none focus:border-teal-500">

                <div class="space-y-1.5 max-h-[60vh] overflow-y-auto pr-0.5">
                    @forelse ($rekapKeikutsertaan as $pg)
                        <div wire:key="rekap-st-{{ $pg['id'] }}"
                            class="flex items-center justify-between gap-2.5 p-2.5 rounded-xl border {{ $pg['total'] === 0 ? 'bg-rose-50/60 dark:bg-rose-950/20 border-rose-200/80 dark:border-rose-900/50' : 'bg-zinc-50/70 dark:bg-zinc-950/60 border-zinc-200/70 dark:border-zinc-800' }}">
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-zinc-900 dark:text-zinc-100 truncate">{{ $pg['name'] }}</div>
                                <div class="text-[11px] text-zinc-500 dark:text-zinc-400 truncate">
                                    {{ $pg['tim_kreatif'] }} • {{ $pg['bidang'] }}
                                    @if ($pg['terakhir'])
                                        • Terakhir: {{ $pg['terakhir'] }}
                                    @endif
                                </div>
                            </div>
                            @if ($pg['total'] === 0)
                                <span class="shrink-0 px-2.5 py-1 rounded-full bg-rose-600 text-white text-[10px] font-extrabold">
                                    Belum Pernah
                                </span>
                            @else
                                <span class="shrink-0 px-2.5 py-1 rounded-full bg-emerald-100 dark:bg-emerald-900/50 text-emerald-800 dark:text-emerald-200 text-[10px] font-extrabold">
                                    {{ $pg['total'] }}x ikut
                                </span>
                            @endif
                        </div>
                    @empty
                        <p class="text-xs text-zinc-500 dark:text-zinc-400 text-center py-4">Tidak ada pegawai yang sesuai filter.</p>
                    @endforelse
                </div>
            </div>
        @else
        @if (session('success'))
            <div
                class="rounded-xl bg-emerald-50 dark:bg-emerald-500/15 border border-emerald-200 dark:border-emerald-800 px-3.5 py-2.5 text-xs font-semibold text-emerald-700 dark:text-emerald-300">
                {{ session('success') }}
            </div>
        @endif

        {{-- Filter Jenis Surat Tugas (Semua / Tim Kreatif / Biasa) --}}
        <div class="grid grid-cols-3 gap-1.5">
            <button type="button" wire:click="$set('filterJenis', 'semua')"
                class="py-1.5 px-2 rounded-xl text-[11px] font-bold border transition cursor-pointer {{ $filterJenis === 'semua' ? 'bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-900 border-zinc-900' : 'bg-white dark:bg-zinc-900 text-zinc-600 dark:text-zinc-300 border-zinc-200 dark:border-zinc-800' }}">
                Semua ({{ $countSemua }})
            </button>
            <button type="button" wire:click="$set('filterJenis', 'tim_kreatif')"
                class="py-1.5 px-2 rounded-xl text-[11px] font-bold border transition cursor-pointer {{ $filterJenis === 'tim_kreatif' ? 'bg-teal-600 text-white border-teal-600' : 'bg-teal-50/70 dark:bg-teal-950/30 text-teal-700 dark:text-teal-300 border-teal-200/80 dark:border-teal-800' }}">
                Tim Kreatif ({{ $countTimKreatif }})
            </button>
            <button type="button" wire:click="$set('filterJenis', 'biasa')"
                class="py-1.5 px-2 rounded-xl text-[11px] font-bold border transition cursor-pointer {{ $filterJenis === 'biasa' ? 'bg-sky-600 text-white border-sky-600' : 'bg-sky-50/70 dark:bg-sky-950/30 text-sky-700 dark:text-sky-300 border-sky-200/80 dark:border-sky-800' }}">
                Biasa ({{ $countBiasa }})
            </button>
        </div>

        @forelse ($suratTugasList as $surat)
            <div wire:key="surat-tugas-{{ $surat->id }}" wire:click="showDetail({{ $surat->id }})"
                class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 p-4 space-y-2.5 shadow-xs cursor-pointer active:scale-[0.99] transition">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="text-[13px] font-mono text-zinc-500 dark:text-zinc-400">
                                {{ $surat->nomor_surat ?? 'Draft' }}</span>
                            @if (str_contains((string) $surat->nomor_surat, '/TK/'))
                                <span class="px-1.5 py-0.5 rounded-md bg-teal-50 dark:bg-teal-500/15 text-teal-700 dark:text-teal-300 text-[10px] font-bold">
                                    Tim Kreatif
                                </span>
                            @else
                                <span class="px-1.5 py-0.5 rounded-md bg-sky-50 dark:bg-sky-500/15 text-sky-700 dark:text-sky-300 text-[10px] font-bold">
                                    Biasa
                                </span>
                            @endif
                        </div>
                        <h3 class="text-sm font-bold text-zinc-900 dark:text-zinc-100 leading-snug mt-0.5">
                            {{ $surat->nama_kegiatan }}</h3>
                    </div>
                    <span
                        class="shrink-0 px-2.5 py-0.5 rounded-full text-xs font-bold uppercase {{ $surat->status === 'terbit' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300' : ($surat->status === 'koreksi' ? 'bg-rose-600 text-white animate-pulse' : 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300') }}">
                        {{ $surat->status ?? 'draft' }}
                    </span>
                </div>

                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-zinc-600 dark:text-zinc-400">
                    <span><i
                            class="fa-regular fa-calendar mr-1 text-teal-600"></i>{{ $surat->tanggal_mulai?->format('d/m/Y') }}</span>
                    @if ($surat->jam_acara)
                        <span><i class="fa-regular fa-clock mr-1 text-teal-600"></i>{{ $surat->jam_acara }}</span>
                    @endif
                    @if ($surat->lokasi)
                        <span><i class="fa-solid fa-location-dot mr-1 text-teal-600"></i>{{ $surat->lokasi }}</span>
                    @endif
                </div>
                @if ($surat->created_at)
                    <div class="text-[13px] text-zinc-400 dark:text-zinc-500">
                        <i class="fa-regular fa-paper-plane mr-1"></i>Dibuat:
                        {{ $surat->created_at->format('d/m/Y H:i') }} WIB
                    </div>
                @endif
                @if (filled($surat->catatan_koreksi) && in_array($surat->status, ['koreksi', 'diajukan'], true))
                    <div class="px-3 py-2 rounded-xl {{ $surat->status === 'koreksi' ? 'bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-500/30 text-rose-700 dark:text-rose-300' : 'bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 text-amber-800 dark:text-amber-300' }} text-xs space-y-0.5">
                        <div>
                            <i class="fa-solid {{ $surat->status === 'koreksi' ? 'fa-circle-exclamation' : 'fa-rotate-right' }} mr-1"></i>
                            <strong>{{ $surat->status === 'koreksi' ? 'Dikembalikan / Koreksi:' : 'Pernah Dikembalikan • Diajukan Kembali:' }}</strong>
                            {{ $surat->catatan_koreksi }}
                        </div>
                    </div>
                @endif

                <div class="pt-2 grid {{ $surat->status === 'terbit' ? 'grid-cols-2' : 'grid-cols-3' }} gap-2" @click.stop>
                    @if ($surat->status === 'terbit')
                        <button type="button" @click.stop="$dispatch('open-pdf-preview', { url: '{{ route('surat-tugas.cetak-pdf', [$surat, 'preview' => 1]) }}', downloadUrl: '{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('mobile.surat-tugas.signed-pdf', now()->addMinutes(30), ['suratTugas' => $surat->id]) }}', waUrl: 'https://wa.me/?text={{ rawurlencode('Surat Tugas: ' . $surat->nama_kegiatan . ($surat->nomor_surat ? ' (' . $surat->nomor_surat . ')' : '') . "\n" . \Illuminate\Support\Facades\URL::temporarySignedRoute('mobile.surat-tugas.signed-pdf', now()->addDays(7), ['suratTugas' => $surat->id])) }}' })"
                            class="py-2.5 px-2 rounded-xl inline-flex items-center justify-center gap-1.5 bg-rose-50 dark:bg-rose-500/15 text-rose-700 dark:text-rose-300 border border-rose-200/70 dark:border-rose-500/30 text-xs font-bold active:scale-95 transition cursor-pointer whitespace-nowrap">
                            <span class="material-symbols-rounded text-[17px]">picture_as_pdf</span>
                            <span>Lihat PDF</span>
                        </button>
                        @if (auth()->user()?->canManageSuratTugas() || filled(auth()->user()?->jabatan_tim_kreatif))
                            <button type="button" wire:click="showDetail({{ $surat->id }})"
                                class="py-2.5 px-2 rounded-xl inline-flex items-center justify-center gap-1 bg-sky-50 dark:bg-sky-500/15 text-sky-700 dark:text-sky-300 border border-sky-200/70 dark:border-sky-500/30 text-xs font-bold active:scale-95 transition cursor-pointer whitespace-nowrap">
                                <span class="material-symbols-rounded text-[17px]">add_a_photo</span>
                                <span>Foto ({{ count($surat->dokumentasi_drive ?? []) }})</span>
                            </button>
                        @endif
                    @elseif (auth()->user()?->canManageSuratTugas())
                        <button type="button" @click.stop="$dispatch('open-pdf-preview', { url: '{{ route('surat-tugas.cetak-pdf', [$surat, 'preview' => 1]) }}' })" title="Preview Surat Tugas" aria-label="Preview Surat Tugas"
                            class="w-9 h-9 rounded-full inline-flex items-center justify-center bg-zinc-100 dark:bg-zinc-800 text-rose-600 dark:text-rose-400 active:scale-90 transition cursor-pointer">
                            <span class="material-symbols-rounded text-[19px]">visibility</span>
                        </button>
                        <a href="{{ route('mobile.surat-tugas.edit', $surat) }}" wire:navigate title="Edit Surat Tugas" aria-label="Edit Surat Tugas"
                            class="w-9 h-9 rounded-full inline-flex items-center justify-center bg-sky-50 dark:bg-sky-500/15 text-sky-700 dark:text-sky-300 active:scale-90 transition">
                            <span class="material-symbols-rounded text-[19px]">edit</span>
                        </a>
                        @if ($surat->status !== 'diajukan')
                            <button type="button"
                                @click.stop="$dispatch('open-kirim-confirm', { id: {{ $surat->id }} })"
                                class="inline-flex items-center gap-1.5 px-3.5 h-9 rounded-full bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold active:scale-95 transition cursor-pointer">
                                <span class="material-symbols-rounded text-[16px]">send</span>
                                <span>{{ $surat->status === 'koreksi' || filled($surat->catatan_koreksi) ? 'Ajukan Kembali' : 'Kirim' }}</span>
                            </button>
                        @endif
                    @endif
                    @if (auth()->user()?->canManageSuratTugas() && $surat->status !== 'terbit')
                        <button type="button" title="Hapus Surat Tugas" aria-label="Hapus Surat Tugas"
                            @click.prevent="$dispatch('sakti-confirm', { message: 'Yakin ingin menghapus surat tugas ini?', wireId: '{{ $this->getId() }}', method: 'hapus', params: [{{ $surat->id }}] })"
                            class="w-9 h-9 rounded-full inline-flex items-center justify-center bg-rose-50 dark:bg-rose-500/15 text-rose-600 dark:text-rose-400 active:scale-90 transition cursor-pointer">
                            <span class="material-symbols-rounded text-[19px]">delete</span>
                        </button>
                    @endif
                </div>
            </div>
        @empty
            <div
                class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 p-8 text-center">
                <i class="fa-solid fa-file-signature text-3xl text-zinc-300 dark:text-zinc-700 mb-2"></i>
                <p class="text-sm font-semibold text-zinc-700 dark:text-zinc-300">Belum ada Surat Tugas</p>
                <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1">Daftar surat tugas akan muncul di sini.</p>
            </div>
        @endforelse

        @if ($suratTugasList->hasPages())
            <div class="pt-2">
                {{ $suratTugasList->links() }}
            </div>
        @endif
        @endif
    </div>

    @if ($selectedSurat)
        <div x-data="{ open: false }" x-init="$nextTick(() => open = true);
        $watch('open', v => { if (!v) setTimeout(() => $wire.closeDetail(), 160); })">
            <x-mobile.rhoe-modal model="open" :title="$selectedSurat->nama_kegiatan" :subtitle="$selectedSurat->nomor_surat ?? 'Draft'">
                <div class="space-y-4">
                    @if (filled($selectedSurat->catatan_koreksi) && in_array($selectedSurat->status, ['koreksi', 'diajukan'], true))
                        <div
                            class="rounded-xl bg-amber-50 dark:bg-amber-500/15 border border-amber-200 dark:border-amber-800 p-3 text-xs text-amber-800 dark:text-amber-200">
                            <div class="font-bold mb-0.5"><i class="fa-solid fa-triangle-exclamation mr-1"></i> {{ $selectedSurat->status === 'koreksi' ? 'Catatan Pengembalian / Koreksi:' : 'Pernah Dikembalikan • Diajukan Kembali:' }}</div>
                            <div>{{ $selectedSurat->catatan_koreksi }}</div>
                        </div>
                    @endif

                    <div class="flex flex-wrap items-center gap-2 text-[13px]">
                        <span
                            class="px-2.5 py-0.5 rounded-full font-bold uppercase {{ $selectedSurat->status === 'terbit' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300' : 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300' }}">
                            {{ $selectedSurat->status ?? 'draft' }}
                        </span>
                        @if ($selectedSurat->creator)
                            <span class="text-zinc-500 dark:text-zinc-400">
                                Pengusul: <strong
                                    class="text-zinc-700 dark:text-zinc-200">{{ $selectedSurat->creator->name }}</strong>
                            </span>
                        @endif
                    </div>

                    <div class="grid grid-cols-2 gap-2 text-xs">
                        <div class="rounded-xl bg-slate-50 dark:bg-zinc-950/60 border border-slate-200/70 dark:border-zinc-800 p-2.5">
                            <div class="text-[11px] text-zinc-500 dark:text-zinc-400">Tanggal</div>
                            <div class="font-bold text-zinc-800 dark:text-zinc-200 mt-0.5">
                                {{ $selectedSurat->tanggal_mulai?->format('d/m/Y') }} -
                                {{ $selectedSurat->tanggal_selesai?->format('d/m/Y') }}</div>
                        </div>
                        <div class="rounded-xl bg-slate-50 dark:bg-zinc-950/60 border border-slate-200/70 dark:border-zinc-800 p-2.5">
                            <div class="text-[11px] text-zinc-500 dark:text-zinc-400">Jam Acara</div>
                            <div class="font-bold text-zinc-800 dark:text-zinc-200 mt-0.5">
                                {{ $selectedSurat->jam_acara ?: '-' }}</div>
                        </div>
                        <div class="col-span-2 rounded-xl bg-slate-50 dark:bg-zinc-950/60 border border-slate-200/70 dark:border-zinc-800 p-2.5">
                            <div class="text-[11px] text-zinc-500 dark:text-zinc-400">Lokasi</div>
                            <div class="font-bold text-zinc-800 dark:text-zinc-200 mt-0.5">
                                {{ $selectedSurat->lokasi ?: '-' }}</div>
                        </div>
                        <div class="col-span-2 rounded-xl bg-slate-50 dark:bg-zinc-950/60 border border-slate-200/70 dark:border-zinc-800 p-2.5">
                            <div class="text-[11px] text-zinc-500 dark:text-zinc-400">Dasar Surat</div>
                            <div class="font-bold text-zinc-800 dark:text-zinc-200 mt-0.5">
                                {{ $selectedSurat->dasar_surat_undangan ?: '-' }}</div>
                        </div>
                        @if (filled($selectedSurat->asal_surat_undangan) || $selectedSurat->tanggal_surat_undangan)
                            <div class="rounded-xl bg-slate-50 dark:bg-zinc-950/60 border border-slate-200/70 dark:border-zinc-800 p-2.5">
                                <div class="text-[11px] text-zinc-500 dark:text-zinc-400">Asal Surat</div>
                                <div class="font-bold text-zinc-800 dark:text-zinc-200 mt-0.5">
                                    {{ $selectedSurat->asal_surat_undangan ?: '-' }}</div>
                            </div>
                            <div class="rounded-xl bg-slate-50 dark:bg-zinc-950/60 border border-slate-200/70 dark:border-zinc-800 p-2.5">
                                <div class="text-[11px] text-zinc-500 dark:text-zinc-400">Tgl. Surat</div>
                                <div class="font-bold text-zinc-800 dark:text-zinc-200 mt-0.5">
                                    {{ $selectedSurat->tanggal_surat_undangan?->format('d/m/Y') ?: '-' }}</div>
                            </div>
                        @endif
                        @if (filled($selectedSurat->keterangan))
                            @php
                                $ketClean = preg_replace('/\s*:?\s*https?:\/\/drive\.google\.com[^\s)]+/i', '', (string) $selectedSurat->keterangan);
                                $ketItems = collect(preg_split('/\r?\n|\s+(?=\d+\.\s)/', trim($ketClean)))
                                    ->map(fn ($line) => trim(preg_replace('/^\d+\.\s*/', '', trim($line))))
                                    ->filter()
                                    ->values();
                            @endphp
                            <div class="col-span-2">
                                <div class="text-zinc-500 dark:text-zinc-400 mb-1">Keterangan</div>
                                <ol class="space-y-1.5 rounded-xl bg-zinc-50 dark:bg-zinc-950/60 border border-zinc-200/70 dark:border-zinc-800 p-3 text-xs text-zinc-800 dark:text-zinc-200">
                                    @foreach ($ketItems as $kIdx => $kText)
                                        <li class="flex items-start gap-2 leading-relaxed">
                                            <span class="font-extrabold text-teal-600 dark:text-teal-400 shrink-0">{{ $kIdx + 1 }}.</span>
                                            <span class="break-words">{{ $kText }}</span>
                                        </li>
                                    @endforeach
                                </ol>
                            </div>
                        @endif
                    </div>

                    @php
                        $pjNames = !empty($selectedSurat->penanggung_jawab_ids)
                            ? \App\Models\User::whereIn('id', $selectedSurat->penanggung_jawab_ids)->pluck('name')
                            : collect();
                    @endphp
                    @if ($pjNames->isNotEmpty())
                        <div>
                            <div class="text-xs font-semibold text-zinc-500 dark:text-zinc-400 mb-1.5">Penanggung Jawab
                                ({{ $pjNames->count() }})</div>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($pjNames as $pjName)
                                    <span
                                        class="px-2.5 py-1 rounded-lg bg-sky-50 dark:bg-sky-500/15 text-xs font-medium text-sky-700 dark:text-sky-300">{{ $pjName }}</span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if (filled($selectedSurat->bukti_surat_undangan))
                        <div>
                            <a href="{{ asset('storage/' . $selectedSurat->bukti_surat_undangan) }}" target="_blank"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-zinc-100 dark:bg-zinc-800 text-xs font-semibold text-zinc-700 dark:text-zinc-200">
                                <i class="fa-solid fa-paperclip text-sky-500"></i>
                                <span>Lihat Lampiran Undangan</span>
                            </a>
                        </div>
                    @endif

                    <div>
                        <div class="text-xs font-semibold text-zinc-500 dark:text-zinc-400 mb-1.5">Personil / Staf
                            ({{ $selectedSurat->pegawais->count() }})</div>
                        <div class="flex flex-wrap gap-1.5">
                            @forelse ($selectedSurat->pegawais as $p)
                                <span
                                    class="px-2.5 py-1 rounded-lg bg-zinc-100 dark:bg-zinc-800 text-xs font-medium text-zinc-700 dark:text-zinc-200">{{ $p->name }}</span>
                            @empty
                                <span class="text-xs text-zinc-400">Belum ada personil</span>
                            @endforelse
                        </div>
                    </div>

                    {{-- Dokumentasi Foto Google Drive (Tim Kreatif) --}}
                    @php
                        $bolehUploadDrive = auth()->user()?->canManageSuratTugas() || filled(auth()->user()?->jabatan_tim_kreatif);
                        $driveConnected = auth()->user()?->hasGoogleDriveConnected() ?? false;
                        $fotoList = is_array($selectedSurat->dokumentasi_drive) ? $selectedSurat->dokumentasi_drive : [];
                        $driveFolders = \App\Services\GoogleDriveEvidenceService::SURAT_TUGAS_DRIVE_FOLDERS;
                        $activeFolder = $driveFolders[$driveFolderKey] ?? $driveFolders['umum'];
                    @endphp
                    <div class="pt-3 border-t border-zinc-100 dark:border-zinc-800 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <div class="text-xs font-bold text-zinc-700 dark:text-zinc-200 flex items-center gap-1.5">
                                <i class="fa-brands fa-google-drive text-emerald-600"></i>
                                <span>Dokumentasi Foto Google Drive ({{ count($fotoList) }})</span>
                            </div>
                            <a href="https://drive.google.com/drive/folders/{{ $activeFolder['id'] }}" target="_blank" rel="noopener"
                                class="text-[11px] font-bold text-sky-600 dark:text-sky-400 hover:underline shrink-0">
                                Buka {{ $activeFolder['label'] }} ↗
                            </a>
                        </div>

                        @if ($bolehUploadDrive)
                            <div class="space-y-1.5">
                                <div class="text-[11px] font-semibold text-zinc-500 dark:text-zinc-400">Tujuan Folder Upload (otomatis sesuai acara, bisa diubah):</div>
                                <div class="grid grid-cols-3 gap-1.5">
                                    @foreach ($driveFolders as $fKey => $fMeta)
                                        <button type="button" wire:click="$set('driveFolderKey', '{{ $fKey }}')"
                                            class="py-1.5 px-2 rounded-xl text-[11px] font-bold border transition cursor-pointer truncate {{ $driveFolderKey === $fKey ? 'bg-sky-600 text-white border-sky-600 shadow-xs' : 'bg-zinc-50 dark:bg-zinc-950 text-zinc-700 dark:text-zinc-300 border-zinc-200 dark:border-zinc-800' }}">
                                            {{ $fKey === 'umum' ? 'Umum' : strtoupper($fKey) }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                            @if (! $driveConnected)
                                <a href="{{ route('auth.google.drive', ['return_to' => route('mobile.surat-tugas.index', ['surat_tugas_id' => $selectedSurat->id])]) }}"
                                    class="w-full py-2.5 px-3 rounded-xl bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-200 text-xs font-bold flex items-center justify-center gap-2">
                                    <i class="fa-brands fa-google-drive"></i>
                                    <span>Hubungkan Google Drive untuk Upload Foto</span>
                                </a>
                            @else
                                <label class="w-full py-2.5 px-3 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold flex items-center justify-center gap-2 cursor-pointer transition">
                                    <span wire:loading.remove wire:target="fotoDrive" class="inline-flex items-center gap-1.5">
                                        <span class="material-symbols-rounded text-[18px]">add_a_photo</span>
                                        <span>Upload Foto Langsung ke Google Drive</span>
                                    </span>
                                    <span wire:loading wire:target="fotoDrive" class="inline-flex items-center gap-1.5">
                                        <i class="fa-solid fa-spinner fa-spin"></i>
                                        <span>Mengunggah ke Google Drive...</span>
                                    </span>
                                    <input type="file" accept="image/*" wire:model="fotoDrive"
                                        wire:click="$set('uploadSuratId', {{ $selectedSurat->id }})" class="hidden">
                                </label>
                                @error('fotoDrive') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
                            @endif
                        @endif

                        @if (! empty($fotoList))
                            <div class="space-y-1.5 max-h-48 overflow-y-auto">
                                @foreach ($fotoList as $idx => $ft)
                                    <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-zinc-50 dark:bg-zinc-950 border border-zinc-200/80 dark:border-zinc-800 text-xs">
                                        <a href="{{ $ft['url'] ?? '#' }}" target="_blank" rel="noopener" class="min-w-0 flex-1 flex items-center gap-2 text-sky-600 dark:text-sky-400 font-semibold truncate">
                                            <i class="fa-solid fa-image shrink-0"></i>
                                            <span class="truncate">{{ $ft['name'] ?? 'Foto Drive' }}</span>
                                            <span class="text-[10px] text-zinc-400 shrink-0">({{ $ft['uploaded_by'] ?? '-' }})</span>
                                        </a>
                                        @if ((int) ($ft['user_id'] ?? 0) === (int) auth()->id() || auth()->user()?->canManageSuratTugas())
                                            <button type="button" @click="$dispatch('sakti-confirm', { title: 'Hapus Tautan Foto?', message: 'Hapus tautan foto ini?', wireId: '{{ $this->getId() }}', method: 'hapusFotoDrive', params: [{{ $selectedSurat->id }}, {{ $idx }}] })"
                                                class="w-7 h-7 rounded-full inline-flex items-center justify-center text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40 cursor-pointer shrink-0">
                                                <span class="material-symbols-rounded text-[16px]">delete</span>
                                            </button>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-[11px] text-zinc-400">Belum ada foto dokumentasi yang diunggah ke Google Drive.</p>
                        @endif
                    </div>
                </div>
            </x-mobile.rhoe-modal>
        </div>
    @endif

            {{-- Modal Preview PDF --}}
            <div x-data="{ previewPdfUrl: null, downloadPdfUrl: null, waPdfUrl: null, pdfLoading: false }"
                @open-pdf-preview.window="pdfLoading = true; previewPdfUrl = $event.detail.url; downloadPdfUrl = $event.detail.downloadUrl || ($event.detail.url ? $event.detail.url.replace(/[?&]preview=1/, '') : null); waPdfUrl = $event.detail.waUrl || null"
                x-show="!!previewPdfUrl" x-cloak wire:ignore.self
                class="fixed inset-0 z-[999] flex items-center justify-center bg-slate-950/75 backdrop-blur-xs p-3 sm:p-6">
                <div @click.outside="previewPdfUrl = null"
                    class="w-full max-w-3xl h-[85vh] bg-white dark:bg-zinc-900 rounded-2xl shadow-2xl border border-zinc-200 dark:border-zinc-800 flex flex-col overflow-hidden">
                    <div class="px-4 py-3 border-b border-zinc-100 dark:border-zinc-800 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 text-sm font-bold text-zinc-900 dark:text-zinc-100">
                            <i class="fa-solid fa-file-pdf text-rose-500"></i>
                            <span>Preview Surat Tugas</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <button type="button" x-show="!!downloadPdfUrl"
                                @click="
                                    if (window.SaktiNative && downloadPdfUrl) {
                                        window.SaktiNative.postMessage('share_pdf:' + downloadPdfUrl);
                                        return;
                                    }
                                    (async () => {
                                        try {
                                            const res = await fetch(downloadPdfUrl);
                                            const blob = await res.blob();
                                            const file = new File([blob], 'Surat-Tugas.pdf', { type: 'application/pdf' });
                                            if (navigator.canShare && navigator.canShare({ files: [file] })) {
                                                await navigator.share({ files: [file], title: 'Surat Tugas' });
                                                return;
                                            }
                                        } catch (e) {
                                            if (e?.name === 'AbortError') return;
                                        }
                                        if (waPdfUrl) window.open(waPdfUrl, '_blank');
                                    })()
                                "
                                title="Kirim PDF ke WhatsApp" aria-label="Kirim PDF ke WhatsApp"
                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-[#25D366] hover:bg-[#1ebe5d] text-white text-xs font-bold active:scale-95 transition cursor-pointer">
                                <i class="fa-brands fa-whatsapp text-sm"></i>
                                <span>WA</span>
                            </button>
                            <a :href="downloadPdfUrl" x-show="!!downloadPdfUrl"
                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold active:scale-95 transition">
                                <span class="material-symbols-rounded text-[16px]">download</span>
                                <span>Unduh</span>
                            </a>
                            <button type="button" @click="previewPdfUrl = null" title="Tutup" aria-label="Tutup"
                                class="w-8 h-8 rounded-lg bg-zinc-100 dark:bg-zinc-800 text-zinc-600 dark:text-zinc-300 flex items-center justify-center hover:bg-zinc-200 dark:hover:bg-zinc-700 cursor-pointer">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>
                    </div>
                    <div class="relative flex-1 bg-zinc-100 dark:bg-zinc-950">
                        <div x-show="pdfLoading" class="absolute inset-0 flex flex-col items-center justify-center gap-2 text-zinc-500 dark:text-zinc-400">
                            <i class="fa-solid fa-spinner fa-spin text-2xl text-teal-600"></i>
                            <span class="text-xs font-semibold">Memuat preview PDF...</span>
                        </div>
                        <iframe :src="previewPdfUrl" @load="if (previewPdfUrl) pdfLoading = false" class="w-full h-full relative z-10" frameborder="0"></iframe>
                    </div>
                </div>
            </div>

            {{-- Modal Konfirmasi Kirim --}}
            <div x-data="{ kirimId: null }"
                @open-kirim-confirm.window="kirimId = $event.detail.id"
                x-show="!!kirimId" x-cloak wire:ignore.self
                class="fixed inset-0 z-[999] flex items-center justify-center bg-slate-950/75 backdrop-blur-xs p-4">
                <div @click.outside="kirimId = null"
                    class="w-full max-w-sm bg-white dark:bg-zinc-900 rounded-3xl p-6 shadow-2xl border border-zinc-200 dark:border-zinc-800 text-center space-y-4">
                    <div class="w-12 h-12 rounded-2xl bg-teal-50 dark:bg-teal-500/15 text-teal-600 dark:text-teal-400 flex items-center justify-center mx-auto">
                        <i class="fa-solid fa-paper-plane text-lg"></i>
                    </div>
                    <div class="space-y-1">
                        <h3 class="text-base font-extrabold text-zinc-900 dark:text-zinc-100">Konfirmasi Kirim</h3>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400">
                            Kirim permohonan persetujuan surat tugas ini ke pimpinan (Kadis/Penandatangan)?
                        </p>
                    </div>
                    <div class="grid grid-cols-2 gap-2.5 pt-1">
                        <button type="button" @click="kirimId = null"
                            class="py-2.5 rounded-xl bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-200 text-xs font-bold hover:bg-zinc-200 dark:hover:bg-zinc-700 cursor-pointer">
                            Batal
                        </button>
                        <button type="button" @click="$wire.kirim(kirimId); kirimId = null"
                            class="py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold shadow-sm cursor-pointer">
                            Ya, Kirim
                        </button>
                    </div>
                </div>
            </div>
</div>
</div>
