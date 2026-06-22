<?php

declare(strict_types=1);

namespace App\Domain\Events\Contracts;

use App\Domain\Events\Enums\ReminderType;
use App\Models\EventAttendee;

interface AttendeeNotifier
{
    public function sendRegistrationConfirmation(EventAttendee $attendee): void;

    public function sendReminder(EventAttendee $attendee, ReminderType $type): void;
}
