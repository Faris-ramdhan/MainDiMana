<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\TicketType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TicketType>
 */
class TicketTypeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'name' => fake()->randomElement(['Presale', 'Regular', 'VIP']).' '.fake()->unique()->numberBetween(1, 99999),
            'price' => fake()->randomElement([50000, 75000, 100000, 150000]),
            'quota' => fake()->numberBetween(50, 200),
            'sold_count' => 0,
            'reserved_count' => 0,
        ];
    }

    public function free(): static
    {
        return $this->state(fn (array $attributes) => [
            'price' => 0,
        ]);
    }

    public function paid(int $price = 75000): static
    {
        return $this->state(fn (array $attributes) => [
            'price' => $price,
        ]);
    }
}
