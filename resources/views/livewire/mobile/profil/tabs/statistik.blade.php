        @if ($activeTab === 'statistik')
            <div class="space-y-4">
                <div
                    class="flex justify-between items-center bg-white p-3.5 rounded-3xl border border-slate-100 shadow-xs">
                    <div>
                        <h3 class="text-xs font-extrabold text-slate-800 tracking-tight uppercase">Rekap Bulan</h3>
                        <p class="text-[13px] text-slate-500">Statistik kehadiran bulanan Anda</p>
                    </div>
                    <!-- Month & Year Navigator -->
                    <div
                        class="flex items-center space-x-1.5 bg-slate-50 px-2.5 py-1.5 rounded-2xl border border-slate-200/80 shadow-xs">
                        <button wire:click="prevMonth"
                            class="w-6 h-6 rounded-lg bg-white hover:bg-sky-50 text-slate-500 hover:text-sky-600 flex items-center justify-center transition-colors active:scale-90"
                            title="Bulan Sebelumnya">
                            <i class="fa-solid fa-chevron-left text-xs"></i>
                        </button>
                        <span class="text-xs font-extrabold text-sky-700 px-1 select-none font-sans">
                            {{ $bulanNama }}
                        </span>
                        <button wire:click="nextMonth"
                            class="w-6 h-6 rounded-lg bg-white hover:bg-sky-50 text-slate-500 hover:text-sky-600 flex items-center justify-center transition-colors active:scale-90"
                            title="Bulan Berikutnya">
                            <i class="fa-solid fa-chevron-right text-xs"></i>
                        </button>
                    </div>
                </div>

                <!-- 8 Stat Cards -->
                <div class="grid grid-cols-4 gap-2">
                    <!-- 1. Hadir -->
                    <a href="{{ route('mobile.riwayat', ['status' => 'hadir', 'bulan' => $bulan, 'tahun' => $tahun]) }}"
                        wire:navigate
                        class="bg-white p-3 rounded-2xl shadow-xs border border-slate-100 text-center flex flex-col items-center hover:bg-slate-50 active:scale-95 transition-all">
                        <div
                            class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-sm mb-1.5 shadow-xs">
                            <i class="fa-solid fa-circle-check"></i>
                        </div>
                        <span class="text-lg font-black text-slate-800">{{ $statistik['hadir'] }}</span>
                        <span class="text-[11px] text-slate-400 font-bold uppercase tracking-wide">Hadir</span>
                    </a>

                    <!-- 2. Terlambat -->
                    <a href="{{ route('mobile.riwayat', ['status' => 'terlambat', 'bulan' => $bulan, 'tahun' => $tahun]) }}"
                        wire:navigate
                        class="bg-white p-3 rounded-2xl shadow-xs border border-slate-100 text-center flex flex-col items-center hover:bg-slate-50 active:scale-95 transition-all">
                        <div
                            class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-sm mb-1.5 shadow-xs">
                            <i class="fa-solid fa-clock"></i>
                        </div>
                        <span class="text-lg font-black text-slate-800">{{ $statistik['terlambat'] }}</span>
                        <span class="text-[11px] text-slate-400 font-bold uppercase tracking-wide">Terlambat</span>
                    </a>

                    <!-- 3. Dinas Luar -->
                    <a href="{{ route('mobile.riwayat', ['status' => 'dinas_luar', 'bulan' => $bulan, 'tahun' => $tahun]) }}"
                        wire:navigate
                        class="bg-white p-3 rounded-2xl shadow-xs border border-slate-100 text-center flex flex-col items-center hover:bg-slate-50 active:scale-95 transition-all">
                        <div
                            class="w-8 h-8 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center text-sm mb-1.5 shadow-xs">
                            <i class="fa-solid fa-briefcase"></i>
                        </div>
                        <span class="text-lg font-black text-slate-800">{{ $statistik['dinas_luar'] }}</span>
                        <span class="text-[11px] text-slate-400 font-bold uppercase tracking-wide">Dinas Luar</span>
                    </a>

                    <!-- 4. Pulang Cepat -->
                    <a href="{{ route('mobile.riwayat', ['status' => 'pulang_cepat', 'bulan' => $bulan, 'tahun' => $tahun]) }}"
                        wire:navigate
                        class="bg-white p-3 rounded-2xl shadow-xs border border-slate-100 text-center flex flex-col items-center hover:bg-slate-50 active:scale-95 transition-all">
                        <div
                            class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-sm mb-1.5 shadow-xs">
                            <i class="fa-solid fa-person-walking-dashed-line-arrow-right"></i>
                        </div>
                        <span class="text-lg font-black text-slate-800">{{ $statistik['pulang_cepat'] }}</span>
                        <span class="text-[11px] text-slate-400 font-bold uppercase tracking-wide">Plg Cepat</span>
                    </a>

                    <!-- 5. Izin -->
                    <a href="{{ route('mobile.riwayat', ['status' => 'izin', 'bulan' => $bulan, 'tahun' => $tahun]) }}"
                        wire:navigate
                        class="bg-white p-3 rounded-2xl shadow-xs border border-slate-100 text-center flex flex-col items-center hover:bg-slate-50 active:scale-95 transition-all">
                        <div
                            class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-sm mb-1.5 shadow-xs">
                            <i class="fa-solid fa-calendar-check"></i>
                        </div>
                        <span class="text-lg font-black text-slate-800">{{ $statistik['izin'] }}</span>
                        <span class="text-[11px] text-slate-400 font-bold uppercase tracking-wide">Izin</span>
                    </a>

                    <!-- 6. Sakit -->
                    <a href="{{ route('mobile.riwayat', ['status' => 'sakit', 'bulan' => $bulan, 'tahun' => $tahun]) }}"
                        wire:navigate
                        class="bg-white p-3 rounded-2xl shadow-xs border border-slate-100 text-center flex flex-col items-center hover:bg-slate-50 active:scale-95 transition-all">
                        <div
                            class="w-8 h-8 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-sm mb-1.5 shadow-xs">
                            <i class="fa-solid fa-notes-medical"></i>
                        </div>
                        <span class="text-lg font-black text-slate-800">{{ $statistik['sakit'] }}</span>
                        <span class="text-[11px] text-slate-400 font-bold uppercase tracking-wide">Sakit</span>
                    </a>

                    <!-- 7. Tanpa Keterangan / Alpa -->
                    <a href="{{ route('mobile.riwayat', ['status' => 'tidak_hadir', 'bulan' => $bulan, 'tahun' => $tahun]) }}"
                        wire:navigate
                        class="bg-white p-3 rounded-2xl shadow-xs border border-slate-100 text-center flex flex-col items-center hover:bg-slate-50 active:scale-95 transition-all">
                        <div
                            class="w-8 h-8 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center text-sm mb-1.5 shadow-xs">
                            <i class="fa-solid fa-user-xmark"></i>
                        </div>
                        <span class="text-lg font-black text-rose-600">{{ $statistik['tanpa_keterangan'] }}</span>
                        <span class="text-[11px] text-rose-500 font-bold uppercase tracking-wide">Alpa</span>
                    </a>

                    <!-- 8. LHK Dibuat -->
                    @if (\App\Models\PengaturanAplikasi::isModuleEnabled('lhk'))
                        <a href="{{ route('mobile.lhk.index') }}" wire:navigate
                            class="bg-white p-3 rounded-2xl shadow-xs border border-slate-100 text-center flex flex-col items-center hover:bg-slate-50 active:scale-95 transition-all">
                            <div
                                class="w-8 h-8 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center text-sm mb-1.5 shadow-xs">
                                <i class="fa-solid fa-file-signature"></i>
                            </div>
                            <span class="text-lg font-black text-teal-700">{{ $statistik['lhk_dibuat'] }}</span>
                            <span class="text-[11px] text-teal-600 font-bold uppercase tracking-wide">LHK</span>
                        </a>
                    @endif
                </div>

                <!-- Cetak PDF Rekap Pintas -->
                <div
                    class="bg-gradient-to-r from-sky-50 to-teal-50/60 p-4 rounded-3xl border border-sky-100 flex items-center justify-between shadow-xs">
                    <div class="flex items-center space-x-3">
                        <div
                            class="w-10 h-10 rounded-2xl bg-sky-600 text-white flex items-center justify-center text-base shadow-xs">
                            <i class="fa-solid fa-file-pdf"></i>
                        </div>
                        <div>
                            <h4 class="text-xs font-bold text-slate-800">Cetak Rekap Presensi</h4>
                            <p class="text-xs text-slate-500">Unduh PDF riwayat bulan {{ $bulanNama }}</p>
                        </div>
                    </div>
                    <a href="{{ route('mobile.riwayat.cetak-pdf', ['bulan' => $bulan, 'tahun' => $tahun]) }}"
                        target="_blank"
                        class="px-3.5 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold text-xs shadow-xs active:scale-95 transition-all flex items-center space-x-1.5">
                        <i class="fa-solid fa-download text-[13px]"></i>
                        <span>Unduh PDF</span>
                    </a>
                </div>
            </div>
        @endif

        <!-- TAB 1: DATA UTAMA -->
