<?php

declare(strict_types=1);

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// ---------------------------------------------------------------------------
// StoreEventRequest / UpdateEventRequest — negative validation tests
// ---------------------------------------------------------------------------

function adminWithValidEventPayload(array $overrides = []): array
{
    return array_merge([
        'title' => 'Valid Title',
        'description' => 'A valid description.',
        'venue_name' => 'Main Stage',
        'currency' => 'USD',
        'starts_at' => '2027-06-01',
        'ends_at' => '2027-06-02',
        'status' => 'draft',
        'type' => 'concert',
        'latitude' => 51.5074,
        'longitude' => -0.1278,
        'tags' => [],
    ], $overrides);
}

// --- StoreEventRequest ---

it('store rejects a missing title', function (): void {
    $admin = User::factory()->admin()->create();

    $payload = adminWithValidEventPayload();
    unset($payload['title']);

    $this->actingAs($admin)
        ->post(route('admin.events.store'), $payload)
        ->assertSessionHasErrors(['title']);
});

it('store rejects ends_at before starts_at', function (): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.events.store'), adminWithValidEventPayload([
            'starts_at' => '2027-06-10',
            'ends_at' => '2027-06-05',
        ]))
        ->assertSessionHasErrors(['ends_at']);
});

it('store rejects an invalid status value', function (): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.events.store'), adminWithValidEventPayload([
            'status' => 'not-a-real-status',
        ]))
        ->assertSessionHasErrors(['status']);
});

// --- UpdateEventRequest ---

it('update rejects a missing title', function (): void {
    $admin = User::factory()->admin()->create();
    $event = Event::factory()->create();

    $payload = adminWithValidEventPayload();
    unset($payload['title']);

    $this->actingAs($admin)
        ->put(route('admin.events.update', $event), $payload)
        ->assertSessionHasErrors(['title']);
});

it('update rejects ends_at before starts_at', function (): void {
    $admin = User::factory()->admin()->create();
    $event = Event::factory()->create();

    $this->actingAs($admin)
        ->put(route('admin.events.update', $event), adminWithValidEventPayload([
            'starts_at' => '2027-06-10',
            'ends_at' => '2027-06-05',
        ]))
        ->assertSessionHasErrors(['ends_at']);
});

it('update rejects an invalid status value', function (): void {
    $admin = User::factory()->admin()->create();
    $event = Event::factory()->create();

    $this->actingAs($admin)
        ->put(route('admin.events.update', $event), adminWithValidEventPayload([
            'status' => 'not-a-real-status',
        ]))
        ->assertSessionHasErrors(['status']);
});

it('store rejects an invalid type value', function (): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.events.store'), adminWithValidEventPayload([
            'type' => 'not-a-real-type',
        ]))
        ->assertSessionHasErrors(['type']);
});

it('update rejects an invalid type value', function (): void {
    $admin = User::factory()->admin()->create();
    $event = Event::factory()->create();

    $this->actingAs($admin)
        ->put(route('admin.events.update', $event), adminWithValidEventPayload([
            'type' => 'not-a-real-type',
        ]))
        ->assertSessionHasErrors(['type']);
});
