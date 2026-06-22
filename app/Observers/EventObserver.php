<?php

declare(strict_types=1);

namespace App\Observers;

use App\Application\Events\Queries\EventAnalyticsQuery;
use App\Models\Event;
use Illuminate\Support\Facades\Cache;

/**
 * Bust the analytics summary cache whenever an Event record changes so the
 * dashboard reflects the latest data immediately rather than waiting for TTL.
 *
 * This works regardless of CACHE_STORE (database, file, redis, …) because
 * Laravel's Cache facade is driver-agnostic.
 */
class EventObserver
{
    public function saved(Event $event): void
    {
        Cache::forget(EventAnalyticsQuery::CACHE_KEY);
    }

    public function deleted(Event $event): void
    {
        Cache::forget(EventAnalyticsQuery::CACHE_KEY);
    }
}
