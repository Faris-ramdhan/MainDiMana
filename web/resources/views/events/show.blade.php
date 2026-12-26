@extends('layouts.app')

@section('title', $event->title.' — MainDiMana')

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
@endpush

@section('content')
    <a href="{{ route('events.index') }}#jelajah" class="inline-flex items-center gap-1.5 text-sm font-medium text-lime-gig hover:underline mb-4 min-h-11">
        &larr; Kembali ke Jelajah
    </a>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 pb-20 lg:pb-0">
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-surface border border-line rounded-2xl overflow-hidden">
                <div class="aspect-video bg-ink">
                    @if ($event->poster_path)
                        <img src="{{ Storage::disk('public')->url($event->poster_path) }}" alt="{{ $event->title }}" class="w-full h-full object-cover">
                    @else
                        <div class="w-full h-full bg-halftone flex items-center justify-center text-cream-muted text-sm uppercase tracking-widest">
                            MainDiMana
                        </div>
                    @endif
                </div>
                <div class="p-6 space-y-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-ui.badge tone="lime">{{ $event->genre->value }}</x-ui.badge>
                        @if ($isFinished)
                            <x-ui.badge tone="orange">Sudah selesai</x-ui.badge>
                        @endif
                    </div>

                    <h1 class="font-display text-4xl sm:text-5xl font-extrabold uppercase text-cream leading-[0.98]">
                        {{ $event->title }}
                    </h1>

                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-line text-sm">
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider text-cream-muted mb-0.5">Waktu (WIB)</dt>
                            <dd class="text-cream">
                                {{ $event->start_time->timezone($displayTz)->format('d M Y, H:i') }} WIB
                                &ndash;
                                {{ $event->end_time->timezone($displayTz)->format('d M Y, H:i') }} WIB
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider text-cream-muted mb-0.5">Venue</dt>
                            <dd class="text-cream font-medium">{{ $event->venue_name }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-xs font-semibold uppercase tracking-wider text-cream-muted mb-0.5">Alamat</dt>
                            <dd class="text-cream-muted">{{ $event->address }}</dd>
                        </div>
                    </dl>
                </div>
            </div>

            <x-ui.card id="pilih-tiket" padding="p-6" class="scroll-mt-20">
                <h2 class="font-display text-3xl font-extrabold uppercase text-cream mb-4">Jenis Tiket</h2>

                @if ($event->ticketTypes->isEmpty())
                    <p class="text-sm text-cream-muted">Belum ada jenis tiket tersedia.</p>
                @elseif ($isFinished)
                    <div class="divide-y divide-line">
                        @foreach ($event->ticketTypes as $ticketType)
                            @php $remaining = $ticketType->remaining(); @endphp
                            <div class="py-3.5 flex items-center justify-between gap-4">
                                <div>
                                    <p class="font-semibold text-cream">{{ $ticketType->name }}</p>
                                    <p class="text-xs text-cream-muted">
                                        @if ($remaining > 0)
                                            Sisa {{ $remaining }} tiket
                                        @else
                                            <span class="text-orange-gig font-semibold">Habis</span>
                                        @endif
                                    </p>
                                </div>
                                <div class="text-sm font-bold text-lime-gig">
                                    {{ $ticketType->price === 0 ? 'Gratis' : 'Rp '.number_format($ticketType->price, 0, ',', '.') }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    @if ($errors->any())
                        <div class="mb-4 rounded-xl border border-orange-gig/60 bg-orange-gig/10 p-4 text-sm text-cream">
                            <ul class="list-disc list-inside space-y-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @php
                        $ticketState = $event->ticketTypes->values()->map(fn ($tt, $i) => [
                            'price' => (int) $tt->price,
                            'max' => min(5, max(0, $tt->remaining())),
                            'qty' => (int) old("items.{$i}.quantity", 0),
                        ]);
                    @endphp

                    <form
                        id="checkout-form"
                        method="POST"
                        action="{{ route('orders.store', $event->slug) }}"
                        class="space-y-5"
                        x-data="{
                            items: @js($ticketState),
                            submitting: false,
                            totalQty() { return this.items.reduce((s, it) => s + it.qty, 0); },
                            totalPrice() { return this.items.reduce((s, it) => s + it.qty * it.price, 0); },
                            formatRp(n) { return n === 0 ? 'Gratis' : 'Rp ' + n.toLocaleString('id-ID'); },
                            inc(i) { if (this.items[i].qty < this.items[i].max && this.totalQty() < 5) this.items[i].qty++; },
                            dec(i) { if (this.items[i].qty > 0) this.items[i].qty--; },
                        }"
                        @submit="submitting = true"
                    >
                        @csrf
                        <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $idempotencyKey) }}">

                        <div class="divide-y divide-line">
                            @foreach ($event->ticketTypes as $i => $ticketType)
                                @php $remaining = $ticketType->remaining(); @endphp
                                <div class="py-4 flex items-center justify-between gap-4">
                                    <div>
                                        <p class="font-semibold text-cream">{{ $ticketType->name }}</p>
                                        <p class="text-xs text-cream-muted mt-0.5">
                                            <span class="font-semibold text-lime-gig">
                                                {{ $ticketType->price === 0 ? 'Gratis' : 'Rp '.number_format($ticketType->price, 0, ',', '.') }}
                                            </span>
                                            &middot;
                                            @if ($remaining > 0)
                                                Sisa {{ $remaining }} tiket
                                            @else
                                                <span class="text-orange-gig font-semibold">Habis</span>
                                            @endif
                                        </p>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <input type="hidden" name="items[{{ $i }}][ticket_type_id]" value="{{ $ticketType->id }}">
                                        <input type="hidden" name="items[{{ $i }}][quantity]" x-model.number="items[{{ $i }}].qty">
                                        <button
                                            type="button"
                                            @click="dec({{ $i }})"
                                            :disabled="items[{{ $i }}].qty <= 0"
                                            aria-label="Kurangi {{ $ticketType->name }}"
                                            class="min-w-11 min-h-11 rounded-lg border border-line bg-ink text-cream text-lg font-bold disabled:opacity-40"
                                        >&minus;</button>
                                        <span class="w-8 text-center font-mono font-bold text-cream" x-text="items[{{ $i }}].qty">0</span>
                                        <button
                                            type="button"
                                            @click="inc({{ $i }})"
                                            :disabled="items[{{ $i }}].qty >= items[{{ $i }}].max || totalQty() >= 5"
                                            aria-label="Tambah {{ $ticketType->name }}"
                                            class="min-w-11 min-h-11 rounded-lg border border-line bg-ink text-lime-gig text-lg font-bold disabled:opacity-40"
                                        >+</button>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="flex items-center justify-between bg-ink border border-line rounded-xl px-4 py-3 text-sm">
                            <span class="text-cream-muted">Estimasi Total (<span x-text="totalQty()">0</span>/5 tiket)</span>
                            <span class="font-display text-2xl font-extrabold text-lime-gig" x-text="formatRp(totalPrice())">Gratis</span>
                        </div>
                        <p class="text-xs text-cream-muted">Total akhir dihitung di server. Stok ditahan 15 menit setelah dipesan.</p>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                            <div class="sm:col-span-2">
                                <x-ui.input id="buyer_name" name="buyer_name" label="Nama Lengkap" :value="old('buyer_name')" required />
                            </div>
                            <x-ui.input id="buyer_email" type="email" name="buyer_email" label="Email" :value="old('buyer_email')" required />
                            <x-ui.input id="buyer_whatsapp" name="buyer_whatsapp" label="WhatsApp" placeholder="081234567890" :value="old('buyer_whatsapp')" required />
                        </div>

                        <x-ui.button type="submit" variant="primary" class="w-full sm:w-auto" x-bind:disabled="submitting">
                            <span x-show="!submitting">Pesan Tiket</span>
                            <span x-show="submitting" x-cloak>Memproses...</span>
                        </x-ui.button>

                        {{-- Mobile sticky checkout bar --}}
                        <div class="lg:hidden fixed bottom-0 inset-x-0 z-20 bg-ink/95 backdrop-blur border-t border-line px-4 py-3 flex items-center justify-between gap-4">
                            <div>
                                <p class="text-[11px] uppercase tracking-wider text-cream-muted">Total (<span x-text="totalQty()">0</span> tiket)</p>
                                <p class="font-display text-xl font-extrabold text-lime-gig" x-text="formatRp(totalPrice())">Gratis</p>
                            </div>
                            <x-ui.button type="submit" variant="primary" x-bind:disabled="submitting">
                                <span x-show="!submitting">Beli Tiket</span>
                                <span x-show="submitting" x-cloak>Memproses...</span>
                            </x-ui.button>
                        </div>
                    </form>
                @endif
            </x-ui.card>
        </div>

        <div>
            <div class="bg-surface border border-line rounded-2xl overflow-hidden lg:sticky lg:top-20">
                <div class="p-4 border-b border-line">
                    <h2 class="font-display text-xl font-bold uppercase text-cream">Lokasi Venue</h2>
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
            const el = document.getElementById('event-detail-map');
            if (!window.L) {
                el.className = 'w-full p-6 text-center text-sm text-cream-muted bg-surface';
                el.textContent = 'Peta gagal dimuat.';
                return;
            }
            const point = JSON.parse(document.getElementById('event-detail-data').textContent);
            const map = L.map('event-detail-map').setView([point.lat, point.lng], 15);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors',
            }).addTo(map);
            const popup = document.createElement('span');
            popup.style.color = '#F5F1E6';
            popup.textContent = point.venue;
            L.marker([point.lat, point.lng]).addTo(map).bindPopup(popup);
        })();
    </script>
@endpush
