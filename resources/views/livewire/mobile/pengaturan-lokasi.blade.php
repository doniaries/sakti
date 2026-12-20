<div class="p-4 pb-24 flex flex-col min-h-screen bg-slate-50" x-data="{
    map: null,
    marker: null,
    circle: null,
    lat: {{ $latitude_kantor }},
    lng: {{ $longitude_kantor }},
    radiusValue: {{ $radius_meter }},
    currentCoordsText: '{{ $latitude_kantor }}, {{ $longitude_kantor }}',
    detectingGps: false,
    saving: false,
    presetName: '',
    savedPresets: JSON.parse(localStorage.getItem('sakti_saved_office_locations') || '[]'),

    savePreset() {
        const name = (this.presetName || '').trim() || ('Lokasi ' + (this.savedPresets.length + 1));
        this.savedPresets.unshift({
            name: name,
            lat: Number(this.lat),
            lng: Number(this.lng),
            radius: Number(this.radiusValue)
        });
        localStorage.setItem('sakti_saved_office_locations', JSON.stringify(this.savedPresets));
        this.presetName = '';
    },

    applyPreset(p) {
        this.lat = Number(p.lat);
        this.lng = Number(p.lng);
        this.radiusValue = Number(p.radius || 50);
        this.currentCoordsText = `${this.lat.toFixed(6)}, ${this.lng.toFixed(6)}`;
        $wire.set('latitude_kantor', this.lat);
        $wire.set('longitude_kantor', this.lng);
        $wire.set('radius_meter', this.radiusValue);
        if (this.marker) this.marker.setLatLng([this.lat, this.lng]);
        if (this.circle) {
            this.circle.setLatLng([this.lat, this.lng]);
            this.circle.setRadius(this.radiusValue);
        }
        if (this.map) this.map.setView([this.lat, this.lng], 17);
    },

    deletePreset(idx) {
        this.savedPresets.splice(idx, 1);
        localStorage.setItem('sakti_saved_office_locations', JSON.stringify(this.savedPresets));
    },

    init() {
        this.waitForLeaflet();
        Livewire.on('radius-updated', (data) => {
            this.radiusValue = data.radius;
            if (this.circle) {
                this.circle.setRadius(data.radius);
            }
        });
    },

    waitForLeaflet() {
        let count = 0;
        const timer = setInterval(() => {
            count++;
            if (window.L && typeof window.L.map === 'function') {
                clearInterval(timer);
                this.initLeafletMap();
            } else if (count > 40) {
                clearInterval(timer);
            }
        }, 100);
    },

    initLeafletMap() {
        const el = document.getElementById('mapContainer');
        if (!el || !window.L) return;

        if (this.map) {
            try { this.map.remove(); } catch (e) {}
        }

        const fallback = document.getElementById('mapLoadingFallback');
        if (fallback) fallback.style.display = 'none';

        this.map = L.map('mapContainer', {
            center: [this.lat, this.lng],
            zoom: 17,
            zoomControl: false,
            scrollWheelZoom: false,
        });

        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap'
        }).addTo(this.map);

        L.control.zoom({ position: 'bottomright' }).addTo(this.map);

        const customPinIcon = L.divIcon({
            className: 'custom-leaflet-pin',
            html: `
                    <div style='position: relative; width: 34px; height: 34px; display: flex; align-items: center; justify-content: center;'>
                        <div style='position: absolute; width: 32px; height: 32px; background: #0284c7; border: 3px solid #ffffff; border-radius: 50%; box-shadow: 0 4px 12px rgba(0,0,0,0.35); display: flex; align-items: center; justify-content: center; color: white; font-size: 14px;'>
                            <i class='fa-solid fa-building'></i>
                        </div>
                        <div style='position: absolute; bottom: -6px; width: 8px; height: 8px; background: #0284c7; transform: rotate(45deg);'></div>
                    </div>
                `,
            iconSize: [34, 40],
            iconAnchor: [17, 36],
            popupAnchor: [0, -36]
        });

        this.marker = L.marker([this.lat, this.lng], {
            draggable: true,
            icon: customPinIcon
        }).addTo(this.map);

        this.marker.bindPopup('<b>Titik Pusat Kantor</b><br>Geser pin untuk memindahkan titik.').openPopup();

        this.circle = L.circle([this.lat, this.lng], {
            color: '#0284c7',
            fillColor: '#38bdf8',
            fillOpacity: 0.25,
            weight: 2,
            radius: this.radiusValue
        }).addTo(this.map);

        this.marker.on('dragend', (e) => {
            const pos = e.target.getLatLng();
            this.updatePosition(pos.lat, pos.lng);
        });

        this.map.on('click', (e) => {
            this.updatePosition(e.latlng.lat, e.latlng.lng);
        });

        setTimeout(() => { if (this.map) this.map.invalidateSize(); }, 200);
        setTimeout(() => { if (this.map) this.map.invalidateSize(); }, 600);
    },

    updatePosition(newLat, newLng) {
        this.lat = parseFloat(newLat.toFixed(6));
        this.lng = parseFloat(newLng.toFixed(6));
        this.currentCoordsText = this.lat + ', ' + this.lng;

        if (this.marker) this.marker.setLatLng([this.lat, this.lng]);
        if (this.circle) this.circle.setLatLng([this.lat, this.lng]);
        if (this.map) this.map.panTo([this.lat, this.lng]);

        $wire.set('latitude_kantor', this.lat);
        $wire.set('longitude_kantor', this.lng);
    },

    updateRadius(val) {
        this.radiusValue = parseInt(val);
        if (this.circle) this.circle.setRadius(this.radiusValue);
        $wire.set('radius_meter', this.radiusValue);
    },

    onRadiusSliderChange() {
        const r = parseInt(this.radiusValue);
        if (this.circle) this.circle.setRadius(r);
        $wire.set('radius_meter', r);
    },

    detectMyGps() {
        if (!navigator.geolocation) {
            window.dispatchEvent(new CustomEvent('notify', { detail: { type: 'warning', title: 'GPS Tidak Didukung', message: 'Browser Anda tidak mendukung deteksi lokasi Geolocation.' } }));
            return;
        }

        this.detectingGps = true;
        let bestPos = null;
        let watchId = null;
        let settled = false;

        const finishWatch = () => {
            if (settled) return;
            settled = true;
            clearTimeout(timer);
            if (watchId !== null) {
                navigator.geolocation.clearWatch(watchId);
                watchId = null;
            }
            this.detectingGps = false;
            if (bestPos) {
                this.updatePosition(bestPos.coords.latitude, bestPos.coords.longitude);
                if (this.map) {
                    this.map.setView([this.lat, this.lng], 18);
                    this.map.invalidateSize();
                }
                const acc = bestPos.coords.accuracy ? Math.round(bestPos.coords.accuracy) : '-';
                window.dispatchEvent(new CustomEvent('notify', { detail: { type: 'success', title: 'Lokasi Terdeteksi', message: `Koordinat diperbarui (akurasi ±${acc}m).` } }));
            }
        };

        const timer = setTimeout(finishWatch, 8000);

        watchId = navigator.geolocation.watchPosition(
            (pos) => {
                if (!bestPos || (pos.coords.accuracy && pos.coords.accuracy < (bestPos.coords.accuracy || 9999))) {
                    bestPos = pos;
                    this.updatePosition(pos.coords.latitude, pos.coords.longitude);
                    if (this.map) {
                        this.map.setView([this.lat, this.lng], 18);
                        this.map.invalidateSize();
                    }
                }
                if (pos.coords.accuracy && pos.coords.accuracy <= 15) {
                    finishWatch();
                }
            },
            (err) => {
                if (bestPos) {
                    finishWatch();
                    return;
                }
                settled = true;
                clearTimeout(timer);
                if (watchId !== null) navigator.geolocation.clearWatch(watchId);
                this.detectingGps = false;
                window.dispatchEvent(new CustomEvent('notify', { detail: { type: 'error', title: 'Gagal Mendeteksi GPS', message: 'Gagal mendeteksi GPS perangkat: ' + err.message } }));
            }, { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
        );
    },

    saveLocationSettings() {
        this.saving = true;
        $wire.simpanLokasi().then(() => {
            this.saving = false;
        }).catch(() => {
            this.saving = false;
        });
    }
}">
    <!-- Top Navigation -->
    <div class="flex items-center justify-between mb-3.5 pt-1">
        <a href="{{ route('mobile.absensi') }}" wire:navigate
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white text-slate-700 border border-slate-200/90 shadow-xs text-xs font-bold transition-transform duration-150 ease-out active:scale-[0.96]">
            <i class="fa-solid fa-arrow-left text-[13px] text-sky-600"></i>
            <span>Kembali ke Presensi</span>
        </a>
        <span
            class="px-2.5 py-1 rounded-full text-xs font-extrabold uppercase tracking-wider bg-amber-100 text-amber-800 border border-amber-300 shadow-xs flex items-center">
            <i class="fa-solid fa-shield-halved mr-1 text-amber-600"></i>
            <span>Khusus Admin</span>
        </span>
    </div>

    <!-- Page Title & Guidance -->
    <div class="mb-3">
        <h1 class="text-lg font-black text-slate-800 tracking-tight leading-tight">Pengaturan Lokasi & Geofence</h1>
        <p class="text-xs text-slate-500 font-medium mt-0.5">Geser pin pada peta atau klik tombol GPS untuk
            mengkalibrasi titik pusat presensi kantor.</p>
    </div>

    <div x-data="{ lokasiTab: 'kantor' }" @set-lokasi-tab.window="lokasiTab = $event.detail">
        <div class="grid grid-cols-2 gap-1.5 p-1 rounded-2xl bg-slate-100 dark:bg-zinc-800 mb-4">
            <button type="button" @click="lokasiTab = 'kantor'; $dispatch('set-lokasi-tab', 'kantor')"
                :class="lokasiTab === 'kantor' ? 'bg-white dark:bg-zinc-900 text-sky-700 shadow-xs' : 'text-slate-500'"
                class="py-2 rounded-xl text-xs font-extrabold cursor-pointer transition">
                Kantor Utama
            </button>
            <button type="button" @click="lokasiTab = 'tambahan'; $dispatch('set-lokasi-tab', 'tambahan')"
                :class="lokasiTab === 'tambahan' ? 'bg-white dark:bg-zinc-900 text-sky-700 shadow-xs' : 'text-slate-500'"
                class="py-2 rounded-xl text-xs font-extrabold cursor-pointer transition">
                Lokasi Tambahan / Acara
            </button>
        </div>

        <div x-show="lokasiTab === 'kantor'" x-cloak>
    <!-- MAP CONTAINER CARD -->
    <div class="bg-white rounded-3xl p-3 shadow-sm border border-slate-200/90 mb-4 relative overflow-hidden">
        <!-- Floating GPS & Titik Asli Action Button -->
        <div class="absolute top-5 right-5 z-[500] flex items-center gap-1.5">
            <button type="button" wire:click="kembalikanTitikAsli"
                class="px-2.5 py-1.5 rounded-xl bg-white/95 backdrop-blur-md text-slate-700 hover:text-slate-900 border border-slate-200 shadow-md font-extrabold text-xs flex items-center gap-1 active:scale-95 transition cursor-pointer"
                title="Kembalikan ke titik koordinat resmi kantor">
                <i class="fa-solid fa-rotate-left text-slate-500"></i>
                <span>Titik Asli</span>
            </button>
            <button type="button" @click="detectMyGps()" :disabled="detectingGps"
                class="px-3 py-1.5 rounded-xl bg-white/95 backdrop-blur-md text-sky-700 hover:text-sky-800 border border-slate-200 shadow-md font-extrabold text-xs flex items-center gap-1.5 transition-transform duration-150 ease-out active:scale-[0.96] disabled:scale-100 cursor-pointer">
                <i class="fa-solid fa-location-crosshairs text-sky-600" :class="detectingGps ? 'animate-spin' : ''"></i>
                <span x-text="detectingGps ? 'Membaca GPS...' : 'Gunakan Posisi Saya'">Gunakan Posisi Saya</span>
            </button>
        </div>

        <!-- The Leaflet Map Element with Explicit Height & Isolation -->
        <div id="mapContainer" style="height: 280px; width: 100%; min-height: 280px; position: relative; z-index: 10;"
            class="w-full rounded-2xl overflow-hidden border border-slate-200 bg-slate-100" wire:ignore>
            <!-- Loading Indicator Placeholder -->
            <div id="mapLoadingFallback"
                class="absolute inset-0 flex flex-col items-center justify-center text-slate-400 bg-slate-100/90 z-0">
                <i class="fa-solid fa-map-location-dot fa-bounce text-3xl text-sky-500 mb-2"></i>
                <span class="text-xs font-bold text-slate-600">Memuat Peta Satelit / OpenStreetMap...</span>
            </div>
        </div>

        <!-- Coordinates & Live Status Strip -->
        <div class="mt-2.5 pt-2 border-t border-slate-100 flex items-center justify-between text-[13px]">
            <div class="flex items-center space-x-1.5 text-slate-600 min-w-0 pr-2">
                <i class="fa-solid fa-map-pin text-rose-500 text-xs shrink-0"></i>
                <span class="font-bold text-slate-700 font-mono truncate"
                    x-text="currentCoordsText">{{ $latitude_kantor }}, {{ $longitude_kantor }}</span>
            </div>
            <div class="flex items-center space-x-1 text-sky-700 font-bold shrink-0">
                <i class="fa-solid fa-circle-dot text-xs text-sky-500"></i>
                <span>Radius <span x-text="radiusValue">{{ $radius_meter }}</span> m</span>
            </div>
        </div>
        <div class="mt-2 grid grid-cols-2 gap-2">
            <div>
                <label class="block text-[10px] font-bold text-slate-500 mb-1">Latitude</label>
                <input type="number" step="any" x-model.number="lat" @change="updatePosition(Number(lat), Number(lng))"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-mono focus:ring-2 focus:ring-sky-500 outline-none">
            </div>
            <div>
                <label class="block text-[10px] font-bold text-slate-500 mb-1">Longitude</label>
                <input type="number" step="any" x-model.number="lng" @change="updatePosition(Number(lat), Number(lng))"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-mono focus:ring-2 focus:ring-sky-500 outline-none">
            </div>
        </div>
    </div>

    <!-- CONFIGURATION FORM -->
    <div class="bg-white rounded-3xl p-4 shadow-sm border border-slate-200/90 space-y-4">
        <!-- Quick Radius Selector -->
        <div>
            <div class="flex items-center justify-between mb-2">
                <label class="text-xs font-bold text-slate-700 flex items-center gap-1.5">
                    <i class="fa-solid fa-bullseye text-sky-600"></i>
                    <span>Radius Geofencing Presensi</span>
                </label>
                <span class="text-xs font-black font-mono text-sky-700"
                    x-text="radiusValue + ' Meter'">{{ $radius_meter }} Meter</span>
            </div>

            <div class="grid grid-cols-5 gap-1.5 mb-2.5">
                <template x-for="r in [5, 10, 15, 25, 50]" :key="r">
                    <button type="button" @click="updateRadius(r)"
                        class="py-1.5 rounded-xl text-xs font-extrabold border transition-transform duration-150 ease-out active:scale-[0.96] cursor-pointer text-center"
                        :class="Number(radiusValue) === r ?
                            'bg-sky-600 text-white border-sky-600 shadow-xs' :
                            'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'">
                        <span x-text="r + 'm'"></span>
                    </button>
                </template>
            </div>

            <!-- Custom Radius Slider & Input Manual -->
            <div class="flex items-center gap-2.5">
                <input type="range" min="1" max="200" step="1" x-model.number="radiusValue"
                    @input="onRadiusSliderChange()" class="flex-1 accent-sky-600 cursor-pointer">
                <div class="flex items-center gap-1 shrink-0">
                    <input type="number" min="1" max="5000" x-model.number="radiusValue"
                        @input="onRadiusSliderChange()"
                        class="w-16 px-2 py-1 text-xs font-bold font-mono text-center bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:border-sky-500">
                    <span class="text-[13px] font-bold text-slate-500">m</span>
                </div>
            </div>
        </div>

        <!-- Alamat Kantor Resmi -->
        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1 flex items-center gap-1.5">
                <i class="fa-solid fa-building text-sky-600"></i>
                <span>Nama Gedung / Alamat Kantor</span>
            </label>
            <input type="text" wire:model="alamat_kantor"
                class="w-full px-3 py-2 bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 rounded-xl text-xs font-medium text-slate-800 placeholder-slate-400 focus:outline-none focus:border-sky-500 focus:ring-4 focus:ring-sky-500/10 transition"
                placeholder="Gedung Bersama Lt. III, Jl. Prof. M. Yamin...">
            @error('alamat_kantor')
                <span class="text-rose-500 text-xs mt-1 block font-semibold">{{ $message }}</span>
            @enderror
        </div>

        <!-- Lokasi Tersimpan (Preset Simulasi) -->
        <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200/90 space-y-2.5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-extrabold text-slate-800 flex items-center gap-1.5">
                    <i class="fa-solid fa-bookmark text-sky-600"></i>
                    <span>Lokasi Tersimpan (Preset)</span>
                </span>
                <span class="text-xs font-bold text-slate-400" x-text="savedPresets.length + ' lokasi'"></span>
            </div>
            <div class="flex items-center gap-2">
                <input type="text" x-model="presetName" placeholder="Nama lokasi (mis. Kantor / Rumah)..."
                    class="flex-1 px-3 py-1.5 bg-white border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:border-sky-500">
                <button type="button" @click="savePreset()"
                    class="px-3 py-1.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold shrink-0 active:scale-95 transition cursor-pointer">
                    Simpan
                </button>
            </div>
            <template x-if="savedPresets.length > 0">
                <div class="space-y-1.5 max-h-40 overflow-y-auto pt-1">
                    <template x-for="(p, idx) in savedPresets" :key="idx">
                        <div class="flex items-center justify-between gap-2 px-2.5 py-2 rounded-xl bg-white border border-slate-200/80 text-xs">
                            <div class="min-w-0">
                                <div class="font-bold text-slate-800 truncate" x-text="p.name"></div>
                                <div class="text-xs text-slate-400 font-mono truncate" x-text="`${Number(p.lat).toFixed(5)}, ${Number(p.lng).toFixed(5)} (${p.radius}m)`"></div>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <button type="button" @click="applyPreset(p)"
                                    class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 font-bold text-[13px] hover:bg-emerald-100 cursor-pointer">
                                    Pakai
                                </button>
                                <button type="button" @click="deletePreset(idx)" title="Hapus"
                                    class="w-6 h-6 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center text-xs hover:bg-rose-100 cursor-pointer">
                                    <i class="fa-solid fa-xmark"></i>
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </template>
        </div>

        <!-- Mode Simulasi Bypass Geofence Toggle -->
        <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200/90 flex items-center justify-between">
            <div class="pr-3">
                <span class="text-xs font-extrabold text-slate-800 block">Mode Simulasi Bebas Lokasi</span>
                <span class="text-xs text-slate-500 block leading-tight mt-0.5">Izinkan presensi tanpa batasan
                    radius geofencing kantor saat uji coba admin.</span>
            </div>
            <button type="button" wire:click="toggleSimulasi"
                class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none {{ $mode_simulasi ? 'bg-sky-600' : 'bg-slate-300' }}">
                <span
                    class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow-md ring-0 transition duration-200 ease-in-out {{ $mode_simulasi ? 'translate-x-5' : 'translate-x-0' }}"></span>
            </button>
        </div>

        @if ($mode_simulasi)
            <div class="p-3.5 rounded-2xl bg-amber-50 border border-amber-200 space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <div class="text-xs font-extrabold text-amber-800">Simulasi Jam Aktif Server</div>
                        <div class="text-xs text-amber-700/80">Kosongkan untuk memakai jam server asli.</div>
                    </div>
                    <div class="w-28 shrink-0">
                        <x-mobile.time-picker wire:model="simulasi_jam_aktif"
                            buttonClass="w-full rounded-xl border border-amber-300 bg-white px-3 py-1.5 text-xs font-mono font-bold text-slate-800" />
                    </div>
                </div>
                <div class="flex flex-wrap gap-1.5">
                    <button type="button" wire:click="$set('simulasi_jam_aktif', '07:25')" class="px-2.5 py-1 rounded-lg bg-white border border-amber-300 text-xs font-bold text-amber-800 hover:bg-amber-100">07:25 Masuk</button>
                    <button type="button" wire:click="$set('simulasi_jam_aktif', '08:05')" class="px-2.5 py-1 rounded-lg bg-white border border-amber-300 text-xs font-bold text-amber-800 hover:bg-amber-100">08:05 Terlambat</button>
                    <button type="button" wire:click="$set('simulasi_jam_aktif', '16:05')" class="px-2.5 py-1 rounded-lg bg-white border border-amber-300 text-xs font-bold text-amber-800 hover:bg-amber-100">16:05 Pulang</button>
                    <button type="button" wire:click="$set('simulasi_jam_aktif', null)" class="px-2.5 py-1 rounded-lg bg-white border border-slate-300 text-xs font-bold text-slate-600 hover:bg-slate-100">Reset Real-Time</button>
                </div>
            </div>
        @endif

        <!-- Tombol Simpan -->
        <div class="pt-2">
            <button type="button" @click="saveLocationSettings()" :disabled="saving"
                class="w-full py-3 px-4 rounded-xl bg-gradient-to-r from-sky-600 to-sky-700 hover:from-sky-500 hover:to-sky-600 text-white font-extrabold text-xs shadow-lg shadow-sky-600/25 enabled:active:scale-[0.96] transition-transform duration-150 ease-out disabled:scale-100 flex items-center justify-center space-x-2 cursor-pointer">
                <template x-if="saving">
                    <i class="fa-solid fa-circle-notch fa-spin text-xs"></i>
                </template>
                <template x-if="!saving">
                    <i class="fa-solid fa-floppy-disk text-xs text-sky-200"></i>
                </template>
                <span x-text="saving ? 'Menyimpan...' : 'Simpan Titik & Radius Kantor'">Simpan Titik & Radius
                    Kantor</span>
            </button>
        </div>

        </div>
        </div>
        <!-- Titik Lokasi Tambahan (Multi-Lokasi & Upacara) -->
        <div x-data="{
                tmShow: false,
                tmLokasis: @js($lokasiTambahan->map(fn ($l) => ['id' => $l->id, 'nama' => $l->nama, 'lat' => (float) $l->latitude, 'lng' => (float) $l->longitude, 'radius' => (int) $l->radius_meter, 'aktif' => (bool) $l->aktif])->values()),
                tmMap: null,
                tmMarker: null,
                tmCircle: null,
                tmDots: {},
                tmId: null,
                tmNama: '',
                tmLat: 0,
                tmLng: 0,
                tmRadius: 50,
                tmSaving: false,
                tmGps: false,

                tmOnTab(tab) {
                    this.tmShow = tab === 'tambahan';
                    if (this.tmShow) this.$nextTick(() => this.tmEnsure());
                },

                tmEnsure(attempt = 0) {
                    if (!window.L) {
                        if (attempt < 40) setTimeout(() => this.tmEnsure(attempt + 1), 100);
                        return;
                    }
                    if (this.tmMap) {
                        setTimeout(() => this.tmMap.invalidateSize(), 150);
                        return;
                    }
                    const first = this.tmLokasis[0];
                    this.tmMap = L.map(this.$refs.tmMapEl, {
                        center: first ? [first.lat, first.lng] : [{{ $latitude_kantor }}, {{ $longitude_kantor }}],
                        zoom: 15,
                        zoomControl: false,
                        scrollWheelZoom: false,
                    });
                    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(this.tmMap);
                    L.control.zoom({ position: 'bottomright' }).addTo(this.tmMap);

                    this.tmLokasis.forEach((l) => {
                        const dot = L.circleMarker([l.lat, l.lng], {
                            radius: 7, color: '#ffffff', weight: 2,
                            fillColor: l.aktif ? '#10b981' : '#f43f5e', fillOpacity: 1,
                        }).addTo(this.tmMap);
                        dot.bindTooltip(l.nama, { direction: 'top', offset: [0, -6] });
                        dot.on('click', () => this.tmPilih(l));
                        this.tmDots[l.id] = dot;
                    });

                    this.tmMap.on('click', (e) => {
                        if (this.tmId) this.tmSetPos(e.latlng.lat, e.latlng.lng);
                    });

                    if (this.tmLokasis.length > 1) {
                        this.tmMap.fitBounds(L.latLngBounds(this.tmLokasis.map((l) => [l.lat, l.lng])).pad(0.25));
                    }
                    setTimeout(() => this.tmMap.invalidateSize(), 200);
                },

                tmPilih(l) {
                    this.tmId = l.id;
                    this.tmNama = l.nama;
                    this.tmLat = Number(l.lat);
                    this.tmLng = Number(l.lng);
                    this.tmRadius = Number(l.radius) || 50;
                    this.tmEnsure();
                    if (!this.tmMap) return;

                    if (!this.tmMarker) {
                        const icon = L.divIcon({
                            className: 'custom-leaflet-pin',
                            html: `<div style='position:relative;width:34px;height:34px;display:flex;align-items:center;justify-content:center;'><div style='position:absolute;width:32px;height:32px;background:#d97706;border:3px solid #fff;border-radius:50%;box-shadow:0 4px 12px rgba(0,0,0,.35);display:flex;align-items:center;justify-content:center;color:#fff;font-size:14px;'><i class='fa-solid fa-location-dot'></i></div><div style='position:absolute;bottom:-6px;width:8px;height:8px;background:#d97706;transform:rotate(45deg);'></div></div>`,
                            iconSize: [34, 40],
                            iconAnchor: [17, 36],
                        });
                        this.tmMarker = L.marker([this.tmLat, this.tmLng], { draggable: true, icon, zIndexOffset: 1000 }).addTo(this.tmMap);
                        this.tmMarker.on('dragend', (e) => {
                            const p = e.target.getLatLng();
                            this.tmSetPos(p.lat, p.lng);
                        });
                        this.tmCircle = L.circle([this.tmLat, this.tmLng], {
                            color: '#d97706', fillColor: '#fbbf24', fillOpacity: 0.25, weight: 2, radius: this.tmRadius,
                        }).addTo(this.tmMap);
                    }

                    this.tmMap.invalidateSize();
                    this.tmMarker.setLatLng([this.tmLat, this.tmLng]);
                    this.tmCircle.setLatLng([this.tmLat, this.tmLng]);
                    this.tmCircle.setRadius(this.tmRadius);
                    this.tmMap.setView([this.tmLat, this.tmLng], 17);
                    setTimeout(() => this.tmMap && this.tmMap.invalidateSize(), 250);
                    this.$refs.tmMapEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                },

                tmCopied: '',

                tmCopy(text, key) {
                    const done = () => {
                        this.tmCopied = key;
                        setTimeout(() => { if (this.tmCopied === key) this.tmCopied = ''; }, 1600);
                    };
                    if (navigator.clipboard?.writeText) {
                        navigator.clipboard.writeText(text).then(done).catch(() => {});
                        return;
                    }
                    const ta = document.createElement('textarea');
                    ta.value = text;
                    document.body.appendChild(ta);
                    ta.select();
                    document.execCommand('copy');
                    document.body.removeChild(ta);
                    done();
                },

                tmSetPos(lat, lng) {
                    this.tmLat = parseFloat(Number(lat).toFixed(7));
                    this.tmLng = parseFloat(Number(lng).toFixed(7));
                    if (this.tmMap) this.tmMap.invalidateSize();
                    if (this.tmMarker) this.tmMarker.setLatLng([this.tmLat, this.tmLng]);
                    if (this.tmCircle) this.tmCircle.setLatLng([this.tmLat, this.tmLng]);
                },

                tmSetRadius(val) {
                    this.tmRadius = Math.min(5000, Math.max(10, parseInt(val) || 10));
                    if (this.tmCircle) this.tmCircle.setRadius(this.tmRadius);
                },

                tmGpsSaya() {
                    if (!navigator.geolocation || !this.tmId) return;
                    this.tmGps = true;
                    navigator.geolocation.getCurrentPosition((pos) => {
                        this.tmSetPos(pos.coords.latitude, pos.coords.longitude);
                        if (this.tmMap) this.tmMap.flyTo([this.tmLat, this.tmLng], 18, { duration: 0.6 });
                        this.tmGps = false;
                    }, () => { this.tmGps = false; }, { enableHighAccuracy: true, timeout: 15000 });
                },

                async tmSimpan() {
                    if (!this.tmId || this.tmSaving) return;
                    this.tmSaving = true;
                    try {
                        await this.$wire.simpanKoordinatLokasi(this.tmId, this.tmLat, this.tmLng, this.tmRadius);
                        const item = this.tmLokasis.find((l) => l.id === this.tmId);
                        if (item) Object.assign(item, { lat: this.tmLat, lng: this.tmLng, radius: this.tmRadius });
                        if (this.tmDots[this.tmId]) this.tmDots[this.tmId].setLatLng([this.tmLat, this.tmLng]);
                    } finally {
                        this.tmSaving = false;
                    }
                },
            }"
            @set-lokasi-tab.window="tmOnTab($event.detail)" x-show="tmShow" x-cloak class="space-y-2.5">

            <div class="bg-white dark:bg-zinc-900 rounded-3xl p-3 shadow-sm border border-slate-200/90 dark:border-zinc-800 space-y-3">
                <div class="flex items-start justify-between gap-2 px-1">
                    <div class="min-w-0">
                        <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Peta Lokasi Tambahan</div>
                        <div class="text-sm font-black text-slate-900 dark:text-white truncate"
                            x-text="tmId ? tmNama : 'Pilih lokasi untuk mengatur titiknya'"></div>
                    </div>
                    <button type="button" x-show="tmId" @click="tmGpsSaya()" :disabled="tmGps"
                        class="shrink-0 px-2.5 py-1.5 rounded-xl bg-sky-50 text-sky-700 border border-sky-200 text-[11px] font-bold cursor-pointer disabled:opacity-60">
                        <i class="fa-solid mr-1" :class="tmGps ? 'fa-circle-notch fa-spin' : 'fa-location-crosshairs'"></i>
                        <span x-text="tmGps ? 'Mencari...' : 'Posisi Saya'"></span>
                    </button>
                </div>

                <div x-ref="tmMapEl" wire:ignore style="isolation: isolate; z-index: 0;"
                    class="relative w-full h-64 rounded-2xl overflow-hidden border border-slate-200 dark:border-zinc-700 bg-slate-100"></div>

                <p x-show="!tmId" class="text-[11px] text-slate-500 px-1">
                    Ketuk titik pada peta atau tombol <b>Atur Titik di Peta</b> pada kartu lokasi di bawah.
                    Titik hijau = aktif, merah = nonaktif.
                </p>

                <div x-show="tmId" x-cloak class="space-y-2.5 px-1">
                    <div class="flex items-center justify-between gap-2 text-[11px]">
                        <div class="flex items-center gap-1.5 min-w-0">
                            <span class="font-mono text-slate-600 dark:text-zinc-300 select-all truncate">
                                <i class="fa-solid fa-location-dot text-amber-600 mr-1"></i>
                                <span x-text="`${Number(tmLat).toFixed(6)}, ${Number(tmLng).toFixed(6)}`"></span>
                            </span>
                            <button type="button" @click="tmCopy(`${Number(tmLat).toFixed(6)}, ${Number(tmLng).toFixed(6)}`, 'all')"
                                class="shrink-0 inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-zinc-800 dark:hover:bg-zinc-700 text-slate-700 dark:text-zinc-200 text-[10px] font-bold cursor-pointer">
                                <i class="fa-regular" :class="tmCopied === 'all' ? 'fa-circle-check text-emerald-600' : 'fa-copy'"></i>
                                <span x-text="tmCopied === 'all' ? 'Tersalin' : 'Salin'"></span>
                            </button>
                        </div>
                        <span class="shrink-0 font-extrabold text-amber-700" x-text="`Radius ${tmRadius} m`"></span>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="block text-[10px] font-bold text-slate-500">Latitude</label>
                                <button type="button" @click="tmCopy(String(tmLat ?? ''), 'lat')"
                                    class="inline-flex items-center gap-1 text-[10px] font-bold text-sky-600 hover:text-sky-700 cursor-pointer">
                                    <i class="fa-regular" :class="tmCopied === 'lat' ? 'fa-circle-check text-emerald-600' : 'fa-copy'"></i>
                                    <span x-text="tmCopied === 'lat' ? 'Tersalin' : 'Salin'"></span>
                                </button>
                            </div>
                            <input type="number" step="any" x-model.number="tmLat" @change="tmSetPos(tmLat, tmLng); if (tmMap) tmMap.flyTo([tmLat, tmLng], 17, { duration: 0.6 })"
                                class="w-full rounded-xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-800 px-2.5 py-1.5 text-xs font-mono focus:ring-2 focus:ring-amber-500 outline-none">
                        </div>
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="block text-[10px] font-bold text-slate-500">Longitude</label>
                                <button type="button" @click="tmCopy(String(tmLng ?? ''), 'lng')"
                                    class="inline-flex items-center gap-1 text-[10px] font-bold text-sky-600 hover:text-sky-700 cursor-pointer">
                                    <i class="fa-regular" :class="tmCopied === 'lng' ? 'fa-circle-check text-emerald-600' : 'fa-copy'"></i>
                                    <span x-text="tmCopied === 'lng' ? 'Tersalin' : 'Salin'"></span>
                                </button>
                            </div>
                            <input type="number" step="any" x-model.number="tmLng" @change="tmSetPos(tmLat, tmLng); if (tmMap) tmMap.flyTo([tmLat, tmLng], 17, { duration: 0.6 })"
                                class="w-full rounded-xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-800 px-2.5 py-1.5 text-xs font-mono focus:ring-2 focus:ring-amber-500 outline-none">
                        </div>
                    </div>
                    <p class="text-[11px] text-slate-500">Geser pin atau ketuk peta untuk memindahkan titik.</p>
                    <div class="grid grid-cols-5 gap-1.5">
                        <template x-for="r in [25, 50, 100, 200, 500]" :key="r">
                            <button type="button" @click="tmSetRadius(r)"
                                :class="tmRadius === r ? 'bg-amber-600 text-white border-amber-600' : 'bg-slate-50 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200 border-slate-200 dark:border-zinc-700'"
                                class="py-1.5 rounded-xl border text-[11px] font-bold cursor-pointer" x-text="`${r}m`"></button>
                        </template>
                    </div>
                    <div class="flex items-center gap-2">
                        <input type="range" min="10" max="1000" step="5" :value="tmRadius"
                            @input="tmSetRadius($event.target.value)" class="flex-1 accent-amber-600">
                        <input type="number" min="10" max="5000" :value="tmRadius"
                            @change="tmSetRadius($event.target.value)"
                            class="w-20 rounded-xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-800 px-2 py-1.5 text-xs text-center">
                    </div>
                    <button type="button" @click="tmSimpan()" :disabled="tmSaving"
                        class="w-full py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-extrabold cursor-pointer disabled:opacity-60">
                        <i class="fa-solid mr-1" :class="tmSaving ? 'fa-circle-notch fa-spin' : 'fa-floppy-disk'"></i>
                        <span x-text="tmSaving ? 'Menyimpan...' : `Simpan Titik & Radius ${tmNama}`"></span>
                    </button>
                </div>
            </div>
            <div x-data="{ openTambah: false }" class="space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h3 class="text-xs font-extrabold text-slate-800 dark:text-white uppercase tracking-wider">Lokasi Tambahan</h3>
                        <p class="text-[11px] text-slate-500">Acara / luar kantor</p>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <a href="{{ route('mobile.agenda') }}" wire:navigate
                            class="px-2.5 py-1.5 rounded-xl bg-amber-50 dark:bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-500/30 text-[11px] font-bold">
                            <i class="fa-regular fa-calendar-check mr-1"></i>Agenda
                        </a>
                        <button type="button" @click="openTambah = !openTambah"
                            class="px-3 py-1.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-[11px] font-bold cursor-pointer">
                            <span x-text="openTambah ? 'Tutup' : '+ Tambah'"></span>
                        </button>
                    </div>
                </div>

                <form x-show="openTambah" x-cloak wire:submit="tambahLokasiAbsen"
                    class="rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 p-3.5 space-y-2.5">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 dark:text-zinc-300 mb-1">Nama Lokasi <span class="text-rose-500">*</span></label>
                        <input type="text" wire:model="newLokasiNama" required maxlength="120" placeholder="Contoh: Masjid Agung (Wirid KORPRI)"
                            class="w-full rounded-xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-800 px-3 py-2 text-xs">
                        @error('newLokasiNama') <p class="text-[11px] font-semibold text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 dark:text-zinc-300 mb-1">Latitude <span class="text-rose-500">*</span></label>
                            <input type="number" step="any" min="-90" max="90" required wire:model="newLokasiLat" placeholder="-0.664807"
                                class="w-full rounded-xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-800 px-3 py-2 text-xs">
                            @error('newLokasiLat') <p class="text-[11px] font-semibold text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 dark:text-zinc-300 mb-1">Longitude <span class="text-rose-500">*</span></label>
                            <input type="number" step="any" min="-180" max="180" required wire:model="newLokasiLng" placeholder="100.945719"
                                class="w-full rounded-xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-800 px-3 py-2 text-xs">
                            @error('newLokasiLng') <p class="text-[11px] font-semibold text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 dark:text-zinc-300 mb-1">Radius (m) <span class="text-rose-500">*</span></label>
                            <input type="number" wire:model="newLokasiRadius" required min="10" max="5000"
                                class="w-full rounded-xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-800 px-3 py-2 text-xs">
                            @error('newLokasiRadius') <p class="text-[11px] font-semibold text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 dark:text-zinc-300 mb-1">Tgl Mulai</label>
                            <input type="date" wire:model="newLokasiMulai" @click="$el.showPicker?.()"
                                class="w-full rounded-xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-800 px-2 py-2 text-xs cursor-pointer">
                            @error('newLokasiMulai') <p class="text-[11px] font-semibold text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 dark:text-zinc-300 mb-1">Tgl Selesai</label>
                            <input type="date" wire:model="newLokasiSelesai" @click="$el.showPicker?.()"
                                class="w-full rounded-xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-800 px-2 py-2 text-xs cursor-pointer">
                            @error('newLokasiSelesai') <p class="text-[11px] font-semibold text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 dark:text-zinc-300 mb-1">Jam Mulai (Opsional)</label>
                            <input type="time" wire:model="newLokasiJamMulai" @click="$el.showPicker?.()"
                                class="w-full rounded-xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-800 px-2.5 py-2 text-xs cursor-pointer">
                            @error('newLokasiJamMulai') <p class="text-[11px] font-semibold text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 dark:text-zinc-300 mb-1">Jam Selesai (Opsional)</label>
                            <input type="time" wire:model="newLokasiJamSelesai" @click="$el.showPicker?.()"
                                class="w-full rounded-xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-800 px-2.5 py-2 text-xs cursor-pointer">
                            @error('newLokasiJamSelesai') <p class="text-[11px] font-semibold text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <label class="flex items-center gap-2 text-xs text-slate-700 dark:text-zinc-300">
                        <input type="checkbox" wire:model="newLokasiSemua" class="rounded border-slate-300 text-sky-600">
                        Berlaku untuk semua pegawai
                    </label>
                    <label class="flex items-center gap-2 text-xs text-slate-700 dark:text-zinc-300">
                        <input type="checkbox" wire:model="newLokasiWajib" class="rounded border-slate-300 text-amber-600">
                        Wajib absen di lokasi ini (nonaktifkan kantor sementara)
                    </label>
                    <button type="submit"
                        class="w-full py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer">
                        Simpan Lokasi Baru
                    </button>
                </form>
            </div>

            @foreach ($lokasiTambahan as $loc)
                <div @click="if (!$event.target.closest('button, input, select, label, a')) tmPilih(@js(['id' => $loc->id, 'nama' => $loc->nama, 'lat' => (float) $loc->latitude, 'lng' => (float) $loc->longitude, 'radius' => (int) $loc->radius_meter]))"
                    class="rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 p-3 space-y-2 transition cursor-pointer hover:border-sky-300"
                    :class="tmId === {{ $loc->id }} ? 'ring-2 ring-amber-500 border-amber-300' : ''">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0 space-y-1">
                            <div class="text-sm font-black text-slate-900 dark:text-white">{{ $loc->nama }}</div>
                            <div class="text-[11px] text-slate-500 flex flex-wrap items-center gap-1.5">
                                <span>Radius {{ $loc->radius_meter }}m &bull; {{ $loc->untuk_semua_pegawai ? 'Semua Pegawai' : $loc->users_count . ' Pegawai Khusus' }}</span>
                                @if ($loc->tanggal_mulai || $loc->tanggal_selesai)
                                    <span class="px-2 py-0.5 rounded-md bg-sky-50 text-sky-700 border border-sky-200 font-bold text-[10px]">
                                        Berlaku: {{ $loc->tanggal_mulai?->format('d/m/Y') ?? '...' }} s/d {{ $loc->tanggal_selesai?->format('d/m/Y') ?? '...' }}
                                    </span>
                                @endif
                                @if ($loc->jam_mulai || $loc->jam_selesai)
                                    <span class="px-2 py-0.5 rounded-md bg-amber-50 text-amber-700 border border-amber-200 font-bold text-[10px]">
                                        Jam: {{ $loc->jam_mulai ? substr($loc->jam_mulai, 0, 5) : '00:00' }} - {{ $loc->jam_selesai ? substr($loc->jam_selesai, 0, 5) : '23:59' }}
                                    </span>
                                @endif
                            </div>
                            @if (! $loc->untuk_semua_pegawai && $loc->users->isNotEmpty())
                                <div x-data="{ showAllUsers: false }" class="flex flex-wrap items-center gap-1 pt-0.5">
                                    @foreach ($loc->users->take(2) as $u)
                                        <span class="px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-700 text-[10px] font-bold">{{ $u->name }}</span>
                                    @endforeach
                                    @if ($loc->users->count() > 2)
                                        <template x-if="showAllUsers">
                                            <span class="contents">
                                                @foreach ($loc->users->skip(2) as $u)
                                                    <span class="px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-700 text-[10px] font-bold">{{ $u->name }}</span>
                                                @endforeach
                                            </span>
                                        </template>
                                        <button type="button" @click="showAllUsers = !showAllUsers"
                                            class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 text-[10px] font-bold cursor-pointer hover:bg-slate-200">
                                            <span x-text="showAllUsers ? 'Sembunyikan' : '+{{ $loc->users->count() - 2 }} lainnya'"></span>
                                        </button>
                                    @endif
                                </div>
                            @endif
                        </div>
                        <button type="button" wire:click="toggleLokasiAktif({{ $loc->id }})"
                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-extrabold cursor-pointer transition shrink-0 {{ $loc->aktif ? 'bg-emerald-500 text-white shadow-xs' : 'bg-rose-500 text-white shadow-xs' }}">
                            <span class="w-2 h-2 rounded-full bg-white"></span>
                            {{ $loc->aktif ? 'Aktif' : 'Nonaktif' }}
                        </button>
                    </div>

                    <div x-data="{
                        openTgl: false,
                        mulai: '{{ $loc->tanggal_mulai?->format('Y-m-d') ?? '' }}',
                        selesai: '{{ $loc->tanggal_selesai?->format('Y-m-d') ?? '' }}',
                        jamMulai: '{{ $loc->jam_mulai ? substr($loc->jam_mulai, 0, 5) : '' }}',
                        jamSelesai: '{{ $loc->jam_selesai ? substr($loc->jam_selesai, 0, 5) : '' }}',
                        radius: {{ (int) $loc->radius_meter }}
                    }" class="space-y-2">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <button type="button" @click="openTgl = !openTgl"
                                class="px-2.5 py-1 rounded-lg bg-amber-50 text-amber-700 border border-amber-200 text-[10px] font-bold cursor-pointer">
                                <span x-text="openTgl ? 'Tutup' : 'Jadwal'"></span>
                            </button>
                            <button type="button" @click="tmPilih(@js(['id' => $loc->id, 'nama' => $loc->nama, 'lat' => (float) $loc->latitude, 'lng' => (float) $loc->longitude, 'radius' => (int) $loc->radius_meter]))"
                                :class="tmId === {{ $loc->id }} ? 'bg-amber-600 text-white border-amber-600' : 'bg-sky-50 text-sky-700 border-sky-200'"
                                class="px-2.5 py-1 rounded-lg border text-[10px] font-bold cursor-pointer">
                                <i class="fa-solid fa-map-location-dot mr-1"></i>
                                <span x-text="tmId === {{ $loc->id }} ? 'Pilih di Peta' : 'Peta'"></span>
                            </button>
                        </div>

                        <div x-show="openTgl" x-cloak class="pt-2 border-t border-slate-100 dark:border-zinc-800 space-y-2">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <button type="button" @click="mulai = '{{ now()->toDateString() }}'; selesai = '{{ now()->toDateString() }}'"
                                    class="px-2.5 py-1 rounded-lg bg-sky-50 text-sky-700 text-[10px] font-bold cursor-pointer hover:bg-sky-100">
                                    Hari Ini
                                </button>
                                <button type="button" @click="mulai = '{{ now()->addDay()->toDateString() }}'; selesai = '{{ now()->addDay()->toDateString() }}'"
                                    class="px-2.5 py-1 rounded-lg bg-sky-50 text-sky-700 text-[10px] font-bold cursor-pointer hover:bg-sky-100">
                                    Besok
                                </button>
                                <button type="button" @click="mulai = ''; selesai = ''; jamMulai = ''; jamSelesai = ''"
                                    class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-600 text-[10px] font-bold cursor-pointer hover:bg-slate-200">
                                    Selamanya (Kosongkan)
                                </button>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-500 mb-1">Tgl Mulai</label>
                                    <input type="date" x-model="mulai" @click="$el.showPicker?.()"
                                        class="w-full rounded-xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-800 px-2.5 py-1.5 text-xs cursor-pointer focus:ring-2 focus:ring-sky-500 focus:border-sky-500 outline-none">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-500 mb-1">Tgl Selesai</label>
                                    <input type="date" x-model="selesai" @click="$el.showPicker?.()"
                                        class="w-full rounded-xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-800 px-2.5 py-1.5 text-xs cursor-pointer focus:ring-2 focus:ring-sky-500 focus:border-sky-500 outline-none">
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-500 mb-1">Jam Mulai (Opsional)</label>
                                    <input type="time" x-model="jamMulai" @click="$el.showPicker?.()"
                                        class="w-full rounded-xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-800 px-2.5 py-1.5 text-xs cursor-pointer focus:ring-2 focus:ring-sky-500 focus:border-sky-500 outline-none">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-500 mb-1">Jam Selesai (Opsional)</label>
                                    <input type="time" x-model="jamSelesai" @click="$el.showPicker?.()"
                                        class="w-full rounded-xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-800 px-2.5 py-1.5 text-xs cursor-pointer focus:ring-2 focus:ring-sky-500 focus:border-sky-500 outline-none">
                                </div>
                            </div>
                            <button type="button" @click="$wire.simpanTanggalLokasiById({{ $loc->id }}, mulai, selesai, null, jamMulai, jamSelesai); openTgl = false"
                                class="w-full py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold cursor-pointer">
                                Simpan Jadwal
                            </button>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        <button type="button" wire:click="toggleLokasiSemua({{ $loc->id }})"
                            class="px-2.5 py-1 rounded-lg border text-[11px] font-semibold cursor-pointer {{ $loc->untuk_semua_pegawai ? 'bg-sky-50 border-sky-200 text-sky-700' : 'bg-slate-50 border-slate-200 text-slate-600' }}">
                            {{ $loc->untuk_semua_pegawai ? 'Mode: Semua Pegawai' : 'Mode: Pegawai Tertentu' }}
                        </button>
                        <button type="button" wire:click="toggleLokasiWajib({{ $loc->id }})"
                            class="px-2.5 py-1 rounded-lg border text-[11px] font-semibold cursor-pointer {{ $loc->wajib_di_lokasi ? 'bg-amber-50 border-amber-300 text-amber-800' : 'bg-slate-50 border-slate-200 text-slate-600' }}">
                            {{ $loc->wajib_di_lokasi ? 'Wajib Lokasi Ini (Kantor Nonaktif)' : 'Alternatif (+ Kantor Utama)' }}
                        </button>
                        @unless ($loc->untuk_semua_pegawai)
                            <button type="button" wire:click="editLokasiPegawai({{ $loc->id }})"
                                class="px-2.5 py-1 rounded-lg bg-indigo-50 border border-indigo-200 text-indigo-700 text-[11px] font-semibold cursor-pointer">
                                {{ $editingLokasiId === $loc->id ? 'Tutup' : 'Atur Pegawai' }}
                            </button>
                        @endunless
                    </div>

                    @if ($editingLokasiId === $loc->id && ! $loc->untuk_semua_pegawai)
                        <div x-data="{
                            bidangFilter: '',
                            searchPegawai: '',
                            matchPegawai(el) {
                                const b = this.bidangFilter === '' || el.dataset.bidang === this.bidangFilter;
                                const q = this.searchPegawai.trim().toLowerCase();
                                const n = q === '' || (el.dataset.nama || '').includes(q);
                                return b && n;
                            },
                            toggleAllVisible(checked) {
                                const visibleIds = Array.from($el.querySelectorAll('label[data-bidang]'))
                                    .filter(el => this.matchPegawai(el))
                                    .map(el => el.querySelector('input').value);
                                let current = ($wire.editingUserIds || []).map(String);
                                if (checked) {
                                    $wire.editingUserIds = Array.from(new Set([...current, ...visibleIds]));
                                } else {
                                    $wire.editingUserIds = current.filter(id => !visibleIds.includes(id));
                                }
                            }
                        }" class="fixed inset-0 z-[90] flex items-end sm:items-center justify-center bg-slate-950/60 backdrop-blur-xs p-0 sm:p-4">
                            <div class="w-full sm:max-w-md bg-white dark:bg-zinc-900 rounded-t-3xl sm:rounded-3xl p-5 shadow-2xl border border-slate-200 dark:border-zinc-800 space-y-3">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h4 class="text-sm font-extrabold text-slate-900 dark:text-white">Atur Pegawai Lokasi</h4>
                                        <p class="text-[11px] text-slate-500">{{ $loc->nama }}</p>
                                    </div>
                                    <button type="button" wire:click="$set('editingLokasiId', null)"
                                        class="w-7 h-7 rounded-full bg-slate-100 dark:bg-zinc-800 text-slate-500 flex items-center justify-center text-xs cursor-pointer">
                                        &times;
                                    </button>
                                </div>
                                <input type="text" x-model="searchPegawai" placeholder="Cari nama pegawai..."
                                    class="w-full rounded-xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-800 px-3 py-2 text-xs focus:ring-2 focus:ring-sky-500 focus:border-sky-500 outline-none">
                                <div class="flex items-center gap-2">
                                    <select x-model="bidangFilter"
                                        class="flex-1 rounded-xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-800 px-2.5 py-1.5 text-xs">
                                        <option value="">Semua Bidang</option>
                                        @foreach (\App\Models\Bidang::query()->orderBy('nama')->get(['id', 'nama']) as $bd)
                                            <option value="{{ $bd->id }}">{{ $bd->nama }}</option>
                                        @endforeach
                                    </select>
                                    <button type="button" @click="toggleAllVisible(true)"
                                        class="px-2.5 py-1.5 rounded-xl bg-sky-50 text-sky-700 text-[11px] font-bold cursor-pointer shrink-0">
                                        Pilih Semua
                                    </button>
                                    <button type="button" @click="toggleAllVisible(false)"
                                        class="px-2.5 py-1.5 rounded-xl bg-slate-100 text-slate-600 text-[11px] font-bold cursor-pointer shrink-0">
                                        Reset
                                    </button>
                                </div>
                                <div class="max-h-72 overflow-y-auto space-y-1.5 pr-1">
                                    @foreach ($daftarPegawai as $pg)
                                        <label data-bidang="{{ $pg->bidang_id ?? '' }}"
                                            data-nama="{{ mb_strtolower($pg->name) }}"
                                            x-show="(bidangFilter === '' || bidangFilter === '{{ $pg->bidang_id ?? '' }}') && (searchPegawai.trim() === '' || '{{ addslashes(mb_strtolower($pg->name)) }}'.includes(searchPegawai.trim().toLowerCase()))"
                                            class="flex items-center gap-2.5 text-xs text-slate-700 dark:text-zinc-200 py-1 px-2 rounded-lg hover:bg-slate-50 dark:hover:bg-zinc-800 cursor-pointer">
                                            <input type="checkbox" wire:model="editingUserIds" value="{{ $pg->id }}"
                                                class="rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                                            <span>{{ $pg->name }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                <button type="button" wire:click="simpanLokasiPegawai" wire:loading.attr="disabled" wire:target="simpanLokasiPegawai"
                                    class="w-full py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold cursor-pointer disabled:opacity-60">
                                    <span wire:loading.remove wire:target="simpanLokasiPegawai">Simpan Pegawai Lokasi</span>
                                    <span wire:loading wire:target="simpanLokasiPegawai">Menyimpan...</span>
                                </button>
                            </div>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
        </div>
    </div>
</div>
