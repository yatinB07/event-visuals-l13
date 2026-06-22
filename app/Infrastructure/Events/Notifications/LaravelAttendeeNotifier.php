<?php

declare(strict_types=1);

namespace App\Infrastructure\Events\Notifications;

use App\Domain\Events\Contracts\AttendeeNotifier;
use App\Domain\Events\Enums\ReminderType;
use App\Models\EventAttendee;

class LaravelAttendeeNotifier implements AttendeeNotifier
{
    public function sendRegistrationConfirmation(EventAttendee $attendee): void
    {
        $attendee->notify(new AttendeeRegisteredNotification($attendee));
    }

    public function sendReminder(EventAttendee $attendee, ReminderType $type): void
    {
        $attendee->notify(new EventReminderNotification($attendee, $type));
    }
}
