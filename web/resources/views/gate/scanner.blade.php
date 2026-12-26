@extends('layouts.app')

@section('title', 'Gate Scanner — '.$event->title.' — MainDiMana')

@push('head')
    <meta name="robots" content="noindex, nofollow">
@endpush

@section('content')
    <div class="max-w-xl mx-auto space-y-5">
        <div>
            <p class="text-xs font-medium text-amber-700 uppercase tracking-wide">Gate Scanner</p>
            <h1 class="text-2xl font-bold text-stone-900">{{ $event->title }}</h1>
            <p class="text-sm text-stone-600">
                {{ $event->venue_name }} &middot;
                {{ $event->start_time->timezone($displayTz)->format('d M Y, H:i') }} WIB
            </p>
        </div>

        <div class="bg-white border border-stone-200 rounded-xl p-4 space-y-3">
            <label for="gate-token-input" class="block text-sm font-medium text-stone-700">Token Gate</label>
            <div class="flex gap-2">
                <input
                    id="gate-token-input"
                    type="password"
                    placeholder="Tempel token gate di sini"
                    autocomplete="off"
                    class="flex-1 rounded-lg border border-stone-300 px-3 py-2 text-sm"
                >
                <button id="save-token-btn" type="button" class="bg-amber-600 hover:bg-amber-700 text-white text-sm font-medium px-4 py-2 rounded-lg">
                    Simpan
                </button>
            </div>
            <p class="text-xs text-stone-500">Token hanya disimpan sementara di <code>sessionStorage</code> browser ini.</p>
        </div>

        <div id="result-box" class="bg-stone-100 text-stone-700 border-2 border-stone-300 rounded-2xl p-6 text-center transition">
            <p id="result-title" class="text-2xl font-extrabold tracking-tight">SIAP MEMINDAI</p>
            <p id="result-detail" class="text-sm mt-2">Masukkan token gate, lalu nyalakan kamera atau tempel data QR.</p>
        </div>

        <div class="bg-white border border-stone-200 rounded-xl p-4 space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-semibold text-stone-900">Scanner Kamera</h2>
                <button id="toggle-camera-btn" type="button" class="bg-stone-900 hover:bg-stone-800 text-white text-xs font-medium px-3 py-1.5 rounded-lg">
                    Mulai Kamera
                </button>
            </div>
            <div id="qr-reader" class="w-full overflow-hidden rounded-lg"></div>
        </div>

        <div class="bg-white border border-stone-200 rounded-xl p-4 space-y-3">
            <h2 class="text-sm font-semibold text-stone-900">Input Manual (Cadangan)</h2>
            <textarea
                id="manual-qr-input"
                rows="3"
                placeholder='{"event_id":1,"ticket_code":"...","signature":"..."}'
                class="w-full rounded-lg border border-stone-300 px-3 py-2 text-xs font-mono"
            ></textarea>
            <button id="manual-verify-btn" type="button" class="w-full bg-amber-600 hover:bg-amber-700 text-white text-sm font-medium px-4 py-2 rounded-lg">
                Verifikasi Manual
            </button>
        </div>
    </div>
@endsection

@push('scripts')
    <script id="gate-config" type="application/json">@json(['event_id' => $event->id, 'verify_url' => $verifyUrl])</script>
    @vite(['resources/js/gate-scanner.js'])
@endpush
