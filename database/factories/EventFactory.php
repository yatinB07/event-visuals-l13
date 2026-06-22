<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    protected $model = Event::class;

    public function definition(): array
    {
        $type = fake()->randomElement(config('events.types'));
        $lat = fake()->latitude();
        $lng = fake()->longitude();
        $startsAt = fake()->numberBetween(strtotime('-1 year'), strtotime('+1 year'));

        return [
            'user_id' => User::factory(),
            'type' => $type,
            'status' => fake()->randomElement(['draft', 'published', 'cancelled', 'sold_out']),
            'created_time' => $startsAt,
            'latitude' => $lat,
            'longitude' => $lng,
            'location_label' => null,
            'timezone' => null,
            'payload' => [
                'name' => ucwords(fake()->word().' '.fake()->word().' '.fake()->word()),
                'category' => $type,
                'description' => fake()->sentence(),
                'venue' => ['name' => fake()->company(), 'capacity' => fake()->numberBetween(20, 50000)],
                'location' => ['lat' => $lat, 'lng' => $lng],
                'schedule' => ['starts_at' => $startsAt, 'ends_at' => $startsAt + 7200],
                'pricing' => ['currency' => 'USD', 'min_price' => fake()->numberBetween(0, 50) * 5],
                'tags' => ['live', 'in-person'],
            ],
        ];
    }

    public function published(): static
    {
        return $this->state(['status' => 'published']);
    }

    public function withLocation(string $label = 'New York', string $timezone = 'America/New_York'): static
    {
        return $this->state([
            'location_label' => $label,
            'timezone' => $timezone,
        ]);
    }

    public function withImages(int $count = 2): static
    {
        return $this->has(
            EventImageFactory::new()->count($count),
            'images'
        );
    }
}
