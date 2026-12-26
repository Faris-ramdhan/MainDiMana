<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\OrderStatus;
use App\Models\Event;
use App\Models\Order;
use App\Models\TicketType;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreateOrder
{
    /**
     * @param  array<int, array{ticket_type_id: int|string, quantity: int|string}>  $items
     * @return array{order: Order, created: bool}
     */
    public function handle(
        int $eventId,
        string $idempotencyKey,
        array $items,
        string $buyerName,
        string $buyerEmail,
        string $buyerWhatsapp,
    ): array {
        $normalizedWhatsapp = self::normalizeWhatsapp($buyerWhatsapp);
        if ($normalizedWhatsapp === null) {
            throw ValidationException::withMessages([
                'buyer_whatsapp' => 'Nomor WhatsApp tidak valid.',
            ]);
        }

        $requested = $this->normalizeItems($items);

        try {
            return DB::transaction(function () use ($eventId, $idempotencyKey, $requested, $buyerName, $buyerEmail, $normalizedWhatsapp): array {
                // 1. Check idempotency_key first.
                $existing = Order::query()->where('idempotency_key', $idempotencyKey)->first();
                if ($existing !== null) {
                    return ['order' => $existing, 'created' => false];
                }

                $now = now('UTC');

                // 2. Lock order: events (shared lock).
                $event = Event::query()->whereKey($eventId)->sharedLock()->first();
                if (! $event || $event->status !== EventStatus::Published || $event->end_time->lte($now)) {
                    throw ValidationException::withMessages([
                        'event' => 'Event tidak tersedia untuk pemesanan.',
                    ]);
                }

                // 3. Lock requested ticket_types FOR UPDATE ordered by id.
                $ticketTypeIds = array_keys($requested);
                sort($ticketTypeIds);

                $lockedTypes = TicketType::query()
                    ->whereIn('id', $ticketTypeIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                if ($lockedTypes->count() !== count($ticketTypeIds)) {
                    throw ValidationException::withMessages([
                        'items' => 'Jenis tiket tidak valid.',
                    ]);
                }

                foreach ($ticketTypeIds as $id) {
                    /** @var TicketType $tt */
                    $tt = $lockedTypes->get($id);
                    if ($tt->event_id !== $event->id) {
                        throw ValidationException::withMessages([
                            'items' => 'Jenis tiket bukan milik event ini.',
                        ]);
                    }
                }

                // 4. Verify stock for all requested ticket types before mutating anything.
                $totalAmount = 0;
                $lineItems = [];

                foreach ($ticketTypeIds as $id) {
                    /** @var TicketType $tt */
                    $tt = $lockedTypes->get($id);
                    $qty = $requested[$id];

                    if ($tt->remaining() < $qty) {
                        throw ValidationException::withMessages([
                            'items' => "Stok tiket {$tt->name} tidak mencukupi (sisa {$tt->remaining()}).",
                        ]);
                    }

                    $unitPrice = (int) $tt->price;
                    $totalAmount += $unitPrice * $qty;
                    $lineItems[] = [
                        'ticket_type_id' => $tt->id,
                        'quantity' => $qty,
                        'unit_price' => $unitPrice,
                    ];
                }

                // 5. Reserve stock and create order + order_items.
                foreach ($lineItems as $line) {
                    /** @var TicketType $tt */
                    $tt = $lockedTypes->get($line['ticket_type_id']);
                    $tt->reserved_count += $line['quantity'];
                    $tt->save();
                }

                $order = new Order([
                    'order_code' => (string) Str::ulid(),
                    'idempotency_key' => $idempotencyKey,
                    'event_id' => $event->id,
                    'buyer_name' => trim($buyerName),
                    'buyer_email' => strtolower(trim($buyerEmail)),
                    'buyer_whatsapp' => $normalizedWhatsapp,
                    'total_amount' => $totalAmount,
                    'expires_at' => $now->copy()->addMinutes(15),
                ]);
                $order->status = OrderStatus::Pending;
                $order->save();

                $order->items()->createMany($lineItems);

                return ['order' => $order, 'created' => true];
            }, 3);
        } catch (QueryException $e) {
            if ($this->isUniqueViolation($e)) {
                $existing = Order::query()->where('idempotency_key', $idempotencyKey)->first();
                if ($existing !== null) {
                    return ['order' => $existing, 'created' => false];
                }
            }

            throw $e;
        }
    }

    /**
     * @param  array<int, array{ticket_type_id: int|string, quantity: int|string}>  $items
     * @return array<int, int> map of ticket_type_id => quantity
     */
    private function normalizeItems(array $items): array
    {
        $seen = [];
        $requested = [];
        $totalQty = 0;

        foreach ($items as $row) {
            $rawId = $row['ticket_type_id'] ?? null;
            $rawQty = $row['quantity'] ?? 0;

            if ($rawId === null || filter_var($rawId, FILTER_VALIDATE_INT) === false) {
                throw ValidationException::withMessages(['items' => 'Jenis tiket tidak valid.']);
            }
            if (filter_var($rawQty, FILTER_VALIDATE_INT) === false) {
                throw ValidationException::withMessages(['items' => 'Jumlah tiket harus bilangan bulat.']);
            }

            $id = (int) $rawId;
            $qty = (int) $rawQty;

            if ($qty < 0) {
                throw ValidationException::withMessages(['items' => 'Jumlah tiket tidak boleh negatif.']);
            }
            if (isset($seen[$id])) {
                throw ValidationException::withMessages(['items' => 'Jenis tiket duplikat tidak diperbolehkan.']);
            }
            $seen[$id] = true;

            if ($qty === 0) {
                continue;
            }

            $requested[$id] = $qty;
            $totalQty += $qty;
        }

        if ($totalQty < 1 || $totalQty > 5) {
            throw ValidationException::withMessages([
                'items' => 'Total tiket per pesanan harus antara 1 sampai 5.',
            ]);
        }

        return $requested;
    }

    public static function normalizeWhatsapp(string $raw): ?string
    {
        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        if (! str_starts_with($digits, '62') || strlen($digits) < 10 || strlen($digits) > 15) {
            return null;
        }

        return $digits;
    }

    private function isUniqueViolation(QueryException $e): bool
    {
        $sqlState = $e->errorInfo[0] ?? null;
        $driverCode = $e->errorInfo[1] ?? null;

        return $sqlState === '23000' && (int) $driverCode === 1062;
    }
}
