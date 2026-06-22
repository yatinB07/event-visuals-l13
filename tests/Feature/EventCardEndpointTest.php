<?php

declare(strict_types=1);

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// ---------------------------------------------------------------------------
// GET /events/{id}/card — public card endpoint
// ---------------------------------------------------------------------------

it('returns 200 with EventCard shape for a published event', function () {
    $user = User::factory()->create();
    $event = Event::factory()->for($user)->create([
        'status' => 'published',
        'payload' => [
            'name' => 'Tech Summit 2025',
            'description' => 'A great tech conference.',
            'venue' => ['name' => 'Convention Centre', 'capacity' => 500],
            'schedule' => ['starts_at' => 1_700_000_000, 'ends_at' => 1_700_007_200],
            'pricing' => ['currency' => 'USD', 'min_price' => 99.0],
            'tags' => ['tech', 'networking'],
        ],
    ]);

    $this->getJson(route('events.card', $event->id))
        ->assertOk()
        ->assertJsonStructure([
            'id',
            'title',
            'description',
            'status',
            'type',
            'location_label',
            'timezone',
            'starts_at',
            'venue_name',
            'capacity',
            'min_price',
            'currency',
            'image_urls',
            'tags',
            'attendees_count',
            'availability',
        ])
        ->assertJsonPath('id', $event->id)
        ->assertJsonPath('title', 'Tech Summit 2025')
        ->assertJsonPath('status', 'published')
        ->assertJsonPath('availability', 'available');
});

it('returns 200 with EventCard shape for a sold_out event', function () {
    $user = User::factory()->create();
    $event = Event::factory()->for($user)->create([
        'status' => 'sold_out',
        'payload' => ['name' => 'Sold Out Show'],
    ]);

    $this->getJson(route('events.card', $event->id))
        ->assertOk()
        ->assertJsonPath('status', 'sold_out')
        ->assertJsonPath('availability', 'sold_out');
});

it('returns 404 for a draft event', function () {
    $user = User::factory()->create();
    $event = Event::factory()->for($user)->create(['status' => 'draft']);

    $this->getJson(route('events.card', $event->id))
        ->assertNotFound();
});

it('returns 404 for a cancelled event', function () {
    $user = User::factory()->create();
    $event = Event::factory()->for($user)->create(['status' => 'cancelled']);

    $this->getJson(route('events.card', $event->id))
        ->assertNotFound();
});

it('returns 404 for a non-existent event id', function () {
    $this->getJson(route('events.card', 'non-existent-id'))
        ->assertNotFound();
});
