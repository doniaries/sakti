<div
    wire:ignore
    x-data="{
        map: null,
        marker: null,
        circle: null,
        init() {
            const loadLeaflet = () => {
                if (window.L) {
                    this.setupMap();
                    return;
                }
                if (!document.getElementById('sakti-leaflet-css')) {
                    const link = document.createElement('link');
                    link.id = 'sakti-leaflet-css';
                    link.rel = 'stylesheet';
                    link.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
                    document.head.appendChild(link);
                }
                if (!document.getElementById('sakti-leaflet-js')) {
                    const script = document.createElement('script');
                    script.id = 'sakti-leaflet-js';
                    script.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
                    script.onload = () => this.setupMap();
                    document.head.appendChild(script);
                } else {
                    const t = setInterval(() => {
                        if (window.L) {
                            clearInterval(t);
                            this.setupMap();
                        }
                    }, 100);
                }
            };
            loadLeaflet();
        },
        setupMap() {
            const lat = parseFloat($wire.get('data.latitude')) || -0.669817;
            const lng = parseFloat($wire.get('data.longitude')) || 100.927543;
            const rad = parseInt($wire.get('data.radius_meter')) || 100;

            this.map = L.map(this.$refs.mapEl).setView([lat, lng], 16);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap'
            }).addTo(this.map);

            this.marker = L.marker([lat, lng], { draggable: true }).addTo(this.map);
            this.circle = L.circle([lat, lng], {
                radius: rad,
                color: '#0284c7',
                fillColor: '#38bdf8',
                fillOpacity: 0.2
            }).addTo(this.map);

            const syncCoords = (newLat, newLng) => {
                const fLat = Number(newLat.toFixed(8));
                const fLng = Number(newLng.toFixed(8));
                this.marker.setLatLng([fLat, fLng]);
                this.circle.setLatLng([fLat, fLng]);
                $wire.set('data.latitude', fLat);
                $wire.set('data.longitude', fLng);
            };

            this.marker.on('dragend', (e) => {
                const pos = e.target.getLatLng();
                syncCoords(pos.lat, pos.lng);
            });

            this.map.on('click', (e) => {
                syncCoords(e.latlng.lat, e.latlng.lng);
            });

            this.$watch('$wire.data.radius_meter', (val) => {
                const r = parseInt(val) || 100;
                if (this.circle) this.circle.setRadius(r);
            });
        }
    }"
    class="space-y-2"
>
    <div class="text-xs font-semibold text-gray-600 dark:text-gray-300">
        Peta Interaktif (Klik peta atau geser pin untuk menentukan titik koordinat)
    </div>
    <div x-ref="mapEl" class="w-full h-72 rounded-xl border border-gray-200 dark:border-gray-700 z-10"></div>
</div>
