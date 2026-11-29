        <form wire:submit="save" class="space-y-4" x-data="{ dirty: false, confirmClose: false }" @input="dirty = true"
            @change="dirty = true">
            <div class="bg-white p-5 rounded-3xl shadow-xs border border-slate-100 space-y-4">
                <div class="flex items-center justify-between mb-2">
                    <h3 class="text-xs font-extrabold text-sky-700 uppercase tracking-wider">
                        @if ($activeTab === 'pendidikan')
                            Edit Pendidikan Terakhir
                        @elseif ($activeTab === 'administrasi')
                            Edit Administrasi &amp; Nomor
                        @elseif ($activeTab === 'keluarga')
                            Edit Data Keluarga
                        @elseif ($activeTab === 'golongan')
                            Data Pangkat &amp; Golongan
                        @elseif ($activeTab === 'jabatan')
                            Data Jabatan &amp; Unit Kerja
                        @elseif ($activeTab === 'administrasi')
                            Edit Administrasi &amp; Nomor
                        @else
                            Edit Biodata &amp; Kontak Utama
                        @endif
                    </h3>
                    <button type="button" @click="if (dirty) { confirmClose = true } else { $wire.toggleEdit() }"
                        class="text-xs font-bold text-slate-400 hover:text-slate-600 cursor-pointer">Tutup</button>
                </div>

                <x-mobile.rhoe-modal model="confirmClose" title="Perubahan Belum Disimpan"
                    subtitle="Simpan perubahan sebelum menutup?">
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Anda telah mengubah data pada form ini. Jika ditutup tanpa menyimpan, perubahan akan hilang.
                    </p>
                    <x-slot:footer>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="confirmClose = false; dirty = false; $wire.toggleEdit()"
                                class="flex-1 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">
                                Tutup Saja
                            </button>
                            <button type="button" @click="confirmClose = false; dirty = false; $wire.save()"
                                class="flex-1 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold cursor-pointer">
                                Simpan Data
                            </button>
                        </div>
                    </x-slot:footer>
                </x-mobile.rhoe-modal>

                @if ($activeTab === 'golongan')
                    @php
                        $golTerakhir =
                            $user->riwayatGolongan->firstWhere('is_golongan_terakhir', true) ??
                            $user->riwayatGolongan->first();
                        $tmtCpns =
                            $user->tmt_cpns ?? $user->riwayatGolongan->sortBy('tmt_golongan')->first()?->tmt_golongan;
                        $masaKerja =
                            $golTerakhir?->masa_kerja_tahun !== null
                                ? "{$golTerakhir->masa_kerja_tahun} Tahun " .
                                    ($golTerakhir->masa_kerja_bulan ?? 0) .
                                    ' Bulan'
                                : ($tmtCpns
                                    ? \Carbon\Carbon::parse($tmtCpns)->diff(now())->format('%y Tahun %m Bulan')
                                    : '-');
                    @endphp
                    <div class="space-y-3" x-data="{ golModalOpen: false }" x-on:open-gol-modal.window="golModalOpen = true">
                        {{-- Ringkasan Golongan Terakhir & Masa Kerja --}}
                        <div class="bg-white rounded-2xl p-3.5 shadow-xs border border-slate-100 space-y-2 text-xs">
                            <div class="flex items-center justify-between py-1 border-b border-slate-50">
                                <span class="text-slate-500 flex items-center gap-1.5"><i
                                        class="fa-solid fa-shield-halved text-sky-600"></i> Golongan</span>
                                <span
                                    class="font-bold text-slate-900">{{ $golTerakhir?->golongan?->value ?? ($golTerakhir?->golongan ?? '-') }}</span>
                            </div>
                            <div class="flex items-center justify-between py-1 border-b border-slate-50">
                                <span class="text-slate-500 flex items-center gap-1.5"><i
                                        class="fa-solid fa-award text-sky-600"></i> Pangkat</span>
                                <span class="font-bold text-slate-900">{{ $golTerakhir?->nama_pangkat ?? '-' }}</span>
                            </div>
                            <div class="flex items-center justify-between py-1 border-b border-slate-50">
                                <span class="text-slate-500 flex items-center gap-1.5"><i
                                        class="fa-regular fa-calendar text-sky-600"></i> TMT Golongan</span>
                                <span
                                    class="font-bold text-slate-900">{{ $golTerakhir?->tmt_golongan ? \Carbon\Carbon::parse($golTerakhir->tmt_golongan)->translatedFormat('j F Y') : '-' }}</span>
                            </div>
                            <div class="flex items-center justify-between py-1">
                                <span class="text-slate-500 flex items-center gap-1.5"><i
                                        class="fa-regular fa-clock text-sky-600"></i> Masa Kerja</span>
                                <span class="font-bold text-slate-900">{{ $masaKerja }}</span>
                            </div>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[13px] font-extrabold text-sky-700 uppercase tracking-wider">Riwayat
                                Pangkat &amp; Golongan</span>
                            <button type="button" wire:click="newGolongan" @click="golModalOpen = true"
                                class="px-3 py-1.5 rounded-xl text-[13px] font-bold flex items-center gap-1.5 cursor-pointer transition bg-emerald-600 hover:bg-emerald-700 text-white shadow-xs">
                                <i class="fa-solid fa-plus text-xs"></i>
                                <span>Tambah Baru</span>
                            </button>
                        </div>

                        <div class="space-y-2">
                            @forelse ($user->riwayatGolongan as $rg)
                                <div
                                    class="flex items-center justify-between gap-2 p-3 rounded-2xl border border-slate-200/80 bg-slate-50/70">
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5">
                                            <span
                                                class="text-xs font-extrabold text-slate-800">{{ $rg->golongan?->value ?? (string) $rg->golongan }}</span>
                                            @if ($rg->nama_pangkat)
                                                <span class="text-xs font-medium text-slate-600 truncate">—
                                                    {{ $rg->nama_pangkat }}</span>
                                            @endif
                                            @if ($rg->is_golongan_terakhir)
                                                <span
                                                    class="px-1.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-[11px] font-bold uppercase">Terakhir</span>
                                            @endif
                                        </div>
                                        <div class="text-xs text-slate-500 mt-0.5">
                                            SK: {{ $rg->nomor_sk ?: '-' }} • TMT:
                                            {{ $rg->tmt_golongan ? \Carbon\Carbon::parse($rg->tmt_golongan)->format('d/m/Y') : '-' }}
                                        </div>
                                    </div>
                                    <button type="button" wire:click="editGolongan({{ $rg->id }})"
                                        @click="golModalOpen = true"
                                        class="shrink-0 px-2.5 py-1.5 rounded-xl bg-white border border-slate-200 text-sky-600 text-[13px] font-bold hover:bg-sky-50 cursor-pointer">
                                        <i class="fa-solid fa-pen text-xs"></i>
                                    </button>
                                </div>
                            @empty
                                <div class="text-center py-4 text-xs text-slate-400">Belum ada riwayat pangkat &amp;
                                    golongan.</div>
                            @endforelse
                        </div>

                        <x-mobile.rhoe-modal model="golModalOpen" :title="$editingGolonganId ? 'Edit Pangkat & Golongan' : 'Tambah Pangkat & Golongan'">
                            <div class="space-y-3" x-data="{ configModalOpen: false }"
                                x-on:open-config-modal.window="configModalOpen = true">
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Golongan
                                            Ruang</label>
                                        <select wire:model.live="gol_golongan"
                                            class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none bg-white">
                                            <option value="">- Pilih Golongan -</option>
                                            @foreach ($golonganOptions as $gol)
                                                <option value="{{ $gol->value }}">{{ $gol->getLabel() }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Pangkat</label>
                                        <input type="text" wire:model="gol_nama_pangkat" readonly
                                            placeholder="Otomatis dari golongan"
                                            class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-slate-500 cursor-not-allowed focus:outline-none">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Nomor SK Pangkat</label>
                                    <input type="text" wire:model="gol_nomor_sk" placeholder="Nomor SK..."
                                        class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none">
                                </div>
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal SK</label>
                                        <x-mobile.date-picker wire:model="gol_tanggal_sk" clearable />
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">TMT Golongan</label>
                                        <x-mobile.date-picker wire:model="gol_tmt_golongan" clearable />
                                    </div>
                                </div>
                                <label
                                    class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                                    <input type="checkbox" wire:model="gol_is_terakhir"
                                        class="rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                                    <span>Jadikan Pangkat Terakhir</span>
                                </label>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Upload File SK (PDF,
                                        Maks. 2 MB)</label>
                                    <label
                                        class="flex flex-col items-center justify-center gap-1 rounded-xl border-2 border-dashed border-slate-200 bg-slate-50/70 px-3 py-3 text-center cursor-pointer hover:border-sky-500 transition-colors">
                                        <i class="fa-solid fa-file-pdf text-lg text-rose-500"></i>
                                        <span class="text-[13px] font-semibold text-slate-700">
                                            {{ $gol_file_sk ? $gol_file_sk->getClientOriginalName() : 'Ketuk untuk pilih file SK (PDF)' }}
                                        </span>
                                        <input type="file" wire:model="gol_file_sk" accept="application/pdf,.pdf"
                                            class="hidden">
                                    </label>
                                    <div wire:loading wire:target="gol_file_sk"
                                        class="text-[13px] text-sky-600 font-medium mt-1">
                                        <i class="fa-solid fa-spinner fa-spin mr-1"></i> Mengunggah SK...
                                    </div>
                                    @error('gol_file_sk')
                                        <p class="text-[13px] text-rose-500 mt-1">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                            <x-slot:footer>
                                <div class="flex items-center gap-2">
                                    <button type="button" @click="golModalOpen = false"
                                        class="flex-1 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">
                                        Batal
                                    </button>
                                    <button type="button" @click="golModalOpen = false; $wire.save()"
                                        class="flex-1 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold cursor-pointer">
                                        Simpan
                                    </button>
                                </div>
                            </x-slot:footer>
                        </x-mobile.rhoe-modal>
                    </div>
                @elseif ($activeTab === 'jabatan')
                    <div class="grid grid-cols-1 gap-3">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Status Kepegawaian</label>
                                <select wire:model="status_kepegawaian"
                                    class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none bg-white">
                                    <option value="">- Pilih Status -</option>
                                    @foreach ($statusKepegawaianOptions as $st)
                                        <option value="{{ $st->value }}">{{ $st->getLabel() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Jabatan Saat Ini</label>
                                <select wire:model="jabatan_id"
                                    class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none bg-white">
                                    <option value="">- Pilih Jabatan -</option>
                                    @foreach ($jabatanOptions as $jab)
                                        <option value="{{ $jab->id }}">{{ $jab->nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Tingkat Eselon
                                    Jabatan</label>
                                <select wire:model="eselon"
                                    class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none bg-white">
                                    <option value="">- Non Eselon -</option>
                                    @foreach ($eselonOptions as $es)
                                        <option value="{{ $es->value }}">{{ $es->getLabel() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Bidang Dinas</label>
                                <select wire:model="bidang_id"
                                    class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none bg-white">
                                    <option value="">- Kepala Dinas / Tanpa Bidang -</option>
                                    @foreach ($bidangOptions as $bidang)
                                        <option value="{{ $bidang->id }}">{{ $bidang->nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Atasan Langsung</label>
                            <select wire:model="atasan_id"
                                class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none bg-white">
                                <option value="">- Pimpinan Tertinggi -</option>
                                @foreach ($atasanOptions as $atasan)
                                    <option value="{{ $atasan->id }}">{{ $atasan->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[13px] font-extrabold text-sky-700 uppercase tracking-wider">Riwayat
                                Jabatan</span>
                            <button type="button" wire:click="newJabatan"
                                class="px-3 py-1.5 rounded-xl text-[13px] font-bold flex items-center gap-1.5 cursor-pointer transition border {{ $editingJabatanId === null ? 'bg-emerald-600 text-white border-emerald-600 shadow-xs' : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border-emerald-200' }}">
                                <i class="fa-solid fa-plus text-xs"></i>
                                <span>Tambah Baru</span>
                            </button>
                        </div>
                        @if ($user->riwayatJabatan->isNotEmpty())
                            <div class="flex gap-1.5 overflow-x-auto pb-1">
                                @foreach ($user->riwayatJabatan as $rj)
                                    <button type="button" wire:click="editJabatan({{ $rj->id }})"
                                        class="px-2.5 py-1.5 rounded-xl text-[13px] font-bold whitespace-nowrap cursor-pointer border flex items-center gap-1 {{ $editingJabatanId === $rj->id ? 'bg-sky-600 text-white border-sky-600' : 'bg-slate-50 text-slate-600 border-slate-200' }}">
                                        <i class="fa-solid fa-pen text-[11px]"></i>
                                        <span>{{ \Illuminate\Support\Str::limit($rj->nama_jabatan, 24) }}</span>
                                    </button>
                                @endforeach
                            </div>
                        @endif
                        <div
                            class="px-3 py-2 rounded-xl text-[13px] font-semibold {{ $editingJabatanId === null ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-sky-50 text-sky-700 border border-sky-200' }}">
                            {{ $editingJabatanId === null ? 'Mode Tambah Data Baru — isi form di bawah lalu tekan Simpan Perubahan.' : 'Mode Edit Data Terpilih — atau tekan + Tambah Baru untuk menambah riwayat.' }}
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Jabatan <span
                                    class="text-rose-500">*</span></label>
                            <input type="text" wire:model="jab_nama_jabatan"
                                placeholder="Contoh: Kepala Bidang..."
                                class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none">
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Jenis Jabatan</label>
                                <select wire:model="jab_jenis_jabatan"
                                    class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none bg-white">
                                    <option value="Struktural">Struktural</option>
                                    <option value="Fungsional">Fungsional</option>
                                    <option value="Pelaksana">Pelaksana</option>
                                    <option value="PPPK">PPPK</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Unit Kerja</label>
                                <input type="text" wire:model="jab_unit_kerja" placeholder="Dinas / Bagian"
                                    class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nomor SK Jabatan</label>
                            <input type="text" wire:model="jab_nomor_sk" placeholder="Nomor SK..."
                                class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none">
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal SK</label>
                                <x-mobile.date-picker wire:model="jab_tanggal_sk" clearable />
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">TMT Jabatan</label>
                                <x-mobile.date-picker wire:model="jab_tmt_jabatan" clearable />
                            </div>
                        </div>
                        <label
                            class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                            <input type="checkbox" wire:model="jab_is_sekarang"
                                class="rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                            <span>Jadikan Jabatan Sekarang</span>
                        </label>
                    </div>
                @elseif ($activeTab === 'pendidikan')
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[13px] font-extrabold text-sky-700 uppercase tracking-wider">Riwayat
                            Pendidikan Formal</span>
                        <button type="button" wire:click="newPendidikan"
                            class="px-3 py-1.5 rounded-xl text-[13px] font-bold flex items-center gap-1.5 cursor-pointer transition border {{ $editingPendidikanId === null ? 'bg-emerald-600 text-white border-emerald-600 shadow-xs' : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border-emerald-200' }}">
                            <i class="fa-solid fa-plus text-xs"></i>
                            <span>Tambah Baru</span>
                        </button>
                    </div>
                    @if ($user->riwayatPendidikan->isNotEmpty())
                        <div class="flex gap-1.5 overflow-x-auto pb-1">
                            @foreach ($user->riwayatPendidikan as $rp)
                                <button type="button" wire:click="editPendidikan({{ $rp->id }})"
                                    class="px-2.5 py-1.5 rounded-xl text-[13px] font-bold whitespace-nowrap cursor-pointer border flex items-center gap-1 {{ $editingPendidikanId === $rp->id ? 'bg-sky-600 text-white border-sky-600' : 'bg-slate-50 text-slate-600 border-slate-200' }}">
                                    <i class="fa-solid fa-pen text-[11px]"></i>
                                    <span>{{ $rp->jenjang?->value ?? (string) $rp->jenjang }} -
                                        {{ \Illuminate\Support\Str::limit($rp->jurusan ?: $rp->nama_institusi, 18) }}</span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                    <div
                        class="px-3 py-2 rounded-xl text-[13px] font-semibold {{ $editingPendidikanId === null ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-sky-50 text-sky-700 border border-sky-200' }}">
                        {{ $editingPendidikanId === null ? 'Mode Tambah Data Baru — isi form di bawah lalu tekan Simpan Perubahan.' : 'Mode Edit Data Terpilih — atau tekan + Tambah Baru untuk menambah riwayat.' }}
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Jenjang</label>
                            <select wire:model="pend_jenjang"
                                class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none bg-white">
                                <option value="">- Pilih Jenjang -</option>
                                @foreach ($jenjangOptions as $jen)
                                    <option value="{{ $jen->value }}">{{ $jen->getLabel() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Tahun Lulus</label>
                            <input type="number" wire:model="pend_tahun_lulus" placeholder="2020"
                                class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Sekolah / Perguruan
                            Tinggi</label>
                        <input type="text" wire:model="pend_nama_institusi"
                            placeholder="Contoh: Universitas Andalas"
                            class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Jurusan / Prodi</label>
                            <input type="text" wire:model="pend_jurusan" placeholder="Hukum / Manajemen"
                                class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nomor Ijazah</label>
                            <input type="text" wire:model="pend_nomor_ijazah" placeholder="Nomor Ijazah..."
                                class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none">
                        </div>
                    </div>
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                        <input type="checkbox" wire:model="pend_is_terakhir"
                            class="rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                        <span>Jadikan Pendidikan Terakhir</span>
                    </label>
                @elseif ($activeTab === 'administrasi')
                    <div class="space-y-3" x-data="{ configModalOpen: false }"
                        x-on:open-config-modal.window="configModalOpen = true">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">NPWP</label>
                            <input type="text" wire:model="npwp" x-mask="99.999.999.9-999.999"
                                placeholder="99.999.999.9-999.999"
                                class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal NPWP</label>
                            <x-mobile.date-picker wire:model="tanggal_npwp" clearable />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">No. BPJS</label>
                            <input type="text" wire:model="no_bpjs" inputmode="numeric"
                                @input="$el.value = $el.value.replace(/[^0-9]/g, '')" placeholder="Nomor BPJS..."
                                class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nomor Taspen</label>
                            <input type="text" wire:model="no_taspen" inputmode="numeric"
                                @input="$el.value = $el.value.replace(/[^0-9]/g, '')" placeholder="Nomor Taspen..."
                                class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">NIK</label>
                            <input type="text" wire:model="nik" inputmode="numeric" maxlength="16"
                                @input="$el.value = $el.value.replace(/[^0-9]/g, '')" placeholder="16 digit NIK..."
                                class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">No. KK</label>
                            <input type="text" wire:model="no_kk" inputmode="numeric" maxlength="16"
                                @input="$el.value = $el.value.replace(/[^0-9]/g, '')" placeholder="16 digit No. KK..."
                                class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none font-mono">
                        </div>
                    </div>
                @elseif ($activeTab === 'keluarga')
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">NIK</label>
                            <input type="text" wire:model="nik"
                                class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">No. KK</label>
                            <input type="text" wire:model="no_kk"
                                class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none">
                        </div>
                    </div>
                    <div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Istri / Suami</label>
                            <input type="text" wire:model="nama_pasangan" placeholder="Nama pasangan..."
                                class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none">
                        </div>
                        <div x-data="{
                            anakList: (() => {
                                const arr = ($wire.nama_anak || '').split(/\r?\n|,/).map(s => s.trim()).filter(Boolean);
                                return arr.length ? arr : [''];
                            })(),
                            syncAnak() {
                                $wire.nama_anak = this.anakList.map(s => s.trim()).filter(Boolean).join('\n');
                            }
                        }">
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="block text-xs font-bold text-slate-700">Nama Anak</label>
                                <button type="button" @click="anakList.push('')"
                                    class="px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-700 text-[13px] font-bold border border-emerald-200 cursor-pointer">
                                    <i class="fa-solid fa-plus text-[11px] mr-0.5"></i> Tambah Anak
                                </button>
                            </div>
                            <div class="space-y-2">
                                <template x-for="(anak, idx) in anakList" :key="idx">
                                    <div class="flex items-center gap-2">
                                        <span class="text-[13px] font-bold text-slate-400 w-5 shrink-0"
                                            x-text="(idx + 1) + '.'"></span>
                                        <input type="text" x-model="anakList[idx]" @input="syncAnak()"
                                            :placeholder="'Nama anak ke-' + (idx + 1) + '...'"
                                            class="w-full text-xs font-medium px-3 py-2 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none">
                                        <button type="button" x-show="anakList.length > 1"
                                            @click="anakList.splice(idx, 1); syncAnak()"
                                            class="w-7 h-7 rounded-lg bg-rose-50 text-rose-500 flex items-center justify-center shrink-0 cursor-pointer">
                                            <i class="fa-solid fa-trash text-xs"></i>
                                        </button>
                                    </div>
                                </template>
                            </div>
                        </div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Keluarga</label>
                        <textarea wire:model="alamat" rows="2"
                            class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none"></textarea>
                    </div>
                @else
                    @if ($errors->any())
                        <div
                            class="p-3 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold space-y-1">
                            <div class="flex items-center text-rose-800">
                                <i class="fa-solid fa-circle-exclamation mr-1.5 text-sm"></i>
                                <span>Mohon periksa isian berikut:</span>
                            </div>
                            <ul class="list-disc list-inside text-[13px] font-medium text-rose-600 pl-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="space-y-3" x-data="{ configModalOpen: false }"
                        x-on:open-config-modal.window="configModalOpen = true">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap</label>
                            <input type="text" wire:model="name"
                                class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none">
                            @error('name')
                                <span class="text-[13px] text-rose-500">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Gelar Depan</label>
                                <input type="text" wire:model="gelar_depan" placeholder="Dr., Ir."
                                    class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Gelar Belakang</label>
                                <input type="text" wire:model="gelar_belakang" placeholder="S.Sos, S.Kom"
                                    class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">NIP</label>
                            <input type="text" wire:model="nip" x-mask="99999999 999999 9 999"
                                inputmode="numeric" placeholder="19840426 200902 2 001"
                                class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none font-mono">
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Jenis Kelamin</label>
                                <select wire:model="jenis_kelamin"
                                    class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none bg-white">
                                    <option value="">- Pilih -</option>
                                    <option value="L">Laki-laki (L)</option>
                                    <option value="P">Perempuan (P)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Agama</label>
                                <select wire:model="agama"
                                    class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none bg-white">
                                    <option value="">- Pilih -</option>
                                    <option value="Islam">Islam</option>
                                    <option value="Kristen">Kristen</option>
                                    <option value="Katolik">Katolik</option>
                                    <option value="Hindu">Hindu</option>
                                    <option value="Buddha">Buddha</option>
                                    <option value="Konghucu">Konghucu</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Tempat Lahir</label>
                                <input type="text" wire:model="tempat_lahir" placeholder="Contoh: Padang"
                                    class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Lahir</label>
                                <x-mobile.date-picker wire:model="tanggal_lahir" clearable />
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1 flex items-center">
                                <i class="fa-brands fa-whatsapp text-emerald-600 mr-1 text-sm"></i>
                                <span>No. WhatsApp</span>
                            </label>
                            <input type="tel" wire:model="no_hp" inputmode="numeric"
                                @input="$el.value = $el.value.replace(/[^0-9]/g, '')"
                                placeholder="Contoh: 081234567890"
                                class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 focus:outline-none font-mono">
                            <p class="text-xs text-slate-400 mt-1">Format: 08xxxxxxxxxx</p>
                            @error('no_hp')
                                <span class="text-[13px] font-bold text-rose-500 block mt-1">{{ $message }}</span>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">No. Telepon</label>
                            <input type="tel" wire:model="no_telp" inputmode="numeric"
                                @input="$el.value = $el.value.replace(/[^0-9]/g, '')" placeholder="Nomor telepon..."
                                class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none font-mono">
                        </div>
                    </div>

                    <div x-data="{ copied: false }">
                        <label class="block text-xs font-bold text-slate-700 mb-1 flex items-center justify-between">
                            <span class="flex items-center">
                                <i class="fa-solid fa-envelope mr-1 text-sky-600"></i>
                                Email Login
                            </span>
                            <span class="text-xs text-amber-600 font-bold">*Wajib</span>
                        </label>
                        <div class="flex items-center gap-2">
                            <input type="email" wire:model="email" placeholder="email@dinas.go.id"
                                class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none font-mono">
                            <button type="button"
                                @click="navigator.clipboard?.writeText($wire.email || ''); copied = true; setTimeout(() => copied = false, 1500)"
                                class="shrink-0 px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-600 text-xs font-bold transition cursor-pointer">
                                <i class="fa-regular"
                                    :class="copied ? 'fa-circle-check text-emerald-600' : 'fa-copy'"></i>
                            </button>
                        </div>
                        <p class="text-xs text-slate-400 mt-1"
                            x-text="copied ? 'Email disalin!' : 'Akun login di database'"></p>
                        @error('email')
                            <span class="text-[13px] font-bold text-rose-500 block mt-1">{{ $message }}</span>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Domisili</label>
                        <textarea wire:model="alamat" rows="2"
                            class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none"></textarea>
                    </div>

                    <div class="pt-3 border-t border-slate-100 space-y-3">
                        <span
                            class="text-[13px] font-extrabold text-sky-700 uppercase tracking-wider block">Administrasi
                            &amp; Jaminan</span>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">NPWP</label>
                            <input type="text" wire:model="npwp" x-mask="99.999.999.9-999.999"
                                placeholder="99.999.999.9-999.999"
                                class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal NPWP</label>
                            <x-mobile.date-picker wire:model="tanggal_npwp" clearable />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">No. BPJS</label>
                            <input type="text" wire:model="no_bpjs" inputmode="numeric"
                                @input="$el.value = $el.value.replace(/[^0-9]/g, '')" placeholder="Nomor BPJS..."
                                class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nomor Taspen</label>
                            <input type="text" wire:model="no_taspen" inputmode="numeric"
                                @input="$el.value = $el.value.replace(/[^0-9]/g, '')" placeholder="Nomor Taspen..."
                                class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none font-mono">
                        </div>
                    </div>

                    @if ($fullEditMode)
                        <div class="space-y-3" x-data="{ configModalOpen: false }"
                            x-on:open-config-modal.window="configModalOpen = true">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">NIK</label>
                                <input type="text" wire:model="nik" inputmode="numeric" maxlength="16"
                                    @input="$el.value = $el.value.replace(/[^0-9]/g, '')"
                                    placeholder="16 digit NIK..."
                                    class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none font-mono">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">No. KK</label>
                                <input type="text" wire:model="no_kk" inputmode="numeric" maxlength="16"
                                    @input="$el.value = $el.value.replace(/[^0-9]/g, '')"
                                    placeholder="16 digit No. KK..."
                                    class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none font-mono">
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Jenjang Pendidikan</label>
                                <input type="text" wire:model="jenjang_pendidikan" placeholder="S1 / S2"
                                    class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Jurusan / Pendidikan</label>
                                <input type="text" wire:model="pendidikan" placeholder="Manajemen / Hukum"
                                    class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none">
                            </div>
                        </div>
                    @endif

                    <!-- Keamanan & Password Akun (Hanya Diisi Ketika Mau Diganti Saja) -->
                    <div class="border-t border-slate-100 pt-3.5 space-y-3">
                        <div>
                            <label
                                class="block text-xs font-bold text-slate-700 mb-1 flex items-center justify-between">
                                <span class="flex items-center text-slate-800">
                                    <i class="fa-solid fa-lock text-sky-600 mr-1.5"></i> Password Baru
                                </span>
                                <span class="text-xs text-slate-400 font-normal">Abaikan jika tidak merubah</span>
                            </label>
                            <input type="password" wire:model="password" readonly
                                onfocus="this.removeAttribute('readonly');" autocomplete="new-password"
                                placeholder="Kosongkan jika tidak ingin merubah..."
                                class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none">
                            <p class="text-xs text-slate-400 mt-1">Kosongkan jika password pegawai tidak ingin
                                dirubah.
                            </p>
                            @error('password')
                                <span class="text-[13px] font-bold text-rose-500 block mt-1">{{ $message }}</span>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Konfirmasi Password Baru</label>
                            <input type="password" wire:model="password_confirmation" readonly
                                onfocus="this.removeAttribute('readonly');" autocomplete="new-password"
                                placeholder="Ketik ulang password baru jika ingin merubah..."
                                class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none">
                            @error('password_confirmation')
                                <span class="text-[13px] font-bold text-rose-500 block mt-1">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                @endif

                <button type="submit" wire:loading.attr="disabled"
                    class="w-full py-3 bg-sky-600 hover:bg-sky-700 disabled:opacity-50 text-white rounded-2xl font-bold text-xs shadow-md shadow-sky-600/30 active:scale-95 transition-all flex items-center justify-center space-x-2">
                    <span wire:loading.remove wire:target="save">Simpan Perubahan</span>
                    <span wire:loading wire:target="save" class="flex items-center space-x-2">
                        <i class="fa-solid fa-spinner fa-spin"></i>
                        <span>Menyimpan...</span>
                    </span>
                </button>
            </div>
        </form>
