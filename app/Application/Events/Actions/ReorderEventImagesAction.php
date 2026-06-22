<?php

declare(strict_types=1);

namespace App\Application\Events\Actions;

use App\Domain\Events\Contracts\EventImageRepositoryInterface;
use App\Models\Event;

final readonly class ReorderEventImagesAction
{
    public function __construct(
        private EventImageRepositoryInterface $images,
    ) {}

    /**
     * @param  array<int, int>  $orderedIds
     */
    public function execute(Event $event, array $orderedIds): void
    {
        $this->images->reorder($event, $orderedIds);
    }
}
