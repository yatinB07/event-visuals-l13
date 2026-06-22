<?php

declare(strict_types=1);

namespace App\Infrastructure\Events\Notifications;

use App\Domain\Events\Enums\ReminderType;
use App\Models\EventAttendee;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EventReminderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly EventAttendee $attendee,
        public readonly ReminderType $reminderType,
    ) {}

    /** @return list<string> */
    public function via(mixed $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(mixed $notifiable): MailMessage
    {
        $event = $this->attendee->event;
        $eventTitle = $event?->payload['name'] ?? 'your event';
        $label = $this->reminderType->labelForMail();

        $formattedDate = $event
            ? Carbon::createFromTimestamp($event->created_time, 'UTC')
                ->setTimezone($event->timezone ?? config('app.timezone', 'UTC'))
                ->format('D, j M Y \a\t g:i a T')
            : null;

        $eventUrl = $event
            ? route('events.show', $event->id)
            : null;

        return (new MailMessage)
            ->subject("Reminder: {$eventTitle} starts in {$label}")
            ->markdown('mail.event-reminder', [
                'attendee' => $this->attendee,
                'reminderType' => $this->reminderType,
                'eventTitle' => $eventTitle,
                'formattedDate' => $formattedDate,
                'eventUrl' => $eventUrl,
            ]);
    }
}
