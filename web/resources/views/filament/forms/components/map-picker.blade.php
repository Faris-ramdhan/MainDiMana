<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        x-data="{
            map: null,
            marker: null,
            init() {
                const loadLeaflet = () => {
                    if (window.L) {
                        this.setupMap();
                        return;
                    }
                    if (!document.getElementById('leaflet-css')) {
                        const css = document.createElement('link');
                        css.id = 'leaflet-css';
                        css.rel = 'stylesheet';
                        css.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
                        document.head.appendChild(css);
                    }
                    const existing = document.getElementById('leaflet-js');
                    if (existing) {
                        existing.addEventListener('load', () => this.setupMap());
                        return;
                    }
                    const script = document.createElement('script');
                    script.id = 'leaflet-js';
                    script.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
                    script.onload = () => this.setupMap();
                    document.head.appendChild(script);
                };
                loadLeaflet();
            },
            setupMap() {
                const defaultLat = -6.9175;
                const defaultLng = 107.6191;
                const lat = parseFloat(this.$wire.get('data.latitude')) || defaultLat;
                const lng = parseFloat(this.$wire.get('data.longitude')) || defaultLng;

                this.map = window.L.map(this.$refs.map).setView([lat, lng], 13);
                window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap contributors',
                }).addTo(this.map);

                this.marker = window.L.marker([lat, lng], { draggable: true }).addTo(this.map);

                const updateCoords = (pos) => {
                    this.$wire.set('data.latitude', Number(pos.lat.toFixed(7)));
                    this.$wire.set('data.longitude', Number(pos.lng.toFixed(7)));
                };

                this.marker.on('dragend', () => updateCoords(this.marker.getLatLng()));
                this.map.on('click', (e) => {
                    this.marker.setLatLng(e.latlng);
                    updateCoords(e.latlng);
                });

                setTimeout(() => this.map.invalidateSize(), 200);
            },
        }"
        wire:ignore
    >
        <div x-ref="map" style="height: 320px; width: 100%; border-radius: 0.5rem; z-index: 0;"></div>
        <p style="margin-top: 0.35rem; font-size: 0.75rem; color: #6b7280;">
            Klik peta atau geser pin untuk menentukan lokasi. Pusat awal: Bandung.
        </p>
    </div>
</x-dynamic-component>
