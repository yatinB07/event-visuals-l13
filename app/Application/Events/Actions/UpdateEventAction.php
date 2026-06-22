<?php

declare(strict_types=1);

namespace App\Application\Events\Actions;

use App\Application\Events\DTOs\EventInputData;
use App\Domain\Events\Contracts\EventRepositoryInterface;
use App\Infrastructure\Events\Services\NearestCityLocationResolver;
use App\Models\Event;

final readonly class UpdateEventAction
{
    public function __construct(
        private EventRepositoryInterface $events,
        private NearestCityLocationResolver $locationResolver,
    ) {}

    public function execute(Event $event, EventInputData $data): Event
    {
        // Re-resolve location only when coordinates actually changed from stored values.
        $latChanged = (float) $event->latitude !== $data->latitude;
        $lngChanged = (float) $event->longitude !== $data->longitude;

        if ($latChanged || $lngChanged) {
            $location = $this->locationResolver->resolve($data->latitude, $data->longitude);
            $locationLabel = $location->label;
            $locationTimezone = $location->timezone;
        } else {
            $locationLabel = (string) $event->location_label;
            $locationTimezone = (string) $event->timezone;
        }

        // Merge the new payload keys into the event's existing payload so that
        // pre-existing keys (e.g. category, notes, organizer) are preserved.
        $updatedPayload = array_replace_recursive($event->payload, [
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
        ]);

        return $this->events->update($event, [
            'type' => $data->type,
            'status' => $data->status->value,
            'created_time' => $data->startsAt,
            'latitude' => $data->latitude,
            'longitude' => $data->longitude,
            'location_label' => $locationLabel,
            'timezone' => $locationTimezone,
            'payload' => $updatedPayload,
        ]);
    }
}
