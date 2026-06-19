<?php

namespace Database\Factories;

use App\Domain\Events\Enums\ReminderType;
use App\Models\Event;
use App\Models\EventAttendee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EventAttendee>
 */
class EventAttendeeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'confirmation_sent_at' => null,
            'reminder_3d_sent_at' => null,
            'reminder_24h_sent_at' => null,
        ];
    }

    public function confirmed(): static
    {
        return $this->state(['confirmation_sent_at' => now()]);
    }

    public function reminderSent(ReminderType $type): static
    {
        $column = match ($type) {
            ReminderType::ThreeDays => 'reminder_3d_sent_at',
            ReminderType::TwentyFourHours => 'reminder_24h_sent_at',
        };

        return $this->state([$column => now()]);
    }
}
