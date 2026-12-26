@extends('layouts.app')

@section('title', $event->title.' — MainDiMana')

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
@endpush

@section('content')
    <a href="{{ route('events.index') }}" class="inline-block text-sm text-amber-700 hover:underline mb-4">
        &larr; Kembali ke daftar event
    </a>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-5">
            <div class="bg-white border border-stone-200 rounded-xl overflow-hidden">
                <div class="aspect-video bg-stone-200">
                    @if ($event->poster_path)
                        <img src="{{ Storage::disk('public')->url($event->poster_path) }}" alt="{{ $event->title }}" class="w-full h-full object-cover">
                    @else
                        <div class="w-full h-full flex items-center justify-center text-stone-400">
                            Tidak ada poster
                        </div>
                    @endif
                </div>
                <div class="p-5">
                    <div class="flex flex-wrap items-center gap-2 mb-3">
                        <span class="text-xs font-medium px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800">
                            {{ $event->genre->value }}
                        </span>
                        @if ($isFinished)
                            <span class="text-xs font-medium px-2.5 py-0.5 rounded-full bg-stone-200 text-stone-700">
                                Sudah selesai
                            </span>
                        @endif
                    </div>

                    <h1 class="text-2xl font-bold text-stone-900 mb-3">{{ $event->title }}</h1>

                    <dl class="space-y-2 text-sm text-stone-700">
                        <div>
                            <dt class="font-medium text-stone-500">Waktu (WIB)</dt>
                            <dd>
                                {{ $event->start_time->timezone($displayTz)->format('d M Y, H:i') }} WIB
                                &ndash;
                                {{ $event->end_time->timezone($displayTz)->format('d M Y, H:i') }} WIB
                            </dd>
                        </div>
                        <div>
                            <dt class="font-medium text-stone-500">Venue</dt>
                            <dd>{{ $event->venue_name }}</dd>
                        </div>
                        <div>
                            <dt class="font-medium text-stone-500">Alamat</dt>
                            <dd>{{ $event->address }}</dd>
                        </div>
                    </dl>
                </div>
            </div>

            <div class="bg-white border border-stone-200 rounded-xl p-5">
                <h2 class="text-lg font-semibold text-stone-900 mb-3">Jenis Tiket</h2>
                @if ($event->ticketTypes->isEmpty())
                    <p class="text-sm text-stone-500">Belum ada jenis tiket tersedia.</p>
                @else
                    <div class="divide-y divide-stone-200">
                        @foreach ($event->ticketTypes as $ticketType)
                            @php($remaining = $ticketType->remaining())
                            <div class="py-3 flex items-center justify-between gap-4">
                                <div>
                                    <p class="font-medium text-stone-900">{{ $ticketType->name }}</p>
                                    <p class="text-xs text-stone-500">
                                        @if ($remaining > 0)
                                            Sisa {{ $remaining }} tiket
                                        @else
                                            <span class="text-red-600 font-semibold">Habis</span>
                                        @endif
                                    </p>
                                </div>
                                <div class="text-sm font-semibold text-stone-900">
                                    {{ $ticketType->price === 0 ? 'Gratis' : 'Rp '.number_format($ticketType->price, 0, ',', '.') }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <div>
            <div class="bg-white border border-stone-200 rounded-xl overflow-hidden sticky top-20">
                <div class="p-4 border-b border-stone-200">
                    <h2 class="text-sm font-semibold text-stone-900">Lokasi</h2>
                </div>
                <div id="event-detail-map" class="w-full h-64 z-0"></div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script id="event-detail-data" type="application/json">@json(['lat' => $event->latitude, 'lng' => $event->longitude, 'venue' => $event->venue_name])</script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script>
        (function () {
            const point = JSON.parse(document.getElementById('event-detail-data').textContent);
            const map = L.map('event-detail-map').setView([point.lat, point.lng], 15);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors',
            }).addTo(map);
            const popup = document.createElement('span');
            popup.textContent = point.venue;
            L.marker([point.lat, point.lng]).addTo(map).bindPopup(popup);
        })();
    </script>
@endpush
