<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name', 'MainDiMana'))</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="bg-stone-50 text-stone-900 antialiased min-h-screen">
    <header class="bg-white border-b border-stone-200 sticky top-0 z-20">
        <div class="max-w-6xl mx-auto px-4 py-3 flex items-center justify-between">
            <a href="{{ route('events.index') }}" class="text-xl font-bold tracking-tight text-amber-600">
                MainDiMana
            </a>
            <a href="/admin" class="text-sm font-medium text-stone-600 hover:text-stone-900">
                Panel EO / Admin
            </a>
        </div>
    </header>

    <main class="max-w-6xl mx-auto px-4 py-6">
        @yield('content')
    </main>

    @stack('scripts')
</body>
</html>
