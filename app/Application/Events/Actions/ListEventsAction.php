<?php

declare(strict_types=1);

namespace App\Application\Events\Actions;

use App\Application\Events\Contracts\EventPresenterInterface;
use App\Application\Events\DTOs\EventCardData;
use App\Application\Events\DTOs\EventListingFilter;
use App\Domain\Events\Contracts\EventRepositoryInterface;
use App\Models\Event;
use App\Models\EventImage;
use Illuminate\Pagination\LengthAwarePaginator;

final readonly class ListEventsAction
{
    public function __construct(
        private EventRepositoryInterface $events,
        private EventPresenterInterface $presenter,
    ) {}

    /** @return LengthAwarePaginator<int, EventCardData> */
    public function execute(EventListingFilter $filter): LengthAwarePaginator
    {
        /** @var LengthAwarePaginator<int, Event> $paginator */
        $paginator = $this->events->paginateFiltered($filter);

        $paginator->through(fn (Event $event) => $this->toCardData($event));

        return $paginator;
    }

    private function toCardData(Event $event): EventCardData
    {
        return new EventCardData(
            id: $event->id,
            title: $this->presenter->title($event),
            description: $this->presenter->description($event),
            status: $event->status,
            type: $event->type,
            locationLabel: $event->location_label ?? 'Unknown',
            timezone: $event->timezone ?? 'UTC',
            latitude: $event->latitude ?? 0.0,
            longitude: $event->longitude ?? 0.0,
            startsAt: (int) $event->created_time,
            endsAt: $this->presenter->endsAt($event),
            venueName: $this->presenter->venueName($event),
            capacity: $this->presenter->capacity($event),
            minPrice: $this->presenter->minPrice($event),
            currency: $this->presenter->currency($event),
            imageUrls: $event->images->map(fn (EventImage $img): string => asset('storage/'.$img->path))->values()->all(),
            tags: $this->presenter->tags($event),
            attendeesCount: (int) ($event->attendees_count ?? 0),
        );
    }
}
