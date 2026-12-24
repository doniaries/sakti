<div class="pb-24" x-data="{ previewOpen: false, previewType: 'image', previewUrl: '', previewTitle: '' }">
    <x-mobile.page-header title="BerAKHLAK & Pembinaan ASN" subtitle="Materi Nilai Dasar, Konsultasi & Penegakan Disiplin"
        :backUrl="route('mobile.dashboard')" />

    <div class="p-4 space-y-4">
        @if($isSuperAdmin)
            <div class="p-3 rounded-2xl border space-y-2.5 {{ $modulBerakhlakAktif ? 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800/70' : 'bg-amber-50 dark:bg-amber-950/50 border-amber-300 dark:border-amber-800' }}">
                <div class="flex items-center justify-between gap-2.5">
                    <div class="min-w-0">
                        <div class="text-xs font-extrabold {{ $modulBerakhlakAktif ? 'text-emerald-900 dark:text-emerald-200' : 'text-amber-900 dark:text-amber-200' }}">
                            {{ $modulBerakhlakAktif ? 'Modul BerAKHLAK Aktif untuk Pegawai' : 'Mode Persiapan: Modul Dinonaktifkan untuk Pegawai' }}
                        </div>
                        <p class="text-[10px] {{ $modulBerakhlakAktif ? 'text-emerald-700 dark:text-emerald-300' : 'text-amber-700 dark:text-amber-300' }}">
                            {{ $modulBerakhlakAktif ? 'Atur aktif/nonaktif seluruh modul atau per tab di bawah.' : 'Pegawai belum dapat mengakses modul ini sampai Anda mengaktifkannya.' }}
                        </p>
                    </div>
                    <button type="button" wire:click="toggleModulBerakhlak('pembinaan_disiplin')" wire:loading.attr="disabled"
                        class="shrink-0 px-3 py-1.5 rounded-xl text-[11px] font-bold text-white cursor-pointer {{ $modulBerakhlakAktif ? 'bg-rose-600 hover:bg-rose-700' : 'bg-emerald-600 hover:bg-emerald-700' }}">
                        {{ $modulBerakhlakAktif ? 'Nonaktifkan Modul' : 'Aktifkan Modul' }}
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-1.5 pt-2 border-t border-black/10 dark:border-white/10">
                    @foreach([
                        'berakhlak_tab_materi' => ['Materi', $tabStatus['materi']],
                        'berakhlak_tab_kegiatan' => ['Kegiatan', $tabStatus['kegiatan']],
                        'berakhlak_tab_konsultasi' => ['Konsultasi', $tabStatus['konsultasi']],
                        'berakhlak_tab_pelanggaran' => ['Pelanggaran', $tabStatus['kasus']],
                    ] as $tKey => [$tLbl, $tAktif])
                        <button type="button" wire:click="toggleModulBerakhlak('{{ $tKey }}')" wire:loading.attr="disabled"
                            class="px-2.5 py-1 rounded-lg text-[10px] font-bold border transition cursor-pointer {{ $tAktif ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white dark:bg-zinc-900 text-zinc-600 dark:text-zinc-300 border-zinc-300 dark:border-zinc-700' }}">
                            {{ $tLbl }}: {{ $tAktif ? 'ON' : 'OFF' }}
                        </button>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Banner Info Ramah (Dapat Ditutup) --}}
        <div x-data="{ open: true }" x-show="open"
            class="flex items-start justify-between gap-2.5 p-3 rounded-2xl bg-sky-50 dark:bg-sky-950/50 border border-sky-200 dark:border-sky-800/70 text-[11px] text-sky-900 dark:text-sky-200">
            <p class="leading-relaxed">
                <strong>Ruang Pembinaan &amp; Konsultasi untuk Semua ASN:</strong> baca materi BerAKHLAK, jadwalkan konsultasi aturan/kinerja ke pimpinan, atau sampaikan pengaduan secara rahasia.
            </p>
            <button type="button" @click="open = false" class="text-sky-600 dark:text-sky-400 font-bold px-1 cursor-pointer">✕</button>
        </div>

        {{-- Segmented Tab Bar (Selaras Light & Dark Mode) --}}
        @php
            $tabLabels = ['materi' => 'Materi', 'kegiatan' => 'Kegiatan', 'konsultasi' => 'Konsultasi', 'kasus' => 'Pelanggaran'];
            $tabMenu = [];
            foreach ($tabLabels as $k => $lbl) {
                if ($tabTersedia[$k] ?? false) {
                    $tabMenu[$k] = $lbl;
                }
            }
            $gridCols = match(count($tabMenu)) {
                4 => 'grid-cols-4',
                3 => 'grid-cols-3',
                2 => 'grid-cols-2',
                default => 'grid-cols-1',
            };
        @endphp
        @if(!empty($tabMenu))
            <div class="grid {{ $gridCols }} gap-1.5 p-1 rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 shadow-xs">
                @foreach($tabMenu as $k => $lbl)
                    <button type="button" wire:click="$set('tab', '{{ $k }}')"
                        class="h-9 rounded-xl text-xs font-bold transition cursor-pointer flex items-center justify-center gap-1 {{ $tab === $k ? 'bg-sky-600 text-white shadow-xs' : 'text-zinc-600 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800' }}">
                        <span>{{ $lbl }}</span>
                    </button>
                @endforeach
            </div>
        @endif

        @if($pesanSukses)
            <div class="p-3 rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-xs font-medium">
                {{ $pesanSukses }}
            </div>
        @endif
        @if($pesanError)
            <div class="p-3 rounded-2xl bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-xs font-medium">
                {{ $pesanError }}
            </div>
        @endif

        @if($tab === 'materi')
            @php
                $totalMateri = $materis->count();
                $totalDibaca = $materis->filter(fn ($item) => $item->bacaans->isNotEmpty())->count();
                $persenBaca = $totalMateri > 0 ? (int) round(($totalDibaca / $totalMateri) * 100) : 0;
            @endphp
            @if($totalMateri > 0)
                <div class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 p-3 shadow-xs space-y-1.5">
                    <div class="flex items-center justify-between text-[11px] font-bold">
                        <span class="text-zinc-700 dark:text-zinc-200">Progres Pembekalan Anda</span>
                        <span class="text-sky-600 dark:text-sky-400">{{ $totalDibaca }}/{{ $totalMateri }} Materi ({{ $persenBaca }}%)</span>
                    </div>
                    <div class="w-full h-1.5 rounded-full bg-zinc-100 dark:bg-zinc-800 overflow-hidden">
                        <div class="h-full bg-emerald-500 rounded-full transition-all" style="width: {{ $persenBaca }}%"></div>
                    </div>
                </div>
            @endif

            <div x-data="{ activeMateriId: @js($kuisMateriId) }" class="space-y-3">
            @forelse($materis as $m)
                @php
                    $sudahBaca = $m->bacaans->isNotEmpty();
                    $hasilTerakhir = $m->kuisHasils->first();
                @endphp
                <div class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 shadow-xs overflow-hidden">
                    <button type="button" @click="activeMateriId = (activeMateriId === {{ $m->id }} ? null : {{ $m->id }})"
                        class="w-full p-3 flex items-center gap-3 text-left active:bg-zinc-50 dark:active:bg-zinc-800/60 transition cursor-pointer">
                        @if($m->file_gambar)
                            <img src="{{ asset('storage/' . $m->file_gambar) }}" alt="{{ $m->kode_modul }}" loading="lazy"
                                class="w-12 h-12 rounded-xl object-cover border border-zinc-200 dark:border-zinc-700 shrink-0 bg-zinc-100 dark:bg-zinc-800">
                        @else
                            <div class="w-12 h-12 rounded-xl bg-sky-100 dark:bg-sky-900/50 text-sky-700 dark:text-sky-300 flex items-center justify-center text-xs font-extrabold shrink-0">
                                {{ $m->kode_modul }}
                            </div>
                        @endif

                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-1.5">
                                <span class="text-[10px] font-extrabold text-sky-600 dark:text-sky-400">{{ $m->kode_modul }}</span>
                                @if($sudahBaca)
                                    <span class="inline-flex items-center gap-0.5 text-[10px] font-bold text-emerald-600 dark:text-emerald-400">
                                        <span class="material-symbols-rounded text-[13px]">check_circle</span> Dibaca
                                    </span>
                                @endif
                                @if($hasilTerakhir)
                                    <span class="text-[10px] font-bold text-amber-600 dark:text-amber-300">• Skor {{ $hasilTerakhir->skor }}</span>
                                @endif
                            </div>
                            <h3 class="text-xs font-bold text-zinc-900 dark:text-zinc-100 line-clamp-2 leading-snug mt-0.5">{{ $m->judul }}</h3>
                        </div>

                        <span class="material-symbols-rounded text-zinc-400 text-[20px] shrink-0 transition-transform"
                            :class="activeMateriId === {{ $m->id }} ? 'rotate-180' : ''">expand_more</span>
                    </button>

                    <div x-show="activeMateriId === {{ $m->id }}" x-cloak class="px-3.5 pb-3.5 pt-2 border-t border-zinc-100 dark:border-zinc-800 space-y-2.5">
                        @if($m->file_gambar)
                            <button type="button"
                                @click="previewOpen = true; previewType = 'image'; previewUrl = @js(asset('storage/' . $m->file_gambar)); previewTitle = @js($m->judul)"
                                class="w-full block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 cursor-pointer">
                                <img src="{{ asset('storage/' . $m->file_gambar) }}" alt="{{ $m->judul }}" loading="lazy" class="w-full max-h-72 object-contain mx-auto">
                            </button>
                        @endif

                        @if($m->ringkasan)
                            <p class="text-[11px] text-zinc-600 dark:text-zinc-300 whitespace-pre-line leading-relaxed">{{ $m->ringkasan }}</p>
                        @endif

                        <div class="flex items-center justify-between gap-2 pt-1">
                            <div class="flex items-center gap-1.5">
                                @if($m->file_pdf)
                                    <button type="button" title="Buka PDF" aria-label="Buka PDF"
                                        @click="previewOpen = true; previewType = 'pdf'; previewUrl = @js(asset('storage/' . $m->file_pdf)); previewTitle = @js($m->judul)"
                                        class="w-9 h-9 rounded-full inline-flex items-center justify-center bg-rose-50 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300 active:scale-90 transition cursor-pointer">
                                        <span class="material-symbols-rounded text-[19px]">picture_as_pdf</span>
                                    </button>
                                @endif
                                @if($m->file_gambar)
                                    <button type="button" title="Lihat Infografis Penuh" aria-label="Lihat Infografis Penuh"
                                        @click="previewOpen = true; previewType = 'image'; previewUrl = @js(asset('storage/' . $m->file_gambar)); previewTitle = @js($m->judul)"
                                        class="w-9 h-9 rounded-full inline-flex items-center justify-center bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 active:scale-90 transition cursor-pointer">
                                        <span class="material-symbols-rounded text-[19px]">fullscreen</span>
                                    </button>
                                @endif
                                @if($m->pertanyaans->isNotEmpty())
                                    <button type="button" wire:click="bukaKuis({{ $m->id }})" title="Kuis Materi" aria-label="Kuis Materi"
                                        class="w-9 h-9 rounded-full inline-flex items-center justify-center bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-300 active:scale-90 transition cursor-pointer">
                                        <span class="material-symbols-rounded text-[19px]">quiz</span>
                                    </button>
                                @endif
                            </div>

                            @if(! $sudahBaca)
                                <button type="button" wire:click="tandaiSudahDibaca({{ $m->id }})"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full bg-emerald-600 text-white text-[11px] font-bold active:scale-95 transition cursor-pointer">
                                    <span class="material-symbols-rounded text-[15px]">check</span>
                                    <span>Tandai Dibaca</span>
                                </button>
                            @endif
                        </div>

                        @if($kuisMateriId === $m->id)
                            <div class="mt-2 pt-2 border-t border-zinc-200 dark:border-zinc-800 space-y-2.5">
                                @foreach($m->pertanyaans as $idx => $q)
                                    <div class="space-y-1">
                                        <p class="text-[11px] font-bold text-zinc-800 dark:text-zinc-100">{{ $idx + 1 }}. {{ $q->pertanyaan }}</p>
                                        @foreach(['a', 'b', 'c', 'd'] as $opt)
                                            <label class="flex items-center gap-2 text-[11px] text-zinc-700 dark:text-zinc-300">
                                                <input type="radio" wire:model="jawabanKuis.{{ $q->id }}" value="{{ $opt }}">
                                                <span>{{ strtoupper($opt) }}. {{ $q->{'opsi_' . $opt} }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                @endforeach
                                <button type="button" wire:click="kirimKuis" class="w-full py-2 rounded-xl bg-sky-600 text-white text-xs font-bold cursor-pointer">Kirim Jawaban Kuis</button>
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 p-6 text-center text-xs text-zinc-500 dark:text-zinc-400">
                    Belum ada materi pembekalan aktif. Jalankan seeder atau tambahkan materi melalui panel Admin.
                </div>
            @endforelse
            </div>
        @elseif($tab === 'kegiatan')
            @if($user->hasAnyRole(['super_admin', 'admin', 'admin_kepegawaian', 'pa']) || $user->isKepalaBidang() || $user->isSekretaris())
                <div x-data="{ openBuat: @js((bool) $editingKegiatanId) }" x-effect="if ($wire.editingKegiatanId) openBuat = true"
                    class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 p-3.5 shadow-xs space-y-2.5">
                    <button type="button" @click="openBuat = !openBuat" class="w-full flex items-center justify-between text-xs font-bold text-sky-700 dark:text-sky-300 cursor-pointer">
                        <span>{{ $editingKegiatanId ? 'Edit Jadwal Kegiatan' : '+ Buat Jadwal Kegiatan' }}</span>
                        <span x-text="openBuat ? 'Tutup' : 'Buka'"></span>
                    </button>
                    <div x-show="openBuat" x-cloak class="space-y-2 pt-1 border-t border-zinc-100 dark:border-zinc-800">
                        <input type="text" wire:model="judulKegiatan" placeholder="Judul / Tema Kegiatan Pembinaan" class="w-full rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-3 py-2 text-xs text-zinc-900 dark:text-zinc-100">
                        <div class="grid grid-cols-2 gap-2">
                            <select wire:model="jenisKegiatan" class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-2.5 py-2 text-xs text-zinc-900 dark:text-zinc-100">
                                <option value="briefing_pembekalan">Briefing / Pembekalan</option>
                                <option value="pembinaan_awal">Pembinaan Awal</option>
                                <option value="konsultasi">Konsultasi</option>
                            </select>
                            <input type="date" wire:model="tanggalKegiatan" class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-2.5 py-2 text-xs text-zinc-900 dark:text-zinc-100">
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="time" wire:model="waktuMulaiKegiatan" class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-2.5 py-2 text-xs text-zinc-900 dark:text-zinc-100">
                            <input type="time" wire:model="waktuSelesaiKegiatan" class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-2.5 py-2 text-xs text-zinc-900 dark:text-zinc-100">
                        </div>
                        <input type="text" wire:model="tempatKegiatan" placeholder="Tempat / Media (mis. Aula Dinas / Zoom)" class="w-full rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-3 py-2 text-xs text-zinc-900 dark:text-zinc-100">
                        <select wire:model="materiKegiatanId" class="w-full rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-3 py-2 text-xs text-zinc-900 dark:text-zinc-100">
                            <option value="">-- Tautkan Materi Bank Materi (Opsional) --</option>
                            @foreach($materis as $mt)
                                <option value="{{ $mt->id }}">{{ $mt->kode_modul }} - {{ $mt->judul }}</option>
                            @endforeach
                        </select>
                        <div class="flex gap-2">
                            <button type="button" wire:click="buatKegiatan" class="flex-1 py-2 rounded-xl bg-sky-600 text-white text-xs font-bold cursor-pointer">
                                {{ $editingKegiatanId ? 'Simpan Perubahan' : 'Simpan Jadwal & Kirim Notif' }}
                            </button>
                            @if($editingKegiatanId)
                                <button type="button" wire:click="batalEditKegiatan" class="px-3 py-2 rounded-xl bg-zinc-200 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-200 text-xs font-bold cursor-pointer">Batal</button>
                            @endif
                        </div>
                    </div>
                </div>
            @endif

            @forelse($kegiatans as $kg)
                @php
                    $absenSaya = $kg->pesertas->firstWhere('user_id', $user->id);
                    $sudahMulai = $kg->status === 'berlangsung'
                        || ($kg->tanggal && ($kg->tanggal->isPast() || ($kg->tanggal->isToday() && (! $kg->waktu_mulai || now()->format('H:i:s') >= (string) $kg->waktu_mulai))));
                @endphp
                <div class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 p-3.5 shadow-xs space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[10px] font-bold text-sky-700 dark:text-sky-300">
                            {{ $kg->tanggal?->format('d/m/Y') }}
                            @if($kg->waktu_mulai) • {{ substr((string) $kg->waktu_mulai, 0, 5) }} WIB @endif
                        </span>
                        <div class="flex items-center gap-1">
                            <span class="px-2 py-0.5 rounded-full bg-zinc-100 dark:bg-zinc-800 text-[10px] font-bold uppercase text-zinc-700 dark:text-zinc-300">{{ $kg->status }}</span>
                            <a href="{{ route('pembinaan.kegiatan.pdf', $kg) }}" target="_blank" title="Cetak Daftar Hadir PDF" aria-label="Cetak Daftar Hadir PDF"
                                class="w-8 h-8 rounded-full flex items-center justify-center text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 active:scale-90 transition">
                                <span class="material-symbols-rounded text-[18px]">print</span>
                            </a>
                            @if($user->hasAnyRole(['super_admin', 'admin', 'admin_kepegawaian', 'pa']) || $user->isKepalaBidang() || $user->isSekretaris())
                                <button type="button" wire:click="editKegiatan({{ $kg->id }})" title="Edit Kegiatan" aria-label="Edit Kegiatan"
                                    class="w-8 h-8 rounded-full flex items-center justify-center text-zinc-600 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800 active:scale-90 transition cursor-pointer">
                                    <span class="material-symbols-rounded text-[18px]">edit</span>
                                </button>
                                <button type="button" @click="$dispatch('sakti-confirm', { title: 'Hapus Kegiatan?', message: 'Hapus jadwal kegiatan ini beserta seluruh data peserta yang hadir?', wireId: '{{ $this->getId() }}', method: 'hapusKegiatan', params: [{{ $kg->id }}] })" title="Hapus Kegiatan" aria-label="Hapus Kegiatan"
                                    class="w-8 h-8 rounded-full flex items-center justify-center text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/40 active:scale-90 transition cursor-pointer">
                                    <span class="material-symbols-rounded text-[18px]">delete</span>
                                </button>
                            @endif
                        </div>
                    </div>
                    <h3 class="text-xs font-bold text-zinc-900 dark:text-zinc-100">{{ $kg->judul }}</h3>
                    <p class="text-[11px] text-zinc-500 dark:text-zinc-400">Pembina: {{ $kg->pembina?->name ?? '-' }} | {{ $kg->tempat_media ?? '-' }}</p>

                    <div class="pt-0.5">
                        @if($absenSaya && $absenSaya->waktu_absen)
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 text-[11px] font-semibold">
                                <span class="material-symbols-rounded text-[14px]">check_circle</span>
                                Hadir: {{ $absenSaya->waktu_absen->format('d/m/Y H:i') }}
                            </span>
                        @elseif($kg->status !== 'selesai' && $sudahMulai)
                            <button type="button" wire:click="absenKegiatan({{ $kg->id }})" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-sky-600 text-white text-[11px] font-semibold active:scale-95 transition cursor-pointer">
                                <span class="material-symbols-rounded text-[15px]">draw</span>
                                Tanda Tangan Kehadiran
                            </button>
                        @elseif($kg->status !== 'selesai')
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 text-[10px] font-semibold">
                                <span class="material-symbols-rounded text-[14px]">schedule</span>
                                Menunggu Jadwal Dimulai
                            </span>
                        @endif
                    </div>

                    @if($kg->pesertas->isNotEmpty())
                        <div class="pt-1.5 border-t border-zinc-100 dark:border-zinc-800">
                            <p class="text-[10px] font-bold text-zinc-600 dark:text-zinc-400 mb-1">Pegawai Hadir ({{ $kg->pesertas->count() }}):</p>
                            <div class="flex flex-wrap gap-1">
                                @foreach($kg->pesertas as $ps)
                                    <span class="px-2 py-0.5 rounded-md bg-zinc-100 dark:bg-zinc-800 text-[10px] text-zinc-700 dark:text-zinc-300">{{ $ps->user?->name }}</span>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            @empty
                <div class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 p-6 text-center text-xs text-zinc-500 dark:text-zinc-400">Belum ada jadwal kegiatan pembinaan.</div>
            @endforelse

            <div class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 p-3.5 shadow-xs space-y-2">
                <h3 class="text-xs font-bold text-zinc-900 dark:text-zinc-100">Histori Kehadiran Pembinaan Saya ({{ $historiSaya->count() }})</h3>
                @forelse($historiSaya as $hs)
                    <div class="flex items-center justify-between gap-2 py-1 border-b border-zinc-100 dark:border-zinc-800 last:border-0 text-[11px]">
                        <div>
                            <p class="font-semibold text-zinc-800 dark:text-zinc-100">{{ $hs->kegiatan?->judul ?? '-' }}</p>
                            <p class="text-[10px] text-zinc-500">{{ $hs->kegiatan?->tanggal?->format('d/m/Y') }} • {{ $hs->kegiatan?->tempat_media ?? '-' }}</p>
                        </div>
                        <span class="px-2 py-0.5 rounded-md bg-emerald-100 dark:bg-emerald-900/50 text-emerald-700 dark:text-emerald-300 text-[10px] font-bold">{{ $hs->waktu_absen?->format('d/m H:i') }}</span>
                    </div>
                @empty
                    <p class="text-[11px] text-zinc-500 dark:text-zinc-400">Belum ada riwayat kehadiran pembinaan tercatat pada akun Anda.</p>
                @endforelse
            </div>
        @elseif($tab === 'konsultasi')
            <div class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 p-3.5 space-y-2.5 shadow-xs">
                <h3 class="text-xs font-bold text-zinc-900 dark:text-zinc-100">Buat Jadwal Konsultasi / Pengaduan Rahasia</h3>
                <select wire:model.live="jenisTiket" class="w-full rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-3 py-2 text-xs text-zinc-900 dark:text-zinc-100">
                    <option value="konsultasi_disiplin">Konsultasi Disiplin &amp; Aturan (Notif ke Kabid &amp; Pimpinan)</option>
                    <option value="pengaduan_pelanggaran">Pengaduan Rahasia Pelanggaran</option>
                </select>
                @if($jenisTiket === 'pengaduan_pelanggaran')
                    <select wire:model="terlaporId" class="w-full rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-3 py-2 text-xs text-zinc-900 dark:text-zinc-100">
                        <option value="">-- Pilih Terlapor (Identitas Anda Otomatis Disembunyikan) --</option>
                        @foreach($daftarPegawai as $pg)
                            <option value="{{ $pg->id }}">{{ $pg->name }}</option>
                        @endforeach
                    </select>
                @endif
                <input type="text" wire:model="judulTiket" placeholder="Judul topik konsultasi / pengaduan" class="w-full rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-3 py-2 text-xs text-zinc-900 dark:text-zinc-100">
                <input type="datetime-local" wire:model="jadwalKonsultasi" class="w-full rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-3 py-2 text-xs text-zinc-900 dark:text-zinc-100">
                <textarea wire:model="uraianTiket" rows="3" placeholder="Uraian konsultasi atau pengaduan..." class="w-full rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-3 py-2 text-xs text-zinc-900 dark:text-zinc-100"></textarea>
                <button type="button" wire:click="kirimKonsultasi" class="w-full py-2.5 rounded-xl bg-sky-600 text-white text-xs font-bold cursor-pointer">Kirim &amp; Notifikasi Pimpinan</button>
            </div>

            @foreach($tikets as $tk)
                <div class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 p-3.5 space-y-1 shadow-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-bold text-sky-700 dark:text-sky-300">{{ $tk->kode_tiket }}</span>
                        <span class="px-2 py-0.5 rounded-full bg-zinc-100 dark:bg-zinc-800 text-[10px] font-bold uppercase text-zinc-700 dark:text-zinc-300">{{ $tk->status }}</span>
                    </div>
                    <h4 class="text-xs font-bold text-zinc-900 dark:text-zinc-100">{{ $tk->judul }}</h4>
                    <p class="text-[11px] text-zinc-500 dark:text-zinc-400">
                        Pelapor: {{ $tk->bolehLihatIdentitasPelapor($user) ? ($tk->pelapor?->name ?? '-') : 'Dirahasiakan' }}
                        @if($tk->jadwal_konsultasi_at) | Jadwal: {{ $tk->jadwal_konsultasi_at->format('d/m/Y H:i') }} @endif
                    </p>
                    @if($tk->tanggapan_resmi)
                        <div class="mt-1.5 p-2 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-[11px] text-emerald-800 dark:text-emerald-200">
                            <strong>Tanggapan:</strong> {{ $tk->tanggapan_resmi }}
                        </div>
                    @endif
                </div>
            @endforeach
        @elseif($tab === 'kasus' && $bolehTabKasus)
            @php
                $rekapanBelum = collect($rekapanBerkasus)->where('status_tindak_lanjut', 'belum_diproses')->values();
            @endphp
            {{-- Sub-tab Pelanggaran: Belum Diproses vs Sudah Diproses --}}
            <div class="grid grid-cols-2 gap-1.5 p-1 rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 shadow-xs">
                <button type="button" wire:click="$set('subTabPelanggaran', 'belum')"
                    class="h-9 rounded-xl text-xs font-bold transition cursor-pointer {{ $subTabPelanggaran === 'belum' ? 'bg-rose-600 text-white shadow-xs' : 'text-zinc-600 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800' }}">
                    Belum Diproses ({{ $rekapanBelum->count() }})
                </button>
                <button type="button" wire:click="$set('subTabPelanggaran', 'sudah')"
                    class="h-9 rounded-xl text-xs font-bold transition cursor-pointer {{ $subTabPelanggaran === 'sudah' ? 'bg-emerald-600 text-white shadow-xs' : 'text-zinc-600 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800' }}">
                    Sudah Diproses ({{ $kasusList->count() }})
                </button>
            </div>

            @if($subTabPelanggaran === 'belum')
            {{-- Penjaringan Otomatis Data Absensi Semua Bulan (Per Bulan, Risiko, & Filter) --}}
            <div class="rounded-2xl bg-white dark:bg-zinc-900 border border-sky-200/80 dark:border-sky-800/60 p-3.5 shadow-xs space-y-2.5">
                <div>
                    <h3 class="text-xs font-extrabold text-zinc-900 dark:text-zinc-100">
                        Penjaringan Absensi {{ now()->year }} ({{ $rekapanBelum->count() }} Pegawai Belum Diproses)
                    </h3>
                    <p class="text-[10px] text-zinc-500 dark:text-zinc-400">Urutan risiko tertinggi • Draf diproses per pegawai setelah validasi atasan</p>
                </div>

                {{-- Filter Penjaringan (Bidang, Jenis Pegawai, Ambang) --}}
                <div class="grid {{ $aksesSemuaBidang && $bidangOptions->isNotEmpty() ? 'grid-cols-3' : 'grid-cols-2' }} gap-1.5">
                    @if($aksesSemuaBidang && $bidangOptions->isNotEmpty())
                        <select wire:model.live="filterBidangId" class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-2.5 py-1.5 text-[11px] text-zinc-800 dark:text-zinc-200">
                            <option value="">Semua Bidang</option>
                            @foreach($bidangOptions as $bd)
                                <option value="{{ $bd->id }}">{{ $bd->nama }}</option>
                            @endforeach
                        </select>
                    @endif
                    <select wire:model.live="filterJenisAsn" class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-2.5 py-1.5 text-[11px] text-zinc-800 dark:text-zinc-200">
                        <option value="">Semua Jenis ASN</option>
                        <option value="pns">PNS</option>
                        <option value="pppk">PPPK</option>
                        <option value="pppk_paruh_waktu">PPPK Paruh Waktu</option>
                    </select>
                    <select wire:model.live="filterAmbang" class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-2.5 py-1.5 text-[11px] text-zinc-800 dark:text-zinc-200">
                        <option value="">Semua Ambang</option>
                        <option value="berat">Ambang Berat</option>
                        <option value="sedang">Ambang Sedang</option>
                        <option value="ringan">Ambang Ringan</option>
                        <option value="paruh_waktu">PPPK Paruh Waktu</option>
                        <option value="perlu_verifikasi">Perlu Verifikasi Data</option>
                    </select>
                </div>

                <div class="space-y-2.5">
                    @forelse($rekapanBelum as $row)
                        @php
                            $pg = $row['user'];
                            $kasusAktif = $row['kasus_aktif'];
                            $bulanBermasalah = collect($row['rincian_bulanan'])->filter(fn ($b) => $b['alpa'] > 0 || $b['terlambat'] > 0);
                            $statusBadge = match($row['status_tindak_lanjut']) {
                                'dalam_pembinaan' => 'bg-sky-100 dark:bg-sky-900/50 text-sky-800 dark:text-sky-200',
                                'dalam_pemeriksaan' => 'bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-200',
                                'sudah_diputus' => 'bg-emerald-100 dark:bg-emerald-900/50 text-emerald-800 dark:text-emerald-200',
                                default => 'bg-zinc-200 dark:bg-zinc-800 text-zinc-800 dark:text-zinc-200',
                            };
                            $ambangBadge = match($row['ambang_tingkat']) {
                                'berat' => 'bg-rose-100 dark:bg-rose-950/70 text-rose-800 dark:text-rose-200 border-rose-200 dark:border-rose-800',
                                'sedang' => 'bg-amber-100 dark:bg-amber-950/70 text-amber-800 dark:text-amber-200 border-amber-200 dark:border-amber-800',
                                'paruh_waktu' => 'bg-purple-100 dark:bg-purple-950/70 text-purple-800 dark:text-purple-200 border-purple-200 dark:border-purple-800',
                                default => 'bg-sky-100 dark:bg-sky-950/70 text-sky-800 dark:text-sky-200 border-sky-200 dark:border-sky-800',
                            };
                            $trenBadge = match($row['tren_3_bulan']) {
                                'memburuk' => 'bg-rose-50 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300',
                                'membaik' => 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300',
                                default => 'bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-300',
                            };
                        @endphp
                        <div wire:key="rekap-{{ $pg->id }}-{{ $row['status_tindak_lanjut'] }}" wire:click="bukaDetailRekap({{ $pg->id }})"
                            class="rounded-xl border border-zinc-200/80 dark:border-zinc-800 bg-zinc-50/70 dark:bg-zinc-950/60 hover:border-sky-300 dark:hover:border-sky-700 p-3 space-y-2 cursor-pointer transition">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0 space-y-0.5">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="text-xs font-bold text-zinc-900 dark:text-zinc-100">{{ $pg->name }}</span>
                                        <span class="px-1.5 py-0.5 rounded-md text-[9px] font-bold {{ $statusBadge }}">
                                            {{ $row['status_tindak_lanjut_label'] }}
                                        </span>
                                        @if($row['is_paruh_waktu'])
                                            <span class="px-1.5 py-0.5 rounded-md bg-purple-600 text-white text-[9px] font-bold">
                                                PPPK Paruh Waktu • Cek Jam Kerja
                                            </span>
                                        @endif
                                    </div>
                                    <div class="text-[10px] text-zinc-600 dark:text-zinc-300">
                                        Bidang: <strong>{{ $pg->bidang?->nama ?? '-' }}</strong> • Atasan: <strong>{{ $pg->atasan?->name ?? 'Belum diatur' }}</strong>
                                    </div>
                                </div>
                                @if($kasusAktif)
                                    <a href="{{ route('mobile.disiplin.show', $kasusAktif) }}" @click.stop
                                        class="shrink-0 px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[10px] font-bold">
                                        {{ $kasusAktif->nomor_register }}
                                    </a>
                                @else
                                    <div class="shrink-0 flex items-center gap-1">
                                        <button type="button" wire:click.stop="bukaDetailRekap({{ $pg->id }})"
                                            class="px-2.5 py-1 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-[10px] font-bold cursor-pointer">
                                            Validasi &amp; Proses
                                        </button>
                                        <button type="button" @click.stop="$dispatch('open-batal-pelanggaran-modal', { id: {{ $pg->id }}, name: @js($pg->name), total: {{ (int) $row['total_alpa'] }} })"
                                            title="Batalkan Pelanggaran"
                                            class="px-2 py-1 rounded-lg border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-900 text-zinc-700 dark:text-zinc-200 hover:bg-zinc-100 dark:hover:bg-zinc-800 text-[10px] font-bold cursor-pointer">
                                            Batalkan
                                        </button>
                                    </div>
                                @endif
                            </div>

                            {{-- Ambang, Saran Hukuman & Kewenangan --}}
                            <div class="rounded-lg border px-2.5 py-1.5 text-[10px] space-y-0.5 {{ $ambangBadge }}">
                                <div><strong>Ambang:</strong> {{ $row['ambang_label'] }}</div>
                                <div><strong>Kewenangan:</strong> {{ $row['kewenangan'] }}</div>
                            </div>

                            {{-- Total Alpa, Alpa Terakhir, Tren 3 Bulan & Status Verifikasi --}}
                            <div class="flex flex-wrap items-center gap-1.5 text-[10px] font-bold">
                                <span class="px-2 py-0.5 rounded-md bg-rose-100 dark:bg-rose-900/50 text-rose-800 dark:text-rose-200">
                                    Total Alpa: {{ $row['total_alpa'] }} hr
                                </span>
                                @if($row['tanggal_alpa_terakhir'])
                                    <span class="px-2 py-0.5 rounded-md bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-300">
                                        Alpa Terakhir: {{ \Carbon\Carbon::parse($row['tanggal_alpa_terakhir'])->format('d/m/Y') }}
                                    </span>
                                @endif
                                <span class="px-2 py-0.5 rounded-md {{ $trenBadge }}">
                                    Tren 3 Bln: {{ $row['tren_label'] }}
                                </span>
                                @if($row['total_terlambat'] > 0)
                                    <span class="px-2 py-0.5 rounded-md bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-200">
                                        Terlambat: {{ $row['total_terlambat'] }}x
                                    </span>
                                @endif
                            </div>

                            <div class="text-[10px] {{ $row['perlu_verifikasi'] ? 'text-amber-700 dark:text-amber-300 font-semibold' : 'text-emerald-700 dark:text-emerald-300' }}">
                                Verifikasi: {{ $row['verifikasi_label'] }}
                            </div>

                            @if($bulanBermasalah->isNotEmpty())
                                <div class="flex flex-wrap gap-1 pt-0.5">
                                    @foreach($bulanBermasalah as $b)
                                        <span class="px-1.5 py-0.5 rounded bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 text-[10px] text-zinc-700 dark:text-zinc-300">
                                            {{ $b['nama_bulan'] }}:
                                            @if($b['alpa'] > 0)<strong class="text-rose-600 dark:text-rose-400">{{ $b['alpa'] }}A</strong>@endif
                                            @if($b['terlambat'] > 0)<span class="text-amber-600 dark:text-amber-300">{{ $b['terlambat'] }}T</span>@endif
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @empty
                        <p class="text-[11px] text-zinc-500 dark:text-zinc-400 py-4 text-center">Semua pelanggaran sudah diproses atau tidak ada yang sesuai filter.</p>
                    @endforelse
                </div>
            </div>
            @else
            @if($user->hasAnyRole(['super_admin', 'superadmin', 'admin_kepegawaian', 'pengelola_absensi']) && $kasusList->isNotEmpty())
                <div class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 p-3 flex flex-wrap items-center justify-between gap-2 shadow-xs">
                    <label class="inline-flex items-center gap-2 text-xs font-bold text-zinc-700 dark:text-zinc-200 cursor-pointer">
                        <input type="checkbox"
                            @change="$wire.set('selectedKasusIds', $event.target.checked ? @js($kasusList->pluck('id')->map(fn ($i) => (string) $i)->values()->all()) : [])"
                            :checked="false"
                            class="w-4 h-4 rounded border-zinc-300 text-rose-600 focus:ring-rose-500">
                        <span>Pilih Semua</span>
                    </label>
                    <div class="flex items-center gap-1.5">
                        @if(count($selectedKasusIds) > 0)
                            <button type="button"
                                @click="$dispatch('sakti-confirm', { title: 'Hapus Terpilih?', message: 'Hapus {{ count($selectedKasusIds) }} data pelanggaran yang dipilih beserta log dan dokumennya?', wireId: '{{ $this->getId() }}', method: 'simulasiHapusTerpilih', params: [] })"
                                class="px-3 py-1.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-[11px] font-bold cursor-pointer">
                                Hapus Terpilih ({{ count($selectedKasusIds) }})
                            </button>
                        @endif
                        <button type="button"
                            @click="$dispatch('sakti-confirm', { title: 'Hapus Semua Data?', message: 'Hapus seluruh {{ $kasusList->count() }} data pelanggaran beserta log dan dokumennya?', wireId: '{{ $this->getId() }}', method: 'simulasiHapusSemua', params: [] })"
                            class="px-3 py-1.5 rounded-xl bg-rose-50 dark:bg-rose-950/40 hover:bg-rose-100 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800 text-[11px] font-bold cursor-pointer">
                            Hapus Semua
                        </button>
                    </div>
                </div>
            @endif
            @forelse($kasusList as $ks)
                <div wire:key="kasus-{{ $ks->id }}-{{ $ks->status_alur }}" class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 p-3.5 shadow-xs space-y-1">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            @if($user->hasAnyRole(['super_admin', 'superadmin', 'admin_kepegawaian', 'pengelola_absensi']))
                                <input type="checkbox" wire:model.live="selectedKasusIds" value="{{ $ks->id }}" aria-label="Pilih {{ $ks->nomor_register }}"
                                    class="w-4 h-4 rounded border-zinc-300 text-rose-600 focus:ring-rose-500 shrink-0 cursor-pointer">
                            @endif
                            <a href="{{ route('mobile.disiplin.show', $ks) }}" class="text-[10px] font-bold text-sky-700 dark:text-sky-300 truncate">{{ $ks->nomor_register }} • {{ strtoupper(str_replace('_', ' ', $ks->jenis_asn)) }}</a>
                        </div>
                        <div class="flex items-center gap-1">
                            <span class="px-2 py-0.5 rounded-full bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-300 text-[10px] font-bold">{{ $ks->status_label }}</span>
                            @if($user->hasAnyRole(['super_admin', 'superadmin', 'admin_kepegawaian', 'pengelola_absensi']))
                                <button type="button" @click="$dispatch('sakti-confirm', { title: 'Hapus Data Simulasi?', message: 'Hapus data pelanggaran simulasi ini?', wireId: '{{ $this->getId() }}', method: 'simulasiHapus', params: [{{ $ks->id }}] })" title="Hapus Simulasi" aria-label="Hapus Simulasi"
                                    class="w-7 h-7 rounded-full inline-flex items-center justify-center text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 cursor-pointer">
                                    <span class="material-symbols-rounded text-[16px]">delete</span>
                                </button>
                            @endif
                        </div>
                    </div>
                    <a href="{{ route('mobile.disiplin.show', $ks) }}" class="block space-y-1">
                        <h3 class="text-xs font-bold text-zinc-900 dark:text-zinc-100">{{ $ks->pegawai?->name }}</h3>
                        <p class="text-[11px] text-zinc-500 dark:text-zinc-400 line-clamp-2">{{ $ks->uraian_dugaan }}</p>
                        @if($ks->status_alur === 'dibatalkan' && $ks->catatan_keputusan)
                            <p class="text-[11px] font-semibold text-rose-600 dark:text-rose-400">{{ $ks->catatan_keputusan }}</p>
                        @endif
                        <p class="text-[10px] text-zinc-400 dark:text-zinc-500">Diketahui: {{ $ks->tanggal_dugaan_diketahui?->format('d/m/Y') }} | Batas 30 Hr: {{ $ks->deadline_perbup_30_hari_at?->format('d/m/Y') ?? '-' }}</p>
                    </a>
                </div>
            @empty
                <div class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 p-6 text-center text-xs text-zinc-500 dark:text-zinc-400">Belum ada pelanggaran yang sudah diproses.</div>
            @endforelse
            @endif

            {{-- Modal Detail Penjaringan Absensi & Pembatalan Pelanggaran --}}
            @if($detailRekap)
                @php
                    $dUser = $detailRekap['user'];
                    $dKasus = $detailRekap['kasus_aktif'];
                    $dBulan = collect($detailRekap['rincian_bulanan'])->filter(fn ($b) => $b['alpa'] > 0 || $b['terlambat'] > 0);
                @endphp
                <div wire:click.self="tutupDetailRekap" class="fixed inset-0 z-[125] bg-slate-950/80 backdrop-blur-xs flex items-end sm:items-center justify-center p-3">
                    <div class="w-full max-w-lg max-h-[82vh] flex flex-col overflow-hidden rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 shadow-2xl">
                        <div class="shrink-0 flex items-start justify-between gap-2 border-b border-zinc-100 dark:border-zinc-800 p-4 pb-3 bg-white dark:bg-zinc-900">
                            <div>
                                <h4 class="text-sm font-extrabold text-zinc-900 dark:text-zinc-100">{{ $dUser->name }}</h4>
                                <p class="text-[11px] text-zinc-500 dark:text-zinc-400">
                                    {{ $dUser->nip ?: '-' }} • {{ $dUser->bidang?->nama ?? '-' }} • {{ strtoupper(str_replace('_', ' ', $dUser->status_kepegawaian?->value ?? (string) $dUser->status_kepegawaian)) }}
                                </p>
                                <p class="text-[10px] text-zinc-500 dark:text-zinc-400">Atasan Langsung: {{ $dUser->atasan?->name ?? '-' }}</p>
                            </div>
                            <button type="button" wire:click="tutupDetailRekap" title="Tutup" aria-label="Tutup" class="w-9 h-9 rounded-full bg-zinc-100 dark:bg-zinc-800 hover:bg-zinc-200 text-zinc-600 dark:text-zinc-300 flex items-center justify-center shrink-0 cursor-pointer">
                                <span class="material-symbols-rounded text-[18px]">close</span>
                            </button>
                        </div>

                        <div class="flex-1 overflow-y-auto p-4 space-y-3">
                            <div class="flex flex-wrap gap-2 text-[11px] font-bold">
                                <span class="px-2.5 py-1 rounded-lg bg-rose-100 dark:bg-rose-900/50 text-rose-800 dark:text-rose-200">Total Alpa: {{ $detailRekap['total_alpa'] }} hari</span>
                                <span class="px-2.5 py-1 rounded-lg bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-200">Total Terlambat: {{ $detailRekap['total_terlambat'] }} kali</span>
                                <span class="px-2.5 py-1 rounded-lg bg-sky-100 dark:bg-sky-900/50 text-sky-800 dark:text-sky-200">{{ $detailRekap['status_tindak_lanjut_label'] }}</span>
                            </div>

                            <div class="rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 p-3 text-[11px] space-y-1">
                                <div><strong>Ambang &amp; Saran:</strong> {{ $detailRekap['ambang_label'] }}</div>
                                <div><strong>Kewenangan:</strong> {{ $detailRekap['kewenangan'] }}</div>
                                <div><strong>Tren 3 Bulan:</strong> {{ $detailRekap['tren_label'] }}</div>
                                <div><strong>Verifikasi Data:</strong> {{ $detailRekap['verifikasi_label'] }}</div>
                            </div>

                            <div class="space-y-2">
                                <div class="text-[11px] font-bold text-zinc-700 dark:text-zinc-200">Rincian Tanggal per Bulan ({{ $detailRekap['tahun'] }})</div>
                                @foreach($dBulan as $b)
                                    <div class="rounded-xl border border-zinc-200/80 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 p-2.5 space-y-1">
                                        <div class="flex items-center justify-between text-[11px] font-bold">
                                            <span class="text-zinc-800 dark:text-zinc-200">{{ $b['nama_bulan'] }} {{ $detailRekap['tahun'] }}</span>
                                            <span class="text-rose-600 dark:text-rose-400">
                                                {{ $b['alpa'] }} alpa{{ $b['terlambat'] > 0 ? ' • ' . $b['terlambat'] . ' terlambat' : '' }}
                                            </span>
                                        </div>
                                        @if(!empty($b['tanggal_alpa']))
                                            <p class="text-[10px] text-zinc-500 dark:text-zinc-400 leading-relaxed">
                                                Tanggal: {{ collect($b['tanggal_alpa'])->map(fn ($t) => \Carbon\Carbon::parse($t)->format('d/m/Y'))->implode(', ') }}
                                            </p>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="shrink-0 p-4 pt-3 border-t border-zinc-100 dark:border-zinc-800 bg-white dark:bg-zinc-900 space-y-2.5">
                            @if($dKasus)
                                <a href="{{ route('mobile.disiplin.show', $dKasus) }}"
                                    class="w-full py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold flex items-center justify-center">
                                    Buka Detail Pelanggaran ({{ $dKasus->nomor_register }})
                                </a>
                            @else
                                <button type="button" wire:click="bukaKasusDariRekap({{ $dUser->id }})"
                                    class="w-full py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold cursor-pointer">
                                    Proses Pembinaan
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            @endif
        @endif
    </div>

    {{-- Modal Viewer Materi In-App (Tanpa Buka Tab Baru) --}}
    <div x-show="previewOpen" x-cloak x-transition.opacity
        class="fixed inset-0 z-[120] bg-slate-950/85 backdrop-blur-xs flex flex-col p-3"
        @keydown.escape.window="previewOpen = false">
        <div class="flex items-center justify-between gap-2 text-white pb-2">
            <p class="text-xs font-bold truncate" x-text="previewTitle"></p>
            <button type="button" @click="previewOpen = false" title="Tutup" aria-label="Tutup"
                class="w-9 h-9 rounded-full bg-white/15 hover:bg-white/25 flex items-center justify-center shrink-0 cursor-pointer">
                <span class="material-symbols-rounded text-[20px]">close</span>
            </button>
        </div>
        <div class="flex-1 min-h-0 flex items-center justify-center overflow-auto rounded-2xl bg-zinc-900/60 p-2" @click.self="previewOpen = false">
            <template x-if="previewType === 'image'">
                <img :src="previewUrl" :alt="previewTitle" class="max-w-full max-h-full object-contain rounded-xl">
            </template>
            <template x-if="previewType === 'pdf'">
                <iframe :src="previewUrl" class="w-full h-full rounded-xl bg-white"></iframe>
            </template>
        </div>
    </div>

    {{-- Modal Pembatalan Pelanggaran (Konsisten dengan Modal Koreksi di Persetujuan) --}}
    <div x-data="{ open: false, itemId: null, itemName: '', totalAlpa: 0, alasan: '' }"
        @open-batal-pelanggaran-modal.window="itemId = $event.detail.id; itemName = $event.detail.name || ''; totalAlpa = $event.detail.total || 0; alasan = ''; open = true"
        @keydown.escape.window="open = false"
        x-show="open" x-cloak wire:ignore.self
        class="fixed inset-0 z-[999] flex items-center justify-center bg-slate-950/75 backdrop-blur-xs p-4">
        <div @click.outside="open = false"
            class="w-full max-w-sm bg-white dark:bg-zinc-900 rounded-3xl p-5 shadow-2xl border border-zinc-200 dark:border-zinc-800 space-y-3">
            <div>
                <h3 class="text-sm font-extrabold text-zinc-900 dark:text-zinc-100">Batalkan Pelanggaran</h3>
                <p class="text-[11px] text-zinc-500 dark:text-zinc-400">
                    <span x-text="itemName"></span> • Total Alpa: <span x-text="totalAlpa"></span> hr
                </p>
            </div>
            <textarea x-model="alasan" rows="3" placeholder="Tuliskan alasan pembatalan (min. 5 karakter)..."
                class="w-full rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 p-3 text-xs text-zinc-900 dark:text-zinc-100 outline-none focus:border-rose-500"></textarea>
            <div class="grid grid-cols-2 gap-2">
                <button type="button" @click="open = false"
                    class="py-2 rounded-xl bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-200 text-xs font-bold cursor-pointer">
                    Batal
                </button>
                <button type="button"
                    @click="if (alasan.trim().length < 5) { alert('Alasan pembatalan wajib diisi minimal 5 karakter.'); return; } $wire.batalkanDariRekap(itemId, alasan.trim(), totalAlpa).then(() => { open = false; })"
                    wire:loading.attr="disabled" wire:target="batalkanDariRekap"
                    class="py-2 rounded-xl bg-rose-600 hover:bg-rose-700 disabled:opacity-60 text-white text-xs font-bold cursor-pointer">
                    <span wire:loading.remove wire:target="batalkanDariRekap">Simpan Pembatalan</span>
                    <span wire:loading wire:target="batalkanDariRekap">Menyimpan...</span>
                </button>
            </div>
        </div>
    </div>
</div>
