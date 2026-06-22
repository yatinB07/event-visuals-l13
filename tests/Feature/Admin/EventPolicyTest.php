<?php

declare(strict_types=1);

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// ---------------------------------------------------------------------------
// EventPolicy — non-admin users must be forbidden from write routes.
// These tests exercise both the EnsureUserIsAdmin middleware and the policy.
// ---------------------------------------------------------------------------

it('non-admin is forbidden from POST store', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('admin.events.store'), [
            'title' => 'Test',
            'description' => 'desc',
            'venue_name' => 'Venue',
            'currency' => 'USD',
            'starts_at' => '2027-01-01',
            'status' => 'draft',
            'latitude' => 0,
            'longitude' => 0,
        ])
        ->assertForbidden();
});

it('non-admin is forbidden from PUT update', function (): void {
    $user = User::factory()->create();
    $event = Event::factory()->create();

    $this->actingAs($user)
        ->put(route('admin.events.update', $event), [
            'title' => 'Test',
            'description' => 'desc',
            'venue_name' => 'Venue',
            'currency' => 'USD',
            'starts_at' => '2027-01-01',
            'status' => 'draft',
            'latitude' => 0,
            'longitude' => 0,
        ])
        ->assertForbidden();
});

it('non-admin is forbidden from DELETE destroy', function (): void {
    $user = User::factory()->create();
    $event = Event::factory()->create();

    $this->actingAs($user)
        ->delete(route('admin.events.destroy', $event))
        ->assertForbidden();
});
