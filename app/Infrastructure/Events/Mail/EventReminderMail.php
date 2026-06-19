<?php

namespace App\Infrastructure\Events\Mail;

use App\Domain\Events\Enums\ReminderType;
use App\Models\EventAttendee;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EventReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly EventAttendee $attendee,
        public readonly ReminderType $reminderType,
    ) {}

    public function envelope(): Envelope
    {
        $eventTitle = $this->attendee->event?->payload['name'] ?? 'your event';
        $label = $this->reminderType->labelForMail();

        return new Envelope(
            subject: "Reminder: {$eventTitle} starts in {$label}",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.event-reminder',
        );
    }
}
