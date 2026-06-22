<?php

declare(strict_types=1);

use App\Application\Events\Queries\EventAnalyticsQuery;
use App\Domain\Events\Enums\EventStatus;
use App\Models\Event;
use App\Models\EventAttendee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

// ---------------------------------------------------------------------------
// EventAnalyticsQuery — unit-level assertions against a seeded set
// ---------------------------------------------------------------------------

it('returns correct totalEvents count', function (): void {
    Event::factory()->count(3)->create(['status' => EventStatus::Published->value]);

    $summary = app(EventAnalyticsQuery::class)->get();

    expect($summary->totalEvents)->toBe(3);
});

it('returns correct eventsByStatus breakdown', function (): void {
    Event::factory()->count(2)->create(['status' => EventStatus::Published->value]);
    Event::factory()->count(1)->create(['status' => EventStatus::Draft->value]);

    $summary = app(EventAnalyticsQuery::class)->get();

    expect($summary->eventsByStatus['published'] ?? 0)->toBe(2)
        ->and($summary->eventsByStatus['draft'] ?? 0)->toBe(1);
});

it('returns correct upcomingCount for events with created_time >= now', function (): void {
    // Upcoming (future)
    Event::factory()->count(2)->create(['created_time' => now()->addDays(7)->timestamp]);
    // Past
    Event::factory()->count(1)->create(['created_time' => now()->subDays(7)->timestamp]);

    $summary = app(EventAnalyticsQuery::class)->get();

    expect($summary->upcomingCount)->toBe(2);
});

it('returns correct totalRegistrations', function (): void {
    $event = Event::factory()->create();
    EventAttendee::factory()->count(4)->for($event)->create();

    $summary = app(EventAnalyticsQuery::class)->get();

    expect($summary->totalRegistrations)->toBe(4);
});

it('returns correct confirmedRegistrations', function (): void {
    $event = Event::factory()->create();
    EventAttendee::factory()->count(2)->for($event)->confirmed()->create();
    EventAttendee::factory()->count(1)->for($event)->create(['confirmation_sent_at' => null]);

    $summary = app(EventAnalyticsQuery::class)->get();

    expect($summary->confirmedRegistrations)->toBe(2);
});

it('registrationsOverTime has exactly 30 daily keys covering today', function (): void {
    $summary = app(EventAnalyticsQuery::class)->get();

    expect($summary->registrationsOverTime)->toHaveCount(30)
        ->and(array_key_exists(now()->format('Y-m-d'), $summary->registrationsOverTime))->toBeTrue();
});

it('registrationsOverTime reflects attendees created today', function (): void {
    $event = Event::factory()->create();
    EventAttendee::factory()->count(3)->for($event)->create(['created_at' => now()]);

    Cache::flush(); // clear any previously cached result

    $summary = app(EventAnalyticsQuery::class)->get();

    expect($summary->registrationsOverTime[now()->format('Y-m-d')])->toBe(3);
});

it('topEvents lists top 5 events by attendee count in descending order', function (): void {
    $big = Event::factory()->create();
    EventAttendee::factory()->count(10)->for($big)->create();

    $small = Event::factory()->create();
    EventAttendee::factory()->count(2)->for($small)->create();

    Cache::flush();

    $summary = app(EventAnalyticsQuery::class)->get();

    expect($summary->topEvents[0]['id'])->toBe($big->id)
        ->and($summary->topEvents[0]['attendees_count'])->toBe(10);
});

// ---------------------------------------------------------------------------
// Dashboard route
// ---------------------------------------------------------------------------

it('dashboard route renders Admin/Dashboard with expected props', function (): void {
    $admin = User::factory()->admin()->create();

    $this->withoutVite()
        ->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(
            fn ($page) => $page
                ->component('Admin/Dashboard')
                ->has('totalEvents')
                ->has('eventsByStatus')
                ->has('upcomingCount')
                ->has('totalRegistrations')
                ->has('confirmedRegistrations')
                ->has('remindersSent')
                ->has('registrationsOverTime')
                ->has('topEvents')
        );
});

it('dashboard is forbidden for non-admin users', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('admin.dashboard'))
        ->assertForbidden();
});

it('dashboard redirects guests to login', function (): void {
    $this->get(route('admin.dashboard'))
        ->assertRedirect(route('login'));
});

// ---------------------------------------------------------------------------
// Caching — second call within TTL must not re-run the query
// ---------------------------------------------------------------------------

it('analytics query result is served from cache on second call', function (): void {
    $event = Event::factory()->create();

    // Flush any stale cache from earlier tests.
    Cache::flush();

    // First call — populates cache.
    $first = app(EventAnalyticsQuery::class)->get();

    // Count DB queries for the second call. With caching there should be zero.
    $queryCount = 0;
    DB::listen(static function () use (&$queryCount): void {
        $queryCount++;
    });

    $second = app(EventAnalyticsQuery::class)->get();

    expect($queryCount)->toBe(0)
        ->and($second->totalEvents)->toBe($first->totalEvents);
});

// ---------------------------------------------------------------------------
// Observer-based cache invalidation
// ---------------------------------------------------------------------------

it('creating a new event busts the analytics cache and reflects the new total', function (): void {
    Cache::flush();

    // Prime the cache with 0 events.
    $before = app(EventAnalyticsQuery::class)->get();
    expect($before->totalEvents)->toBe(0);

    // Creating an event fires EventObserver::saved → Cache::forget.
    Event::factory()->create();

    // Next call must re-query and return the updated count.
    $after = app(EventAnalyticsQuery::class)->get();
    expect($after->totalEvents)->toBe(1);
});

it('deleting an event busts the analytics cache and reflects the removed total', function (): void {
    $event = Event::factory()->create();
    Cache::flush();

    $before = app(EventAnalyticsQuery::class)->get();
    expect($before->totalEvents)->toBe(1);

    // Deletion fires EventObserver::deleted → Cache::forget.
    $event->delete();

    $after = app(EventAnalyticsQuery::class)->get();
    expect($after->totalEvents)->toBe(0);
});

it('registering a new attendee busts the analytics cache and reflects the new registration count', function (): void {
    $event = Event::factory()->create();
    Cache::flush();

    $before = app(EventAnalyticsQuery::class)->get();
    expect($before->totalRegistrations)->toBe(0);

    // Creating an attendee fires EventAttendeeObserver::saved → Cache::forget.
    EventAttendee::factory()->for($event)->create();

    $after = app(EventAnalyticsQuery::class)->get();
    expect($after->totalRegistrations)->toBe(1);
});

it('deleting an attendee busts the analytics cache and reflects the removed registration count', function (): void {
    $event = Event::factory()->create();
    $attendee = EventAttendee::factory()->for($event)->create();
    Cache::flush();

    $before = app(EventAnalyticsQuery::class)->get();
    expect($before->totalRegistrations)->toBe(1);

    // Deletion fires EventAttendeeObserver::deleted → Cache::forget.
    $attendee->delete();

    $after = app(EventAnalyticsQuery::class)->get();
    expect($after->totalRegistrations)->toBe(0);
});
