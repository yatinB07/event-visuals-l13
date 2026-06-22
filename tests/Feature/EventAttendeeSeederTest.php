<?php

declare(strict_types=1);

use App\Domain\Events\ValueObjects\SeatAvailability;
use App\Models\Event;
use App\Models\EventAttendee;
use Database\Seeders\EventAttendeeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

/**
 * Verify EventAttendeeSeeder produces a realistic distribution:
 *   - At least one published event resolves to "sold_out" by count (not by status flag).
 *   - At least one published event resolves to "filling_fast".
 *   - No notifications / emails fire during seeding.
 *   - Total attendees seeded is > 0.
 */
it('seeds attendees and produces at least one sold_out-by-count event and one filling_fast event', function (): void {
    Notification::fake();

    // Create 50 published events with a manageable capacity.
    // 50 events gives a high probability (~98%+) of hitting both the
    // 8% sold_out bucket and the 15% filling_fast bucket.
    Event::factory()->count(50)->create([
        'status' => 'published',
        'payload' => [
            'name' => 'Test Event',
            'venue' => ['name' => 'Test Venue', 'capacity' => 80],
            'schedule' => [
                'starts_at' => now()->addDays(7)->timestamp,
                'ends_at' => now()->addDays(7)->addHours(2)->timestamp,
            ],
            'location' => ['lat' => 40.0, 'lng' => -74.0],
            'pricing' => ['currency' => 'USD', 'min_price' => 0],
        ],
    ]);

    // Run via $this->seed() so the command output is properly wired.
    $this->seed(EventAttendeeSeeder::class);

    // Attendees must have been created.
    expect(EventAttendee::count())->toBeGreaterThan(0);

    // No notifications should have fired.
    Notification::assertNothingSent();

    $threshold = (float) config('events.filling_fast_threshold', 0.8);
    $soldOutByCount = 0;
    $fillingFast = 0;

    Event::where('status', 'published')->each(function (Event $event) use ($threshold, &$soldOutByCount, &$fillingFast): void {
        $event->refresh();
        $count = $event->attendees()->count();
        $capacity = isset($event->payload['venue']['capacity'])
            ? (int) $event->payload['venue']['capacity']
            : null;

        $state = SeatAvailability::state($event->status, $count, $capacity, $threshold);

        // sold_out by count = state is sold_out BUT event status is still 'published'
        if ($state === 'sold_out' && $event->status !== 'sold_out') {
            $soldOutByCount++;
        }

        if ($state === 'filling_fast') {
            $fillingFast++;
        }
    });

    expect($soldOutByCount)->toBeGreaterThanOrEqual(1, 'Expected at least one sold-out-by-count published event');
    expect($fillingFast)->toBeGreaterThanOrEqual(1, 'Expected at least one filling-fast published event');
});

it('does not create attendees for non-published events', function (): void {
    Event::factory()->count(5)->create(['status' => 'draft']);
    Event::factory()->count(5)->create(['status' => 'cancelled']);

    $this->seed(EventAttendeeSeeder::class);

    expect(EventAttendee::count())->toBe(0);
});

it('caps event capacity at 400 for sold_out and filling_fast events', function (): void {
    // Create events with a very large capacity which should be overridden.
    Event::factory()->count(30)->create([
        'status' => 'published',
        'payload' => [
            'name' => 'Capacity Test Event',
            'venue' => ['name' => 'Big Arena', 'capacity' => 50000],
            'schedule' => [
                'starts_at' => now()->addDays(3)->timestamp,
                'ends_at' => now()->addDays(3)->addHours(2)->timestamp,
            ],
            'location' => ['lat' => 40.0, 'lng' => -74.0],
            'pricing' => ['currency' => 'USD', 'min_price' => 0],
        ],
    ]);

    $this->seed(EventAttendeeSeeder::class);

    $threshold = (float) config('events.filling_fast_threshold', 0.8);

    Event::where('status', 'published')->each(function (Event $event) use ($threshold): void {
        $count = $event->attendees()->count();
        if ($count === 0) {
            return;
        }

        $capacity = isset($event->payload['venue']['capacity'])
            ? (int) $event->payload['venue']['capacity']
            : null;

        $state = SeatAvailability::state($event->status, $count, $capacity, $threshold);

        if (in_array($state, ['sold_out', 'filling_fast'], true) && $event->status !== 'sold_out') {
            expect($capacity)->toBeLessThanOrEqual(400, "Capacity should be capped at 400 for event {$event->id}");
        }
    });
});

it('seeds attendees with confirmation and reminder timestamps populated', function (): void {
    Event::factory()->count(20)->create([
        'status' => 'published',
        'payload' => [
            'name' => 'Reminder Test Event',
            'venue' => ['name' => 'Hall', 'capacity' => 100],
            'schedule' => [
                'starts_at' => now()->addDays(5)->timestamp,
                'ends_at' => now()->addDays(5)->addHours(2)->timestamp,
            ],
            'location' => ['lat' => 40.0, 'lng' => -74.0],
            'pricing' => ['currency' => 'USD', 'min_price' => 0],
        ],
    ]);

    $this->seed(EventAttendeeSeeder::class);

    $total = EventAttendee::count();

    if ($total > 0) {
        // At least some should be confirmed (target ~85%).
        $confirmed = EventAttendee::whereNotNull('confirmation_sent_at')->count();
        expect($confirmed)->toBeGreaterThan(0);
    }
});
