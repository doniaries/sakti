    <!-- PETA & TITIK KOORDINAT GPS (LANGSUNG DI ATAS TOMBOL ABSEN) -->
    <div class="bg-white rounded-2xl p-3 border border-slate-200/90 shadow-md shadow-slate-900/5 mb-4">
        <div class="flex items-center justify-between gap-2 mb-2">
            <div class="flex items-center space-x-2 min-w-0">
                <div
                    class="w-7 h-7 rounded-lg bg-emerald-500/15 text-emerald-500 flex items-center justify-center text-xs shrink-0">
                    <i class="fa-solid fa-map-location-dot"></i>
                </div>
                <div class="min-w-0">
                    <span class="text-xs md:text-sm font-extrabold text-slate-800 block leading-tight">Peta & Lokasi
                        (GPS)</span>
                    <span class="text-xs md:text-xs font-mono text-slate-500 block truncate"
                        x-text="userCoordsText ? userCoordsText : 'Mencari koordinat...'"></span>
                </div>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <span class="px-2 py-1 border rounded-lg text-xs font-bold flex items-center gap-1.5"
                    :class="gpsStatus === 'ok'
                        ?
                        'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-400/30' :
                        (gpsStatus === 'blocked' ?
                            'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-500/15 dark:text-rose-300 dark:border-rose-400/30' :
                            'bg-zinc-50 text-zinc-600 border-zinc-200 dark:bg-zinc-800 dark:text-zinc-300 dark:border-zinc-700'
                            )">
                    <span class="w-1.5 h-1.5 rounded-full"
                        :class="gpsStatus === 'ok' ? 'bg-emerald-500' : (gpsStatus === 'blocked' ? 'bg-rose-500' :
                            'bg-zinc-400')"></span>
                    <span
                        x-text="gpsStatus === 'ok' ? 'GPS Aktif' : (gpsStatus === 'blocked' ? 'GPS Nonaktif' : 'Mencari...')">GPS</span>
                </span>
            </div>
        </div>

        <!-- Banner Status GPS Browser -->
        <template x-if="gpsStatus === 'blocked'">
            <div
                class="mb-2 p-2.5 rounded-xl bg-rose-500/15 border border-rose-400/40 text-rose-700 dark:text-rose-200 text-[13px] flex items-center justify-between gap-2">
                <div class="flex items-start gap-2">
                    <i class="fa-solid fa-triangle-exclamation text-rose-500 mt-0.5 shrink-0"></i>
                    <span><strong>GPS Browser belum aktif!</strong> Izinkan akses Lokasi pada browser (ikon
                        gembok/setelan di address bar), lalu tekan <strong>Perbarui</strong>.</span>
                </div>
            </div>
        </template>
        <template x-if="gpsStatus === 'ok' && !isWfh && isWithinRadius === false">
            <div
                class="mb-2 px-2.5 py-2 rounded-xl bg-rose-500/10 border border-rose-400/35 text-rose-700 dark:text-rose-300 text-xs font-bold flex items-center justify-between gap-2">
                <span class="flex items-center gap-1.5">
                    <i class="fa-solid fa-location-crosshairs text-rose-500 shrink-0"></i>
                    <span>Di luar radius <span x-text="activeLocationName"></span> (<span x-text="currentDistanceText"></span>) &bull; Mendekatlah ke
                        lokasi absen</span>
                </span>
                <span class="font-mono opacity-80 shrink-0" x-text="gpsAccuracy ? '±' + gpsAccuracy + 'm' : ''"></span>
            </div>
        </template>
        <template x-if="gpsStatus === 'ok' && (isWfh || isWithinRadius !== false)">
            <div
                class="mb-2 px-2.5 py-1.5 rounded-xl bg-emerald-500/10 border border-emerald-400/30 text-emerald-700 dark:text-emerald-300 text-xs font-semibold flex items-center justify-between">
                <span class="flex items-center gap-1.5">
                    <i class="fa-solid fa-circle-check text-emerald-500"></i>
                    <span
                        x-text="isWfh ? 'Mode WFH Aktif • Siap Presensi' : ('Dalam Radius ' + activeLocationName + ' • Siap Presensi')"></span>
                </span>
                <span class="font-mono opacity-85"
                    x-text="gpsAccuracy ? 'Akurasi ±' + gpsAccuracy + ' m' : 'Siap'"></span>
            </div>
        </template>

        <div wire:ignore id="absensi-map"
            class="w-full h-44 rounded-xl overflow-hidden border border-slate-200 dark:border-slate-700/60 bg-slate-900 z-10">
        </div>

        <div class="flex items-center justify-between mt-2 text-xs">
            <span class="text-slate-500 flex items-center gap-1">
                <span class="w-2 h-2 rounded-full bg-emerald-400 inline-block"></span>
                Batas Radius (<span x-text="activeLocationName"></span>): <strong class="text-slate-700" x-text="activeRadius + ' m'">{{ $maxRadius }} m</strong>
            </span>
            <span class="text-slate-400 font-medium">Pin Biru = Posisi Anda</span>
        </div>
    </div>

