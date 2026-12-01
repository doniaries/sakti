@if ($activeTab === 'jabatan')
    <div class="space-y-3">
        <!-- Info Eselon -->
        <div class="bg-white rounded-2xl p-4 shadow-xs border border-slate-100 flex items-center justify-between">
            <div>
                <span class="text-slate-400 text-xs font-medium block">Tingkat Eselon Jabatan</span>
                <span
                    class="font-extrabold text-slate-900 text-sm">{{ $user->eselon?->value ?? ($user->eselon ?? 'Non Eselon') }}</span>
            </div>
            <span class="px-2.5 py-1 rounded-xl text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                {{ $user->eselon?->value ?? 'Non Eselon' }}
            </span>
        </div>

        <!-- Riwayat Jabatan -->
        <div x-data="{ jabModalOpen: false }" x-on:open-jabatan-modal.window="jabModalOpen = true" class="space-y-3">
            <div class="flex items-center justify-between px-1 pt-2">
                <h3 class="text-xs font-extrabold text-sky-700 uppercase tracking-wider flex items-center gap-1.5">
                    <i class="fa-solid fa-briefcase"></i> Riwayat Jabatan
                </h3>
                <div class="flex items-center gap-2">
                    <span class="text-[13px] font-semibold text-slate-400 bg-slate-100 px-2.5 py-0.5 rounded-full">
                        {{ $user->riwayatJabatan->count() }} Jabatan
                    </span>
                    <button type="button" wire:click="newJabatan"
                        class="px-2.5 py-1 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-[13px] font-bold flex items-center gap-1 shadow-xs cursor-pointer">
                        <i class="fa-solid fa-plus text-xs"></i>
                        <span>Tambah</span>
                    </button>
                </div>
            </div>

            @forelse($user->riwayatJabatan as $item)
                <div
                    class="bg-white rounded-2xl p-4 shadow-xs border border-slate-100 space-y-2 hover:border-sky-200 transition-all">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-1.5 mb-1">
                                <span
                                    class="px-2 py-0.5 rounded-md text-xs font-extrabold tracking-wide uppercase bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    {{ $item->jenis_jabatan }}
                                </span>
                                @if ($item->is_jabatan_sekarang)
                                    <span
                                        class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-primary-50 text-primary-600 border border-primary-200">
                                        Sekarang
                                    </span>
                                @endif
                            </div>
                            <h4 class="text-xs font-black text-slate-900 uppercase tracking-tight">
                                {{ $item->nama_jabatan }}
                            </h4>
                            @if ($item->unit_kerja)
                                <p class="text-[13px] font-medium text-slate-500 mt-0.5">
                                    {{ $item->unit_kerja }}
                                </p>
                            @endif
                        </div>
                        @if ($item->tmt_jabatan)
                            <span
                                class="text-[13px] font-bold text-slate-600 bg-slate-50 px-2.5 py-1 rounded-lg border border-slate-100 shrink-0">
                                {{ \Carbon\Carbon::parse($item->tmt_jabatan)->translatedFormat('d F Y') }}
                            </span>
                        @endif
                    </div>

                    <div class="pt-2 border-t border-slate-50 flex items-center justify-between text-[13px]">
                        <span class="text-slate-400">
                            SK: <strong class="text-slate-700">{{ $item->nomor_sk ?: '-' }}</strong>
                        </span>

                        <div class="flex items-center gap-1.5">
                            @if ($item->file_sk_jabatan)
                                <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item->file_sk_jabatan) }}"
                                    target="_blank"
                                    class="inline-flex items-center gap-1 font-bold text-sky-600 hover:text-sky-700 bg-sky-50 hover:bg-sky-100 px-2.5 py-1 rounded-lg transition-colors">
                                    <i class="fa-solid fa-file-pdf text-red-500"></i> Unduh SK
                                </a>
                            @else
                                <span class="text-slate-300 italic text-xs">SK belum diunggah</span>
                            @endif
                            <button type="button" wire:click="editJabatan({{ $item->id }})"
                                class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-sky-50 text-sky-600 flex items-center justify-center transition-colors cursor-pointer"
                                title="Edit Jabatan">
                                <i class="fa-solid fa-pen text-xs"></i>
                            </button>
                            <button type="button"
                                @click.prevent="$dispatch('sakti-confirm', { message: 'Yakin ingin menghapus riwayat jabatan ini?', wireId: '{{ $this->getId() }}', method: 'deleteJabatan', params: [{{ $item->id }}] })"
                                class="w-7 h-7 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-500 flex items-center justify-center transition-colors cursor-pointer"
                                title="Hapus Jabatan">
                                <i class="fa-solid fa-trash text-xs"></i>
                            </button>
                        </div>
                    </div>
                </div>
            @empty
                <div class="bg-white rounded-3xl p-5 shadow-xs border border-slate-100 text-center py-6">
                    <p class="text-xs text-slate-400 italic">Belum ada data riwayat jabatan.</p>
                </div>
            @endforelse

            <x-mobile.rhoe-modal model="jabModalOpen" :title="$editingJabatanId ? 'Edit Riwayat Jabatan' : 'Tambah Riwayat Jabatan'">
                <div class="space-y-3" x-data="{ configModalOpen: false }"
                    x-on:open-config-modal.window="configModalOpen = true">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Jenis Jabatan</label>
                        <x-mobile.select wire:model="jab_jenis_jabatan" placeholder="- Pilih Jenis -"
                            :options="['Struktural', 'Fungsional', 'Pelaksana']" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Jabatan <span
                                class="text-rose-500">*</span></label>
                        <input type="text" wire:model="jab_nama_jabatan"
                            placeholder="Contoh: Analis Kebijakan Ahli Muda"
                            class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Unit Kerja</label>
                        <input type="text" wire:model="jab_unit_kerja" placeholder="Unit kerja..."
                            class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nomor SK</label>
                            <input type="text" wire:model="jab_nomor_sk" placeholder="Nomor SK..."
                                class="w-full text-xs font-medium px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">TMT Jabatan</label>
                            <x-mobile.date-picker wire:model="jab_tmt_jabatan" clearable />
                        </div>
                    </div>
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                        <input type="checkbox" wire:model="jab_is_sekarang"
                            class="rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                        <span>Jabatan Saat Ini</span>
                    </label>
                    <div x-data="{ sizeError: '' }">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Upload File SK (PDF, Maks. 2
                            MB)</label>
                        <div class="relative">
                            <label
                                class="flex flex-col items-center justify-center gap-1 rounded-xl border-2 border-dashed border-slate-200 bg-slate-50/70 px-3 py-3 text-center cursor-pointer hover:border-sky-500 transition-colors">
                                <i class="fa-solid fa-file-pdf text-lg text-rose-500"></i>
                                <span class="text-[13px] font-semibold text-slate-700">
                                    {{ $jab_file_sk ? $jab_file_sk->getClientOriginalName() : 'Ketuk untuk pilih file SK (PDF)' }}
                                </span>
                                <input type="file" x-ref="jabFileInput" wire:model="jab_file_sk" accept="application/pdf,.pdf"
                                    x-on:change="
                                        sizeError = '';
                                        const f = $event.target.files[0];
                                        if (f && f.size > 2 * 1024 * 1024) {
                                            sizeError = 'Ukuran file (' + (f.size / 1024 / 1024).toFixed(2) + ' MB) melebihi batas 2 MB. Silakan kompres file PDF terlebih dahulu.';
                                            $event.target.value = '';
                                            $event.stopImmediatePropagation();
                                        }
                                    "
                                    class="hidden">
                            </label>
                            @if ($jab_file_sk)
                                <button type="button" title="Hapus file"
                                    @click="sizeError = ''; $refs.jabFileInput.value = ''; $wire.set('jab_file_sk', null)"
                                    class="absolute top-2 right-2 w-6 h-6 rounded-full bg-rose-100 hover:bg-rose-200 text-rose-600 flex items-center justify-center text-xs cursor-pointer">
                                    <i class="fa-solid fa-xmark"></i>
                                </button>
                            @endif
                        </div>
                        <div wire:loading wire:target="jab_file_sk"
                            class="text-[13px] text-sky-600 font-medium mt-1">
                            <i class="fa-solid fa-spinner fa-spin mr-1"></i> Mengunggah SK...
                        </div>
                        <p x-show="sizeError" x-text="sizeError" class="text-[13px] text-rose-500 mt-1"></p>
                        @error('jab_file_sk')
                            <p class="text-[13px] text-rose-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                <x-slot:footer>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="jabModalOpen = false"
                            class="flex-1 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">
                            Batal
                        </button>
                        <button type="button" @click="jabModalOpen = false; $wire.save()"
                            wire:loading.attr="disabled" wire:target="save,jab_file_sk"
                            class="flex-1 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 disabled:opacity-50 text-white text-xs font-bold cursor-pointer">
                            Simpan
                        </button>
                    </div>
                </x-slot:footer>
            </x-mobile.rhoe-modal>
        </div>
    </div>
@endif

<!-- TAB 4: PENDIDIKAN -->
