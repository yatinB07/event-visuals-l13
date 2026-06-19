<?php

namespace App\Infrastructure\Events\Repositories;

use App\Application\Events\DTOs\EventListingFilter;
use App\Application\Events\Queries\EventListingQuery;
use App\Domain\Events\Contracts\EventRepositoryInterface;
use App\Models\Event;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class EloquentEventRepository implements EventRepositoryInterface
{
    public function __construct(
        private EventListingQuery $listingQuery,
    ) {}

    public function paginateFiltered(EventListingFilter $filter): LengthAwarePaginator
    {
        $query = Event::with(['images' => fn ($q) => $q->limit(3)])
            ->orderByDesc('created_time');

        $query = $this->listingQuery->apply($query, $filter);

        return $query->paginate(50, page: $filter->page)->withQueryString();
    }

    public function findOrFail(string $id): Event
    {
        return Event::with(['images', 'attendees'])->findOrFail($id);
    }
}
