<?php

declare(strict_types=1);

namespace App\Domain\Events\Contracts;

use App\Application\Events\DTOs\RegisterAttendeeData;
use App\Domain\Events\Enums\ReminderType;
use App\Models\Event;
use App\Models\EventAttendee;
use DateTimeInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;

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

    /** @return LengthAwarePaginator<int, EventAttendee> */
    public function paginateForEvent(Event $event, int $perPage): LengthAwarePaginator;

    /** @return LazyCollection<int, EventAttendee> */
    public function lazyForEvent(Event $event): LazyCollection;
}
