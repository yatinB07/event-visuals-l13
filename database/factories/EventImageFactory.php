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
        $count = (int) config('events.placeholder_count', 6);
        $ext = (string) config('events.placeholder_extension', 'svg');
        $index = fake()->numberBetween(1, $count);

        return [
            'event_id' => Event::factory(),
            'path' => "events/placeholders/{$index}.{$ext}",
            'sort_order' => fake()->numberBetween(0, $count - 1),
        ];
    }
}
