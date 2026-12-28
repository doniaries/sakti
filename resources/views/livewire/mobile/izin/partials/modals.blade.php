    {{-- MODAL DETAIL LENGKAP PENGAJUAN (Instan Client-Side + Reusable) --}}
    <div x-data="{ open: false, item: null }"
        @izin-detail-open.window="item = $event.detail; open = true"
        wire:ignore.self>
        <x-mobile.rhoe-modal model="open" title="Rincian Pengajuan" subtitle="x:'ID #' + (item?.id || '') + ' • ' + (item?.created_at || '')" maxWidth="max-w-[408px]">
            <x-slot:icon>
                <div class="w-9 h-9 rounded-xl bg-sky-50 dark:bg-sky-900/40 text-sky-600 dark:text-sky-300 flex items-center justify-center text-sm shrink-0">
                    <i class="fa-solid fa-file-lines"></i>
                </div>
            </x-slot:icon>

            <div class="space-y-3.5" x-show="item">
                <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-800/70 border border-slate-100 dark:border-zinc-700 flex items-center space-x-3">
                    <div class="w-10 h-10 rounded-xl bg-sky-600 text-white font-bold text-xs flex items-center justify-center uppercase shrink-0" x-text="item?.user_initials"></div>
                    <div class="min-w-0">
                        <h4 class="font-extrabold text-slate-800 dark:text-white text-xs truncate" x-text="item?.user_name"></h4>
                        <p class="text-xs text-slate-500 dark:text-zinc-400 font-medium" x-text="(item?.jabatan || 'Pegawai') + ' • NIP: ' + (item?.nip || '-')"></p>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3 text-xs">
                    <div class="p-3 rounded-2xl bg-slate-50 dark:bg-zinc-800/70 border border-slate-100 dark:border-zinc-700">
                        <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block mb-1">Jenis Permohonan</span>
                        <span class="font-black text-slate-800 dark:text-white" x-text="item?.jenis"></span>
                    </div>
                    <div class="p-3 rounded-2xl bg-slate-50 dark:bg-zinc-800/70 border border-slate-100 dark:border-zinc-700">
                        <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block mb-1">Durasi Hari</span>
                        <span class="font-black text-slate-800 dark:text-white" x-text="item?.durasi"></span>
                    </div>
                </div>

                <div class="p-3 rounded-2xl bg-slate-50 dark:bg-zinc-800/70 border border-slate-100 dark:border-zinc-700 text-xs">
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block mb-1">Rentang Tanggal</span>
                    <span class="font-bold text-slate-800 dark:text-white" x-text="item?.rentang"></span>
                </div>

                <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-800/70 border border-slate-100 dark:border-zinc-700 text-xs">
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block mb-1">Alasan Permohonan</span>
                    <p class="text-slate-700 dark:text-zinc-200 leading-relaxed" x-text="item?.alasan"></p>
                </div>

                <template x-if="item?.lampiran_url">
                    <div class="p-3.5 rounded-2xl bg-sky-50 dark:bg-sky-900/30 border border-sky-100 dark:border-sky-800 flex items-center justify-between text-xs">
                        <span class="text-sky-800 dark:text-sky-200 font-bold flex items-center gap-1.5">
                            <i class="fa-solid fa-paperclip"></i> Dokumen Bukti Pendukung
                        </span>
                        <a :href="item.lampiran_url" target="_blank"
                            class="px-3 py-1 rounded-xl bg-sky-600 text-white font-extrabold text-[13px] shadow-md hover:bg-sky-700">
                            Buka Berkas
                        </a>
                    </div>
                </template>

                <template x-if="item?.catatan_atasan">
                    <div class="p-3.5 rounded-2xl bg-orange-50 dark:bg-orange-950/40 border border-orange-200 dark:border-orange-800 text-xs">
                        <span class="text-xs font-bold text-orange-700 dark:text-orange-300 uppercase tracking-wider block mb-1">
                            Catatan / Pesan Pimpinan
                        </span>
                        <p class="text-orange-900 dark:text-orange-200 leading-relaxed font-medium" x-text="item.catatan_atasan"></p>
                    </div>
                </template>

                <template x-if="item && item.status !== 'menunggu'">
                    <div class="p-3.5 rounded-2xl border text-xs"
                        :class="item.status === 'disetujui' ? 'bg-emerald-50 dark:bg-emerald-950/30 border-emerald-100 dark:border-emerald-800' : 'bg-rose-50 dark:bg-rose-950/30 border-rose-100 dark:border-rose-800'">
                        <span class="text-xs font-bold uppercase tracking-wider block mb-1"
                            :class="item.status === 'disetujui' ? 'text-emerald-700 dark:text-emerald-300' : 'text-rose-700 dark:text-rose-300'"
                            x-text="'Status: ' + item.status_label"></span>
                        <div class="space-y-1.5 text-xs text-slate-700 dark:text-zinc-300">
                            <p>1. Pemohon: <strong x-text="item.user_name"></strong> (<span x-text="item.created_at"></span>)</p>
                            <p>
                                2. Pertimbangan Atasan: <strong x-text="item.atasan_nama"></strong>
                                <template x-if="item.pertimbangan_label">
                                    <span>
                                        — <span class="font-bold uppercase" x-text="item.pertimbangan_label"></span>
                                        <span x-show="item.tanggal_pertimbangan" x-text="'(' + item.tanggal_pertimbangan + ')'"></span>
                                        <template x-if="item.alasan_pertimbangan">
                                            <span><br><span class="italic text-slate-500" x-text="'&quot;' + item.alasan_pertimbangan + '&quot;'"></span></span>
                                        </template>
                                    </span>
                                </template>
                                <template x-if="!item.pertimbangan_label && item.legacy_atasan">
                                    <span>
                                        — <span class="font-bold uppercase text-emerald-700">Disetujui</span>
                                        <span x-show="item.disetujui_at" x-text="'(' + item.disetujui_at + ')'"></span>
                                    </span>
                                </template>
                                <template x-if="!item.pertimbangan_label && !item.legacy_atasan">
                                    <span x-text="['disetujui', 'ditolak', 'tidak_disetujui', 'dibatalkan'].includes(item.status) ? ' — Persetujuan langsung' : ' — Menunggu'"></span>
                                </template>
                            </p>
                            <p>
                                3. Persetujuan Kepala Dinas: <strong x-text="item.pybmc_nama"></strong>
                                <template x-if="item.keputusan_label">
                                    <span>
                                        — <span class="font-bold uppercase" x-text="item.keputusan_label"></span>
                                        <span x-show="item.tanggal_keputusan" x-text="'(' + item.tanggal_keputusan + ')'"></span>
                                        <template x-if="item.alasan_keputusan">
                                            <span><br><span class="italic text-slate-500" x-text="'&quot;' + item.alasan_keputusan + '&quot;'"></span></span>
                                        </template>
                                    </span>
                                </template>
                                <template x-if="!item.keputusan_label && item.legacy_pybmc">
                                    <span>
                                        — <span class="font-bold uppercase text-emerald-700">Disetujui</span>
                                        <span x-show="item.disetujui_at" x-text="'(' + item.disetujui_at + ')'"></span>
                                    </span>
                                </template>
                                <template x-if="!item.keputusan_label && !item.legacy_pybmc">
                                    <span class="text-slate-400"> — Belum diputuskan Kepala Dinas</span>
                                </template>
                            </p>
                        </div>
                    </div>
                </template>
            </div>

            <x-slot:footer>
                <div class="w-full space-y-2" x-show="item">
                    <template x-if="item?.can_pertimbangan">
                        <button type="button" @click="open = false; $dispatch('izin-aksi-open', { id: item.id, tipe: 'pertimbangan', bentrok: item.bentrok || [] })"
                            class="w-full py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-extrabold text-xs shadow-sm transition flex items-center justify-center gap-1.5 cursor-pointer">
                            <i class="fa-solid fa-clipboard-check"></i>
                            <span>Berikan Pertimbangan</span>
                        </button>
                    </template>
                    <template x-if="!item?.can_pertimbangan && item?.can_pybmc">
                        <button type="button" @click="open = false; $dispatch('izin-aksi-open', { id: item.id, tipe: 'pybmc', bentrok: item.bentrok || [] })"
                            class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs shadow-sm transition flex items-center justify-center gap-1.5 cursor-pointer">
                            <i class="fa-solid fa-gavel"></i>
                            <span>Persetujuan Kepala Dinas</span>
                        </button>
                    </template>
                    <template x-if="item?.can_return">
                        <button type="button" @click="open = false; $dispatch('izin-aksi-open', { id: item.id, tipe: 'kembalikan', bentrok: [] })"
                            class="w-full py-2.5 rounded-xl bg-orange-50 dark:bg-orange-950/50 hover:bg-orange-100 text-orange-800 dark:text-orange-200 border border-orange-200 dark:border-orange-700/60 font-bold text-xs transition flex items-center justify-center gap-1.5 cursor-pointer">
                            <i class="fa-solid fa-reply"></i>
                            <span>Kembalikan ke Pegawai</span>
                        </button>
                    </template>
                    <button type="button" @click="open = false"
                        class="w-full py-2.5 rounded-xl bg-slate-100 dark:bg-zinc-800 hover:bg-slate-200 text-slate-700 dark:text-zinc-200 font-bold text-xs transition cursor-pointer">
                        Tutup Rincian
                    </button>
                </div>
            </x-slot:footer>
        </x-mobile.rhoe-modal>
    </div>

    {{-- MODAL AJUKAN PEMBATALAN CUTI / IZIN DISETUJUI (Instan Client-Side + Reusable) --}}
    <div x-data="{
        open: false,
        targetId: null,
        direct: false,
        alasan: '',
        errMsg: '',
        submitting: false
    }"
        @izin-batal-open.window="targetId = $event.detail.id; direct = !!$event.detail.direct; alasan = ''; errMsg = ''; submitting = false; open = true"
        @izin-batal-close.window="open = false; submitting = false"
        @izin-batal-error.window="errMsg = $event.detail.message || 'Validasi gagal.'; submitting = false"
        wire:ignore.self>
        <x-mobile.rhoe-modal model="open"
            title="x:direct ? 'Batalkan Cuti Pegawai' : 'Batalkan Cuti'"
            subtitle="x:direct ? 'Pembatalan langsung akan memulihkan saldo cuti & jadwal absensi pegawai.' : 'Cuti dibatalkan langsung dan saldo cuti serta jadwal absensi Anda otomatis dipulihkan.'"
            maxWidth="max-w-sm">
            <x-slot:icon>
                <div class="w-10 h-10 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center text-lg shrink-0">
                    <i class="fa-solid fa-ban"></i>
                </div>
            </x-slot:icon>

            <div class="space-y-2">
                <label class="block text-xs font-bold text-slate-600 dark:text-zinc-300">Alasan Pembatalan (Wajib diisi)</label>
                <textarea x-model="alasan" @input="errMsg = ''" rows="3" placeholder="Contoh: Rencana kegiatan berubah / tugas mendesak..."
                    class="w-full p-3 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-700 rounded-xl text-xs text-slate-800 dark:text-zinc-100 focus:ring-2 focus:ring-rose-500/30 outline-none"></textarea>
                <p x-show="errMsg" x-cloak x-text="errMsg" class="text-xs font-semibold text-rose-600"></p>
            </div>

            <x-slot:footer>
                <div class="w-full grid grid-cols-2 gap-2">
                    <button type="button" @click="open = false"
                        class="py-2.5 rounded-xl bg-slate-100 dark:bg-zinc-800 hover:bg-slate-200 text-slate-700 dark:text-zinc-200 font-bold text-xs transition cursor-pointer">
                        Batal
                    </button>
                    <button type="button" :disabled="submitting"
                        @click="if (alasan.trim().length < 5) { errMsg = 'Alasan pembatalan wajib diisi minimal 5 karakter.'; return; } submitting = true; $wire.submitPembatalanCuti(targetId, direct, alasan.trim())"
                        class="py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 disabled:opacity-60 text-white font-extrabold text-xs shadow-md transition cursor-pointer">
                        <span x-text="submitting ? 'Memproses...' : 'Batalkan'"></span>
                    </button>
                </div>
            </x-slot:footer>
        </x-mobile.rhoe-modal>
    </div>

    {{-- MODAL AKSI PERTIMBANGAN ATASAN / KEPUTUSAN PYBMC / KEMBALIKAN (Instan Client-Side + Reusable) --}}
    <div x-data="{
        open: false,
        targetId: null,
        tipe: 'pertimbangan',
        pilihan: 'disetujui',
        catatan: '',
        errMsg: '',
        submitting: false,
        bentrok: [],
        openBentrok: false,
        get modalTitle() {
            if (this.tipe === 'tolak') return 'Tolak Pengajuan';
            if (this.tipe === 'kembalikan') return 'Kembalikan ke Pegawai';
            if (this.tipe === 'pybmc') return 'Persetujuan Kepala Dinas';
            return 'Pertimbangan Atasan';
        },
        get modalSubtitle() {
            if (this.tipe === 'tolak') return 'Tuliskan alasan penolakan yang jelas untuk pegawai.';
            if (this.tipe === 'kembalikan') return 'Tuliskan pesan perbaikan agar pegawai tahu bagian yang harus diperbaiki.';
            if (this.tipe === 'pybmc') return 'Keputusan final menentukan status & pengurangan saldo cuti.';
            return 'Pertimbangan diteruskan ke pimpinan untuk keputusan final.';
        },
        get butuhCatatan() {
            return this.tipe === 'tolak' || this.tipe === 'kembalikan' || this.pilihan !== 'disetujui';
        }
    }"
        @izin-aksi-open.window="targetId = $event.detail.id; tipe = $event.detail.tipe || 'pertimbangan'; pilihan = (tipe === 'tolak' ? 'tidak_disetujui' : (tipe === 'ditangguhkan' ? 'ditangguhkan' : 'disetujui')); catatan = ''; errMsg = ''; submitting = false; bentrok = $event.detail.bentrok || []; openBentrok = false; open = true"
        @izin-aksi-close.window="open = false; submitting = false"
        @izin-aksi-error.window="errMsg = $event.detail.message || 'Validasi gagal.'; submitting = false"
        wire:ignore.self>
        <x-mobile.rhoe-modal model="open" title="x:modalTitle" subtitle="x:modalSubtitle" maxWidth="max-w-[408px]">
            <x-slot:icon>
                <div class="w-10 h-10 rounded-2xl flex items-center justify-center text-lg shrink-0"
                    :class="tipe === 'tolak' ? 'bg-rose-100 text-rose-600' : (tipe === 'kembalikan' ? 'bg-orange-100 text-orange-600' : (tipe === 'pybmc' ? 'bg-emerald-100 text-emerald-600' : 'bg-amber-100 text-amber-600'))">
                    <i class="fa-solid" :class="tipe === 'tolak' ? 'fa-ban' : (tipe === 'kembalikan' ? 'fa-reply' : (tipe === 'pybmc' ? 'fa-gavel' : 'fa-clipboard-check'))"></i>
                </div>
            </x-slot:icon>

            <div class="space-y-3.5">
                @if (auth()->user()?->hasAnyRole(['super_admin', 'superadmin']))
                    <div class="px-3 py-2 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-[11px] flex items-center gap-2">
                        <i class="fa-solid fa-triangle-exclamation text-amber-600 shrink-0"></i>
                        <span><strong>Mode Superadmin:</strong> bukan atasan langsung (gunakan Pindah Akun jika perlu TTD resmi).</span>
                    </div>
                @endif

                <template x-if="bentrok.length > 0">
                    <div class="rounded-xl bg-amber-50 border border-amber-200 overflow-hidden">
                        <button type="button" @click="openBentrok = !openBentrok"
                            class="w-full px-3 py-2 flex items-center justify-between gap-2 text-left cursor-pointer hover:bg-amber-100/50 transition">
                            <p class="text-xs font-extrabold text-amber-900">Cuti Bersamaan (<span x-text="bentrok.length"></span> pegawai)</p>
                            <i class="fa-solid fa-chevron-down text-[11px] text-amber-800 transition-transform duration-200"
                                :class="{ 'rotate-180': openBentrok }"></i>
                        </button>
                        <div x-show="openBentrok" x-cloak class="px-3 pb-3 pt-1 border-t border-amber-200/70">
                            <div class="max-h-36 overflow-y-auto space-y-1 pr-0.5">
                                <template x-for="(ab, idx) in bentrok" :key="idx">
                                    <div class="flex items-center justify-between gap-2 text-[11px] bg-white rounded-lg px-2 py-1.5 text-slate-800">
                                        <div class="min-w-0">
                                            <p class="font-bold truncate" x-text="ab.name"></p>
                                            <p class="text-[10px] text-slate-500" x-text="ab.tanggal + (ab.bidang ? ' • ' + ab.bidang : '')"></p>
                                        </div>
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold shrink-0"
                                            :class="ab.approved ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'"
                                            x-text="ab.status"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </template>

                <div x-show="tipe !== 'tolak' && tipe !== 'kembalikan'">
                    <label class="block text-xs font-bold text-slate-600 dark:text-zinc-300 mb-1.5">Pilihan</label>
                    <select x-model="pilihan" class="w-full p-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-700 rounded-xl text-xs font-bold text-slate-800 dark:text-zinc-100">
                        @foreach (\App\Services\CutiWorkflowService::PILIHAN_PERTIMBANGAN as $kVal => $kLbl)
                            <option value="{{ $kVal }}">{{ $kLbl }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-zinc-300 mb-1.5"
                        x-text="tipe === 'kembalikan' ? 'Pesan Perbaikan (Wajib diisi)' : ('Alasan / Catatan ' + (butuhCatatan ? '(Wajib diisi)' : '(Opsional)'))"></label>

                    <div x-show="tipe === 'kembalikan'" class="flex flex-wrap gap-1.5 mb-2">
                        @foreach ([
                            'Tanggal cuti perlu disesuaikan ulang',
                            'Alasan atau keterangan cuti mohon dilengkapi',
                            'Lampiran / dokumen pendukung belum lengkap',
                        ] as $presetAlasan)
                            <button type="button" @click="catatan = @js($presetAlasan); errMsg = ''"
                                class="px-2.5 py-1 rounded-lg bg-orange-50 hover:bg-orange-100 text-orange-700 border border-orange-200 text-[11px] font-semibold cursor-pointer text-left">
                                {{ $presetAlasan }}
                            </button>
                        @endforeach
                    </div>

                    <div x-show="tipe !== 'tolak' && tipe !== 'kembalikan' && pilihan === 'disetujui'" class="flex flex-wrap gap-1.5 mb-2">
                        @foreach ([
                            'Selama dibutuhkan bisa dihubungi dan datang ke kantor',
                            'Pastikan serah terima tugas berjalan lancar',
                            'Disetujui sesuai ketentuan yang berlaku',
                        ] as $presetSetuju)
                            <button type="button" @click="catatan = @js($presetSetuju); errMsg = ''"
                                class="px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-[11px] font-semibold cursor-pointer text-left">
                                {{ $presetSetuju }}
                            </button>
                        @endforeach
                    </div>

                    <div x-show="tipe === 'tolak' || (tipe !== 'kembalikan' && pilihan !== 'disetujui')" class="flex flex-wrap gap-1.5 mb-2">
                        @foreach ([
                            'Banyak pegawai cuti di tanggal ini',
                            'Agenda dinas sedang padat',
                            'Jadwal cuti perlu disesuaikan ulang',
                        ] as $presetAlasan)
                            <button type="button" @click="catatan = @js($presetAlasan); errMsg = ''"
                                class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-[11px] font-semibold cursor-pointer text-left">
                                {{ $presetAlasan }}
                            </button>
                        @endforeach
                    </div>

                    <textarea x-model="catatan" @input="errMsg = ''" rows="3" placeholder="Tuliskan alasan atau pertimbangan dinas..."
                        class="w-full p-3 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-700 rounded-xl text-xs text-slate-800 dark:text-zinc-100 focus:ring-2 focus:ring-sky-500/30 outline-none"></textarea>
                    <p x-show="errMsg" x-cloak x-text="errMsg" class="text-xs font-semibold text-rose-600 mt-1"></p>
                </div>
            </div>

            <x-slot:footer>
                <div class="w-full grid grid-cols-2 gap-2">
                    <button type="button" @click="open = false"
                        class="py-2.5 rounded-xl bg-slate-100 dark:bg-zinc-800 hover:bg-slate-200 text-slate-700 dark:text-zinc-200 font-bold text-xs transition cursor-pointer">
                        Batal
                    </button>
                    <button type="button" :disabled="submitting"
                        @click="if (butuhCatatan && catatan.trim().length < 3) { errMsg = 'Catatan / alasan wajib diisi minimal 3 karakter.'; return; } submitting = true; $wire.submitAksi(targetId, tipe, pilihan, catatan.trim())"
                        :class="tipe === 'tolak' ? 'bg-rose-600 hover:bg-rose-700' : (tipe === 'kembalikan' ? 'bg-orange-600 hover:bg-orange-700' : (tipe === 'pybmc' ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-amber-600 hover:bg-amber-700'))"
                        class="py-2.5 rounded-xl disabled:opacity-60 text-white font-extrabold text-xs shadow-md transition cursor-pointer">
                        <span x-text="submitting ? 'Menyimpan...' : (tipe === 'tolak' ? 'Tolak Pengajuan' : (tipe === 'kembalikan' ? 'Kembalikan ke Pegawai' : 'Simpan'))"></span>
                    </button>
                </div>
            </x-slot:footer>
        </x-mobile.rhoe-modal>
    </div>

    <!-- Modal Preview Surat Cuti (Mobile) -->
    <div x-data="{ open: false, previewId: null, previewUrl: '' }"
         @buka-preview-cuti.window="open = true; previewId = $event.detail.id; previewUrl = $event.detail.url"
         wire:ignore.self>
        <x-mobile.rhoe-modal model="open" title="Preview Surat Cuti" maxWidth="max-w-lg">
            <div class="h-[62vh] bg-slate-100 dark:bg-zinc-950 rounded-xl overflow-hidden">
                <iframe x-ref="cutiFrame" :src="previewUrl" class="w-full h-full border-0 bg-white"></iframe>
            </div>
            <x-slot:footer>
                <div class="w-full flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-1.5">
                        <button type="button" @click="$refs.cutiFrame?.contentWindow?.print()"
                            class="px-2.5 py-1.5 rounded-lg bg-sky-50 text-sky-700 border border-sky-200 text-xs font-bold hover:bg-sky-100 cursor-pointer">
                            <i class="fa-solid fa-print mr-1"></i>Print
                        </button>
                        <a :href="previewUrl.replace('preview=1', 'download=1')" target="_blank"
                            class="px-2.5 py-1.5 rounded-lg bg-rose-600 text-white text-xs font-bold hover:bg-rose-700">
                            <i class="fa-solid fa-file-pdf mr-1"></i>Simpan PDF
                        </a>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="open = false; $dispatch('izin-aksi-open', { id: previewId, tipe: 'tolak', bentrok: [] })"
                            class="px-3.5 py-2 rounded-xl bg-rose-50 text-rose-700 border border-rose-200 text-xs font-bold flex items-center gap-1 cursor-pointer">
                            <i class="fa-solid fa-xmark"></i> Tolak
                        </button>
                        <button type="button" @click="open = false; $dispatch('izin-aksi-open', { id: previewId, tipe: 'setujui', bentrok: [] })"
                            class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-extrabold flex items-center gap-1 cursor-pointer">
                            <i class="fa-solid fa-check"></i> Setujui
                        </button>
                    </div>
                </div>
            </x-slot:footer>
        </x-mobile.rhoe-modal>
    </div>
