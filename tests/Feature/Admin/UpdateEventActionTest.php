<?php

declare(strict_types=1);

use App\Application\Events\Actions\UpdateEventAction;
use App\Application\Events\DTOs\EventInputData;
use App\Domain\Events\Enums\EventStatus;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// ---------------------------------------------------------------------------
// Helper
// ---------------------------------------------------------------------------

function makeUpdateDto(array $overrides = []): EventInputData
{
    return new EventInputData(
        title: $overrides['title'] ?? 'Updated Title',
        description: $overrides['description'] ?? 'Updated description.',
        venueName: $overrides['venueName'] ?? 'Updated Venue',
        capacity: $overrides['capacity'] ?? 200,
        minPrice: $overrides['minPrice'] ?? 15.0,
        currency: $overrides['currency'] ?? 'EUR',
        startsAt: $overrides['startsAt'] ?? strtotime('2027-03-10 19:00:00'),
        endsAt: $overrides['endsAt'] ?? strtotime('2027-03-10 23:00:00'),
        status: $overrides['status'] ?? EventStatus::Published,
        latitude: $overrides['latitude'] ?? 48.8566,
        longitude: $overrides['longitude'] ?? 2.3522,
        tags: $overrides['tags'] ?? ['updated'],
    );
}

// ---------------------------------------------------------------------------
// Core behaviour
// ---------------------------------------------------------------------------

it('update action persists changed fields', function (): void {
    $event = Event::factory()->create([
        'status' => 'draft',
        'latitude' => 40.7128,
        'longitude' => -74.0060,
        'payload' => ['name' => 'Old Title'],
    ]);

    $updated = app(UpdateEventAction::class)->execute($event, makeUpdateDto([
        'latitude' => 48.8566,
        'longitude' => 2.3522,
    ]));

    expect($updated->payload['name'])->toBe('Updated Title')
        ->and($updated->payload['venue']['name'])->toBe('Updated Venue')
        ->and($updated->payload['pricing']['currency'])->toBe('EUR')
        ->and($updated->status)->toBe('published')
        ->and($updated->latitude)->toBe(48.8566)
        ->and($updated->longitude)->toBe(2.3522);
});

it('update action re-resolves location_label and timezone when lat/lng change', function (): void {
    $event = Event::factory()->withLocation('New York', 'America/New_York')->create([
        'latitude' => 40.7128,
        'longitude' => -74.0060,
    ]);

    $originalLabel = $event->location_label;

    $updated = app(UpdateEventAction::class)->execute($event, makeUpdateDto([
        'latitude' => 48.8566,  // Paris
        'longitude' => 2.3522,
    ]));

    expect($updated->location_label)->not->toBeEmpty()
        ->and($updated->timezone)->not->toBeEmpty();
});

it('update action does NOT re-resolve location when lat/lng are unchanged', function (): void {
    $event = Event::factory()->create([
        'latitude' => 40.7128,
        'longitude' => -74.0060,
        'location_label' => 'Pinned City',
        'timezone' => 'America/New_York',
    ]);

    $updated = app(UpdateEventAction::class)->execute($event, makeUpdateDto([
        'title' => 'New Title Only',
        'latitude' => 40.7128,   // same
        'longitude' => -74.0060,  // same
    ]));

    // Location fields must be preserved verbatim — resolver must not run.
    expect($updated->location_label)->toBe('Pinned City')
        ->and($updated->timezone)->toBe('America/New_York');
});

it('update action preserves pre-existing payload keys not present in the update DTO', function (): void {
    $event = Event::factory()->create([
        'latitude' => 40.7128,
        'longitude' => -74.0060,
        'payload' => [
            'name' => 'Old Title',
            'custom_notes' => 'Keep this note',
            'organizer' => 'Acme Corp',
        ],
    ]);

    $updated = app(UpdateEventAction::class)->execute($event, makeUpdateDto([
        'title' => 'New Title',
        'latitude' => 40.7128,
        'longitude' => -74.0060,
    ]));

    // Standard field updated.
    expect($updated->payload['name'])->toBe('New Title');

    // Pre-existing keys that are not part of the DTO must survive.
    expect($updated->payload['custom_notes'])->toBe('Keep this note')
        ->and($updated->payload['organizer'])->toBe('Acme Corp');
});

// ---------------------------------------------------------------------------
// HTTP endpoint
// ---------------------------------------------------------------------------

it('update endpoint persists changes and redirects', function (): void {
    $admin = User::factory()->admin()->create();
    $event = Event::factory()->create([
        'status' => 'draft',
        'payload' => ['name' => 'Original'],
    ]);

    $this->actingAs($admin)
        ->put(route('admin.events.update', $event), [
            'title' => 'Updated Title',
            'description' => 'Updated description.',
            'venue_name' => 'Updated Venue',
            'capacity' => 100,
            'min_price' => 5,
            'currency' => 'USD',
            'starts_at' => '2027-08-01',
            'ends_at' => '2027-08-02',
            'status' => 'published',
            'type' => 'concert',
            'latitude' => 37.7749,
            'longitude' => -122.4194,
            'tags' => [],
        ])
        ->assertRedirect(route('admin.events.index'));

    expect($event->fresh()->payload['name'])->toBe('Updated Title');
});
