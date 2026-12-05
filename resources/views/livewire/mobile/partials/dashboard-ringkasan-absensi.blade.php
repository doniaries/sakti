    <!-- 2. RINGKASAN ABSENSI HARI INI (SEMUA PEGAWAI) -->
    @if (
        $user->hasAnyRole([
            'kabid',
            'kepala_bidang',
            'sekretaris',
            'kadis',
            'kepala_dinas',
            'pa',
            'pimpinan',
            'super_admin',
            'admin',
        ]) &&
            empty($infoLiburHariIni) &&
            ! ($hariIni['is_libur'] ?? false) &&
            ! now()->isWeekend() &&
            now()->format('H:i') >= ($hariIni['buka_masuk'] ?? '06:30'))
        @php
            $pegawaiAktifAll = $pegawaiTickerAll;
            $absenHariIniAll = $absenTickerAll;

            $statGroups = [
                'masuk' => [
                    'label' => 'Absen Masuk',
                    'bg' => 'text-white shadow-sm',
                    'gradient' => 'linear-gradient(135deg, #10b981 0%, #059669 100%)',
                    'items' => [],
                ],
                'pulang' => [
                    'label' => 'Absen Pulang',
                    'bg' => 'text-white shadow-sm',
                    'gradient' => 'linear-gradient(135deg, #14b8a6 0%, #0f766e 100%)',
                    'items' => [],
                ],
                'terlambat' => [
                    'label' => 'Terlambat',
                    'bg' => 'text-white shadow-sm',
                    'gradient' => 'linear-gradient(135deg, #f97316 0%, #c2410c 100%)',
                    'items' => [],
                ],
                'belum_absen' => [
                    'label' => 'Belum Absen',
                    'bg' => 'text-white shadow-sm',
                    'gradient' => 'linear-gradient(135deg, #f59e0b 0%, #b45309 100%)',
                    'items' => [],
                ],
                'wfh' => [
                    'label' => 'WFH',
                    'bg' => 'text-white shadow-sm',
                    'gradient' => 'linear-gradient(135deg, #06b6d4 0%, #0e7490 100%)',
                    'items' => [],
                ],
                'cuti' => [
                    'label' => 'Cuti',
                    'bg' => 'text-white shadow-sm',
                    'gradient' => 'linear-gradient(135deg, #8b5cf6 0%, #6d28d9 100%)',
                    'items' => [],
                ],
                'izin' => [
                    'label' => 'Izin',
                    'bg' => 'text-white shadow-sm',
                    'gradient' => 'linear-gradient(135deg, #0ea5e9 0%, #0369a1 100%)',
                    'items' => [],
                ],
                'sakit' => [
                    'label' => 'Sakit',
                    'bg' => 'text-white shadow-sm',
                    'gradient' => 'linear-gradient(135deg, #ec4899 0%, #be185d 100%)',
                    'items' => [],
                ],
                'tanpa_keterangan' => [
                    'label' => 'Tanpa Keterangan',
                    'bg' => 'text-white shadow-sm',
                    'gradient' => 'linear-gradient(135deg, #f43f5e 0%, #be123c 100%)',
                    'items' => [],
                ],
            ];

            foreach ($pegawaiAktifAll as $pgw) {
                if (strtolower((string) ($pgw->status_kerja ?? '')) === 'wfh') {
                    $statGroups['wfh']['items'][] = ['name' => $pgw->name, 'info' => 'WFH'];
                }
                $ab = $absenHariIniAll->get($pgw->id);
                $stVal =
                    $ab?->status instanceof \BackedEnum ? (string) $ab->status->value : (string) ($ab?->status ?? '');
                $jamMasuk = $ab?->jam_masuk ? substr((string) $ab->jam_masuk, 0, 5) : '';
                $jamPulang = $ab?->jam_pulang ? substr((string) $ab->jam_pulang, 0, 5) : '';

                if ($jamMasuk !== '' || in_array($stVal, ['hadir', 'terlambat'], true)) {
                    $statGroups['masuk']['items'][] = [
                        'name' => $pgw->name,
                        'info' => $jamMasuk ?: ucfirst($stVal),
                    ];
                }
                if ($jamPulang !== '') {
                    $statGroups['pulang']['items'][] = ['name' => $pgw->name, 'info' => $jamPulang];
                }
                if ($stVal === 'terlambat') {
                    $statGroups['terlambat']['items'][] = [
                        'name' => $pgw->name,
                        'info' => $jamMasuk ?: 'Terlambat',
                    ];
                }

                if ($stVal === 'cuti') {
                    $statGroups['cuti']['items'][] = ['name' => $pgw->name, 'info' => 'Cuti'];
                } elseif ($stVal === 'sakit') {
                    $statGroups['sakit']['items'][] = ['name' => $pgw->name, 'info' => 'Sakit'];
                } elseif (in_array($stVal, ['izin', 'dinas_luar', 'dl'], true)) {
                    $statGroups['izin']['items'][] = [
                        'name' => $pgw->name,
                        'info' => ucfirst(str_replace('_', ' ', $stVal)),
                    ];
                } elseif (in_array($stVal, ['alpa', 'alpha', 'tidak_hadir'], true)) {
                    $statGroups['tanpa_keterangan']['items'][] = [
                        'name' => $pgw->name,
                        'info' => 'Tanpa Keterangan',
                    ];
                } elseif ($jamMasuk === '' && !in_array($stVal, ['hadir', 'terlambat'], true)) {
                    $statGroups['belum_absen']['items'][] = ['name' => $pgw->name, 'info' => 'Belum absen'];
                }
            }
        @endphp
        <section x-data="{ activeStatKey: null }" class="space-y-2">
            <div class="flex flex-wrap items-center justify-between gap-1 px-0.5">
                <span class="text-xs font-extrabold text-slate-700 dark:text-slate-200">Absensi Hari
                    Ini</span>
                <span class="text-[11px] text-slate-400">Ketuk kartu untuk lihat pegawai</span>
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                @foreach ($statGroups as $key => $grp)
                    <button type="button" @click="activeStatKey = '{{ $key }}'"
                        style="background: {{ $grp['gradient'] }}; border-color: transparent; color: #ffffff;"
                        class="{{ $loop->last ? 'col-span-2' : '' }} rounded-2xl border p-3 text-left shadow-sm active:scale-[0.98] transition cursor-pointer {{ $grp['bg'] }}">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-extrabold">{{ $grp['label'] }}</span>
                            <span class="text-base font-black font-mono">{{ count($grp['items']) }}</span>
                        </div>
                    </button>
                @endforeach
            </div>

            <div x-show="activeStatKey !== null" x-cloak
                class="fixed inset-0 z-[999] flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs"
                @click.self="activeStatKey = null">
                <div
                    class="w-full max-w-md rounded-3xl bg-white dark:bg-zinc-900 p-4 shadow-xl border border-slate-200 dark:border-zinc-800 max-h-[75vh] flex flex-col">
                    <div class="flex items-center justify-between pb-2 border-b border-slate-100 dark:border-zinc-800">
                        <h3 class="text-sm font-extrabold text-slate-800 dark:text-white"
                            x-text="activeStatKey ? ({ masuk: 'Absen Masuk', pulang: 'Absen Pulang', terlambat: 'Terlambat', belum_absen: 'Belum Absen', wfh: 'Pegawai WFH', cuti: 'Cuti', izin: 'Izin', sakit: 'Sakit', tanpa_keterangan: 'Tanpa Keterangan' }[activeStatKey]) : ''">
                        </h3>
                        <button type="button" @click="activeStatKey = null"
                            class="w-7 h-7 rounded-full bg-slate-100 dark:bg-zinc-800 text-slate-600 flex items-center justify-center text-xs cursor-pointer">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                    <div class="overflow-y-auto divide-y divide-slate-100 dark:divide-zinc-800 mt-2">
                        @foreach ($statGroups as $key => $grp)
                            <template x-if="activeStatKey === '{{ $key }}'">
                                <div>
                                    @forelse ($grp['items'] as $row)
                                        <div class="py-2 flex items-center justify-between gap-2 text-xs">
                                            <span
                                                class="font-bold text-slate-800 dark:text-zinc-200">{{ $row['name'] }}</span>
                                            <span
                                                class="font-mono text-[11px] text-slate-500 shrink-0">{{ $row['info'] }}</span>
                                        </div>
                                    @empty
                                        <div class="py-6 text-center text-xs text-slate-400">Tidak ada pegawai.
                                        </div>
                                    @endforelse
                                </div>
                            </template>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>
    @endif
