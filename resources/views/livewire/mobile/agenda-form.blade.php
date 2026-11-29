<div class="pb-28">
    <x-mobile.page-header
        :title="$agendaId ? 'Ubah Agenda Kegiatan' : 'Tambah Agenda Kegiatan'"
        subtitle="Lengkapi jadwal kegiatan &amp; disposisi pegawai"
        :backUrl="route('mobile.agenda')"
    />

    <form wire:submit="simpanAgenda" class="p-4 space-y-4">
        <div class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 p-4 space-y-4 shadow-xs">
            <div class="flex items-center gap-2.5 pb-2 border-b border-zinc-100 dark:border-zinc-800">
                <span class="w-6 h-6 rounded-full bg-sky-600 text-white text-xs font-bold flex items-center justify-center shrink-0">1</span>
                <div>
                    <h2 class="text-sm font-bold text-zinc-900 dark:text-zinc-100">Informasi Agenda</h2>
                    <p class="text-[13px] text-zinc-500 dark:text-zinc-400">Detail waktu, tempat, dan penyelenggara kegiatan</p>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1.5">Judul Agenda <span class="text-rose-500">*</span></label>
                <input type="text" wire:model="judul" placeholder="Contoh: Rapat Koordinasi..."
                    class="w-full h-11 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50/50 dark:bg-zinc-950 px-3.5 text-sm text-zinc-900 dark:text-zinc-100 focus:bg-white dark:focus:bg-zinc-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 outline-none transition-all">
                <x-mobile.quick-chips field="judul" :items="$riwayatJudul" :current="$judul" />
                @error('judul') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1.5">Tanggal Mulai <span class="text-rose-500">*</span></label>
                        <x-mobile.date-picker wire:model="tanggal"
                            buttonClass="w-full h-11 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50/50 dark:bg-zinc-950 px-3 text-sm text-zinc-900 dark:text-zinc-100 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 outline-none" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1.5">Tanggal Selesai <span class="text-zinc-400 font-normal">(Opsional)</span></label>
                        <x-mobile.date-picker wire:model="tanggal_selesai"
                            buttonClass="w-full h-11 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50/50 dark:bg-zinc-950 px-3 text-sm text-zinc-900 dark:text-zinc-100 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 outline-none" />
                        @error('tanggal_selesai') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div class="grid grid-cols-2 sm:col-span-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1.5">Mulai <span class="text-rose-500">*</span></label>
                        <div class="relative flex items-center">
                            <input type="text" wire:model="jam_mulai" inputmode="numeric" maxlength="5" placeholder="08:00"
                                class="w-full h-11 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50/50 dark:bg-zinc-950 px-3 pr-8 text-sm text-zinc-900 dark:text-zinc-100 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 outline-none" />
                            <button type="button" wire:click="$set('jam_mulai', '08:00')" title="Reset ke 08:00"
                                class="absolute right-2.5 text-zinc-400 hover:text-zinc-600 text-xs cursor-pointer">
                                <i class="fa-solid fa-rotate-left"></i>
                            </button>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1.5">Selesai <span class="text-zinc-400 font-normal">(Opsional)</span></label>
                        <div class="relative flex items-center">
                            <input type="text" wire:model="jam_selesai" inputmode="numeric" maxlength="5" placeholder="12:00"
                                class="w-full h-11 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50/50 dark:bg-zinc-950 px-3 pr-8 text-sm text-zinc-900 dark:text-zinc-100 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 outline-none" />
                            @if ($jam_selesai !== '')
                                <button type="button" wire:click="$set('jam_selesai', '')" title="Kosongkan jam selesai"
                                    class="absolute right-2.5 text-zinc-400 hover:text-rose-500 text-xs cursor-pointer">
                                    <i class="fa-solid fa-xmark"></i>
                                </button>
                            @endif
                        </div>
                        @error('jam_selesai') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-zinc-700 dark:text-zinc-300 cursor-pointer pt-1">
                    <input type="checkbox" wire:model="sampai_selesai" class="rounded border-zinc-300 text-sky-600 focus:ring-sky-500">
                    <span>Waktu s.d. Selesai</span>
                </label>
            </div>

            <div>
                <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1.5">Tempat <span class="text-rose-500">*</span></label>
                <input type="text" wire:model="tempat" placeholder="Lokasi kegiatan..."
                    class="w-full h-11 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50/50 dark:bg-zinc-950 px-3.5 text-sm text-zinc-900 dark:text-zinc-100 focus:bg-white dark:focus:bg-zinc-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 outline-none transition-all">
                <x-mobile.quick-chips field="tempat" :items="$riwayatTempat" :current="$tempat" />
                @error('tempat') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1.5">Asal Undangan / Penyelenggara <span class="text-rose-500">*</span></label>
                <input type="text" wire:model="asal_undangan" placeholder="Nama instansi / penyelenggara..."
                    class="w-full h-11 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50/50 dark:bg-zinc-950 px-3.5 text-sm text-zinc-900 dark:text-zinc-100 focus:bg-white dark:focus:bg-zinc-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 outline-none transition-all">
                <x-mobile.quick-chips field="asal_undangan" :items="$riwayatAsalUndangan" :current="$asal_undangan" />
                @error('asal_undangan') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1.5">Nomor Surat <span class="text-zinc-400 font-normal">(Opsional)</span></label>
                    <input type="text" wire:model="nomor_surat" placeholder="800/251/BKPSDM-2026"
                        class="w-full h-11 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50/50 dark:bg-zinc-950 px-3 text-sm text-zinc-900 dark:text-zinc-100 focus:border-sky-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1.5">Tanggal Surat <span class="text-zinc-400 font-normal">(Opsional)</span></label>
                    <x-mobile.date-picker wire:model="tanggal_surat"
                        buttonClass="w-full h-11 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50/50 dark:bg-zinc-950 px-3 text-sm text-zinc-900 dark:text-zinc-100 focus:border-sky-500 outline-none" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1.5">Sifat Surat</label>
                    <select wire:model="sifat_surat"
                        class="w-full h-11 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50/50 dark:bg-zinc-950 px-3 text-sm text-zinc-900 dark:text-zinc-100 focus:border-sky-500 outline-none">
                        <option value="Biasa">Biasa</option>
                        <option value="Penting">Penting</option>
                        <option value="Segera">Segera</option>
                        <option value="Rahasia">Rahasia</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1.5">Unsur / Kategori Peserta <span class="text-zinc-400 font-normal">(Opsional)</span></label>
                <textarea wire:model="unsur_peserta" rows="2" placeholder="Contoh: Hari Ke-1: Eselon II & III; Hari Ke-2: Eselon IV, APIP..."
                    class="w-full rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50/50 dark:bg-zinc-950 p-3 text-sm text-zinc-900 dark:text-zinc-100 focus:border-sky-500 outline-none"></textarea>
            </div>
        </div>

        <div class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 p-4 space-y-4 shadow-xs">
            <div class="flex items-center gap-2.5 pb-2 border-b border-zinc-100 dark:border-zinc-800">
                <span class="w-6 h-6 rounded-full bg-sky-600 text-white text-xs font-bold flex items-center justify-center shrink-0">2</span>
                <div>
                    <h2 class="text-sm font-bold text-zinc-900 dark:text-zinc-100">Disposisi &amp; Lampiran</h2>
                    <p class="text-[13px] text-zinc-500 dark:text-zinc-400">Pilih pegawai yang ditugaskan serta surat undangan</p>
                </div>
            </div>

            <div>
                <x-mobile.multi-select
                    wire:model="disposisi_user_ids"
                    label="Pegawai yang Diperintah (Disposisi)"
                    :required="true"
                    :items="$pegawais"
                    searchPlaceholder="Ketik nama atau jabatan untuk mencari..."
                />
                @error('disposisi_user_ids') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1.5">Instruksi Disposisi</label>
                <input type="text" wire:model="instruksi" placeholder="Contoh: Hadir mewakili Kadis..."
                    class="w-full h-11 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50/50 dark:bg-zinc-950 px-3.5 text-sm text-zinc-900 dark:text-zinc-100 focus:bg-white dark:focus:bg-zinc-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 outline-none transition-all">
                <x-mobile.quick-chips field="instruksi" :items="$riwayatInstruksi" :current="$instruksi" />
            </div>

            <div>
                <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1.5">Foto Surat / PDF (Maks. 5MB)</label>
                @if ($existingLampiran)
                    <div class="mb-2">
                        <a href="{{ \Illuminate\Support\Facades\Storage::url($existingLampiran) }}" target="_blank" rel="noopener"
                            class="inline-flex items-center gap-1.5 text-xs font-bold text-sky-600 hover:underline">
                            <i class="fa-solid fa-paperclip"></i>
                            <span>Lihat Lampiran Saat Ini</span>
                        </a>
                    </div>
                @endif
                <input type="file" wire:model="lampiran_file" accept="image/jpeg,image/png,image/webp,application/pdf"
                    class="w-full text-xs text-zinc-600 dark:text-zinc-300 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-sky-50 file:text-sky-700 hover:file:bg-sky-100">
                <div wire:loading wire:target="lampiran_file" class="text-xs text-sky-600 mt-1">Mengunggah lampiran...</div>
                @error('lampiran_file') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>
        </div>

        <button type="submit" wire:loading.attr="disabled"
            class="w-full h-12 rounded-2xl bg-sky-600 hover:bg-sky-700 text-white text-sm font-bold shadow-md active:scale-[0.98] transition cursor-pointer flex items-center justify-center gap-2">
            <i wire:loading wire:target="simpanAgenda" class="fa-solid fa-spinner fa-spin"></i>
            <span>{{ $agendaId ? 'Simpan Perubahan' : 'Simpan Agenda' }}</span>
        </button>
    </form>
</div>
