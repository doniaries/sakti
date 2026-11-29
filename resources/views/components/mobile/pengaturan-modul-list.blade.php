<div x-data="{
        items: JSON.parse(localStorage.getItem('sakti_dashboard_order') || 'null') || [
            'Presensi', 'Isi LHK', 'Izin & Cuti', 'Riwayat',
            'Hari Libur', 'Bank Aktivitas', 'Reputasi', 'Agenda',
            'Pegawai', 'Persetujuan', 'Surat Tugas'
        ],
        hidden: JSON.parse(localStorage.getItem('sakti_hidden_modules') || '[]'),
        keyMap: {
            'Presensi': 'presensi',
            'Isi LHK': 'lhk',
            'Izin & Cuti': 'izin',
            'Riwayat': 'riwayat',
            'Hari Libur': 'hari_libur',
            'Bank Aktivitas': 'bank_aktivitas',
            'Reputasi': 'reputasi',
            'Agenda': 'agenda',
            'Pegawai': 'pegawai',
            'Persetujuan': 'persetujuan',
            'Surat Tugas': 'surat_tugas'
        },
        isVisible(name) {
            const k = this.keyMap[name] || name.toLowerCase();
            return !this.hidden.includes(k);
        },
        toggleVisible(name) {
            const k = this.keyMap[name] || name.toLowerCase();
            if (this.isVisible(name)) {
                this.hidden = [...this.hidden, k];
            } else {
                this.hidden = this.hidden.filter(x => x !== k);
            }
            localStorage.setItem('sakti_hidden_modules', JSON.stringify(this.hidden));
        },
        move(idx, dir) {
            const target = idx + dir;
            if (target < 0 || target >= this.items.length) return;
            const arr = [...this.items];
            [arr[idx], arr[target]] = [arr[target], arr[idx]];
            this.items = arr;
            localStorage.setItem('sakti_dashboard_order', JSON.stringify(arr));
        },
        saved: false,
        saveOrder() {
            localStorage.setItem('sakti_dashboard_order', JSON.stringify(this.items));
            localStorage.setItem('sakti_hidden_modules', JSON.stringify(this.hidden));
            this.saved = true;
            setTimeout(() => { this.saved = false; }, 2000);
        },
        resetOrder() {
            localStorage.removeItem('sakti_dashboard_order');
            this.items = [
                'Presensi', 'Isi LHK', 'Izin & Cuti', 'Riwayat',
                'Hari Libur', 'Bank Aktivitas', 'Reputasi', 'Agenda',
                'Pegawai', 'Persetujuan', 'Surat Tugas'
            ];
        }
    }"
    class="space-y-3">
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-xs font-extrabold text-slate-800 dark:text-white">Urutan Ikon Dashboard</h2>
            <p class="text-[11px] text-slate-400">Geser posisi &amp; aktif/nonaktifkan ikon menu di Beranda</p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" @click="saveOrder()"
                class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-[11px] font-bold cursor-pointer">
                <span x-text="saved ? 'Tersimpan!' : 'Simpan'"></span>
            </button>
            <button type="button" @click="resetOrder()" class="text-[11px] font-bold text-sky-600 hover:underline cursor-pointer">Reset</button>
        </div>
    </div>
    <div class="space-y-1.5">
        <template x-for="(name, idx) in items" :key="name">
            <div class="flex items-center justify-between px-3 py-2 rounded-xl bg-slate-50 dark:bg-zinc-800/60 border border-slate-100 dark:border-zinc-700">
                <span class="text-xs font-bold transition-opacity"
                    :class="isVisible(name) ? 'text-slate-700 dark:text-zinc-200' : 'text-slate-400 dark:text-zinc-500 line-through'"
                    x-text="(idx + 1) + '. ' + name"></span>
                <div class="flex items-center gap-1.5">
                    <button type="button" @click="toggleVisible(name)"
                        :class="isVisible(name) ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-zinc-600'"
                        class="relative inline-flex h-5 w-9 shrink-0 rounded-full transition-colors cursor-pointer mr-1"
                        :aria-label="'Toggle ' + name">
                        <span :class="isVisible(name) ? 'translate-x-4' : 'translate-x-0.5'"
                            class="inline-block h-4 w-4 translate-y-0.5 transform rounded-full bg-white shadow transition-transform"></span>
                    </button>
                    <button type="button" @click="move(idx, -1)" :disabled="idx === 0"
                        class="w-7 h-7 rounded-lg bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 text-slate-600 disabled:opacity-30 flex items-center justify-center text-xs cursor-pointer">
                        <i class="fa-solid fa-arrow-up"></i>
                    </button>
                    <button type="button" @click="move(idx, 1)" :disabled="idx === items.length - 1"
                        class="w-7 h-7 rounded-lg bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 text-slate-600 disabled:opacity-30 flex items-center justify-center text-xs cursor-pointer">
                        <i class="fa-solid fa-arrow-down"></i>
                    </button>
                </div>
            </div>
        </template>
    </div>
</div>
