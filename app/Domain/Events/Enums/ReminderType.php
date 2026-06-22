<?php

declare(strict_types=1);

namespace App\Domain\Events\Enums;

enum ReminderType: string
{
    case ThreeDays = 'three_days';
    case TwentyFourHours = 'twenty_four_hours';

    /**
     * How many hours before the event this reminder window is centred on.
     * The value comes from config so operators can tune it via env without
     * touching code (EVENT_REMINDER_3D_HOURS / EVENT_REMINDER_24H_HOURS).
     */
    public function hoursAhead(): int
    {
        return match ($this) {
            self::ThreeDays => (int) config('events.reminders.three_day_hours', 72),
            self::TwentyFourHours => (int) config('events.reminders.day_hours', 24),
        };
    }

    public function labelForMail(): string
    {
        return match ($this) {
            self::ThreeDays => '3 days',
            self::TwentyFourHours => '24 hours',
        };
    }
}
