@php
    $record->loadMissing([
        'kegiatan:id,nama_kegiatan',
        'subKegiatan:id,nama_sub_kegiatan',
        'masterToko:id,nama_toko',
    ]);

    $previewBaseUrl = route('admin.pengajuan-spj.preview', $record);
    $downloadBaseUrl = route('admin.pengajuan-spj.cetak', $record);
    $status = $record->status;

    $hasKwitansi = $status !== 'ditolak';
    $hasNpd = !in_array($status, ['draft', 'diajukan', 'menunggu_realisasi', 'menunggu_verifikasi_pptk', 'revisi_pptk'], true);

    $totalRencana = (float) $record->total_nilai_rencana;
    $totalRealisasi = (float) $record->total_nilai_realisasi;
    $totalNominal = $totalRealisasi > 0 ? $totalRealisasi : $totalRencana;

    $fileNotaUrl = $record->file_nota_penjual
        ? route('admin.pengajuan-spj.lampiran', ['record' => $record, 'field' => 'nota'])
        : null;
    $fileKwitansiUrl = $record->file_kwitansi
        ? route('admin.pengajuan-spj.lampiran', ['record' => $record, 'field' => 'kwitansi'])
        : null;
    $fileDokumentasiUrl = $record->file_dokumentasi_barang
        ? route('admin.pengajuan-spj.lampiran', ['record' => $record, 'field' => 'foto'])
        : null;
    $fileEkatalogUrl = $record->file_ekatalog_bundel
        ? route('admin.pengajuan-spj.lampiran', ['record' => $record, 'field' => 'ekatalog'])
        : null;

    $isNotaPdf = $record->file_nota_penjual && (bool) preg_match('/\.pdf$/i', $record->file_nota_penjual);
    $isNotaImage = $record->file_nota_penjual && (bool) preg_match('/\.(jpg|jpeg|png|webp|gif)$/i', $record->file_nota_penjual);

    $isKwitansiPdf = $record->file_kwitansi && (bool) preg_match('/\.pdf$/i', $record->file_kwitansi);
    $isKwitansiImage = $record->file_kwitansi && (bool) preg_match('/\.(jpg|jpeg|png|webp|gif)$/i', $record->file_kwitansi);

    $isDokumentasiPdf = $record->file_dokumentasi_barang && (bool) preg_match('/\.pdf$/i', $record->file_dokumentasi_barang);
    $isDokumentasiImage = $record->file_dokumentasi_barang && (bool) preg_match('/\.(jpg|jpeg|png|webp|gif)$/i', $record->file_dokumentasi_barang);

    $isEkatalogPdf = $record->file_ekatalog_bundel && (bool) preg_match('/\.pdf$/i', $record->file_ekatalog_bundel);
    $isEkatalogImage = $record->file_ekatalog_bundel && (bool) preg_match('/\.(jpg|jpeg|png|webp|gif)$/i', $record->file_ekatalog_bundel);

    $syaratTabs = \App\Models\MasterSyaratBelanja::lampiranTabsForSpj($record);

    // Selalu muat Semua Dokumen SPJ 1x saat dibuka agar perpindahan tab Surat Pesanan / Kwitansi / NPD instan tanpa reload
    $isVerifikasiMode = (bool) ($isVerifikasiMode ?? false);
    $defaultDoc = $isVerifikasiMode ? 'pesanan' : 'semua';
    $defaultTitle = $isVerifikasiMode ? 'Surat Pesanan Barang' : 'Semua Dokumen SPJ Lengkap';
    $checklistKeys = array_values((array) ($checklistKeys ?? []));

    $orderedTabs = [
        ['key' => 'pesanan', 'title' => 'Surat Pesanan Barang', 'url' => $previewBaseUrl . '?tipe=pesanan', 'mode' => 'iframe'],
    ];
    if ($hasKwitansi) {
        $orderedTabs[] = ['key' => 'kwitansi', 'title' => 'Kwitansi Pembayaran', 'url' => $previewBaseUrl . '?tipe=kwitansi', 'mode' => 'iframe'];
    }
    if ($hasNpd) {
        $orderedTabs[] = ['key' => 'npd', 'title' => 'Nota Pencairan Dana (NPD)', 'url' => $previewBaseUrl . '?tipe=npd', 'mode' => 'iframe'];
    }
    if ($fileNotaUrl) {
        $orderedTabs[] = ['key' => 'nota', 'title' => 'Faktur / Nota Rekanan', 'url' => $fileNotaUrl, 'mode' => $isNotaPdf ? 'pdf' : ($isNotaImage ? 'image' : 'iframe')];
    }
    if ($fileDokumentasiUrl) {
        $orderedTabs[] = ['key' => 'foto', 'title' => 'Foto Dokumentasi Fisik Barang', 'url' => $fileDokumentasiUrl, 'mode' => $isDokumentasiPdf ? 'pdf' : ($isDokumentasiImage ? 'image' : 'iframe')];
    }
    if ($fileEkatalogUrl) {
        $orderedTabs[] = ['key' => 'ekatalog', 'title' => 'Dokumen E-Katalog', 'url' => $fileEkatalogUrl, 'mode' => $isEkatalogPdf ? 'pdf' : ($isEkatalogImage ? 'image' : 'iframe')];
    }
    if ($fileKwitansiUrl && ($isKwitansiPdf || $isKwitansiImage)) {
        $orderedTabs[] = ['key' => 'kwitansi_upload', 'title' => 'Kwitansi Unggahan', 'url' => $fileKwitansiUrl, 'mode' => $isKwitansiPdf ? 'pdf' : 'image'];
    }
    foreach ($syaratTabs as $sTab) {
        $orderedTabs[] = [
            'key' => $sTab['key'],
            'title' => $sTab['label'],
            'url' => $sTab['url'] ?? '',
            'mode' => $sTab['uploaded'] ? $sTab['mode'] : 'empty',
        ];
    }

    /** @var \App\Models\User|null $authUser */
    $authUser = \Illuminate\Support\Facades\Auth::user();
    $canDirectUpload = $authUser
        && ($authUser->id === $record->user_id || $authUser->hasAnyRole(['super_admin', 'superadmin', 'admin']))
        && in_array($record->status, ['draft', 'diajukan', 'menunggu_realisasi', 'revisi_pptk'], true);
    $uploadSyaratUrl = route('admin.pengajuan-spj.upload-syarat', $record);
@endphp

<div
    class="flex flex-col gap-3 w-full h-full"
    x-data="{
        recordId: '{{ $record->id }}',
        activeTab: '{{ $defaultDoc }}',
        activeTitle: '{{ $defaultTitle }}',
        previewUrl: '{{ $previewBaseUrl }}?tipe={{ $defaultDoc }}',
        downloadUrl: '{{ $downloadBaseUrl }}?tipe={{ $defaultDoc }}',
        viewMode: 'iframe', // 'iframe' | 'image' | 'pdf' | 'empty'
        activeImageUrl: '',
        activePdfUrl: '',
        pdfLoading: false,
        pdfError: null,
        pdfInFlight: {},
        zoom: 100,
        init() {
            setTimeout(() => {
                this.orderedTabs.forEach((t) => {
                    if (t.mode === 'pdf' && t.url) {
                        this.renderPdf(t.url, true);
                    }
                });
            }, 350);
        },
        tabStatuses: {},
        uploadedTabs: {},
        dragOver: false,
        uploadingSyarat: false,
        uploadError: null,
        checklistKeys: @js($checklistKeys),
        missingRequiredNames: @js(array_values((array) ($missingRequiredNames ?? []))),
        orderedTabs: @js($orderedTabs),
        uploadMissingFile(file) {
            if (!file) return;
            this.uploadingSyarat = true;
            this.uploadError = null;
            const form = new FormData();
            form.append('field', this.activeTab);
            form.append('file', file);
            fetch('{{ $uploadSyaratUrl }}', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '',
                    'Accept': 'application/json',
                },
                body: form,
            })
                .then(async (res) => {
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) {
                        throw new Error(data.message || 'Gagal mengunggah berkas.');
                    }
                    return data;
                })
                .then((data) => {
                    this.uploadingSyarat = false;
                    this.uploadedTabs[this.activeTab] = true;
                    const t = this.orderedTabs.find(x => x.key === this.activeTab);
                    if (t) {
                        t.url = data.url;
                        t.mode = data.mode;
                    }
                    this.setDocument(this.activeTab, this.activeTitle, data.url, data.mode);
                })
                .catch((err) => {
                    this.uploadingSyarat = false;
                    this.uploadError = err.message || 'Gagal mengunggah berkas.';
                });
        },
        resolveChecklistKeysForTab(tab) {
            if (tab === 'semua') return this.checklistKeys;
            if (tab === 'pesanan') {
                const m = this.checklistKeys.filter(k => k === 'core_pesanan' || k.startsWith('sp'));
                return m.length ? m : this.checklistKeys.slice(0, 1);
            }
            if (tab === 'npd') {
                const m = this.checklistKeys.filter(k => k === 'core_npd');
                return m.length ? m : this.checklistKeys.slice(-1);
            }
            if (tab.startsWith('syarat_') && this.checklistKeys.includes(tab)) {
                return [tab];
            }
            if (tab === 'nota') {
                const m = this.checklistKeys.filter(k => ['c_nota', 'p_berkas'].includes(k));
                return m.length ? m : this.checklistKeys.filter(k => k.startsWith('syarat_')).slice(0, 1);
            }
            if (tab === 'foto') {
                const m = this.checklistKeys.filter(k => ['c_foto', 'p_berkas'].includes(k));
                return m.length ? m : this.checklistKeys.filter(k => k.startsWith('syarat_')).slice(0, 1);
            }
            if (tab === 'kwitansi' || tab === 'kwitansi_upload') {
                const m = this.checklistKeys.filter(k => ['c_kwitansi', 'pa3', 'b2'].includes(k));
                return m.length ? m : this.checklistKeys.slice(0, 1);
            }
            return this.checklistKeys.slice(0, 1);
        },
        markTab(status) {
            this.tabStatuses[this.activeTab] = status;
            if (this.activeTab === 'semua') {
                this.orderedTabs.forEach(t => { this.tabStatuses[t.key] = status; });
            }
            const keys = this.resolveChecklistKeysForTab(this.activeTab);
            if (this.$wire) {
                keys.forEach((k) => {
                    this.$wire.set('mountedActions.0.data.checklist.' + k, status, false);
                });
                if (status === 'tidak_sesuai') {
                    this.$wire.set('mountedActions.0.data.keputusan', 'revisi', false);
                    const invalidTabs = this.orderedTabs.filter(t => t.key !== 'semua' && this.tabStatuses[t.key] === 'tidak_sesuai');
                    const lines = invalidTabs.map((t, i) => (i + 1) + '. ' + t.title + ' : ');
                    const invalidTitles = invalidTabs.map(t => t.title.toLowerCase());
                    this.missingRequiredNames.forEach((name) => {
                        if (!invalidTitles.includes(name.toLowerCase())) {
                            lines.push((lines.length + 1) + '. ' + name + ' : Belum diunggah');
                        }
                    });
                    const nextNote = lines.length ? ('Perbaiki :\n' + lines.join('\n')) : 'Perbaiki :\n1. ';
                    const curNote = this.$wire.get('mountedActions.0.data.catatan_revisi') || '';
                    if (!curNote || curNote.startsWith('Perbaiki :')) {
                        this.$wire.set('mountedActions.0.data.catatan_revisi', nextNote, false);
                    } else if (!curNote.includes(this.activeTitle)) {
                        const existingCount = (curNote.match(/^\d+\./gm) || []).length;
                        this.$wire.set('mountedActions.0.data.catatan_revisi', curNote.trimEnd() + '\n' + (existingCount + 1) + '. ' + this.activeTitle + ' : ', false);
                    }
                } else {
                    const hasInvalid = Object.values(this.tabStatuses).includes('tidak_sesuai');
                    if (!hasInvalid && this.activeTab === 'semua') {
                        this.$wire.set('mountedActions.0.data.keputusan', 'setuju', false);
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
        zoomIn() {
            if (this.zoom < 160) this.zoom += 10;
        },
        zoomOut() {
            if (this.zoom > 60) this.zoom -= 10;
        },
        zoomReset() {
            this.zoom = 100;
        },
        setDocument(type, title, url, mode = 'iframe') {
            this.activeTab = type;
            this.activeTitle = title;
            this.viewMode = mode;
            if (mode === 'image') {
                this.activeImageUrl = url;
            } else if (mode === 'pdf') {
                this.activePdfUrl = url;
                this.$nextTick(() => {
                    this.renderPdf(url);
                });
            } else {
                this.downloadUrl = '{{ $downloadBaseUrl }}?tipe=' + (type === 'semua' || type === 'pesanan' || type === 'kwitansi' || type === 'npd' ? type : 'semua');
                const frame = document.getElementById('pedoman-preview-frame-{{ $record->id }}');
                const doc = frame?.contentDocument || frame?.contentWindow?.document;
                if (doc && doc.readyState === 'complete') {
                    const scroller = doc.scrollingElement || doc.documentElement || doc.body;
                    const targetId = type === 'pesanan' ? 'doc-pesanan' : (type === 'kwitansi' ? 'doc-kwitansi' : (type === 'npd' ? 'doc-npd' : null));
                    if (targetId) {
                        const el = doc.getElementById(targetId);
                        if (el) {
                            const targetTop = Math.max(0, el.offsetTop - 12);
                            scroller?.scrollTo({ top: targetTop, behavior: 'smooth' });
                            frame.contentWindow?.scrollTo({ top: targetTop, behavior: 'smooth' });
                            return;
                        }
                    } else {
                        scroller?.scrollTo({ top: 0, behavior: 'smooth' });
                        frame.contentWindow?.scrollTo({ top: 0, behavior: 'smooth' });
                        return;
                    }
                }
                this.previewUrl = url;
            }
        },
        renderPdf(url, background = false) {
            if (!url) return;
            const container = document.getElementById('pedoman-pdf-container-{{ $record->id }}');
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

            if (!background) {
                this.pdfLoading = true;
            }
            if (this.pdfInFlight[url]) return;
            this.pdfInFlight[url] = true;

            const executeRender = () => {
                try {
                    window.pdfjsLib.GlobalWorkerOptions.workerSrc = '{{ asset('js/pdf.worker.min.js') }}';
                    const fetchUrl = url + (url.includes('?') ? '&' : '?') + 'mode=base64';
                    fetch(fetchUrl, { credentials: 'same-origin' })
                        .then((res) => {
                            if (!res.ok) throw new Error('HTTP ' + res.status);
                            return res.json();
                        })
                        .then((payload) => {
                            if (!payload || !payload.data) throw new Error('Data PDF kosong.');
                            const bin = atob(payload.data);
                            const bytes = new Uint8Array(bin.length);
                            for (let i = 0; i < bin.length; i++) {
                                bytes[i] = bin.charCodeAt(i);
                            }
                            return window.pdfjsLib.getDocument({ data: bytes }).promise;
                        })
                        .then((pdf) => {
                            wrapper.innerHTML = '';
                            wrapper.dataset.rendered = '1';
                            delete this.pdfInFlight[url];
                            if (!background && this.activePdfUrl === url) {
                                this.pdfLoading = false;
                            }
                            const totalPages = pdf.numPages;
                            for (let pageNum = 1; pageNum <= totalPages; pageNum++) {
                                pdf.getPage(pageNum).then((page) => {
                                    const viewport = page.getViewport({ scale: 1.3 });
                                    const canvas = document.createElement('canvas');
                                    canvas.className = 'shadow-2xl rounded-lg mb-4 max-w-full block bg-white mx-auto border border-gray-400';
                                    canvas.height = viewport.height;
                                    canvas.width = viewport.width;
                                    const ctx = canvas.getContext('2d');
                                    page.render({
                                        canvasContext: ctx,
                                        viewport: viewport
                                    });
                                    wrapper.appendChild(canvas);
                                });
                            }
                        }).catch((err) => {
                            delete this.pdfInFlight[url];
                            console.error('PDF.js error:', err);
                            if (!background && this.activePdfUrl === url) {
                                this.pdfLoading = false;
                                this.pdfError = 'Gagal memuat pratinjau PDF: ' + (err.message || 'Format tidak terbaca.');
                            }
                        });
                } catch (e) {
                    delete this.pdfInFlight[url];
                    console.error('PDF.js execution error:', e);
                    if (!background) {
                        this.pdfLoading = false;
                        this.pdfError = 'Kesalahan saat merender PDF.';
                    }
                }
            };

            if (typeof window.pdfjsLib !== 'undefined') {
                executeRender();
            } else {
                const script = document.createElement('script');
                script.src = '{{ asset('js/pdf.min.js') }}';
                script.onload = () => executeRender();
                script.onerror = () => {
                    this.pdfLoading = false;
                    this.pdfError = 'Gagal memuat engine render PDF. Silakan gunakan tombol Buka di Tab Baru.';
                };
                document.head.appendChild(script);
            }
        },
        printIframe() {
            if (this.viewMode === 'iframe') {
                const frame = document.getElementById('pedoman-preview-frame-{{ $record->id }}');
                if (frame && frame.contentWindow) {
                    frame.contentWindow.focus();
                    frame.contentWindow.print();
                } else {
                    window.open(this.previewUrl, '_blank');
                }
            } else if (this.viewMode === 'pdf') {
                window.open(this.activePdfUrl, '_blank');
            } else if (this.viewMode === 'image') {
                const win = window.open(this.activeImageUrl, '_blank');
                if (win) {
                    win.focus();
                }
            }
        }
    }"
>
    {{-- BARIS 1: RINGKASAN TRANSAKSI CEPAT SEBAGAI PEDOMAN ANGGARAN --}}
    <div class="rounded-xl border border-gray-200 bg-gray-50/70 p-3 dark:border-white/10 dark:bg-gray-900/80 shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-200/80 pb-2 mb-2 dark:border-white/5">
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center justify-center rounded-md bg-primary-100 p-1 text-primary-700 dark:bg-primary-950 dark:text-primary-400">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                    </svg>
                </span>
                <div>
                    <span class="font-extrabold text-sm text-gray-900 dark:text-white">{{ $record->nomor_pengajuan }}</span>
                    <span class="text-xs text-gray-500 dark:text-gray-400 ml-1.5 font-medium">
                        ({{ \Carbon\Carbon::parse($record->tanggal_pengajuan)->format('d/m/Y') }})
                    </span>
                </div>
            </div>

            <div class="flex items-baseline gap-2.5 rounded-lg bg-emerald-50/80 px-3 py-1.5 border border-emerald-200/80 dark:bg-emerald-950/40 dark:border-emerald-800/50">
                <span class="text-xs font-semibold uppercase tracking-wide text-emerald-700/80 dark:text-emerald-300/80">Total Belanja:</span>
                <span class="text-xl sm:text-2xl font-black tracking-tight text-emerald-600 dark:text-emerald-400">
                    Rp {{ number_format($totalNominal, 0, ',', '.') }}
                </span>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-x-4 gap-y-2 text-xs">
            <div>
                <span class="text-gray-500 dark:text-gray-400 block text-[11px] font-medium">Kegiatan:</span>
                <span class="font-bold text-gray-900 dark:text-gray-100 block truncate" title="{{ $record->kegiatan?->nama_kegiatan }}">
                    {{ $record->kegiatan?->nama_kegiatan ?? '-' }}
                </span>
            </div>
            <div>
                <span class="text-gray-500 dark:text-gray-400 block text-[11px] font-medium">Sub Kegiatan:</span>
                <span class="font-bold text-gray-900 dark:text-gray-100 block truncate" title="{{ $record->subKegiatan?->nama_sub_kegiatan }}">
                    {{ $record->subKegiatan?->nama_sub_kegiatan ?? '-' }}
                </span>
            </div>
            <div>
                <span class="text-gray-500 dark:text-gray-400 block text-[11px] font-medium">Rekanan / Toko:</span>
                <span class="font-bold text-gray-900 dark:text-gray-100 block truncate">
                    {{ $record->nama_toko ?: ($record->masterToko?->nama_toko ?? '-') }}
                </span>
            </div>
            <div>
                <span class="text-gray-500 dark:text-gray-400 block text-[11px] font-medium">Status Pajak:</span>
                @if ($record->is_kena_pajak || $totalNominal > 2000000)
                    <span class="font-bold text-amber-600 dark:text-amber-400 block">
                        Pajak: Rp {{ number_format($record->total_pajak, 0, ',', '.') }}
                    </span>
                @else
                    <span class="font-bold text-emerald-600 dark:text-emerald-400 block">
                        Bebas Pajak (&le; 2 Jt)
                    </span>
                @endif
            </div>
        </div>
    </div>

    {{-- BARIS 2 & 3 STICKY WRAPPER: TAB NAVIGASI + PRATINJAU DOKUMEN --}}
    <div class="sticky top-2 z-20 flex flex-col gap-2">
        {{-- BARIS 2: TAB NAVIGASI DOKUMEN & CONTROLS --}}
        <div class="flex flex-wrap items-center justify-between gap-1.5 bg-gray-100 p-1.5 rounded-lg dark:bg-gray-800/95 shadow-xs border border-gray-200/80 dark:border-white/10 text-xs">
        <div class="flex flex-wrap items-center gap-1">
            {{-- Tab 1: Surat Pesanan --}}
            <button
                type="button"
                @click="setDocument('pesanan', 'Surat Pesanan Barang', '{{ $previewBaseUrl }}?tipe=pesanan', 'iframe')"
                :class="activeTab === 'pesanan' ? 'bg-white text-primary-700 shadow-xs font-bold dark:bg-gray-700 dark:text-primary-300' : 'text-gray-600 hover:text-gray-900 hover:bg-white/50 dark:text-gray-400 dark:hover:text-gray-200'"
                class="px-2.5 py-1 rounded-md transition cursor-pointer flex items-center gap-1.5"
            >
                <span>📄</span>
                <span>Surat Pesanan</span>
                <span x-show="tabStatuses['pesanan'] === 'sesuai'" style="color:#059669;" class="font-black">✓</span>
                <span x-show="tabStatuses['pesanan'] === 'tidak_sesuai'" style="color:#dc2626;" class="font-black">✗</span>
            </button>

            {{-- Tab 3: Kwitansi --}}
            @if ($hasKwitansi)
                <button
                    type="button"
                    @click="setDocument('kwitansi', 'Kwitansi Pembayaran', '{{ $previewBaseUrl }}?tipe=kwitansi', 'iframe')"
                    :class="activeTab === 'kwitansi' ? 'bg-white text-primary-700 shadow-xs font-bold dark:bg-gray-700 dark:text-primary-300' : 'text-gray-600 hover:text-gray-900 hover:bg-white/50 dark:text-gray-400 dark:hover:text-gray-200'"
                    class="px-2.5 py-1 rounded-md transition cursor-pointer flex items-center gap-1.5"
                >
                    <span>🧾</span>
                    <span>Kwitansi</span>
                    <span x-show="tabStatuses['kwitansi'] === 'sesuai'" style="color:#059669;" class="font-black">✓</span>
                    <span x-show="tabStatuses['kwitansi'] === 'tidak_sesuai'" style="color:#dc2626;" class="font-black">✗</span>
                </button>
            @endif

            {{-- Tab 4: NPD --}}
            @if ($hasNpd)
                <button
                    type="button"
                    @click="setDocument('npd', 'Nota Pencairan Dana (NPD)', '{{ $previewBaseUrl }}?tipe=npd', 'iframe')"
                    :class="activeTab === 'npd' ? 'bg-white text-primary-700 shadow-xs font-bold dark:bg-gray-700 dark:text-primary-300' : 'text-gray-600 hover:text-gray-900 hover:bg-white/50 dark:text-gray-400 dark:hover:text-gray-200'"
                    class="px-2.5 py-1 rounded-md transition cursor-pointer flex items-center gap-1.5"
                >
                    <span>💰</span>
                    <span>NPD</span>
                    <span x-show="tabStatuses['npd'] === 'sesuai'" style="color:#059669;" class="font-black">✓</span>
                    <span x-show="tabStatuses['npd'] === 'tidak_sesuai'" style="color:#dc2626;" class="font-black">✗</span>
                </button>
            @endif

            {{-- Tab 5: Faktur / Nota Toko (Otomatis Deteksi PDF vs Gambar) --}}
            @if ($fileNotaUrl)
                @php
                    $notaMode = $isNotaPdf ? 'pdf' : ($isNotaImage ? 'image' : 'iframe');
                @endphp
                <button
                    type="button"
                    @click="setDocument('nota', 'Faktur / Nota Rekanan', '{{ $fileNotaUrl }}', '{{ $notaMode }}')"
                    :class="activeTab === 'nota' ? 'bg-white text-primary-700 shadow-xs font-bold dark:bg-gray-700 dark:text-primary-300' : 'text-gray-600 hover:text-gray-900 hover:bg-white/50 dark:text-gray-400 dark:hover:text-gray-200'"
                    class="px-2.5 py-1 rounded-md transition cursor-pointer flex items-center gap-1.5"
                >
                    <span>🏬</span>
                    <span>Faktur Toko</span>
                    <span x-show="tabStatuses['nota'] === 'sesuai'" style="color:#059669;" class="font-black">✓</span>
                    <span x-show="tabStatuses['nota'] === 'tidak_sesuai'" style="color:#dc2626;" class="font-black">✗</span>
                </button>
            @endif

            {{-- Tab 6: Foto Fisik Barang (Otomatis Deteksi PDF vs Gambar) --}}
            @if ($fileDokumentasiUrl)
                @php
                    $dokMode = $isDokumentasiPdf ? 'pdf' : ($isDokumentasiImage ? 'image' : 'iframe');
                @endphp
                <button
                    type="button"
                    @click="setDocument('foto', 'Foto Dokumentasi Fisik Barang', '{{ $fileDokumentasiUrl }}', '{{ $dokMode }}')"
                    :class="activeTab === 'foto' ? 'bg-white text-primary-700 shadow-xs font-bold dark:bg-gray-700 dark:text-primary-300' : 'text-gray-600 hover:text-gray-900 hover:bg-white/50 dark:text-gray-400 dark:hover:text-gray-200'"
                    class="px-2.5 py-1 rounded-md transition cursor-pointer flex items-center gap-1.5"
                >
                    <span>📸</span>
                    <span>Foto Barang</span>
                    <span x-show="tabStatuses['foto'] === 'sesuai'" style="color:#059669;" class="font-black">✓</span>
                    <span x-show="tabStatuses['foto'] === 'tidak_sesuai'" style="color:#dc2626;" class="font-black">✗</span>
                </button>
            @endif

            {{-- Tab 7: Dokumen / Bundel E-Katalog --}}
            @if ($fileEkatalogUrl)
                @php
                    $ekatMode = $isEkatalogPdf ? 'pdf' : ($isEkatalogImage ? 'image' : 'iframe');
                @endphp
                <button
                    type="button"
                    @click="setDocument('ekatalog', 'Dokumen E-Katalog', '{{ $fileEkatalogUrl }}', '{{ $ekatMode }}')"
                    :class="activeTab === 'ekatalog' ? 'bg-white text-primary-700 shadow-xs font-bold dark:bg-gray-700 dark:text-primary-300' : 'text-gray-600 hover:text-gray-900 hover:bg-white/50 dark:text-gray-400 dark:hover:text-gray-200'"
                    class="px-2.5 py-1 rounded-md transition cursor-pointer flex items-center gap-1.5"
                >
                    <span>🛍️</span>
                    <span>E-Katalog</span>
                    <span x-show="tabStatuses['ekatalog'] === 'sesuai'" style="color:#059669;" class="font-black">✓</span>
                    <span x-show="tabStatuses['ekatalog'] === 'tidak_sesuai'" style="color:#dc2626;" class="font-black">✗</span>
                </button>
            @endif

            {{-- Tab 8: Kwitansi Unggahan (jika ada) --}}
            @if ($fileKwitansiUrl && ($isKwitansiPdf || $isKwitansiImage))
                <button
                    type="button"
                    @click="setDocument('kwitansi_upload', 'Kwitansi Unggahan', '{{ $fileKwitansiUrl }}', '{{ $isKwitansiPdf ? 'pdf' : 'image' }}')"
                    :class="activeTab === 'kwitansi_upload' ? 'bg-white text-primary-700 shadow-xs font-bold dark:bg-gray-700 dark:text-primary-300' : 'text-gray-600 hover:text-gray-900 hover:bg-white/50 dark:text-gray-400 dark:hover:text-gray-200'"
                    class="px-2.5 py-1 rounded-md transition cursor-pointer flex items-center gap-1.5"
                >
                    <span>📎</span>
                    <span>Kwitansi Scan</span>
                    <span x-show="tabStatuses['kwitansi_upload'] === 'sesuai'" style="color:#059669;" class="font-black">✓</span>
                    <span x-show="tabStatuses['kwitansi_upload'] === 'tidak_sesuai'" style="color:#dc2626;" class="font-black">✗</span>
                </button>
            @endif

            {{-- Tab Syarat Dokumen Dinamis Sesuai Jenis Belanja --}}
            @foreach ($syaratTabs as $sTab)
                <button
                    type="button"
                    @click="const t = orderedTabs.find(x => x.key === '{{ $sTab['key'] }}'); setDocument('{{ $sTab['key'] }}', '{{ addslashes($sTab['label']) }}', t ? t.url : '{{ $sTab['url'] ?? '' }}', t ? t.mode : '{{ $sTab['uploaded'] ? $sTab['mode'] : 'empty' }}')"
                    :class="activeTab === '{{ $sTab['key'] }}' ? 'bg-white text-primary-700 shadow-xs font-bold dark:bg-gray-700 dark:text-primary-300' : (({{ $sTab['uploaded'] ? 'true' : 'false' }} || uploadedTabs['{{ $sTab['key'] }}']) ? 'text-gray-600 hover:text-gray-900 hover:bg-white/50 dark:text-gray-400 dark:hover:text-gray-200' : 'text-amber-700 bg-amber-50/70 border border-amber-200 hover:bg-amber-100/70 dark:text-amber-300 dark:bg-amber-950/30 dark:border-amber-800/50')"
                    class="px-2.5 py-1 rounded-md transition cursor-pointer flex items-center gap-1.5"
                    title="{{ $sTab['label'] }}{{ $sTab['uploaded'] ? '' : ' (Belum ada file diupload)' }}"
                >
                    <span x-text="({{ $sTab['uploaded'] ? 'true' : 'false' }} || uploadedTabs['{{ $sTab['key'] }}']) ? '📄' : '⚠️'"></span>
                    <span>{{ \Illuminate\Support\Str::limit($sTab['label'], 22) }}</span>
                    @if (! $sTab['uploaded'])
                        <span x-show="!uploadedTabs['{{ $sTab['key'] }}']" style="background-color:#fef3c7;color:#b45309;border:1px solid #fcd34d;" class="rounded px-1 py-0.2 text-[9px] font-bold">Belum Upload</span>
                    @endif
                    <span x-show="tabStatuses['{{ $sTab['key'] }}'] === 'sesuai'" style="color:#059669;" class="font-black">✓</span>
                    <span x-show="tabStatuses['{{ $sTab['key'] }}'] === 'tidak_sesuai'" style="color:#dc2626;" class="font-black">✗</span>
                </button>
            @endforeach
        </div>

        {{-- Tool Buttons: Zoom & Open New Tab --}}
        <div class="flex items-center gap-1">
            <button
                type="button"
                @click="setDocument('semua', 'Semua Dokumen SPJ Lengkap', '{{ $previewBaseUrl }}?tipe=semua', 'iframe')"
                :class="activeTab === 'semua' ? 'bg-white text-primary-700 shadow-xs font-bold dark:bg-gray-700 dark:text-primary-300' : 'text-gray-600 hover:text-gray-900 hover:bg-white/50 dark:text-gray-300'"
                class="mr-1 px-2 py-0.5 rounded border border-gray-200 dark:border-gray-700 text-[11px] font-semibold transition cursor-pointer flex items-center gap-1"
                title="Lihat Gabungan Semua Dokumen SPJ"
            >
                <span>📑</span>
                <span>Semua</span>
            </button>
            <button
                type="button"
                @click="zoomOut()"
                class="px-1.5 py-0.5 rounded text-gray-500 hover:bg-gray-200 dark:text-gray-400 dark:hover:bg-gray-700 font-bold"
                title="Perkecil (-)"
            >
                -
            </button>
            <span class="text-[11px] font-mono text-gray-500 dark:text-gray-400" x-text="zoom + '%'"></span>
            <button
                type="button"
                @click="zoomIn()"
                class="px-1.5 py-0.5 rounded text-gray-500 hover:bg-gray-200 dark:text-gray-400 dark:hover:bg-gray-700 font-bold"
                title="Perbesar (+)"
            >
                +
            </button>
            <button
                type="button"
                @click="zoomReset()"
                class="px-1.5 py-0.5 rounded text-[10px] text-gray-500 hover:bg-gray-200 dark:text-gray-400 dark:hover:bg-gray-700 font-mono"
                title="Reset Zoom 100%"
            >
                100%
            </button>
            <a
                :href="viewMode === 'image' ? activeImageUrl : (viewMode === 'pdf' ? activePdfUrl : previewUrl)"
                target="_blank"
                class="ml-1 p-1 rounded text-gray-600 hover:bg-gray-200 dark:text-gray-300 dark:hover:bg-gray-700"
                title="Buka Dokumen di Tab Baru"
            >
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                </svg>
            </a>
            <button
                type="button"
                @click="printIframe()"
                class="p-1 rounded text-gray-600 hover:bg-gray-200 dark:text-gray-300 dark:hover:bg-gray-700"
                title="Cetak Dokumen Ini"
            >
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 0 1-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0 0 21 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 0 0-1.913-.247M6.34 18H5.25A2.25 2.25 0 0 1 3 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 0 1 1.913-.247m10.5 0a48.536 48.536 0 0 0-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5Zm-3 0h.008v.008H15V10.5Z" />
                </svg>
            </button>
        </div>

        @if ($isVerifikasiMode)
            <div class="w-full flex flex-wrap items-center justify-between gap-2 pt-1.5 mt-1 border-t border-gray-200/80 dark:border-white/10">
                <div class="flex items-center gap-1.5 text-[11px] font-semibold text-gray-600 dark:text-gray-300 truncate">
                    <span>Periksa:</span>
                    <span class="font-bold text-gray-900 dark:text-white truncate" x-text="activeTitle"></span>
                    <span
                        x-show="tabStatuses[activeTab] === 'sesuai'"
                        class="inline-flex items-center rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-700"
                    >✓ Sesuai</span>
                    <span
                        x-show="tabStatuses[activeTab] === 'tidak_sesuai'"
                        class="inline-flex items-center rounded-full bg-rose-100 px-2 py-0.5 text-[10px] font-bold text-rose-700"
                    >✗ Tidak Sesuai</span>
                </div>

                <div class="flex items-center gap-1.5">
                    <button
                        type="button"
                        x-show="activeTab !== 'semua'"
                        @click="markTab('sesuai')"
                        :style="tabStatuses[activeTab] === 'sesuai' ? 'background-color:#059669;color:#ffffff;border:1px solid #047857;' : 'background-color:#ecfdf5;color:#047857;border:1px solid #6ee7b7;'"
                        class="px-2.5 py-1 rounded-md text-xs font-bold transition cursor-pointer flex items-center gap-1"
                    >
                        <span>✓</span>
                        <span>Sesuai</span>
                    </button>
                    <button
                        type="button"
                        x-show="activeTab !== 'semua'"
                        @click="markTab('tidak_sesuai')"
                        :style="tabStatuses[activeTab] === 'tidak_sesuai' ? 'background-color:#dc2626;color:#ffffff;border:1px solid #b91c1c;' : 'background-color:#fef2f2;color:#b91c1c;border:1px solid #fca5a5;'"
                        class="px-2.5 py-1 rounded-md text-xs font-bold transition cursor-pointer flex items-center gap-1"
                    >
                        <span>✗</span>
                        <span>Tidak Sesuai</span>
                    </button>
                    <button
                        type="button"
                        @click="nextTab()"
                        style="background-color:#ffffff;color:#374151;border:1px solid #d1d5db;"
                        class="px-2.5 py-1 rounded-md text-xs font-bold transition cursor-pointer hover:bg-gray-50"
                        title="Lanjut ke dokumen berikutnya"
                    >
                        Berikutnya →
                    </button>
                </div>
            </div>
        @endif
    </div>

    {{-- BARIS 3: CONTAINER PRATINJAU DOKUMEN (IFRAME / GAMBAR / PDF CANVAS) --}}
    <div
        class="w-full rounded-xl border border-gray-300 dark:border-white/10 overflow-hidden shadow-inner"
        style="height: calc(100dvh - 220px); min-height: 420px; background-color: #525659;"
    >
        {{-- VIEW MODE 0: DOKUMEN SYARAT BELUM DIUNGGAH (+ DRAG & DROP LANGSUNG UNTUK PENGUSUL) --}}
        <div x-show="viewMode === 'empty'" class="w-full h-full flex flex-col items-center justify-center p-6 text-center text-gray-200">
            @if ($canDirectUpload)
                <div
                    @dragover.prevent="dragOver = true"
                    @dragleave.prevent="dragOver = false"
                    @drop.prevent="dragOver = false; if ($event.dataTransfer.files[0]) uploadMissingFile($event.dataTransfer.files[0])"
                    :style="dragOver ? 'border-color:#10b981;background-color:rgba(16,185,129,0.12);' : 'border-color:rgba(255,255,255,0.25);background-color:rgba(31,41,55,0.85);'"
                    class="rounded-xl border-2 border-dashed px-6 py-6 max-w-md w-full space-y-3 transition"
                >
                    <div class="text-3xl">📤</div>
                    <div class="text-sm font-bold text-white" x-text="activeTitle"></div>
                    <p class="text-xs text-gray-300">
                        Tarik &amp; lepas berkas ke kotak ini, atau pilih file dari perangkat Anda untuk langsung melengkapi syarat ini.
                    </p>
                    <label
                        style="background-color:#059669;color:#ffffff;"
                        class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-xs font-bold cursor-pointer hover:opacity-90"
                    >
                        <span x-show="!uploadingSyarat">Pilih Berkas (PDF / Gambar)</span>
                        <span x-show="uploadingSyarat">Mengunggah...</span>
                        <input
                            type="file"
                            class="hidden"
                            accept=".pdf,.jpg,.jpeg,.png,.webp"
                            @change="if ($event.target.files[0]) { uploadMissingFile($event.target.files[0]); $event.target.value = ''; }"
                        >
                    </label>
                    <div x-show="uploadError" x-text="uploadError" class="text-xs text-rose-300 font-semibold"></div>
                </div>
            @else
                <div class="rounded-xl bg-gray-800/80 border border-white/10 px-6 py-5 max-w-md space-y-1.5">
                    <div class="text-2xl">⚠️</div>
                    <div class="text-sm font-bold text-white" x-text="activeTitle"></div>
                    <p class="text-xs text-gray-300">Dokumen syarat ini belum diunggah oleh pemohon pada pengajuan SPJ ini.</p>
                </div>
            @endif
        </div>

        {{-- VIEW MODE 1: GAMBAR FOTO / NOTA ASLI --}}
        <div x-show="viewMode === 'image'" class="w-full h-full flex items-center justify-center p-3 bg-gray-950/40 overflow-auto">
            <img
                :src="activeImageUrl"
                :style="'transform: scale(' + (zoom / 100) + '); transform-origin: center center; transition: transform 0.15s ease; max-height: 100%;'"
                class="rounded-lg shadow-md object-contain border border-white/10"
                alt="Pratinjau Berkas Gambar"
            />
        </div>

        {{-- VIEW MODE 2: PDF ASLI (FAKTUR TOKO / DOKUMEN E-KATALOG) DIRENDER OLEH PDF.JS PADA CANVAS (ANTI-DOWNLOAD) --}}
        <div x-show="viewMode === 'pdf'" class="w-full h-full overflow-auto bg-[#525659] p-4 text-center">
            <div x-show="pdfLoading" class="py-16 flex flex-col items-center justify-center text-gray-200">
                <svg class="animate-spin h-8 w-8 text-amber-400 mb-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                <span class="text-xs font-semibold">Memuat dan merender pratinjau dokumen PDF...</span>
            </div>
            <div x-show="pdfError" class="py-12 text-rose-300 text-xs px-4" x-text="pdfError"></div>
            <div
                id="pedoman-pdf-container-{{ $record->id }}"
                class="inline-block transition-transform duration-150"
                :style="'transform: scale(' + (zoom / 100) + '); transform-origin: top center;'"
            ></div>
        </div>

        {{-- VIEW MODE 3: IFRAME HTML DOKUMEN SPJ (SEMUA, PESANAN, KWITANSI, NPD) --}}
        <div x-show="viewMode === 'iframe'" class="w-full h-full overflow-auto bg-[#525659]">
            <iframe
                id="pedoman-preview-frame-{{ $record->id }}"
                src="{{ $previewBaseUrl }}?tipe=semua"
                :src="previewUrl"
                class="w-full h-full border-0 block"
                :style="zoom === 100 ? 'width: 100%; height: 100%; border: none; display: block; background-color: #525659;' : 'transform: scale(' + (zoom / 100) + '); transform-origin: top center; width: ' + (10000 / zoom) + '%; height: ' + (10000 / zoom) + '%; border: none; display: block; background-color: #525659;'"
                title="Pratinjau Dokumen SPJ"
            ></iframe>
        </div>
    </div>
    </div>
</div>
