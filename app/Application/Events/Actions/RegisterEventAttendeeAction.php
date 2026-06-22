<?php

declare(strict_types=1);

namespace App\Application\Events\Actions;

use App\Application\Events\DTOs\RegisterAttendeeData;
use App\Domain\Events\Contracts\AttendeeNotifier;
use App\Domain\Events\Contracts\EventAttendeeRepositoryInterface;
use App\Domain\Events\Exceptions\DuplicateAttendeeException;
use App\Models\Event;
use App\Models\EventAttendee;

final readonly class RegisterEventAttendeeAction
{
    public function __construct(
        private EventAttendeeRepositoryInterface $attendees,
        private AttendeeNotifier $notifier,
    ) {}

    public function execute(Event $event, RegisterAttendeeData $data): EventAttendee
    {
        if ($this->attendees->existsForEvent($event, $data->email)) {
            throw new DuplicateAttendeeException($data->email);
        }

        $attendee = $this->attendees->create($event, $data);

        $this->notifier->sendRegistrationConfirmation($attendee);

        return $attendee;
    }
}
