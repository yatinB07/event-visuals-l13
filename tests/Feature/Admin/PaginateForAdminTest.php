<?php

declare(strict_types=1);

use App\Domain\Events\Contracts\EventRepositoryInterface;
use App\Domain\Events\Enums\EventStatus;
use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('includes draft events in admin listing', function () {
    Event::factory()->create(['status' => 'draft']);
    Event::factory()->create(['status' => 'published']);

    $repo = app(EventRepositoryInterface::class);
    $results = $repo->paginateForAdmin(null, null, 50);

    expect($results->total())->toBe(2);
});

it('filters admin listing by status', function () {
    Event::factory()->create(['status' => 'draft']);
    Event::factory()->create(['status' => 'published']);
    Event::factory()->create(['status' => 'cancelled']);

    $repo = app(EventRepositoryInterface::class);
    $results = $repo->paginateForAdmin(EventStatus::Draft, null, 50);

    expect($results->total())->toBe(1)
        ->and($results->items()[0]->status)->toBe('draft');
});

it('filters admin listing by search term in payload name', function () {
    Event::factory()->create([
        'status' => 'published',
        'payload' => ['name' => 'Unique Tech Summit', 'tags' => []],
    ]);
    Event::factory()->create([
        'status' => 'published',
        'payload' => ['name' => 'Another Festival', 'tags' => []],
    ]);

    $repo = app(EventRepositoryInterface::class);
    $results = $repo->paginateForAdmin(null, 'Tech Summit', 50);

    expect($results->total())->toBe(1)
        ->and($results->items()[0]->payload['name'])->toBe('Unique Tech Summit');
});

it('returns all events when no filters are applied', function () {
    Event::factory()->count(5)->create();

    $repo = app(EventRepositoryInterface::class);
    $results = $repo->paginateForAdmin(null, null, 50);

    expect($results->total())->toBe(5);
});
