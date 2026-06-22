<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds a realistic attendee dataset so that SeatAvailability is genuinely
 * derived from booking counts rather than a raw status flag.
 *
 * Distribution over PUBLISHED events (up to MAX_EVENTS most-recent):
 *   ~8%  → SOLD OUT BY COUNT  : count >= capacity (capacity set to a modest number)
 *   ~15% → FILLING FAST       : count between 80–99% of a modest capacity
 *   ~77% → AVAILABLE          : 0–40 attendees, well under any threshold
 *
 * All rows are bulk-inserted via DB::table()->insert() — no Model creation,
 * no Observers, no Notifications, no emails.
 *
 * created_at is spread over the last 45 days with a concentration in the last
 * 30 days so the registrations-over-time dashboard chart is populated.
 */
class EventAttendeeSeeder extends Seeder
{
    /** Maximum number of published events to process (keeps total rows sane). */
    private const MAX_EVENTS = 1500;

    /** Hard cap on attendees per event (prevents huge rows if capacity is large). */
    private const MAX_PER_EVENT = 400;

    /** Bulk-insert chunk size. */
    private const CHUNK = 2000;

    /** How many days back to spread created_at timestamps. */
    private const SPREAD_DAYS = 45;

    /** Portion of SPREAD_DAYS that falls within the 30-day analytics window. */
    private const WINDOW_DAYS = 30;

    public function run(): void
    {
        $this->command->info('Seeding event attendees...');

        $start = microtime(true);

        // Fetch published events ordered by created_time DESC (most recent first).
        $events = DB::table('events')
            ->where('status', 'published')
            ->orderByDesc('created_time')
            ->limit(self::MAX_EVENTS)
            ->get(['id', 'payload']);

        $total = $events->count();
        $this->command->info("  Found {$total} published events to process.");

        if ($total === 0) {
            $this->command->warn('  No published events found — skipping attendee seeding.');

            return;
        }

        $now = time();
        $spreadSeconds = self::SPREAD_DAYS * 86400;
        $windowSeconds = self::WINDOW_DAYS * 86400;

        // Per-event bucket thresholds (cumulative %).
        // Roll 1–100: <=8 → sold_out, <=23 → filling_fast, else → available.
        $soldOutCeiling = 8;
        $fillingFastCeiling = 23;

        $insertBuffer = [];
        $eventUpdates = []; // [id => new_capacity] for sold_out/filling_fast events
        $totalInserted = 0;

        foreach ($events as $event) {
            $roll = mt_rand(1, 100);
            $payload = json_decode((string) $event->payload, true) ?? [];
            $existingCapacity = isset($payload['venue']['capacity'])
                ? (int) $payload['venue']['capacity']
                : 0;

            if ($roll <= $soldOutCeiling) {
                // --- SOLD OUT BY COUNT ---
                // Use a modest capacity so attendees will exceed it.
                $capacity = ($existingCapacity > 10 && $existingCapacity <= self::MAX_PER_EVENT)
                    ? $existingCapacity
                    : mt_rand(30, 120);
                $capacity = min($capacity, self::MAX_PER_EVENT);
                // Seed count = capacity (exactly at or slightly over).
                $count = $capacity;
                $eventUpdates[$event->id] = $capacity;

            } elseif ($roll <= $fillingFastCeiling) {
                // --- FILLING FAST ---
                // Use a modest capacity; seed between 80–99%.
                $capacity = ($existingCapacity > 10 && $existingCapacity <= self::MAX_PER_EVENT)
                    ? $existingCapacity
                    : mt_rand(60, 200);
                $capacity = min($capacity, self::MAX_PER_EVENT);
                $minCount = (int) ceil($capacity * 0.80);
                $maxCount = max($minCount, (int) floor($capacity * 0.99));
                $count = mt_rand($minCount, $maxCount);
                $eventUpdates[$event->id] = $capacity;

            } else {
                // --- AVAILABLE ---
                $count = mt_rand(0, 40);
                // No capacity update needed for available events.
            }

            if ($count === 0) {
                continue;
            }

            // Generate $count unique attendee rows for this event.
            $usedEmails = [];
            for ($i = 0; $i < $count; $i++) {
                $email = $this->uniqueEmail($event->id, $i, $usedEmails);
                $usedEmails[$email] = true;

                // Spread created_at: weight heavier in the last 30 days.
                // ~70% chance of falling in the 30-day window.
                if (mt_rand(1, 10) <= 7) {
                    $createdAt = $now - mt_rand(0, $windowSeconds);
                } else {
                    $createdAt = $now - mt_rand($windowSeconds + 1, $spreadSeconds);
                }

                // 85% chance of having a confirmation.
                $confirmedAt = mt_rand(1, 100) <= 85
                    ? date('Y-m-d H:i:s', $createdAt + mt_rand(60, 3600))
                    : null;

                // 40% chance of 3-day reminder (only if confirmed).
                $reminder3d = ($confirmedAt !== null && mt_rand(1, 100) <= 40)
                    ? date('Y-m-d H:i:s', $createdAt + mt_rand(3600, 86400))
                    : null;

                // 30% chance of 24-hour reminder (only if confirmed).
                $reminder24h = ($confirmedAt !== null && mt_rand(1, 100) <= 30)
                    ? date('Y-m-d H:i:s', $createdAt + mt_rand(3600, 86400))
                    : null;

                $insertBuffer[] = [
                    'event_id' => $event->id,
                    'name' => $this->randomName(),
                    'email' => $email,
                    'confirmation_sent_at' => $confirmedAt,
                    'reminder_3d_sent_at' => $reminder3d,
                    'reminder_24h_sent_at' => $reminder24h,
                    'created_at' => date('Y-m-d H:i:s', $createdAt),
                    'updated_at' => date('Y-m-d H:i:s', $createdAt),
                ];
            }

            // Flush buffer in chunks to keep memory usage low.
            while (count($insertBuffer) >= self::CHUNK) {
                $chunk = array_splice($insertBuffer, 0, self::CHUNK);
                DB::table('event_attendees')->insert($chunk);
                $totalInserted += count($chunk);
            }
        }

        // Flush any remainder.
        if ($insertBuffer !== []) {
            DB::table('event_attendees')->insert($insertBuffer);
            $totalInserted += count($insertBuffer);
        }

        // Persist updated capacities back into payload.venue.capacity.
        if ($eventUpdates !== []) {
            $this->command->info('  Updating payload.venue.capacity for '.count($eventUpdates).' events...');
            $this->updateEventCapacities($eventUpdates);
        }

        $elapsed = round(microtime(true) - $start, 1);
        $this->command->info("Done. {$totalInserted} attendees seeded in {$elapsed}s.");
    }

    /**
     * Persist updated capacities into payload JSON for each event ID.
     * Uses chunked UPDATE statements via a CASE expression to minimise round-trips.
     *
     * @param  array<string, int>  $updates  [event_id => capacity]
     */
    private function updateEventCapacities(array $updates): void
    {
        // Process in chunks to avoid overly large SQL statements.
        foreach (array_chunk(array_keys($updates), 200, true) as $idChunk) {
            foreach ($idChunk as $eventId) {
                $newCapacity = $updates[$eventId];

                // Fetch and decode current payload.
                $row = DB::table('events')->where('id', $eventId)->value('payload');
                if ($row === null) {
                    continue;
                }

                $payload = json_decode((string) $row, true);
                if (! is_array($payload)) {
                    continue;
                }

                if (! isset($payload['venue']) || ! is_array($payload['venue'])) {
                    $payload['venue'] = [];
                }

                $payload['venue']['capacity'] = $newCapacity;

                DB::table('events')
                    ->where('id', $eventId)
                    ->update(['payload' => json_encode($payload, JSON_THROW_ON_ERROR)]);
            }
        }
    }

    /**
     * Generate a unique email for a specific event + attendee index combination.
     *
     * @param  array<string, bool>  $used
     */
    private function uniqueEmail(string $eventId, int $index, array $used): string
    {
        // Use a hash of (event_id + index) to produce a deterministic-but-varied email.
        $base = substr(md5($eventId.$index), 0, 10);
        $email = "attendee.{$base}@seed.test";

        // Collision guard (extremely rare but safe).
        $attempt = 0;
        while (isset($used[$email])) {
            $attempt++;
            $email = "attendee.{$base}.{$attempt}@seed.test";
        }

        return $email;
    }

    /** @var list<string> */
    private static array $firstNames = [
        'Alice', 'Bob', 'Carol', 'Dave', 'Eve', 'Frank', 'Grace', 'Heidi',
        'Ivan', 'Judy', 'Karl', 'Laura', 'Mallory', 'Niaj', 'Oscar', 'Peggy',
        'Quinn', 'Rupert', 'Sybil', 'Trent', 'Uma', 'Victor', 'Wendy', 'Xander',
        'Yasmin', 'Zara', 'Liam', 'Sophia', 'Noah', 'Emma', 'Oliver', 'Ava',
        'James', 'Isabella', 'Elijah', 'Mia', 'William', 'Harper', 'Logan', 'Luna',
    ];

    /** @var list<string> */
    private static array $lastNames = [
        'Smith', 'Jones', 'Williams', 'Brown', 'Taylor', 'Davies', 'Evans',
        'Wilson', 'Thomas', 'Roberts', 'Johnson', 'Walker', 'Wright', 'Robinson',
        'Thompson', 'White', 'Hughes', 'Edwards', 'Green', 'Hall', 'Lewis',
        'Harris', 'Clarke', 'Patel', 'Jackson', 'Martin', 'King', 'Scott',
        'Lee', 'Young', 'Allen', 'Nguyen', 'Hernandez', 'Lopez', 'Gonzalez',
        'Perez', 'Kim', 'Tanaka', 'Müller', 'Dubois',
    ];

    private function randomName(): string
    {
        $first = self::$firstNames[array_rand(self::$firstNames)];
        $last = self::$lastNames[array_rand(self::$lastNames)];

        return "{$first} {$last}";
    }
}
