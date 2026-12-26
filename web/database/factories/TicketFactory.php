<?php

namespace Database\Factories;

use App\Enums\TicketStatus;
use App\Models\Order;
use App\Models\Ticket;
use App\Models\TicketType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory()->paid(),
            'event_id' => fn (array $attributes) => Order::query()->whereKey($attributes['order_id'])->value('event_id'),
            'ticket_type_id' => fn (array $attributes) => TicketType::factory()->create(['event_id' => $attributes['event_id']])->id,
            'ticket_code' => (string) Str::uuid(),
            'signature' => hash('sha256', Str::random(32)),
            'status' => TicketStatus::Unused,
            'checked_in_at' => null,
        ];
    }

    public function unused(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TicketStatus::Unused,
            'checked_in_at' => null,
        ]);
    }

    public function used(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TicketStatus::Used,
            'checked_in_at' => now(),
        ]);
    }

    public function void(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TicketStatus::Void,
            'checked_in_at' => null,
        ]);
    }
}
