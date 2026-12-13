<script>
    (() => {
        if (window.__saktiTableColResizerInit) return;
        window.__saktiTableColResizerInit = true;

        const storageKey = () => 'sakti_col_widths:' + window.location.pathname;

        const loadWidths = () => {
            try {
                return JSON.parse(localStorage.getItem(storageKey()) || '{}') || {};
            } catch {
                return {};
            }
        };

        const saveWidths = (widths) => {
            try {
                localStorage.setItem(storageKey(), JSON.stringify(widths));
            } catch {}
        };

        const colKey = (th, idx) => {
            const text = (th.innerText || '').trim().replace(/\s+/g, '_').slice(0, 40);
            return text ? `${idx}:${text}` : `col_${idx}`;
        };

        const applyWidth = (table, idx, widthPx) => {
            const th = table.querySelectorAll('thead th')[idx];
            if (!th) return;
            const w = Math.max(60, Math.round(widthPx)) + 'px';
            th.style.width = w;
            th.style.minWidth = w;
            th.style.maxWidth = w;
            table.querySelectorAll('tbody tr').forEach((tr) => {
                const td = tr.children[idx];
                if (td) {
                    td.style.width = w;
                    td.style.minWidth = w;
                    td.style.maxWidth = w;
                }
            });
        };

        const initTables = () => {
            const saved = loadWidths();
            document.querySelectorAll('table.fi-ta-table').forEach((table) => {
                const headers = Array.from(table.querySelectorAll('thead th'));
                headers.forEach((th, idx) => {
                    if (th.classList.contains('fi-ta-selection-cell') || th.classList.contains('fi-ta-actions-header-cell')) {
                        return;
                    }

                    const key = colKey(th, idx);
                    if (saved[key]) {
                        applyWidth(table, idx, saved[key]);
                    }

                    if (th.dataset.resizerBound === '1') return;
                    th.dataset.resizerBound = '1';
                    if (getComputedStyle(th).position === 'static') {
                        th.style.position = 'relative';
                    }

                    const handle = document.createElement('span');
                    handle.className = 'sakti-col-resizer';
                    handle.title = 'Tarik untuk atur lebar kolom (klik 2x untuk reset)';
                    th.appendChild(handle);

                    handle.addEventListener('click', (e) => e.stopPropagation());

                    handle.addEventListener('dblclick', (e) => {
                        e.preventDefault();
                        e.stopPropagation();
                        th.style.width = '';
                        th.style.minWidth = '';
                        th.style.maxWidth = '';
                        table.querySelectorAll('tbody tr').forEach((tr) => {
                            const td = tr.children[idx];
                            if (td) {
                                td.style.width = '';
                                td.style.minWidth = '';
                                td.style.maxWidth = '';
                            }
                        });
                        const cur = loadWidths();
                        delete cur[key];
                        saveWidths(cur);
                    });

                    handle.addEventListener('mousedown', (e) => {
                        e.preventDefault();
                        e.stopPropagation();
                        const startX = e.pageX;
                        const startW = th.getBoundingClientRect().width;
                        handle.classList.add('is-resizing');

                        const onMove = (moveEvt) => {
                            const newW = Math.max(60, startW + (moveEvt.pageX - startX));
                            applyWidth(table, idx, newW);
                        };

                        const onUp = (upEvt) => {
                            handle.classList.remove('is-resizing');
                            document.removeEventListener('mousemove', onMove);
                            document.removeEventListener('mouseup', onUp);
                            const finalW = Math.max(60, startW + (upEvt.pageX - startX));
                            const cur = loadWidths();
                            cur[key] = Math.round(finalW);
                            saveWidths(cur);
                        };

                        document.addEventListener('mousemove', onMove);
                        document.addEventListener('mouseup', onUp);
                    });
                });
            });
        };

        document.addEventListener('DOMContentLoaded', initTables);
        document.addEventListener('livewire:navigated', () => setTimeout(initTables, 50));
        if (window.Livewire) {
            window.Livewire.hook('morph.updated', () => setTimeout(initTables, 50));
        } else {
            document.addEventListener('livewire:init', () => {
                window.Livewire.hook('morph.updated', () => setTimeout(initTables, 50));
            });
        }
    })();
</script>
