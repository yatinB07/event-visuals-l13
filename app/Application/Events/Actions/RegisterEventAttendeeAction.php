<?php

namespace App\Application\Events\Actions;

use App\Application\Events\DTOs\RegisterAttendeeData;
use App\Domain\Events\Contracts\EventAttendeeRepositoryInterface;
use App\Domain\Events\Exceptions\DuplicateAttendeeException;
use App\Infrastructure\Events\Jobs\SendAttendeeConfirmationJob;
use App\Models\Event;
use App\Models\EventAttendee;

final readonly class RegisterEventAttendeeAction
{
    public function __construct(
        private EventAttendeeRepositoryInterface $attendees,
    ) {}

    public function execute(Event $event, RegisterAttendeeData $data): EventAttendee
    {
        if ($this->attendees->existsForEvent($event, $data->email)) {
            throw new DuplicateAttendeeException($data->email);
        }

        $attendee = $this->attendees->create($event, $data);

        dispatch(new SendAttendeeConfirmationJob($attendee->id));

        return $attendee;
    }
}
