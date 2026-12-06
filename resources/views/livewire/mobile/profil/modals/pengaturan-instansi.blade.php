<div x-data="{ open: false }" @open-instansi-modal.window="open = true" x-show="open" x-cloak @click.self="open = false"
    class="fixed inset-0 z-[100] flex items-end sm:items-center justify-center bg-slate-950/60 backdrop-blur-xs p-0 sm:p-4">
    <div class="w-full max-w-lg max-h-[88dvh] overflow-y-auto bg-white rounded-t-[28px] sm:rounded-3xl p-5 shadow-2xl">
        <div class="flex items-center justify-between mb-3 pb-2 border-b border-slate-100">
            <div class="flex items-center gap-2.5">
                <button type="button" @click.stop="open = false; $dispatch('open-pengaturan-menu')" title="Kembali ke Menu Pengaturan"
                    class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center text-xs cursor-pointer">
                    <i class="fa-solid fa-arrow-left"></i>
                </button>
                <h3 class="text-sm font-extrabold text-slate-900">Pengaturan Instansi</h3>
            </div>
            <button type="button" @click="open = false" class="w-8 h-8 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center text-xs cursor-pointer">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        @if (auth()->user()?->hasAnyRole(['super_admin', 'admin']))
            <div >
            @php
                $appCfg = \App\Models\PengaturanAplikasi::getPengaturan();
            @endphp
            <div class="space-y-3" x-data="{ appCfgModalOpen: false }"
                x-on:open-app-config-modal.window="appCfgModalOpen = true">
                <div class="flex items-center justify-between px-1">
                    <h3
                        class="text-xs font-extrabold text-sky-700 uppercase tracking-wider flex items-center gap-1.5">
                        <i class="fa-solid fa-gears"></i> Konfigurasi Sistem
                    </h3>
                    <div class="flex items-center gap-1.5">
                        <button type="button" wire:click="openAppConfigModal"
                            class="px-2.5 py-1 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-[13px] font-bold flex items-center gap-1 cursor-pointer">
                            <i class="fa-solid fa-pen text-[11px]"></i> Edit
                        </button>
                    </div>
                </div>

                @if ($appCfg)
                    <div class="bg-white rounded-2xl p-4 shadow-xs border border-slate-100 space-y-2 text-xs">
                        @foreach ([
        'Nama Aplikasi' => $appCfg->nama_aplikasi,
        'Sub Nama' => $appCfg->sub_nama,
        'Nama Dinas' => $appCfg->nama_dinas,
        'Kode Instansi' => $appCfg->kode_instansi,
        'Kepala Dinas' => $appCfg->nama_kepala_dinas,
        'Alamat Kantor' => $appCfg->alamat_kantor,
        'Radius Presensi' => ($appCfg->radius_meter ?? 0) . ' meter',
        'Mode Simulasi' => $appCfg->mode_simulasi ? 'Aktif' : 'Nonaktif',
        'Tahun Anggaran' => $appCfg->tahun_anggaran_aktif,
        'Versi Aplikasi' => $appCfg->app_version ?? $appCfg->versi_aplikasi,
        'Kontak Bantuan' => $appCfg->kontak_bantuan,
    ] as $label => $val)
                            <div
                                class="flex items-start justify-between gap-3 py-1.5 border-b border-slate-50 last:border-0">
                                <span class="text-slate-500 font-medium shrink-0">{{ $label }}</span>
                                <span class="font-bold text-slate-900 text-right">{{ $val ?: '-' }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif

                <x-mobile.rhoe-modal model="appCfgModalOpen" title="Edit Konfigurasi Sistem">
                    <div class="space-y-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Aplikasi</label>
                            <input type="text" wire:model="cfg_nama_aplikasi"
                                class="w-full text-xs font-medium px-3 py-2 rounded-xl border border-slate-200">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Sub Nama</label>
                            <input type="text" wire:model="cfg_sub_nama"
                                class="w-full text-xs font-medium px-3 py-2 rounded-xl border border-slate-200">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Dinas</label>
                            <input type="text" wire:model="cfg_nama_dinas"
                                class="w-full text-xs font-medium px-3 py-2 rounded-xl border border-slate-200">
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Radius (meter)</label>
                                <input type="number" wire:model="cfg_radius_meter"
                                    class="w-full text-xs font-medium px-3 py-2 rounded-xl border border-slate-200">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Tahun Anggaran</label>
                                <input type="text" wire:model="cfg_tahun_anggaran"
                                    class="w-full text-xs font-medium px-3 py-2 rounded-xl border border-slate-200">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kontak Bantuan</label>
                            <input type="text" wire:model="cfg_kontak_bantuan"
                                class="w-full text-xs font-medium px-3 py-2 rounded-xl border border-slate-200">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Kantor</label>
                            <textarea wire:model="cfg_alamat_kantor" rows="2"
                                class="w-full text-xs font-medium px-3 py-2 rounded-xl border border-slate-200"></textarea>
                        </div>
                        <label
                            class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                            <input type="checkbox" wire:model="cfg_mode_simulasi"
                                class="rounded border-slate-300 text-sky-600">
                            <span>Aktifkan Mode Simulasi</span>
                        </label>
                    </div>
                    <x-slot:footer>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="appCfgModalOpen = false"
                                class="flex-1 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">
                                Batal
                            </button>
                            <button type="button" @click="appCfgModalOpen = false; $wire.saveAppConfig()"
                                class="flex-1 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold cursor-pointer">
                                Simpan
                            </button>
                        </div>
                    </x-slot:footer>
                </x-mobile.rhoe-modal>
            </div>
            </div>
        @endif
    </div>
</div>
