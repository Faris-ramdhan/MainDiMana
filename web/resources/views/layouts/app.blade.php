<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name', 'MainDiMana'))</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="bg-ink text-cream antialiased min-h-screen flex flex-col">
    <header x-data="{ open: false }" class="sticky top-0 z-30 bg-ink/95 backdrop-blur border-b border-line">
        <div class="max-w-6xl mx-auto px-4 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('events.index') }}" class="flex items-center gap-2.5 min-h-11">
                <img src="{{ asset('images/logo-header.png') }}" alt="Logo MainDiMana" width="36" height="36" class="w-9 h-9 object-contain">
                <span class="font-display text-2xl font-extrabold uppercase tracking-tight text-cream">
                    Main<span class="text-lime-gig">Di</span>Mana
                </span>
            </a>

            <nav class="hidden md:flex items-center gap-2" aria-label="Navigasi utama">
                <a href="{{ route('events.index') }}#jelajah" class="min-h-11 inline-flex items-center px-3 text-sm font-medium text-cream-muted hover:text-cream transition">
                    Jelajah
                </a>
                <a href="{{ route('events.index') }}#cara-kerja" class="min-h-11 inline-flex items-center px-3 text-sm font-medium text-cream-muted hover:text-cream transition">
                    Cara Kerja
                </a>
                <x-ui.button href="/admin" variant="secondary" class="ml-2">
                    Panel EO
                </x-ui.button>
            </nav>

            <button
                type="button"
                @click="open = !open"
                :aria-expanded="open"
                aria-label="Toggle menu navigasi"
                class="md:hidden min-h-11 min-w-11 inline-flex items-center justify-center rounded-lg border border-line text-cream"
            >
                <svg x-show="!open" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
                <svg x-show="open" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <nav x-show="open" x-cloak class="md:hidden border-t border-line bg-surface px-4 py-3 flex flex-col gap-2" aria-label="Navigasi ponsel">
            <a @click="open = false" href="{{ route('events.index') }}#jelajah" class="min-h-11 flex items-center text-sm font-medium text-cream">Jelajah</a>
            <a @click="open = false" href="{{ route('events.index') }}#cara-kerja" class="min-h-11 flex items-center text-sm font-medium text-cream">Cara Kerja</a>
            <x-ui.button href="/admin" variant="secondary" class="w-full">Panel EO</x-ui.button>
        </nav>
    </header>

    <main class="flex-1 w-full @yield('main_class', 'max-w-6xl mx-auto px-4 py-6')">
        @yield('content')
    </main>

    <footer class="border-t border-line bg-surface/60 mt-12">
        <div class="max-w-6xl mx-auto px-4 py-8 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 text-sm text-cream-muted">
            <div class="flex items-center gap-3">
                <img src="{{ asset('images/logo-header.png') }}" alt="MainDiMana" width="28" height="28" class="w-7 h-7 object-contain">
                <div>
                    <p class="font-semibold text-cream">MainDiMana</p>
                    <p class="text-xs">Proyek portofolio — pembayaran pada situs ini bersifat simulasi.</p>
                </div>
            </div>
            <div class="flex items-center gap-4 text-xs">
                <a href="{{ route('events.index') }}#jelajah" class="hover:text-cream min-h-11 inline-flex items-center">Jelajah</a>
                <a href="{{ route('events.index') }}#cara-kerja" class="hover:text-cream min-h-11 inline-flex items-center">Cara Kerja</a>
                <a href="/admin" class="hover:text-cream min-h-11 inline-flex items-center">Panel EO</a>
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
