<div style="font-family: sans-serif; color: #1c1917; max-width: 560px; margin: 0 auto;">
    <h2 style="color: #d97706;">MainDiMana</h2>
    <p>Halo {{ $order->buyer_name }},</p>
    <p>Pembayaran pesanan <strong>{{ $order->order_code }}</strong> untuk event <strong>{{ $order->event->title }}</strong> telah diterima dan e-ticket kamu sudah siap.</p>
    <p>
        <strong>Venue:</strong> {{ $order->event->venue_name }}<br>
        <strong>Waktu:</strong> {{ $order->event->start_time->timezone($displayTz)->format('d M Y, H:i') }} WIB
    </p>
    <p>
        <a href="{{ $orderUrl }}" style="display: inline-block; background: #d97706; color: #ffffff; padding: 10px 18px; text-decoration: none; border-radius: 6px; font-weight: 600;">
            Lihat E-Ticket
        </a>
    </p>
    <p style="font-size: 12px; color: #57534e;">Atau buka tautan ini: {{ $orderUrl }}</p>
</div>
