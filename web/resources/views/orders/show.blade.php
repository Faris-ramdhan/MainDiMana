@extends('layouts.app')

@section('title', 'Pesanan '.$order->order_code.' — MainDiMana')

@push('head')
    <meta name="robots" content="noindex, nofollow">
@endpush

@section('content')
    <div class="max-w-2xl mx-auto space-y-5">
        <a href="{{ route('events.show', $order->event->slug) }}" class="inline-block text-sm text-amber-700 hover:underline">
            &larr; Kembali ke event
        </a>

        <div class="bg-white border border-stone-200 rounded-xl p-6 space-y-4">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-xs text-stone-500">Kode Pesanan</p>
                    <h1 class="font-mono text-lg font-bold text-stone-900">{{ $order->order_code }}</h1>
                </div>
                <span class="text-xs font-semibold px-3 py-1 rounded-full {{ match ($order->status->value) {
                    'paid' => 'bg-green-100 text-green-800',
                    'expired' => 'bg-stone-200 text-stone-700',
                    default => 'bg-amber-100 text-amber-800',
                } }}">
                    {{ strtoupper($order->status->value) }}
                </span>
            </div>

            @if ($errors->any())
                <div class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($order->status->value === 'pending')
                <div class="bg-amber-50 border border-amber-200 rounded-lg p-3 text-sm text-amber-900">
                    <p class="font-medium">Menunggu pembayaran</p>
                    <p class="text-xs mt-0.5">
                        Batas waktu: {{ $order->expires_at->timezone($displayTz)->format('d M Y, H:i:s') }} WIB
                        (<span id="order-countdown" class="font-mono font-semibold">--:--</span>)
                    </p>
                    @if ($canSimulatePayment)
                        <form method="POST" action="{{ route('orders.simulate-pay', $order->order_code) }}" class="mt-3">
                            @csrf
                            <button type="submit" class="bg-green-600 hover:bg-green-700 text-white text-xs font-semibold px-4 py-2 rounded-lg">
                                Simulasikan Pembayaran
                            </button>
                        </form>
                    @endif
                </div>
            @endif

            <div class="border-t border-stone-200 pt-4 text-sm space-y-1">
                <p class="font-semibold text-stone-900">{{ $order->event->title }}</p>
                <p class="text-stone-600">{{ $order->event->venue_name }}</p>
                <p class="text-stone-500">
                    {{ $order->event->start_time->timezone($displayTz)->format('d M Y, H:i') }} WIB
                </p>
            </div>

            <div class="border-t border-stone-200 pt-4">
                <h2 class="text-sm font-semibold text-stone-900 mb-2">Rincian Tiket</h2>
                <div class="divide-y divide-stone-100 text-sm">
                    @foreach ($order->items as $item)
                        <div class="py-2 flex items-center justify-between">
                            <span>{{ $item->ticketType->name }} &times; {{ $item->quantity }}</span>
                            <span class="font-medium">
                                {{ $item->unit_price === 0 ? 'Gratis' : 'Rp '.number_format($item->unit_price * $item->quantity, 0, ',', '.') }}
                            </span>
                        </div>
                    @endforeach
                </div>
                <div class="border-t border-stone-200 mt-2 pt-3 flex items-center justify-between font-bold">
                    <span>Total</span>
                    <span>
                        {{ $order->total_amount === 0 ? 'Gratis' : 'Rp '.number_format($order->total_amount, 0, ',', '.') }}
                    </span>
                </div>
            </div>

            <div class="border-t border-stone-200 pt-4 text-xs text-stone-600 space-y-0.5">
                <p><span class="font-medium">Pembeli:</span> {{ $order->buyer_name }}</p>
                <p><span class="font-medium">Email:</span> {{ $order->buyer_email }}</p>
                <p><span class="font-medium">WhatsApp:</span> {{ $order->buyer_whatsapp }}</p>
            </div>
        </div>

        @if ($order->status->value === 'paid')
            <div class="bg-white border border-stone-200 rounded-xl p-6 space-y-4">
                <h2 class="text-lg font-semibold text-stone-900">E-Ticket</h2>
                @if (empty($tickets))
                    <div class="bg-amber-50 border border-amber-200 rounded-lg p-4 text-sm text-amber-900">
                        Tiket sedang dibuat. Silakan muat ulang halaman ini beberapa saat lagi.
                    </div>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @foreach ($tickets as $ticket)
                            <div class="border border-stone-200 rounded-lg p-4 text-center space-y-2">
                                <p class="text-sm font-semibold text-stone-900">{{ $ticket['ticket_type_name'] }}</p>
                                <div class="mx-auto w-48 h-48 [&>svg]:w-full [&>svg]:h-full">
                                    {!! $ticket['qr_svg'] !!}
                                </div>
                                <p class="font-mono text-[11px] text-stone-600 break-all">{{ $ticket['ticket_code'] }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif
    </div>
@endsection

@if ($order->status->value === 'pending')
    @push('scripts')
        <script id="order-expires-data" type="application/json">@json(['expires_at' => $order->expires_at->toIso8601String()])</script>
        <script>
            (function () {
                const el = document.getElementById('order-countdown');
                if (!el) return;
                const data = JSON.parse(document.getElementById('order-expires-data').textContent);
                const target = new Date(data.expires_at).getTime();

                function tick() {
                    const diff = Math.max(0, Math.floor((target - Date.now()) / 1000));
                    const mins = String(Math.floor(diff / 60)).padStart(2, '0');
                    const secs = String(diff % 60).padStart(2, '0');
                    el.textContent = diff > 0 ? `${mins}:${secs}` : 'Habis';
                }

                tick();
                setInterval(tick, 1000);
            })();
        </script>
    @endpush
@endif
