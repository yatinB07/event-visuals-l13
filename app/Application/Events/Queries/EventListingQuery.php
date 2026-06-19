<?php

namespace App\Application\Events\Queries;

use App\Application\Events\DTOs\EventListingFilter;
use Illuminate\Database\Eloquent\Builder;

final readonly class EventListingQuery
{
    public function apply(Builder $query, EventListingFilter $filter): Builder
    {
        if ($filter->status !== null) {
            $query->where('status', $filter->status->value);
        }

        if ($filter->from !== null) {
            $query->where('created_time', '>=', $filter->from->timestamp);
        }

        if ($filter->to !== null) {
            $query->where('created_time', '<=', $filter->to->timestamp);
        }

        if ($filter->location !== null && $filter->location !== '') {
            $query->where('location_label', $filter->location);
        }

        return $query;
    }
}
