<?php

use App\Infrastructure\Events\Jobs\SendAttendeeConfirmationJob;
use App\Models\Event;
use App\Models\EventAttendee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

it('registers an attendee successfully', function () {
    Queue::fake();

    $event = Event::factory()->create();

    $this->post(route('events.attendees.store', $event->id), [
        'name' => 'Jane Smith',
        'email' => 'jane@example.test',
    ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(EventAttendee::where('email', 'jane@example.test')->exists())->toBeTrue();
    Queue::assertPushed(SendAttendeeConfirmationJob::class);
});

it('returns 422 on duplicate email for same event', function () {
    Queue::fake();

    $event = Event::factory()->create();
    EventAttendee::factory()->for($event)->create(['email' => 'jane@example.test']);

    $this->post(route('events.attendees.store', $event->id), [
        'name' => 'Jane Again',
        'email' => 'jane@example.test',
    ])
        ->assertRedirect()
        ->assertSessionHasErrors(['email']);
});

it('allows same email on different events', function () {
    Queue::fake();

    $event1 = Event::factory()->create();
    $event2 = Event::factory()->create();
    EventAttendee::factory()->for($event1)->create(['email' => 'jane@example.test']);

    $this->post(route('events.attendees.store', $event2->id), [
        'name' => 'Jane Smith',
        'email' => 'jane@example.test',
    ])
        ->assertRedirect()
        ->assertSessionHas('success');
});

it('returns 422 when name is missing', function () {
    $event = Event::factory()->create();

    $this->post(route('events.attendees.store', $event->id), [
        'email' => 'jane@example.test',
    ])
        ->assertRedirect()
        ->assertSessionHasErrors(['name']);
});

it('returns 422 when email is invalid', function () {
    $event = Event::factory()->create();

    $this->post(route('events.attendees.store', $event->id), [
        'name' => 'Jane Smith',
        'email' => 'not-an-email',
    ])
        ->assertRedirect()
        ->assertSessionHasErrors(['email']);
});
