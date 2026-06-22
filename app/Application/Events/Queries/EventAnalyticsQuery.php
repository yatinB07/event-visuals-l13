<?php

declare(strict_types=1);

namespace App\Application\Events\Queries;

use App\Application\Events\DTOs\AnalyticsSummaryData;
use App\Models\Event;
use App\Models\EventAttendee;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final readonly class EventAnalyticsQuery
{
    public const CACHE_KEY = 'events.analytics.summary';

    public function get(): AnalyticsSummaryData
    {
        $ttl = (int) config('events.analytics_cache_ttl', 300);

        /** @var AnalyticsSummaryData */
        return Cache::remember(self::CACHE_KEY, $ttl, fn (): AnalyticsSummaryData => $this->build());
    }

    private function build(): AnalyticsSummaryData
    {
        // --- Events aggregate ---
        $totalEvents = Event::count();

        // Events by status — one GROUP BY query
        $statusRows = Event::selectRaw('status, COUNT(*) as cnt')
            ->groupBy('status')
            ->pluck('cnt', 'status')
            ->all();

        /** @var array<string, int> $eventsByStatus */
        $eventsByStatus = array_map('intval', $statusRows);

        // Upcoming = created_time >= now (unix timestamp)
        $upcomingCount = Event::where('created_time', '>=', now()->timestamp)->count();

        // --- Registrations aggregate ---
        $totalRegistrations = EventAttendee::count();

        $confirmedRegistrations = EventAttendee::whereNotNull('confirmation_sent_at')->count();

        // Reminder sent = at least one of the two reminder columns is non-null
        $remindersSent = EventAttendee::where(static function ($q): void {
            $q->whereNotNull('reminder_3d_sent_at')
                ->orWhereNotNull('reminder_24h_sent_at');
        })->count();

        // --- Registrations over time (last 30 days: today + 29 prior = 30 keys) ---
        // Driver-aware date bucketing: each DB has its own DATE-format function.
        // Tests run on SQLite; production targets MySQL/Postgres.
        $dayExpr = match (DB::connection()->getDriverName()) {
            'mysql', 'mariadb' => 'DATE(created_at)',
            'pgsql' => "to_char(created_at, 'YYYY-MM-DD')",
            default => "strftime('%Y-%m-%d', created_at)", // sqlite
        };

        $thirtyDaysAgo = now()->subDays(29)->startOfDay();

        $dailyRows = EventAttendee::selectRaw("{$dayExpr} as day, COUNT(*) as cnt")
            ->where('created_at', '>=', $thirtyDaysAgo)
            ->groupBy('day')
            ->orderBy('day')
            ->pluck('cnt', 'day')
            ->all();

        // Build a zero-filled array for every day in the range so the frontend
        // always gets exactly 30 keys (today + 29 prior) even when there are no registrations.
        $registrationsOverTime = [];
        for ($i = 29; $i >= 0; $i--) {
            $key = now()->subDays($i)->format('Y-m-d');
            $registrationsOverTime[$key] = (int) ($dailyRows[$key] ?? 0);
        }

        // --- Top 5 events by attendee count ---
        $topEventRows = Event::withCount('attendees')
            ->orderByDesc('attendees_count')
            ->limit(5)
            ->get(['id', 'payload']);

        /** @var array<int, array{id: string, title: string, attendees_count: int}> $topEvents */
        $topEvents = $topEventRows->map(static function (Event $e): array {
            return [
                'id' => $e->id,
                'title' => (string) ($e->payload['name'] ?? 'Untitled'),
                'attendees_count' => (int) $e->attendees_count,
            ];
        })->values()->all();

        return new AnalyticsSummaryData(
            totalEvents: $totalEvents,
            eventsByStatus: $eventsByStatus,
            upcomingCount: $upcomingCount,
            totalRegistrations: $totalRegistrations,
            confirmedRegistrations: $confirmedRegistrations,
            remindersSent: $remindersSent,
            registrationsOverTime: $registrationsOverTime,
            topEvents: $topEvents,
        );
    }
}
