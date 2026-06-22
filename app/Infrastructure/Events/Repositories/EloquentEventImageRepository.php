<?php

declare(strict_types=1);

namespace App\Infrastructure\Events\Repositories;

use App\Domain\Events\Contracts\EventImageRepositoryInterface;
use App\Models\Event;
use App\Models\EventImage;

final readonly class EloquentEventImageRepository implements EventImageRepositoryInterface
{
    public function nextSortOrder(Event $event): int
    {
        $max = $event->images()->max('sort_order');

        return $max === null ? 0 : (int) $max + 1;
    }

    public function create(Event $event, string $path, int $sortOrder): EventImage
    {
        /** @var EventImage */
        return $event->images()->create([
            'path' => $path,
            'sort_order' => $sortOrder,
        ]);
    }

    /**
     * @param  array<int, int>  $orderedIds
     */
    public function reorder(Event $event, array $orderedIds): void
    {
        // Only operate on ids that actually belong to this event.
        $belongingIds = $event->images()
            ->whereIn('id', $orderedIds)
            ->pluck('id')
            ->all();

        foreach ($orderedIds as $position => $id) {
            if (! in_array($id, $belongingIds, true)) {
                continue;
            }

            EventImage::where('id', $id)->update(['sort_order' => $position]);
        }
    }

    public function delete(EventImage $image): void
    {
        $image->delete();
    }
}
