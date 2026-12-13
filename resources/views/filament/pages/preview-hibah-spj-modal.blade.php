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
    $isVerifikasiMode = (bool) ($isVerifikasiMode ?? false);

    $orderedTabs = [
        ['key' => 'semua', 'title' => 'Semua Dokumen SPJ Hibah', 'url' => $previewBaseUrl . '?tipe=semua', 'mode' => 'iframe'],
        ['key' => 'pesanan', 'title' => 'Nota Pesanan Hibah', 'url' => $previewBaseUrl . '?tipe=pesanan', 'mode' => 'iframe'],
        ['key' => 'kwitansi', 'title' => 'Kwitansi Hibah', 'url' => $previewBaseUrl . '?tipe=kwitansi', 'mode' => 'iframe'],
    ];
    if ($fileNotaUrl) {
        $orderedTabs[] = ['key' => 'nota_upload', 'title' => 'Faktur / Nota Asli Penjual', 'url' => $fileNotaUrl, 'mode' => $isNotaPdf ? 'pdf' : 'image'];
    }
    if ($fileKwitansiUrl && ! $isKwitansiExcel) {
        $orderedTabs[] = ['key' => 'kwitansi_upload', 'title' => 'Kwitansi Unggahan', 'url' => $fileKwitansiUrl, 'mode' => $isKwitansiPdf ? 'pdf' : 'image'];
    }
    if ($fileFotoUrl) {
        $orderedTabs[] = ['key' => 'foto_upload', 'title' => 'Foto Dokumentasi Barang', 'url' => $fileFotoUrl, 'mode' => $isFotoPdf ? 'pdf' : 'image'];
    }
@endphp

<div style="display:flex; flex-direction:row; gap:14px; width:100%; height:calc(100dvh - 200px); min-height:420px; align-items:stretch;"
    x-data="{
        activeTab: 'semua',
        activeTitle: 'Semua Dokumen SPJ Hibah',
        previewUrl: '{{ $previewBaseUrl }}?tipe=semua',
        downloadUrl: '{{ $downloadBaseUrl }}?tipe=semua',
        viewMode: 'iframe',
        activeFileUrl: '',
        pdfLoading: false,
        pdfError: null,
        pdfInFlight: {},
        tabStatuses: {},
        orderedTabs: @js($orderedTabs),
        init() {
            setTimeout(() => {
                this.orderedTabs.forEach((t) => {
                    if (t.mode === 'pdf' && t.url) {
                        this.renderPdf(t.url, true);
                    }
                });
            }, 350);
        },
        markTab(status) {
            this.tabStatuses[this.activeTab] = status;
            if (this.activeTab === 'semua') {
                this.orderedTabs.forEach(t => { this.tabStatuses[t.key] = status; });
            }
            if (this.$wire) {
                if (status === 'tidak_sesuai') {
                    this.$wire.set('mountedActions.0.data.keputusan', 'revisi_ketua', false);
                    const invalidTabs = this.orderedTabs.filter(t => t.key !== 'semua' && this.tabStatuses[t.key] === 'tidak_sesuai');
                    const lines = invalidTabs.map((t, i) => (i + 1) + '. ' + t.title + ' : ');
                    const nextNote = lines.length ? ('Perbaiki :\n' + lines.join('\n')) : 'Perbaiki :\n1. ';
                    const curNote = this.$wire.get('mountedActions.0.data.catatan_ketua') || '';
                    if (!curNote || curNote.startsWith('Perbaiki :')) {
                        this.$wire.set('mountedActions.0.data.catatan_ketua', nextNote, false);
                    } else if (!curNote.includes(this.activeTitle)) {
                        const existingCount = (curNote.match(/^\d+\./gm) || []).length;
                        this.$wire.set('mountedActions.0.data.catatan_ketua', curNote.trimEnd() + '\n' + (existingCount + 1) + '. ' + this.activeTitle + ' : ', false);
                    }
                } else {
                    const hasInvalid = Object.values(this.tabStatuses).includes('tidak_sesuai');
                    if (!hasInvalid && this.activeTab === 'semua') {
                        this.$wire.set('mountedActions.0.data.keputusan', 'disetujui_ketua', false);
                    }
                }
            }
            if (this.activeTab !== 'semua') {
                const curIdx = this.orderedTabs.findIndex(t => t.key === this.activeTab);
                if (curIdx >= 0 && curIdx + 1 < this.orderedTabs.length) {
                    setTimeout(() => this.nextTab(), 150);
                }
            }
        },
        nextTab() {
            const idx = this.orderedTabs.findIndex(t => t.key === this.activeTab);
            const next = this.orderedTabs[(idx + 1) % this.orderedTabs.length];
            if (next) {
                this.setDocument(next.key, next.title, next.url, next.mode);
            }
        },
        setDocument(type, title, url, mode = 'iframe') {
            this.activeTab = type;
            this.activeTitle = title;
            this.viewMode = mode;
            if (mode === 'pdf') {
                this.activeFileUrl = url;
                this.$nextTick(() => this.renderPdf(url));
                return;
            }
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
        },
        renderPdf(url, background = false) {
            if (!url) return;
            const container = document.getElementById('hibah-pdf-container-{{ $record->id }}');
            if (!container) return;

            let wrapper = Array.from(container.children).find(el => el.dataset.pdfUrl === url);
            if (!background) {
                this.pdfError = null;
                Array.from(container.children).forEach(el => { el.style.display = 'none'; });
            }

            if (wrapper && wrapper.dataset.rendered === '1') {
                if (!background) {
                    wrapper.style.display = 'block';
                    this.pdfLoading = false;
                }
                return;
            }

            if (!wrapper) {
                wrapper = document.createElement('div');
                wrapper.dataset.pdfUrl = url;
                wrapper.style.display = background ? 'none' : 'block';
                container.appendChild(wrapper);
            } else if (!background) {
                wrapper.style.display = 'block';
            }

            if (!background) this.pdfLoading = true;
            if (this.pdfInFlight[url]) return;
            this.pdfInFlight[url] = true;

            const executeRender = () => {
                window.pdfjsLib.GlobalWorkerOptions.workerSrc = '{{ asset('js/pdf.worker.min.js') }}';
                const fetchUrl = url + (url.includes('?') ? '&' : '?') + 'mode=base64';
                fetch(fetchUrl, { credentials: 'same-origin' })
                    .then((res) => { if (!res.ok) throw new Error('HTTP ' + res.status); return res.json(); })
                    .then((payload) => {
                        if (!payload || !payload.data) throw new Error('Data PDF kosong.');
                        const bin = atob(payload.data);
                        const bytes = new Uint8Array(bin.length);
                        for (let i = 0; i < bin.length; i++) bytes[i] = bin.charCodeAt(i);
                        return window.pdfjsLib.getDocument({ data: bytes }).promise;
                    })
                    .then((pdf) => {
                        wrapper.innerHTML = '';
                        wrapper.dataset.rendered = '1';
                        delete this.pdfInFlight[url];
                        if (!background && this.activeFileUrl === url) this.pdfLoading = false;
                        for (let pageNum = 1; pageNum <= pdf.numPages; pageNum++) {
                            pdf.getPage(pageNum).then((page) => {
                                const viewport = page.getViewport({ scale: 1.3 });
                                const canvas = document.createElement('canvas');
                                canvas.className = 'shadow-2xl rounded-lg mb-4 max-w-full block bg-white mx-auto border border-gray-400';
                                canvas.height = viewport.height;
                                canvas.width = viewport.width;
                                page.render({ canvasContext: canvas.getContext('2d'), viewport });
                                wrapper.appendChild(canvas);
                            });
                        }
                    })
                    .catch((err) => {
                        delete this.pdfInFlight[url];
                        if (!background && this.activeFileUrl === url) {
                            this.pdfLoading = false;
                            this.pdfError = 'Gagal memuat pratinjau PDF: ' + (err.message || 'Format tidak terbaca.');
                        }
                    });
            };
            if (typeof window.pdfjsLib !== 'undefined') {
                executeRender();
            } else {
                const script = document.createElement('script');
                script.src = '{{ asset('js/pdf.min.js') }}';
                script.onload = () => executeRender();
                document.head.appendChild(script);
            }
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
                class="w-full flex items-center justify-between rounded-lg border p-2 text-xs text-left cursor-pointer">
                <span>📄 Semua Dokumen SPJ</span>
                <span x-show="tabStatuses['semua'] === 'sesuai'" style="color:#059669;" class="font-black">✓</span>
                <span x-show="tabStatuses['semua'] === 'tidak_sesuai'" style="color:#dc2626;" class="font-black">✗</span>
            </button>
            <button type="button" @click="setDocument('pesanan', 'Nota Pesanan Hibah', '{{ $previewBaseUrl }}?tipe=pesanan', 'iframe')"
                :class="activeTab === 'pesanan' ? 'border-primary-600 bg-primary-50 text-primary-700 font-bold' : 'border-gray-200 text-gray-700'"
                class="w-full flex items-center justify-between rounded-lg border p-2 text-xs text-left cursor-pointer">
                <span>📝 Nota Pesanan</span>
                <span x-show="tabStatuses['pesanan'] === 'sesuai'" style="color:#059669;" class="font-black">✓</span>
                <span x-show="tabStatuses['pesanan'] === 'tidak_sesuai'" style="color:#dc2626;" class="font-black">✗</span>
            </button>
            <button type="button" @click="setDocument('kwitansi', 'Kwitansi Hibah', '{{ $previewBaseUrl }}?tipe=kwitansi', 'iframe')"
                :class="activeTab === 'kwitansi' ? 'border-primary-600 bg-primary-50 text-primary-700 font-bold' : 'border-gray-200 text-gray-700'"
                class="w-full flex items-center justify-between rounded-lg border p-2 text-xs text-left cursor-pointer">
                <span>🧾 Kwitansi</span>
                <span x-show="tabStatuses['kwitansi'] === 'sesuai'" style="color:#059669;" class="font-black">✓</span>
                <span x-show="tabStatuses['kwitansi'] === 'tidak_sesuai'" style="color:#dc2626;" class="font-black">✗</span>
            </button>

            @if ($fileNotaUrl)
                <button type="button" @click="setDocument('nota_upload', 'Faktur / Nota Asli Penjual', '{{ $fileNotaUrl }}', '{{ $isNotaPdf ? 'pdf' : 'image' }}')"
                    :class="activeTab === 'nota_upload' ? 'border-primary-600 bg-primary-50 text-primary-700 font-bold' : 'border-gray-200 text-gray-700'"
                    class="w-full flex items-center justify-between rounded-lg border p-2 text-xs text-left cursor-pointer">
                    <span>📎 Nota / Faktur Toko</span>
                    <span x-show="tabStatuses['nota_upload'] === 'sesuai'" style="color:#059669;" class="font-black">✓</span>
                    <span x-show="tabStatuses['nota_upload'] === 'tidak_sesuai'" style="color:#dc2626;" class="font-black">✗</span>
                </button>
            @endif
            @if ($fileKwitansiUrl)
                @if ($isKwitansiExcel)
                    <a href="{{ $fileKwitansiUrl }}" download class="block w-full rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 p-2 text-xs font-bold">📊 Unduh Kwitansi (Excel)</a>
                @else
                    <button type="button" @click="setDocument('kwitansi_upload', 'Kwitansi Unggahan', '{{ $fileKwitansiUrl }}', '{{ $isKwitansiPdf ? 'pdf' : 'image' }}')"
                        :class="activeTab === 'kwitansi_upload' ? 'border-primary-600 bg-primary-50 text-primary-700 font-bold' : 'border-gray-200 text-gray-700'"
                        class="w-full flex items-center justify-between rounded-lg border p-2 text-xs text-left cursor-pointer">
                        <span>🧾 Kwitansi Unggahan</span>
                        <span x-show="tabStatuses['kwitansi_upload'] === 'sesuai'" style="color:#059669;" class="font-black">✓</span>
                        <span x-show="tabStatuses['kwitansi_upload'] === 'tidak_sesuai'" style="color:#dc2626;" class="font-black">✗</span>
                    </button>
                @endif
            @endif
            @if ($fileFotoUrl)
                <button type="button" @click="setDocument('foto_upload', 'Foto Dokumentasi Barang', '{{ $fileFotoUrl }}', '{{ $isFotoPdf ? 'pdf' : 'image' }}')"
                    :class="activeTab === 'foto_upload' ? 'border-primary-600 bg-primary-50 text-primary-700 font-bold' : 'border-gray-200 text-gray-700'"
                    class="w-full flex items-center justify-between rounded-lg border p-2 text-xs text-left cursor-pointer">
                    <span>📷 Foto Fisik Barang</span>
                    <span x-show="tabStatuses['foto_upload'] === 'sesuai'" style="color:#059669;" class="font-black">✓</span>
                    <span x-show="tabStatuses['foto_upload'] === 'tidak_sesuai'" style="color:#dc2626;" class="font-black">✗</span>
                </button>
            @endif

            <a :href="downloadUrl" target="_blank"
                class="block w-full text-center rounded-lg bg-rose-600 hover:bg-rose-700 text-white py-2 text-xs font-bold mt-2">
                Download PDF
            </a>
        </div>
    </div>

    <div style="flex:1; min-width:0; display:flex; flex-direction:column; border-radius:12px; overflow:hidden; border:1px solid rgba(156,163,175,.3); background:#525659;">
        <div class="flex flex-wrap items-center justify-between gap-2 bg-gray-100 dark:bg-gray-800 px-3 py-1.5 text-xs font-bold">
            <div class="flex items-center gap-2 truncate">
                <span x-text="activeTitle" class="truncate"></span>
                @if ($isVerifikasiMode)
                    <span x-show="tabStatuses[activeTab] === 'sesuai'" class="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] text-emerald-700">✓ Sesuai</span>
                    <span x-show="tabStatuses[activeTab] === 'tidak_sesuai'" class="rounded-full bg-rose-100 px-2 py-0.5 text-[10px] text-rose-700">✗ Tidak Sesuai</span>
                @endif
            </div>
            <div class="flex items-center gap-1.5">
                @if ($isVerifikasiMode)
                    <button type="button" x-show="activeTab !== 'semua'" @click="markTab('sesuai')"
                        :style="tabStatuses[activeTab] === 'sesuai' ? 'background-color:#059669;color:#ffffff;border:1px solid #047857;' : 'background-color:#ecfdf5;color:#047857;border:1px solid #6ee7b7;'"
                        class="px-2 py-0.5 rounded text-[11px] font-bold cursor-pointer">✓ Sesuai</button>
                    <button type="button" x-show="activeTab !== 'semua'" @click="markTab('tidak_sesuai')"
                        :style="tabStatuses[activeTab] === 'tidak_sesuai' ? 'background-color:#dc2626;color:#ffffff;border:1px solid #b91c1c;' : 'background-color:#fef2f2;color:#b91c1c;border:1px solid #fca5a5;'"
                        class="px-2 py-0.5 rounded text-[11px] font-bold cursor-pointer">✗ Tidak Sesuai</button>
                    <button type="button" @click="nextTab()"
                        style="background-color:#ffffff;color:#374151;border:1px solid #d1d5db;"
                        class="px-2 py-0.5 rounded text-[11px] font-bold cursor-pointer">Berikutnya →</button>
                @endif
                <a :href="viewMode === 'iframe' ? previewUrl : activeFileUrl" target="_blank" class="text-sky-600 hover:underline ml-1">Buka Tab Baru</a>
            </div>
        </div>
        <div x-show="viewMode === 'iframe'" wire:ignore style="flex:1; width:100%;">
            <iframe id="hibah-spj-frame-{{ $record->id }}" :src="previewUrl" style="width:100%; height:100%; border:none;"></iframe>
        </div>
        <div x-show="viewMode === 'pdf'" class="w-full h-full overflow-auto bg-[#525659] p-4 text-center" style="flex:1;">
            <div x-show="pdfLoading" class="py-12 text-xs text-gray-200 font-semibold">Memuat pratinjau PDF...</div>
            <div x-show="pdfError" class="py-12 text-xs text-rose-300" x-text="pdfError"></div>
            <div id="hibah-pdf-container-{{ $record->id }}" class="inline-block"></div>
        </div>
        <div x-show="viewMode === 'image'" style="flex:1; display:flex; align-items:center; justify-content:center; padding:16px; overflow:auto;">
            <img :src="activeFileUrl" alt="Lampiran" style="max-width:95%; max-height:95%; object-fit:contain; border-radius:8px;">
        </div>
    </div>
</div>
