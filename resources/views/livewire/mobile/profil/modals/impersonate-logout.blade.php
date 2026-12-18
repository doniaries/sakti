@if ($showImpersonateModal)
    <div x-data="{
            openModal: true,
            q: '',
            users: @js($impersonateCandidates->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'nip' => $c->nip ?? '-'])->values()),
            get filtered() {
                const term = this.q.trim().toLowerCase();
                if (!term) return this.users;
                return this.users.filter(u =>
                    u.name.toLowerCase().includes(term) || String(u.nip).toLowerCase().includes(term)
                );
            }
        }"
        x-show="openModal"
        @click.self="openModal = false; $wire.set('showImpersonateModal', false)"
        @keydown.escape.window="openModal = false; $wire.set('showImpersonateModal', false)"
        class="fixed inset-0 z-[9999] bg-slate-900/50 flex items-center justify-center p-4 pb-24 sm:pb-4">
        <div class="w-full max-w-sm rounded-2xl bg-white p-4 shadow-lg space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-extrabold text-slate-800">Pindah Akun Pegawai</h3>
                <button type="button" @click="openModal = false; $wire.set('showImpersonateModal', false)"
                    class="w-7 h-7 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center cursor-pointer">
                    <i class="fa-solid fa-xmark text-xs"></i>
                </button>
            </div>
            <input type="text" x-model="q"
                placeholder="Cari nama atau NIP..."
                class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-xs focus:border-amber-400 focus:outline-none">
            <div class="max-h-64 overflow-y-auto divide-y divide-slate-100">
                <template x-for="cand in filtered" :key="cand.id">
                    <form method="POST" action="{{ route('mobile.impersonate') }}">
                        @csrf
                        <input type="hidden" name="user_id" :value="cand.id">
                        <button type="submit"
                            class="group w-full py-2.5 px-2.5 text-left hover:bg-slate-100 dark:hover:bg-zinc-800 active:bg-slate-200 dark:active:bg-zinc-700 active:scale-[0.98] rounded-xl flex items-center justify-between gap-2 cursor-pointer transition-all">
                            <div class="min-w-0 flex-1">
                                <div class="text-xs font-bold text-slate-800 dark:text-white break-words leading-snug" x-text="cand.name"></div>
                                <div class="text-xs font-mono text-slate-400 mt-0.5" x-text="cand.nip"></div>
                            </div>
                            <i class="fa-solid fa-arrow-right text-xs text-slate-400 group-hover:text-slate-600 shrink-0 transition-colors"></i>
                        </button>
                    </form>
                </template>
                <p x-show="filtered.length === 0" class="py-6 text-center text-xs text-slate-400">Pegawai tidak ditemukan.</p>
            </div>
        </div>
    </div>
@endif

<!-- Modern Confirm Logout Modal -->
<div x-show="confirmLogout" x-cloak x-transition.opacity.duration.150ms
    class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-5">
    <div @click.outside="confirmLogout = false" x-transition.scale.95.duration.150ms
        class="w-full max-w-xs rounded-3xl bg-white p-6 shadow-2xl text-center space-y-4">
        <div
            class="mx-auto w-14 h-14 rounded-full bg-rose-50 text-rose-500 ring-8 ring-rose-500/10 flex items-center justify-center text-xl">
            <i class="fa-solid fa-right-from-bracket"></i>
        </div>
        <div>
            <h3 class="text-base font-extrabold text-slate-900">Keluar dari Akun?</h3>
            <p class="text-xs text-slate-500 mt-1">Sesi Anda akan diakhiri dan harus masuk kembali untuk
                mengakses presensi.</p>
        </div>
        <div class="grid grid-cols-2 gap-2.5 pt-1">
            <button type="button" @click="confirmLogout = false"
                class="py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">
                Batal
            </button>
            <button type="button" wire:click="logout"
                class="py-2.5 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-extrabold shadow-md shadow-rose-600/25 cursor-pointer">
                Ya, Keluar
            </button>
        </div>
    </div>
</div>
