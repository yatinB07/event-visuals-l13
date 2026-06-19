<?php

namespace App\Application\Events\DTOs;

final readonly class RegisterAttendeeData
{
    public function __construct(
        public string $name,
        public string $email,
    ) {}
}
