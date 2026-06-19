<?php

namespace App\Domain\Events\Enums;

enum ReminderType: string
{
    case ThreeDays = 'three_days';
    case TwentyFourHours = 'twenty_four_hours';

    public function hoursAhead(): int
    {
        return match ($this) {
            self::ThreeDays => 72,
            self::TwentyFourHours => 24,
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
