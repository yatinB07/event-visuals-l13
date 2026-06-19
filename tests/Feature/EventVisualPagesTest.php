<?php

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders visual one page with statuses and locations props', function () {
    $this->withoutVite()
        ->get(route('events.visual1'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Events/VisualOne')
            ->has('statuses')
            ->has('locations')
        );
});

it('renders visual two page with statuses and locations props', function () {
    $this->withoutVite()
        ->get(route('events.visual2'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Events/VisualTwo')
            ->has('statuses')
            ->has('locations')
        );
});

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

it('visual data filters by status', function () {
    $user = User::factory()->create();
    Event::factory()->for($user)->create(['status' => 'published']);
    Event::factory()->for($user)->create(['status' => 'draft']);

    $this->getJson(route('events.visual-data', ['status' => 'draft']))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.status', 'draft');
});

it('visual data filters by location label', function () {
    $user = User::factory()->create();
    Event::factory()->for($user)->withLocation('London')->create();
    Event::factory()->for($user)->withLocation('Paris')->create();

    $this->getJson(route('events.visual-data', ['location' => 'London']))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.location_label', 'London');
});
