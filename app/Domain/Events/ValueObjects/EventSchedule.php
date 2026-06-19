<?php

namespace App\Domain\Events\ValueObjects;

use Carbon\CarbonImmutable;

final readonly class EventSchedule
{
    public function __construct(
        public CarbonImmutable $startsAt,
    ) {}

    public function toUtcIso8601(): string
    {
        return $this->startsAt->utc()->toIso8601String();
    }

    public function isFuture(): bool
    {
        return $this->startsAt->isFuture();
    }

    public function isPast(): bool
    {
        return $this->startsAt->isPast();
    }
}
