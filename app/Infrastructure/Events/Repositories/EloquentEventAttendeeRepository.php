<?php

namespace App\Infrastructure\Events\Repositories;

use App\Application\Events\DTOs\RegisterAttendeeData;
use App\Domain\Events\Contracts\EventAttendeeRepositoryInterface;
use App\Domain\Events\Enums\ReminderType;
use App\Models\Event;
use App\Models\EventAttendee;
use DateTimeInterface;
use Illuminate\Support\Collection;

final readonly class EloquentEventAttendeeRepository implements EventAttendeeRepositoryInterface
{
    public function create(Event $event, RegisterAttendeeData $data): EventAttendee
    {
        return $event->attendees()->create([
            'name' => $data->name,
            'email' => $data->email,
        ]);
    }

    public function existsForEvent(Event $event, string $email): bool
    {
        return $event->attendees()->where('email', $email)->exists();
    }

    /** @return Collection<int, EventAttendee> */
    public function pendingReminders(
        ReminderType $type,
        DateTimeInterface $windowStart,
        DateTimeInterface $windowEnd,
    ): Collection {
        $sentColumn = match ($type) {
            ReminderType::ThreeDays => 'reminder_3d_sent_at',
            ReminderType::TwentyFourHours => 'reminder_24h_sent_at',
        };

        return EventAttendee::with('event')
            ->whereNull($sentColumn)
            ->whereHas('event', function ($query) use ($windowStart, $windowEnd) {
                $query->whereBetween('created_time', [
                    $windowStart->getTimestamp(),
                    $windowEnd->getTimestamp(),
                ]);
            })
            ->get();
    }

    public function markReminderSent(EventAttendee $attendee, ReminderType $type): void
    {
        $column = match ($type) {
            ReminderType::ThreeDays => 'reminder_3d_sent_at',
            ReminderType::TwentyFourHours => 'reminder_24h_sent_at',
        };

        $attendee->update([$column => now()]);
    }
}
