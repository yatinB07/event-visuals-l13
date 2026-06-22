<?php

declare(strict_types=1);

namespace App\Application\Events\DTOs;

use App\Domain\Events\Enums\EventStatus;

final readonly class EventInputData
{
    /**
     * @param  array<int, string>  $tags
     */
    public function __construct(
        public string $title,
        public string $description,
        public string $venueName,
        public ?int $capacity,
        public ?float $minPrice,
        public string $currency,
        public int $startsAt,
        public ?int $endsAt,
        public EventStatus $status,
        public float $latitude,
        public float $longitude,
        public array $tags,
        public ?int $userId = null,
        public string $type = 'event',
    ) {}
}
