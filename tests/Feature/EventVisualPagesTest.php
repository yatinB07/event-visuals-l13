<?php

use App\Models\Event;
use App\Models\EventAttendee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('visual data endpoint returns event card shape', function () {
    Event::factory()->withLocation()->published()->create([
        'payload' => [
            'name' => 'Sample Fest',
            'description' => 'A great event.',
            'category' => 'festival',
            'venue' => ['name' => 'City Hall', 'capacity' => 1000],
            'location' => ['lat' => 40.71, 'lng' => -74.00],
            'schedule' => ['starts_at' => 1_700_000_000, 'ends_at' => 1_700_007_200],
            'pricing' => ['currency' => 'USD', 'min_price' => 10.00],
            'tags' => ['live'],
        ],
    ]);

    $this->getJson(route('events.visual-data'))
        ->assertOk()
        ->assertJsonStructure([
            'data' => [['id', 'title', 'status', 'location_label', 'timezone', 'starts_at', 'image_urls', 'tags']],
        ])
        ->assertJsonPath('data.0.title', 'Sample Fest');
});

it('visual data never exposes draft events', function () {
    // Status is an admin/back-office concern; public listings are scoped to
    // config('events.public_statuses') and must never surface drafts, even if
    // a status filter is supplied on the query string.
    $user = User::factory()->create();
    Event::factory()->for($user)->create(['status' => 'published']);
    Event::factory()->for($user)->create(['status' => 'draft']);

    $this->getJson(route('events.visual-data', ['status' => 'draft']))
        ->assertOk()
        ->assertJsonPath('total', 0);

    $this->getJson(route('events.visual-data'))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.status', 'published');
});

it('visual data never exposes cancelled events', function () {
    // Cancelled is also removed from public_statuses; it must never appear publicly.
    $user = User::factory()->create();
    Event::factory()->for($user)->create(['status' => 'published']);
    Event::factory()->for($user)->create(['status' => 'cancelled']);

    $this->getJson(route('events.visual-data', ['status' => 'cancelled']))
        ->assertOk()
        ->assertJsonPath('total', 0);

    $this->getJson(route('events.visual-data'))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.status', 'published');
});

it('visual data includes published and sold_out events', function () {
    $user = User::factory()->create();
    Event::factory()->for($user)->create(['status' => 'published']);
    Event::factory()->for($user)->create(['status' => 'sold_out']);
    Event::factory()->for($user)->create(['status' => 'draft']);
    Event::factory()->for($user)->create(['status' => 'cancelled']);

    $this->getJson(route('events.visual-data'))
        ->assertOk()
        ->assertJsonPath('total', 2);
});

it('visual data filters by location label', function () {
    $user = User::factory()->create();
    Event::factory()->for($user)->published()->withLocation('London')->create();
    Event::factory()->for($user)->published()->withLocation('Paris')->create();

    $this->getJson(route('events.visual-data', ['location' => 'London']))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.location_label', 'London');
});

it('map data returns only published and sold_out markers', function () {
    $user = User::factory()->create();
    Event::factory()->for($user)->create([
        'status' => 'published',
        'latitude' => 51.5,
        'longitude' => -0.1,
    ]);
    Event::factory()->for($user)->create([
        'status' => 'sold_out',
        'latitude' => 48.8,
        'longitude' => 2.3,
    ]);
    Event::factory()->for($user)->create([
        'status' => 'draft',
        'latitude' => 40.7,
        'longitude' => -74.0,
    ]);
    Event::factory()->for($user)->create([
        'status' => 'cancelled',
        'latitude' => 35.7,
        'longitude' => 139.7,
    ]);

    $this->getJson(route('events.map-data'))
        ->assertOk()
        ->assertJsonPath('count', 2)
        ->assertJsonStructure([
            'data' => [[
                'id', 'title', 'latitude', 'longitude',
                'status', 'location_label', 'starts_at',
                'timezone', 'min_price', 'currency', 'image_url',
            ]],
            'count',
            'capped_at',
        ]);
});

it('map data respects bounding box and excludes points outside', function () {
    $user = User::factory()->create();

    // Inside the bbox (Europe)
    Event::factory()->for($user)->create([
        'status' => 'published',
        'latitude' => 51.5,
        'longitude' => -0.1,
    ]);

    // Outside the bbox (New York)
    Event::factory()->for($user)->create([
        'status' => 'published',
        'latitude' => 40.7,
        'longitude' => -74.0,
    ]);

    $this->getJson(route('events.map-data', [
        'minLat' => 45.0,
        'maxLat' => 55.0,
        'minLng' => -5.0,
        'maxLng' => 10.0,
    ]))
        ->assertOk()
        ->assertJsonPath('count', 1)
        ->assertJsonPath('data.0.latitude', 51.5);
});

it('map data caps results at the configured maximum', function () {
    $user = User::factory()->create();

    // Override cap to 2 for this test
    config(['events.map_max_markers' => 2]);

    Event::factory()->for($user)->count(5)->create(['status' => 'published']);

    $this->getJson(route('events.map-data'))
        ->assertOk()
        ->assertJsonPath('count', 2)
        ->assertJsonPath('capped_at', 2);
});

it('visual data filters by type', function () {
    $user = User::factory()->create();
    Event::factory()->for($user)->published()->create(['type' => 'concert']);
    Event::factory()->for($user)->published()->create(['type' => 'workshop']);
    Event::factory()->for($user)->published()->create(['type' => 'concert']);

    $this->getJson(route('events.visual-data', ['type' => 'concert']))
        ->assertOk()
        ->assertJsonPath('total', 2);
});

it('visual data returns all types when no type filter is given', function () {
    $user = User::factory()->create();
    Event::factory()->for($user)->published()->create(['type' => 'concert']);
    Event::factory()->for($user)->published()->create(['type' => 'festival']);

    $this->getJson(route('events.visual-data'))
        ->assertOk()
        ->assertJsonPath('total', 2);
});

it('map data filters by type', function () {
    $user = User::factory()->create();
    Event::factory()->for($user)->create([
        'status' => 'published',
        'type' => 'concert',
        'latitude' => 51.5,
        'longitude' => -0.1,
    ]);
    Event::factory()->for($user)->create([
        'status' => 'published',
        'type' => 'workshop',
        'latitude' => 48.8,
        'longitude' => 2.3,
    ]);

    $this->getJson(route('events.map-data', ['type' => 'concert']))
        ->assertOk()
        ->assertJsonPath('count', 1)
        ->assertJsonPath('data.0.latitude', 51.5);
});

// ---------------------------------------------------------------------------
// Card payload: attendees_count + availability
// ---------------------------------------------------------------------------

it('visual data card includes attendees_count and availability', function () {
    $user = User::factory()->create();
    $event = Event::factory()->for($user)->create([
        'status' => 'published',
        'payload' => [
            'name' => 'Avail Test',
            'venue' => ['capacity' => 100],
        ],
    ]);
    EventAttendee::factory()->count(5)->for($event)->create();

    $this->getJson(route('events.visual-data'))
        ->assertOk()
        ->assertJsonPath('data.0.attendees_count', 5)
        ->assertJsonPath('data.0.availability', 'available');
});

it('visual data card reports sold_out when booked count meets capacity', function () {
    $user = User::factory()->create();
    $event = Event::factory()->for($user)->create([
        'status' => 'published',
        'payload' => [
            'name' => 'Sold Out Card',
            'venue' => ['capacity' => 3],
        ],
    ]);
    EventAttendee::factory()->count(3)->for($event)->create();

    $this->getJson(route('events.visual-data'))
        ->assertOk()
        ->assertJsonPath('data.0.attendees_count', 3)
        ->assertJsonPath('data.0.availability', 'sold_out');
});

it('visual data card reports filling_fast at threshold', function () {
    config(['events.filling_fast_threshold' => 0.8]);

    $user = User::factory()->create();
    $event = Event::factory()->for($user)->create([
        'status' => 'published',
        'payload' => [
            'name' => 'Almost Full Card',
            'venue' => ['capacity' => 10],
        ],
    ]);
    EventAttendee::factory()->count(8)->for($event)->create();

    $this->getJson(route('events.visual-data'))
        ->assertOk()
        ->assertJsonPath('data.0.availability', 'filling_fast');
});

// ---------------------------------------------------------------------------
// Map marker payload: attendees_count + availability
// ---------------------------------------------------------------------------

it('map data marker includes attendees_count and availability', function () {
    $user = User::factory()->create();
    $event = Event::factory()->for($user)->create([
        'status' => 'published',
        'latitude' => 51.5,
        'longitude' => -0.1,
        'payload' => [
            'name' => 'Marker Test',
            'venue' => ['capacity' => 50],
        ],
    ]);
    EventAttendee::factory()->count(4)->for($event)->create();

    $this->getJson(route('events.map-data'))
        ->assertOk()
        ->assertJsonPath('data.0.attendees_count', 4)
        ->assertJsonPath('data.0.availability', 'available');
});

it('map data marker reports sold_out when booked count meets capacity', function () {
    $user = User::factory()->create();
    $event = Event::factory()->for($user)->create([
        'status' => 'published',
        'latitude' => 51.5,
        'longitude' => -0.1,
        'payload' => [
            'name' => 'Sold Marker',
            'venue' => ['capacity' => 2],
        ],
    ]);
    EventAttendee::factory()->count(2)->for($event)->create();

    $this->getJson(route('events.map-data'))
        ->assertOk()
        ->assertJsonPath('data.0.attendees_count', 2)
        ->assertJsonPath('data.0.availability', 'sold_out');
});

it('visual data filters by search keyword (title)', function () {
    $user = User::factory()->create();
    Event::factory()->for($user)->published()->create(['payload' => ['name' => 'Unique Jazz Night', 'description' => 'x']]);
    Event::factory()->for($user)->published()->create(['payload' => ['name' => 'Rock Concert', 'description' => 'x']]);

    $this->getJson(route('events.visual-data', ['search' => 'Jazz']))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.title', 'Unique Jazz Night');
});
