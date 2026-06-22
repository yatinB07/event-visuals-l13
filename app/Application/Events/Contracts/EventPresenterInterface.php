<?php

declare(strict_types=1);

namespace App\Application\Events\Contracts;

use App\Models\Event;

/**
 * Presentation contract for deriving display values from an Event model.
 *
 * Placed in the Application layer (not Domain) because it depends on the
 * Eloquent Event model, which is a persistence concern. Domain contracts
 * must remain persistence-free.
 */
interface EventPresenterInterface
{
    public function title(Event $event): string;

    public function description(Event $event): string;

    public function venueName(Event $event): string;

    public function capacity(Event $event): ?int;

    public function minPrice(Event $event): ?float;

    public function currency(Event $event): string;

    public function endsAt(Event $event): ?int;

    /** @return array<int, string> */
    public function tags(Event $event): array;
}
