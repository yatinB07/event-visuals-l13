<?php

declare(strict_types=1);

namespace App\Infrastructure\Events\Notifications;

use App\Models\EventAttendee;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AttendeeRegisteredNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly EventAttendee $attendee,
    ) {}

    /** @return list<string> */
    public function via(mixed $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(mixed $notifiable): MailMessage
    {
        $event = $this->attendee->event;
        $eventTitle = $event?->payload['name'] ?? 'an event';

        $formattedDate = $event
            ? Carbon::createFromTimestamp($event->created_time, 'UTC')
                ->setTimezone($event->timezone ?? config('app.timezone', 'UTC'))
                ->format('D, j M Y \a\t g:i a T')
            : null;

        $eventUrl = $event
            ? route('events.show', $event->id)
            : null;

        return (new MailMessage)
            ->subject("You're registered for {$eventTitle}!")
            ->markdown('mail.attendee-registered', [
                'attendee' => $this->attendee,
                'eventTitle' => $eventTitle,
                'formattedDate' => $formattedDate,
                'eventUrl' => $eventUrl,
            ]);
    }
}
