@if ($activeTab === 'keluarga')
    <div class="bg-white rounded-3xl p-5 shadow-xs border border-slate-100 space-y-3.5">
        <h3 class="text-xs font-extrabold text-sky-700 uppercase tracking-wider mb-2">Data Kependudukan
            Keluarga</h3>
        @php
            $kkDisplay = $user->no_kk
                ? (str_contains(strtoupper((string) $user->no_kk), 'E')
                    ? number_format((float) $user->no_kk, 0, '', '')
                    : $user->no_kk)
                : null;
            $nikDisplay = $user->nik
                ? (str_contains(strtoupper((string) $user->nik), 'E')
                    ? number_format((float) $user->nik, 0, '', '')
                    : $user->nik)
                : null;
        @endphp
        <div class="flex justify-between items-center py-1.5 border-b border-slate-50 text-xs"
            x-data="{ copiedKk: false }">
            <span class="text-slate-400 font-medium">Nomor KK</span>
            <div class="flex items-center gap-1.5">
                <span class="font-bold font-mono text-slate-800">{{ $kkDisplay ?: '-' }}</span>
                @if ($kkDisplay)
                    <button type="button"
                        @click="navigator.clipboard?.writeText('{{ $kkDisplay }}'); copiedKk = true; setTimeout(() => copiedKk = false, 1500)"
                        class="px-1.5 py-0.5 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs cursor-pointer"
                        title="Salin No. KK">
                        <i class="fa-regular" :class="copiedKk ? 'fa-circle-check text-emerald-600' : 'fa-copy'"></i>
                    </button>
                @endif
            </div>
        </div>
        <div class="flex justify-between items-center py-1.5 border-b border-slate-50 text-xs"
            x-data="{ copiedNik: false }">
            <span class="text-slate-400 font-medium">NIK</span>
            <div class="flex items-center gap-1.5">
                <span class="font-bold font-mono text-slate-800">{{ $nikDisplay ?: '-' }}</span>
                @if ($nikDisplay)
                    <button type="button"
                        @click="navigator.clipboard?.writeText('{{ $nikDisplay }}'); copiedNik = true; setTimeout(() => copiedNik = false, 1500)"
                        class="px-1.5 py-0.5 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs cursor-pointer"
                        title="Salin NIK">
                        <i class="fa-regular"
                            :class="copiedNik ? 'fa-circle-check text-emerald-600' : 'fa-copy'"></i>
                    </button>
                @endif
            </div>
        </div>
        <div class="py-1.5 text-xs">
            <div class="flex justify-between py-1 text-xs border-b border-slate-50">
                <span class="text-slate-400 font-medium">Nama Istri / Suami</span>
                <span class="font-bold text-slate-800 text-right">{{ $user->nama_pasangan ?: '-' }}</span>
            </div>
            <div class="py-1 text-xs border-b border-slate-50">
                <span class="text-slate-400 font-medium block mb-1">Nama Anak</span>
                @php
                    $anakItems = array_values(
                        array_filter(array_map('trim', preg_split('/\r?\n|,/', (string) ($user->nama_anak ?? '')))),
                    );
                @endphp
                @if (count($anakItems))
                    <div class="space-y-0.5">
                        @foreach ($anakItems as $idx => $anakNama)
                            <div class="font-bold text-slate-800">{{ $idx + 1 }}. {{ $anakNama }}</div>
                        @endforeach
                    </div>
                @else
                    <span class="font-bold text-slate-800">-</span>
                @endif
            </div>
            <span class="text-slate-400 font-medium block mb-1">Alamat Keluarga</span>
            <span class="font-medium text-slate-700 leading-relaxed">{{ $user->alamat ?? '-' }}</span>
        </div>
    </div>
@endif
