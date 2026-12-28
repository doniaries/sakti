<div class="pb-24">
    <x-mobile.page-header title="Data Pegawai" subtitle="Total {{ $totalAktif }} pegawai aktif">
        @if ($canManage)
            <x-slot:actions>
                @if (auth()->user()?->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_kepegawaian', 'pengelola_absensi']))
                    <a href="{{ route('mobile.jadwal-wfh') }}" wire:navigate
                        class="shrink-0 whitespace-nowrap inline-flex items-center gap-1 px-3 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm active:scale-95 transition cursor-pointer">
                        <span class="material-symbols-rounded text-[16px]">home_work</span>
                        <span>WFH</span>
                    </a>
                @endif
                @if (auth()->user()?->hasAnyRole(['super_admin', 'superadmin', 'admin']))
                    <a href="{{ route('mobile.tugas-tambahan') }}" wire:navigate
                        class="shrink-0 whitespace-nowrap inline-flex items-center gap-1 px-3 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold shadow-sm active:scale-95 transition cursor-pointer">
                        <span class="material-symbols-rounded text-[16px]">work</span>
                        <span>Tugas</span>
                    </a>
                @endif
                <button type="button" wire:click="openCreate"
                    class="shrink-0 whitespace-nowrap inline-flex items-center gap-1 px-3 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold shadow-sm active:scale-95 transition cursor-pointer">
                    <span class="material-symbols-rounded text-[16px]">person_add</span>
                    <span>Tambah</span>
                </button>
            </x-slot:actions>
        @endif
    </x-mobile.page-header>

    <div class="p-4 space-y-3.5">
        <div class="relative">
            <span class="material-symbols-rounded text-[18px] text-zinc-400 absolute left-3.5 top-1/2 -translate-y-1/2">search</span>
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari nama, NIP, atau jabatan..."
                class="w-full h-11 pl-10 pr-4 rounded-2xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 text-sm text-zinc-900 dark:text-zinc-100 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 outline-none shadow-2xs">
        </div>

        <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pb-0.5">
            <button type="button" wire:click="$set('bidangFilter', '')"
                class="shrink-0 whitespace-nowrap px-3 py-1.5 rounded-full text-xs font-bold border transition cursor-pointer {{ $bidangFilter === '' ? 'bg-sky-600 border-sky-600 text-white shadow-xs' : 'bg-white dark:bg-zinc-900 border-zinc-200 dark:border-zinc-700 text-zinc-600 dark:text-zinc-300' }}">
                Semua ({{ $totalAktif }})
            </button>
            <button type="button" wire:click="$set('bidangFilter', 'atasan_struktural')"
                class="shrink-0 whitespace-nowrap px-3 py-1.5 rounded-full text-xs font-bold border transition cursor-pointer {{ $bidangFilter === 'atasan_struktural' ? 'bg-indigo-600 border-indigo-600 text-white shadow-xs' : 'bg-white dark:bg-zinc-900 border-indigo-200 dark:border-indigo-800 text-indigo-700 dark:text-indigo-300' }}">
                Atasan Langsung ({{ $atasanStrukturalCount }})
            </button>
            @foreach ($bidangs as $bidang)
                <button type="button" wire:click="$set('bidangFilter', '{{ $bidang->id }}')"
                    class="shrink-0 whitespace-nowrap px-3 py-1.5 rounded-full text-xs font-bold border transition cursor-pointer {{ (string) $bidangFilter === (string) $bidang->id ? 'bg-sky-600 border-sky-600 text-white shadow-xs' : 'bg-white dark:bg-zinc-900 border-zinc-200 dark:border-zinc-700 text-zinc-600 dark:text-zinc-300' }}">
                    {{ $bidang->nama }} ({{ $bidang->users_count }})
                </button>
            @endforeach
            @if ($isSuperAdmin)
                <button type="button" wire:click="$set('bidangFilter', 'role_superadmin')"
                    class="shrink-0 whitespace-nowrap px-3 py-1.5 rounded-full text-xs font-bold border transition cursor-pointer {{ $bidangFilter === 'role_superadmin' ? 'bg-rose-600 border-rose-600 text-white shadow-xs' : 'bg-white dark:bg-zinc-900 border-rose-200 dark:border-rose-800 text-rose-600 dark:text-rose-400' }}">
                    Role Superadmin ({{ $superadminCount }})
                </button>
            @endif
        </div>

        <div class="flex items-center justify-between text-xs text-zinc-500 dark:text-zinc-400 px-1">
            <span>Menampilkan <strong class="text-zinc-800 dark:text-zinc-200">{{ $pegawais->count() }}</strong> dari {{ $totalFiltered }} pegawai</span>
        </div>

        @if ($pegawais->isEmpty())
            <div class="rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 p-6 text-center">
                <span class="material-symbols-rounded text-4xl text-sky-500 mb-2">group_off</span>
                <p class="text-sm font-bold text-slate-800 dark:text-white">Pegawai tidak ditemukan</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Ubah kata kunci pencarian atau filter bidang.</p>
            </div>
        @else
            @php $canSeeSensitive = auth()->user()?->hasAnyRole(['super_admin', 'superadmin', 'admin']) ?? false; @endphp
            <div class="space-y-2.5">
                @foreach ($pegawais as $item)
                    @php
                        $namaLengkap = $item->name;
                        if ($item->gelar_depan && stripos($namaLengkap, $item->gelar_depan) === false) {
                            $namaLengkap = $item->gelar_depan . ' ' . $namaLengkap;
                        }
                        if ($item->gelar_belakang && stripos($namaLengkap, $item->gelar_belakang) === false) {
                            $namaLengkap .= ', ' . $item->gelar_belakang;
                        }
                    @endphp
                    <div wire:key="pegawai-{{ $item->id }}" x-data="{ openDetail: false }" @click="openDetail = !openDetail"
                        data-search="{{ strtolower(trim($namaLengkap) . ' ' . ($item->nip ?? '') . ' ' . ($item->jabatan?->nama ?? '') . ' ' . ($item->bidang?->nama ?? '')) }}"
                        class="rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 p-3.5 shadow-xs flex items-start gap-3 cursor-pointer transition hover:border-sky-300 dark:hover:border-sky-500/50">
                        <img src="{{ $item->avatar_image_url }}" alt="{{ $item->name }}" loading="lazy" decoding="async" width="44" height="44"
                            class="w-11 h-11 rounded-full object-cover ring-2 ring-sky-100 dark:ring-zinc-800 shrink-0">
                        <div class="min-w-0 flex-1 space-y-1">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <h3 class="text-sm font-extrabold text-slate-900 dark:text-white truncate">{{ trim($namaLengkap) }}</h3>
                                    @if ($item->nip)
                                        <button type="button" @click.stop="navigator.clipboard?.writeText(@js($item->nip)); $dispatch('notify', { type: 'success', title: 'NIP Disalin', message: @js($item->nip) })"
                                            class="inline-flex items-center gap-1.5 text-xs font-mono text-slate-500 dark:text-zinc-400 hover:text-sky-600 cursor-pointer">
                                            <span>NIP: {{ $item->nip }}</span>
                                            <i class="fa-regular fa-copy text-[10px] text-slate-400"></i>
                                        </button>
                                    @else
                                        <div class="text-xs font-mono text-slate-500 dark:text-zinc-400 truncate">NIP: -</div>
                                    @endif
                                </div>
                                @if ($canQuickAbsen || $canManage)
                                    <div class="flex items-center gap-1 shrink-0" @click.stop>
                                        @if ($canQuickAbsen)
                                            <button type="button" wire:click="openAbsenCepat({{ $item->id }}, @js($item->name))" title="Absen Cepat"
                                                class="w-8 h-8 rounded-xl bg-amber-50 dark:bg-amber-500/15 hover:bg-amber-100 text-amber-600 dark:text-amber-400 flex items-center justify-center transition cursor-pointer">
                                                <span class="material-symbols-rounded text-[18px]">fact_check</span>
                                            </button>
                                        @endif
                                        @if ($canManage)
                                            <button type="button" wire:click="openEdit({{ $item->id }})" title="Ubah Data Pegawai"
                                                class="w-8 h-8 rounded-xl bg-slate-100 dark:bg-zinc-800 hover:bg-sky-50 text-slate-600 dark:text-zinc-300 hover:text-sky-600 flex items-center justify-center transition cursor-pointer">
                                                <span class="material-symbols-rounded text-[18px]">edit_square</span>
                                            </button>
                                        @endif
                                    </div>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                                @if ($item->jabatan?->nama)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-sky-50 dark:bg-sky-500/15 text-sky-700 dark:text-sky-300 text-xs font-semibold">
                                        <span class="material-symbols-rounded text-[13px]">badge</span>
                                        <span>{{ $item->jabatan->nama }}</span>
                                    </span>
                                @endif
                                @if ($item->bidang?->nama)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-300 text-xs font-semibold">
                                        <span class="material-symbols-rounded text-[13px]">apartment</span>
                                        <span>{{ $item->bidang->nama }}</span>
                                    </span>
                                @endif
                                @php
                                    $anggaranVal = $item->anggaran_role instanceof \BackedEnum ? $item->anggaran_role->value : $item->anggaran_role;
                                    $timKreatifVal = $item->jabatan_tim_kreatif instanceof \BackedEnum ? $item->jabatan_tim_kreatif->getLabel() : $item->jabatan_tim_kreatif;
                                    $roleNames = $item->roles->pluck('name')->all();
                                @endphp
                                @if (filled($anggaranVal))
                                    <span class="px-2 py-0.5 rounded-lg bg-amber-50 dark:bg-amber-500/15 text-amber-700 dark:text-amber-300 text-[11px] font-bold">
                                        {{ strtoupper((string) $anggaranVal) }}
                                    </span>
                                @endif
                                @if ($item->is_pengelola_aset || in_array('pengelola_aset', $roleNames, true))
                                    <span class="px-2 py-0.5 rounded-lg bg-teal-50 dark:bg-teal-500/15 text-teal-700 dark:text-teal-300 text-[11px] font-bold">
                                        Pengelola Aset
                                    </span>
                                @endif
                                @if (in_array('pengelola_absensi', $roleNames, true))
                                    <span class="px-2 py-0.5 rounded-lg bg-indigo-50 dark:bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 text-[11px] font-bold">
                                        Pengelola Absensi
                                    </span>
                                @endif
                                @if (in_array('pembantu_bendahara', $roleNames, true))
                                    <span class="px-2 py-0.5 rounded-lg bg-purple-50 dark:bg-purple-500/15 text-purple-700 dark:text-purple-300 text-[11px] font-bold">
                                        Pembantu Bendahara
                                    </span>
                                @endif
                                @if (in_array('operator_keuangan_bidang', $roleNames, true))
                                    <span class="px-2 py-0.5 rounded-lg bg-cyan-50 dark:bg-cyan-500/15 text-cyan-700 dark:text-cyan-300 text-[11px] font-bold">
                                        Operator SPJ Bidang
                                    </span>
                                @endif
                                @if (filled($timKreatifVal))
                                    <span class="px-2 py-0.5 rounded-lg bg-pink-50 dark:bg-pink-500/15 text-pink-700 dark:text-pink-300 text-[11px] font-bold">
                                        {{ $timKreatifVal }}
                                    </span>
                                @endif
                                @if (! $item->aktif)
                                    <span class="px-2 py-0.5 rounded-lg bg-rose-50 text-rose-700 text-xs font-bold">Nonaktif</span>
                                @endif
                            </div>
                            @if ($canSeeSensitive)
                            <div x-show="openDetail" x-collapse @click.stop class="mt-2.5 p-3 rounded-xl bg-slate-50 dark:bg-zinc-800/60 border border-slate-200/80 dark:border-zinc-700/60 text-xs space-y-2 text-slate-700 dark:text-zinc-300">
                                <div class="flex justify-between gap-2">
                                    <span class="text-slate-500 dark:text-zinc-400">Status Kerja:</span>
                                    <span class="font-semibold uppercase">{{ $item->status_kerja ?: 'wfo' }}</span>
                                </div>
                                <div class="flex justify-between gap-2">
                                    <span class="text-slate-500 dark:text-zinc-400">Status Akun:</span>
                                    <span class="font-semibold {{ $item->aktif ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">{{ $item->aktif ? 'Aktif' : 'Nonaktif' }}</span>
                                </div>
                                @if ($item->email || $item->no_hp)
                                    <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                                        @if ($item->email)
                                            <button type="button" @click.stop="navigator.clipboard?.writeText(@js($item->email)); $dispatch('notify', { type: 'success', title: 'Email Disalin', message: @js($item->email) })"
                                                class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-700 hover:border-sky-300 text-[11px] cursor-pointer">
                                                <i class="fa-regular fa-envelope text-sky-600 text-[10px]"></i>
                                                <span class="truncate max-w-[160px]">{{ $item->email }}</span>
                                                <i class="fa-regular fa-copy text-[10px] text-slate-400"></i>
                                            </button>
                                        @endif
                                        @if ($item->no_hp)
                                            <button type="button" @click.stop="navigator.clipboard?.writeText(@js($item->no_hp)); $dispatch('notify', { type: 'success', title: 'No. HP Disalin', message: @js($item->no_hp) })"
                                                class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-700 hover:border-emerald-300 text-[11px] cursor-pointer">
                                                <i class="fa-solid fa-phone text-emerald-600 text-[10px]"></i>
                                                <span class="font-mono">{{ $item->no_hp }}</span>
                                                <i class="fa-regular fa-copy text-[10px] text-slate-400"></i>
                                            </button>
                                        @endif
                                    </div>
                                @endif
                                @if ($canChangeRole && ! empty($roles))
                                    <div class="pt-1 space-y-1">
                                        <span class="block text-[11px] font-semibold text-slate-500 dark:text-zinc-400">Ubah Role Akses:</span>
                                        <select wire:change="updateQuickRole({{ $item->id }}, $event.target.value)"
                                            class="w-full px-2.5 py-1.5 rounded-lg bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 text-[11px] font-semibold text-slate-700 dark:text-zinc-200 focus:outline-none focus:border-sky-500 cursor-pointer">
                                            @php $currentRole = $item->roles->first()?->name ?? ''; @endphp
                                            @foreach ($roles as $roleName => $roleLabel)
                                                <option value="{{ $roleName }}" @selected($currentRole === $roleName)>{{ $roleLabel }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endif
                                <div class="flex justify-between gap-2">
                                    <span class="text-slate-500 dark:text-zinc-400">Tugas Tambahan:</span>
                                    <span class="font-semibold text-sky-700 dark:text-sky-300">{{ $item->jabatan_tim_kreatif ? $item->jabatan_tim_kreatif->getLabel() . ' (Tim Kreatif)' : '-' }}</span>
                                </div>
                                @if ($canEditCuti)
                                    <div x-data="{ val: {{ (int) ($item->kuota_cuti ?? 12) }} }" class="pt-1 flex items-center justify-between gap-2">
                                        <span class="text-slate-500 dark:text-zinc-400 text-[11px] font-semibold shrink-0">Kuota Cuti:</span>
                                        <div class="flex items-center gap-1.5">
                                            <input type="number" min="0" max="36" x-model="val" aria-label="Kuota Cuti {{ $item->name }}"
                                                class="w-16 h-8 px-2 rounded-lg bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 text-xs font-bold text-center text-slate-800 dark:text-zinc-100">
                                            <button type="button" @click="$wire.updateSisaCuti({{ $item->id }}, Number(val))"
                                                class="px-2.5 h-8 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold cursor-pointer">
                                                Simpan
                                            </button>
                                        </div>
                                    </div>
                                @endif
                                @if ($canManage)
                                    <div class="pt-1 flex items-center gap-2">
                                        @php $curTk = $item->jabatan_tim_kreatif?->value ?? ''; @endphp
                                        <select wire:change="updateTugasTambahan({{ $item->id }}, $event.target.value)"
                                            class="w-full px-2.5 py-1.5 rounded-lg bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 text-[11px] font-semibold text-slate-700 dark:text-zinc-200 focus:outline-none focus:border-sky-500 cursor-pointer">
                                            <option value="" @selected($curTk === '')>— Tidak Ada Tugas Tambahan —</option>
                                            @foreach (\App\Enums\JabatanTimKreatif::cases() as $tkCase)
                                                <option value="{{ $tkCase->value }}" @selected($curTk === $tkCase->value)>{{ $tkCase->getLabel() }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <button type="button"
                                        @click="$dispatch('sakti-confirm', { title: 'Reset Perangkat?', message: 'Reset semua perangkat terdaftar milik {{ addslashes($item->name) }}?', wireId: '{{ $this->getId() }}', method: 'resetPerangkat', params: [{{ $item->id }}] })"
                                        class="mt-1.5 w-full py-1.5 px-2.5 rounded-lg bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 text-[11px] font-semibold text-rose-700 dark:text-rose-300 hover:bg-rose-100 transition cursor-pointer">
                                        Reset Perangkat Terdaftar
                                    </button>
                                @endif
                            </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
            @if ($hasMore)
                <button type="button" wire:click="loadMore" wire:loading.attr="disabled" wire:target="loadMore"
                    class="w-full py-2.5 rounded-2xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 text-xs font-bold text-sky-600 dark:text-sky-400 hover:bg-sky-50 transition cursor-pointer flex items-center justify-center gap-2 disabled:opacity-60">
                    <span wire:loading.remove wire:target="loadMore">Muat Lebih Banyak ({{ $totalFiltered - $pegawais->count() }} lagi)</span>
                    <span wire:loading wire:target="loadMore" class="inline-flex items-center gap-1.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-sky-600 android-wave-dot" style="animation-delay: 0ms"></span>
                        <span class="w-1.5 h-1.5 rounded-full bg-sky-600 android-wave-dot" style="animation-delay: 160ms"></span>
                        <span class="w-1.5 h-1.5 rounded-full bg-sky-600 android-wave-dot" style="animation-delay: 320ms"></span>
                    </span>
                </button>
            @endif
        @endif
    </div>

    <datalist id="list-tugas-tambahan">
        <option value="Kepegawaian"></option>
        <option value="SPJ / Keuangan"></option>
        <option value="Agenda / Ajudan"></option>
        <option value="Tim Kreatif"></option>
        <option value="Pembina"></option>
        <option value="Pengarah"></option>
    </datalist>

    @if ($canManage && $showAbsenCepatModal)
        <div class="fixed inset-0 z-[120] bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4"
            @click.self="$wire.set('showAbsenCepatModal', false)">
            <div class="w-full max-w-sm rounded-3xl bg-white dark:bg-zinc-900 p-5 shadow-2xl border border-slate-200 dark:border-zinc-800 space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-extrabold text-slate-800 dark:text-white">Absen Cepat: {{ $absenUserName }}</h3>
                    <button type="button" wire:click="$set('showAbsenCepatModal', false)"
                        class="w-7 h-7 rounded-full bg-slate-100 dark:bg-zinc-800 text-slate-500 flex items-center justify-center text-xs cursor-pointer">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
                <div class="space-y-2.5 text-xs">
                    <div>
                        <label class="block font-bold text-slate-600 dark:text-zinc-300 mb-1">Tanggal</label>
                        <input type="date" wire:model="absenTanggal"
                            class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-zinc-700 bg-white dark:bg-zinc-800 text-slate-800 dark:text-white">
                    </div>
                    <div class="grid grid-cols-2 gap-1.5 p-1 rounded-xl bg-slate-100 dark:bg-zinc-800">
                        <button type="button" wire:click="$set('absenTipe', 'masuk')"
                            class="py-1.5 rounded-lg text-xs font-bold transition cursor-pointer {{ $absenTipe === 'masuk' ? 'bg-white dark:bg-zinc-900 text-emerald-600 shadow-xs' : 'text-slate-500 dark:text-zinc-400' }}">
                            Absen Masuk
                        </button>
                        <button type="button" wire:click="$set('absenTipe', 'pulang')"
                            class="py-1.5 rounded-lg text-xs font-bold transition cursor-pointer {{ $absenTipe === 'pulang' ? 'bg-white dark:bg-zinc-900 text-sky-600 shadow-xs' : 'text-slate-500 dark:text-zinc-400' }}">
                            Absen Pulang
                        </button>
                    </div>
                    @if ($absenTipe === 'masuk')
                        <div>
                            <label class="block font-bold text-slate-600 dark:text-zinc-300 mb-1">Jam Masuk</label>
                            <input type="time" wire:model="absenJamMasuk"
                                class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-zinc-700 bg-white dark:bg-zinc-800 text-slate-800 dark:text-white">
                        </div>
                    @else
                        <div>
                            <label class="block font-bold text-slate-600 dark:text-zinc-300 mb-1">Jam Pulang</label>
                            <input type="time" wire:model="absenJamPulang"
                                class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-zinc-700 bg-white dark:bg-zinc-800 text-slate-800 dark:text-white">
                        </div>
                    @endif
                    <div>
                        <label class="block font-bold text-slate-600 dark:text-zinc-300 mb-1">Status</label>
                        <select wire:model="absenStatus"
                            class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-zinc-700 bg-white dark:bg-zinc-800 text-slate-800 dark:text-white">
                            <option value="hadir">Hadir</option>
                            <option value="terlambat">Terlambat</option>
                            <option value="dinas_luar">Dinas Luar</option>
                        </select>
                    </div>
                </div>
                <div class="flex items-center gap-2 pt-2">
                    <button type="button" wire:click="$set('showAbsenCepatModal', false)"
                        class="flex-1 py-2.5 rounded-xl bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-300 text-xs font-bold cursor-pointer">Batal</button>
                    <button type="button" wire:click="saveAbsenCepat"
                        class="flex-1 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold cursor-pointer">Simpan Absen</button>
                </div>
            </div>
        </div>
    @endif

    @if ($canManage && $showFormModal)
        <div x-data="{ open: @entangle('showFormModal').live }">
            <template x-teleport="body">
                <x-mobile.rhoe-modal model="open" :title="$editingId ? 'Ubah Data Utama Pegawai' : 'Tambah Pegawai Baru'" maxWidth="max-w-md">
                    <form wire:submit="savePegawai" class="space-y-3">
                        <div>
                            <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1">Nama Lengkap <span class="text-rose-500">*</span></label>
                            <input type="text" wire:model="name" class="w-full h-10 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-3 text-sm">
                            @error('name') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1">NIP</label>
                                <input type="text" wire:model="nip" class="w-full h-10 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-3 text-sm font-mono">
                                @error('nip') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1">Status Kerja</label>
                                <x-mobile.select
                                    wire:model="status_kerja"
                                    :value="$status_kerja"
                                    title="Pilih Status Kerja"
                                    :searchable="false"
                                    :options="['wfo' => 'WFO', 'wfh' => 'WFH']"
                                    buttonClass="w-full h-10 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-3 text-sm text-zinc-900 dark:text-zinc-100"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1">Email <span class="text-rose-500">*</span></label>
                            <input type="email" wire:model="email" class="w-full h-10 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-3 text-sm">
                            @error('email') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1">Jabatan</label>
                                <x-mobile.select
                                    wire:model="jabatan_id"
                                    :value="$jabatan_id"
                                    title="Pilih Jabatan"
                                    emptyLabel="-- Pilih Jabatan --"
                                    :options="$jabatans->pluck('nama', 'id')->all()"
                                    buttonClass="w-full h-10 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-2.5 text-xs text-zinc-900 dark:text-zinc-100"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1">Bidang</label>
                                <x-mobile.select
                                    wire:model="bidang_id"
                                    :value="$bidang_id"
                                    title="Pilih Bidang"
                                    emptyLabel="-- Pilih Bidang --"
                                    :options="$bidangs->pluck('nama', 'id')->all()"
                                    buttonClass="w-full h-10 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-2.5 text-xs text-zinc-900 dark:text-zinc-100"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1">Atasan Langsung</label>
                            <x-mobile.select
                                wire:model="atasan_id"
                                :value="$atasan_id"
                                title="Pilih Atasan Langsung"
                                emptyLabel="-- Tanpa Atasan --"
                                :options="$atasans->pluck('name', 'id')->all()"
                                buttonClass="w-full h-10 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-2.5 text-xs text-zinc-900 dark:text-zinc-100"
                            />
                        </div>

                        @if ($canChangeRole)
                            <div>
                                <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1">Role Akses</label>
                                <x-mobile.select
                                    wire:model="role"
                                    :value="$role"
                                    title="Pilih Role"
                                    emptyLabel="-- Pilih Role --"
                                    :options="$roles"
                                    buttonClass="w-full h-10 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-2.5 text-xs text-zinc-900 dark:text-zinc-100"
                                />
                            </div>
                        @endif

                        <div>
                            <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1">
                                Password {{ $editingId ? '(Kosongkan jika tidak diubah)' : '*' }}
                            </label>
                            <div class="relative" x-data="{ showPwd: false }">
                                <input :type="showPwd ? 'text' : 'password'" wire:model="password" class="w-full h-10 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 pl-3 pr-10 text-sm">
                                <button type="button" @click="showPwd = !showPwd"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-zinc-400 hover:text-zinc-600 cursor-pointer">
                                    <i class="fa-solid text-xs" :class="showPwd ? 'fa-eye-slash' : 'fa-eye'"></i>
                                </button>
                            </div>
                            @error('password') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <label class="flex items-center gap-2 text-xs font-semibold text-zinc-700 dark:text-zinc-300 cursor-pointer">
                            <input type="checkbox" wire:model="aktif" class="rounded border-zinc-300 text-sky-600 focus:ring-sky-500">
                            <span>Akun Pegawai Aktif</span>
                        </label>

                        <div class="flex items-center gap-2 pt-2">
                            <button type="button" wire:click="$set('showFormModal', false)"
                                class="w-1/3 h-11 rounded-xl bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200 text-xs font-bold cursor-pointer">
                                Batal
                            </button>
                            <button type="submit" wire:loading.attr="disabled"
                                class="flex-1 h-11 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold cursor-pointer">
                                {{ $editingId ? 'Simpan Perubahan' : 'Tambah Pegawai' }}
                            </button>
                        </div>
                    </form>
                </x-mobile.rhoe-modal>
            </template>
        </div>
    @endif
</div>
