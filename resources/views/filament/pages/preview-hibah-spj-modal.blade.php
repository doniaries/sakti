@php
    $record->loadMissing(['hibah.penerimaHibah', 'rincian', 'masterToko']);
    $previewBaseUrl = route('admin.hibah-spj.preview', $record);
    $downloadBaseUrl = route('admin.hibah-spj.cetak', $record);
    $fileNotaUrl = $record->file_nota_penjual ? route('admin.hibah-spj.lampiran', ['record' => $record, 'field' => 'nota']) : null;
    $fileKwitansiUrl = $record->file_kwitansi ? route('admin.hibah-spj.lampiran', ['record' => $record, 'field' => 'kwitansi']) : null;
    $fileFotoUrl = $record->file_dokumentasi_barang ? route('admin.hibah-spj.lampiran', ['record' => $record, 'field' => 'foto']) : null;
    $isNotaPdf = $record->file_nota_penjual && (bool) preg_match('/\.pdf$/i', $record->file_nota_penjual);
    $isKwitansiPdf = $record->file_kwitansi && (bool) preg_match('/\.pdf$/i', $record->file_kwitansi);
    $isKwitansiExcel = $record->file_kwitansi && (bool) preg_match('/\.(xlsx|xls)$/i', $record->file_kwitansi);
    $isFotoPdf = $record->file_dokumentasi_barang && (bool) preg_match('/\.pdf$/i', $record->file_dokumentasi_barang);
@endphp

<div style="display:flex; flex-direction:row; gap:14px; width:100%; height:calc(100dvh - 200px); min-height:420px; align-items:stretch;"
    x-data="{
        activeTab: 'semua',
        activeTitle: 'Semua Dokumen SPJ Hibah',
        previewUrl: '{{ $previewBaseUrl }}?tipe=semua',
        downloadUrl: '{{ $downloadBaseUrl }}?tipe=semua',
        viewMode: 'iframe',
        activeFileUrl: '',
        setDocument(type, title, url, mode = 'iframe') {
            this.activeTab = type;
            this.activeTitle = title;
            this.viewMode = mode;
            if (mode !== 'iframe') {
                this.activeFileUrl = url;
                return;
            }
            this.downloadUrl = '{{ $downloadBaseUrl }}?tipe=' + (['semua', 'pesanan', 'kwitansi'].includes(type) ? type : 'semua');
            const frame = document.getElementById('hibah-spj-frame-{{ $record->id }}');
            const doc = frame?.contentDocument || frame?.contentWindow?.document;
            if (doc && doc.readyState === 'complete') {
                const scroller = doc.scrollingElement || doc.documentElement || doc.body;
                const targetId = type === 'pesanan' ? 'doc-pesanan' : (type === 'kwitansi' ? 'doc-kwitansi' : null);
                if (targetId) {
                    const el = doc.getElementById(targetId);
                    if (el) {
                        const targetTop = Math.max(0, el.offsetTop - 12);
                        scroller?.scrollTo({ top: targetTop, behavior: 'smooth' });
                        frame.contentWindow?.scrollTo({ top: targetTop, behavior: 'smooth' });
                        return;
                    }
                }
                scroller?.scrollTo({ top: 0, behavior: 'smooth' });
                frame.contentWindow?.scrollTo({ top: 0, behavior: 'smooth' });
                return;
            }
            this.previewUrl = url;
        }
    }">
    <div style="width:260px; min-width:230px; display:flex; flex-direction:column; gap:10px; overflow-y:auto;">
        <div class="rounded-xl border border-gray-200 bg-white p-3 dark:border-white/10 dark:bg-gray-900 space-y-1 text-xs">
            <div class="font-extrabold text-gray-900 dark:text-white">{{ $record->nomor_spj }}</div>
            <div class="text-gray-500">{{ $record->hibah?->penerimaHibah?->nama_lembaga ?? '-' }}</div>
            <div class="text-lg font-black tracking-tight text-emerald-600 pt-1">Rp {{ number_format((float) $record->total_nilai_rencana, 0, ',', '.') }}</div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-2.5 dark:border-white/10 dark:bg-gray-900 space-y-1.5">
            <div class="text-[10px] font-extrabold uppercase text-gray-500 px-1">Dokumen SPJ Hibah</div>
            <button type="button" @click="setDocument('semua', 'Semua Dokumen SPJ Hibah', '{{ $previewBaseUrl }}?tipe=semua', 'iframe')"
                :class="activeTab === 'semua' ? 'border-primary-600 bg-primary-50 text-primary-700 font-bold' : 'border-gray-200 text-gray-700'"
                class="w-full rounded-lg border p-2 text-xs text-left cursor-pointer">📄 Semua Dokumen SPJ</button>
            <button type="button" @click="setDocument('pesanan', 'Nota Pesanan Hibah', '{{ $previewBaseUrl }}?tipe=pesanan', 'iframe')"
                :class="activeTab === 'pesanan' ? 'border-primary-600 bg-primary-50 text-primary-700 font-bold' : 'border-gray-200 text-gray-700'"
                class="w-full rounded-lg border p-2 text-xs text-left cursor-pointer">📝 Nota Pesanan</button>
            <button type="button" @click="setDocument('kwitansi', 'Kwitansi Hibah', '{{ $previewBaseUrl }}?tipe=kwitansi', 'iframe')"
                :class="activeTab === 'kwitansi' ? 'border-primary-600 bg-primary-50 text-primary-700 font-bold' : 'border-gray-200 text-gray-700'"
                class="w-full rounded-lg border p-2 text-xs text-left cursor-pointer">🧾 Kwitansi</button>

            @if ($fileNotaUrl)
                <button type="button" @click="setDocument('nota_upload', 'Faktur / Nota Asli Penjual', '{{ $fileNotaUrl }}', '{{ $isNotaPdf ? 'embed' : 'image' }}')"
                    :class="activeTab === 'nota_upload' ? 'border-primary-600 bg-primary-50 text-primary-700 font-bold' : 'border-gray-200 text-gray-700'"
                    class="w-full rounded-lg border p-2 text-xs text-left cursor-pointer">📎 Nota / Faktur Toko</button>
            @endif
            @if ($fileKwitansiUrl)
                @if ($isKwitansiExcel)
                    <a href="{{ $fileKwitansiUrl }}" download class="block w-full rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 p-2 text-xs font-bold">📊 Unduh Kwitansi (Excel)</a>
                @else
                    <button type="button" @click="setDocument('kwitansi_upload', 'Kwitansi Unggahan', '{{ $fileKwitansiUrl }}', '{{ $isKwitansiPdf ? 'embed' : 'image' }}')"
                        :class="activeTab === 'kwitansi_upload' ? 'border-primary-600 bg-primary-50 text-primary-700 font-bold' : 'border-gray-200 text-gray-700'"
                        class="w-full rounded-lg border p-2 text-xs text-left cursor-pointer">🧾 Kwitansi Unggahan</button>
                @endif
            @endif
            @if ($fileFotoUrl)
                <button type="button" @click="setDocument('foto_upload', 'Foto Dokumentasi Barang', '{{ $fileFotoUrl }}', '{{ $isFotoPdf ? 'embed' : 'image' }}')"
                    :class="activeTab === 'foto_upload' ? 'border-primary-600 bg-primary-50 text-primary-700 font-bold' : 'border-gray-200 text-gray-700'"
                    class="w-full rounded-lg border p-2 text-xs text-left cursor-pointer">📷 Foto Fisik Barang</button>
            @endif

            <a :href="downloadUrl" target="_blank"
                class="block w-full text-center rounded-lg bg-rose-600 hover:bg-rose-700 text-white py-2 text-xs font-bold mt-2">
                Download PDF
            </a>
        </div>
    </div>

    <div style="flex:1; min-width:0; display:flex; flex-direction:column; border-radius:12px; overflow:hidden; border:1px solid rgba(156,163,175,.3); background:#525659;">
        <div class="flex items-center justify-between bg-gray-100 dark:bg-gray-800 px-3 py-1.5 text-xs font-bold">
            <span x-text="activeTitle"></span>
            <a :href="viewMode === 'iframe' ? previewUrl : activeFileUrl" target="_blank" class="text-sky-600 hover:underline">Buka Tab Baru</a>
        </div>
        <div x-show="viewMode === 'iframe'" wire:ignore style="flex:1; width:100%;">
            <iframe id="hibah-spj-frame-{{ $record->id }}" :src="previewUrl" style="width:100%; height:100%; border:none;"></iframe>
        </div>
        <div x-show="viewMode === 'embed'" style="flex:1; width:100%;">
            <iframe :src="activeFileUrl" style="width:100%; height:100%; border:none;"></iframe>
        </div>
        <div x-show="viewMode === 'image'" style="flex:1; display:flex; align-items:center; justify-content:center; padding:16px; overflow:auto;">
            <img :src="activeFileUrl" alt="Lampiran" style="max-width:95%; max-height:95%; object-fit:contain; border-radius:8px;">
        </div>
    </div>
</div>
