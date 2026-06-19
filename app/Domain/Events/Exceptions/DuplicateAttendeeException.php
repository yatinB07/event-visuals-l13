<?php

namespace App\Domain\Events\Exceptions;

use RuntimeException;

final class DuplicateAttendeeException extends RuntimeException
{
    public function __construct(string $email)
    {
        parent::__construct("Attendee with email '{$email}' is already registered for this event.");
    }
}
