@extends('layouts.app')

@section('title', 'Gate Scanner — '.$event->title.' — MainDiMana')

@push('head')
    <meta name="robots" content="noindex, nofollow">
@endpush

@section('content')
    <div class="max-w-xl mx-auto space-y-5">
        <div>
            <x-ui.badge tone="orange">Gate Scanner</x-ui.badge>
            <h1 class="font-display text-4xl font-extrabold uppercase text-cream mt-2">{{ $event->title }}</h1>
            <p class="text-sm text-cream-muted">
                {{ $event->venue_name }} &middot;
                {{ $event->start_time->timezone($displayTz)->format('d M Y, H:i') }} WIB
            </p>
        </div>

        <x-ui.card padding="p-4" class="space-y-3">
            <label for="gate-token-input" class="block text-xs font-semibold uppercase tracking-wider text-cream-muted">Token Gate</label>
            <div class="flex gap-2">
                <input
                    id="gate-token-input"
                    type="password"
                    placeholder="Tempel token gate di sini"
                    autocomplete="off"
                    class="flex-1 min-h-11 rounded-lg bg-ink border border-line px-3.5 py-2 text-sm text-cream focus:border-lime-gig"
                >
                <x-ui.button id="save-token-btn" type="button" variant="primary">Simpan</x-ui.button>
            </div>
            <p class="text-xs text-cream-muted">Token hanya disimpan sementara di <code>sessionStorage</code> browser ini.</p>
        </x-ui.card>

        {{-- Instant scan result box (NO transition/animation delay) --}}
        <div id="result-box" class="bg-surface text-cream border-2 border-line rounded-2xl p-6 text-center">
            <div id="result-icon" class="mx-auto mb-2 w-12 h-12 flex items-center justify-center">
                <svg class="w-10 h-10 opacity-70" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4h6v6H4V4zm10 0h6v6h-6V4zM4 14h6v6H4v-6zm10 0h3v3h-3v-3zm3 3h3v3h-3v-3z"/>
                </svg>
            </div>
            <p id="result-title" class="font-display text-4xl font-extrabold uppercase tracking-tight">SIAP MEMINDAI</p>
            <p id="result-detail" class="text-sm mt-2 opacity-90">Masukkan token gate, lalu nyalakan kamera atau tempel data QR.</p>
        </div>

        <x-ui.card padding="p-4" class="space-y-3">
            <div class="flex items-center justify-between gap-3">
                <h2 class="font-display text-xl font-bold uppercase text-cream">Scanner Kamera</h2>
                <x-ui.button id="toggle-camera-btn" type="button" variant="secondary">Mulai Kamera</x-ui.button>
            </div>
            <div id="qr-reader" class="w-full overflow-hidden rounded-lg"></div>
        </x-ui.card>

        <x-ui.card padding="p-4" class="space-y-3">
            <h2 class="font-display text-xl font-bold uppercase text-cream">Input Manual (Cadangan)</h2>
            <textarea
                id="manual-qr-input"
                rows="3"
                placeholder='{"event_id":1,"ticket_code":"...","signature":"..."}'
                class="w-full rounded-lg bg-ink border border-line px-3 py-2 text-xs font-mono text-cream focus:border-lime-gig"
            ></textarea>
            <x-ui.button id="manual-verify-btn" type="button" variant="primary" class="w-full">
                Verifikasi Manual
            </x-ui.button>
        </x-ui.card>
    </div>
@endsection

@push('scripts')
    <script id="gate-config" type="application/json">@json(['event_id' => $event->id, 'verify_url' => $verifyUrl])</script>
    @vite(['resources/js/gate-scanner.js'])
@endpush
