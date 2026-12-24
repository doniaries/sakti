<div class="pb-24">
    <x-mobile.page-header :title="$kasus->pegawai?->name ?? 'Detail Pelanggaran'"
        :subtitle="$kasus->nomor_register . ' • ' . strtoupper(str_replace('_', ' ', $kasus->jenis_asn))"
        :backUrl="route('mobile.disiplin', ['tab' => 'kasus'])" />

    <div class="p-4 space-y-3">
        @if($pesanSukses)
            <div class="p-3 rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-xs">{{ $pesanSukses }}</div>
        @endif
        @if($pesanError)
            <div class="p-3 rounded-2xl bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-xs">{{ $pesanError }}</div>
        @endif

        @php
            $shortLabels = [
                'deteksi' => '1. Deteksi',
                'klarifikasi' => '2. Klarifikasi',
                'pembinaan_lisan' => '3. Pembinaan',
                'teguran_tertulis_atasan' => '4. Teguran',
                'panggilan_pemeriksaan' => '5. Panggilan',
                'pemeriksaan_bap' => '6. BAP',
                'lhp' => '7. LHP',
                'keputusan_hukuman' => '8. Keputusan',
                'penyampaian_keputusan' => '9. Penyampaian',
                'upaya_administratif' => '10. Keberatan',
                'pemulihan' => '11. Pemulihan',
                'selesai_pembinaan' => 'Selesai',
            ];
        @endphp

        {{-- Kartu Ringkasan Utama (Gaya Android Material) --}}
        <div x-data="{ showDetail: false, showTahap: false }"
            class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 p-3.5 space-y-3 shadow-xs">
            <div class="flex items-center justify-between gap-2">
                <span class="px-2.5 py-1 rounded-full bg-sky-600 text-white text-[11px] font-bold">
                    {{ $shortLabels[$kasus->status_alur] ?? $kasus->status_alur }}
                </span>
                <span class="text-[11px] text-zinc-500 dark:text-zinc-400">
                    Diketahui {{ $kasus->tanggal_dugaan_diketahui?->format('d/m/Y') }}
                </span>
            </div>

            {{-- 3 Metrik Ringkas --}}
            <div class="grid grid-cols-3 gap-2 text-center">
                <div class="rounded-xl bg-rose-50 dark:bg-rose-950/40 p-2">
                    <div class="text-sm font-extrabold text-rose-700 dark:text-rose-300">{{ $ringkasanSistem['alpa_kumulatif'] }} hr</div>
                    <div class="text-[10px] text-zinc-500 dark:text-zinc-400">Alpa Tahun Ini</div>
                </div>
                <div class="rounded-xl bg-emerald-50 dark:bg-emerald-950/40 p-2">
                    <div class="text-sm font-extrabold text-emerald-700 dark:text-emerald-300">{{ $ringkasanSistem['rekap_presensi']['hadir'] ?? 0 }}</div>
                    <div class="text-[10px] text-zinc-500 dark:text-zinc-400">Hadir</div>
                </div>
                <div class="rounded-xl bg-sky-50 dark:bg-sky-950/40 p-2">
                    <div class="text-sm font-extrabold text-sky-700 dark:text-sky-300">{{ $ringkasanSistem['jumlah_temuan'] }}</div>
                    <div class="text-[10px] text-zinc-500 dark:text-zinc-400">Temuan</div>
                </div>
            </div>

            <p class="text-xs text-zinc-700 dark:text-zinc-200 leading-relaxed">{{ $kasus->uraian_dugaan }}</p>

            {{-- Toggle Detail & Tahapan (Ringkas) --}}
            <div class="flex items-center gap-2 pt-1 border-t border-zinc-100 dark:border-zinc-800 text-[11px] font-bold">
                <button type="button" @click="showDetail = !showDetail" class="text-sky-600 dark:text-sky-400 cursor-pointer">
                    <span x-text="showDetail ? 'Tutup Info Pegawai' : 'Info Pegawai & Aturan'"></span>
                </button>
                <span class="text-zinc-300 dark:text-zinc-700">•</span>
                <button type="button" @click="showTahap = !showTahap" class="text-sky-600 dark:text-sky-400 cursor-pointer">
                    <span x-text="showTahap ? 'Tutup Tahapan' : 'Lihat Tahapan'"></span>
                </button>
            </div>

            <div x-show="showDetail" x-cloak class="space-y-1 text-[11px] text-zinc-600 dark:text-zinc-300 pt-1">
                <div><strong>NIP/NI PPPK:</strong> {{ $ringkasanSistem['nip'] }} • <strong>Gol:</strong> {{ $ringkasanSistem['pangkat_golongan'] }}</div>
                <div><strong>Jabatan:</strong> {{ $ringkasanSistem['jabatan'] }} ({{ $ringkasanSistem['bidang'] }})</div>
                <div><strong>Atasan:</strong> {{ $ringkasanSistem['atasan_langsung'] }} • <strong>LHK:</strong> {{ $ringkasanSistem['lhk_terakhir'] }}</div>
                @if(!empty($ringkasanSistem['tanggal_alpa']))
                    <div><strong>Tgl Alpa:</strong> {{ implode(', ', array_slice($ringkasanSistem['tanggal_alpa'], 0, 8)) }}</div>
                @endif
                <div class="text-[10px] text-zinc-500 dark:text-zinc-400 pt-1"><strong>Dasar:</strong> {{ $kasus->dasar_hukum_kasus }}</div>
            </div>

            <div x-show="showTahap" x-cloak class="flex flex-wrap gap-1 pt-1">
                @foreach($semuaTahap as $kode => $th)
                    @php
                        $cls = match($th['status']) {
                            'sudah_dilalui' => 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800',
                            'saat_ini' => 'bg-sky-600 text-white border-sky-600',
                            'dilewati' => 'bg-zinc-100 dark:bg-zinc-800 text-zinc-400 line-through border-zinc-200 dark:border-zinc-700',
                            'tersedia' => 'bg-amber-50 dark:bg-amber-950/40 text-amber-800 dark:text-amber-200 border-amber-200 dark:border-amber-800',
                            default => 'bg-zinc-50 dark:bg-zinc-900 text-zinc-400 border-zinc-200 dark:border-zinc-800',
                        };
                    @endphp
                    <span class="px-2 py-0.5 rounded-full border text-[10px] font-semibold {{ $cls }}">
                        {{ $shortLabels[$kode] ?? $th['label'] }}@if($th['status'] === 'sudah_dilalui') ✓@endif
                    </span>
                @endforeach
            </div>
        </div>

        {{-- Dokumen Resmi --}}
        <div class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 p-3.5 space-y-2 shadow-xs">
            <div class="flex items-center justify-between">
                <h3 class="text-xs font-bold text-zinc-900 dark:text-zinc-100">Dokumen &amp; Berita Acara</h3>
                @if($bolehInternal)
                    <a href="{{ route('disiplin.linimasa.pdf', $kasus) }}" target="_blank" title="Cetak Linimasa PDF" aria-label="Cetak Linimasa PDF"
                        class="w-8 h-8 rounded-full inline-flex items-center justify-center bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-200 active:scale-90 transition">
                        <span class="material-symbols-rounded text-[18px]">print</span>
                    </a>
                @endif
            </div>
            @forelse($kasus->dokumens as $doc)
                @if(! in_array($doc->jenis_dokumen, ['nota_laporan_kadis', 'catatan_arahan_lisan'], true) || $bolehInternal)
                    <div class="flex items-center justify-between gap-2 py-1.5 border-b border-zinc-100 dark:border-zinc-800 last:border-0">
                        <div class="min-w-0">
                            <p class="text-[11px] font-bold text-zinc-800 dark:text-zinc-100 truncate">{{ strtoupper(str_replace('_', ' ', $doc->jenis_dokumen)) }}</p>
                            <p class="text-[10px] text-zinc-500 dark:text-zinc-400">{{ $doc->nomor_surat ?? '-' }} • {{ $doc->tanggal_surat?->format('d/m/Y') }}</p>
                        </div>
                        @if($doc->file_pdf)
                            <a href="{{ asset('storage/' . $doc->file_pdf) }}" target="_blank" title="Unduh PDF" aria-label="Unduh PDF"
                                class="w-8 h-8 rounded-full inline-flex items-center justify-center bg-rose-50 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300 active:scale-90 transition shrink-0">
                                <span class="material-symbols-rounded text-[18px]">picture_as_pdf</span>
                            </a>
                        @endif
                    </div>
                @endif
            @empty
                <p class="text-[11px] text-zinc-500 dark:text-zinc-400">Belum ada dokumen.</p>
            @endforelse
        </div>

        @if($bolehInternal && $kasus->temuans->isNotEmpty())
            <div class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 p-3.5 space-y-2 shadow-xs">
                <h3 class="text-xs font-bold text-zinc-900 dark:text-zinc-100">Catatan &amp; Bukti Sebelumnya</h3>
                @foreach($kasus->temuans as $tm)
                    <div class="py-1.5 border-b border-zinc-100 dark:border-zinc-800 last:border-0 text-[11px]">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-zinc-800 dark:text-zinc-100">{{ $tm->tanggal_kejadian?->format('d/m/Y') }} • {{ strtoupper(str_replace('_', ' ', $tm->jenis_temuan)) }}</span>
                            @if($tm->bukti_file)
                                <a href="{{ asset('storage/' . $tm->bukti_file) }}" target="_blank" class="text-sky-600 dark:text-sky-400 font-semibold">Bukti</a>
                            @endif
                        </div>
                        <p class="text-zinc-600 dark:text-zinc-300 mt-0.5">{{ $tm->uraian_fakta }}</p>
                    </div>
                @endforeach
            </div>
        @endif

        @if($kasus->status_alur === 'dibatalkan')
            <div class="rounded-2xl bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800 p-3.5 text-xs text-rose-900 dark:text-rose-200 space-y-1">
                <div class="font-extrabold">Pelanggaran Dibatalkan</div>
                <p>{{ $kasus->catatan_keputusan ?: 'Dibatalkan oleh pejabat berwenang.' }}</p>
            </div>
        @elseif($bolehProses && ! in_array($kasus->status_alur, ['pemulihan', 'selesai_pembinaan', 'dibatalkan'], true))
            <div class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 p-3.5 space-y-2 shadow-xs">
                <h3 class="text-xs font-bold text-zinc-900 dark:text-zinc-100">Lanjutkan Tahap</h3>
                <select wire:model="keTahap" class="w-full rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-3 py-2 text-xs text-zinc-900 dark:text-zinc-100">
                    <option value="">-- Pilih Tahap --</option>
                    @foreach($semuaTahap as $kode => $th)
                        @php
                            $lblRingkas = $shortLabels[$kode] ?? $th['label'];
                            $suffix = match($th['status']) {
                                'sudah_dilalui' => ' (Selesai)',
                                'saat_ini' => ' (Aktif)',
                                'dilewati' => ' (Dilewati)',
                                'terkunci' => ' (Terkunci)',
                                default => '',
                            };
                        @endphp
                        <option value="{{ $kode }}" @disabled(! $th['selectable'])>{{ $lblRingkas }}{{ $suffix }}</option>
                    @endforeach
                </select>
                <input type="text" wire:model="nomorSurat" placeholder="Nomor Surat (otomatis)" class="w-full rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-3 py-2 text-xs text-zinc-900 dark:text-zinc-100">
                <select wire:model="konfigurasiAturanId" class="w-full rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-3 py-2 text-xs text-zinc-900 dark:text-zinc-100">
                    <option value="">-- Pilih Hukuman (jika tahap Keputusan) --</option>
                    @foreach($aturanList as $at)
                        <option value="{{ $at->id }}">{{ strtoupper($at->tingkat_hukuman) }} - {{ $at->nama_hukuman }}</option>
                    @endforeach
                </select>
                <textarea wire:model="catatan" rows="2" placeholder="Ringkasan hasil..." class="w-full rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-3 py-2 text-xs text-zinc-900 dark:text-zinc-100"></textarea>
                <input type="text" wire:model="alasanKoreksi" placeholder="Alasan koreksi (bila ada)" class="w-full rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-3 py-2 text-xs text-zinc-900 dark:text-zinc-100">
                <button type="button" wire:click="prosesTahap" class="w-full py-2.5 rounded-xl bg-sky-600 text-white text-xs font-bold active:scale-[0.99] transition cursor-pointer">Simpan &amp; Terbitkan Dokumen</button>

                <div x-data="{ openBatal: false }" class="pt-2 border-t border-zinc-100 dark:border-zinc-800 space-y-2">
                    <button type="button" @click="openBatal = !openBatal" class="w-full py-2 rounded-xl border border-rose-300 dark:border-rose-800 text-rose-700 dark:text-rose-300 text-xs font-bold cursor-pointer">
                        Batalkan Pelanggaran
                    </button>
                    <div x-show="openBatal" x-cloak class="space-y-2">
                        <textarea wire:model="alasanBatal" rows="2" placeholder="Tuliskan alasan pembatalan pelanggaran..." class="w-full rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-3 py-2 text-xs text-zinc-900 dark:text-zinc-100"></textarea>
                        @error('alasanBatal')<p class="text-[11px] text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                        <button type="button" @click="$dispatch('sakti-confirm', { title: 'Batalkan Pelanggaran?', message: 'Yakin membatalkan pelanggaran ini?', wireId: '{{ $this->getId() }}', method: 'batalkanPelanggaran', params: [] })" class="w-full py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold cursor-pointer">
                            Konfirmasi Pembatalan
                        </button>
                    </div>
                </div>
            </div>
        @endif

        @if($bolehInternal)
            <div x-data="{ openBukti: false }" class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 p-3.5 space-y-2 shadow-xs">
                <button type="button" @click="openBukti = !openBukti" class="w-full flex items-center justify-between text-xs font-bold text-amber-700 dark:text-amber-300 cursor-pointer">
                    <span>+ Catat Temuan / Upload Bukti WA</span>
                    <span x-text="openBukti ? 'Tutup' : 'Buka'"></span>
                </button>
                <div x-show="openBukti" x-cloak class="space-y-2 pt-1 border-t border-zinc-100 dark:border-zinc-800">
                    <select wire:model="kanalKontak" class="w-full rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-3 py-2 text-xs text-zinc-900 dark:text-zinc-100">
                        <option value="wa">WhatsApp</option>
                        <option value="telepon">Telepon</option>
                        <option value="tatap_muka">Tatap Muka</option>
                        <option value="surat">Surat Tertulis</option>
                    </select>
                    <textarea wire:model="uraianTemuan" rows="2" placeholder="Fakta temuan / upaya kontak..." class="w-full rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-3 py-2 text-xs text-zinc-900 dark:text-zinc-100"></textarea>
                    <input type="file" wire:model="buktiWa" class="text-[11px] text-zinc-600 dark:text-zinc-300">
                    <button type="button" wire:click="tambahTemuan" class="w-full py-2 rounded-xl bg-amber-600 text-white text-xs font-bold cursor-pointer">Simpan Bukti</button>
                </div>
            </div>
        @endif
    </div>
</div>
