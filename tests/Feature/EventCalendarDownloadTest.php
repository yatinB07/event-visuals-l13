<?php

declare(strict_types=1);

use App\Infrastructure\Events\Calendar\IcsCalendarWriter;
use App\Infrastructure\Events\Services\PayloadEventPresenter;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// ---------------------------------------------------------------------------
// Route-level feature tests
// ---------------------------------------------------------------------------

it('returns 200 and text/calendar content-type for a published event', function () {
    $user = User::factory()->create();
    $event = Event::factory()->for($user)->create(['status' => 'published']);

    $this->get(route('events.calendar', $event->id))
        ->assertOk()
        ->assertHeader('Content-Type', 'text/calendar; charset=utf-8');
});

it('response body contains required iCalendar markers', function () {
    $user = User::factory()->create();
    $event = Event::factory()->for($user)->create(['status' => 'published']);

    $response = $this->get(route('events.calendar', $event->id));

    $response->assertOk();
    $body = $response->getContent();

    expect($body)
        ->toContain('BEGIN:VCALENDAR')
        ->toContain('BEGIN:VEVENT')
        ->toContain('SUMMARY:')
        ->toContain('DTSTART:')
        ->toContain('UID:')
        ->toContain('END:VCALENDAR');
});

it('returns 404 for a draft event', function () {
    $user = User::factory()->create();
    $event = Event::factory()->for($user)->create(['status' => 'draft']);

    $this->get(route('events.calendar', $event->id))
        ->assertNotFound();
});

it('returns 404 for a cancelled event', function () {
    $user = User::factory()->create();
    $event = Event::factory()->for($user)->create(['status' => 'cancelled']);

    $this->get(route('events.calendar', $event->id))
        ->assertNotFound();
});

it('sends attachment content-disposition with .ics filename', function () {
    $user = User::factory()->create();
    $event = Event::factory()->for($user)->create(['status' => 'published']);

    $response = $this->get(route('events.calendar', $event->id));

    $response->assertOk();
    expect($response->headers->get('Content-Disposition'))
        ->toContain('.ics');
});

it('DTSTART reflects the event created_time as a UTC stamp', function () {
    $user = User::factory()->create();
    // Unix timestamp 1_700_000_000 = 2023-11-14 22:13:20 UTC
    $event = Event::factory()->for($user)->create([
        'status' => 'published',
        'created_time' => 1_700_000_000,
        'payload' => [
            'name' => 'Timestamp Test',
            'schedule' => ['starts_at' => 1_700_000_000, 'ends_at' => 1_700_007_200],
        ],
    ]);

    $body = $this->get(route('events.calendar', $event->id))->getContent();

    expect($body)->toContain('DTSTART:20231114T221320Z');
});

it('DTEND is two hours after DTSTART when no ends_at is present', function () {
    $user = User::factory()->create();
    $event = Event::factory()->for($user)->create([
        'status' => 'published',
        'created_time' => 1_700_000_000,
        'payload' => [
            'name' => 'No End Time',
            // deliberately omit schedule.ends_at
            'schedule' => ['starts_at' => 1_700_000_000],
        ],
    ]);

    $body = $this->get(route('events.calendar', $event->id))->getContent();

    // 1_700_000_000 + 7200 = 1_700_007_200 = 2023-11-15 00:13:20 UTC
    expect($body)->toContain('DTEND:20231115T001320Z');
});

it('escapes commas and semicolons in SUMMARY', function () {
    $user = User::factory()->create();
    $event = Event::factory()->for($user)->create([
        'status' => 'published',
        'payload' => [
            'name' => 'Rock, Jazz; Blues Night',
        ],
    ]);

    $body = $this->get(route('events.calendar', $event->id))->getContent();

    expect($body)->toContain('SUMMARY:Rock\\, Jazz\\; Blues Night');
});

// ---------------------------------------------------------------------------
// Unit tests for IcsCalendarWriter directly
// ---------------------------------------------------------------------------

describe('IcsCalendarWriter unit', function () {
    function makePublishedEvent(array $overrides = []): Event
    {
        $event = new Event;
        $defaults = [
            'id' => 'test-uuid-1234',
            'status' => 'published',
            'created_time' => 1_700_000_000,
            'latitude' => 51.5074,
            'longitude' => -0.1278,
            'location_label' => 'London',
            'timezone' => 'Europe/London',
            'payload' => [
                'name' => 'Unit Test Event',
                'description' => 'A description.',
                'venue' => ['name' => 'The Venue', 'capacity' => 100],
                'schedule' => ['starts_at' => 1_700_000_000, 'ends_at' => 1_700_007_200],
            ],
        ];

        $event->forceFill(array_merge($defaults, $overrides));

        return $event;
    }

    it('produces a string with CRLF line endings', function () {
        $writer = new IcsCalendarWriter(new PayloadEventPresenter);
        $event = makePublishedEvent();

        $ics = $writer->write($event);

        expect($ics)->toContain("\r\n");
        // Should not have bare LF endings (check VEVENT block specifically)
        expect(str_replace("\r\n", '', $ics))->not->toContain("\n");
    });

    it('includes UID with the event id and app host', function () {
        config(['app.url' => 'https://eventvisuals.example.com']);

        $writer = new IcsCalendarWriter(new PayloadEventPresenter);
        $event = makePublishedEvent(['id' => 'abc-123']);

        $ics = $writer->write($event);

        expect($ics)->toContain('UID:abc-123@eventvisuals.example.com');
    });

    it('includes GEO property when lat/lng are set', function () {
        $writer = new IcsCalendarWriter(new PayloadEventPresenter);
        $event = makePublishedEvent(['latitude' => 48.8566, 'longitude' => 2.3522]);

        $ics = $writer->write($event);

        expect($ics)->toContain('GEO:48.8566;2.3522');
    });

    it('omits GEO when lat/lng are 0,0', function () {
        $writer = new IcsCalendarWriter(new PayloadEventPresenter);
        $event = makePublishedEvent(['latitude' => 0.0, 'longitude' => 0.0]);

        $ics = $writer->write($event);

        expect($ics)->not->toContain('GEO:');
    });

    it('folds lines longer than 75 octets', function () {
        $writer = new IcsCalendarWriter(new PayloadEventPresenter);
        $longTitle = str_repeat('A', 100);
        $event = makePublishedEvent(['payload' => [
            'name' => $longTitle,
            'schedule' => ['starts_at' => 1_700_000_000, 'ends_at' => 1_700_007_200],
        ]]);

        $ics = $writer->write($event);

        // Every line before folding continuation (not starting with space) must be <=75 chars
        $lines = explode("\r\n", $ics);
        foreach ($lines as $line) {
            if (str_starts_with($line, ' ')) {
                // continuation line: the content after leading space must bring total <=75
                expect(strlen($line))->toBeLessThanOrEqual(75);
            } else {
                expect(strlen($line))->toBeLessThanOrEqual(75);
            }
        }
    });

    it('escapes backslashes before other characters', function () {
        $writer = new IcsCalendarWriter(new PayloadEventPresenter);
        $event = makePublishedEvent(['payload' => [
            'name' => 'Back\\slash, event',
            'schedule' => ['starts_at' => 1_700_000_000, 'ends_at' => 1_700_007_200],
        ]]);

        $ics = $writer->write($event);

        expect($ics)->toContain('SUMMARY:Back\\\\slash\\, event');
    });

    it('includes ORGANIZER line from config', function () {
        config([
            'events.ics.organizer_name' => 'My Org',
            'events.ics.organizer_email' => 'org@test.com',
        ]);

        $writer = new IcsCalendarWriter(new PayloadEventPresenter);
        $event = makePublishedEvent();

        $ics = $writer->write($event);

        expect($ics)->toContain('ORGANIZER;CN=My Org:MAILTO:org@test.com');
    });

    it('builds LOCATION from venue name and location_label', function () {
        $writer = new IcsCalendarWriter(new PayloadEventPresenter);
        $event = makePublishedEvent([
            'location_label' => 'Paris',
            'payload' => [
                'name' => 'Venue Test',
                'venue' => ['name' => 'Grand Palais'],
                'schedule' => ['starts_at' => 1_700_000_000, 'ends_at' => 1_700_007_200],
            ],
        ]);

        $ics = $writer->write($event);

        expect($ics)->toContain('LOCATION:Grand Palais\\, Paris');
    });
});
