<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\TicketType;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpireOrdersCommand extends Command
{
    protected $signature = 'orders:expire';

    protected $description = 'Expire overdue pending orders and release reserved stock';

    public function handle(): int
    {
        $now = now('UTC');

        $orderIds = Order::query()
            ->where('status', OrderStatus::Pending->value)
            ->where('expires_at', '<=', $now)
            ->orderBy('id')
            ->pluck('id');

        $expiredCount = 0;

        foreach ($orderIds as $orderId) {
            $didExpire = DB::transaction(function () use ($orderId): bool {
                // Lock order: orders -> ticket_types (ordered by id)
                $order = Order::query()->whereKey($orderId)->lockForUpdate()->first();
                $txNow = now('UTC');

                if (! $order || $order->status !== OrderStatus::Pending || $order->expires_at->gt($txNow)) {
                    return false;
                }

                $qtyByType = [];
                foreach ($order->items()->get() as $item) {
                    $qtyByType[$item->ticket_type_id] = ($qtyByType[$item->ticket_type_id] ?? 0) + $item->quantity;
                }

                $ticketTypeIds = array_keys($qtyByType);
                sort($ticketTypeIds);

                if ($ticketTypeIds !== []) {
                    $lockedTypes = TicketType::query()
                        ->whereIn('id', $ticketTypeIds)
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->get()
                        ->keyBy('id');

                    foreach ($ticketTypeIds as $ttId) {
                        /** @var TicketType $tt */
                        $tt = $lockedTypes->get($ttId);
                        $tt->reserved_count = max(0, $tt->reserved_count - $qtyByType[$ttId]);
                        $tt->save();
                    }
                }

                $order->status = OrderStatus::Expired;
                $order->save();

                return true;
            }, 3);

            if ($didExpire) {
                $expiredCount++;
            }
        }

        $this->info("Expired {$expiredCount} order(s).");

        return self::SUCCESS;
    }
}
