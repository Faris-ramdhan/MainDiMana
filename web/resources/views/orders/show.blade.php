@extends('layouts.app')

@section('title', 'Pesanan '.$order->order_code.' — MainDiMana')

@push('head')
    <meta name="robots" content="noindex, nofollow">
@endpush

@section('content')
    @php
        $stepIndex = match ($order->status->value) {
            'paid' => empty($tickets) ? 3 : 4,
            'expired' => 3,
            default => 3,
        };
        $steps = ['Pilih tiket', 'Data diri', 'Bayar', 'Tiket'];
    @endphp

    <div class="max-w-2xl mx-auto space-y-6">
        <a href="{{ route('events.show', $order->event->slug) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-lime-gig hover:underline min-h-11">
            &larr; Kembali ke event
        </a>

        {{-- 4-step progress indicator --}}
        <ol class="grid grid-cols-4 gap-2 text-center" aria-label="Tahap pesanan">
            @foreach ($steps as $idx => $label)
                @php($num = $idx + 1)
                <li class="rounded-lg border px-2 py-2 text-xs font-semibold {{ $num <= $stepIndex ? 'bg-lime-gig text-ink border-lime-gig' : 'bg-surface text-cream-muted border-line' }}">
                    {{ $num }}. {{ $label }}
                </li>
            @endforeach
        </ol>

        <x-ui.card padding="p-6" class="space-y-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-xs uppercase tracking-wider text-cream-muted">Kode Pesanan</p>
                    <h1 class="font-mono text-lg sm:text-xl font-bold text-cream break-all">{{ $order->order_code }}</h1>
                </div>
                <x-ui.badge :tone="match ($order->status->value) {
                    'paid' => 'lime',
                    'expired' => 'orange',
                    default => 'dark',
                }">
                    {{ strtoupper($order->status->value) }}
                </x-ui.badge>
            </div>

            @if ($errors->any())
                <div class="rounded-xl border border-orange-gig/60 bg-orange-gig/10 p-3 text-sm text-cream">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($order->status->value === 'pending')
                <div class="bg-ink border border-lime-gig/50 rounded-xl p-4 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <p class="font-semibold text-cream text-sm">Menunggu pembayaran</p>
                            <p class="text-xs text-cream-muted">
                                Batas: {{ $order->expires_at->timezone($displayTz)->format('d M Y, H:i:s') }} WIB
                            </p>
                        </div>
                        <span id="order-countdown" class="font-mono text-2xl font-extrabold text-lime-gig">--:--</span>
                    </div>

                    @if ($canSimulatePayment)
                        <form method="POST" action="{{ route('orders.simulate-pay', $order->order_code) }}">
                            @csrf
                            <x-ui.button type="submit" variant="primary" class="w-full sm:w-auto">
                                Simulasikan Pembayaran
                            </x-ui.button>
                        </form>
                    @endif
                </div>
            @endif

            <div class="border-t border-line pt-4 text-sm space-y-1">
                <p class="font-display text-2xl font-bold uppercase text-cream">{{ $order->event->title }}</p>
                <p class="text-cream-muted">{{ $order->event->venue_name }}</p>
                <p class="text-cream-muted/80">
                    {{ $order->event->start_time->timezone($displayTz)->format('d M Y, H:i') }} WIB
                </p>
            </div>

            <div class="border-t border-line pt-4">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-cream-muted mb-2">Rincian Tiket</h2>
                <div class="divide-y divide-line text-sm">
                    @foreach ($order->items as $item)
                        <div class="py-2.5 flex items-center justify-between">
                            <span class="text-cream">{{ $item->ticketType->name }} &times; {{ $item->quantity }}</span>
                            <span class="font-semibold text-cream">
                                {{ $item->unit_price === 0 ? 'Gratis' : 'Rp '.number_format($item->unit_price * $item->quantity, 0, ',', '.') }}
                            </span>
                        </div>
                    @endforeach
                </div>
                <div class="border-t border-line mt-2 pt-3 flex items-center justify-between font-bold">
                    <span class="text-cream">Total</span>
                    <span class="font-display text-2xl font-extrabold text-lime-gig">
                        {{ $order->total_amount === 0 ? 'Gratis' : 'Rp '.number_format($order->total_amount, 0, ',', '.') }}
                    </span>
                </div>
            </div>

            <div class="border-t border-line pt-4 text-xs text-cream-muted space-y-0.5">
                <p><span class="font-semibold text-cream">Pembeli:</span> {{ $order->buyer_name }}</p>
                <p><span class="font-semibold text-cream">Email:</span> {{ $order->buyer_email }}</p>
                <p><span class="font-semibold text-cream">WhatsApp:</span> {{ $order->buyer_whatsapp }}</p>
            </div>
        </x-ui.card>

        @if ($order->status->value === 'paid')
            <div class="space-y-4">
                <h2 class="font-display text-3xl font-extrabold uppercase text-cream">E-Ticket</h2>

                @if (empty($tickets))
                    <x-ui.card class="border-orange-gig/50 text-sm text-cream">
                        Tiket sedang dibuat. Silakan muat ulang halaman ini beberapa saat lagi.
                    </x-ui.card>
                @else
                    <div class="grid grid-cols-1 gap-4">
                        @foreach ($tickets as $ticket)
                            {{-- Physical ticket-style layout; pure black-on-white QR with NO animation --}}
                            <div class="bg-surface border border-line rounded-2xl overflow-hidden flex flex-col sm:flex-row">
                                <div class="flex-1 p-5 flex flex-col justify-between gap-3">
                                    <div>
                                        <x-ui.badge tone="lime">{{ $ticket['ticket_type_name'] }}</x-ui.badge>
                                        <p class="font-display text-2xl font-extrabold uppercase text-cream mt-2">{{ $order->event->title }}</p>
                                        <p class="text-xs text-cream-muted mt-1">
                                            {{ $order->event->venue_name }} &middot;
                                            {{ $order->event->start_time->timezone($displayTz)->format('d M Y, H:i') }} WIB
                                        </p>
                                    </div>
                                    <div class="pt-3 border-t border-dashed border-line">
                                        <p class="text-[11px] uppercase tracking-wider text-cream-muted">Kode Tiket</p>
                                        <p class="font-mono text-xs text-cream break-all">{{ $ticket['ticket_code'] }}</p>
                                    </div>
                                </div>
                                <div class="sm:border-l sm:border-dashed border-t sm:border-t-0 border-line p-5 flex items-center justify-center bg-surface-raised">
                                    <div class="bg-white p-3 rounded-lg w-44 h-44 flex items-center justify-center [&>svg]:w-full [&>svg]:h-full">
                                        {!! $ticket['qr_svg'] !!}
                                    </div>
                                </div>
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
