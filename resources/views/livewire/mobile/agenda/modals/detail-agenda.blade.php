                    <x-mobile.detail-modal show="detailItem" close="detailItem = null" badge="x:detailItem.badge"
                        title="x:detailItem.judul">
                        <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70 space-y-1">
                            <div><span class="text-slate-400">Tanggal:</span> <strong
                                    class="text-slate-800 dark:text-white" x-text="detailItem.tanggal"></strong></div>
                            <div><span class="text-slate-400">Waktu:</span> <strong class="text-slate-800 dark:text-white"
                                    x-text="detailItem.jam"></strong></div>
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
                        <template x-if="detailItem.delegasi && detailItem.delegasi.length > 0">
                            <div class="p-2.5 rounded-xl bg-sky-50 dark:bg-sky-500/10 border border-sky-200/70 space-y-1">
                                <div class="text-[11px] text-sky-700 dark:text-sky-300 font-bold">Keterangan Delegasi</div>
                                <template x-for="ket in detailItem.delegasi" :key="ket">
                                    <div class="text-xs text-sky-900 dark:text-sky-200 font-semibold" x-text="ket"></div>
                                </template>
                            </div>
                        </template>
                        <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70">
                            <div class="text-[11px] text-slate-400 mb-1">Dihadiri Oleh</div>
                            <div class="flex flex-wrap gap-1.5">
                                <template x-for="nama in detailItem.disposisi" :key="nama">
                                    <span
                                        class="px-2 py-0.5 rounded-lg bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 text-[11px] font-semibold text-slate-700 dark:text-zinc-200"
                                        x-text="nama"></span>
                                </template>
                            </div>
                        </div>
                        @php
                            $uDel = auth()->user();
                            $jabDel = strtolower((string) ($uDel?->jabatan?->nama ?? ''));
                            $canDelegate = $uDel && (str_contains($jabDel, 'kabid') || str_contains($jabDel, 'kepala bidang') || str_contains($jabDel, 'sekretaris'));
                            $jfStafList = $canDelegate
                                ? \App\Models\User::query()->bukanSuperAdmin()->where('aktif', true)->where('id', '!=', $uDel->id)
                                    ->when($uDel->bidang_id, fn ($q) => $q->where('bidang_id', $uDel->bidang_id))
                                    ->orderBy('name')->get(['id', 'name'])
                                : collect();
                        @endphp
                        @if ($canDelegate && $jfStafList->isNotEmpty())
                            <div x-data="{ penggantiId: '' }" class="p-2.5 rounded-xl bg-sky-50/70 dark:bg-sky-900/20 border border-sky-200/70 space-y-2">
                                <div class="text-[11px] font-bold text-sky-700 dark:text-sky-300">Berhalangan? Delegasikan ke JF / Staf</div>
                                <div class="flex gap-2">
                                    <select x-model="penggantiId" class="flex-1 h-9 px-2.5 rounded-xl border border-slate-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 text-xs">
                                        <option value="">-- Pilih Pengganti --</option>
                                        @foreach ($jfStafList as $staf)
                                            <option value="{{ $staf->id }}">{{ $staf->name }}</option>
                                        @endforeach
                                    </select>
                                    <button type="button"
                                        @click="if(penggantiId) { $wire.delegasikanAgenda(detailItem.id, Number(penggantiId)); detailItem = null; }"
                                        class="px-3 h-9 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold cursor-pointer">
                                        Delegasikan
                                    </button>
                                </div>
                            </div>
                        @endif
                        <template x-if="detailItem.lampiran">
                            <a :href="detailItem.lampiran" target="_blank"
                                class="w-full py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold flex items-center justify-center gap-2 transition">
                                <i class="fa-solid fa-file-pdf"></i>
                                <span>Lihat Surat Undangan</span>
                            </a>
                        </template>
                    </x-mobile.detail-modal>
