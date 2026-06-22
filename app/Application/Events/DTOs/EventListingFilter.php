<?php

declare(strict_types=1);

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
        public ?string $type = null,
        public ?string $search = null,
        public int $page = 1,
        public ?float $minLat = null,
        public ?float $maxLat = null,
        public ?float $minLng = null,
        public ?float $maxLng = null,
    ) {}
}
