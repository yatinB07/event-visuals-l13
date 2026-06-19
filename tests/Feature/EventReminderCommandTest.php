<?php

use App\Domain\Events\Enums\ReminderType;
use App\Infrastructure\Events\Jobs\SendEventReminderJob;
use App\Models\Event;
use App\Models\EventAttendee;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

it('dispatches 3-day reminder jobs for events in window', function () {
    Queue::fake();

    $now = Carbon::parse('2024-06-15 12:00:00');
    Carbon::setTestNow($now);

    // Event starts in ~72 hours from now (within the ±1h window)
    $startsAt = $now->copy()->addHours(72)->timestamp;
    $event = Event::factory()->create(['created_time' => $startsAt]);
    $attendee = EventAttendee::factory()->for($event)->create(['reminder_3d_sent_at' => null]);

    $this->artisan('events:send-reminders')->assertExitCode(0);

    Queue::assertPushed(SendEventReminderJob::class, function ($job) use ($attendee) {
        return $job->attendeeId === $attendee->id && $job->reminderType === ReminderType::ThreeDays;
    });

    Carbon::setTestNow();
});

it('dispatches 24-hour reminder jobs for events in window', function () {
    Queue::fake();

    $now = Carbon::parse('2024-06-15 12:00:00');
    Carbon::setTestNow($now);

    $startsAt = $now->copy()->addHours(24)->timestamp;
    $event = Event::factory()->create(['created_time' => $startsAt]);
    $attendee = EventAttendee::factory()->for($event)->create(['reminder_24h_sent_at' => null]);

    $this->artisan('events:send-reminders')->assertExitCode(0);

    Queue::assertPushed(SendEventReminderJob::class, function ($job) use ($attendee) {
        return $job->attendeeId === $attendee->id && $job->reminderType === ReminderType::TwentyFourHours;
    });

    Carbon::setTestNow();
});

it('skips attendees who already received reminder', function () {
    Queue::fake();

    $now = Carbon::parse('2024-06-15 12:00:00');
    Carbon::setTestNow($now);

    $startsAt = $now->copy()->addHours(72)->timestamp;
    $event = Event::factory()->create(['created_time' => $startsAt]);
    EventAttendee::factory()->for($event)->create([
        'reminder_3d_sent_at' => $now->copy()->subHour(),
    ]);

    $this->artisan('events:send-reminders')->assertExitCode(0);

    Queue::assertNothingPushed();

    Carbon::setTestNow();
});
