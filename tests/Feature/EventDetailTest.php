<?php

declare(strict_types=1);

use App\Models\Event;
use App\Models\EventAttendee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// ---------------------------------------------------------------------------
// Show page — 200 for public statuses
// ---------------------------------------------------------------------------

it('returns 200 for a published event and includes detail shape', function () {
    $user = User::factory()->create();
    $event = Event::factory()->for($user)->create([
        'status' => 'published',
        'payload' => [
            'name' => 'Bright Horizons',
            'description' => 'A fantastic summit.',
            'venue' => ['name' => 'Arena', 'capacity' => 200],
            'location' => ['lat' => 51.5, 'lng' => -0.1],
            'schedule' => ['starts_at' => 1_700_000_000, 'ends_at' => 1_700_007_200],
            'pricing' => ['currency' => 'GBP', 'min_price' => 20.0],
            'tags' => ['summit'],
        ],
    ]);

    $this->withoutVite()
        ->get(route('events.show', $event->id))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Events/Show')
            ->where('event.id', $event->id)
            ->where('event.title', 'Bright Horizons')
            ->where('event.status', 'published')
            ->where('event.attendees_count', 0)
            ->where('event.availability', 'available')
            ->has('event.venue_name')
            ->has('event.capacity')
            ->has('event.image_urls')
            ->has('event.tags')
        );
});

it('returns 200 for a sold_out event', function () {
    $user = User::factory()->create();
    $event = Event::factory()->for($user)->create(['status' => 'sold_out']);

    $this->withoutVite()
        ->get(route('events.show', $event->id))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Events/Show')
            ->where('event.status', 'sold_out')
            ->where('event.availability', 'sold_out')
        );
});

// ---------------------------------------------------------------------------
// Show page — 404 for non-public statuses
// ---------------------------------------------------------------------------

it('returns 404 for a draft event', function () {
    $user = User::factory()->create();
    $event = Event::factory()->for($user)->create(['status' => 'draft']);

    $this->withoutVite()
        ->get(route('events.show', $event->id))
        ->assertNotFound();
});

it('returns 404 for a cancelled event', function () {
    $user = User::factory()->create();
    $event = Event::factory()->for($user)->create(['status' => 'cancelled']);

    $this->withoutVite()
        ->get(route('events.show', $event->id))
        ->assertNotFound();
});

// ---------------------------------------------------------------------------
// Attendee count + availability on detail page
// ---------------------------------------------------------------------------

it('detail page reflects actual attendees_count', function () {
    $user = User::factory()->create();
    $event = Event::factory()->for($user)->create([
        'status' => 'published',
        'payload' => [
            'name' => 'Count Test',
            'venue' => ['capacity' => 100],
        ],
    ]);
    EventAttendee::factory()->count(3)->for($event)->create();

    $this->withoutVite()
        ->get(route('events.show', $event->id))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('event.attendees_count', 3)
            ->where('event.availability', 'available')
        );
});

it('detail page reports sold_out when booked count meets capacity', function () {
    $user = User::factory()->create();
    $event = Event::factory()->for($user)->create([
        'status' => 'published',
        'payload' => [
            'name' => 'Full House',
            'venue' => ['capacity' => 2],
        ],
    ]);
    EventAttendee::factory()->count(2)->for($event)->create();

    $this->withoutVite()
        ->get(route('events.show', $event->id))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('event.attendees_count', 2)
            ->where('event.availability', 'sold_out')
        );
});

it('detail page reports filling_fast when at threshold', function () {
    config(['events.filling_fast_threshold' => 0.8]);

    $user = User::factory()->create();
    $event = Event::factory()->for($user)->create([
        'status' => 'published',
        'payload' => [
            'name' => 'Almost Full',
            'venue' => ['capacity' => 10],
        ],
    ]);
    EventAttendee::factory()->count(8)->for($event)->create();

    $this->withoutVite()
        ->get(route('events.show', $event->id))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('event.attendees_count', 8)
            ->where('event.availability', 'filling_fast')
        );
});
