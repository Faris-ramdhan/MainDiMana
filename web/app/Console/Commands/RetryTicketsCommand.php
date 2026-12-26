<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Jobs\IssueTickets;
use App\Models\Order;
use Illuminate\Console\Command;

class RetryTicketsCommand extends Command
{
    protected $signature = 'tickets:retry';

    protected $description = 'Re-dispatch ticket generation for paid orders older than 2 minutes without ticket_sent_at';

    public function handle(): int
    {
        $cutoff = now('UTC')->subMinutes(2);

        $orderIds = Order::query()
            ->where('status', OrderStatus::Paid->value)
            ->whereNull('ticket_sent_at')
            ->where('paid_at', '<=', $cutoff)
            ->orderBy('id')
            ->pluck('id');

        foreach ($orderIds as $orderId) {
            IssueTickets::dispatch((int) $orderId);
        }

        $this->info("Dispatched {$orderIds->count()} ticket job(s).");

        return self::SUCCESS;
    }
}
