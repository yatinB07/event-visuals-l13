<?php

declare(strict_types=1);

use App\Domain\Events\Contracts\EventAttendeeRepositoryInterface;
use App\Domain\Events\Enums\ReminderType;
use App\Infrastructure\Events\Notifications\AttendeeRegisteredNotification;
use App\Infrastructure\Events\Notifications\EventReminderNotification;
use App\Infrastructure\Events\Notifications\Listeners\MarkAttendeeNotified;
use App\Models\Event;
use App\Models\EventAttendee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Events\NotificationSent;

uses(RefreshDatabase::class);

function makeNotificationSentEvent(mixed $notifiable, mixed $notification, string $channel = 'mail'): NotificationSent
{
    return new NotificationSent(
        notifiable: $notifiable,
        notification: $notification,
        channel: $channel,
        response: null,
    );
}

it('sets confirmation_sent_at when AttendeeRegisteredNotification is sent on mail channel', function () {
    $attendee = EventAttendee::factory()
        ->for(Event::factory()->create())
        ->create(['confirmation_sent_at' => null]);

    $notification = new AttendeeRegisteredNotification($attendee);
    $domainEvent = makeNotificationSentEvent($attendee, $notification, 'mail');

    $listener = app(MarkAttendeeNotified::class);
    $listener->handle($domainEvent);

    expect($attendee->fresh()->confirmation_sent_at)->not->toBeNull();
});

it('sets reminder_3d_sent_at when EventReminderNotification ThreeDays is sent on mail channel', function () {
    $attendee = EventAttendee::factory()
        ->for(Event::factory()->create())
        ->create(['reminder_3d_sent_at' => null, 'reminder_24h_sent_at' => null]);

    $notification = new EventReminderNotification($attendee, ReminderType::ThreeDays);
    $domainEvent = makeNotificationSentEvent($attendee, $notification, 'mail');

    $listener = app(MarkAttendeeNotified::class);
    $listener->handle($domainEvent);

    $attendee->refresh();
    expect($attendee->reminder_3d_sent_at)->not->toBeNull();
    expect($attendee->reminder_24h_sent_at)->toBeNull();
});

it('sets reminder_24h_sent_at when EventReminderNotification TwentyFourHours is sent on mail channel', function () {
    $attendee = EventAttendee::factory()
        ->for(Event::factory()->create())
        ->create(['reminder_3d_sent_at' => null, 'reminder_24h_sent_at' => null]);

    $notification = new EventReminderNotification($attendee, ReminderType::TwentyFourHours);
    $domainEvent = makeNotificationSentEvent($attendee, $notification, 'mail');

    $listener = app(MarkAttendeeNotified::class);
    $listener->handle($domainEvent);

    $attendee->refresh();
    expect($attendee->reminder_24h_sent_at)->not->toBeNull();
    expect($attendee->reminder_3d_sent_at)->toBeNull();
});

it('does nothing when channel is not mail', function () {
    $attendee = EventAttendee::factory()
        ->for(Event::factory()->create())
        ->create(['confirmation_sent_at' => null]);

    $notification = new AttendeeRegisteredNotification($attendee);
    $domainEvent = makeNotificationSentEvent($attendee, $notification, 'database');

    $listener = app(MarkAttendeeNotified::class);
    $listener->handle($domainEvent);

    expect($attendee->fresh()->confirmation_sent_at)->toBeNull();
});

it('does nothing when notifiable is not an EventAttendee', function () {
    $attendee = EventAttendee::factory()
        ->for(Event::factory()->create())
        ->create(['confirmation_sent_at' => null]);

    $notification = new AttendeeRegisteredNotification($attendee);
    // Pass a plain object as notifiable — not an EventAttendee.
    $domainEvent = makeNotificationSentEvent(new stdClass, $notification, 'mail');

    $listener = app(MarkAttendeeNotified::class);
    $listener->handle($domainEvent);

    // Original attendee row untouched.
    expect($attendee->fresh()->confirmation_sent_at)->toBeNull();
});

it('marks the correct column via the repository when called through the full stack', function () {
    $attendee = EventAttendee::factory()
        ->for(Event::factory()->create())
        ->create(['reminder_3d_sent_at' => null]);

    $repo = app(EventAttendeeRepositoryInterface::class);
    $repo->markReminderSent($attendee, ReminderType::ThreeDays);

    expect($attendee->fresh()->reminder_3d_sent_at)->not->toBeNull();
    expect($attendee->fresh()->reminder_24h_sent_at)->toBeNull();
});
