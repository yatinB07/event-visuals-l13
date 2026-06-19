<?php

use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('backfills location_label and timezone for events missing them', function () {
    $event = Event::factory()->create([
        'latitude' => 51.5074,
        'longitude' => -0.1278,
        'location_label' => null,
        'timezone' => null,
    ]);

    $this->artisan('events:backfill-metadata')->assertExitCode(0);

    $event->refresh();

    expect($event->location_label)->not->toBeNull()
        ->and($event->timezone)->not->toBeNull();
});

it('creates placeholder images for events without images', function () {
    $event = Event::factory()->create([
        'latitude' => 40.7128,
        'longitude' => -74.0060,
        'location_label' => null,
    ]);

    expect($event->images()->count())->toBe(0);

    $this->artisan('events:backfill-metadata')->assertExitCode(0);

    expect($event->fresh()->images()->count())->toBe(2);
});

it('skips events that already have location_label', function () {
    $event = Event::factory()->withLocation('London', 'Europe/London')->create();

    $this->artisan('events:backfill-metadata')->assertExitCode(0);

    // Should not change the location
    expect($event->fresh()->location_label)->toBe('London');
});

it('is idempotent when run twice', function () {
    $event = Event::factory()->create([
        'latitude' => 40.7128,
        'longitude' => -74.0060,
        'location_label' => null,
    ]);

    $this->artisan('events:backfill-metadata')->assertExitCode(0);
    $this->artisan('events:backfill-metadata')->assertExitCode(0);

    expect($event->fresh()->images()->count())->toBe(2);
});
