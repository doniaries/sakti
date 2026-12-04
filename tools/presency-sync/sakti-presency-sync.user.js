// ==UserScript==
// @name         SAKTI <-> Presency Sijunjung Auto-Sync
// @namespace    https://absensi.sijunjung.go.id/
// @version      1.1.1
// @description  Sinkronisasi dua arah data absensi antara SAKTI dan halaman ambil-absen.asp Presency Kominfo Sijunjung.
// @match        https://absensi.sijunjung.go.id/ambil-absen.asp*
// @match        https://absensi.sijunjung.go.id/rekapitulasi.asp*
// @match        https://absensi.sijunjung.go.id/*
// @grant        none
// ==/UserScript==

(function () {
    'use strict';

    const DELAY_MS = 400;
    let isRunning = false;
    let shouldStop = false;
    let loadedRecords = [];

    const normalizeNip = (val) => String(val || '').replace(/[\s-]+/g, '').trim();
    const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

    function createPanel() {
        if (document.getElementById('sakti-sync-panel')) return;

        const panel = document.createElement('div');
        panel.id = 'sakti-sync-panel';
        panel.style.cssText = [
            'position:fixed',
            'right:16px',
            'bottom:16px',
            'width:360px',
            'z-index:99999',
            'background:#ffffff',
            'border:1px solid #d1d5db',
            'border-radius:10px',
            'box-shadow:0 10px 25px rgba(0,0,0,0.18)',
            'padding:14px',
            'font-family:Poppins,sans-serif',
            'font-size:12px',
            'color:#1f2937',
        ].join(';');

        panel.innerHTML = `
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                <strong style="font-size:13px;color:#4f46e5;">SAKTI ↔ Presency Sync</strong>
                <button type="button" id="sakti-toggle-btn" style="border:none;background:#f3f4f6;border-radius:4px;padding:2px 8px;cursor:pointer;">_</button>
            </div>
            <div id="sakti-panel-body">
                <div style="display:flex;gap:4px;margin-bottom:10px;background:#f3f4f6;padding:3px;border-radius:8px;">
                    <button type="button" id="sakti-tab-import" style="flex:1;border:none;border-radius:6px;padding:6px;font-size:10px;font-weight:700;cursor:pointer;background:#4f46e5;color:#fff;">SAKTI → Presency</button>
                    <button type="button" id="sakti-tab-export" style="flex:1;border:none;border-radius:6px;padding:6px;font-size:10px;font-weight:700;cursor:pointer;background:transparent;color:#4b5563;">Ambil Absen → SAKTI</button>
                    <button type="button" id="sakti-tab-rekap" style="flex:1;border:none;border-radius:6px;padding:6px;font-size:10px;font-weight:700;cursor:pointer;background:transparent;color:#4b5563;">Rekapitulasi → SAKTI</button>
                </div>

                <div style="margin-bottom:8px;">
                    <label style="display:block;font-weight:600;margin-bottom:4px;">Filter 1 NIP (Opsional)</label>
                    <input type="text" id="sakti-filter-nip" placeholder="Contoh: 198204142002121003 (kosong = semua)" style="width:100%;padding:5px 8px;border:1px solid #d1d5db;border-radius:6px;font-size:11px;" />
                </div>

                <div id="sakti-pane-import">
                    <div style="margin-bottom:8px;">
                        <label style="display:block;font-weight:600;margin-bottom:4px;">Pilih File JSON dari SAKTI</label>
                        <input type="file" id="sakti-json-file" accept=".json,application/json" style="width:100%;font-size:11px;" />
                        <div id="sakti-file-info" style="margin-top:4px;color:#6b7280;">Belum ada file dipilih.</div>
                    </div>
                    <div style="margin-bottom:8px;display:flex;flex-direction:column;gap:4px;">
                        <label style="display:flex;align-items:center;gap:6px;cursor:pointer;">
                            <input type="checkbox" id="sakti-dry-run" />
                            <span><b>Mode Simulasi (Dry Run)</b> — tidak menyimpan ke server</span>
                        </label>
                        <label style="display:flex;align-items:center;gap:6px;cursor:pointer;">
                            <input type="checkbox" id="sakti-only-empty" checked />
                            <span>Hanya isi sel yang masih kosong</span>
                        </label>
                    </div>
                    <div style="display:flex;gap:6px;margin-bottom:8px;">
                        <button type="button" id="sakti-start-btn" disabled style="flex:1;background:#4f46e5;color:#fff;border:none;border-radius:6px;padding:7px;font-weight:600;cursor:pointer;opacity:0.6;">Mulai Import ke Presency</button>
                        <button type="button" id="sakti-stop-btn" disabled style="background:#ef4444;color:#fff;border:none;border-radius:6px;padding:7px 12px;font-weight:600;cursor:pointer;opacity:0.6;">Stop</button>
                    </div>
                </div>

                <div id="sakti-pane-export" style="display:none;">
                    <div style="margin-bottom:8px;">
                        <label style="display:block;font-weight:600;margin-bottom:4px;">Mode Export Data</label>
                        <select id="sakti-export-mode" style="width:100%;padding:5px 8px;border:1px solid #d1d5db;border-radius:6px;font-size:11px;margin-bottom:6px;">
                            <option value="month">1 Bulan Penuh (Semua tanggal di tabel)</option>
                            <option value="day">Per Hari (1 tanggal tertentu)</option>
                        </select>
                        <div id="sakti-export-date-wrap" style="display:none;">
                            <input type="date" id="sakti-export-date" style="width:100%;padding:5px 8px;border:1px solid #d1d5db;border-radius:6px;font-size:11px;" />
                        </div>
                    </div>
                    <div style="margin-bottom:8px;">
                        <button type="button" id="sakti-export-btn" style="width:100%;background:#059669;color:#fff;border:none;border-radius:6px;padding:7px;font-weight:600;cursor:pointer;">Export Tabel → JSON (ke SAKTI)</button>
                    </div>
                </div>

                <div id="sakti-pane-rekap" style="display:none;">
                    <div style="margin-bottom:8px;font-size:11px;color:#4b5563;">
                        Khusus halaman <b>rekapitulasi.asp</b> (mengambil Tanggal, Nama, Jam Masuk, Jam Pulang & Keterangan).
                    </div>
                    <div style="margin-bottom:8px;">
                        <button type="button" id="sakti-rekap-btn" style="width:100%;background:#0284c7;color:#fff;border:none;border-radius:6px;padding:7px;font-weight:600;cursor:pointer;">Export Rekapitulasi → JSON (ke SAKTI)</button>
                    </div>
                </div>

                <div id="sakti-log" style="max-height:150px;overflow-y:auto;background:#111827;color:#e5e7eb;padding:8px;border-radius:6px;font-family:monospace;font-size:11px;line-height:1.4;">Siap. Pilih tab SAKTI → Presency (Import) atau Presency → SAKTI (Export).</div>
            </div>
        `;

        document.body.appendChild(panel);

        const bodyEl = document.getElementById('sakti-panel-body');
        document.getElementById('sakti-toggle-btn').addEventListener('click', () => {
            bodyEl.style.display = bodyEl.style.display === 'none' ? 'block' : 'none';
        });

        const tabImport = document.getElementById('sakti-tab-import');
        const tabExport = document.getElementById('sakti-tab-export');
        const tabRekap = document.getElementById('sakti-tab-rekap');
        const paneImport = document.getElementById('sakti-pane-import');
        const paneExport = document.getElementById('sakti-pane-export');
        const paneRekap = document.getElementById('sakti-pane-rekap');

        const activateTab = (activeBtn, activePane, color) => {
            [paneImport, paneExport, paneRekap].forEach((p) => (p.style.display = 'none'));
            [tabImport, tabExport, tabRekap].forEach((b) => {
                b.style.background = 'transparent';
                b.style.color = '#4b5563';
            });
            activePane.style.display = 'block';
            activeBtn.style.background = color;
            activeBtn.style.color = '#fff';
        };

        tabImport.addEventListener('click', () => activateTab(tabImport, paneImport, '#4f46e5'));
        tabExport.addEventListener('click', () => activateTab(tabExport, paneExport, '#059669'));
        tabRekap.addEventListener('click', () => activateTab(tabRekap, paneRekap, '#0284c7'));

        document.getElementById('sakti-rekap-btn').addEventListener('click', exportTableToJson);

        document.getElementById('sakti-export-mode').addEventListener('change', (e) => {
            document.getElementById('sakti-export-date-wrap').style.display = e.target.value === 'day' ? 'block' : 'none';
        });

        document.getElementById('sakti-json-file').addEventListener('change', handleFileSelect);
        document.getElementById('sakti-start-btn').addEventListener('click', startSync);
        document.getElementById('sakti-export-btn').addEventListener('click', exportTableToJson);
        document.getElementById('sakti-stop-btn').addEventListener('click', () => {
            shouldStop = true;
            log('Menghentikan proses setelah item saat ini...');
        });
    }

    function log(msg) {
        const logEl = document.getElementById('sakti-log');
        if (!logEl) return;
        const time = new Date().toLocaleTimeString('id-ID', { hour12: false });
        logEl.innerHTML += `<div>[${time}] ${msg}</div>`;
        logEl.scrollTop = logEl.scrollHeight;
    }

    function mapPresencyStatus(rawText) {
        const t = String(rawText || '').trim().toLowerCase();
        if (!t) return null;
        if (t.includes('dl') || t.includes('dinas')) return 'dinas_luar';
        if (t.includes('telat') || t.includes('terlambat')) return 'terlambat';
        if (t.includes('izin') || t === 'i') return 'izin';
        if (t.includes('sakit') || t === 's') return 'sakit';
        if (t.includes('cuti') || t === 'c') return 'cuti';
        if (t.includes('alpa') || t.includes('alpha') || t === 'a' || t === 'tk') return 'tidak_hadir';
        if (t.includes('hadir') || t === 'h') return 'hadir';
        return 'hadir';
    }

    function exportTableToJson() {
        const filterNip = normalizeNip(document.getElementById('sakti-filter-nip').value);
        const exportMode = document.getElementById('sakti-export-mode').value;
        const filterDate = exportMode === 'day' ? document.getElementById('sakti-export-date').value.trim() : '';

        const records = [];
        const ambilAbsenRows = document.querySelectorAll('table.table tbody tr');

        // Mode 1: Halaman ambil-absen.asp (punya td.modal-ambil-absen)
        if (document.querySelector('td.modal-ambil-absen')) {
            ambilAbsenRows.forEach((tr) => {
                const tds = tr.querySelectorAll('td');
                if (tds.length < 3) return;
                const nip = normalizeNip(tds[1].textContent);
                const nama = tds[2].textContent.trim();
                if (!nip) return;
                if (filterNip && nip !== filterNip) return;

                tr.querySelectorAll('td.modal-ambil-absen').forEach((td) => {
                    const tanggal = td.getAttribute('tanggal');
                    if (filterDate && tanggal !== filterDate) return;
                    const cellText = td.textContent.trim();
                    const status = mapPresencyStatus(cellText);
                    if (!tanggal || !status) return;

                    const times = cellText.match(/\b\d{2}:\d{2}(?::\d{2})?\b/g) || [];
                    const jamMasuk = td.getAttribute('masuk') || td.getAttribute('jam_masuk') || times[0] || null;
                    const jamPulang = td.getAttribute('pulang') || td.getAttribute('jam_pulang') || times[1] || null;

                    records.push({
                        nip,
                        nama,
                        tanggal,
                        status,
                        jam_masuk: jamMasuk,
                        jam_pulang: jamPulang,
                        keterangan: `Presency: ${cellText}`,
                    });
                });
            });
        } else {
            // Mode 2: Halaman Laporan Absensi (kolom: No | Tanggal | Nama | OPD | Set Masuk | Masuk | Set Pulang | Pulang | Keterangan)
            const tables = document.querySelectorAll('table');
            tables.forEach((tbl) => {
                const headers = Array.from(tbl.querySelectorAll('thead th, tr:first-child th, tr:first-child td')).map((th) => th.textContent.replace(/\s+/g, ' ').trim().toLowerCase());
                const idxTanggal = headers.findIndex((h) => h === 'tanggal');
                const idxNama = headers.findIndex((h) => h === 'nama');
                const idxMasuk = headers.findIndex((h) => h === 'masuk');
                const idxPulang = headers.findIndex((h) => h === 'pulang');
                const idxKet = headers.findIndex((h) => h === 'keterangan');

                if (idxTanggal === -1 || idxNama === -1) return;

                tbl.querySelectorAll('tbody tr').forEach((tr) => {
                    const tds = tr.querySelectorAll('th, td');
                    if (tds.length <= Math.max(idxTanggal, idxNama)) return;

                    const rawTgl = tds[idxTanggal].textContent.replace(/\s+/g, '');
                    const tglMatch = rawTgl.match(/\d{4}-\d{2}-\d{2}/);
                    const tanggal = tglMatch ? tglMatch[0] : '';
                    if (!tanggal || (filterDate && tanggal !== filterDate)) return;

                    const nama = tds[idxNama].textContent.trim();
                    const rawMasuk = idxMasuk !== -1 ? tds[idxMasuk].textContent.trim() : '';
                    const rawPulang = idxPulang !== -1 ? tds[idxPulang].textContent.trim() : '';
                    const ketText = idxKet !== -1 ? tds[idxKet].textContent.trim() : '';

                    const mMatch = rawMasuk.match(/\b\d{2}:\d{2}:\d{2}\b/);
                    const pMatch = rawPulang.match(/\b\d{2}:\d{2}:\d{2}\b/);
                    const jamMasuk = mMatch && mMatch[0] !== '00:00:00' ? mMatch[0] : null;
                    const jamPulang = pMatch && pMatch[0] !== '00:00:00' ? pMatch[0] : null;

                    const status = mapPresencyStatus(ketText) || (jamMasuk ? 'hadir' : null);
                    if (!status) return;

                    records.push({
                        nip: '',
                        nama,
                        tanggal,
                        status,
                        jam_masuk: jamMasuk,
                        jam_pulang: jamPulang,
                        keterangan: ketText ? `Presency: ${ketText}` : 'Presency',
                    });
                });
            });
        }

        if (records.length === 0) {
            log('Tidak ada sel absensi terisi yang ditemukan untuk di-export.');
            return;
        }

        const jsonStr = JSON.stringify({ exported_at: new Date().toISOString(), records }, null, 2);
        navigator.clipboard?.writeText(jsonStr).catch(() => {});

        const uniqueDates = new Set(records.map((r) => r.tanggal).filter(Boolean));
        const periodLabel = (exportMode === 'day' && filterDate)
            ? filterDate
            : (uniqueDates.size === 1
                ? Array.from(uniqueDates)[0]
                : (records[0]?.tanggal ? records[0].tanggal.slice(0, 7) : new Date().toISOString().slice(0, 7)));

        const blob = new Blob([jsonStr], { type: 'application/json' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `presency-export-${periodLabel}.json`;
        document.body.appendChild(a);
        a.click();
        a.remove();
        URL.revokeObjectURL(url);

        log(`[EXPORT] ${records.length} record berhasil diunduh (${a.download}) & disalin ke clipboard.`);
    }

    function handleFileSelect(e) {
        const file = e.target.files?.[0];
        if (!file) return;

        const reader = new FileReader();
        reader.onload = () => {
            try {
                const parsed = JSON.parse(String(reader.result || '{}'));
                loadedRecords = Array.isArray(parsed) ? parsed : (parsed.records || []);
                document.getElementById('sakti-file-info').textContent = `${loadedRecords.length} record dimuat (Periode: ${parsed.periode || '-'})`;
                const startBtn = document.getElementById('sakti-start-btn');
                startBtn.disabled = loadedRecords.length === 0;
                startBtn.style.opacity = loadedRecords.length === 0 ? '0.6' : '1';
                log(`File dimuat: ${loadedRecords.length} record.`);
            } catch (err) {
                alert('File JSON tidak valid: ' + err.message);
            }
        };
        reader.readAsText(file);
    }

    function buildCellIndex() {
        const map = new Map();
        const rows = document.querySelectorAll('table.table tbody tr');
        rows.forEach((tr) => {
            const tds = tr.querySelectorAll('td');
            if (tds.length < 3) return;
            const nip = normalizeNip(tds[1].textContent);
            if (!nip) return;

            tr.querySelectorAll('td.modal-ambil-absen').forEach((td) => {
                const tanggal = td.getAttribute('tanggal');
                if (tanggal) {
                    map.set(`${nip}|${tanggal}`, td);
                }
            });
        });
        return map;
    }

    async function postForm(url, paramsObj, expectJson = false) {
        const body = new URLSearchParams();
        Object.entries(paramsObj).forEach(([k, v]) => {
            if (v !== undefined && v !== null) body.append(k, String(v));
        });

        const res = await fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
            body: body.toString(),
        });

        if (!res.ok) throw new Error(`HTTP ${res.status} pada ${url}`);
        return expectJson ? res.json() : res.text();
    }

    async function syncOneCell(td, record, isDryRun) {
        const id = td.getAttribute('id');
        const ktg = td.getAttribute('ktg');
        const tanggal = td.getAttribute('tanggal');
        const bulan = td.getAttribute('bulan');
        const tahun = td.getAttribute('tahun');

        if (isDryRun) {
            log(`[SIMULASI] ${record.nama} (${tanggal}) -> keterangan_id=${record.keterangan_id} (${record.keterangan_label}), masuk=${record.jam_masuk}`);
            return;
        }

        const modalHtml = await postForm('pages/ambilabsen/modal-ambil-absen.php', { id, ktg, tanggal, bulan, tahun }, false);
        const doc = new DOMParser().parseFromString(modalHtml, 'text/html');
        const form = doc.querySelector('form#proses-ambil-absen');
        if (!form) throw new Error('Form #proses-ambil-absen tidak ditemukan di modal');

        const payload = {};
        form.querySelectorAll('input, select').forEach((el) => {
            if (el.name) payload[el.name] = el.value;
        });

        const ketData = await postForm('pages/ambilabsen/hitungketerangan.php', { keterangan: record.keterangan_id }, true);
        payload.keterangan_id = record.keterangan_id;
        payload.potongan_kehadiran = ketData.potongan ?? payload.potongan_kehadiran ?? '0';
        payload.BALANCE = ketData.BALANCE ?? payload.BALANCE ?? '0';
        payload.terdaftar = ketData.keterangan_name ?? payload.terdaftar ?? '';
        payload.CUTI = ketData.CUTI ?? payload.CUTI ?? '0';

        if (ketData.kegiatan) {
            const kegDoc = new DOMParser().parseFromString(ketData.kegiatan, 'text/html');
            const opsiEl = kegDoc.querySelector('[name="opsi_kegiatan_id"]');
            if (opsiEl) {
                if (opsiEl.tagName === 'SELECT') {
                    const opts = Array.from(opsiEl.querySelectorAll('option'));
                    const mengikutiOpt = opts.find(
                        (o) => o.value && /mengikuti/i.test(o.textContent) && !/tidak/i.test(o.textContent)
                    ) || opts.find((o) => o.value && o.value !== '0');
                    if (mengikutiOpt) payload.opsi_kegiatan_id = mengikutiOpt.value;
                } else {
                    payload.opsi_kegiatan_id = opsiEl.value;
                }
            }
            const kegInput = kegDoc.querySelector('[name="kegiatan"]');
            if (kegInput) payload.kegiatan = kegInput.value;
        }

        const jamMasuk = record.keterangan_id === '1' ? (record.jam_masuk || '07:30:00') : '00:00:00';
        payload.masuk = jamMasuk;
        if (record.keterangan_id === '1') {
            const telatData = await postForm('pages/ambilabsen/hitungterlambat.php', {
                tanggal: payload.tanggal || tanggal,
                jammasuk: payload.jammasuk || '07:30:00',
                masuk: jamMasuk,
            }, true);
            payload.potongan_terlambat = telatData.id ?? '0';
        } else {
            payload.potongan_terlambat = '0';
        }

        if (!payload.potongan_apel) payload.potongan_apel = '0';

        const saveRes = await postForm('pages/ambilabsen/proses-ambil-absen.php', payload, true);
        if (String(saveRes.id) === '0') {
            throw new Error(saveRes.komen || 'Gagal disimpan oleh server');
        }

        td.innerHTML = saveRes.keterangan || record.keterangan_label;
        log(`[OK] ${record.nama} (${tanggal}) -> ${saveRes.keterangan || record.keterangan_label}`);
    }

    async function startSync() {
        if (isRunning) return;
        isRunning = true;
        shouldStop = false;

        const filterNip = normalizeNip(document.getElementById('sakti-filter-nip').value);
        const isDryRun = document.getElementById('sakti-dry-run').checked;
        const onlyEmpty = document.getElementById('sakti-only-empty').checked;

        const startBtn = document.getElementById('sakti-start-btn');
        const stopBtn = document.getElementById('sakti-stop-btn');
        startBtn.disabled = true;
        stopBtn.disabled = false;
        stopBtn.style.opacity = '1';

        try {
            const cellIndex = buildCellIndex();
            if (cellIndex.size === 0) {
                log('Tabel absensi belum dimuat! Pilih Tahun & Bulan lalu klik Masuk dulu.');
                return;
            }

            const targets = loadedRecords.filter((rec) => {
                if (filterNip && normalizeNip(rec.nip) !== filterNip) return false;
                return true;
            });

            log(`Memulai (${isDryRun ? 'SIMULASI' : 'LIVE'}) untuk ${targets.length} record...`);
            let processed = 0;
            let skipped = 0;
            let failed = 0;

            for (const rec of targets) {
                if (shouldStop) break;
                const key = `${normalizeNip(rec.nip)}|${rec.tanggal}`;
                const td = cellIndex.get(key);

                if (!td) {
                    skipped++;
                    continue;
                }

                const currentText = td.textContent.trim();
                if (onlyEmpty && currentText !== '') {
                    skipped++;
                    continue;
                }

                try {
                    await syncOneCell(td, rec, isDryRun);
                    processed++;
                } catch (err) {
                    failed++;
                    log(`[GAGAL] ${rec.nama} (${rec.tanggal}): ${err.message}`);
                }

                await sleep(isDryRun ? 30 : DELAY_MS);
            }

            log(`Selesai. Diproses: ${processed}, Dilewati: ${skipped}, Gagal: ${failed}.`);
        } finally {
            isRunning = false;
            startBtn.disabled = false;
            stopBtn.disabled = true;
            stopBtn.style.opacity = '0.6';
        }
    }

    window.addEventListener('load', createPanel);
    if (document.readyState === 'complete') createPanel();
})();
