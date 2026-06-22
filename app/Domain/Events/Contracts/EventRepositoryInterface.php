<?php

declare(strict_types=1);

namespace App\Domain\Events\Contracts;

use App\Application\Events\DTOs\EventListingFilter;
use App\Domain\Events\Enums\EventStatus;
use App\Models\Event;
use Illuminate\Pagination\LengthAwarePaginator;

interface EventRepositoryInterface
{
    /** @return LengthAwarePaginator<int, Event> */
    public function paginateFiltered(EventListingFilter $filter): LengthAwarePaginator;

    public function findOrFail(string $id): Event;

    /**
     * Find a publicly-visible event (public_statuses only) or throw a 404.
     * Loads attendees_count via withCount.
     */
    public function findPublicOrFail(string $id): Event;

    /** @param array<string, mixed> $attributes */
    public function create(array $attributes): Event;

    /** @param array<string, mixed> $attributes */
    public function update(Event $event, array $attributes): Event;

    public function delete(Event $event): void;

    /** @return LengthAwarePaginator<int, Event> */
    public function paginateForAdmin(?EventStatus $status, ?string $search, int $perPage): LengthAwarePaginator;

    /**
     * Return a lightweight capped list of map markers (only public statuses).
     *
     * @return array<int, Event>
     */
    public function getMapMarkers(EventListingFilter $filter, int $limit): array;
}
