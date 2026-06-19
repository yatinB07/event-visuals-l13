<?php

namespace App\Application\Events\Actions;

use App\Domain\Events\Contracts\EventAttendeeRepositoryInterface;
use App\Domain\Events\Enums\ReminderType;
use App\Infrastructure\Events\Jobs\SendEventReminderJob;
use App\Models\EventAttendee;
use Carbon\CarbonImmutable;

final readonly class SendEventRemindersAction
{
    public function __construct(
        private EventAttendeeRepositoryInterface $attendees,
    ) {}

    public function execute(ReminderType $type, CarbonImmutable $now): int
    {
        $hours = $type->hoursAhead();

        $windowStart = $now->addHours($hours - 1);
        $windowEnd = $now->addHours($hours + 1);

        $pending = $this->attendees->pendingReminders($type, $windowStart, $windowEnd);

        $pending->each(function (EventAttendee $attendee) use ($type) {
            dispatch(new SendEventReminderJob($attendee->id, $type));
        });

        return $pending->count();
    }
}
