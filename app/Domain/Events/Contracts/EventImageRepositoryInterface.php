<?php

declare(strict_types=1);

namespace App\Domain\Events\Contracts;

use App\Models\Event;
use App\Models\EventImage;

interface EventImageRepositoryInterface
{
    public function nextSortOrder(Event $event): int;

    public function create(Event $event, string $path, int $sortOrder): EventImage;

    /**
     * Update sort_order for each image id in the given order.
     * Ids that do not belong to the event are silently ignored.
     *
     * @param  array<int, int>  $orderedIds
     */
    public function reorder(Event $event, array $orderedIds): void;

    public function delete(EventImage $image): void;
}
