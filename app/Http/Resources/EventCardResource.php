<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Application\Events\DTOs\EventCardData;
use App\Domain\Events\ValueObjects\SeatAvailability;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin EventCardData */
class EventCardResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->status,
            'type' => $this->type,
            'location_label' => $this->locationLabel,
            'timezone' => $this->timezone,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'starts_at' => $this->startsAt,
            'ends_at' => $this->endsAt,
            'venue_name' => $this->venueName,
            'capacity' => $this->capacity,
            'min_price' => $this->minPrice,
            'currency' => $this->currency,
            'image_urls' => $this->imageUrls,
            'tags' => $this->tags,
            'attendees_count' => $this->attendeesCount,
            'availability' => SeatAvailability::state(
                $this->status,
                $this->attendeesCount,
                $this->capacity,
                (float) config('events.filling_fast_threshold', 0.8),
            ),
        ];
    }
}
