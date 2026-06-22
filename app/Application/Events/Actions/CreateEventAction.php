<?php

declare(strict_types=1);

namespace App\Application\Events\Actions;

use App\Application\Events\DTOs\EventInputData;
use App\Domain\Events\Contracts\EventRepositoryInterface;
use App\Infrastructure\Events\Services\NearestCityLocationResolver;
use App\Models\Event;

final readonly class CreateEventAction
{
    public function __construct(
        private EventRepositoryInterface $events,
        private NearestCityLocationResolver $locationResolver,
    ) {}

    public function execute(EventInputData $data): Event
    {
        $location = $this->locationResolver->resolve($data->latitude, $data->longitude);

        $payload = [
            'name' => $data->title,
            'description' => $data->description,
            'venue' => [
                'name' => $data->venueName,
                'capacity' => $data->capacity,
            ],
            'pricing' => [
                'min_price' => $data->minPrice,
                'currency' => $data->currency,
            ],
            'schedule' => [
                'ends_at' => $data->endsAt,
            ],
            'tags' => $data->tags,
        ];

        $attributes = [
            'type' => $data->type,
            'status' => $data->status->value,
            'created_time' => $data->startsAt,
            'latitude' => $data->latitude,
            'longitude' => $data->longitude,
            'location_label' => $location->label,
            'timezone' => $location->timezone,
            'payload' => $payload,
        ];

        if ($data->userId !== null) {
            $attributes['user_id'] = $data->userId;
        }

        return $this->events->create($attributes);
    }
}
