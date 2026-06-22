<?php

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders the events listing shell without authentication', function () {
    $this->withoutVite()
        ->get(route('events.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Events/Index')
            ->missing('statuses')
            ->has('locations')
            ->has('types')
        );
});

it('returns a json page of events for lazy loading', function () {
    $user = User::factory()->create(['name' => 'Ada Lovelace']);
    Event::factory()->for($user)->create([
        'type' => 'concert',
        'status' => 'published',
        'created_time' => 1_700_000_000,
        'latitude' => 40.7128,
        'longitude' => -74.0060,
        'payload' => [
            'name' => 'Tech Expo',
            'category' => 'concert',
            'venue' => ['name' => 'Grand Arena', 'capacity' => 500],
            'location' => ['lat' => 40.7128, 'lng' => -74.0060],
            'schedule' => ['starts_at' => 1_700_000_000, 'ends_at' => 1_700_007_200],
            'pricing' => ['currency' => 'USD', 'min_price' => 25.00],
        ],
    ]);

    $this->getJson(route('events.visual-data'))
        ->assertOk()
        ->assertJsonStructure([
            'data',
            'current_page',
            'last_page',
            'total',
        ])
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.type', 'concert')
        ->assertJsonPath('data.0.starts_at', 1_700_000_000)
        ->assertJsonPath('data.0.latitude', 40.7128)
        ->assertJsonPath('data.0.title', 'Tech Expo');
});

it('filters the data endpoint by status', function () {
    $user = User::factory()->create();
    Event::factory()->for($user)->create(['status' => 'published']);
    // cancelled is no longer in public_statuses, so the cancelled filter returns 0
    Event::factory()->for($user)->create(['status' => 'sold_out']);

    $this->getJson(route('events.visual-data', ['status' => 'sold_out']))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.status', 'sold_out');
});

it('filters the data endpoint by from date', function () {
    $user = User::factory()->create();
    Event::factory()->for($user)->create(['status' => 'published', 'created_time' => strtotime('2024-06-01')]);
    Event::factory()->for($user)->create(['status' => 'published', 'created_time' => strtotime('2024-12-01')]);

    $this->getJson(route('events.visual-data', ['from' => '2024-11-01']))
        ->assertOk()
        ->assertJsonPath('total', 1);
});

it('shows an event detail page with structured detail data', function () {
    $user = User::factory()->create();
    $event = Event::factory()->for($user)->create([
        'status' => 'published',
        'payload' => [
            'name' => 'Global Tech Summit',
            'description' => 'A world-class tech event.',
            'venue' => ['name' => 'Grand Hall', 'capacity' => 500],
            'location' => ['lat' => 1.5, 'lng' => 2.5],
            'schedule' => ['starts_at' => 1_700_000_000, 'ends_at' => 1_700_007_200],
            'pricing' => ['currency' => 'USD', 'min_price' => 50.00],
            'tags' => ['tech'],
        ],
    ]);

    $this->withoutVite()
        ->get(route('events.show', $event->id))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Events/Show')
            ->where('event.id', $event->id)
            ->where('event.title', 'Global Tech Summit')
            ->where('event.attendees_count', 0)
            ->has('event.availability')
        );
});

it('filters the data endpoint by type', function () {
    $user = User::factory()->create();
    Event::factory()->for($user)->create(['status' => 'published', 'type' => 'concert']);
    Event::factory()->for($user)->create(['status' => 'published', 'type' => 'workshop']);
    Event::factory()->for($user)->create(['status' => 'sold_out', 'type' => 'concert']);

    $this->getJson(route('events.visual-data', ['type' => 'concert']))
        ->assertOk()
        ->assertJsonPath('total', 2)
        ->assertJsonPath('data.0.type', 'concert');
});

it('data endpoint returns all types when no type filter is given', function () {
    $user = User::factory()->create();
    Event::factory()->for($user)->create(['status' => 'published', 'type' => 'concert']);
    Event::factory()->for($user)->create(['status' => 'published', 'type' => 'festival']);

    $this->getJson(route('events.visual-data'))
        ->assertOk()
        ->assertJsonPath('total', 2);
});

it('renders the dashboard without authentication', function () {
    $this->withoutVite();
    $this->get(route('dashboard'))->assertOk();
});
