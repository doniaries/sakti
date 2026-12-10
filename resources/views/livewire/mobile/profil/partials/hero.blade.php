    <!-- Hero Biru Gradient Melengkung (Top Bar + Identitas Pegawai) -->
    <div
        class="-mx-5 -mt-5 mb-5 rounded-b-[28px] bg-gradient-to-br from-[#0F172A] via-[#0369A1] to-[#0284C7] px-5 pt-5 pb-7 text-white shadow-lg shadow-sky-950/20 relative isolate overflow-hidden">
        <x-mobile.logo-ornament />

        <!-- Top Bar -->
        <div class="flex items-center justify-between mb-4 relative z-10">
            <div>
                <h1 class="text-xl font-extrabold tracking-tight">Profil Pegawai</h1>
            </div>
            <div class="flex items-center space-x-2">
                <button type="button" wire:click="$set('showPasswordModal', true)"
                    class="h-8 px-2.5 rounded-xl bg-amber-400/20 hover:bg-amber-400/35 text-amber-100 transition inline-flex items-center gap-1.5 border border-amber-300/35 shadow-xs active:scale-95 cursor-pointer text-[11px] font-bold"
                    title="Ganti Password">
                    <i class="fa-solid fa-key text-[11px]"></i>
                    <span>Ganti Password</span>
                </button>
                <button type="button" @click="confirmLogout = true"
                    class="w-8 h-8 rounded-xl bg-rose-500/20 hover:bg-rose-500/35 text-rose-100 transition flex items-center justify-center border border-rose-300/30 shadow-xs active:scale-95 cursor-pointer"
                    title="Keluar dari Akun">
                    <i class="fa-solid fa-right-from-bracket text-xs"></i>
                </button>
            </div>
        </div>

        <div class="relative z-10 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-center space-x-4 min-w-0 flex-1" x-data="{
                cropOpen: false,
                imgSrc: '',
                imgEl: null,
                zoom: 1,
                rotation: 0,
                offsetX: 0,
                offsetY: 0,
                dragging: false,
                startX: 0,
                startY: 0,
                saving: false,
                openCropper(e) {
                    const file = e.target.files?.[0];
                    if (!file) return;
                    const reader = new FileReader();
                    reader.onload = (ev) => {
                        this.imgSrc = ev.target.result;
                        const img = new Image();
                        img.onload = () => {
                            this.imgEl = img;
                            this.zoom = 1;
                            this.rotation = 0;
                            this.offsetX = 0;
                            this.offsetY = 0;
                            this.cropOpen = true;
                            this.$nextTick(() => this.drawPreview());
                        };
                        img.src = this.imgSrc;
                    };
                    reader.readAsDataURL(file);
                    e.target.value = '';
                },
                startDrag(e) {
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
                endDrag() {
                    this.dragging = false;
                },
                drawPreview() {
                    const canvas = this.$refs.cropCanvas;
                    if (!canvas || !this.imgEl) return;
                    const size = 240;
                    canvas.width = size;
                    canvas.height = size;
                    const ctx = canvas.getContext('2d');
                    ctx.clearRect(0, 0, size, size);
                    ctx.save();
                    ctx.translate(size / 2 + this.offsetX, size / 2 + this.offsetY);
                    ctx.rotate((this.rotation * Math.PI) / 180);
                    const baseScale = Math.max(size / this.imgEl.width, size / this.imgEl.height);
                    const scale = baseScale * this.zoom;
                    ctx.drawImage(
                        this.imgEl,
                        (-this.imgEl.width * scale) / 2,
                        (-this.imgEl.height * scale) / 2,
                        this.imgEl.width * scale,
                        this.imgEl.height * scale
                    );
                    ctx.restore();
                },
                async saveCrop() {
                    if (!this.imgEl || this.saving) return;
                    this.saving = true;
                    const out = document.createElement('canvas');
                    const size = 512;
                    const ratio = size / 240;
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
                    ctx.drawImage(
                        this.imgEl,
                        (-this.imgEl.width * scale) / 2,
                        (-this.imgEl.height * scale) / 2,
                        this.imgEl.width * scale,
                        this.imgEl.height * scale
                    );
                    ctx.restore();
                    const dataUrl = out.toDataURL('image/jpeg', 0.9);
                    try {
                        await $wire.saveCroppedAvatar(dataUrl);
                        this.cropOpen = false;
                    } finally {
                        this.saving = false;
                    }
                },
                previewOpen: false
            }">
                <button type="button" @click="previewOpen = true" class="relative block cursor-pointer group shrink-0"
                    title="Lihat atau ubah foto profil (Maks. 2MB)">
                    <img src="{{ $user->avatar_image_url }}" alt="Avatar Pegawai"
                        class="w-16 h-16 rounded-full object-cover aspect-square border-2 border-white/40 shadow-lg shadow-black/20 group-hover:brightness-90 group-active:scale-95 transition">
                    <span
                        class="absolute -bottom-0.5 -right-0.5 w-6 h-6 rounded-full bg-sky-500 text-white border-2 border-white flex items-center justify-center text-xs shadow">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                            <path fill="#1D9BF0"
                                d="M22.25 12c0-1.43-.88-2.67-2.19-3.34.46-1.39.2-2.9-.81-3.91s-2.52-1.27-3.91-.81c-.66-1.31-1.91-2.19-3.34-2.19s-2.67.88-3.33 2.19c-1.4-.46-2.91-.2-3.92.81s-1.26 2.52-.8 3.91c-1.31.67-2.2 1.91-2.2 3.34s.89 2.67 2.2 3.34c-.46 1.39-.21 2.9.8 3.91s2.52 1.26 3.91.81c.67 1.31 1.91 2.19 3.34 2.19s2.68-.88 3.34-2.19c1.39.45 2.9.2 3.91-.81s1.27-2.52.81-3.91c1.31-.67 2.19-1.91 2.19-3.34z" />
                            <path fill="#FFFFFF"
                                d="M10.5 16.5l-3.5-3.5 1.41-1.41L10.5 13.67l5.59-5.59L17.5 9.5l-7 7z" />
                        </svg>
                    </span>
                </button>
                <input type="file" x-ref="avatarInput" @change="openCropper($event)" class="hidden" accept="image/*">

                <template x-teleport="body">
                    <div x-show="previewOpen" x-cloak @keydown.escape.window="previewOpen = false"
                        class="fixed inset-0 z-[100] bg-slate-900/75 backdrop-blur-xs flex items-center justify-center p-4"
                        @click.self="previewOpen = false">
                        <div
                            class="w-full max-w-xs rounded-3xl bg-white dark:bg-slate-900 p-5 shadow-2xl space-y-4 text-center">
                            <div class="flex items-center justify-between">
                                <h3 class="text-sm font-extrabold text-slate-800 dark:text-slate-100">Foto Profil</h3>
                                <button type="button" @click="previewOpen = false"
                                    class="w-8 h-8 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-500 flex items-center justify-center">
                                    <i class="fa-solid fa-xmark text-xs"></i>
                                </button>
                            </div>
                            <img src="{{ $user->avatar_image_url }}" alt="Preview Foto Profil"
                                class="w-52 h-52 mx-auto rounded-2xl object-cover border border-slate-200 dark:border-slate-700 shadow-md">
                            <div class="grid grid-cols-2 gap-2.5">
                                <button type="button" @click="previewOpen = false"
                                    class="h-10 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-xs font-bold">
                                    Tutup
                                </button>
                                <button type="button" @click="previewOpen = false; $refs.avatarInput.click()"
                                    class="h-10 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold flex items-center justify-center gap-1.5">
                                    <i class="fa-solid fa-camera text-[13px]"></i>
                                    <span>Ganti Foto</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </template>

                <template x-teleport="body">
                    <div x-show="cropOpen" x-cloak @keydown.escape.window="cropOpen = false"
                        class="fixed inset-0 z-[100] bg-slate-900/70 backdrop-blur-xs flex items-end sm:items-center justify-center p-4"
                        @click.self="cropOpen = false">
                        <div class="w-full max-w-sm rounded-3xl bg-white p-5 shadow-2xl space-y-4">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h3 class="text-sm font-extrabold text-slate-800">Edit &amp; Crop Foto Profil</h3>
                                    <p class="text-[13px] text-slate-500">Geser foto atau atur zoom agar pas di tengah
                                    </p>
                                </div>
                                <button type="button" @click="cropOpen = false"
                                    class="w-8 h-8 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center cursor-pointer">
                                    <i class="fa-solid fa-xmark text-xs"></i>
                                </button>
                            </div>

                            <div class="flex justify-center">
                                <div class="relative w-[240px] h-[240px] rounded-full overflow-hidden border-4 border-sky-500/30 shadow-inner bg-slate-900 touch-none cursor-grab active:cursor-grabbing"
                                    @mousedown="startDrag($event)" @mousemove.window="onDrag($event)"
                                    @mouseup.window="endDrag()" @touchstart.prevent="startDrag($event)"
                                    @touchmove.prevent="onDrag($event)" @touchend="endDrag()">
                                    <canvas x-ref="cropCanvas" class="w-[240px] h-[240px] block"></canvas>
                                </div>
                            </div>

                            <div class="space-y-2">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="text-xs font-bold text-slate-600 shrink-0"><i
                                            class="fa-solid fa-magnifying-glass-plus mr-1 text-sky-600"></i>Zoom</span>
                                    <input type="range" min="1" max="3" step="0.05"
                                        x-model.number="zoom" @input="drawPreview()"
                                        class="w-full accent-sky-600 cursor-pointer">
                                    <button type="button" @click="rotation = (rotation + 90) % 360; drawPreview()"
                                        class="px-2.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold shrink-0 cursor-pointer"
                                        title="Putar 90°">
                                        <i class="fa-solid fa-rotate-right"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 pt-1">
                                <button type="button" @click="cropOpen = false"
                                    class="flex-1 py-2.5 rounded-2xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">
                                    Batal
                                </button>
                                <button type="button" @click="saveCrop()" :disabled="saving"
                                    class="flex-1 py-2.5 rounded-2xl bg-sky-600 hover:bg-sky-700 disabled:opacity-50 text-white text-xs font-bold shadow-md shadow-sky-600/25 cursor-pointer">
                                    <span x-show="!saving">Simpan Foto</span>
                                    <span x-show="saving"><i
                                            class="fa-solid fa-spinner fa-spin mr-1"></i>Menyimpan...</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </template>

                <div class="flex-1 min-w-0">
                    @php
                        $namaLengkap = $user->name;
                        if ($user->gelar_depan && stripos($namaLengkap, $user->gelar_depan) === false) {
                            $namaLengkap = $user->gelar_depan . ' ' . $namaLengkap;
                        }
                        if ($user->gelar_belakang && stripos($namaLengkap, $user->gelar_belakang) === false) {
                            $namaLengkap .= ', ' . $user->gelar_belakang;
                        }
                    @endphp
                    <h2 class="text-base font-extrabold truncate tracking-tight text-white drop-shadow-xs">
                        {{ trim($namaLengkap) }}
                    </h2>
                    <div class="text-xs font-semibold text-sky-200 mt-0.5 truncate">
                        {{ $user->isPegawaiWajibAbsen() ? $user->jabatan->nama ?? 'Pegawai' : 'Super Administrator Sistem' }}
                    </div>
                    <div class="flex items-center gap-1.5 text-xs text-sky-100 font-mono mt-1 font-medium"
                        x-data="{ copiedNip: false }">
                        <span class="text-amber-300 font-bold">#</span>
                        <span class="truncate">NIP: {{ $user->nip ?? '-' }}</span>
                        @if ($user->nip)
                            <button type="button"
                                @click="navigator.clipboard?.writeText('{{ $user->nip }}'); copiedNip = true; setTimeout(() => copiedNip = false, 1500)"
                                class="px-1.5 py-0.5 rounded-md bg-white/15 hover:bg-white/25 text-xs text-white transition cursor-pointer shrink-0"
                                title="Salin NIP">
                                <i class="fa-regular"
                                    :class="copiedNip ? 'fa-circle-check text-emerald-300' : 'fa-copy'"></i>
                            </button>
                        @endif
                    </div>
                    <div class="flex items-center gap-1.5 text-[13px] text-sky-100/90 font-mono mt-0.5"
                        x-data="{ copiedEmail: false }">
                        <i class="fa-solid fa-envelope text-sky-300 text-xs"></i>
                        <span class="truncate">{{ $user->email }}</span>
                        <button type="button"
                            @click="navigator.clipboard?.writeText('{{ $user->email }}'); copiedEmail = true; setTimeout(() => copiedEmail = false, 1500)"
                            class="px-1.5 py-0.5 rounded-md bg-white/15 hover:bg-white/25 text-xs text-white transition cursor-pointer shrink-0"
                            title="Salin Email">
                            <i class="fa-regular"
                                :class="copiedEmail ? 'fa-circle-check text-emerald-300' : 'fa-copy'"></i>
                        </button>
                    </div>
                    @php
                        $heroNik = $user->nik
                            ? (str_contains(strtoupper((string) $user->nik), 'E')
                                ? number_format((float) $user->nik, 0, '', '')
                                : $user->nik)
                            : null;
                        $heroKk = $user->no_kk
                            ? (str_contains(strtoupper((string) $user->no_kk), 'E')
                                ? number_format((float) $user->no_kk, 0, '', '')
                                : $user->no_kk)
                            : null;
                    @endphp
                    @if ($heroNik)
                        <div class="flex items-center gap-1.5 text-[13px] text-sky-100/90 font-mono mt-0.5"
                            x-data="{ copiedHeroNik: false }">
                            <i class="fa-solid fa-id-card text-sky-300 text-xs"></i>
                            <span class="truncate">NIK: {{ $heroNik }}</span>
                            <button type="button"
                                @click="navigator.clipboard?.writeText('{{ $heroNik }}'); copiedHeroNik = true; setTimeout(() => copiedHeroNik = false, 1500)"
                                class="px-1.5 py-0.5 rounded-md bg-white/15 hover:bg-white/25 text-xs text-white transition cursor-pointer shrink-0"
                                title="Salin NIK">
                                <i class="fa-regular"
                                    :class="copiedHeroNik ? 'fa-circle-check text-emerald-300' : 'fa-copy'"></i>
                            </button>
                        </div>
                    @endif
                    @if ($heroKk)
                        <div class="flex items-center gap-1.5 text-[13px] text-sky-100/90 font-mono mt-0.5"
                            x-data="{ copiedHeroKk: false }">
                            <i class="fa-solid fa-house-user text-sky-300 text-xs"></i>
                            <span class="truncate">KK: {{ $heroKk }}</span>
                            <button type="button"
                                @click="navigator.clipboard?.writeText('{{ $heroKk }}'); copiedHeroKk = true; setTimeout(() => copiedHeroKk = false, 1500)"
                                class="px-1.5 py-0.5 rounded-md bg-white/15 hover:bg-white/25 text-xs text-white transition cursor-pointer shrink-0"
                                title="Salin No. KK">
                                <i class="fa-regular"
                                    :class="copiedHeroKk ? 'fa-circle-check text-emerald-300' : 'fa-copy'"></i>
                            </button>
                        </div>
                    @endif
                    @php
                        $golHero =
                            $user->riwayatGolongan->firstWhere('is_golongan_terakhir', true) ??
                            $user->riwayatGolongan->first();
                    @endphp
                    <div class="flex flex-wrap items-center gap-1.5 mt-1.5">
                        @if ($golHero)
                            <span
                                class="px-2 py-0.5 rounded-full bg-amber-400/20 border border-amber-300/30 text-xs font-bold text-amber-200">
                                {{ $golHero->golongan?->value ?? $golHero->golongan }}{{ $golHero->nama_pangkat ? ' • ' . $golHero->nama_pangkat : '' }}
                            </span>
                        @endif
                        <span
                            class="px-2 py-0.5 rounded-full bg-white/15 text-xs font-bold uppercase text-emerald-200">
                            {{ $user->status_kerja ?? 'WFO' }}
                        </span>
                        <span class="px-2 py-0.5 rounded-full bg-white/10 text-xs font-medium text-sky-100">
                            {{ $user->jadwalKerja->nama ?? 'Jadwal Reguler' }}
                        </span>
                    </div>
                </div>
            </div>

            @if ($user->isPegawaiWajibAbsen())
                <div
                    class="pt-3 border-t border-white/15 md:pt-0 md:border-t-0 md:border-l md:border-white/20 md:pl-5 grid grid-cols-2 md:grid-cols-1 gap-2 md:w-64 shrink-0 text-[13px]">
                    <div class="bg-white/10 rounded-xl px-3 py-2 border border-white/10">
                        <div class="text-sky-200/80 text-xs">Bidang Dinas</div>
                        <div class="font-bold text-white truncate">{{ $user->bidang->nama ?? 'Kepala Dinas' }}</div>
                    </div>
                    <div class="bg-white/10 rounded-xl px-3 py-2 border border-white/10">
                        <div class="text-sky-200/80 text-xs">Atasan</div>
                        <div class="font-bold text-white truncate">{{ $user->atasan->name ?? 'Pimpinan' }}</div>
                    </div>
                </div>
            @endif
        </div>

        <!-- Status Izin Perangkat (Khusus Aplikasi Android) -->
        <div x-data="{
            isNative: !!window.SaktiNative,
            perms: window.__saktiPerms || { location: false, notification: false, battery: false, biometricEnabled: true, biometricSupported: true }
        }" x-show="isNative" x-cloak
            @sakti-device-permissions.window="perms = $event.detail || perms"
            class="mt-3 pt-3 border-t border-white/15 relative z-10">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold uppercase tracking-wider text-sky-100">Status Izin Perangkat</span>
                <button type="button" @click="window.SaktiNative?.postMessage('open_app_settings')"
                    class="px-2.5 py-1 rounded-full bg-white/15 hover:bg-white/25 text-white text-xs font-bold cursor-pointer">
                    <i class="fa-solid fa-gear mr-1"></i>Pengaturan
                </button>
            </div>
            <div class="grid grid-cols-3 gap-1.5 text-xs">
                <div class="rounded-xl px-2 py-1.5 text-center font-bold"
                    :class="perms.location ? 'bg-emerald-500/25 text-emerald-100' : 'bg-rose-500/30 text-rose-100'">
                    <i class="fa-solid fa-location-dot block mb-0.5"></i>
                    <span x-text="perms.location ? 'GPS Aktif' : 'GPS Mati'"></span>
                </div>
                <div class="rounded-xl px-2 py-1.5 text-center font-bold"
                    :class="perms.notification ? 'bg-emerald-500/25 text-emerald-100' : 'bg-rose-500/30 text-rose-100'">
                    <i class="fa-solid fa-bell block mb-0.5"></i>
                    <span x-text="perms.notification ? 'Notif Aktif' : 'Notif Mati'"></span>
                </div>
                <div class="rounded-xl px-2 py-1.5 text-center font-bold"
                    :class="perms.battery ? 'bg-emerald-500/25 text-emerald-100' : 'bg-amber-500/30 text-amber-100'">
                    <i class="fa-solid fa-battery-full block mb-0.5"></i>
                    <span x-text="perms.battery ? 'Bg Bebas' : 'Bg Terbatas'"></span>
                </div>
            </div>
            <div x-show="perms.biometricSupported !== false"
                class="mt-2 rounded-xl bg-white/10 px-3 py-2 flex items-center justify-between gap-2 text-[13px]">
                <div class="flex items-center gap-2 text-white font-semibold">
                    <i class="fa-solid fa-fingerprint text-sky-200"></i>
                    <span>Masuk Sidik Jari</span>
                </div>
                <button type="button"
                    @click="const next = !(perms.biometricEnrolled && perms.biometricEnabled); window.SaktiNative?.postMessage(JSON.stringify({ action: 'set_biometric', enabled: next }))"
                    class="relative inline-flex h-5 w-9 shrink-0 cursor-pointer rounded-full transition-colors duration-200"
                    :class="(perms.biometricEnrolled && perms.biometricEnabled) ? 'bg-emerald-400' : 'bg-white/25'">
                    <span
                        class="inline-block h-4 w-4 transform rounded-full bg-white shadow transition duration-200 mt-0.5"
                        :class="(perms.biometricEnrolled && perms.biometricEnabled) ? 'translate-x-4 ml-0.5' : 'translate-x-0.5'"></span>
                </button>
            </div>
        </div>

        <!-- Upload Progress & Status Alert -->
        <div wire:loading wire:target="new_avatar" class="mt-3 relative z-10">
            <div
                class="bg-black/40 backdrop-blur-md rounded-2xl p-2.5 border border-white/15 flex items-center space-x-2.5 text-xs text-amber-200">
                <i class="fa-solid fa-spinner fa-spin text-sm text-amber-300"></i>
                <div class="flex-1">
                    <div class="flex justify-between text-[13px] font-bold mb-1">
                        <span>Mengunggah foto...</span>
                        <span>Maks. 2MB</span>
                    </div>
                    <div class="w-full bg-white/20 rounded-full h-1.5 overflow-hidden">
                        <div class="bg-amber-400 h-1.5 rounded-full animate-pulse w-full"></div>
                    </div>
                </div>
            </div>
        </div>
        @error('new_avatar')
            <div
                class="mt-2 text-[13px] font-bold text-rose-300 bg-rose-950/40 px-3 py-1.5 rounded-xl border border-rose-500/30">
                <i class="fa-solid fa-circle-exclamation mr-1"></i>{{ $message }}
            </div>
        @enderror
    </div>
