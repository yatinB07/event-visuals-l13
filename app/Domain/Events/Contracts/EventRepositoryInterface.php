<?php

namespace App\Domain\Events\Contracts;

use App\Application\Events\DTOs\EventListingFilter;
use App\Models\Event;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface EventRepositoryInterface
{
    public function paginateFiltered(EventListingFilter $filter): LengthAwarePaginator;

    public function findOrFail(string $id): Event;
}
