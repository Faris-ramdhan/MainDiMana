<?php

namespace Database\Factories;

use App\Enums\EventStatus;
use App\Enums\Genre;
use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->sentence(3);
        $start = now()->addDays(fake()->numberBetween(1, 30))->setMinute(0)->setSecond(0);

        return [
            'user_id' => User::factory()->eo(),
            'title' => $title,
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(6)),
            'poster_path' => null,
            'venue_name' => fake()->company(),
            'address' => fake()->address(),
            'latitude' => fake()->latitude(-6.98, -6.84),
            'longitude' => fake()->longitude(107.54, 107.72),
            'start_time' => $start,
            'end_time' => (clone $start)->addHours(3),
            'genre' => fake()->randomElement(Genre::cases()),
            'status' => EventStatus::Draft,
            'gate_token_hash' => null,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => EventStatus::Draft,
        ]);
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => EventStatus::Published,
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => EventStatus::Rejected,
        ]);
    }
}
