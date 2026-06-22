<?php

declare(strict_types=1);

namespace App\Infrastructure\Events\Notifications\Listeners;

use App\Domain\Events\Contracts\EventAttendeeRepositoryInterface;
use App\Infrastructure\Events\Notifications\AttendeeRegisteredNotification;
use App\Infrastructure\Events\Notifications\EventReminderNotification;
use App\Models\EventAttendee;
use Illuminate\Notifications\Events\NotificationSent;

final class MarkAttendeeNotified
{
    public function __construct(
        private readonly EventAttendeeRepositoryInterface $attendees,
    ) {}

    public function handle(NotificationSent $event): void
    {
        if ($event->channel !== 'mail') {
            return;
        }

        if (! $event->notifiable instanceof EventAttendee) {
            return;
        }

        $attendee = $event->notifiable;

        if ($event->notification instanceof AttendeeRegisteredNotification) {
            $attendee->update(['confirmation_sent_at' => now()]);

            return;
        }

        if ($event->notification instanceof EventReminderNotification) {
            $this->attendees->markReminderSent($attendee, $event->notification->reminderType);
        }
    }
}
