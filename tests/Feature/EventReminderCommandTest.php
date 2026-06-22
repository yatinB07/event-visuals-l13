<?php

use App\Domain\Events\Enums\ReminderType;
use App\Infrastructure\Events\Notifications\EventReminderNotification;
use App\Models\Event;
use App\Models\EventAttendee;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

it('dispatches 3-day reminder notifications for events in window', function () {
    Notification::fake();

    $now = Carbon::parse('2024-06-15 12:00:00');
    Carbon::setTestNow($now);

    // Event starts in ~72 hours from now (within the ±1h tolerance window)
    $startsAt = $now->copy()->addHours(72)->timestamp;
    $event = Event::factory()->create(['created_time' => $startsAt]);
    $attendee = EventAttendee::factory()->for($event)->create(['reminder_3d_sent_at' => null]);

    $this->artisan('events:send-reminders')->assertExitCode(0);

    Notification::assertSentTo(
        $attendee,
        EventReminderNotification::class,
        fn (EventReminderNotification $notification) => $notification->reminderType === ReminderType::ThreeDays,
    );

    Carbon::setTestNow();
});

it('dispatches 24-hour reminder notifications for events in window', function () {
    Notification::fake();

    $now = Carbon::parse('2024-06-15 12:00:00');
    Carbon::setTestNow($now);

    $startsAt = $now->copy()->addHours(24)->timestamp;
    $event = Event::factory()->create(['created_time' => $startsAt]);
    $attendee = EventAttendee::factory()->for($event)->create(['reminder_24h_sent_at' => null]);

    $this->artisan('events:send-reminders')->assertExitCode(0);

    Notification::assertSentTo(
        $attendee,
        EventReminderNotification::class,
        fn (EventReminderNotification $notification) => $notification->reminderType === ReminderType::TwentyFourHours,
    );

    Carbon::setTestNow();
});

it('skips attendees who already received reminder', function () {
    Notification::fake();

    $now = Carbon::parse('2024-06-15 12:00:00');
    Carbon::setTestNow($now);

    $startsAt = $now->copy()->addHours(72)->timestamp;
    $event = Event::factory()->create(['created_time' => $startsAt]);
    EventAttendee::factory()->for($event)->create([
        'reminder_3d_sent_at' => $now->copy()->subHour(),
    ]);

    $this->artisan('events:send-reminders')->assertExitCode(0);

    Notification::assertNothingSent();

    Carbon::setTestNow();
});

it('sets reminder_3d_sent_at only after successful 3-day reminder delivery', function () {
    // No Notification::fake() — sync queue + array mailer triggers NotificationSent
    // so MarkAttendeeNotified sets the column after actual delivery.

    $now = Carbon::parse('2024-06-15 12:00:00');
    Carbon::setTestNow($now);

    $startsAt = $now->copy()->addHours(72)->timestamp;
    $event = Event::factory()->create(['created_time' => $startsAt]);
    $attendee = EventAttendee::factory()->for($event)->create([
        'reminder_3d_sent_at' => null,
        'reminder_24h_sent_at' => null,
    ]);

    $this->artisan('events:send-reminders')->assertExitCode(0);

    $attendee->refresh();

    expect($attendee->reminder_3d_sent_at)->not->toBeNull();
    expect($attendee->reminder_24h_sent_at)->toBeNull();

    Carbon::setTestNow();
});

it('sets reminder_24h_sent_at only after successful 24-hour reminder delivery', function () {
    $now = Carbon::parse('2024-06-15 12:00:00');
    Carbon::setTestNow($now);

    $startsAt = $now->copy()->addHours(24)->timestamp;
    $event = Event::factory()->create(['created_time' => $startsAt]);
    $attendee = EventAttendee::factory()->for($event)->create([
        'reminder_3d_sent_at' => null,
        'reminder_24h_sent_at' => null,
    ]);

    $this->artisan('events:send-reminders')->assertExitCode(0);

    $attendee->refresh();

    expect($attendee->reminder_24h_sent_at)->not->toBeNull();
    expect($attendee->reminder_3d_sent_at)->toBeNull();

    Carbon::setTestNow();
});

it('does not re-notify on a second command run after reminder_3d_sent_at is set (idempotency)', function () {
    $now = Carbon::parse('2024-06-15 12:00:00');
    Carbon::setTestNow($now);

    $startsAt = $now->copy()->addHours(72)->timestamp;
    $event = Event::factory()->create(['created_time' => $startsAt]);
    $attendee = EventAttendee::factory()->for($event)->create([
        'reminder_3d_sent_at' => null,
        'reminder_24h_sent_at' => null,
    ]);

    // First run — real delivery, column gets set.
    $this->artisan('events:send-reminders')->assertExitCode(0);

    $attendee->refresh();
    $firstTimestamp = $attendee->reminder_3d_sent_at;
    expect($firstTimestamp)->not->toBeNull();

    // Second run — attendee is now filtered out by pendingReminders (whereNull).
    Notification::fake();
    $this->artisan('events:send-reminders')->assertExitCode(0);
    Notification::assertNothingSent();

    expect($attendee->fresh()->reminder_3d_sent_at->toDateTimeString())
        ->toBe($firstTimestamp->toDateTimeString());

    Carbon::setTestNow();
});

it('respects a custom EVENT_REMINDER_3D_HOURS config for the 3-day window', function () {
    Notification::fake();

    // Override the 3-day reminder window to 48 hours instead of the default 72.
    config(['events.reminders.three_day_hours' => 48]);

    $now = Carbon::parse('2024-06-15 12:00:00');
    Carbon::setTestNow($now);

    // An attendee whose event starts in exactly 48 h — within ±1 h tolerance.
    $startsAt = $now->copy()->addHours(48)->timestamp;
    $event = Event::factory()->create(['created_time' => $startsAt]);
    $attendee = EventAttendee::factory()->for($event)->create(['reminder_3d_sent_at' => null]);

    // An attendee at the old 72 h offset — must NOT be notified.
    $outsideEvent = Event::factory()->create(['created_time' => $now->copy()->addHours(72)->timestamp]);
    $outsideAttendee = EventAttendee::factory()->for($outsideEvent)->create(['reminder_3d_sent_at' => null]);

    $this->artisan('events:send-reminders')->assertExitCode(0);

    Notification::assertSentTo(
        $attendee,
        EventReminderNotification::class,
        fn (EventReminderNotification $notification) => $notification->reminderType === ReminderType::ThreeDays,
    );

    Notification::assertNotSentTo($outsideAttendee, EventReminderNotification::class);

    Carbon::setTestNow();
});

it('respects a custom EVENT_REMINDER_24H_HOURS config for the day window', function () {
    Notification::fake();

    // Override the 24-hour reminder window to 12 hours.
    config(['events.reminders.day_hours' => 12]);

    $now = Carbon::parse('2024-06-15 12:00:00');
    Carbon::setTestNow($now);

    // Attendee at 12 h — within the new window.
    $startsAt = $now->copy()->addHours(12)->timestamp;
    $event = Event::factory()->create(['created_time' => $startsAt]);
    $attendee = EventAttendee::factory()->for($event)->create(['reminder_24h_sent_at' => null]);

    // Attendee at old 24 h — must NOT fire.
    $outsideEvent = Event::factory()->create(['created_time' => $now->copy()->addHours(24)->timestamp]);
    $outsideAttendee = EventAttendee::factory()->for($outsideEvent)->create(['reminder_24h_sent_at' => null]);

    $this->artisan('events:send-reminders')->assertExitCode(0);

    Notification::assertSentTo(
        $attendee,
        EventReminderNotification::class,
        fn (EventReminderNotification $notification) => $notification->reminderType === ReminderType::TwentyFourHours,
    );

    Notification::assertNotSentTo($outsideAttendee, EventReminderNotification::class);

    Carbon::setTestNow();
});
