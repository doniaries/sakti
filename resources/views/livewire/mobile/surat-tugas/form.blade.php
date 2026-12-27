<div class="pb-28"
    @if (! $suratTugasId)
        x-data="{
            draftKey: 'sakti_surat_tugas_draft_{{ auth()->id() }}',
            hasDraft: false,
            init() {
                const raw = localStorage.getItem(this.draftKey);
                if (raw) {
                    try {
                        const d = JSON.parse(raw);
                        if (d && typeof d === 'object') {
                            Object.entries(d).forEach(([k, v]) => {
                                if (v !== null && v !== undefined && v !== '' && !(Array.isArray(v) && v.length === 0)) {
                                    $wire.set(k, v, false);
                                    this.hasDraft = true;
                                }
                            });
                        }
                    } catch (e) {}
                }
            },
            saveDraft() {
                const data = {
                    perihal_surat_undangan: $wire.perihal_surat_undangan,
                    tempat_acara: $wire.tempat_acara,
                    tanggal_acara: $wire.tanggal_acara,
                    jam_acara: $wire.jam_acara,
                    jenis_dasar: $wire.jenis_dasar,
                    dasar_surat_undangan: $wire.dasar_surat_undangan,
                    asal_surat_undangan: $wire.asal_surat_undangan,
                    penanggung_jawab_id: $wire.penanggung_jawab_id,
                    pegawai_ids: $wire.pegawai_ids,
                    keterangan: $wire.keterangan,
                    penandatangan_id: $wire.penandatangan_id,
                };
                localStorage.setItem(this.draftKey, JSON.stringify(data));
                this.hasDraft = true;
            },
            clearDraft() {
                localStorage.removeItem(this.draftKey);
                this.hasDraft = false;
                window.location.reload();
            }
        }"
        @input.debounce.400ms="saveDraft()"
        @change="saveDraft()"
        @submit="localStorage.removeItem(draftKey)"
    @endif
>
    <x-mobile.page-header
        :title="$suratTugasId ? 'Ubah Surat Tugas' : 'Buat Surat Tugas'"
        subtitle="Lengkapi 3 langkah singkat di bawah ini"
        :backUrl="route('mobile.surat-tugas.index')"
    />

    @if (! $suratTugasId)
        <div x-show="hasDraft" x-cloak class="mx-4 mt-3 px-3.5 py-2.5 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 flex items-center justify-between gap-2 text-xs text-amber-800 dark:text-amber-300">
            <span><i class="fa-solid fa-floppy-disk mr-1"></i> Draft isian tersimpan otomatis.</span>
            <button type="button" @click="clearDraft()" class="font-bold underline text-rose-600 dark:text-rose-400 shrink-0">Hapus Draft</button>
        </div>
    @endif

    <form wire:submit="save" class="p-4 space-y-4">
        {{-- Langkah 1: Informasi Utama Kegiatan --}}
        <div class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 p-4 space-y-4 shadow-xs">
            <div class="flex items-center gap-2.5 pb-2 border-b border-zinc-100 dark:border-zinc-800">
                <span class="w-6 h-6 rounded-full bg-teal-600 text-white text-xs font-bold flex items-center justify-center shrink-0">1</span>
                <div>
                    <h2 class="text-sm font-bold text-zinc-900 dark:text-zinc-100">Informasi Kegiatan</h2>
                    <p class="text-[13px] text-zinc-500 dark:text-zinc-400">Detail acara yang akan diliput / dilaksanakan</p>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1.5">
                    Jenis Surat Tugas <span class="text-rose-500">*</span>
                </label>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" wire:click="$set('jenis_surat_tugas', 'biasa')"
                        class="py-2.5 px-3 rounded-xl text-xs font-bold border transition cursor-pointer flex items-center justify-center gap-1.5 {{ $jenis_surat_tugas === 'biasa' ? 'bg-teal-600 text-white border-teal-600 shadow-xs' : 'bg-zinc-50 dark:bg-zinc-950 text-zinc-600 dark:text-zinc-300 border-zinc-200 dark:border-zinc-700' }}">
                        <i class="fa-solid fa-file-lines"></i>
                        <span>Surat Tugas Biasa</span>
                    </button>
                    <button type="button" wire:click="$set('jenis_surat_tugas', 'tim_kreatif')"
                        class="py-2.5 px-3 rounded-xl text-xs font-bold border transition cursor-pointer flex items-center justify-center gap-1.5 {{ $jenis_surat_tugas === 'tim_kreatif' ? 'bg-amber-500 text-slate-950 border-amber-500 shadow-xs' : 'bg-zinc-50 dark:bg-zinc-950 text-zinc-600 dark:text-zinc-300 border-zinc-200 dark:border-zinc-700' }}">
                        <i class="fa-solid fa-camera-retro"></i>
                        <span>Tim Kreatif</span>
                    </button>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1.5">
                    Nama / Perihal Kegiatan <span class="text-rose-500">*</span>
                </label>
                <input type="text" wire:model="perihal_surat_undangan" placeholder="Contoh: Liputan Rapat Paripurna DPRD"
                    class="w-full h-11 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50/50 dark:bg-zinc-950 px-3.5 text-sm text-zinc-900 dark:text-zinc-100 focus:bg-white dark:focus:bg-zinc-900 focus:border-teal-500 focus:ring-2 focus:ring-teal-500/20 outline-none transition-all">
                @error('perihal_surat_undangan') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1.5">
                    Lokasi Acara <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <i class="fa-solid fa-location-dot text-xs text-teal-600 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                    <input type="text" wire:model="lokasi" list="lokasi-acara-history" placeholder="Contoh: Geopark Silokek"
                        class="w-full h-11 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50/50 dark:bg-zinc-950 pl-9 pr-3.5 text-sm text-zinc-900 dark:text-zinc-100 focus:bg-white dark:focus:bg-zinc-900 focus:border-teal-500 focus:ring-2 focus:ring-teal-500/20 outline-none transition-all">
                    <datalist id="lokasi-acara-history">
                        @foreach ($riwayatLokasi as $lok)
                            <option value="{{ $lok }}"></option>
                        @endforeach
                    </datalist>
                </div>
                @error('lokasi') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1.5">
                        Tanggal Mulai <span class="text-rose-500">*</span>
                    </label>
                    <x-mobile.date-picker wire:model="tanggal_mulai" placeholder="Pilih tanggal..." />
                    @error('tanggal_mulai') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1.5">
                        Tanggal Selesai <span class="text-rose-500">*</span>
                    </label>
                    <x-mobile.date-picker wire:model="tanggal_selesai" placeholder="Pilih tanggal..." />
                    @error('tanggal_selesai') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div x-data="{
                open: false,
                jam: '{{ $jam_acara ? substr($jam_acara, 0, 2) : '08' }}',
                menit: '{{ $jam_acara ? substr($jam_acara, 3, 2) : '00' }}',
                apply() {
                    $wire.set('jam_acara', `${this.jam}:${this.menit}`);
                    this.open = false;
                },
                clear() {
                    $wire.set('jam_acara', '');
                    this.open = false;
                }
            }" @click.outside="open = false" class="relative">
                <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1.5">Jam Acara</label>
                <button type="button" @click="open = !open"
                    class="w-full h-11 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-950 px-3.5 text-sm flex items-center justify-between text-left transition-all focus:border-teal-500 focus:ring-2 focus:ring-teal-500/20">
                    <span class="{{ $jam_acara ? 'text-zinc-900 dark:text-zinc-100 font-semibold' : 'text-zinc-400' }}">
                        {{ $jam_acara ? $jam_acara . ' WIB' : 'Pilih jam acara...' }}
                    </span>
                    <i class="fa-regular fa-clock text-sky-500 text-sm"></i>
                </button>

                <div x-show="open" x-transition.opacity.duration.150ms style="display: none;"
                    class="absolute left-0 right-0 z-30 mt-1.5 rounded-2xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-3 shadow-xl">
                    <div class="flex items-center justify-between pb-2 mb-2 border-b border-zinc-100 dark:border-zinc-800">
                        <span class="text-xs font-bold text-zinc-500 uppercase tracking-wider">Pilih Waktu</span>
                        <span class="text-base font-extrabold text-teal-600 dark:text-teal-400" x-text="`${jam}:${menit} WIB`"></span>
                    </div>
                    <div class="flex flex-wrap gap-1.5 mb-2.5">
                        @foreach (['07:30', '08:00', '09:00', '10:00', '13:00', '14:00', '19:00'] as $quickJam)
                            <button type="button"
                                @click="jam = '{{ substr($quickJam, 0, 2) }}'; menit = '{{ substr($quickJam, 3, 2) }}'; apply()"
                                class="px-2.5 py-1 rounded-lg text-[11px] font-bold border transition cursor-pointer {{ $jam_acara === $quickJam ? 'bg-teal-600 text-white border-teal-600' : 'bg-zinc-50 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-200 border-zinc-200 dark:border-zinc-700 hover:bg-teal-50' }}">
                                {{ $quickJam }}
                            </button>
                        @endforeach
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <div class="text-[11px] font-bold text-zinc-400 text-center mb-1">JAM</div>
                            <div class="max-h-44 overflow-y-auto space-y-1 pr-1">
                                @for ($h = 0; $h < 24; $h++)
                                    @php $hh = str_pad((string) $h, 2, '0', STR_PAD_LEFT); @endphp
                                    <button type="button" @click="jam = '{{ $hh }}'"
                                        :class="jam === '{{ $hh }}' ? 'bg-teal-600 text-white' : 'bg-zinc-50 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-200 hover:bg-teal-50 dark:hover:bg-teal-500/20'"
                                        class="w-full py-1.5 rounded-lg text-xs font-semibold transition-colors">
                                        {{ $hh }}
                                    </button>
                                @endfor
                            </div>
                        </div>
                        <div>
                            <div class="text-[11px] font-bold text-zinc-400 text-center mb-1">MENIT</div>
                            <div class="max-h-44 overflow-y-auto space-y-1 pr-1">
                                @for ($m = 0; $m < 60; $m += 5)
                                    @php $mm = str_pad((string) $m, 2, '0', STR_PAD_LEFT); @endphp
                                    <button type="button" @click="menit = '{{ $mm }}'; apply()"
                                        :class="menit === '{{ $mm }}' ? 'bg-teal-600 text-white' : 'bg-zinc-50 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-200 hover:bg-teal-50 dark:hover:bg-teal-500/20'"
                                        class="w-full py-1.5 rounded-lg text-xs font-semibold transition-colors">
                                        {{ $mm }}
                                    </button>
                                @endfor
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center justify-end mt-2 pt-2 border-t border-zinc-100 dark:border-zinc-800">
                        <button type="button" @click="clear()"
                            class="px-3 py-1.5 rounded-lg text-xs font-semibold text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-500/10">
                            Hapus Pilihan Jam
                        </button>
                    </div>
                </div>
                @error('jam_acara') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>
        </div>

        {{-- Langkah 2: Dasar Surat Tugas --}}
        <div class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 p-4 space-y-4 shadow-xs">
            <div class="flex items-center gap-2.5 pb-2 border-b border-zinc-100 dark:border-zinc-800">
                <span class="w-6 h-6 rounded-full bg-teal-600 text-white text-xs font-bold flex items-center justify-center shrink-0">2</span>
                <div>
                    <h2 class="text-sm font-bold text-zinc-900 dark:text-zinc-100">Dasar Surat Tugas</h2>
                    <p class="text-[13px] text-zinc-500 dark:text-zinc-400">Pilih apakah ada surat dasar atau perintah lisan pimpinan</p>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2">
                <button type="button" wire:click="$set('jenis_dasar', 'lisan')"
                    class="py-2.5 px-3 rounded-xl border text-xs font-semibold transition-all text-center {{ $jenis_dasar === 'lisan' ? 'border-teal-600 bg-teal-50 dark:bg-teal-500/15 text-teal-700 dark:text-teal-300' : 'border-zinc-200 dark:border-zinc-700 text-zinc-600 dark:text-zinc-400' }}">
                    <i class="fa-solid fa-microphone-lines mr-1"></i> Perintah Lisan
                </button>
                <button type="button" wire:click="$set('jenis_dasar', 'ada_surat')"
                    class="py-2.5 px-3 rounded-xl border text-xs font-semibold transition-all text-center {{ $jenis_dasar === 'ada_surat' ? 'border-teal-600 bg-teal-50 dark:bg-teal-500/15 text-teal-700 dark:text-teal-300' : 'border-zinc-200 dark:border-zinc-700 text-zinc-600 dark:text-zinc-400' }}">
                    <i class="fa-solid fa-file-lines mr-1"></i> Ada Surat Dasar
                </button>
            </div>

            @if ($jenis_dasar === 'lisan')
                <div class="space-y-2">
                    <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300">Dasar Lisan / Manual (Opsional)</label>
                    <input type="text" wire:model="dasar_surat_undangan" placeholder="Perintah Lisan Pimpinan (atau ketik manual, mis. Hasil Rapat...)"
                        class="w-full h-11 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50/50 dark:bg-zinc-950 px-3.5 text-sm text-zinc-900 dark:text-zinc-100 focus:bg-white dark:focus:bg-zinc-900 focus:border-teal-500 focus:ring-2 focus:ring-teal-500/20 outline-none transition-all">
                </div>
            @else
                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1.5">Nomor Surat Dasar</label>
                        <input type="text" wire:model="dasar_surat_undangan" placeholder="Contoh: 005/123/Kominfo-2026"
                            class="w-full h-11 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50/50 dark:bg-zinc-950 px-3.5 text-sm text-zinc-900 dark:text-zinc-100 focus:bg-white dark:focus:bg-zinc-900 focus:border-teal-500 focus:ring-2 focus:ring-teal-500/20 outline-none transition-all">
                        @error('dasar_surat_undangan') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1.5">Asal Surat</label>
                        <input type="text" wire:model="asal_surat_undangan" placeholder="Contoh: Setda"
                            class="w-full h-11 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50/50 dark:bg-zinc-950 px-3 text-sm text-zinc-900 dark:text-zinc-100 focus:bg-white dark:focus:bg-zinc-900 focus:border-teal-500 focus:ring-2 focus:ring-teal-500/20 outline-none transition-all">
                        @error('asal_surat_undangan') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1.5">Upload Bukti Surat Dasar</label>
                        <label class="flex flex-col items-center justify-center gap-1.5 rounded-xl border-2 border-dashed border-zinc-200 dark:border-zinc-700 bg-zinc-50/70 dark:bg-zinc-950 px-4 py-4 text-center cursor-pointer hover:border-teal-500 transition-colors">
                            <i class="fa-solid fa-cloud-arrow-up text-xl text-teal-600"></i>
                            <span class="text-xs font-semibold text-zinc-700 dark:text-zinc-300">
                                {{ $bukti_surat_undangan ? $bukti_surat_undangan->getClientOriginalName() : 'Ketuk untuk pilih file surat dasar' }}
                            </span>
                            <span class="text-xs text-zinc-500">PDF, JPG, PNG, WEBP (Maks. 5 MB)</span>
                            <input type="file" wire:model="bukti_surat_undangan" accept=".pdf,.jpg,.jpeg,.png,.webp" class="hidden">
                        </label>
                        <div wire:loading wire:target="bukti_surat_undangan" class="text-xs text-teal-600 font-medium mt-1">
                            <i class="fa-solid fa-spinner fa-spin mr-1"></i> Mengunggah file...
                        </div>
                        @error('bukti_surat_undangan') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
            @endif
        </div>

        {{-- Langkah 3: Tim yang Bertugas --}}
        <div class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 p-4 space-y-4 shadow-xs">
            <div class="flex items-center gap-2.5 pb-2 border-b border-zinc-100 dark:border-zinc-800">
                <span class="w-6 h-6 rounded-full bg-teal-600 text-white text-xs font-bold flex items-center justify-center shrink-0">3</span>
                <div>
                    <h2 class="text-sm font-bold text-zinc-900 dark:text-zinc-100">Tim yang Bertugas</h2>
                    <p class="text-[13px] text-zinc-500 dark:text-zinc-400">Pilih penanggung jawab & personil yang ditugaskan</p>
                </div>
            </div>

            <div x-data="{ open: false, q: '' }" @click.outside="open = false" class="relative">
                <div class="flex items-center justify-between mb-1.5">
                    <label class="text-xs font-semibold text-zinc-700 dark:text-zinc-300">
                        Penanggung Jawab Kegiatan <span class="text-rose-500">*</span>
                    </label>
                    <span class="text-xs font-bold px-2 py-0.5 rounded-full bg-teal-50 dark:bg-teal-500/15 text-teal-700 dark:text-teal-300">
                        {{ count($penanggung_jawab_ids) }} dipilih
                    </span>
                </div>
                <button type="button" @click="open = !open"
                    class="w-full min-h-11 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-950 px-3 py-2 text-left flex items-center justify-between gap-2">
                    <div class="flex flex-wrap gap-1.5 min-w-0">
                        @forelse ($penanggungJawabs->whereIn('id', $penanggung_jawab_ids) as $selectedPj)
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-teal-50 dark:bg-teal-500/20 text-teal-700 dark:text-teal-300 text-[13px] font-semibold">
                                {{ $selectedPj->name }}
                            </span>
                        @empty
                            <span class="text-sm text-zinc-400">Pilih penanggung jawab...</span>
                        @endforelse
                    </div>
                    <i class="fa-solid fa-chevron-down text-xs text-zinc-400 shrink-0"></i>
                </button>
                <div x-show="open"
                    x-effect="if (open) $nextTick(() => $el.scrollIntoView({ behavior: 'smooth', block: 'center' }))"
                    x-transition.opacity.duration.150ms style="display: none;"
                    class="mt-1.5 rounded-2xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-2.5 shadow-xl">
                    <input type="search" x-model="q" placeholder="Cari nama atau jabatan..."
                        class="w-full h-9 mb-2 rounded-lg border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-3 text-xs text-zinc-900 dark:text-zinc-100 outline-none focus:border-teal-500">
                    <div class="max-h-60 overflow-y-auto space-y-1">
                        @foreach ($penanggungJawabs as $pj)
                            <label x-show="!q || '{{ strtolower($pj->name . ' ' . ($pj->jabatan?->nama ?? '')) }}'.includes(q.toLowerCase())"
                                class="flex items-center gap-2.5 p-2 rounded-xl hover:bg-zinc-50 dark:hover:bg-zinc-800/70 cursor-pointer">
                                <input type="checkbox" wire:model.live="penanggung_jawab_ids" value="{{ $pj->id }}"
                                    class="rounded border-zinc-300 text-teal-600 focus:ring-teal-500">
                                <div class="min-w-0">
                                    <div class="text-xs font-semibold text-zinc-800 dark:text-zinc-200 truncate">{{ $pj->name }}</div>
                                    @if ($pj->jabatan?->nama)
                                        <div class="text-xs text-zinc-500 dark:text-zinc-400 truncate">{{ $pj->jabatan->nama }}</div>
                                    @endif
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>
                @error('penanggung_jawab_ids') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>

            <div x-data="{ open: false, q: '' }" @click.outside="open = false">
                <div class="flex items-center justify-between mb-1.5">
                    <label class="text-xs font-semibold text-zinc-700 dark:text-zinc-300">Koordinator Kegiatan</label>
                    <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full bg-sky-50 dark:bg-sky-500/15 text-sky-700 dark:text-sky-300">
                        {{ count($koordinator_ids) }} dipilih
                    </span>
                </div>
                <button type="button" @click="open = !open"
                    class="w-full min-h-11 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50/50 dark:bg-zinc-950 px-3 py-2 text-left flex items-center justify-between gap-2">
                    <div class="flex flex-wrap gap-1.5 min-w-0">
                        @forelse ($penanggungJawabs->whereIn('id', $koordinator_ids) as $selectedKoord)
                            <span class="inline-flex items-center px-2 py-0.5 rounded-lg bg-sky-50 dark:bg-sky-500/15 text-sky-700 dark:text-sky-300 text-xs font-semibold">
                                {{ $selectedKoord->name }}
                            </span>
                        @empty
                            <span class="text-sm text-zinc-400">Pilih koordinator kegiatan (Eselon)...</span>
                        @endforelse
                    </div>
                    <i class="fa-solid fa-chevron-down text-xs text-zinc-400 shrink-0"></i>
                </button>
                <div x-show="open" x-transition.opacity.duration.150ms style="display: none;"
                    class="mt-1.5 rounded-2xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-2.5 shadow-xl">
                    <input type="search" x-model="q" placeholder="Cari koordinator (Eselon)..."
                        class="w-full h-9 mb-2 rounded-lg border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-3 text-xs text-zinc-900 dark:text-zinc-100 outline-none focus:border-teal-500">
                    <div class="max-h-48 overflow-y-auto space-y-1">
                        @foreach ($penanggungJawabs as $pj)
                            <label x-show="!q || '{{ strtolower($pj->name . ' ' . ($pj->jabatan?->nama ?? '')) }}'.includes(q.toLowerCase())"
                                class="flex items-center gap-2.5 p-2 rounded-xl hover:bg-zinc-50 dark:hover:bg-zinc-800/70 cursor-pointer">
                                <input type="checkbox" wire:model.live="koordinator_ids" value="{{ $pj->id }}"
                                    class="rounded border-zinc-300 text-teal-600 focus:ring-teal-500">
                                <div class="min-w-0">
                                    <div class="text-xs font-semibold text-zinc-800 dark:text-zinc-200 truncate">{{ $pj->name }}</div>
                                    <div class="text-xs text-zinc-500 dark:text-zinc-400 truncate">{{ $pj->jabatan?->nama }}</div>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>
                @error('koordinator_ids') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>

            <div x-data="{ open: false, q: '' }" @click.outside="open = false" class="relative">
                <div class="flex items-center justify-between mb-1.5">
                    <label class="text-xs font-semibold text-zinc-700 dark:text-zinc-300">Personil / Staf</label>
                    <span class="text-xs font-bold px-2 py-0.5 rounded-full bg-teal-50 dark:bg-teal-500/15 text-teal-700 dark:text-teal-300">
                        {{ count($pegawai_ids) }} dipilih
                    </span>
                </div>
                <button type="button" @click="open = !open"
                    class="w-full min-h-11 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-950 px-3 py-2 text-left flex items-center justify-between gap-2">
                    <div class="flex flex-wrap gap-1.5 min-w-0">
                        @forelse ($timKreatif->whereIn('id', $pegawai_ids) as $selectedTim)
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-teal-50 dark:bg-teal-500/20 text-teal-700 dark:text-teal-300 text-[13px] font-semibold">
                                {{ $selectedTim->name }}
                            </span>
                        @empty
                            <span class="text-sm text-zinc-400">Pilih personil / staf...</span>
                        @endforelse
                    </div>
                    <i class="fa-solid fa-chevron-down text-xs text-zinc-400 shrink-0"></i>
                </button>
                @if (!empty($pegawai_ids) && $jenis_surat_tugas === 'tim_kreatif')
                    <div class="mt-2 space-y-1.5">
                        @foreach ($timKreatif->whereIn('id', $pegawai_ids) as $selectedTim)
                            <div wire:key="peran-tugas-{{ $selectedTim->id }}"
                                class="p-2.5 sm:p-0 rounded-xl sm:rounded-none bg-zinc-50/70 sm:bg-transparent dark:bg-zinc-800/40 sm:dark:bg-transparent border border-zinc-200/70 sm:border-0 dark:border-zinc-700/60 flex flex-col sm:flex-row sm:items-center gap-2">
                                <div class="flex items-center justify-between gap-2 sm:w-44 shrink-0">
                                    <span class="text-xs sm:text-[11px] font-bold text-zinc-700 dark:text-zinc-300 truncate">{{ $selectedTim->name }}</span>
                                    <button type="button" wire:click="removePersonil({{ $selectedTim->id }})" title="Hapus personil"
                                        class="sm:hidden w-8 h-8 rounded-lg border border-rose-200 dark:border-rose-800/60 bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                                        <i class="fa-solid fa-trash-can text-xs"></i>
                                    </button>
                                </div>
                                <div class="grid grid-cols-2 gap-2 flex-1 min-w-0">
                                    <input type="text" wire:model="peran_tugas.{{ $selectedTim->id }}"
                                        placeholder="Tugas (mis. Foto, Video)..."
                                        class="w-full h-9 rounded-lg border border-zinc-200 dark:border-zinc-700 bg-white sm:bg-zinc-50/50 dark:bg-zinc-950 px-2.5 text-xs text-zinc-900 dark:text-zinc-100 focus:border-teal-500 outline-none">
                                    <input type="text" wire:model="alat_digunakan.{{ $selectedTim->id }}"
                                        placeholder="Alat (mis. HP, Kamera)..."
                                        class="w-full h-9 rounded-lg border border-zinc-200 dark:border-zinc-700 bg-white sm:bg-zinc-50/50 dark:bg-zinc-950 px-2.5 text-xs text-zinc-900 dark:text-zinc-100 focus:border-teal-500 outline-none">
                                </div>
                                <button type="button" wire:click="removePersonil({{ $selectedTim->id }})" title="Hapus personil"
                                    class="hidden sm:flex w-9 h-9 rounded-lg border border-rose-200 dark:border-rose-800/60 bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 hover:bg-rose-100 dark:hover:bg-rose-500/20 items-center justify-center shrink-0 transition-colors">
                                    <i class="fa-solid fa-trash-can text-xs"></i>
                                </button>
                            </div>
                        @endforeach
                    </div>
                @endif
                <div x-show="open" x-transition.opacity.duration.150ms style="display: none;"
                    class="mt-1.5 rounded-2xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-2.5 shadow-xl">
                    @if ($jenis_surat_tugas === 'biasa')
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <button type="button"
                                wire:click="$set('pegawai_ids', {{ Js::from($timKreatif->pluck('id')->map(fn ($id) => (int) $id)->values()->all()) }})"
                                class="px-2.5 py-1 rounded-lg bg-teal-50 dark:bg-teal-500/15 text-teal-700 dark:text-teal-300 border border-teal-200/70 dark:border-teal-800 text-[11px] font-bold cursor-pointer">
                                Pilih Semua
                            </button>
                            <button type="button"
                                wire:click="$set('pegawai_ids', [])"
                                class="px-2.5 py-1 rounded-lg bg-rose-50 dark:bg-rose-500/15 text-rose-700 dark:text-rose-300 border border-rose-200/70 dark:border-rose-800 text-[11px] font-bold cursor-pointer">
                                Kosongkan
                            </button>
                        </div>
                    @endif
                    <input type="search" x-model="q" placeholder="Cari personil / staf..."
                        class="w-full h-9 mb-2 rounded-lg border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-3 text-xs text-zinc-900 dark:text-zinc-100 outline-none focus:border-teal-500">
                    <div class="max-h-48 overflow-y-auto space-y-1">
                        @forelse ($timKreatif as $anggota)
                            @php
                                $timLabel = $anggota->jabatan_tim_kreatif?->getLabel() ?? $anggota->jabatan_tim_kreatif?->value;
                                $bidangNama = $anggota->bidang?->nama;
                                $ketParts = array_filter([
                                    $timLabel ? 'Tim Kreatif: ' . $timLabel : null,
                                    $bidangNama ? 'Bidang: ' . $bidangNama : null,
                                ]);
                                $ketText = ! empty($ketParts) ? implode(' • ', $ketParts) : 'Pegawai';
                            @endphp
                            <label x-show="!q || '{{ strtolower($anggota->name . ' ' . $ketText) }}'.includes(q.toLowerCase())"
                                class="flex items-center gap-2.5 p-2 rounded-xl hover:bg-zinc-50 dark:hover:bg-zinc-800/70 cursor-pointer">
                                <input type="checkbox" wire:model.live="pegawai_ids" value="{{ $anggota->id }}"
                                    class="rounded border-zinc-300 text-teal-600 focus:ring-teal-500">
                                @php $jmlIkut = (int) ($anggota->jumlah_ikut_acara ?? 0); @endphp
                                <div class="min-w-0 flex-1 flex items-center justify-between gap-2">
                                    <div class="min-w-0">
                                        <div class="text-xs font-semibold text-zinc-800 dark:text-zinc-200 truncate">{{ $anggota->name }}</div>
                                        <div class="text-xs text-zinc-500 dark:text-zinc-400 truncate">{{ $ketText }}</div>
                                    </div>
                                    @if ($jenis_surat_tugas === 'tim_kreatif')
                                        <span class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $jmlIkut === 0 ? 'bg-rose-100 dark:bg-rose-900/50 text-rose-700 dark:text-rose-200' : 'bg-teal-100 dark:bg-teal-900/50 text-teal-700 dark:text-teal-200' }}">
                                            {{ $jmlIkut === 0 ? 'Belum pernah' : $jmlIkut . 'x ikut' }}
                                        </span>
                                    @endif
                                </div>
                            </label>
                        @empty
                            <p class="text-xs text-zinc-500 text-center py-2">Belum ada data Tim Kreatif.</p>
                        @endforelse
                    </div>
                </div>
                @error('pegawai_ids') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1.5">Keterangan Tambahan</label>
                <textarea wire:model="keterangan" rows="5" placeholder="Catatan tambahan (opsional)..."
                    class="w-full rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50/50 dark:bg-zinc-950 p-3 text-sm text-zinc-900 dark:text-zinc-100 focus:bg-white dark:focus:bg-zinc-900 focus:border-teal-500 focus:ring-2 focus:ring-teal-500/20 outline-none transition-all"></textarea>
                @error('keterangan') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>

            <div x-data="{ open: false, q: '' }" @click.outside="open = false" class="relative">
                <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1.5">
                    Pejabat Penandatangan (Sekretaris / Kabid)
                </label>
                @php
                    $selectedTtd = $penandatangans->firstWhere('id', $penandatangan_id);
                @endphp
                <button type="button" @click="open = !open"
                    class="w-full min-h-11 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-950 px-3 py-2 text-left flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        @if ($selectedTtd)
                            <div class="text-xs font-semibold text-zinc-800 dark:text-zinc-200 truncate">{{ $selectedTtd->name }}</div>
                            @if ($selectedTtd->jabatan?->nama)
                                <div class="text-xs text-zinc-400 truncate">{{ $selectedTtd->jabatan->nama }}</div>
                            @endif
                        @else
                            <span class="text-sm text-zinc-400">Otomatis Kepala Dinas (Default)</span>
                        @endif
                    </div>
                    <i class="fa-solid fa-chevron-down text-xs text-zinc-400 shrink-0"></i>
                </button>
                <div x-show="open"
                    x-effect="if (open) $nextTick(() => $el.scrollIntoView({ behavior: 'smooth', block: 'center' }))"
                    x-transition.opacity.duration.150ms style="display: none;"
                    class="mt-1.5 rounded-2xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-2.5 shadow-xl">
                    <input type="search" x-model="q" placeholder="Cari nama atau jabatan..."
                        class="w-full h-9 mb-2 rounded-lg border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-3 text-xs text-zinc-900 dark:text-zinc-100 outline-none focus:border-teal-500">
                    <div class="max-h-60 overflow-y-auto space-y-1">
                        <label @click="$wire.set('penandatangan_id', null); open = false"
                            class="flex items-center gap-2.5 p-2 rounded-xl hover:bg-zinc-50 dark:hover:bg-zinc-800/70 cursor-pointer">
                            <input type="radio" name="penandatangan_id_radio" @checked(! $penandatangan_id)
                                class="border-zinc-300 text-teal-600 focus:ring-teal-500">
                            <div class="min-w-0">
                                <div class="text-xs font-semibold text-zinc-800 dark:text-zinc-200">Otomatis Kepala Dinas (Default)</div>
                            </div>
                        </label>
                        @foreach ($penandatangans as $ttd)
                            <label x-show="!q || '{{ strtolower($ttd->name . ' ' . ($ttd->jabatan?->nama ?? '')) }}'.includes(q.toLowerCase())"
                                @click="$wire.set('penandatangan_id', {{ $ttd->id }}); open = false"
                                class="flex items-center gap-2.5 p-2 rounded-xl hover:bg-zinc-50 dark:hover:bg-zinc-800/70 cursor-pointer">
                                <input type="radio" name="penandatangan_id_radio" @checked((int) $penandatangan_id === (int) $ttd->id)
                                    class="border-zinc-300 text-teal-600 focus:ring-teal-500">
                                <div class="min-w-0">
                                    <div class="text-xs font-semibold text-zinc-800 dark:text-zinc-200 truncate">{{ $ttd->name }}</div>
                                    @if ($ttd->jabatan?->nama)
                                        <div class="text-xs text-zinc-400 truncate">{{ $ttd->jabatan->nama }}</div>
                                    @endif
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>
                @error('penandatangan_id') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>
        </div>

        <button type="submit" wire:loading.attr="disabled"
            class="w-full h-12 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold text-sm shadow-lg shadow-teal-600/25 active:scale-[0.99] transition-all flex items-center justify-center gap-2">
            <i class="fa-solid fa-paper-plane"></i>
            <span wire:loading.remove wire:target="save">Simpan Surat Tugas</span>
            <span wire:loading wire:target="save">Menyimpan...</span>
        </button>
    </form>

    <div x-data="{ open: false, errors: [] }"
        @sakti-validation-modal.window="errors = $event.detail?.errors || []; open = errors.length > 0">
        <x-mobile.rhoe-modal model="open" title="Isian Belum Lengkap" subtitle="Mohon lengkapi bagian berikut sebelum menyimpan." maxWidth="max-w-xs">
            <x-slot:icon>
                <div class="w-11 h-11 rounded-2xl bg-rose-50 dark:bg-rose-500/15 text-rose-600 dark:text-rose-400 flex items-center justify-center mx-auto">
                    <span class="material-symbols-rounded text-[24px]">error</span>
                </div>
            </x-slot:icon>
            <ul class="space-y-1.5 text-xs text-zinc-700 dark:text-zinc-200 list-disc pl-4">
                <template x-for="(err, idx) in errors" :key="idx">
                    <li x-text="err"></li>
                </template>
            </ul>
            <x-slot:footer>
                <button type="button" @click="open = false"
                    class="w-full h-10 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold cursor-pointer">
                    Mengerti
                </button>
            </x-slot:footer>
        </x-mobile.rhoe-modal>
    </div>
</div>
