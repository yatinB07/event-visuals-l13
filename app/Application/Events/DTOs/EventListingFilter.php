<?php

namespace App\Application\Events\DTOs;

use App\Domain\Events\Enums\EventStatus;
use Carbon\CarbonImmutable;

final readonly class EventListingFilter
{
    public function __construct(
        public ?EventStatus $status = null,
        public ?CarbonImmutable $from = null,
        public ?CarbonImmutable $to = null,
        public ?string $location = null,
        public int $page = 1,
    ) {}
}
