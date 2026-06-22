<?php

declare(strict_types=1);

namespace App\Application\Events\Actions;

use App\Domain\Events\Contracts\EventRepositoryInterface;
use App\Models\Event;

final readonly class DeleteEventAction
{
    public function __construct(
        private EventRepositoryInterface $events,
    ) {}

    public function execute(Event $event): void
    {
        $this->events->delete($event);
    }
}
