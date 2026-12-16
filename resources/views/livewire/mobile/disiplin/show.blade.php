<div class="pb-24">
    <div class="bg-gradient-to-br from-sky-700 to-blue-900 px-4 pt-4 pb-5 text-white rounded-b-3xl shadow-sm">
        <div class="flex items-center justify-between gap-2">
            <div>
                <p class="text-[10px] text-sky-200 font-semibold">{{ $kasus->nomor_register }} • {{ strtoupper(str_replace('_', ' ', $kasus->jenis_asn)) }}</p>
                <h1 class="text-sm font-bold leading-tight mt-0.5">{{ $kasus->pegawai?->name }}</h1>
            </div>
            <a href="{{ route('mobile.disiplin', ['tab' => 'kasus']) }}" class="px-2.5 py-1.5 rounded-xl bg-white/15 text-xs font-semibold">Kembali</a>
        </div>
    </div>

    <div class="px-4 mt-4 space-y-3">
        @if($pesanSukses)
            <div class="p-3 rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 text-emerald-800 dark:text-emerald-200 text-xs">{{ $pesanSukses }}</div>
        @endif
        @if($pesanError)
            <div class="p-3 rounded-2xl bg-rose-50 dark:bg-rose-950/60 border border-rose-200 text-rose-800 dark:text-rose-200 text-xs">{{ $pesanError }}</div>
        @endif

        <div class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 p-3.5 space-y-1.5 text-xs">
            <div class="font-bold text-sky-700 dark:text-sky-300">{{ $kasus->status_label }}</div>
            <p class="text-[11px] text-zinc-600 dark:text-zinc-300">{{ $kasus->uraian_dugaan }}</p>
            <div class="text-[10px] text-zinc-500 pt-1">
                <strong>Dasar Hukum:</strong> {{ $kasus->dasar_hukum_kasus }}<br>
                <strong>Status Aturan Lokal:</strong> {{ $kasus->status_aturan_lokal }}
            </div>
        </div>

        <div class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 p-3.5 space-y-2">
            <h3 class="text-xs font-bold text-zinc-900 dark:text-zinc-100">Dokumen & Berita Acara Otomatis</h3>
            @forelse($kasus->dokumens as $doc)
                @if(! in_array($doc->jenis_dokumen, ['nota_laporan_kadis', 'catatan_arahan_lisan'], true) || $bolehInternal)
                    <div class="flex items-center justify-between gap-2 py-1.5 border-b border-zinc-100 dark:border-zinc-800 last:border-0">
                        <div>
                            <p class="text-[11px] font-bold text-zinc-800 dark:text-zinc-100">{{ strtoupper(str_replace('_', ' ', $doc->jenis_dokumen)) }}</p>
                            <p class="text-[10px] text-zinc-500">{{ $doc->nomor_surat ?? '-' }} • {{ $doc->tanggal_surat?->format('d/m/Y') }}</p>
                        </div>
                        @if($doc->file_pdf)
                            <a href="{{ asset('storage/' . $doc->file_pdf) }}" target="_blank" class="px-2.5 py-1 rounded-lg bg-rose-50 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300 text-[10px] font-bold">PDF</a>
                        @endif
                    </div>
                @endif
            @empty
                <p class="text-[11px] text-zinc-500">Belum ada dokumen diterbitkan.</p>
            @endforelse

            @if($bolehInternal)
                <a href="{{ route('disiplin.linimasa.pdf', $kasus) }}" target="_blank" class="inline-block mt-1 px-3 py-1.5 rounded-xl bg-zinc-800 text-white text-[11px] font-semibold">Cetak Linimasa Perlindungan Atasan (PDF)</a>
            @endif
        </div>

        @if($bolehProses && ! in_array($kasus->status_alur, ['pemulihan', 'selesai_pembinaan'], true))
            <div class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 p-3.5 space-y-2">
                <h3 class="text-xs font-bold text-zinc-900 dark:text-zinc-100">Proses Tahap Berikutnya</h3>
                <select wire:model="keTahap" class="w-full rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-950 px-3 py-2 text-xs text-zinc-900 dark:text-zinc-100">
                    <option value="">-- Pilih Tahap Berikutnya --</option>
                    @foreach(\App\Models\KasusDisiplin::TAHAP_LABELS as $kode => $lbl)
                        <option value="{{ $kode }}">{{ $lbl }}</option>
                    @endforeach
                </select>
                <input type="text" wire:model="nomorSurat" placeholder="Nomor Surat / BA (opsional)" class="w-full rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-950 px-3 py-2 text-xs text-zinc-900 dark:text-zinc-100">
                <select wire:model="konfigurasiAturanId" class="w-full rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-950 px-3 py-2 text-xs text-zinc-900 dark:text-zinc-100">
                    <option value="">-- Pilih Hukuman (khusus tahap Keputusan) --</option>
                    @foreach($aturanList as $at)
                        <option value="{{ $at->id }}">{{ strtoupper($at->tingkat_hukuman) }} - {{ $at->nama_hukuman }}</option>
                    @endforeach
                </select>
                <textarea wire:model="catatan" rows="2" placeholder="Ringkasan hasil / catatan tahap..." class="w-full rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-950 px-3 py-2 text-xs text-zinc-900 dark:text-zinc-100"></textarea>
                <button wire:click="prosesTahap" class="w-full py-2 rounded-xl bg-sky-700 text-white text-xs font-bold">Proses & Terbitkan PDF + Notif</button>
            </div>
        @endif

        @if($bolehInternal)
            <div class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 p-3.5 space-y-2">
                <h3 class="text-xs font-bold text-zinc-900 dark:text-zinc-100">Catat Temuan / Upload Bukti WA (Permanen)</h3>
                <select wire:model="kanalKontak" class="w-full rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-950 px-3 py-2 text-xs text-zinc-900 dark:text-zinc-100">
                    <option value="wa">WhatsApp</option>
                    <option value="telepon">Telepon</option>
                    <option value="tatap_muka">Tatap Muka</option>
                    <option value="surat">Surat Tertulis</option>
                </select>
                <textarea wire:model="uraianTemuan" rows="2" placeholder="Fakta temuan atau upaya menghubungi pegawai..." class="w-full rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-950 px-3 py-2 text-xs text-zinc-900 dark:text-zinc-100"></textarea>
                <input type="file" wire:model="buktiWa" class="text-[11px] text-zinc-600 dark:text-zinc-300">
                <button wire:click="tambahTemuan" class="w-full py-2 rounded-xl bg-amber-600 text-white text-xs font-bold">Simpan Temuan & Bukti</button>
            </div>
        @endif
    </div>
</div>
