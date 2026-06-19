<?php

namespace App\Infrastructure\Events\Jobs;

use App\Domain\Events\Contracts\EventAttendeeRepositoryInterface;
use App\Domain\Events\Enums\ReminderType;
use App\Infrastructure\Events\Mail\EventReminderMail;
use App\Models\EventAttendee;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendEventReminderJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $attendeeId,
        public readonly ReminderType $reminderType,
    ) {}

    public function handle(EventAttendeeRepositoryInterface $attendees): void
    {
        $attendee = EventAttendee::with('event')->findOrFail($this->attendeeId);

        \Mail::to($attendee->email)->send(new EventReminderMail($attendee, $this->reminderType));

        $attendees->markReminderSent($attendee, $this->reminderType);
    }
}
