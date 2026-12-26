<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\TicketType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'ticket_type_id' => function (array $attributes) {
                $eventId = Order::query()->whereKey($attributes['order_id'])->value('event_id');

                return TicketType::factory()->create(['event_id' => $eventId])->id;
            },
            'quantity' => 1,
            'unit_price' => 100000,
        ];
    }
}
