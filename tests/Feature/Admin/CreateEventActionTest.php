<?php

declare(strict_types=1);

use App\Application\Events\Actions\CreateEventAction;
use App\Application\Events\DTOs\EventInputData;
use App\Domain\Events\Contracts\EventRepositoryInterface;
use App\Domain\Events\Enums\EventStatus;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeEventInputData(array $overrides = []): EventInputData
{
    $user = $overrides['user'] ?? User::factory()->create();

    return new EventInputData(
        title: $overrides['title'] ?? 'Test Event',
        description: $overrides['description'] ?? 'A great event.',
        venueName: $overrides['venueName'] ?? 'Grand Hall',
        capacity: $overrides['capacity'] ?? 500,
        minPrice: $overrides['minPrice'] ?? 25.00,
        currency: $overrides['currency'] ?? 'USD',
        startsAt: $overrides['startsAt'] ?? strtotime('2027-01-15 18:00:00'),
        endsAt: $overrides['endsAt'] ?? strtotime('2027-01-15 22:00:00'),
        status: $overrides['status'] ?? EventStatus::Published,
        latitude: $overrides['latitude'] ?? 40.7128,
        longitude: $overrides['longitude'] ?? -74.0060,
        tags: $overrides['tags'] ?? ['live', 'featured'],
        userId: $user->id,
    );
}

it('creates an event with correct columns and payload structure', function () {
    $action = app(CreateEventAction::class);
    $data = makeEventInputData();

    $event = $action->execute($data);

    expect($event)->toBeInstanceOf(Event::class)
        ->and($event->payload['name'])->toBe('Test Event')
        ->and($event->payload['venue']['name'])->toBe('Grand Hall')
        ->and($event->payload['venue']['capacity'])->toBe(500)
        ->and((float) $event->payload['pricing']['min_price'])->toEqual(25.0)
        ->and($event->payload['pricing']['currency'])->toBe('USD')
        ->and($event->payload['schedule']['ends_at'])->toBe(strtotime('2027-01-15 22:00:00'))
        ->and($event->payload['tags'])->toBe(['live', 'featured'])
        ->and($event->status)->toBe('published')
        ->and($event->latitude)->toBe(40.7128)
        ->and($event->longitude)->toBe(-74.006)
        ->and($event->created_time)->toBe(strtotime('2027-01-15 18:00:00'));
});

it('resolves location_label and timezone from lat/lng', function () {
    $action = app(CreateEventAction::class);
    $data = makeEventInputData(['latitude' => 40.7128, 'longitude' => -74.0060]);

    $event = $action->execute($data);

    expect($event->location_label)->not->toBeEmpty()
        ->and($event->timezone)->not->toBeEmpty();
});

it('created event is visible via paginateForAdmin', function () {
    $action = app(CreateEventAction::class);
    $data = makeEventInputData(['status' => EventStatus::Draft]);

    $action->execute($data);

    $repo = app(EventRepositoryInterface::class);
    $results = $repo->paginateForAdmin(null, null, 50);

    expect($results->total())->toBe(1);
});

it('store endpoint creates an event and redirects to index', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.events.store'), [
            'title' => 'Summer Festival',
            'description' => 'A great outdoor festival.',
            'venue_name' => 'City Park',
            'capacity' => 1000,
            'min_price' => 0,
            'currency' => 'USD',
            'starts_at' => '2027-07-01',
            'ends_at' => '2027-07-02',
            'status' => 'published',
            'type' => 'concert',
            'latitude' => 34.0522,
            'longitude' => -118.2437,
            'tags' => ['outdoor', 'family'],
        ])
        ->assertRedirect(route('admin.events.index'));

    expect(Event::count())->toBe(1);
    expect(Event::first()->payload['name'])->toBe('Summer Festival');
});

it('store endpoint persists type on the event', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.events.store'), [
            'title' => 'Workshop Day',
            'description' => 'A hands-on workshop.',
            'venue_name' => 'Tech Hub',
            'capacity' => 50,
            'min_price' => 10,
            'currency' => 'USD',
            'starts_at' => '2027-08-01',
            'ends_at' => '2027-08-02',
            'status' => 'draft',
            'type' => 'workshop',
            'latitude' => 51.5074,
            'longitude' => -0.1278,
            'tags' => [],
        ])
        ->assertRedirect(route('admin.events.index'));

    expect(Event::first()->type)->toBe('workshop');
});

it('update endpoint changes event type', function () {
    $admin = User::factory()->admin()->create();
    $event = Event::factory()->create(['type' => 'concert']);

    $this->actingAs($admin)
        ->put(route('admin.events.update', $event), [
            'title' => 'Updated Event',
            'description' => 'Updated description.',
            'venue_name' => 'New Venue',
            'capacity' => 200,
            'min_price' => 0,
            'currency' => 'USD',
            'starts_at' => '2027-09-01',
            'ends_at' => '2027-09-02',
            'status' => 'published',
            'type' => 'festival',
            'latitude' => 51.5074,
            'longitude' => -0.1278,
            'tags' => [],
        ])
        ->assertRedirect(route('admin.events.index'));

    expect($event->fresh()->type)->toBe('festival');
});
