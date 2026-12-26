<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Event;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_code' => (string) Str::ulid(),
            'idempotency_key' => (string) Str::uuid(),
            'event_id' => Event::factory()->published(),
            'buyer_name' => fake()->name(),
            'buyer_email' => fake()->safeEmail(),
            'buyer_whatsapp' => '08'.fake()->numerify('##########'),
            'total_amount' => 100000,
            'status' => OrderStatus::Pending,
            'payment_url' => null,
            'expires_at' => now()->addMinutes(15),
            'paid_at' => null,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => OrderStatus::Pending,
            'paid_at' => null,
        ]);
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => OrderStatus::Paid,
            'paid_at' => now(),
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => OrderStatus::Expired,
            'expires_at' => now()->subMinute(),
            'paid_at' => null,
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => OrderStatus::Failed,
            'paid_at' => null,
        ]);
    }

    public function free(): static
    {
        return $this->state(fn (array $attributes) => [
            'total_amount' => 0,
        ]);
    }
}
