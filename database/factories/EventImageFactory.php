<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\EventImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EventImage>
 */
class EventImageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $index = fake()->numberBetween(1, 6);

        return [
            'event_id' => Event::factory(),
            'path' => "events/placeholders/{$index}.jpg",
            'sort_order' => fake()->numberBetween(0, 5),
        ];
    }
}
