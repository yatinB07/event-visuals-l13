<?php

namespace App\Domain\Events\Contracts;

use App\Application\Events\DTOs\RegisterAttendeeData;
use App\Domain\Events\Enums\ReminderType;
use App\Models\Event;
use App\Models\EventAttendee;
use DateTimeInterface;
use Illuminate\Support\Collection;

interface EventAttendeeRepositoryInterface
{
    public function create(Event $event, RegisterAttendeeData $data): EventAttendee;

    public function existsForEvent(Event $event, string $email): bool;

    /** @return Collection<int, EventAttendee> */
    public function pendingReminders(
        ReminderType $type,
        DateTimeInterface $windowStart,
        DateTimeInterface $windowEnd,
    ): Collection;

    public function markReminderSent(EventAttendee $attendee, ReminderType $type): void;
}
