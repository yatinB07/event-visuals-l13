<?php

declare(strict_types=1);

namespace App\Application\Events\Queries;

use App\Application\Events\DTOs\EventListingFilter;
use App\Models\Event;
use Illuminate\Database\Eloquent\Builder;

final readonly class EventListingQuery
{
    /**
     * @param  Builder<Event>  $query
     * @return Builder<Event>
     */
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

        if ($filter->type !== null && $filter->type !== '') {
            $query->where('type', $filter->type);
        }

        if ($filter->search !== null && $filter->search !== '') {
            // Escape LIKE wildcards so user input is treated literally.
            // Note: this JSON-column LIKE is a table scan at very large scale;
            // a generated/indexed name column (or full-text search) is the
            // production fix.
            $escaped = addcslashes($filter->search, '%_\\');
            $query->where('payload->name', 'like', '%'.$escaped.'%');
        }

        if (
            $filter->minLat !== null
            && $filter->maxLat !== null
            && $filter->minLng !== null
            && $filter->maxLng !== null
        ) {
            $query->whereBetween('latitude', [$filter->minLat, $filter->maxLat])
                ->whereBetween('longitude', [$filter->minLng, $filter->maxLng]);
        }

        return $query;
    }
}
