<div class="pb-24">
    <x-mobile.page-header :title="$kasus->pegawai?->name ?? 'Detail Kasus'"
        :subtitle="$kasus->nomor_register . ' • ' . strtoupper(str_replace('_', ' ', $kasus->jenis_asn))"
        :backUrl="route('mobile.disiplin', ['tab' => 'kasus'])" />

    <div class="p-4 space-y-3">
        @if($pesanSukses)
            <div class="p-3 rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-xs">{{ $pesanSukses }}</div>
        @endif
        @if($pesanError)
            <div class="p-3 rounded-2xl bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-xs">{{ $pesanError }}</div>
        @endif

        <div class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 p-3.5 space-y-1.5 text-xs shadow-xs">
            <div class="font-bold text-sky-700 dark:text-sky-300">{{ $kasus->status_label }}</div>
            <div class="grid grid-cols-2 gap-x-3 gap-y-1 text-[11px] text-zinc-700 dark:text-zinc-300 pt-1">
                <div><strong>NIP/NI PPPK:</strong> {{ $ringkasanSistem['nip'] }}</div>
                <div><strong>Pangkat/Gol:</strong> {{ $ringkasanSistem['pangkat_golongan'] }}</div>
                <div><strong>Jabatan:</strong> {{ $ringkasanSistem['jabatan'] }}</div>
                <div><strong>Bidang:</strong> {{ $ringkasanSistem['bidang'] }}</div>
                <div><strong>Atasan Langsung:</strong> {{ $ringkasanSistem['atasan_langsung'] }}</div>
                <div><strong>LHK Terakhir:</strong> {{ $ringkasanSistem['lhk_terakhir'] }}</div>
                <div><strong>Alpa Kumulatif:</strong> {{ $ringkasanSistem['alpa_kumulatif'] }} hari</div>
                <div><strong>Temuan Sebelumnya:</strong> {{ $ringkasanSistem['jumlah_temuan'] }} catatan</div>
            </div>
            @if(!empty($ringkasanSistem['rekap_presensi']))
                <p class="text-[10px] text-zinc-500 dark:text-zinc-400">
                    <strong>Riwayat Presensi Tahun Berjalan:</strong>
                    Hadir {{ $ringkasanSistem['rekap_presensi']['hadir'] ?? 0 }},
                    Terlambat {{ $ringkasanSistem['rekap_presensi']['terlambat'] ?? 0 }},
                    Izin {{ $ringkasanSistem['rekap_presensi']['izin'] ?? 0 }},
                    Sakit {{ $ringkasanSistem['rekap_presensi']['sakit'] ?? 0 }},
                    Cuti {{ $ringkasanSistem['rekap_presensi']['cuti'] ?? 0 }},
                    Dinas Luar {{ $ringkasanSistem['rekap_presensi']['dinas_luar'] ?? 0 }},
                    Tanpa Keterangan {{ $ringkasanSistem['rekap_presensi']['tidak_hadir'] ?? 0 }}.
                </p>
            @endif
            @if(!empty($ringkasanSistem['tanggal_alpa']))
                <p class="text-[10px] text-zinc-500 dark:text-zinc-400"><strong>Tanggal Tidak Masuk Tanpa Keterangan:</strong> {{ implode(', ', array_slice($ringkasanSistem['tanggal_alpa'], 0, 10)) }}</p>
            @endif
            <p class="text-[11px] text-zinc-600 dark:text-zinc-300 pt-1">{{ $kasus->uraian_dugaan }}</p>
            <div class="text-[10px] text-zinc-500 dark:text-zinc-400 pt-1">
                <strong>Tanggal Dugaan Diketahui:</strong> {{ $kasus->tanggal_dugaan_diketahui?->format('d/m/Y') }} ({{ $kasus->sumber_diketahui }})<br>
                <strong>Dasar Hukum:</strong> {{ $kasus->dasar_hukum_kasus }}<br>
                <strong>Status Aturan Lokal:</strong> {{ $kasus->status_aturan_lokal }}
            </div>

            <div class="pt-2 border-t border-zinc-100 dark:border-zinc-800 space-y-1">
                <p class="text-[10px] font-bold text-zinc-500 dark:text-zinc-400 uppercase">Tahapan Proses</p>
                <div class="flex flex-wrap gap-1">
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
                        <span class="px-2 py-0.5 rounded-md border text-[10px] font-semibold {{ $cls }}">
                            {{ $th['label'] }}@if($th['status'] === 'sudah_dilalui') [Selesai]@endif
                        </span>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 p-3.5 space-y-2 shadow-xs">
            <h3 class="text-xs font-bold text-zinc-900 dark:text-zinc-100">Dokumen & Berita Acara Otomatis</h3>
            @forelse($kasus->dokumens as $doc)
                @if(! in_array($doc->jenis_dokumen, ['nota_laporan_kadis', 'catatan_arahan_lisan'], true) || $bolehInternal)
                    <div class="flex items-center justify-between gap-2 py-1.5 border-b border-zinc-100 dark:border-zinc-800 last:border-0">
                        <div>
                            <p class="text-[11px] font-bold text-zinc-800 dark:text-zinc-100">{{ strtoupper(str_replace('_', ' ', $doc->jenis_dokumen)) }}</p>
                            <p class="text-[10px] text-zinc-500 dark:text-zinc-400">{{ $doc->nomor_surat ?? '-' }} • {{ $doc->tanggal_surat?->format('d/m/Y') }}</p>
                        </div>
                        @if($doc->file_pdf)
                            <a href="{{ asset('storage/' . $doc->file_pdf) }}" target="_blank" title="Cetak / Unduh PDF" aria-label="Cetak / Unduh PDF"
                                class="w-8 h-8 rounded-full inline-flex items-center justify-center bg-rose-50 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300 active:scale-90 transition">
                                <span class="material-symbols-rounded text-[18px]">print</span>
                            </a>
                        @endif
                    </div>
                @endif
            @empty
                <p class="text-[11px] text-zinc-500 dark:text-zinc-400">Belum ada dokumen diterbitkan.</p>
            @endforelse

            @if($bolehInternal)
                <a href="{{ route('disiplin.linimasa.pdf', $kasus) }}" target="_blank" class="inline-block mt-1 px-3 py-1.5 rounded-xl bg-zinc-800 dark:bg-zinc-700 text-white text-[11px] font-semibold">Cetak Linimasa Perlindungan Atasan (PDF)</a>
            @endif
        </div>

        @if($bolehInternal && $kasus->temuans->isNotEmpty())
            <div class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 p-3.5 space-y-2 shadow-xs">
                <h3 class="text-xs font-bold text-zinc-900 dark:text-zinc-100">Riwayat Temuan dan Bukti Tahap Sebelumnya</h3>
                @foreach($kasus->temuans as $tm)
                    <div class="py-1.5 border-b border-zinc-100 dark:border-zinc-800 last:border-0 text-[11px]">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-zinc-800 dark:text-zinc-100">{{ $tm->tanggal_kejadian?->format('d/m/Y') }} • {{ strtoupper(str_replace('_', ' ', $tm->jenis_temuan)) }}</span>
                            @if($tm->bukti_file)
                                <a href="{{ asset('storage/' . $tm->bukti_file) }}" target="_blank" class="text-sky-600 dark:text-sky-400 font-semibold">Lihat Bukti</a>
                            @endif
                        </div>
                        <p class="text-zinc-600 dark:text-zinc-300 mt-0.5">{{ $tm->uraian_fakta }}</p>
                    </div>
                @endforeach
            </div>
        @endif

        @if($bolehProses && ! in_array($kasus->status_alur, ['pemulihan', 'selesai_pembinaan'], true))
            <div class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 p-3.5 space-y-2 shadow-xs">
                <h3 class="text-xs font-bold text-zinc-900 dark:text-zinc-100">Proses Tahap Berikutnya</h3>
                <select wire:model="keTahap" class="w-full rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-3 py-2 text-xs text-zinc-900 dark:text-zinc-100">
                    <option value="">-- Pilih Tahap Berikutnya --</option>
                    @foreach($semuaTahap as $kode => $th)
                        @php
                            $suffix = match($th['status']) {
                                'sudah_dilalui' => ' [Sudah Dilalui]',
                                'saat_ini' => ' [Tahap Saat Ini]',
                                'dilewati' => ' [Dilewati — LHP Tidak Wajib]',
                                'terkunci' => ' [Belum Terbuka]',
                                default => '',
                            };
                        @endphp
                        <option value="{{ $kode }}" @disabled(! $th['selectable'])>{{ $th['label'] }}{{ $suffix }}</option>
                    @endforeach
                </select>
                <input type="text" wire:model="nomorSurat" placeholder="Nomor Surat / BA (otomatis per bidang jika dikosongkan)" class="w-full rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-3 py-2 text-xs text-zinc-900 dark:text-zinc-100">
                <select wire:model="konfigurasiAturanId" class="w-full rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-3 py-2 text-xs text-zinc-900 dark:text-zinc-100">
                    <option value="">-- Pilih Hukuman (khusus tahap Keputusan) --</option>
                    @foreach($aturanList as $at)
                        <option value="{{ $at->id }}">{{ strtoupper($at->tingkat_hukuman) }} - {{ $at->nama_hukuman }}</option>
                    @endforeach
                </select>
                <textarea wire:model="catatan" rows="3" placeholder="Ringkasan hasil / catatan tahap (terisi otomatis, silakan validasi)..." class="w-full rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-3 py-2 text-xs text-zinc-900 dark:text-zinc-100"></textarea>
                <input type="text" wire:model="alasanKoreksi" placeholder="Alasan koreksi (isi hanya jika mengubah data otomatis sistem)" class="w-full rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-3 py-2 text-xs text-zinc-900 dark:text-zinc-100">
                <button type="button" wire:click="prosesTahap" class="w-full py-2 rounded-xl bg-sky-600 text-white text-xs font-bold cursor-pointer">Simpan Tahap dan Terbitkan Dokumen</button>
            </div>
        @endif

        @if($bolehInternal)
            <div class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 p-3.5 space-y-2 shadow-xs">
                <h3 class="text-xs font-bold text-zinc-900 dark:text-zinc-100">Catat Temuan / Upload Bukti WA (Permanen)</h3>
                <select wire:model="kanalKontak" class="w-full rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-3 py-2 text-xs text-zinc-900 dark:text-zinc-100">
                    <option value="wa">WhatsApp</option>
                    <option value="telepon">Telepon</option>
                    <option value="tatap_muka">Tatap Muka</option>
                    <option value="surat">Surat Tertulis</option>
                </select>
                <textarea wire:model="uraianTemuan" rows="2" placeholder="Fakta temuan atau upaya menghubungi pegawai..." class="w-full rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-3 py-2 text-xs text-zinc-900 dark:text-zinc-100"></textarea>
                <input type="file" wire:model="buktiWa" class="text-[11px] text-zinc-600 dark:text-zinc-300">
                <button type="button" wire:click="tambahTemuan" class="w-full py-2 rounded-xl bg-amber-600 text-white text-xs font-bold cursor-pointer">Simpan Temuan &amp; Bukti</button>
            </div>
        @endif
    </div>
</div>
