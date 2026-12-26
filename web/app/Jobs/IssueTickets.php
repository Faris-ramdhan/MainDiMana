<?php

namespace App\Jobs;

use App\Enums\OrderStatus;
use App\Mail\OrderTicketsReady;
use App\Models\Order;
use App\Services\TicketEngineClient;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class IssueTickets implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60, 120, 300];

    public function __construct(public int $orderId) {}

    public function uniqueId(): string
    {
        return (string) $this->orderId;
    }

    public function handle(TicketEngineClient $client): void
    {
        $order = Order::query()->with('event')->find($this->orderId);
        if (! $order || $order->status !== OrderStatus::Paid) {
            return;
        }

        // Call ticket engine outside any DB transaction.
        $client->generateTickets($order->id);

        $shouldSend = DB::transaction(function () use ($order): bool {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->first();

            return $locked !== null
                && $locked->status === OrderStatus::Paid
                && $locked->ticket_sent_at === null;
        }, 3);

        if (! $shouldSend) {
            return;
        }

        // Email delivery is at-least-once: duplicate is only possible if the process
        // crashes after sending and before ticket_sent_at is written.
        Mail::to($order->buyer_email)->send(new OrderTicketsReady($order));

        Order::query()
            ->whereKey($order->id)
            ->whereNull('ticket_sent_at')
            ->update(['ticket_sent_at' => now('UTC')]);
    }
}
