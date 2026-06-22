<?php

declare(strict_types=1);

namespace App\Observers;

use App\Application\Events\Queries\EventAnalyticsQuery;
use App\Models\EventAttendee;
use Illuminate\Support\Facades\Cache;

/**
 * Bust the analytics summary cache whenever an EventAttendee record changes so
 * registration counts and reminders-sent metrics are correct immediately.
 *
 * Works with any CACHE_STORE driver (database, file, redis, …).
 */
class EventAttendeeObserver
{
    public function saved(EventAttendee $attendee): void
    {
        Cache::forget(EventAnalyticsQuery::CACHE_KEY);
    }

    public function deleted(EventAttendee $attendee): void
    {
        Cache::forget(EventAnalyticsQuery::CACHE_KEY);
    }
}
