<div class="pb-24">
    <!-- Header -->
    <div class="flex items-center justify-between gap-2 mb-4">
        <div class="flex items-center gap-2.5">
            <a href="{{ route('mobile.dashboard') }}" wire:navigate
                class="w-9 h-9 rounded-xl bg-white border border-slate-200 flex items-center justify-center text-slate-600 shadow-xs active:scale-95 transition">
                <i class="fa-solid fa-arrow-left text-sm"></i>
            </a>
            <div>
                <h1 class="text-lg font-extrabold text-slate-800 tracking-tight">Dinas Luar</h1>
                <p class="text-[11px] text-slate-500 font-medium">Tambah jadwal & surat tugas dinas luar</p>
            </div>
        </div>

        <button type="button" wire:click="bukaForm()"
            class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold shadow-sm flex items-center gap-1.5 active:scale-95 transition cursor-pointer">
            <i class="fa-solid fa-plus"></i>
            <span>Tambah</span>
        </button>
    </div>

    <!-- Tab Switcher (Khusus Superadmin) -->
    @if (auth()->user()?->hasRole('super_admin'))
        <div class="grid grid-cols-2 gap-1.5 p-1 mb-4 bg-slate-100 rounded-2xl border border-slate-200/70">
            <button type="button" wire:click="setTab('saya')"
                class="py-2 px-3 rounded-xl text-xs font-extrabold transition-all flex items-center justify-center gap-1.5 cursor-pointer {{ $activeTab === 'saya' ? 'bg-white text-slate-800 shadow-xs' : 'text-slate-500 hover:text-slate-700' }}">
                <i class="fa-solid fa-briefcase"></i>
                <span>Dinas Luar Saya</span>
            </button>
            <button type="button" wire:click="setTab('verifikasi')"
                class="py-2 px-3 rounded-xl text-xs font-extrabold transition-all flex items-center justify-center gap-1.5 cursor-pointer {{ $activeTab === 'verifikasi' ? 'bg-white text-slate-800 shadow-xs' : 'text-slate-500 hover:text-slate-700' }}">
                <i class="fa-solid fa-shield-check text-indigo-600"></i>
                <span>{{ $canVerify ? 'Verifikasi Admin' : 'Semua Dinas Luar' }}</span>
                @if ($canVerify && $countMenunggu > 0)
                    <span class="px-1.5 py-0.5 rounded-full text-[11px] bg-rose-500 text-white font-extrabold">
                        {{ $countMenunggu }}
                    </span>
                @endif
            </button>
        </div>
    @endif

    <!-- Filter Status -->
    <div class="flex justify-center flex-wrap gap-2 pb-2 mb-4">
        @foreach (['semua' => 'Semua', 'menunggu' => 'Menunggu', 'disetujui' => 'Diverifikasi', 'ditolak' => 'Ditolak'] as $key => $label)
            <button type="button" wire:click="setFilter('{{ $key }}')"
                class="px-3.5 py-1.5 rounded-xl text-xs font-bold whitespace-nowrap transition-all cursor-pointer {{ $statusFilter === $key ? 'bg-slate-800 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200' }}">
                {{ $label }}
            </button>
        @endforeach
    </div>

    <!-- Form Tambah / Edit Dinas Luar -->
    @if ($showForm)
        <div class="bg-white rounded-2xl p-4 shadow-md border border-indigo-100 mb-5 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                <h2 class="text-sm font-extrabold text-slate-800">
                    {{ $editingId ? 'Ubah Data Dinas Luar' : 'Tambah Dinas Luar & Surat Tugas' }}
                </h2>
                <button type="button" wire:click="tutupForm"
                    class="w-7 h-7 rounded-lg bg-slate-100 text-slate-500 flex items-center justify-center hover:bg-slate-200 cursor-pointer">
                    <i class="fa-solid fa-xmark text-xs"></i>
                </button>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">
                    Pegawai yang Berangkat <span class="text-rose-500">*</span>
                    <span class="text-[11px] font-semibold text-indigo-600">({{ count($selectedIds) }} dipilih)</span>
                </label>

                <div class="mb-2 p-2.5 rounded-xl border border-indigo-100 bg-indigo-50/50">
                    @if ($selectedPegawaiList->isNotEmpty())
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($selectedPegawaiList as $sel)
                                <span wire:key="sel-pegawai-{{ $sel->id }}"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-indigo-600 text-white text-[11px] font-bold shadow-xs">
                                    <span>{{ $sel->name }}</span>
                                    <button type="button" wire:click="hapusPegawaiPilihan({{ $sel->id }})"
                                        class="w-4 h-4 rounded-full bg-white/20 hover:bg-white/30 flex items-center justify-center text-[10px] cursor-pointer"
                                        title="Hapus dari daftar">
                                        <i class="fa-solid fa-xmark"></i>
                                    </button>
                                </span>
                            @endforeach
                        </div>
                    @else
                        <p class="text-[11px] text-slate-500">Belum ada pegawai dipilih. Centang nama pegawai di bawah.</p>
                    @endif
                </div>

                <div class="relative mb-2">
                    <input type="text" wire:model.live.debounce.250ms="searchPegawai"
                        placeholder="Cari nama pegawai..."
                        class="w-full px-3 py-2 pr-8 rounded-xl border border-slate-200 text-xs bg-slate-50 focus:bg-white focus:outline-hidden focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                    @if (filled($searchPegawai))
                        <button type="button" wire:click="$set('searchPegawai', '')"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer">
                            <i class="fa-solid fa-circle-xmark text-xs"></i>
                        </button>
                    @endif
                </div>

                <div class="max-h-44 overflow-y-auto border border-slate-200 rounded-xl divide-y divide-slate-100 bg-slate-50/40">
                    @forelse ($daftarPegawai as $pg)
                        @php
                            $isSelected = in_array((int) $pg->id, $selectedIds, true);
                        @endphp
                        <label wire:key="opt-pegawai-{{ $pg->id }}"
                            class="flex items-center gap-2.5 px-3 py-2 cursor-pointer transition-colors {{ $isSelected ? 'bg-indigo-50/80 hover:bg-indigo-100/70' : 'hover:bg-slate-100/70' }}">
                            <input type="checkbox" wire:model.live="pegawai_ids" value="{{ $pg->id }}"
                                class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-bold truncate {{ $isSelected ? 'text-indigo-900' : 'text-slate-800' }}">{{ $pg->name }}</p>
                                @if ($pg->nip)
                                    <p class="text-[11px] text-slate-400">NIP. {{ $pg->nip }}</p>
                                @endif
                            </div>
                            @if ($isSelected)
                                <span class="px-2 py-0.5 rounded-md bg-indigo-100 text-indigo-700 text-[10px] font-extrabold shrink-0">
                                    Dipilih
                                </span>
                            @endif
                        </label>
                    @empty
                        <p class="p-3 text-center text-xs text-slate-400">Pegawai tidak ditemukan.</p>
                    @endforelse
                </div>
                @error('pegawai_ids')
                    <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span>
                @enderror
            </div>

            <!-- Tujuan Dinas Luar -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">
                    Tujuan Dinas Luar <span class="text-rose-500">*</span>
                </label>
                <input type="text" wire:model="tujuan" placeholder="Contoh: Kantor Gubernur Sumbar, Padang"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-medium text-slate-800 bg-slate-50/50 focus:bg-white focus:outline-hidden focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                @error('tujuan')
                    <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span>
                @enderror
            </div>

            <!-- Kegiatan / Perihal -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">
                    Kegiatan / Keperluan
                </label>
                <input type="text" wire:model="kegiatan" placeholder="Contoh: Rapat Koordinasi / Pendampingan"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-medium text-slate-800 bg-slate-50/50 focus:bg-white focus:outline-hidden focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
            </div>

            <!-- Tanggal Mulai & Selesai -->
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Tanggal Mulai <span class="text-rose-500">*</span>
                    </label>
                    <x-mobile.date-picker
                        wire:model.live="tanggal_mulai"
                        buttonClass="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-medium text-slate-800 bg-slate-50/50 focus:bg-white focus:outline-hidden focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all"
                    />
                    @error('tanggal_mulai')
                        <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span>
                    @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Tanggal Selesai <span class="text-rose-500">*</span>
                    </label>
                    <x-mobile.date-picker
                        wire:model.live="tanggal_selesai"
                        :min="$tanggal_mulai"
                        buttonClass="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-medium text-slate-800 bg-slate-50/50 focus:bg-white focus:outline-hidden focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all"
                    />
                    @error('tanggal_selesai')
                        <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <!-- Nomor Surat Tugas -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">
                    Nomor Surat Tugas <span class="text-[11px] font-normal text-slate-400">(Opsional)</span>
                </label>
                <input type="text" wire:model="nomor_surat_tugas" placeholder="Contoh: 094/123/Disparpora-2026"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-medium text-slate-800 bg-slate-50/50 focus:bg-white focus:outline-hidden focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
            </div>

            <!-- Upload File Surat Tugas -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">
                    Upload Surat Tugas <span class="text-rose-500">{{ $existingFilePath ? '(Opsional jika tidak diganti)' : '* (Wajib)' }}</span>
                </label>
                <div class="border-2 border-dashed border-slate-200 rounded-2xl p-4 text-center hover:border-indigo-400 transition-all bg-slate-50/30">
                    <input type="file" wire:model="file_surat_tugas" id="file_surat_tugas" class="hidden" accept=".pdf,.jpg,.jpeg,.png">
                    <label for="file_surat_tugas" class="cursor-pointer block">
                        <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center mx-auto mb-2 text-base">
                            <i class="fa-solid fa-file-arrow-up"></i>
                        </div>
                        <span class="text-xs font-bold text-slate-700 block">Pilih File Surat Tugas</span>
                        <span class="text-[11px] text-slate-400 block mt-0.5">Format PDF, JPG, PNG (Maks. 5MB)</span>
                    </label>

                    <div wire:loading wire:target="file_surat_tugas" class="mt-2 text-xs font-bold text-indigo-600">
                        <i class="fa-solid fa-circle-notch fa-spin mr-1"></i> Mengunggah file...
                    </div>

                    @if ($file_surat_tugas)
                        <div class="mt-3 p-2 bg-emerald-50 border border-emerald-200 rounded-xl flex items-center justify-between text-xs text-emerald-800 font-semibold">
                            <span class="truncate">{{ $file_surat_tugas->getClientOriginalName() }}</span>
                            <span class="px-2 py-0.5 rounded-md bg-emerald-100 text-[11px]">Siap</span>
                        </div>
                    @elseif ($existingFilePath)
                        <div class="mt-3 p-2 bg-slate-100 rounded-xl flex items-center justify-between text-xs text-slate-700">
                            <span>Surat tugas sebelumnya tersimpan</span>
                            <a href="{{ asset('storage/' . $existingFilePath) }}" target="_blank" class="text-indigo-600 font-bold hover:underline">Lihat</a>
                        </div>
                    @endif
                </div>
                @error('file_surat_tugas')
                    <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span>
                @enderror
            </div>

            <!-- Laporan Hasil Perjalanan Dinas (Berurutan dengan Angka) -->
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="block text-xs font-bold text-slate-700">
                        Laporan Hasil Perjalanan Dinas
                    </label>
                    <button type="button" wire:click="tambahPoinLaporan"
                        class="text-[11px] font-bold text-indigo-600 hover:text-indigo-700 flex items-center gap-1 cursor-pointer">
                        <i class="fa-solid fa-plus"></i>
                        <span>Tambah Poin</span>
                    </button>
                </div>
                <div class="space-y-2">
                    @foreach ($laporan_poin as $idx => $poin)
                        <div wire:key="form-laporan-{{ $idx }}" class="flex items-start gap-2">
                            <span class="w-6 h-8 rounded-lg bg-indigo-50 text-indigo-700 text-xs font-extrabold flex items-center justify-center shrink-0 border border-indigo-100">
                                {{ $idx + 1 }}.
                            </span>
                            <input type="text" wire:model="laporan_poin.{{ $idx }}"
                                placeholder="Tuliskan poin hasil perjalanan dinas ke-{{ $idx + 1 }}..."
                                class="flex-1 px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 bg-slate-50/50 focus:bg-white focus:outline-hidden focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                            @if (count($laporan_poin) > 1)
                                <button type="button" wire:click="hapusPoinLaporan({{ $idx }})"
                                    class="w-8 h-8 rounded-xl bg-rose-50 text-rose-500 hover:bg-rose-100 flex items-center justify-center shrink-0 cursor-pointer">
                                    <i class="fa-solid fa-xmark text-xs"></i>
                                </button>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Foto-foto Kegiatan (Maks. 5 Foto, Dikompres Otomatis) -->
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="block text-xs font-bold text-slate-700">
                        Foto-foto Kegiatan
                    </label>
                    <span class="text-[11px] font-bold {{ (count($existingFotos) + count($foto_kegiatan_uploads)) >= 5 ? 'text-amber-600' : 'text-slate-500' }}">
                        {{ count($existingFotos) + count($foto_kegiatan_uploads) }}/5 Foto
                    </span>
                </div>

                @if ((count($existingFotos) + count($foto_kegiatan_uploads)) < 5)
                    <label class="flex items-center justify-center gap-2 border-2 border-dashed border-slate-200 rounded-xl p-3 text-xs font-bold text-indigo-600 bg-slate-50/40 hover:border-indigo-400 cursor-pointer">
                        <input type="file" wire:model="foto_baru" multiple accept="image/*" class="hidden">
                        <i class="fa-solid fa-camera"></i>
                        <span>Pilih Foto Kegiatan (Maks. 5)</span>
                    </label>
                @endif

                <div wire:loading wire:target="foto_baru" class="mt-1.5 text-xs font-bold text-indigo-600">
                    <i class="fa-solid fa-circle-notch fa-spin mr-1"></i> Memuat foto...
                </div>

                @if (! empty($existingFotos) || ! empty($foto_kegiatan_uploads))
                    <div class="grid grid-cols-5 gap-2 mt-2">
                        @foreach ($existingFotos as $fIdx => $fPath)
                            <div wire:key="form-ex-foto-{{ $fIdx }}" class="relative aspect-square rounded-xl overflow-hidden border border-slate-200 bg-slate-100">
                                <img src="{{ asset('storage/' . $fPath) }}" alt="Foto kegiatan" class="w-full h-full object-cover">
                                <button type="button" wire:click="hapusFoto({{ $fIdx }})"
                                    class="absolute top-1 right-1 z-10 w-5 h-5 rounded-full bg-rose-600 text-white text-[10px] flex items-center justify-center shadow cursor-pointer">
                                    <i class="fa-solid fa-xmark"></i>
                                </button>
                            </div>
                        @endforeach
                        @foreach ($foto_kegiatan_uploads as $uIdx => $uFile)
                            <div wire:key="form-up-foto-{{ $uIdx }}" class="relative aspect-square rounded-xl overflow-hidden border border-indigo-200 bg-indigo-50">
                                <img src="{{ $uFile->temporaryUrl() }}" alt="Preview foto" class="w-full h-full object-cover">
                                <button type="button" wire:click="hapusUploadFoto({{ $uIdx }})"
                                    class="absolute top-1 right-1 z-10 w-5 h-5 rounded-full bg-rose-600 text-white text-[10px] flex items-center justify-center shadow cursor-pointer">
                                    <i class="fa-solid fa-xmark"></i>
                                </button>
                            </div>
                        @endforeach
                    </div>
                @endif
                @error('foto_kegiatan_uploads')
                    <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span>
                @enderror
                @error('foto_kegiatan_uploads.*')
                    <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span>
                @enderror
            </div>

            <!-- Keterangan -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">Catatan Tambahan</label>
                <textarea wire:model="keterangan" rows="2" placeholder="Keterangan tambahan jika ada..."
                    class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 bg-slate-50/50 focus:bg-white focus:outline-hidden focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"></textarea>
            </div>

            <div class="flex items-center gap-2 pt-1">
                <button type="button" wire:click="tutupForm"
                    class="flex-1 py-2.5 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold cursor-pointer">
                    Batal
                </button>
                <button type="button" wire:click="simpan" wire:loading.attr="disabled"
                    class="flex-1 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold shadow-sm cursor-pointer">
                    <span wire:loading.remove wire:target="simpan">Simpan Dinas Luar</span>
                    <span wire:loading wire:target="simpan">Menyimpan...</span>
                </button>
            </div>
        </div>
    @endif

    <!-- Daftar Dinas Luar -->
    <div class="space-y-3">
        @forelse ($items as $item)
            @php
                $badgeStatus = match ($item->status) {
                    'disetujui' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    'ditolak' => 'bg-rose-50 text-rose-700 border-rose-200',
                    default => 'bg-amber-50 text-amber-700 border-amber-200',
                };
                $labelStatus = match ($item->status) {
                    'disetujui' => 'Diverifikasi',
                    'ditolak' => 'Ditolak',
                    default => 'Menunggu Verifikasi',
                };
                $peserta = collect($item->pegawai_ids ?? [])
                    ->map(fn ($pid) => $pegawaiMap->get((int) $pid))
                    ->filter();
            @endphp
            <div class="bg-white rounded-2xl p-4 shadow-sm border border-slate-100 space-y-2.5">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="px-2 py-0.5 rounded-md text-[11px] font-extrabold uppercase bg-indigo-50 text-indigo-700 border border-indigo-200">
                                DINAS LUAR
                            </span>
                            @if ($item->nomor_surat_tugas)
                                <span class="text-[11px] font-semibold text-slate-500">No: {{ $item->nomor_surat_tugas }}</span>
                            @endif
                        </div>
                        <h3 class="text-sm font-extrabold text-slate-800 mt-1">{{ $item->tujuan }}</h3>
                        @if ($item->kegiatan)
                            <p class="text-xs text-slate-600">{{ $item->kegiatan }}</p>
                        @endif
                    </div>

                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold border {{ $badgeStatus }} shrink-0">
                        {{ $labelStatus }}
                    </span>
                </div>

                <!-- Tanggal -->
                <div class="flex items-center gap-2 text-xs text-slate-600 bg-slate-50 rounded-xl px-3 py-2">
                    <i class="fa-regular fa-calendar text-indigo-500"></i>
                    <span class="font-bold text-slate-700">
                        {{ $item->tanggal_mulai?->format('d/m/Y') }}
                        @if ($item->tanggal_selesai && $item->tanggal_selesai->ne($item->tanggal_mulai))
                            - {{ $item->tanggal_selesai->format('d/m/Y') }}
                        @endif
                    </span>
                </div>

                <!-- Pegawai yang Berangkat -->
                <div>
                    <p class="text-[11px] font-bold text-slate-500 mb-1">Pegawai yang Berangkat:</p>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($peserta as $pg)
                            <span class="px-2 py-0.5 rounded-lg bg-slate-100 text-slate-700 text-[11px] font-semibold">
                                {{ $pg->name }}
                            </span>
                        @endforeach
                    </div>
                </div>

                @if ($item->laporan_hasil)
                    <div class="p-3 rounded-xl bg-indigo-50/50 border border-indigo-100 text-xs text-slate-700 space-y-1">
                        <p class="text-[11px] font-extrabold text-indigo-800">Laporan Hasil Perjalanan Dinas:</p>
                        <div class="whitespace-pre-line leading-relaxed">{{ $item->laporan_hasil }}</div>
                    </div>
                @endif

                @if (! empty($item->foto_kegiatan))
                    <div>
                        <p class="text-[11px] font-bold text-slate-500 mb-1.5">Foto Kegiatan ({{ count($item->foto_kegiatan) }}/5):</p>
                        <div class="grid grid-cols-5 gap-1.5">
                            @foreach ($item->foto_kegiatan as $fotoPath)
                                <a href="{{ asset('storage/' . $fotoPath) }}" target="_blank"
                                    class="aspect-square rounded-xl overflow-hidden border border-slate-200 bg-slate-100 block hover:opacity-90">
                                    <img src="{{ asset('storage/' . $fotoPath) }}" alt="Foto kegiatan" class="w-full h-full object-cover">
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($item->catatan_verifikasi)
                    <div class="p-2.5 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-700">
                        <strong>Catatan Verifikator:</strong> {{ $item->catatan_verifikasi }}
                    </div>
                @endif

                <!-- Footer Actions -->
                <div class="pt-2 border-t border-slate-100 flex items-center justify-between gap-2 flex-wrap">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <a href="{{ asset('storage/' . $item->file_surat_tugas) }}" target="_blank"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-sky-50 text-sky-700 border border-sky-200 text-xs font-bold hover:bg-sky-100">
                            <i class="fa-solid fa-file-pdf"></i>
                            <span>Lihat Surat Tugas</span>
                        </a>

                        @if ($item->isInvolved(auth()->user()) || $canVerify)
                            <button type="button" wire:click="bukaModalLaporan({{ $item->id }})"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-indigo-50 text-indigo-700 border border-indigo-200 text-xs font-bold hover:bg-indigo-100 cursor-pointer">
                                <i class="fa-solid fa-list-ol"></i>
                                <span>{{ ($item->laporan_hasil || ! empty($item->foto_kegiatan)) ? 'Edit Laporan & Foto' : 'Isi Laporan & Foto' }}</span>
                            </button>
                        @endif
                    </div>

                    <div class="flex items-center gap-1.5">
                        @if ($canVerify && $item->status === 'menunggu')
                            <button type="button"
                                @click="$dispatch('sakti-confirm', { title: 'Verifikasi Dinas Luar?', message: 'Verifikasi data dinas luar ini? Jadwal absensi pegawai akan otomatis tercatat Dinas Luar.', wireId: '{{ $this->getId() }}', method: 'setujui', params: [{{ $item->id }}] })"
                                class="px-3 py-1.5 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 cursor-pointer">
                                <i class="fa-solid fa-check mr-1"></i> Verifikasi
                            </button>
                            <button type="button" wire:click="bukaModalTolak({{ $item->id }})"
                                class="px-3 py-1.5 rounded-xl bg-rose-50 text-rose-700 border border-rose-200 text-xs font-bold hover:bg-rose-100 cursor-pointer">
                                Tolak
                            </button>
                        @endif

                        @if (((int) $item->created_by === (int) auth()->id() && $item->status === 'menunggu') || $canVerify)
                            <button type="button" wire:click="bukaForm({{ $item->id }})"
                                class="px-2.5 py-1.5 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold hover:bg-slate-200 cursor-pointer">
                                <i class="fa-solid fa-pen"></i>
                            </button>
                            <button type="button"
                                @click="$dispatch('sakti-confirm', { title: 'Hapus Dinas Luar?', message: 'Hapus data dinas luar ini?', wireId: '{{ $this->getId() }}', method: 'hapus', params: [{{ $item->id }}] })"
                                class="px-2.5 py-1.5 rounded-xl bg-rose-50 text-rose-600 text-xs font-bold hover:bg-rose-100 cursor-pointer">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl p-6 text-center border border-slate-100 shadow-xs">
                <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-500 flex items-center justify-center mx-auto mb-2 text-lg">
                    <i class="fa-solid fa-briefcase"></i>
                </div>
                <p class="text-xs font-bold text-slate-700">Belum ada data Dinas Luar</p>
                <p class="text-[11px] text-slate-400 mt-0.5">Tekan tombol Tambah di kanan atas untuk memasukkan jadwal dan surat tugas.</p>
            </div>
        @endforelse
    </div>

    <!-- Modal Laporan Hasil Perjalanan Dinas -->
    @if ($laporanTargetId)
        <div class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl w-full max-w-md p-4 shadow-xl space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-extrabold text-slate-800">Laporan Hasil Perjalanan Dinas</h3>
                    <button type="button" wire:click="tambahPoinLaporan(true)"
                        class="text-xs font-bold text-indigo-600 hover:text-indigo-700 flex items-center gap-1 cursor-pointer">
                        <i class="fa-solid fa-plus"></i>
                        <span>Tambah Poin</span>
                    </button>
                </div>
                <div class="max-h-64 overflow-y-auto space-y-2 pr-0.5">
                    @foreach ($modal_laporan_poin as $idx => $poin)
                        <div wire:key="modal-laporan-{{ $idx }}" class="flex items-start gap-2">
                            <span class="w-6 h-8 rounded-lg bg-indigo-50 text-indigo-700 text-xs font-extrabold flex items-center justify-center shrink-0 border border-indigo-100">
                                {{ $idx + 1 }}.
                            </span>
                            <input type="text" wire:model="modal_laporan_poin.{{ $idx }}"
                                placeholder="Tuliskan poin hasil perjalanan dinas ke-{{ $idx + 1 }}..."
                                class="flex-1 px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 bg-slate-50/50 focus:bg-white focus:outline-hidden focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                            @if (count($modal_laporan_poin) > 1)
                                <button type="button" wire:click="hapusPoinLaporan({{ $idx }}, true)"
                                    class="w-8 h-8 rounded-xl bg-rose-50 text-rose-500 hover:bg-rose-100 flex items-center justify-center shrink-0 cursor-pointer">
                                    <i class="fa-solid fa-xmark text-xs"></i>
                                </button>
                            @endif
                        </div>
                    @endforeach
                </div>
                @error('modal_laporan_poin')
                    <span class="text-xs text-rose-500 block">{{ $message }}</span>
                @enderror

                <!-- Foto-foto Kegiatan di Modal -->
                <div class="pt-2 border-t border-slate-100 space-y-2">
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-bold text-slate-700">Foto-foto Kegiatan</label>
                        <span class="text-[11px] font-bold {{ (count($modal_existing_fotos) + count($modal_foto_uploads)) >= 5 ? 'text-amber-600' : 'text-slate-500' }}">
                            {{ count($modal_existing_fotos) + count($modal_foto_uploads) }}/5 Foto
                        </span>
                    </div>

                    @if ((count($modal_existing_fotos) + count($modal_foto_uploads)) < 5)
                        <label class="flex items-center justify-center gap-2 border-2 border-dashed border-slate-200 rounded-xl p-2.5 text-xs font-bold text-indigo-600 bg-slate-50/40 hover:border-indigo-400 cursor-pointer">
                            <input type="file" wire:model="modal_foto_baru" multiple accept="image/*" class="hidden">
                            <i class="fa-solid fa-camera"></i>
                            <span>Pilih Foto Kegiatan (Maks. 5)</span>
                        </label>
                    @endif

                    <div wire:loading wire:target="modal_foto_baru" class="text-xs font-bold text-indigo-600">
                        <i class="fa-solid fa-circle-notch fa-spin mr-1"></i> Memuat foto...
                    </div>

                    @if (! empty($modal_existing_fotos) || ! empty($modal_foto_uploads))
                        <div class="grid grid-cols-5 gap-2">
                            @foreach ($modal_existing_fotos as $mIdx => $mPath)
                                <div wire:key="modal-ex-foto-{{ $mIdx }}" class="relative aspect-square rounded-xl overflow-hidden border border-slate-200 bg-slate-100">
                                    <img src="{{ asset('storage/' . $mPath) }}" alt="Foto kegiatan" class="w-full h-full object-cover">
                                    <button type="button" wire:click="hapusFoto({{ $mIdx }}, true)"
                                        class="absolute top-1 right-1 z-10 w-5 h-5 rounded-full bg-rose-600 text-white text-[10px] flex items-center justify-center shadow cursor-pointer">
                                        <i class="fa-solid fa-xmark"></i>
                                    </button>
                                </div>
                            @endforeach
                            @foreach ($modal_foto_uploads as $muIdx => $muFile)
                                <div wire:key="modal-up-foto-{{ $muIdx }}" class="relative aspect-square rounded-xl overflow-hidden border border-indigo-200 bg-indigo-50">
                                    <img src="{{ $muFile->temporaryUrl() }}" alt="Preview foto" class="w-full h-full object-cover">
                                    <button type="button" wire:click="hapusUploadFoto({{ $muIdx }}, true)"
                                        class="absolute top-1 right-1 z-10 w-5 h-5 rounded-full bg-rose-600 text-white text-[10px] flex items-center justify-center shadow cursor-pointer">
                                        <i class="fa-solid fa-xmark"></i>
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    @endif
                    @error('modal_foto_uploads')
                        <span class="text-xs text-rose-500 block">{{ $message }}</span>
                    @enderror
                    @error('modal_foto_uploads.*')
                        <span class="text-xs text-rose-500 block">{{ $message }}</span>
                    @enderror
                </div>

                <div class="flex gap-2 pt-1">
                    <button type="button" wire:click="tutupModalLaporan"
                        class="flex-1 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold cursor-pointer">Batal</button>
                    <button type="button" wire:click="simpanLaporanHasil"
                        class="flex-1 py-2 rounded-xl bg-indigo-600 text-white text-xs font-extrabold cursor-pointer">Simpan Laporan</button>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal Tolak Verifikasi -->
    @if ($rejectingId)
        <div class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl w-full max-w-sm p-4 shadow-xl space-y-3">
                <h3 class="text-sm font-extrabold text-slate-800">Tolak Data Dinas Luar</h3>
                <textarea wire:model="catatan_verifikasi" rows="3" placeholder="Tuliskan alasan penolakan..."
                    class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:outline-hidden focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500"></textarea>
                @error('catatan_verifikasi')
                    <span class="text-xs text-rose-500 block">{{ $message }}</span>
                @enderror
                <div class="flex gap-2">
                    <button type="button" wire:click="tutupModalTolak"
                        class="flex-1 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold cursor-pointer">Batal</button>
                    <button type="button" wire:click="tolak"
                        class="flex-1 py-2 rounded-xl bg-rose-600 text-white text-xs font-extrabold cursor-pointer">Tolak Data</button>
                </div>
            </div>
        </div>
    @endif
</div>
