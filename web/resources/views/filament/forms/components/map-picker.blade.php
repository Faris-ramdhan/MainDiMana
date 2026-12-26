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
                const rawLat = parseFloat(this.$wire.get('data.latitude'));
                const rawLng = parseFloat(this.$wire.get('data.longitude'));
                const hasCoords = !Number.isNaN(rawLat) && !Number.isNaN(rawLng);
                const centerLat = hasCoords ? rawLat : defaultLat;
                const centerLng = hasCoords ? rawLng : defaultLng;

                this.map = window.L.map(this.$refs.map).setView([centerLat, centerLng], 12);
                window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap contributors',
                }).addTo(this.map);

                const placeOrMove = (lat, lng) => {
                    if (!this.marker) {
                        this.marker = window.L.marker([lat, lng], { draggable: true }).addTo(this.map);
                        this.marker.on('dragend', () => {
                            const pos = this.marker.getLatLng();
                            this.$wire.set('data.latitude', Number(pos.lat.toFixed(7)));
                            this.$wire.set('data.longitude', Number(pos.lng.toFixed(7)));
                        });
                    } else {
                        this.marker.setLatLng([lat, lng]);
                    }
                };

                if (hasCoords) {
                    placeOrMove(rawLat, rawLng);
                }

                this.map.on('click', (e) => {
                    placeOrMove(e.latlng.lat, e.latlng.lng);
                    this.$wire.set('data.latitude', Number(e.latlng.lat.toFixed(7)));
                    this.$wire.set('data.longitude', Number(e.latlng.lng.toFixed(7)));
                });

                const syncFromInputs = () => {
                    const lat = parseFloat(this.$wire.get('data.latitude'));
                    const lng = parseFloat(this.$wire.get('data.longitude'));
                    if (!Number.isNaN(lat) && !Number.isNaN(lng) && lat >= -7.30 && lat <= -6.60 && lng >= 107.25 && lng <= 107.95) {
                        placeOrMove(lat, lng);
                        this.map.panTo([lat, lng]);
                    }
                };

                this.$watch('$wire.data.latitude', syncFromInputs);
                this.$watch('$wire.data.longitude', syncFromInputs);

                setTimeout(() => this.map.invalidateSize(), 200);
            },
        }"
        wire:ignore
    >
        <div x-ref="map" style="height: 320px; width: 100%; border-radius: 0.5rem; z-index: 0;"></div>
        <p style="margin-top: 0.35rem; font-size: 0.75rem; color: #6b7280;">
            Klik peta atau ketik koordinat di area Bandung Raya (lat -7.30..-6.60, lng 107.25..107.95).
        </p>
    </div>
</x-dynamic-component>
