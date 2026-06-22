<?php

declare(strict_types=1);

namespace App\Infrastructure\Events\Repositories;

use App\Application\Events\DTOs\EventListingFilter;
use App\Application\Events\Queries\EventListingQuery;
use App\Domain\Events\Contracts\EventRepositoryInterface;
use App\Domain\Events\Enums\EventStatus;
use App\Models\Event;
use Illuminate\Pagination\LengthAwarePaginator;

final readonly class EloquentEventRepository implements EventRepositoryInterface
{
    public function __construct(
        private EventListingQuery $listingQuery,
    ) {}

    /** @return LengthAwarePaginator<int, Event> */
    public function paginateFiltered(EventListingFilter $filter): LengthAwarePaginator
    {
        // Public listings only ever show publicly-visible statuses (never Draft),
        // regardless of any status filter that reaches this method.
        $query = Event::with(['images' => fn ($q) => $q->limit(3)])
            ->withCount('attendees')
            ->whereIn('status', config('events.public_statuses'))
            ->orderByDesc('created_time');

        $query = $this->listingQuery->apply($query, $filter);

        return $query->paginate((int) config('events.pagination_size', 50), page: $filter->page)->withQueryString();
    }

    public function findOrFail(string $id): Event
    {
        return Event::with(['images', 'attendees'])->findOrFail($id);
    }

    /**
     * Find a publicly-visible event (public_statuses only) or abort with 404.
     * Eager-loads images and attendees_count.
     */
    public function findPublicOrFail(string $id): Event
    {
        /** @var Event $event */
        $event = Event::with('images')
            ->withCount('attendees')
            ->whereIn('status', config('events.public_statuses'))
            ->findOrFail($id);

        return $event;
    }

    /** @param array<string, mixed> $attributes */
    public function create(array $attributes): Event
    {
        return Event::create($attributes);
    }

    /** @param array<string, mixed> $attributes */
    public function update(Event $event, array $attributes): Event
    {
        $event->update($attributes);

        return $event->fresh() ?? $event;
    }

    public function delete(Event $event): void
    {
        $event->delete();
    }

    /**
     * Return a lightweight capped list of map markers (only public statuses).
     *
     * @return array<int, Event>
     */
    public function getMapMarkers(EventListingFilter $filter, int $limit): array
    {
        $query = Event::with(['images' => fn ($q) => $q->limit(1)])
            ->withCount('attendees')
            ->whereIn('status', config('events.public_statuses'))
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->orderByDesc('created_time')
            ->limit($limit);

        $query = $this->listingQuery->apply($query, $filter);

        return $query->get()->all();
    }

    /** @return LengthAwarePaginator<int, Event> */
    public function paginateForAdmin(?EventStatus $status, ?string $search, int $perPage): LengthAwarePaginator
    {
        $query = Event::orderByDesc('created_time');

        if ($status !== null) {
            $query->where('status', $status->value);
        }

        if ($search !== null && $search !== '') {
            // Escape LIKE wildcards so user input is treated as a literal string.
            // Note: this JSON-column LIKE is a full table scan on large datasets;
            // a generated/indexed name column is the production-scale fix.
            $escaped = addcslashes($search, '%_\\');
            $query->where('payload->name', 'like', '%'.$escaped.'%');
        }

        return $query->paginate($perPage)->withQueryString();
    }
}
