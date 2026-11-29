                    <x-mobile.detail-modal show="detailItem" close="detailItem = null" badge="x:detailItem.badge"
                        title="x:detailItem.judul">
                        <div class="grid grid-cols-2 gap-2">
                            <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                                <div class="text-[11px] text-slate-400">Nomor Surat</div>
                                <div class="font-bold text-slate-800 dark:text-white" x-text="detailItem.nomor_surat">
                                </div>
                            </div>
                            <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                                <div class="text-[11px] text-slate-400">Tanggal &amp; Sifat</div>
                                <div class="font-bold text-slate-800 dark:text-white"
                                    x-text="detailItem.tanggal_surat + ' • ' + detailItem.sifat_surat"></div>
                            </div>
                        </div>
                        <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70 space-y-1">
                            <div><span class="text-slate-400">Tanggal:</span> <strong
                                    class="text-slate-800 dark:text-white" x-text="detailItem.tanggal"></strong></div>
                            <div><span class="text-slate-400">Waktu:</span> <strong
                                    class="text-slate-800 dark:text-white" x-text="detailItem.jam"></strong></div>
                            <div><span class="text-slate-400">Tempat:</span> <strong
                                    class="text-slate-800 dark:text-white" x-text="detailItem.tempat"></strong></div>
                            <div><span class="text-slate-400">Asal Undangan:</span> <strong
                                    class="text-slate-800 dark:text-white" x-text="detailItem.asal_undangan"></strong>
                            </div>
                        </div>
                        <template x-if="detailItem.unsur_peserta">
                            <div class="p-2.5 rounded-xl bg-sky-50/70 dark:bg-zinc-800/70">
                                <div class="text-[11px] text-sky-700 font-bold mb-0.5">Keterangan Tambahan Surat</div>
                                <div class="text-slate-700 dark:text-zinc-200 whitespace-pre-line"
                                    x-text="detailItem.unsur_peserta"></div>
                            </div>
                        </template>
                        <div class="p-2.5 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200/70">
                            <div class="text-[11px] text-amber-700 font-bold mb-0.5">Instruksi Disposisi</div>
                            <div class="text-amber-900 dark:text-amber-200 font-semibold" x-text="detailItem.instruksi">
                            </div>
                        </div>
                        <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                            <div class="text-[11px] text-slate-400 mb-1">Penerima Disposisi</div>
                            <div class="flex flex-wrap gap-1.5">
                                <template x-for="nama in detailItem.disposisi" :key="nama">
                                    <span
                                        class="px-2 py-0.5 rounded-lg bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 text-[11px] font-semibold text-slate-700 dark:text-zinc-200"
                                        x-text="nama"></span>
                                </template>
                            </div>
                        </div>
                        <template x-if="detailItem.lampiran">
                            <a :href="detailItem.lampiran" target="_blank"
                                class="w-full py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold flex items-center justify-center gap-2 transition">
                                <i class="fa-solid fa-file-pdf"></i>
                                <span>Lihat Surat Undangan</span>
                            </a>
                        </template>
                    </x-mobile.detail-modal>
