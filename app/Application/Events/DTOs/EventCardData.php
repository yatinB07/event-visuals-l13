<?php

declare(strict_types=1);

namespace App\Application\Events\DTOs;

final readonly class EventCardData
{
    /**
     * @param  array<int, string>  $imageUrls
     * @param  array<int, string>  $tags
     */
    public function __construct(
        public string $id,
        public string $title,
        public string $description,
        public string $status,
        public string $type,
        public string $locationLabel,
        public string $timezone,
        public float $latitude,
        public float $longitude,
        public int $startsAt,
        public ?int $endsAt,
        public string $venueName,
        public ?int $capacity,
        public ?float $minPrice,
        public string $currency,
        public array $imageUrls,
        public array $tags,
        public int $attendeesCount = 0,
    ) {}
}
