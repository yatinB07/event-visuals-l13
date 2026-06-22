<?php

use App\Infrastructure\Events\Notifications\AttendeeRegisteredNotification;
use App\Models\Event;
use App\Models\EventAttendee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

it('registers an attendee successfully', function () {
    Notification::fake();

    $event = Event::factory()->published()->create();

    $this->post(route('events.attendees.store', $event->id), [
        'name' => 'Jane Smith',
        'email' => 'jane@example.test',
    ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(EventAttendee::where('email', 'jane@example.test')->exists())->toBeTrue();

    $attendee = EventAttendee::where('email', 'jane@example.test')->first();
    Notification::assertSentTo($attendee, AttendeeRegisteredNotification::class);
});

it('returns 422 on duplicate email for same event', function () {
    Notification::fake();

    $event = Event::factory()->published()->create();
    EventAttendee::factory()->for($event)->create(['email' => 'jane@example.test']);

    $this->post(route('events.attendees.store', $event->id), [
        'name' => 'Jane Again',
        'email' => 'jane@example.test',
    ])
        ->assertRedirect()
        ->assertSessionHasErrors(['email']);

    Notification::assertNothingSent();
});

it('allows same email on different events', function () {
    Notification::fake();

    $event1 = Event::factory()->published()->create();
    $event2 = Event::factory()->published()->create();
    EventAttendee::factory()->for($event1)->create(['email' => 'jane@example.test']);

    $this->post(route('events.attendees.store', $event2->id), [
        'name' => 'Jane Smith',
        'email' => 'jane@example.test',
    ])
        ->assertRedirect()
        ->assertSessionHas('success');
});

it('returns 422 when name is missing', function () {
    $event = Event::factory()->published()->create();

    $this->post(route('events.attendees.store', $event->id), [
        'email' => 'jane@example.test',
    ])
        ->assertRedirect()
        ->assertSessionHasErrors(['name']);
});

it('returns 422 when email is invalid', function () {
    $event = Event::factory()->published()->create();

    $this->post(route('events.attendees.store', $event->id), [
        'name' => 'Jane Smith',
        'email' => 'not-an-email',
    ])
        ->assertRedirect()
        ->assertSessionHasErrors(['email']);
});

it('sets confirmation_sent_at only after successful mail delivery', function () {
    // No Notification::fake() — let the notification run through sync queue + array mailer
    // so NotificationSent fires and MarkAttendeeNotified sets confirmation_sent_at.

    $event = Event::factory()->published()->create();

    $this->post(route('events.attendees.store', $event->id), [
        'name' => 'Jane Smith',
        'email' => 'jane@example.test',
    ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $attendee = EventAttendee::where('email', 'jane@example.test')->firstOrFail();

    expect($attendee->confirmation_sent_at)->not->toBeNull();
});

it('does not set confirmation_sent_at when registration is rejected for duplicate email', function () {
    $event = Event::factory()->published()->create();
    $existing = EventAttendee::factory()->for($event)->create([
        'email' => 'jane@example.test',
        'confirmation_sent_at' => null,
    ]);

    $this->post(route('events.attendees.store', $event->id), [
        'name' => 'Jane Again',
        'email' => 'jane@example.test',
    ])
        ->assertRedirect()
        ->assertSessionHasErrors(['email']);

    expect($existing->fresh()->confirmation_sent_at)->toBeNull();
});

// ---------------------------------------------------------------------------
// P1: Public-status scoping for registration
// ---------------------------------------------------------------------------

it('returns 404 when registering for a draft event', function () {
    Notification::fake();

    $event = Event::factory()->create(['status' => 'draft']);

    $this->post(route('events.attendees.store', $event->id), [
        'name' => 'Jane Smith',
        'email' => 'jane@example.test',
    ])
        ->assertNotFound();

    expect(EventAttendee::where('email', 'jane@example.test')->exists())->toBeFalse();
});

it('returns 404 when registering for a cancelled event', function () {
    Notification::fake();

    $event = Event::factory()->create(['status' => 'cancelled']);

    $this->post(route('events.attendees.store', $event->id), [
        'name' => 'Jane Smith',
        'email' => 'jane@example.test',
    ])
        ->assertNotFound();

    expect(EventAttendee::where('email', 'jane@example.test')->exists())->toBeFalse();
});

it('succeeds when registering for a published event', function () {
    Notification::fake();

    $event = Event::factory()->create(['status' => 'published']);

    $this->post(route('events.attendees.store', $event->id), [
        'name' => 'Jane Smith',
        'email' => 'jane@example.test',
    ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(EventAttendee::where('email', 'jane@example.test')->exists())->toBeTrue();
});

it('succeeds when registering for a sold_out event', function () {
    Notification::fake();

    $event = Event::factory()->create(['status' => 'sold_out']);

    $this->post(route('events.attendees.store', $event->id), [
        'name' => 'Jane Smith',
        'email' => 'jane@example.test',
    ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(EventAttendee::where('email', 'jane@example.test')->exists())->toBeTrue();
});
