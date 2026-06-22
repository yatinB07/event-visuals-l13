<?php

declare(strict_types=1);

namespace App\Application\Events\Actions;

use App\Domain\Events\Contracts\AttendeeNotifier;
use App\Domain\Events\Contracts\EventAttendeeRepositoryInterface;
use App\Domain\Events\Enums\ReminderType;
use App\Models\EventAttendee;
use Carbon\CarbonImmutable;

final readonly class SendEventRemindersAction
{
    public function __construct(
        private EventAttendeeRepositoryInterface $attendees,
        private AttendeeNotifier $notifier,
    ) {}

    public function execute(ReminderType $type, CarbonImmutable $now): int
    {
        $hours = $type->hoursAhead();
        $tolerance = (int) config('events.reminder_tolerance_hours', 1);

        $windowStart = $now->addHours($hours - $tolerance);
        $windowEnd = $now->addHours($hours + $tolerance);

        $pending = $this->attendees->pendingReminders($type, $windowStart, $windowEnd);

        $pending->each(function (EventAttendee $attendee) use ($type): void {
            $this->notifier->sendReminder($attendee, $type);
        });

        return $pending->count();
    }
}
