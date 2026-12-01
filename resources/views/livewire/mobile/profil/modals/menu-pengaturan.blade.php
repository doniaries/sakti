                        <div x-show="pengaturanOpen" @open-pengaturan-menu.window="pengaturanOpen = true" x-cloak x-transition:enter="transition ease-out duration-200"
                            x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                            x-transition:leave="transition ease-in duration-150"
                            x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                            class="fixed inset-0 z-[80] flex items-end sm:items-center justify-center bg-slate-950/60 backdrop-blur-xs">
                            <div @click.outside="pengaturanOpen = false" x-show="pengaturanOpen"
                                x-transition:enter="transition ease-out duration-200"
                                x-transition:enter-start="translate-y-full sm:translate-y-4 sm:scale-95 opacity-0"
                                x-transition:enter-end="translate-y-0 sm:scale-100 opacity-100"
                                x-transition:leave="transition ease-in duration-150"
                                x-transition:leave-start="translate-y-0 sm:scale-100 opacity-100"
                                x-transition:leave-end="translate-y-full sm:translate-y-4 sm:scale-95 opacity-0"
                                class="w-full max-w-md bg-white rounded-t-[28px] sm:rounded-3xl p-5 shadow-2xl space-y-2">
                                <div class="flex items-center justify-between mb-2">
                                    <h3 class="text-sm font-extrabold text-slate-900">Menu Pengaturan</h3>
                                    <button type="button" @click="pengaturanOpen = false"
                                        class="w-7 h-7 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center text-xs cursor-pointer">
                                        <i class="fa-solid fa-xmark"></i>
                                    </button>
                                </div>
                                @if (auth()->user()?->hasRole('super_admin') || auth()->user()?->can('ViewAny:Role'))
                                    <button type="button"
                                        @click="pengaturanOpen = false; $dispatch('open-peran-modal')"
                                        class="w-full px-3.5 py-3 rounded-xl bg-slate-50 hover:bg-slate-100 flex items-center justify-between text-left cursor-pointer">
                                        <span class="text-xs font-bold text-slate-800"><i
                                                class="fa-solid fa-user-shield text-teal-600 mr-2"></i>Peran &amp;
                                            Akses</span>
                                        <i class="fa-solid fa-chevron-right text-xs text-slate-400"></i>
                                    </button>
                                @endif
                                @if (auth()->user()
                                        ?->hasAnyRole(['super_admin', 'admin']))
                                    <button type="button"
                                        @click="pengaturanOpen = false; $dispatch('open-instansi-modal')"
                                        class="w-full px-3.5 py-3 rounded-xl bg-slate-50 hover:bg-slate-100 flex items-center justify-between text-left cursor-pointer">
                                        <span class="text-xs font-bold text-slate-800"><i
                                                class="fa-solid fa-building text-slate-600 mr-2"></i>Pengaturan
                                            Instansi</span>
                                        <i class="fa-solid fa-chevron-right text-xs text-slate-400"></i>
                                    </button>
                                    <button type="button"
                                        @click="pengaturanOpen = false; $dispatch('open-modul-modal')"
                                        class="w-full px-3.5 py-3 rounded-xl bg-slate-50 hover:bg-slate-100 flex items-center justify-between text-left cursor-pointer">
                                        <span class="text-xs font-bold text-slate-800"><i
                                                class="fa-solid fa-sliders text-emerald-600 mr-2"></i>Pengaturan
                                            Modul</span>
                                        <i class="fa-solid fa-chevron-right text-xs text-slate-400"></i>
                                    </button>
                                    <button type="button"
                                        @click="pengaturanOpen = false; $wire.loadJamAbsensi(); $dispatch('open-jam-absensi-modal')"
                                        class="w-full px-3.5 py-3 rounded-xl bg-slate-50 hover:bg-slate-100 flex items-center justify-between text-left cursor-pointer">
                                        <span class="text-xs font-bold text-slate-800"><i
                                                class="fa-solid fa-clock text-sky-600 mr-2"></i>Pengaturan Jam Absensi</span>
                                        <i class="fa-solid fa-chevron-right text-xs text-slate-400"></i>
                                    </button>
                                    <button type="button"
                                        @click="pengaturanOpen = false; appSettingsOpen = true; checkGps()"
                                        class="w-full px-3.5 py-3 rounded-xl bg-slate-50 hover:bg-slate-100 flex items-center justify-between text-left cursor-pointer">
                                        <span class="text-xs font-bold text-slate-800"><i
                                                class="fa-solid fa-mobile-screen text-indigo-600 mr-2"></i>Pengaturan
                                            Aplikasi</span>
                                        <i class="fa-solid fa-chevron-right text-xs text-slate-400"></i>
                                    </button>
                                @endif
                            </div>
                        </div>

                        <!-- Modal Pengaturan Jam Absensi -->
                        <div x-data="{ open: false }"
                            @open-jam-absensi-modal.window="open = true"
                            @close-jam-absensi-modal.window="open = false"
                            x-show="open" x-cloak
                            @click.self="open = false"
                            class="fixed inset-0 z-[100] flex items-end sm:items-center justify-center bg-slate-950/60 p-0 sm:p-4">
                            <div class="w-full max-w-lg max-h-[88dvh] overflow-y-auto bg-white dark:bg-[#132338] rounded-t-[28px] sm:rounded-3xl p-5 shadow-2xl space-y-4">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-2">
                                        <button type="button" @click="open = false; $dispatch('open-pengaturan-menu')"
                                            class="w-8 h-8 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 flex items-center justify-center cursor-pointer">
                                            <i class="fa-solid fa-arrow-left text-xs"></i>
                                        </button>
                                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Pengaturan Jam Absensi</h3>
                                    </div>
                                    <button type="button" @click="open = false"
                                        class="w-8 h-8 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-500 flex items-center justify-center cursor-pointer">
                                        <i class="fa-solid fa-xmark text-xs"></i>
                                    </button>
                                </div>

                                <div class="grid grid-cols-2 gap-3 text-xs">
                                    <div>
                                        <label class="block font-bold text-slate-600 dark:text-slate-300 mb-1">Buka Absen Masuk</label>
                                        <input type="time" wire:model="buka_absen_masuk" class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 px-3">
                                    </div>
                                    <div>
                                        <label class="block font-bold text-slate-600 dark:text-slate-300 mb-1">Tutup Absen Masuk</label>
                                        <input type="time" wire:model="tutup_absen_masuk" class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 px-3">
                                    </div>
                                    <div>
                                        <label class="block font-bold text-slate-600 dark:text-slate-300 mb-1">Jam Masuk (Senin-Kamis)</label>
                                        <input type="time" wire:model="jam_masuk" class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 px-3">
                                    </div>
                                    <div>
                                        <label class="block font-bold text-slate-600 dark:text-slate-300 mb-1">Jam Masuk (Jumat)</label>
                                        <input type="time" wire:model="jam_masuk_jumat" class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 px-3">
                                    </div>
                                    <div>
                                        <label class="block font-bold text-slate-600 dark:text-slate-300 mb-1">Jam Pulang (Senin-Kamis)</label>
                                        <input type="time" wire:model="jam_pulang" class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 px-3">
                                    </div>
                                    <div>
                                        <label class="block font-bold text-slate-600 dark:text-slate-300 mb-1">Jam Pulang (Jumat)</label>
                                        <input type="time" wire:model="jam_pulang_jumat" class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 px-3">
                                    </div>
                                    <div>
                                        <label class="block font-bold text-slate-600 dark:text-slate-300 mb-1">Tutup Absen Pulang</label>
                                        <input type="time" wire:model="tutup_absen_pulang" class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 px-3">
                                    </div>
                                    <div>
                                        <label class="block font-bold text-slate-600 dark:text-slate-300 mb-1">Toleransi (Menit)</label>
                                        <input type="number" min="0" max="180" wire:model="toleransi_terlambat" class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 px-3">
                                    </div>
                                </div>

                                <div class="grid grid-cols-2 gap-2.5 pt-2">
                                    <button type="button" @click="open = false"
                                        class="h-10 rounded-xl bg-slate-200/80 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs font-bold cursor-pointer">
                                        Batal
                                    </button>
                                    <button type="button" wire:click="saveJamAbsensi" wire:loading.attr="disabled"
                                        class="h-10 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold cursor-pointer disabled:opacity-60">
                                        Simpan Pengaturan
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Modal Pengaturan Modul -->
                        <div x-data="{ open: false }" @open-modul-modal.window="open = true"
                            x-show="open" x-cloak x-transition:enter="transition ease-out duration-200"
                            x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                            x-transition:leave="transition ease-in duration-150"
                            x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                            @click.self="open = false"
                            class="fixed inset-0 z-[100] flex items-end sm:items-center justify-center bg-slate-950/60 backdrop-blur-xs p-0 sm:p-4">
                            <div
                                class="w-full max-w-lg max-h-[88dvh] overflow-y-auto bg-white dark:bg-[#132338] rounded-t-[28px] sm:rounded-3xl p-5 shadow-2xl">
                                <div class="flex items-center justify-between mb-3 pb-2 border-b border-slate-100 dark:border-slate-700/60">
                                    <div class="flex items-center gap-2.5">
                                        <button type="button" @click.stop="open = false; $dispatch('open-pengaturan-menu')"
                                            title="Kembali ke Menu Pengaturan"
                                            class="w-8 h-8 rounded-full bg-slate-100 dark:bg-white/10 hover:bg-slate-200 text-slate-600 dark:text-slate-200 flex items-center justify-center text-xs cursor-pointer">
                                            <i class="fa-solid fa-arrow-left"></i>
                                        </button>
                                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Pengaturan Modul</h3>
                                    </div>
                                    <button type="button" @click="open = false"
                                        class="w-8 h-8 rounded-full bg-slate-100 dark:bg-white/10 text-slate-500 dark:text-slate-300 flex items-center justify-center text-xs cursor-pointer">
                                        <i class="fa-solid fa-xmark"></i>
                                    </button>
                                </div>
                                <x-mobile.pengaturan-modul-list />
                            </div>
                        </div>

