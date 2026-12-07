<div class="min-h-screen bg-slate-50 pb-24">
    <!-- Header -->
    <div class="sticky top-0 z-30 bg-white border-b border-slate-200 px-4 py-3 flex items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 min-w-0">
            <a href="{{ route('mobile.pegawai') }}" wire:navigate
                class="w-8 h-8 rounded-full bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-arrow-left text-xs"></i>
            </a>
            <div class="min-w-0">
                <h1 class="text-sm font-extrabold text-slate-800 truncate">Daftar Tugas Tambahan</h1>
                <p class="text-[11px] text-slate-500 truncate">Atur petugas pemegang tugas tambahan</p>
            </div>
        </div>
    </div>

    <!-- Daftar Tugas -->
    <div class="p-4 space-y-3">
        @foreach ($tasks as $task)
            <div class="rounded-2xl bg-white border border-slate-200 p-4 shadow-xs space-y-2.5">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <h2 class="text-xs font-extrabold text-slate-800">{{ $task['label'] }}</h2>
                        <p class="text-[11px] text-slate-500 mt-0.5 leading-relaxed">{{ $task['desc'] }}</p>
                    </div>
                    <button type="button" wire:click="openModal('{{ $task['key'] }}')"
                        class="px-3 py-1.5 rounded-xl bg-amber-50 text-amber-700 border border-amber-200 text-[11px] font-bold shrink-0 cursor-pointer hover:bg-amber-100">
                        <i class="fa-solid fa-user-plus mr-1"></i>Atur
                    </button>
                </div>

                <div class="pt-2 border-t border-slate-100 flex flex-wrap gap-1.5">
                    @forelse ($task['users'] as $userName)
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg bg-sky-50 text-sky-700 border border-sky-200 text-[11px] font-semibold">
                            {{ $userName }}
                        </span>
                    @empty
                        <span class="text-[11px] italic text-slate-400">Belum ada petugas</span>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>

    <!-- Modal Atur Petugas -->
    @if ($showModal)
        <div x-data="{
                q: '',
                pegawais: @js($pegawais),
                get filtered() {
                    const term = this.q.trim().toLowerCase();
                    if (!term) return this.pegawais;
                    return this.pegawais.filter(p =>
                        p.name.toLowerCase().includes(term) || p.nip.toLowerCase().includes(term)
                    );
                }
            }"
            @click.self="$wire.closeModal()"
            @keydown.escape.window="$wire.closeModal()"
            class="fixed inset-0 z-[9999] bg-slate-900/50 flex items-center justify-center p-4 pb-24 sm:pb-4">
            <div class="w-full max-w-sm rounded-2xl bg-white p-4 shadow-lg space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <h3 class="text-sm font-extrabold text-slate-800 truncate">Atur Petugas: {{ $selectedTaskLabel }}</h3>
                        <p class="text-[11px] text-slate-500 mt-0.5 leading-snug">{{ $selectedTaskDesc }}</p>
                    </div>
                    <button type="button" wire:click="closeModal"
                        class="w-7 h-7 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center shrink-0 cursor-pointer">
                        <i class="fa-solid fa-xmark text-xs"></i>
                    </button>
                </div>

                <input type="text" x-model="q"
                    placeholder="Cari nama atau NIP..."
                    class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-xs focus:border-amber-400 focus:outline-none">

                <div class="max-h-60 overflow-y-auto divide-y divide-slate-100">
                    <template x-for="p in filtered" :key="p.id">
                        <label class="flex items-center gap-2.5 py-2 px-2 rounded-xl hover:bg-amber-50 cursor-pointer">
                            <input type="checkbox" :value="p.id" wire:model="selectedUserIds"
                                class="rounded border-slate-300 text-amber-600 focus:ring-amber-500">
                            <div class="min-w-0 flex-1">
                                <div class="text-xs font-bold text-slate-800 truncate" x-text="p.name"></div>
                                <div class="text-[11px] font-mono text-slate-400" x-text="p.nip"></div>
                            </div>
                        </label>
                    </template>
                    <p x-show="filtered.length === 0" class="py-6 text-center text-xs text-slate-400">Pegawai tidak ditemukan.</p>
                </div>

                <div class="grid grid-cols-2 gap-2 pt-1">
                    <button type="button" wire:click="closeModal"
                        class="py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">
                        Batal
                    </button>
                    <button type="button" wire:click="save" wire:loading.attr="disabled"
                        class="py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-extrabold cursor-pointer">
                        <span wire:loading.remove wire:target="save">Simpan</span>
                        <span wire:loading wire:target="save">Menyimpan...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
