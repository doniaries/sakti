@php
    $moduleItems = [
        'lhk' => ['label' => 'LHK', 'desc' => 'Laporan Harian Kerja pegawai'],
        'izin' => ['label' => 'Izin & Cuti', 'desc' => 'Pengajuan & riwayat Izin, Sakit, Cuti'],
        'wfh' => ['label' => 'WFH', 'desc' => 'Menu presensi & pengajuan Work From Home'],
        'surat_tugas' => ['label' => 'Surat Tugas', 'desc' => 'Pembuatan & persetujuan Surat Tugas'],
        'spj' => ['label' => 'Keuangan & SPJ', 'desc' => 'Modul pengajuan & verifikasi SPJ'],
    ];
@endphp

<div class="p-4 pb-28 text-slate-800 dark:text-slate-100">
    <div class="flex items-center gap-3 mb-5">
        <a href="{{ route('mobile.profil') }}" wire:navigate
            class="w-9 h-9 rounded-xl bg-white dark:bg-white/10 border border-slate-200 dark:border-white/15 flex items-center justify-center text-slate-600 dark:text-slate-200">
            <i class="fa-solid fa-arrow-left text-xs"></i>
        </a>
        <div>
            <h1 class="text-base font-extrabold text-slate-900 dark:text-white leading-tight">Pengaturan Modul Sistem</h1>
            <p class="text-[13px] text-slate-500 dark:text-slate-400">Khusus Super Admin • Web, Mobile & Android</p>
        </div>
    </div>

    <div class="bg-white dark:bg-[#132338] rounded-3xl p-5 shadow-xs border border-slate-200/80 dark:border-slate-700/70 space-y-3">
        @foreach ($moduleItems as $modKey => $modMeta)
            @php $enabled = (bool) ($modulAktif[$modKey] ?? false); @endphp
            <div wire:key="mod-{{ $modKey }}" class="flex items-center justify-between gap-3 py-3 border-b border-slate-100 dark:border-slate-700/60 last:border-b-0">
                <div class="min-w-0">
                    <p class="text-xs font-bold text-slate-800 dark:text-white">{{ $modMeta['label'] }}</p>
                    <p class="text-[13px] text-slate-400 leading-snug mt-0.5">{{ $modMeta['desc'] }}</p>
                </div>
                <button type="button" wire:click="toggleModul('{{ $modKey }}')"
                    class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out {{ $enabled ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600' }}"
                    role="switch" aria-checked="{{ $enabled ? 'true' : 'false' }}">
                    <span class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow-sm ring-0 transition duration-200 ease-in-out {{ $enabled ? 'translate-x-5' : 'translate-x-0' }}"></span>
                </button>
            </div>
        @endforeach
    </div>

    <div x-data="{
            hidden: JSON.parse(localStorage.getItem('sakti_hidden_modules') || '[]'),
            extraMods: [
                { key: 'presensi', label: 'Presensi', desc: 'Absensi masuk & pulang harian' },
                { key: 'riwayat', label: 'Riwayat', desc: 'Riwayat kehadiran pegawai' },
                { key: 'bank_aktivitas', label: 'Bank Aktivitas', desc: 'Daftar bank aktivitas harian' },
                { key: 'reputasi', label: 'Reputasi', desc: 'Poin & peringkat reputasi pegawai' },
                { key: 'agenda', label: 'Agenda', desc: 'Jadwal kegiatan & disposisi pimpinan' },
                { key: 'hari_libur', label: 'Hari Libur', desc: 'Kalender hari libur nasional & cuti bersama' },
                { key: 'pegawai', label: 'Pegawai', desc: 'Direktori & data kepegawaian' },
                { key: 'persetujuan', label: 'Persetujuan', desc: 'Verifikasi & persetujuan atasan' }
            ],
            isOn(k) { return !this.hidden.includes(k); },
            toggle(k) {
                if (this.isOn(k)) {
                    this.hidden = [...this.hidden, k];
                } else {
                    this.hidden = this.hidden.filter(x => x !== k);
                }
                localStorage.setItem('sakti_hidden_modules', JSON.stringify(this.hidden));
            }
        }"
        class="mt-4 bg-white dark:bg-[#132338] rounded-3xl p-5 shadow-xs border border-slate-200/80 dark:border-slate-700/70 space-y-1">
        <div class="pb-2">
            <h2 class="text-xs font-extrabold text-slate-800 dark:text-white">Modul Menu Lainnya</h2>
            <p class="text-[11px] text-slate-400">Aktif/nonaktifkan tampilan menu satu per satu</p>
        </div>
        <template x-for="mod in extraMods" :key="mod.key">
            <div class="flex items-center justify-between gap-3 py-3 border-b border-slate-100 dark:border-slate-700/60 last:border-b-0">
                <div class="min-w-0">
                    <p class="text-xs font-bold text-slate-800 dark:text-white" x-text="mod.label"></p>
                    <p class="text-[13px] text-slate-400 leading-snug mt-0.5" x-text="mod.desc"></p>
                </div>
                <button type="button" @click="toggle(mod.key)"
                    :class="isOn(mod.key) ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-zinc-600'"
                    class="relative inline-flex h-6 w-11 shrink-0 rounded-full transition-colors cursor-pointer">
                    <span :class="isOn(mod.key) ? 'translate-x-5' : 'translate-x-0.5'"
                        class="inline-block h-5 w-5 translate-y-0.5 transform rounded-full bg-white shadow transition-transform"></span>
                </button>
            </div>
        </template>
    </div>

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
            resetOrder() {
                localStorage.removeItem('sakti_dashboard_order');
                this.items = [
                    'Presensi', 'Isi LHK', 'Izin & Cuti', 'Riwayat',
                    'Hari Libur', 'Bank Aktivitas', 'Reputasi', 'Agenda',
                    'Pegawai', 'Persetujuan', 'Surat Tugas'
                ];
            }
        }"
        class="mt-4 bg-white dark:bg-[#132338] rounded-3xl p-5 shadow-xs border border-slate-200/80 dark:border-slate-700/70 space-y-3">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-xs font-extrabold text-slate-800 dark:text-white">Urutan Ikon Dashboard</h2>
                <p class="text-[11px] text-slate-400">Geser posisi ikon menu di Beranda</p>
            </div>
            <button type="button" @click="resetOrder()" class="text-[11px] font-bold text-sky-600 hover:underline cursor-pointer">Reset</button>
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
</div>
