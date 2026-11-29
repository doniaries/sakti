@if ($activeTab === 'pendidikan')
    <div class="space-y-3" x-data="{ pendModalOpen: false }" x-on:open-pendidikan-modal.window="pendModalOpen = true">
        <div class="flex items-center justify-between px-1">
            <h3 class="text-xs font-extrabold text-sky-700 uppercase tracking-wider flex items-center gap-1.5">
                <i class="fa-solid fa-graduation-cap"></i> Riwayat Pendidikan Formal
            </h3>
            <div class="flex items-center gap-2">
                <span class="text-[13px] font-semibold text-slate-400 bg-slate-100 px-2.5 py-0.5 rounded-full">
                    {{ $user->riwayatPendidikan->count() }} Jenjang
                </span>
                <button type="button" wire:click="newPendidikan"
                    class="px-2.5 py-1 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-[13px] font-bold flex items-center gap-1 shadow-xs cursor-pointer">
                    <i class="fa-solid fa-plus text-xs"></i>
                    <span>Tambah</span>
                </button>
            </div>
        </div>

        @forelse($user->riwayatPendidikan as $item)
            <div
                class="bg-white rounded-2xl p-4 shadow-xs border border-slate-100 space-y-2 hover:border-sky-200 transition-all">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="flex items-center gap-1.5 mb-1">
                            <span
                                class="px-2 py-0.5 rounded-md text-xs font-extrabold tracking-wide uppercase {{ match ($item->jenjang?->value ?? (string) $item->jenjang) {
                                    'S3', 'S2' => 'bg-amber-50 text-amber-700 border border-amber-200',
                                    'S1', 'D4' => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
                                    'D3', 'D2', 'D1' => 'bg-sky-50 text-sky-700 border border-sky-200',
                                    'SLTA' => 'bg-indigo-50 text-indigo-700 border border-indigo-200',
                                    default => 'bg-slate-100 text-slate-700 border border-slate-200',
                                } }}">
                                {{ $item->jenjang?->value ?? (string) $item->jenjang }}
                            </span>
                            @if ($item->is_pendidikan_terakhir)
                                <span
                                    class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-primary-50 text-primary-600 border border-primary-200">
                                    Terakhir
                                </span>
                            @endif
                        </div>
                        <h4 class="text-xs font-black text-slate-900 uppercase tracking-tight">
                            {{ $item->jurusan ?: $item->nama_institusi }}
                        </h4>
                        <p class="text-[13px] font-medium text-slate-500 mt-0.5">
                            {{ $item->nama_institusi }}
                        </p>
                    </div>
                    @if ($item->tahun_lulus)
                        <span
                            class="text-xs font-bold text-slate-600 bg-slate-50 px-2 py-1 rounded-lg border border-slate-100 shrink-0">
                            {{ $item->tahun_lulus }}
                        </span>
                    @endif
                </div>

                <div class="pt-2 border-t border-slate-50 flex items-center justify-between text-[13px]">
                    <span class="text-slate-400">
                        No. Ijazah: <strong class="text-slate-700">{{ $item->nomor_ijazah ?: '-' }}</strong>
                    </span>

                    @if ($item->file_ijazah)
                        <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item->file_ijazah) }}"
                            target="_blank"
                            class="inline-flex items-center gap-1 font-bold text-sky-600 hover:text-sky-700 bg-sky-50 hover:bg-sky-100 px-2.5 py-1 rounded-lg transition-colors">
                            <i class="fa-solid fa-file-pdf text-red-500"></i> Unduh Ijazah
                        </a>
                    @else
                        <span class="text-slate-300 italic text-xs">Ijazah belum diunggah</span>
                    @endif
                </div>
            </div>
        @empty
            <div class="bg-white rounded-3xl p-5 shadow-xs border border-slate-100 space-y-3.5">
                <div class="flex justify-between py-1.5 border-b border-slate-50 text-xs">
                    <span class="text-slate-400 font-medium">Tingkat Pendidikan</span>
                    <span
                        class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-bold border border-emerald-100">{{ $user->jenjang_pendidikan ?? '-' }}</span>
                </div>
                <div class="py-1.5 border-b border-slate-50 text-xs">
                    <span class="text-slate-400 font-medium block mb-1">Jurusan / Prodi</span>
                    <span class="font-bold text-slate-800">{{ $user->pendidikan ?? '-' }}</span>
                </div>
            </div>
        @endforelse

        <x-mobile.rhoe-modal model="pendModalOpen" :title="$editingPendidikanId ? 'Edit Riwayat Pendidikan' : 'Tambah Riwayat Pendidikan'">
            <div class="space-y-3">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Jenjang <span
                                class="text-rose-500">*</span></label>
                        <select wire:model="pend_jenjang"
                            class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none bg-white">
                            <option value="">- Pilih Jenjang -</option>
                            @foreach ($jenjangOptions as $jj)
                                <option value="{{ $jj->value }}">{{ $jj->value }}</option>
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
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama Sekolah / Kampus <span
                            class="text-rose-500">*</span></label>
                    <input type="text" wire:model="pend_nama_institusi"
                        placeholder="Contoh: Universitas Andalas"
                        class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Jurusan</label>
                        <input type="text" wire:model="pend_jurusan" placeholder="Jurusan..."
                            class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nomor Ijazah</label>
                        <input type="text" wire:model="pend_nomor_ijazah" placeholder="No. Ijazah..."
                            class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none">
                    </div>
                </div>
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                    <input type="checkbox" wire:model="pend_is_terakhir"
                        class="rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                    <span>Pendidikan Terakhir</span>
                </label>
                <x-mobile.pdf-upload wire:model="pend_file_ijazah" :file="$pend_file_ijazah"
                    label="Upload File Ijazah (PDF, Maks. 2 MB)"
                    placeholder="Ketuk untuk pilih file Ijazah (PDF)" />
            </div>
            <x-slot:footer>
                <div class="flex items-center gap-2">
                    <button type="button" @click="pendModalOpen = false"
                        class="flex-1 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">
                        Batal
                    </button>
                    <button type="button" @click="pendModalOpen = false; $wire.save()"
                        class="flex-1 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold cursor-pointer">
                        Simpan
                    </button>
                </div>
            </x-slot:footer>
        </x-mobile.rhoe-modal>
    </div>
@endif

<!-- TAB 5: KELUARGA -->
