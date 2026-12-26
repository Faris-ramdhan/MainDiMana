@extends('layouts.app')

@section('title', 'MainDiMana — Malam ini main di mana?')

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    @php
        $hasAnyFilter = $filters['weekend'] || $filters['price'] || $filters['genre'];
    @endphp
    @if (! $hasAnyFilter)
        <script>
            (function () {
                try {
                    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                    if (window.location.search && window.location.search.length > 1) return;
                    if (sessionStorage.getItem('mdm_preloader_seen') === '1') return;
                    document.documentElement.classList.add('mdm-show-preloader');
                    // Failsafe: never block page longer than 3s if main bundle fails.
                    window.__mdmPreloaderTimer = setTimeout(function () {
                        document.documentElement.classList.remove('mdm-show-preloader');
                        var el = document.getElementById('mdm-preloader');
                        if (el) el.remove();
                    }, 3000);
                } catch (e) {}
            })();
        </script>
    @endif
@endpush

@section('main_class', 'w-full')

@section('content')
    @php
        $hasActiveFilter = $filters['weekend'] || $filters['price'] || $filters['genre'];
    @endphp

    {{-- Preloader (only homepage, once per session, no filter, hidden without JS) --}}
    @if (! $hasActiveFilter)
        <div id="mdm-preloader" class="fixed inset-0 z-50 bg-ink flex-col items-center justify-center gap-4" aria-hidden="true">
            <div class="relative w-[60%] max-w-60 aspect-square flex items-center justify-center">
                <img src="{{ asset('images/preloader/mdm-1.png') }}" alt="" aria-hidden="true" data-frame="1" class="js-pl-frame w-full h-full object-contain absolute inset-0 opacity-100">
                <img src="{{ asset('images/preloader/mdm-2.png') }}" alt="" aria-hidden="true" data-frame="2" class="js-pl-frame w-full h-full object-contain absolute inset-0 opacity-0">
                <img src="{{ asset('images/preloader/mdm-3.png') }}" alt="" aria-hidden="true" data-frame="3" class="js-pl-frame w-full h-full object-contain absolute inset-0 opacity-0">
            </div>
            <p class="font-display text-3xl font-extrabold uppercase tracking-wider text-cream">
                Main<span class="text-lime-gig">Di</span>Mana
            </p>
        </div>
    @endif

    {{-- a. Hero --}}
    <section id="hero-section" class="relative overflow-hidden border-b border-line bg-halftone">
        <div class="max-w-6xl mx-auto px-4 py-12 sm:py-20 grid grid-cols-1 md:grid-cols-12 gap-8 items-center">
            <div class="md:col-span-7 space-y-5 relative z-10">
                <div class="js-hero-badge">
                    <x-ui.badge tone="orange">Bandung Raya &middot; Ticketing QR</x-ui.badge>
                </div>
                <h1 class="font-display text-5xl sm:text-6xl lg:text-7xl font-extrabold uppercase leading-[0.95] text-cream">
                    <span class="js-hero-line block">Malam ini</span>
                    <span class="js-hero-line block text-lime-gig">main di mana?</span>
                </h1>
                <p class="js-hero-copy text-base sm:text-lg text-cream-muted max-w-xl leading-relaxed">
                    Dari gigs kolektif sampai konser akhir pekan, semua ada di satu peta. Pilih panggungmu, amankan tiket tanpa bikin akun, lalu masuk cukup dengan satu scan.
                </p>
                <div class="js-hero-cta flex flex-wrap gap-3 pt-1">
                    <x-ui.button href="#jelajah" variant="primary" class="hover:-translate-y-0.5">
                        Cari Event
                    </x-ui.button>
                    <x-ui.button href="#cara-kerja" variant="secondary" class="hover:-translate-y-0.5">
                        Cara Kerja
                    </x-ui.button>
                </div>
            </div>

            <div class="md:col-span-5 flex justify-center relative">
                <svg class="js-float hidden sm:block absolute -top-2 right-6 w-8 h-8 text-lime-gig" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M13 2L3 14h7l-1 8 10-12h-7l1-8z"/>
                </svg>
                <svg class="js-float hidden sm:block absolute bottom-4 left-4 w-7 h-7 text-orange-gig" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M12 2l2.2 6.8L21 11l-6.8 2.2L12 20l-2.2-6.8L3 11l6.8-2.2L12 2z"/>
                </svg>
                <div id="hero-logo-wrap" class="relative w-48 h-48 sm:w-64 sm:h-64 lg:w-72 lg:h-72 drop-shadow-[0_18px_40px_rgba(200,241,9,0.18)]">
                    <img src="{{ asset('images/preloader/mdm-1.png') }}" alt="" aria-hidden="true" class="js-hero-wave w-full h-full object-contain absolute inset-0 opacity-0">
                    <img src="{{ asset('images/preloader/mdm-2.png') }}" alt="" aria-hidden="true" class="js-hero-wave w-full h-full object-contain absolute inset-0 opacity-0">
                    <img src="{{ asset('images/preloader/mdm-3.png') }}" alt="Logo pick gitar MainDiMana" width="320" height="320" class="js-hero-wave w-full h-full object-contain absolute inset-0 opacity-100">
                </div>
            </div>
        </div>
    </section>

    {{-- Genre marquee ribbon --}}
    <div class="mdm-marquee overflow-hidden border-b border-line bg-lime-gig text-ink py-2.5 select-none" aria-hidden="true">
        <div class="mdm-marquee-track font-display text-lg font-extrabold uppercase tracking-wider">
            @for ($dup = 0; $dup < 2; $dup++)
                <div class="flex items-center gap-8 pr-8">
                    @foreach ($genres as $g)
                        <span class="flex items-center gap-8">
                            <span>{{ $g->value }}</span>
                            <span class="text-orange-gig">&#9889;</span>
                        </span>
                    @endforeach
                </div>
            @endfor
        </div>
    </div>

    {{-- b. Cara Kerja (3 steps + scroll-scrubbed connecting line) --}}
    <section id="cara-kerja" class="border-b border-line bg-surface/50 py-14 scroll-mt-16">
        <div class="max-w-6xl mx-auto px-4">
            <div class="mb-8">
                <p class="text-xs font-semibold uppercase tracking-widest text-orange-gig mb-1">Cara Kerja</p>
                <h2 class="font-display text-4xl font-extrabold uppercase text-cream">3 Langkah Mudah</h2>
            </div>

            <div class="hidden md:block relative h-1 bg-line rounded-full mb-6 overflow-hidden" aria-hidden="true">
                <div id="steps-progress-line" class="h-full w-full bg-lime-gig origin-left scale-x-0"></div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <x-ui.card class="js-step-card hover:-translate-y-0.5 transition duration-200 flex flex-col gap-3">
                    <div class="flex items-center justify-between">
                        <span class="font-display text-5xl font-extrabold text-lime-gig leading-none">01</span>
                        <div class="w-10 h-10 rounded-lg bg-lime-gig/15 text-lime-gig flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.828 0l-4.243-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        </div>
                    </div>
                    <h3 class="font-display text-2xl font-bold uppercase text-cream">Temukan di Peta</h3>
                    <p class="text-sm text-cream-muted">Lihat jadwal event musik di sekitar Bandung Raya lewat pin peta dan saring berdasarkan akhir pekan, harga, atau genre.</p>
                </x-ui.card>

                <x-ui.card class="js-step-card hover:-translate-y-0.5 transition duration-200 flex flex-col gap-3">
                    <div class="flex items-center justify-between">
                        <span class="font-display text-5xl font-extrabold text-lime-gig leading-none">02</span>
                        <div class="w-10 h-10 rounded-lg bg-orange-gig/15 text-orange-gig flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        </div>
                    </div>
                    <h3 class="font-display text-2xl font-bold uppercase text-cream">Pesan Tanpa Akun</h3>
                    <p class="text-sm text-cream-muted">Pilih jumlah tiket (maks. 5), cukup isi nama, email, dan WhatsApp. Stok ditahan otomatis 15 menit saat kamu checkout.</p>
                </x-ui.card>

                <x-ui.card class="js-step-card hover:-translate-y-0.5 transition duration-200 flex flex-col gap-3">
                    <div class="flex items-center justify-between">
                        <span class="font-display text-5xl font-extrabold text-lime-gig leading-none">03</span>
                        <div class="w-10 h-10 rounded-lg bg-lime-gig/15 text-lime-gig flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4h6v6H4V4zm10 0h6v6h-6V4zM4 14h6v6H4v-6zm10 0h3v3h-3v-3zm3 3h3v3h-3v-3z"/></svg>
                        </div>
                    </div>
                    <h3 class="font-display text-2xl font-bold uppercase text-cream">Masuk dengan QR</h3>
                    <p class="text-sm text-cream-muted">Setiap tiket punya kode unik anti-palsu dan hanya bisa dipakai sekali saat dipindai di pintu masuk venue.</p>
                </x-ui.card>
            </div>
        </div>
    </section>

    {{-- c. Akhir Pekan Ini (hidden if empty) --}}
    @if ($weekendEvents->isNotEmpty())
        <section class="max-w-6xl mx-auto px-4 py-14">
            <div class="flex flex-wrap items-end justify-between gap-4 mb-6">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-widest text-lime-gig mb-1">Sabtu &ndash; Minggu Terdekat</p>
                    <h2 class="font-display text-4xl font-extrabold uppercase text-cream">Akhir Pekan Ini</h2>
                </div>
                <a href="{{ route('events.index', ['weekend' => 1]) }}#jelajah" class="text-sm font-semibold text-lime-gig hover:underline min-h-11 inline-flex items-center">
                    Lihat semua &rarr;
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                @foreach ($weekendEvents as $ev)
                    <a href="{{ route('events.show', $ev->slug) }}" class="js-event-card group bg-surface border border-line rounded-xl overflow-hidden hover:border-lime-gig hover:-translate-y-0.5 transition duration-200 flex flex-col">
                        <div class="aspect-video bg-ink overflow-hidden">
                            @if ($ev->poster_path)
                                <img src="{{ Storage::disk('public')->url($ev->poster_path) }}" alt="{{ $ev->title }}" class="w-full h-full object-cover transition duration-300 group-hover:scale-105">
                            @else
                                <div class="w-full h-full bg-halftone-orange flex items-center justify-center text-cream-muted text-xs uppercase tracking-widest">
                                    MainDiMana
                                </div>
                            @endif
                        </div>
                        <div class="p-4 flex flex-col flex-1">
                            <div class="flex items-center justify-between gap-2 mb-2">
                                <x-ui.badge tone="dark">{{ $ev->genre->value }}</x-ui.badge>
                                <span class="text-xs font-bold text-lime-gig">{{ $ev->priceLabel() }}</span>
                            </div>
                            <h3 class="font-display text-xl font-bold uppercase text-cream leading-tight mb-1 line-clamp-2">{{ $ev->title }}</h3>
                            <p class="text-xs text-cream-muted">{{ $ev->start_time->timezone($displayTz)->format('d M Y, H:i') }} WIB</p>
                            <p class="text-xs text-cream-muted/80 mt-auto pt-2 truncate">{{ $ev->venue_name }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- d. Jelajah (filter chip + list + sticky dark map) --}}
    <section id="jelajah" class="max-w-6xl mx-auto px-4 py-14 scroll-mt-16" x-data="{ tab: 'list' }">
        <div class="flex flex-wrap items-end justify-between gap-4 mb-6">
            <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-orange-gig mb-1">Peta &amp; Jadwal</p>
                <h2 class="font-display text-4xl font-extrabold uppercase text-cream">Jelajah Event</h2>
            </div>
            <p class="text-sm text-cream-muted">
                Menampilkan <span class="font-bold text-cream">{{ $events->count() }}</span> event
            </p>
        </div>

        <form method="GET" action="{{ route('events.index') }}#jelajah" class="bg-surface border border-line rounded-xl p-4 mb-6">
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.chip :active="$filters['weekend']" :href="route('events.index', array_filter(['weekend' => $filters['weekend'] ? null : '1', 'price' => $filters['price'], 'genre' => $filters['genre']])).'#jelajah'">
                    Akhir pekan ini
                </x-ui.chip>
                <x-ui.chip :active="$filters['price'] === 'free'" :href="route('events.index', array_filter(['weekend' => $filters['weekend'] ? '1' : null, 'price' => $filters['price'] === 'free' ? null : 'free', 'genre' => $filters['genre']])).'#jelajah'">
                    Gratis
                </x-ui.chip>
                <x-ui.chip :active="$filters['price'] === 'paid'" :href="route('events.index', array_filter(['weekend' => $filters['weekend'] ? '1' : null, 'price' => $filters['price'] === 'paid' ? null : 'paid', 'genre' => $filters['genre']])).'#jelajah'">
                    Berbayar
                </x-ui.chip>

                <div class="relative">
                    <select name="genre" onchange="this.form.submit()" aria-label="Filter genre" class="appearance-none min-h-11 rounded-full bg-ink border border-line hover:border-lime-gig/60 pl-4 pr-10 py-2 text-sm text-cream cursor-pointer transition focus:border-lime-gig focus:outline-none">
                        <option value="" class="bg-surface text-cream">Semua Genre</option>
                        @foreach ($genres as $g)
                            <option value="{{ $g->value }}" class="bg-surface text-cream" @selected($filters['genre'] === $g->value)>{{ $g->value }}</option>
                        @endforeach
                    </select>
                    <svg class="pointer-events-none w-4 h-4 text-cream-muted absolute right-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </div>

                @if ($filters['weekend'])
                    <input type="hidden" name="weekend" value="1">
                @endif
                @if ($filters['price'])
                    <input type="hidden" name="price" value="{{ $filters['price'] }}">
                @endif

                @if ($hasActiveFilter)
                    <x-ui.button href="{{ route('events.index') }}#jelajah" variant="ghost">
                        Reset Filter
                    </x-ui.button>
                @endif
            </div>
        </form>

        {{-- Mobile List/Map toggle --}}
        <div class="flex lg:hidden gap-2 mb-4">
            <x-ui.button
                @click="tab = 'list'"
                x-bind:class="tab === 'list' ? 'bg-lime-gig text-ink' : 'bg-surface text-cream border border-line'"
                class="flex-1"
            >
                Daftar ({{ $events->count() }})
            </x-ui.button>
            <x-ui.button
                @click="tab = 'map'; $nextTick(() => { if (window.__mainDiManaMap) window.__mainDiManaMap.invalidateSize(); })"
                x-bind:class="tab === 'map' ? 'bg-lime-gig text-ink' : 'bg-surface text-cream border border-line'"
                class="flex-1"
            >
                Peta
            </x-ui.button>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 lg:items-stretch">
            {{-- Event List --}}
            <div x-bind:class="tab === 'list' ? 'block' : 'hidden lg:block'" class="lg:min-h-130">
                @if ($events->isEmpty())
                    <x-ui.card padding="p-10" class="text-center space-y-2 h-full flex flex-col items-center justify-center">
                        @if ($hasActiveFilter)
                            <p class="font-display text-2xl font-bold uppercase text-cream">Belum ada event yang cocok</p>
                            <p class="text-sm text-cream-muted">Coba ubah atau reset filter di atas.</p>
                            <div class="pt-2">
                                <x-ui.button href="{{ route('events.index') }}#jelajah" variant="secondary">Reset Filter</x-ui.button>
                            </div>
                        @else
                            <p class="font-display text-2xl font-bold uppercase text-cream">Belum ada event terjadwal</p>
                            <p class="text-sm text-cream-muted">Nantikan jadwal gigs berikutnya di MainDiMana.</p>
                        @endif
                    </x-ui.card>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @foreach ($events as $event)
                            <a
                                href="{{ route('events.show', $event->slug) }}"
                                data-event-url="{{ route('events.show', $event->slug) }}"
                                class="js-event-card js-pin-link group bg-surface border border-line rounded-xl overflow-hidden hover:border-lime-gig hover:-translate-y-0.5 transition duration-200 flex flex-col"
                            >
                                <div class="aspect-video bg-ink overflow-hidden">
                                    @if ($event->poster_path)
                                        <img src="{{ Storage::disk('public')->url($event->poster_path) }}" alt="{{ $event->title }}" class="w-full h-full object-cover transition duration-300 group-hover:scale-105">
                                    @else
                                        <div class="w-full h-full bg-halftone flex items-center justify-center text-cream-muted text-xs uppercase tracking-widest">
                                            MainDiMana
                                        </div>
                                    @endif
                                </div>
                                <div class="p-4 flex flex-col flex-1">
                                    <div class="flex items-center justify-between gap-2 mb-2">
                                        <x-ui.badge tone="dark">{{ $event->genre->value }}</x-ui.badge>
                                        <span class="text-xs font-bold text-lime-gig">{{ $event->priceLabel() }}</span>
                                    </div>
                                    <h3 class="font-display text-xl font-bold uppercase text-cream leading-tight mb-1 line-clamp-2">{{ $event->title }}</h3>
                                    <p class="text-xs text-cream-muted mb-1">
                                        {{ $event->start_time->timezone($displayTz)->format('d M Y, H:i') }} WIB
                                    </p>
                                    <p class="text-xs text-cream-muted/80 mt-auto truncate">{{ $event->venue_name }}</p>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Map (sticky on desktop, same min height as list) --}}
            <div x-bind:class="tab === 'map' ? 'block' : 'hidden lg:block'">
                <div class="bg-surface border border-line rounded-xl overflow-hidden lg:sticky lg:top-20">
                    <div id="events-map" class="w-full h-95 sm:h-120 lg:h-130 z-0"></div>
                </div>
            </div>
        </div>
    </section>

    {{-- e. Ajakan untuk EO --}}
    <section class="max-w-6xl mx-auto px-4 py-10">
        <div class="bg-surface border border-line rounded-2xl p-8 sm:p-10 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-6 bg-halftone">
            <div class="space-y-2 max-w-xl">
                <x-ui.badge tone="orange">Untuk Event Organizer</x-ui.badge>
                <h2 class="font-display text-4xl font-extrabold uppercase text-cream">Punya Gigs di Bandung?</h2>
                <p class="text-sm text-cream-muted">Kelola event, jenis tiket, dan token gate scanner sendiri langsung dari Panel EO.</p>
            </div>
            <x-ui.button href="/admin" variant="primary" class="shrink-0">
                Buka Panel EO
            </x-ui.button>
        </div>
    </section>
@endsection

@push('scripts')
    <script id="map-events-data" type="application/json">@json($mapEvents)</script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script>
        (function () {
            const mapEl = document.getElementById('events-map');
            if (!window.L) {
                mapEl.className = 'w-full p-6 text-center text-sm text-cream-muted bg-surface';
                mapEl.textContent = 'Peta gagal dimuat. Daftar event tetap dapat dilihat di samping.';
                return;
            }
            const events = JSON.parse(document.getElementById('map-events-data').textContent || '[]');
            const bandung = [-6.9175, 107.6191];
            const map = L.map('events-map').setView(bandung, 12);
            window.__mainDiManaMap = map;
            window.__mainDiManaMarkers = {};

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors',
            }).addTo(map);

            if (!events.length) {
                return;
            }

            const limeIcon = L.divIcon({
                className: 'mdm-pin-wrapper',
                html: '<div class="mdm-pin"></div>',
                iconSize: [18, 18],
                iconAnchor: [9, 9],
                popupAnchor: [0, -10],
            });

            const bounds = [];
            events.forEach((ev) => {
                const latLng = [ev.latitude, ev.longitude];
                bounds.push(latLng);

                const container = document.createElement('div');
                container.style.minWidth = '180px';

                const title = document.createElement('div');
                title.style.fontWeight = '700';
                title.style.marginBottom = '2px';
                title.style.color = '#F5F1E6';
                title.textContent = ev.title;

                const meta = document.createElement('div');
                meta.style.fontSize = '12px';
                meta.style.color = '#BDB8AA';
                meta.textContent = `${ev.genre} · ${ev.start_time}`;

                const venue = document.createElement('div');
                venue.style.fontSize = '12px';
                venue.style.color = '#F5F1E6';
                venue.style.margin = '4px 0';
                venue.textContent = `${ev.venue_name} (${ev.price_label})`;

                const link = document.createElement('a');
                link.href = ev.url;
                link.textContent = 'Lihat detail →';
                link.style.fontSize = '12px';
                link.style.fontWeight = '700';
                link.style.color = '#C8F109';

                container.append(title, meta, venue, link);
                const marker = L.marker(latLng, { icon: limeIcon }).addTo(map).bindPopup(container);
                window.__mainDiManaMarkers[ev.url] = marker;
            });

            if (bounds.length === 1) {
                map.setView(bounds[0], 14);
            } else {
                map.fitBounds(bounds, { padding: [40, 40] });
            }

            // Pulse matching map pin on event card hover.
            document.querySelectorAll('.js-pin-link').forEach((card) => {
                const url = card.getAttribute('data-event-url');
                card.addEventListener('mouseenter', () => {
                    const m = window.__mainDiManaMarkers[url];
                    const pin = m && m.getElement() && m.getElement().querySelector('.mdm-pin');
                    if (pin) pin.classList.add('is-active');
                });
                card.addEventListener('mouseleave', () => {
                    const m = window.__mainDiManaMarkers[url];
                    const pin = m && m.getElement() && m.getElement().querySelector('.mdm-pin');
                    if (pin) pin.classList.remove('is-active');
                });
            });
        })();
    </script>
@endpush
