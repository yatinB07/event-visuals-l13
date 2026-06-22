<?php

declare(strict_types=1);

namespace App\Application\Events\DTOs;

final readonly class AnalyticsSummaryData
{
    /**
     * @param  array<string, int>  $eventsByStatus
     * @param  array<string, int>  $registrationsOverTime  keyed YYYY-MM-DD, exactly 30 entries (today + 29 prior days)
     * @param  array<int, array{id: string, title: string, attendees_count: int}>  $topEvents
     */
    public function __construct(
        public int $totalEvents,
        public array $eventsByStatus,
        public int $upcomingCount,
        public int $totalRegistrations,
        public int $confirmedRegistrations,
        public int $remindersSent,
        public array $registrationsOverTime,
        public array $topEvents,
    ) {}
}
