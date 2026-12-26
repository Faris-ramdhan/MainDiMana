<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\TicketType;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class StockAuditCommand extends Command
{
    protected $signature = 'stock:audit';

    protected $description = 'Audit stock and ticket invariants I1, I2, I3, and I5 (read-only)';

    public function handle(): int
    {
        $violations = [];

        $pendingByType = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', OrderStatus::Pending->value)
            ->groupBy('order_items.ticket_type_id')
            ->selectRaw('order_items.ticket_type_id, SUM(order_items.quantity) as total_qty')
            ->pluck('total_qty', 'ticket_type_id');

        $paidByType = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', OrderStatus::Paid->value)
            ->groupBy('order_items.ticket_type_id')
            ->selectRaw('order_items.ticket_type_id, SUM(order_items.quantity) as total_qty')
            ->pluck('total_qty', 'ticket_type_id');

        foreach (TicketType::query()->orderBy('id')->get() as $tt) {
            $expectedReserved = (int) ($pendingByType[$tt->id] ?? 0);
            $expectedSold = (int) ($paidByType[$tt->id] ?? 0);

            if ($tt->reserved_count !== $expectedReserved) {
                $violations[] = "I1 ticket_type#{$tt->id}: reserved_count={$tt->reserved_count}, expected={$expectedReserved}";
            }
            if ($tt->sold_count !== $expectedSold) {
                $violations[] = "I2 ticket_type#{$tt->id}: sold_count={$tt->sold_count}, expected={$expectedSold}";
            }
            if ($tt->sold_count + $tt->reserved_count > $tt->quota) {
                $violations[] = "I3 ticket_type#{$tt->id}: sold({$tt->sold_count})+reserved({$tt->reserved_count}) > quota({$tt->quota})";
            }
        }

        $ticketCounts = DB::table('tickets')
            ->groupBy('order_id')
            ->selectRaw('order_id, COUNT(*) as cnt')
            ->pluck('cnt', 'order_id');

        $itemCounts = DB::table('order_items')
            ->groupBy('order_id')
            ->selectRaw('order_id, SUM(quantity) as qty')
            ->pluck('qty', 'order_id');

        foreach (Order::query()->orderBy('id')->get() as $order) {
            $tickets = (int) ($ticketCounts[$order->id] ?? 0);
            $expectedQty = (int) ($itemCounts[$order->id] ?? 0);

            if ($order->status === OrderStatus::Paid) {
                if ($tickets !== 0 && $tickets !== $expectedQty) {
                    $violations[] = "I5 order#{$order->id} (paid): tickets={$tickets}, expected 0 or {$expectedQty}";
                }
            } elseif ($tickets > 0) {
                $violations[] = "I5 order#{$order->id} ({$order->status->value}): has {$tickets} tickets, expected 0";
            }
        }

        if ($violations === []) {
            $this->info('stock:audit OK — tidak ada pelanggaran I1, I2, I3, atau I5.');

            return self::SUCCESS;
        }

        foreach ($violations as $line) {
            $this->error($line);
        }

        return self::FAILURE;
    }
}
