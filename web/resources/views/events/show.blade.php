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
                @elseif ($isFinished)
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
                @else
                    @if ($errors->any())
                        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">
                            <ul class="list-disc list-inside space-y-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('orders.store', $event->slug) }}" class="space-y-4">
                        @csrf
                        <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $idempotencyKey) }}">

                        <div class="divide-y divide-stone-200">
                            @foreach ($event->ticketTypes as $i => $ticketType)
                                @php($remaining = $ticketType->remaining())
                                <div class="py-3 flex items-center justify-between gap-4">
                                    <div>
                                        <p class="font-medium text-stone-900">{{ $ticketType->name }}</p>
                                        <p class="text-xs text-stone-500">
                                            {{ $ticketType->price === 0 ? 'Gratis' : 'Rp '.number_format($ticketType->price, 0, ',', '.') }}
                                            &middot;
                                            @if ($remaining > 0)
                                                Sisa {{ $remaining }} tiket
                                            @else
                                                <span class="text-red-600 font-semibold">Habis</span>
                                            @endif
                                        </p>
                                    </div>
                                    <div>
                                        <input type="hidden" name="items[{{ $i }}][ticket_type_id]" value="{{ $ticketType->id }}">
                                        <input
                                            type="number"
                                            name="items[{{ $i }}][quantity]"
                                            min="0"
                                            max="{{ min(5, max(0, $remaining)) }}"
                                            value="{{ old("items.{$i}.quantity", 0) }}"
                                            @disabled($remaining <= 0)
                                            class="w-20 rounded-lg border border-stone-300 px-2 py-1.5 text-sm text-center disabled:bg-stone-100"
                                        >
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <p class="text-xs text-stone-500">Maksimal 5 tiket per pesanan. Stok ditahan 15 menit.</p>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                            <div class="sm:col-span-2">
                                <label for="buyer_name" class="block text-xs font-medium text-stone-700 mb-1">Nama Lengkap</label>
                                <input id="buyer_name" type="text" name="buyer_name" value="{{ old('buyer_name') }}" required class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label for="buyer_email" class="block text-xs font-medium text-stone-700 mb-1">Email</label>
                                <input id="buyer_email" type="email" name="buyer_email" value="{{ old('buyer_email') }}" required class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label for="buyer_whatsapp" class="block text-xs font-medium text-stone-700 mb-1">WhatsApp</label>
                                <input id="buyer_whatsapp" type="text" name="buyer_whatsapp" placeholder="081234567890" value="{{ old('buyer_whatsapp') }}" required class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                            </div>
                        </div>

                        <button type="submit" class="w-full sm:w-auto bg-amber-600 hover:bg-amber-700 text-white font-medium text-sm px-5 py-2.5 rounded-lg">
                            Pesan Tiket
                        </button>
                    </form>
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
