    <!-- Rhoe UI Modal: Konfirmasi Kehadiran Berhasil -->
    <x-mobile.rhoe-modal model="konfirmasiSuccessModal" title="Konfirmasi Berhasil"
        subtitle="Status kehadiran Anda telah tercatat">
        <div class="py-4 text-center space-y-3">
            <div
                class="w-14 h-14 mx-auto rounded-full bg-emerald-100 dark:bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                <i class="fa-solid fa-circle-check text-3xl"></i>
            </div>
            <div class="text-sm font-bold text-zinc-900 dark:text-white">
                Hadir Dikonfirmasi!
            </div>
            <p class="text-xs text-zinc-500 dark:text-zinc-400">
                Terima kasih, status kehadiran Anda pada Surat Tugas telah diperbarui dan diberitahukan ke pimpinan.
            </p>
            <button type="button" @click="konfirmasiSuccessModal = false"
                class="w-full py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700">
                Tutup
            </button>
        </div>
    </x-mobile.rhoe-modal>

    <!-- Rhoe UI Modal: Notifikasi -->
    <x-mobile.rhoe-modal model="avatarPreview" title="Foto Profil" maxWidth="max-w-xs">
        <div x-data="{
            cropMode: false,
            imgEl: null,
            zoom: 1,
            rotation: 0,
            offsetX: 0,
            offsetY: 0,
            dragging: false,
            startX: 0,
            startY: 0,
            saving: false,
            errorMsg: '',
            handleFile(e) {
                const file = e.target.files?.[0];
                if (!file) return;
                this.errorMsg = '';
                if (file.size > 5 * 1024 * 1024) {
                    this.errorMsg = 'Ukuran foto maksimal 5MB.';
                    return;
                }
                const reader = new FileReader();
                reader.onload = (ev) => {
                    const img = new Image();
                    img.onload = () => {
                        if (img.width < 200 || img.height < 200) {
                            this.errorMsg = 'Resolusi foto terlalu kecil (minimal 200x200 piksel) agar tidak pecah.';
                            return;
                        }
                        this.imgEl = img;
                        this.zoom = 1;
                        this.rotation = 0;
                        this.offsetX = 0;
                        this.offsetY = 0;
                        this.cropMode = true;
                        this.$nextTick(() => this.drawPreview());
                    };
                    img.src = ev.target.result;
                };
                reader.readAsDataURL(file);
            },
            drawPreview() {
                const canvas = this.$refs.cropCanvas;
                if (!canvas || !this.imgEl) return;
                const ctx = canvas.getContext('2d');
                const size = 220;
                ctx.clearRect(0, 0, size, size);
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, size, size);
                ctx.save();
                ctx.translate(size / 2 + this.offsetX, size / 2 + this.offsetY);
                ctx.rotate((this.rotation * Math.PI) / 180);
                const baseScale = Math.max(size / this.imgEl.width, size / this.imgEl.height);
                const scale = baseScale * this.zoom;
                ctx.drawImage(this.imgEl, (-this.imgEl.width * scale) / 2, (-this.imgEl.height * scale) / 2, this.imgEl.width * scale, this.imgEl.height * scale);
                ctx.restore();
            },
            startDrag(e) {
                if (!this.cropMode) return;
                this.dragging = true;
                const pt = e.touches ? e.touches[0] : e;
                this.startX = pt.clientX - this.offsetX;
                this.startY = pt.clientY - this.offsetY;
            },
            onDrag(e) {
                if (!this.dragging) return;
                const pt = e.touches ? e.touches[0] : e;
                this.offsetX = pt.clientX - this.startX;
                this.offsetY = pt.clientY - this.startY;
                this.drawPreview();
            },
            stopDrag() { this.dragging = false; },
            editExisting(url) {
                this.errorMsg = '';
                const img = new Image();
                img.crossOrigin = 'anonymous';
                img.onload = () => {
                    this.imgEl = img;
                    this.zoom = 1;
                    this.rotation = 0;
                    this.offsetX = 0;
                    this.offsetY = 0;
                    this.cropMode = true;
                    this.$nextTick(() => this.drawPreview());
                };
                img.onerror = () => {
                    this.errorMsg = 'Gagal memuat foto untuk diedit.';
                };
                img.src = url + (url.includes('?') ? '&' : '?') + 't=' + Date.now();
            },
            async saveCrop() {
                if (!this.imgEl || this.saving) return;
                this.saving = true;
                try {
                    const out = document.createElement('canvas');
                    const size = 512;
                    const ratio = size / 220;
                    out.width = size;
                    out.height = size;
                    const ctx = out.getContext('2d');
                    ctx.fillStyle = '#ffffff';
                    ctx.fillRect(0, 0, size, size);
                    ctx.save();
                    ctx.translate(size / 2 + this.offsetX * ratio, size / 2 + this.offsetY * ratio);
                    ctx.rotate((this.rotation * Math.PI) / 180);
                    const baseScale = Math.max(size / this.imgEl.width, size / this.imgEl.height);
                    const scale = baseScale * this.zoom;
                    ctx.drawImage(this.imgEl, (-this.imgEl.width * scale) / 2, (-this.imgEl.height * scale) / 2, this.imgEl.width * scale, this.imgEl.height * scale);
                    ctx.restore();
                    await $wire.saveCroppedAvatar(out.toDataURL('image/jpeg', 0.85));
                    this.cropMode = false;
                    avatarPreview = false;
                } finally {
                    this.saving = false;
                }
            }
        }" class="space-y-3 text-center">
            <div x-show="!cropMode" class="relative w-52 h-52 mx-auto">
                <img src="{{ $user->avatar_image_url }}" alt="{{ $user->name }}"
                    class="w-52 h-52 rounded-2xl object-cover border border-slate-200 dark:border-slate-700 shadow-md">
            </div>

            <div x-show="cropMode" x-cloak class="space-y-2.5">
                <div class="relative w-[220px] h-[220px] mx-auto rounded-2xl overflow-hidden border-2 border-sky-500 touch-none cursor-move shadow-inner"
                    @mousedown="startDrag($event)" @mousemove.window="onDrag($event)" @mouseup.window="stopDrag()"
                    @touchstart.passive="startDrag($event)" @touchmove.prevent="onDrag($event)" @touchend="stopDrag()">
                    <canvas x-ref="cropCanvas" width="220" height="220" class="block w-full h-full"></canvas>
                </div>
                <div class="flex items-center gap-2 px-2">
                    <i class="fa-solid fa-magnifying-glass-minus text-xs text-slate-400"></i>
                    <input type="range" min="1" max="3" step="0.05" x-model.number="zoom" @input="drawPreview()" class="flex-1 accent-sky-600">
                    <i class="fa-solid fa-magnifying-glass-plus text-xs text-slate-400"></i>
                    <button type="button" @click="rotation = (rotation + 90) % 360; drawPreview()" class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 flex items-center justify-center cursor-pointer" title="Putar 90°">
                        <i class="fa-solid fa-rotate-right text-xs"></i>
                    </button>
                </div>
                <p class="text-[11px] text-slate-400">Geser foto untuk mengatur posisi</p>
            </div>

            <p x-show="errorMsg" x-text="errorMsg" class="text-xs font-semibold text-rose-500"></p>
            <p x-show="!cropMode" class="text-[11px] text-slate-400">Format JPG, PNG, atau WEBP (maks. 5MB, min. 200x200px)</p>

            <div class="grid gap-2 w-full pt-1" :class="cropMode ? 'grid-cols-2' : 'grid-cols-3'">
                <button type="button" @click="cropMode ? (cropMode = false) : (avatarPreview = false)"
                    class="h-10 rounded-xl bg-slate-200/80 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs font-bold cursor-pointer active:scale-95 transition">
                    <span x-text="cropMode ? 'Batal' : 'Tutup'"></span>
                </button>
                <button x-show="!cropMode" type="button" @click="editExisting(@js($user->avatar_image_url))"
                    class="h-10 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold flex items-center justify-center gap-1 cursor-pointer active:scale-95 transition shadow-sm">
                    <i class="fa-solid fa-crop-simple text-[12px]"></i>
                    <span>Edit</span>
                </button>
                <label x-show="!cropMode"
                    class="h-10 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold flex items-center justify-center gap-1 cursor-pointer active:scale-95 transition shadow-sm">
                    <input type="file" @change="handleFile($event)" accept="image/jpeg,image/png,image/webp" class="sr-only">
                    <i class="fa-solid fa-camera text-[12px]"></i>
                    <span>Ganti</span>
                </label>
                <button x-show="cropMode" x-cloak type="button" @click="saveCrop()" :disabled="saving"
                    class="h-10 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold flex items-center justify-center gap-1.5 cursor-pointer active:scale-95 transition shadow-sm disabled:opacity-60">
                    <i class="fa-solid" :class="saving ? 'fa-spinner fa-spin' : 'fa-check'"></i>
                    <span x-text="saving ? 'Menyimpan...' : 'Simpan'"></span>
                </button>
            </div>
        </div>
    </x-mobile.rhoe-modal>

    <x-mobile.rhoe-modal model="notifSheet" title="Notifikasi ({{ $unreadNotifCount }})"
        subtitle="Pemberitahuan terbaru terkait presensi, izin, dan kinerja">
        <div class="space-y-2">
            @forelse ($recentNotifications as $notif)
                <div wire:key="notif-{{ $notif->id }}" x-data="{ startX: 0, dx: 0, swiping: false }"
                    @touchstart="startX = $event.touches[0].clientX; swiping = true;"
                    @touchmove="if (swiping) { dx = $event.touches[0].clientX - startX; }"
                    @touchend="if (swiping && Math.abs(dx) > 90) { $wire.deleteNotification('{{ $notif->id }}'); } dx = 0; swiping = false;"
                    :style="dx ? 'transform: translateX(' + dx + 'px); opacity: ' + Math.max(0.25, 1 - Math.abs(dx) / 160) : ''"
                    class="relative group transition-all duration-150">
                    @php
                        $notifUrl = $notif->data['url'] ?? ($notif->data['actions'][0]['url'] ?? null);
                        $notifTitleLower = strtolower($notif->data['title'] ?? '');
                        $stIdFallback =
                            $notif->data['surat_tugas_id'] ?? ($notif->data['viewData']['surat_tugas_id'] ?? null);
                        if (!$notifUrl) {
                            if ($stIdFallback || str_contains($notifTitleLower, 'surat tugas')) {
                                $notifUrl = route(
                                    'mobile.surat-tugas.index',
                                    $stIdFallback ? ['surat_tugas_id' => $stIdFallback] : [],
                                );
                            } elseif (str_contains($notifTitleLower, 'lhk')) {
                                $notifUrl = route('mobile.lhk.index');
                            } elseif (
                                str_contains($notifTitleLower, 'izin') ||
                                str_contains($notifTitleLower, 'cuti') ||
                                str_contains($notifTitleLower, 'persetujuan')
                            ) {
                                $notifUrl = route('mobile.persetujuan');
                            } elseif (
                                str_contains($notifTitleLower, 'absen') ||
                                str_contains($notifTitleLower, 'presensi')
                            ) {
                                $notifUrl = route('mobile.riwayat');
                            }
                        }
                        $isFilamentUrl = $notifUrl && str_contains($notifUrl, '/admin');
                    @endphp
                    @if ($notifUrl)
                        <a href="{{ $notifUrl }}"
                            @if ($isFilamentUrl) target="_blank" rel="noopener" @else wire:navigate @endif
                            wire:click="markNotificationAsRead('{{ $notif->id }}')" @click="notifSheet = false"
                            class="block p-3 pr-10 rounded-2xl border cursor-pointer transition-colors {{ is_null($notif->read_at) ? 'bg-sky-50/80 dark:bg-sky-500/10 border-sky-200 dark:border-sky-500/30' : 'bg-zinc-50 dark:bg-zinc-950/60 border-zinc-200/70 dark:border-zinc-800' }}">
                            <div class="flex items-center justify-between gap-2">
                                <div class="text-xs font-bold text-zinc-900 dark:text-white">
                                    {{ $notif->data['title'] ?? 'Pemberitahuan' }}</div>
                                <i
                                    class="fa-solid {{ $isFilamentUrl ? 'fa-arrow-up-right-from-square' : 'fa-chevron-right' }} text-xs text-zinc-400"></i>
                            </div>
                            <p class="text-[13px] text-zinc-600 dark:text-zinc-400 mt-0.5">
                                {{ $notif->data['body'] ?? ($notif->data['message'] ?? '') }}</p>
                            <div class="text-[11px] text-zinc-400 mt-1">{{ $notif->created_at->diffForHumans() }}
                            </div>
                        </a>
                    @else
                        <div wire:click="markNotificationAsRead('{{ $notif->id }}')"
                            class="p-3 pr-10 rounded-2xl border cursor-pointer transition-colors {{ is_null($notif->read_at) ? 'bg-sky-50/80 dark:bg-sky-500/10 border-sky-200 dark:border-sky-500/30' : 'bg-zinc-50 dark:bg-zinc-950/60 border-zinc-200/70 dark:border-zinc-800' }}">
                            <div class="text-xs font-bold text-zinc-900 dark:text-white">
                                {{ $notif->data['title'] ?? 'Pemberitahuan' }}</div>
                            <p class="text-[13px] text-zinc-600 dark:text-zinc-400 mt-0.5">
                                {{ $notif->data['body'] ?? ($notif->data['message'] ?? '') }}</p>
                            <div class="text-[11px] text-zinc-400 mt-1">{{ $notif->created_at->diffForHumans() }}
                            </div>
                            @php
                                $stId =
                                    $notif->data['surat_tugas_id'] ??
                                    ($notif->data['viewData']['surat_tugas_id'] ?? null);
                                $sudahHadir = $stId
                                    ? \Illuminate\Support\Facades\DB::table('surat_tugas_user')
                                        ->where('surat_tugas_id', $stId)
                                        ->where('user_id', auth()->id())
                                        ->where('status_kehadiran', 'hadir')
                                        ->exists()
                                    : false;
                            @endphp
                            @if ($stId)
                                <div class="mt-2 flex flex-wrap items-center gap-2" @click.stop>
                                    @if (!$sudahHadir)
                                        <button type="button"
                                            @click.stop="$wire.konfirmasiSuratTugas({{ $stId }}, 'hadir', '{{ $notif->id }}')"
                                            class="px-3 py-1 rounded-lg bg-emerald-600 text-white text-[13px] font-semibold hover:bg-emerald-700 cursor-pointer">
                                            Konfirmasi Hadir
                                        </button>
                                    @else
                                        <span
                                            class="px-2.5 py-1 rounded-lg bg-emerald-100 dark:bg-emerald-500/20 text-emerald-700 dark:text-emerald-300 text-[13px] font-semibold">
                                            ✓ Sudah Konfirmasi Hadir
                                        </span>
                                    @endif
                                    <a href="{{ route('surat-tugas.cetak-pdf', ['suratTugas' => $stId]) }}"
                                        target="_blank" rel="noopener"
                                        class="px-2.5 py-1 rounded-lg bg-zinc-200 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-200 text-[13px] font-semibold">
                                        Lihat Surat
                                    </a>
                                    <a href="{{ route('surat-tugas.cetak-pdf', ['suratTugas' => $stId]) }}"
                                        target="_blank" rel="noopener"
                                        class="px-2.5 py-1 rounded-lg bg-zinc-200 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-200 text-[13px] font-semibold">
                                        Unduh / Print
                                    </a>
                                </div>
                            @endif
                        </div>
                    @endif
                    <button type="button" @click.stop.prevent="$wire.deleteNotification('{{ $notif->id }}')"
                        title="Hapus notifikasi" aria-label="Hapus notifikasi"
                        class="absolute top-2.5 right-2.5 w-7 h-7 rounded-lg flex items-center justify-center text-zinc-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-500/15 transition-colors cursor-pointer">
                        <i class="fa-regular fa-trash-can text-xs"></i>
                    </button>
                </div>
            @empty
                <div class="py-10 flex flex-col items-center justify-center gap-2 text-center text-xs text-zinc-400">
                    <div
                        class="w-12 h-12 rounded-2xl bg-zinc-100 dark:bg-zinc-800/80 flex items-center justify-center text-zinc-400">
                        <i class="fa-regular fa-bell-slash text-xl"></i>
                    </div>
                    <span class="font-medium">Belum ada notifikasi.</span>
                </div>
            @endforelse
        </div>

        <x-slot:footer>
            @if ($unreadNotifCount > 0)
                <button type="button" wire:click="markAllNotificationsAsRead"
                    class="px-3 py-2 rounded-xl bg-sky-500 hover:bg-sky-400 text-white text-xs font-bold transition-colors cursor-pointer">
                    Tandai Dibaca
                </button>
            @endif
            @if ($recentNotifications->isNotEmpty())
                <button type="button" wire:click="clearAllNotifications"
                    class="px-3 py-2 rounded-xl bg-rose-500/15 hover:bg-rose-500/25 text-rose-600 dark:text-rose-400 text-xs font-bold transition-colors cursor-pointer">
                    Bersihkan
                </button>
            @endif
            @if ($user->hasAnyRole(['super_admin', 'superadmin', 'admin']))
                <button type="button"
                    @click.prevent="notifModalOpen = false; $dispatch('sakti-confirm', { title: 'Hapus Tes Notifikasi', message: 'Hapus seluruh notifikasi TES (uji coba) di server untuk semua user? Notifikasi transaksi data tetap aman.', wireId: '{{ $this->getId() }}', method: 'clearGlobalNotifications', params: [] })"
                    class="px-3 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition-colors cursor-pointer">
                    Hapus Tes Notif
                </button>
            @endif
            <button type="button" @click="notifSheet = false"
                class="px-3.5 py-2 rounded-xl bg-zinc-200/80 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-200 text-xs font-bold cursor-pointer">
                Tutup
            </button>
        </x-slot:footer>
    </x-mobile.rhoe-modal>
