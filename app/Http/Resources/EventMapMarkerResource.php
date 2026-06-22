<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Events\ValueObjects\SeatAvailability;
use App\Infrastructure\Events\Services\PayloadEventPresenter;
use App\Models\Event;
use App\Models\EventImage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Event */
class EventMapMarkerResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var Event $event */
        $event = $this->resource;

        /** @var PayloadEventPresenter $presenter */
        $presenter = app(PayloadEventPresenter::class);

        $firstImage = $event->images->first();
        $capacity = $presenter->capacity($event);
        $attendeesCount = (int) ($event->attendees_count ?? 0);

        return [
            'id' => $event->id,
            'title' => $event->payload['name'] ?? '',
            'latitude' => $event->latitude,
            'longitude' => $event->longitude,
            'status' => $event->status,
            'type' => $event->type,
            'location_label' => $event->location_label,
            'starts_at' => $event->payload['schedule']['starts_at'] ?? $event->created_time,
            'timezone' => $event->timezone,
            'min_price' => $event->payload['pricing']['min_price'] ?? null,
            'currency' => $event->payload['pricing']['currency'] ?? null,
            'image_url' => $firstImage instanceof EventImage
                ? asset('storage/'.$firstImage->path)
                : null,
            'attendees_count' => $attendeesCount,
            'availability' => SeatAvailability::state(
                $event->status,
                $attendeesCount,
                $capacity,
                (float) config('events.filling_fast_threshold', 0.8),
            ),
        ];
    }
}
