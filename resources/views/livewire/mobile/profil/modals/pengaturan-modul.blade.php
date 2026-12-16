<div x-data="{ open: false }" @open-modul-modal.window="open = true" x-show="open" x-cloak @click.self="open = false"
    class="fixed inset-0 z-[100] flex items-end sm:items-center justify-center bg-slate-950/60 backdrop-blur-xs p-0 sm:p-4">
    <div class="w-full max-w-lg max-h-[88dvh] overflow-y-auto bg-white dark:bg-zinc-900 rounded-t-[28px] sm:rounded-3xl p-5 shadow-2xl space-y-4">
        <div class="flex items-center justify-between pb-2 border-b border-slate-100 dark:border-zinc-800">
            <div class="flex items-center gap-2.5">
                <button type="button" @click.stop="open = false; $dispatch('open-pengaturan-menu')" title="Kembali ke Menu Pengaturan"
                    class="w-8 h-8 rounded-full bg-slate-100 dark:bg-zinc-800 hover:bg-slate-200 text-slate-600 dark:text-zinc-300 flex items-center justify-center text-xs cursor-pointer">
                    <i class="fa-solid fa-arrow-left"></i>
                </button>
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Pengaturan Modul &amp; Card</h3>
                    <p class="text-[11px] text-slate-500">Aktifkan atau nonaktifkan setiap fitur &amp; card secara terpisah</p>
                </div>
            </div>
            <button type="button" @click="open = false" class="w-8 h-8 rounded-full bg-slate-100 dark:bg-zinc-800 text-slate-500 flex items-center justify-center text-xs cursor-pointer">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        @if (auth()->user()?->hasAnyRole(['super_admin', 'superadmin']))
            @php
                $fiturGroups = [
                    'Absensi & Kehadiran' => [
                        'presensi' => ['Presensi', 'fa-fingerprint text-emerald-600'],
                        'riwayat' => ['Riwayat Absensi', 'fa-clock-rotate-left text-violet-600'],
                        'statistik' => ['Statistik Absensi', 'fa-chart-column text-teal-600'],
                        'wfh' => ['WFH (Work From Home)', 'fa-house-laptop text-sky-700'],
                        'hari_libur' => ['Hari Libur', 'fa-calendar-xmark text-rose-600'],
                    ],
                    'Kinerja & Pembinaan ASN' => [
                        'lhk' => ['Isi LHK', 'fa-file-lines text-sky-600'],
                        'bank_aktivitas' => ['Bank Aktivitas', 'fa-box-archive text-indigo-600'],
                        'reputasi' => ['Reputasi', 'fa-award text-amber-500'],
                        'pembinaan_disiplin' => [
                            'BerAKHLAK & Pembinaan ASN',
                            'fa-scale-balanced text-rose-600',
                            [
                                'berakhlak_tab_materi' => ['Materi', 'fa-book-open text-sky-600'],
                                'berakhlak_tab_kegiatan' => ['Kegiatan', 'fa-calendar-days text-emerald-600'],
                                'berakhlak_tab_konsultasi' => ['Konsultasi', 'fa-comments text-amber-600'],
                                'berakhlak_tab_pelanggaran' => ['Pelanggaran', 'fa-triangle-exclamation text-rose-600'],
                            ],
                        ],
                    ],
                    'Kepegawaian, Administrasi & Keuangan' => [
                        'izin' => [
                            'Izin & Cuti',
                            'fa-envelope-open-text text-amber-600',
                            [
                                'izin_tab_saya' => ['Pengajuan Saya', 'fa-user text-sky-600'],
                                'izin_tab_verifikasi' => ['Verifikasi Bawahan', 'fa-clipboard-check text-amber-600'],
                                'izin_tab_daftar' => ['Daftar Izin', 'fa-users text-emerald-600'],
                            ],
                        ],
                        'persetujuan' => ['Persetujuan', 'fa-check-double text-emerald-700'],
                        'agenda' => ['Agenda Kegiatan', 'fa-calendar-check text-cyan-600'],
                        'pegawai' => ['Data Pegawai', 'fa-users text-teal-700'],
                        'surat_tugas' => ['Surat Tugas', 'fa-file-signature text-indigo-700'],
                        'spj' => ['Keuangan & SPJ', 'fa-wallet text-rose-700'],
                    ],
                ];

                $cardItems = [
                    'card_tombol_absen' => ['Card Tombol Absen Masuk / Pulang', 'fa-hand-pointer text-emerald-600'],
                    'card_ringkasan_absensi' => ['Card Ringkasan Absensi Hari Ini', 'fa-chart-pie text-sky-600'],
                    'card_status_presensi' => ['Card Status Presensi & Pengingat Pulang', 'fa-bell text-amber-600'],
                    'card_riwayat_absen' => ['Card Riwayat Absen Dashboard', 'fa-list-check text-violet-600'],
                ];
            @endphp

            <div class="space-y-4">
                @foreach ($fiturGroups as $groupTitle => $items)
                    <div class="rounded-2xl border border-slate-200/80 dark:border-zinc-800 bg-slate-50/60 dark:bg-zinc-950/40 p-2.5 space-y-1.5">
                        <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400 px-1">{{ $groupTitle }}</div>
                        <div class="space-y-1.5">
                            @foreach ($items as $key => $meta)
                                @php
                                    $label = $meta[0];
                                    $icon = $meta[1];
                                    $children = $meta[2] ?? [];
                                    $aktif = (bool) ($modulAktif[$key] ?? true);
                                @endphp
                                <div class="rounded-xl bg-white dark:bg-zinc-800/70 border border-slate-100 dark:border-zinc-700/70 overflow-hidden">
                                    <div class="flex items-center justify-between px-3 py-2.5">
                                        <span class="text-xs font-bold text-slate-800 dark:text-zinc-200 flex items-center gap-2">
                                            <i class="fa-solid {{ $icon }} w-4 text-center"></i>
                                            {{ $label }}
                                        </span>
                                        <button type="button" wire:click="toggleModul('{{ $key }}')" wire:loading.attr="disabled"
                                            class="relative inline-flex h-5 w-9 shrink-0 rounded-full transition-colors cursor-pointer {{ $aktif ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-zinc-600' }}"
                                            aria-label="Toggle {{ $label }}">
                                            <span class="inline-block h-4 w-4 translate-y-0.5 transform rounded-full bg-white shadow transition-transform {{ $aktif ? 'translate-x-4' : 'translate-x-0.5' }}"></span>
                                        </button>
                                    </div>
                                    @if(!empty($children) && $aktif)
                                        <div class="ml-5 mr-2.5 mb-2 pl-3 border-l-2 border-slate-200 dark:border-zinc-700 space-y-1">
                                            @foreach ($children as $subKey => [$subLabel, $subIcon])
                                                @php $subAktif = (bool) ($modulAktif[$subKey] ?? true); @endphp
                                                <div class="flex items-center justify-between px-2.5 py-1.5 rounded-lg bg-slate-50/80 dark:bg-zinc-900/60">
                                                    <span class="text-[11px] font-semibold text-slate-700 dark:text-zinc-300 flex items-center gap-2">
                                                        <i class="fa-solid {{ $subIcon }} w-3.5 text-center"></i>
                                                        {{ $subLabel }}
                                                    </span>
                                                    <button type="button" wire:click="toggleModul('{{ $subKey }}')" wire:loading.attr="disabled"
                                                        class="relative inline-flex h-4 w-8 shrink-0 rounded-full transition-colors cursor-pointer {{ $subAktif ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-zinc-600' }}"
                                                        aria-label="Toggle {{ $subLabel }}">
                                                        <span class="inline-block h-3 w-3 translate-y-0.5 transform rounded-full bg-white shadow transition-transform {{ $subAktif ? 'translate-x-4' : 'translate-x-0.5' }}"></span>
                                                    </button>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach

                <div class="space-y-1.5">
                    <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400 px-1">Card Dashboard</div>
                    <div class="space-y-1.5">
                        @foreach ($cardItems as $key => [$label, $icon])
                            @php $aktif = (bool) ($modulAktif[$key] ?? true); @endphp
                            <div class="flex items-center justify-between px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/70 border border-slate-100 dark:border-zinc-700/70">
                                <span class="text-xs font-bold text-slate-800 dark:text-zinc-200 flex items-center gap-2">
                                    <i class="fa-solid {{ $icon }} w-4 text-center"></i>
                                    {{ $label }}
                                </span>
                                <button type="button" wire:click="toggleModul('{{ $key }}')" wire:loading.attr="disabled"
                                    class="relative inline-flex h-5 w-9 shrink-0 rounded-full transition-colors cursor-pointer {{ $aktif ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-zinc-600' }}"
                                    aria-label="Toggle {{ $label }}">
                                    <span class="inline-block h-4 w-4 translate-y-0.5 transform rounded-full bg-white shadow transition-transform {{ $aktif ? 'translate-x-4' : 'translate-x-0.5' }}"></span>
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @else
            <div class="rounded-2xl bg-amber-50 text-amber-800 p-4 text-xs font-semibold">
                Pengaturan Modul &amp; Card hanya dapat diubah oleh Super Admin.
            </div>
        @endif
    </div>
</div>
