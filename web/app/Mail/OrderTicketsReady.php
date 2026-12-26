<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderTicketsReady extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order)
    {
        $this->order->loadMissing('event');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'E-Ticket MainDiMana — '.$this->order->event->title,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.order-tickets-ready',
            with: [
                'order' => $this->order,
                'orderUrl' => route('orders.show', $this->order->order_code),
                'displayTz' => config('app.display_timezone', 'Asia/Jakarta'),
            ],
        );
    }
}
