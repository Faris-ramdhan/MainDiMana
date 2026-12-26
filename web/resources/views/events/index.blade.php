@extends('layouts.app')

@section('title', 'MainDiMana — Event Musik Berbasis Peta')

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
@endpush

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-stone-900 mb-1">Temukan Event Musik</h1>
        <p class="text-sm text-stone-600">Jelajahi jadwal konser dan gigs terdekat di sekitar kamu.</p>
    </div>

    <form method="GET" action="{{ route('events.index') }}" class="bg-white border border-stone-200 rounded-xl p-4 mb-6 flex flex-wrap items-end gap-4">
        <label class="flex items-center gap-2 text-sm font-medium text-stone-700 cursor-pointer pb-2">
            <input
                type="checkbox"
                name="weekend"
                value="1"
                @checked($filters['weekend'])
                class="rounded border-stone-300 text-amber-600 focus:ring-amber-500"
            >
            Akhir pekan ini
        </label>

        <div>
            <label for="price" class="block text-xs font-medium text-stone-600 mb-1">Harga</label>
            <select id="price" name="price" class="rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm">
                <option value="">Semua</option>
                <option value="free" @selected($filters['price'] === 'free')>Gratis</option>
                <option value="paid" @selected($filters['price'] === 'paid')>Berbayar</option>
            </select>
        </div>

        <div>
            <label for="genre" class="block text-xs font-medium text-stone-600 mb-1">Genre</label>
            <select id="genre" name="genre" class="rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm">
                <option value="">Semua Genre</option>
                @foreach ($genres as $g)
                    <option value="{{ $g->value }}" @selected($filters['genre'] === $g->value)>{{ $g->value }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex items-center gap-2">
            <button type="submit" class="bg-amber-600 hover:bg-amber-700 text-white text-sm font-medium px-4 py-2 rounded-lg">
                Terapkan
            </button>
            <a href="{{ route('events.index') }}" class="text-sm text-stone-600 hover:text-stone-900 px-3 py-2">
                Reset
            </a>
        </div>
    </form>

    <div class="bg-white border border-stone-200 rounded-xl overflow-hidden mb-6">
        <div id="events-map" class="w-full h-80 sm:h-96 z-0"></div>
    </div>

    @if ($events->isEmpty())
        <div class="bg-white border border-stone-200 rounded-xl p-10 text-center">
            <p class="text-stone-700 font-medium mb-1">Belum ada event yang sesuai filter.</p>
            <p class="text-sm text-stone-500">Coba ubah atau reset filter di atas.</p>
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach ($events as $event)
                <a href="{{ route('events.show', $event->slug) }}" class="group bg-white border border-stone-200 rounded-xl overflow-hidden hover:border-amber-400 transition flex flex-col">
                    <div class="aspect-video bg-stone-200 overflow-hidden">
                        @if ($event->poster_path)
                            <img src="{{ Storage::disk('public')->url($event->poster_path) }}" alt="{{ $event->title }}" class="w-full h-full object-cover group-hover:scale-105 transition">
                        @else
                            <div class="w-full h-full flex items-center justify-center text-stone-400 text-sm">
                                Tidak ada poster
                            </div>
                        @endif
                    </div>
                    <div class="p-4 flex flex-col flex-1">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <span class="text-xs font-medium px-2 py-0.5 rounded-full bg-amber-100 text-amber-800">
                                {{ $event->genre->value }}
                            </span>
                            <span class="text-xs font-semibold text-stone-700">
                                {{ $event->priceLabel() }}
                            </span>
                        </div>
                        <h2 class="font-semibold text-stone-900 mb-1 line-clamp-2">{{ $event->title }}</h2>
                        <p class="text-xs text-stone-600 mb-1">
                            {{ $event->start_time->timezone($displayTz)->format('d M Y, H:i') }} WIB
                        </p>
                        <p class="text-xs text-stone-500 mt-auto truncate">{{ $event->venue_name }}</p>
                    </div>
                </a>
            @endforeach
        </div>
    @endif
@endsection

@push('scripts')
    <script id="map-events-data" type="application/json">@json($mapEvents)</script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script>
        (function () {
            const events = JSON.parse(document.getElementById('map-events-data').textContent || '[]');
            const bandung = [-6.9175, 107.6191];
            const map = L.map('events-map').setView(bandung, 12);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors',
            }).addTo(map);

            if (!events.length) {
                return;
            }

            const bounds = [];
            events.forEach((ev) => {
                const latLng = [ev.latitude, ev.longitude];
                bounds.push(latLng);

                // Build popup with DOM textContent to prevent HTML/XSS injection.
                const container = document.createElement('div');
                container.style.minWidth = '180px';

                const title = document.createElement('div');
                title.style.fontWeight = '600';
                title.style.marginBottom = '2px';
                title.textContent = ev.title;

                const meta = document.createElement('div');
                meta.style.fontSize = '12px';
                meta.style.color = '#57534e';
                meta.textContent = `${ev.genre} · ${ev.start_time}`;

                const venue = document.createElement('div');
                venue.style.fontSize = '12px';
                venue.style.margin = '2px 0';
                venue.textContent = `${ev.venue_name} (${ev.price_label})`;

                const link = document.createElement('a');
                link.href = ev.url;
                link.textContent = 'Lihat detail';
                link.style.fontSize = '12px';
                link.style.fontWeight = '600';
                link.style.color = '#d97706';

                container.append(title, meta, venue, link);
                L.marker(latLng).addTo(map).bindPopup(container);
            });

            if (bounds.length === 1) {
                map.setView(bounds[0], 14);
            } else {
                map.fitBounds(bounds, { padding: [40, 40] });
            }
        })();
    </script>
@endpush
