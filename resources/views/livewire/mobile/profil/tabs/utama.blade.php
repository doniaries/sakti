        @if ($activeTab === 'utama')
            <div class="bg-white rounded-3xl p-5 shadow-xs border border-slate-100 space-y-3.5">
                <h3 class="text-xs font-extrabold text-sky-700 uppercase tracking-wider mb-2">Identitas & Kontak
                    Utama</h3>
                <div class="flex justify-between items-center py-1.5 border-b border-slate-50 text-xs">
                    <span class="text-slate-400 font-medium">NIP</span>
                    <button type="button" x-data="{ copied: false }"
                        @if ($user->nip) @click="navigator.clipboard.writeText('{{ $user->nip }}').then(() => { copied = true; setTimeout(() => copied = false, 1500) })" @endif
                        class="inline-flex items-center gap-1.5 font-bold font-mono text-slate-800 hover:text-amber-600 cursor-pointer">
                        <span>{{ $user->nip ?? '-' }}</span>
                        @if ($user->nip)
                            <i class="fa-regular text-xs"
                                :class="copied ? 'fa-circle-check text-emerald-500' : 'fa-copy text-slate-400'"></i>
                        @endif
                    </button>
                </div>
                <div class="flex justify-between py-1.5 border-b border-slate-50 text-xs">
                    <span class="text-slate-400 font-medium">Jenis Kelamin</span>
                    <span
                        class="font-bold text-slate-800">{{ $user->jenis_kelamin?->value ?? ($user->jenis_kelamin ?? '-') }}</span>
                </div>
                <div class="flex justify-between py-1.5 border-b border-slate-50 text-xs">
                    <span class="text-slate-400 font-medium">Tempat, Tgl Lahir</span>
                    <span class="font-bold text-slate-800">{{ $user->tempat_lahir ?? '-' }},
                        {{ $user->tanggal_lahir ? $user->tanggal_lahir->format('d/m/Y') : '-' }}</span>
                </div>
                <div class="flex justify-between py-1.5 border-b border-slate-50 text-xs">
                    <span class="text-slate-400 font-medium">Agama</span>
                    <span class="font-bold text-slate-800">{{ $user->agama ?? '-' }}</span>
                </div>
                <div class="flex justify-between items-center py-1.5 border-b border-slate-50 text-xs">
                    <span class="text-slate-400 font-medium">No. HP / WhatsApp</span>
                    <button type="button" x-data="{ copied: false }"
                        @if ($user->no_hp) @click="navigator.clipboard.writeText('{{ $user->no_hp }}').then(() => { copied = true; setTimeout(() => copied = false, 1500) })" @endif
                        class="inline-flex items-center gap-1.5 font-bold text-sky-600 hover:text-amber-600 cursor-pointer">
                        <span>{{ $user->no_hp ?? '-' }}</span>
                        @if ($user->no_hp)
                            <i class="fa-regular text-xs"
                                :class="copied ? 'fa-circle-check text-emerald-500' : 'fa-copy text-slate-400'"></i>
                        @endif
                    </button>
                </div>
                <div class="flex justify-between items-center py-1.5 border-b border-slate-50 text-xs">
                    <span class="text-slate-400 font-medium">Email User</span>
                    <button type="button" x-data="{ copied: false }"
                        @click="navigator.clipboard.writeText('{{ $user->email }}').then(() => { copied = true; setTimeout(() => copied = false, 1500) })"
                        class="inline-flex items-center gap-1.5 font-bold text-slate-800 hover:text-amber-600 cursor-pointer max-w-[210px]">
                        <span class="truncate">{{ $user->email }}</span>
                        <i class="fa-regular text-xs shrink-0"
                            :class="copied ? 'fa-circle-check text-emerald-500' : 'fa-copy text-slate-400'"></i>
                    </button>
                </div>
                <div class="py-1.5 text-xs">
                    <span class="text-slate-400 font-medium block mb-1">Alamat Domisili</span>
                    <span class="font-medium text-slate-700 leading-relaxed">{{ $user->alamat ?? '-' }}</span>
                </div>

                <div class="pt-3 border-t border-slate-100 space-y-2">
                    <h4 class="text-[13px] font-extrabold text-sky-700 uppercase tracking-wider">Unit Kerja &amp;
                        Atasan</h4>
                    <div class="flex justify-between py-1 text-xs">
                        <span class="text-slate-400 font-medium">Status Kepegawaian</span>
                        <span
                            class="font-bold text-slate-800 text-right">{{ $user->status_kepegawaian?->getLabel() ?? ($user->status_kepegawaian ?? '-') }}</span>
                    </div>
                    <div class="flex justify-between py-1 text-xs">
                        <span class="text-slate-400 font-medium">Jabatan Saat Ini</span>
                        <span class="font-bold text-slate-800 text-right">{{ $user->jabatan->nama ?? '-' }}</span>
                    </div>
                    @if ($user->isPegawaiWajibAbsen())
                        <div class="flex justify-between py-1 text-xs">
                            <span class="text-slate-400 font-medium">Bidang Dinas</span>
                            <span
                                class="font-bold text-slate-800 text-right">{{ $user->bidang->nama ?? 'Kepala Dinas' }}</span>
                        </div>
                        <div class="flex justify-between py-1 text-xs">
                            <span class="text-slate-400 font-medium">Atasan Langsung</span>
                            <span
                                class="font-bold text-slate-800 text-right">{{ $user->atasan->name ?? 'Pimpinan Tertinggi' }}</span>
                        </div>
                    @endif
                </div>
            </div>
        @endif

