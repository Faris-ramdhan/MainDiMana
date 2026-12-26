<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\OrderStatus;
use App\Jobs\IssueTickets;
use App\Models\Event;
use App\Models\Order;
use App\Models\TicketType;
use DomainException;
use Illuminate\Support\Facades\DB;

class MarkOrderPaid
{
    /**
     * @return array{order: Order, changed: bool}
     */
    public function handle(int $orderId): array
    {
        $result = DB::transaction(function () use ($orderId): array {
            // Lock order: orders -> events (shared) -> ticket_types (ordered by id)
            $order = Order::query()->whereKey($orderId)->lockForUpdate()->first();
            if (! $order) {
                throw new DomainException('Pesanan tidak ditemukan.');
            }

            if ($order->status === OrderStatus::Paid) {
                return ['order' => $order, 'changed' => false];
            }

            $now = now('UTC');

            if ($order->status !== OrderStatus::Pending) {
                throw new DomainException('Pesanan tidak dapat dibayar karena status bukan pending.');
            }

            if ($now->gte($order->expires_at)) {
                throw new DomainException('Pesanan sudah kedaluwarsa dan tidak dapat dibayar.');
            }

            $event = Event::query()->whereKey($order->event_id)->sharedLock()->first();
            if (! $event || $event->status === EventStatus::Rejected || $event->end_time->lte($now)) {
                throw new DomainException('Event sudah ditolak atau selesai sehingga pesanan tidak dapat dibayar.');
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
                    $qty = $qtyByType[$ttId];
                    $tt->reserved_count -= $qty;
                    $tt->sold_count += $qty;
                    $tt->save();
                }
            }

            $order->status = OrderStatus::Paid;
            $order->paid_at = $now;
            $order->save();

            return ['order' => $order, 'changed' => true];
        }, 3);

        // Dispatch strictly after transaction commit (no HTTP/email inside transaction).
        if ($result['changed']) {
            IssueTickets::dispatch($result['order']->id)->afterCommit();
        }

        return $result;
    }
}
