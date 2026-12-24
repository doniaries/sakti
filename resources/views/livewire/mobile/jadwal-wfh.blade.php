<div class="min-h-screen bg-slate-50 pb-24" x-data="{ q: '' }">
    <!-- Header -->
    <div class="sticky top-0 z-30 bg-white border-b border-slate-200 px-4 py-3 space-y-2.5">
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5 min-w-0">
                <a href="{{ route('mobile.pegawai') }}" wire:navigate
                    class="w-8 h-8 rounded-full bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-arrow-left text-xs"></i>
                </a>
                <div class="min-w-0">
                    <h1 class="text-sm font-extrabold text-slate-800 truncate">Jadwal WFH Jumat</h1>
                    <p class="text-[11px] text-slate-500 truncate">JF &amp; Staf (Eselon wajib WFO)</p>
                </div>
            </div>
            <a href="{{ route('cetak.jadwal-wfh') }}" target="_blank"
                class="px-2.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold shrink-0">
                <i class="fa-solid fa-print mr-1"></i>Cetak
            </a>
        </div>

        <!-- Aksi Cepat -->
        <div class="grid grid-cols-2 gap-2">
            <button type="button" @click="$dispatch('sakti-confirm', { title: 'Bagi Rata WFH?', message: 'Bagi rata seluruh JF & Staf 50:50 per bidang? Gunakan saat ada pegawai baru, pindah bidang, atau pensiun.', wireId: '{{ $this->getId() }}', method: 'splitEvenly', params: [] })"
                title="Gunakan jika ada pegawai baru, pindah bidang, atau pensiun agar komposisi Grup A & B per bidang kembali seimbang."
                class="w-full py-1.5 px-2.5 rounded-xl bg-sky-50 text-sky-700 border border-sky-200 text-[11px] font-bold cursor-pointer">
                <i class="fa-solid fa-scale-balanced mr-1"></i>Bagi Rata 50:50
            </button>
            @php $sudahDiajukan = in_array($approvalStatus ?? null, ['menunggu', 'disetujui'], true); @endphp
            <button type="button" @click="$dispatch('sakti-confirm', { title: 'Ajukan Jadwal WFH?', message: 'Ajukan Jadwal WFH ini ke Kepala Dinas untuk disetujui?', wireId: '{{ $this->getId() }}', method: 'submitApproval', params: [] })"
                @disabled($sudahDiajukan)
                class="w-full py-1.5 px-2.5 rounded-xl border text-[11px] font-bold {{ $sudahDiajukan ? 'bg-slate-100 text-slate-400 border-slate-200 cursor-not-allowed' : 'bg-emerald-50 text-emerald-700 border-emerald-200 cursor-pointer' }}">
                <i class="fa-solid fa-paper-plane mr-1"></i>{{ $approvalStatus === 'disetujui' ? 'Disetujui Kadis' : ($approvalStatus === 'menunggu' ? 'Menunggu Kadis' : ($approvalStatus === 'ditolak' ? 'Ajukan Ulang Kadis' : 'Ajukan Kadis')) }}
            </button>
        </div>

        @if(($approvalStatus ?? null) === 'ditolak')
            <div class="rounded-xl bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800 px-3 py-2 text-[11px] text-rose-800 dark:text-rose-200">
                <strong>Ditolak Pimpinan:</strong> {{ $approvalCatatan ?: 'Silakan perbaiki jadwal dan klik Ajukan Ulang Kadis.' }}
            </div>
        @endif

        <!-- Tab Filter -->
        <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar">
            @foreach ([
                'semua' => "Semua ({$counts['semua']})",
                'wfh' => "WFH ({$counts['wfh']})",
                'wfo' => "WFO ({$counts['wfo']})",
                'A' => "Grup A ({$counts['A']})",
                'B' => "Grup B ({$counts['B']})",
                'kosong' => "Belum Diatur ({$counts['kosong']})",
            ] as $key => $label)
                <button type="button" wire:click="$set('activeTab', '{{ $key }}')"
                    class="shrink-0 px-3 py-1.5 rounded-full text-[11px] font-bold border cursor-pointer {{ $activeTab === $key ? 'bg-sky-600 border-sky-600 text-white' : 'bg-white border-slate-200 text-slate-600' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>

        <!-- Pencarian -->
        <input type="search" x-model="q" placeholder="Cari nama atau NIP..."
            class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-xs focus:border-sky-400 focus:outline-none">
    </div>

    <!-- Daftar Pegawai -->
    <div class="p-4 space-y-2.5">
        @forelse ($pegawais as $p)
            @php
                $grp = strtoupper((string) ($p->wfh_group ?? ''));
            @endphp
            <div x-show="!q.trim() || {{ \Illuminate\Support\Js::from(strtolower($p->name . ' ' . ($p->nip ?? ''))) }}.includes(q.trim().toLowerCase())"
                class="rounded-2xl bg-white border border-slate-200 p-3.5 shadow-xs flex items-center justify-between gap-2">
                <div class="min-w-0 flex-1">
                    <div class="text-xs font-extrabold text-slate-800 truncate">{{ $p->name }}</div>
                    <div class="text-[11px] text-slate-500 truncate">{{ $p->jabatan?->nama ?? '-' }} • {{ $p->bidang?->nama ?? '-' }}</div>
                </div>
                <div class="flex items-center gap-1 shrink-0">
                    <button type="button" wire:click="setGroup({{ $p->id }}, 'A')"
                        class="w-7 h-7 rounded-lg text-[11px] font-extrabold border cursor-pointer {{ $grp === 'A' ? 'bg-sky-600 border-sky-600 text-white' : 'bg-slate-50 border-slate-200 text-slate-600' }}">
                        A
                    </button>
                    <button type="button" wire:click="setGroup({{ $p->id }}, 'B')"
                        class="w-7 h-7 rounded-lg text-[11px] font-extrabold border cursor-pointer {{ $grp === 'B' ? 'bg-amber-500 border-amber-500 text-white' : 'bg-slate-50 border-slate-200 text-slate-600' }}">
                        B
                    </button>
                    <button type="button" wire:click="setGroup({{ $p->id }}, null)"
                        class="w-7 h-7 rounded-lg text-[11px] font-bold border cursor-pointer {{ $grp === '' ? 'bg-slate-700 border-slate-700 text-white' : 'bg-slate-50 border-slate-200 text-slate-400' }}"
                        title="Kosongkan">
                        -
                    </button>
                </div>
            </div>
        @empty
            <div class="py-10 text-center text-xs text-slate-400">Tidak ada pegawai pada tab ini.</div>
        @endforelse
    </div>
</div>
