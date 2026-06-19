<?php

namespace App\Domain\Events\ValueObjects;

final readonly class EventLocation
{
    public function __construct(
        public string $label,
        public string $timezone,
        public GeoCoordinate $coordinate,
    ) {}
}
