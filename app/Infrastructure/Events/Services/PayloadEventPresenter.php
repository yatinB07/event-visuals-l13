<?php

declare(strict_types=1);

namespace App\Infrastructure\Events\Services;

use App\Application\Events\Contracts\EventPresenterInterface;
use App\Models\Event;

final readonly class PayloadEventPresenter implements EventPresenterInterface
{
    public function title(Event $event): string
    {
        return $event->payload['name'] ?? 'Untitled Event';
    }

    public function description(Event $event): string
    {
        return $event->payload['description'] ?? '';
    }

    public function venueName(Event $event): string
    {
        return $event->payload['venue']['name'] ?? '';
    }

    public function capacity(Event $event): ?int
    {
        $capacity = $event->payload['venue']['capacity'] ?? null;

        return $capacity !== null ? (int) $capacity : null;
    }

    public function minPrice(Event $event): ?float
    {
        $price = $event->payload['pricing']['min_price'] ?? null;

        return $price !== null ? (float) $price : null;
    }

    public function currency(Event $event): string
    {
        return $event->payload['pricing']['currency'] ?? 'USD';
    }

    public function endsAt(Event $event): ?int
    {
        $endsAt = $event->payload['schedule']['ends_at'] ?? null;

        return $endsAt !== null ? (int) $endsAt : null;
    }

    /** @return array<int, string> */
    public function tags(Event $event): array
    {
        return $event->payload['tags'] ?? [];
    }
}
