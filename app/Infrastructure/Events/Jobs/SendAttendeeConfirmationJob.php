<?php

namespace App\Infrastructure\Events\Jobs;

use App\Infrastructure\Events\Mail\AttendeeRegisteredMail;
use App\Models\EventAttendee;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendAttendeeConfirmationJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $attendeeId,
    ) {}

    public function handle(): void
    {
        $attendee = EventAttendee::with('event')->findOrFail($this->attendeeId);

        \Mail::to($attendee->email)->send(new AttendeeRegisteredMail($attendee));

        $attendee->update(['confirmation_sent_at' => now()]);
    }
}
