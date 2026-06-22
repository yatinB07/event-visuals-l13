<?php

declare(strict_types=1);

use App\Models\Event;
use App\Models\EventAttendee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// ---------------------------------------------------------------------------
// Index — paginated attendee list
// ---------------------------------------------------------------------------

it('index returns paginated attendees for the event', function (): void {
    $admin = User::factory()->admin()->create();
    $event = Event::factory()->create();
    EventAttendee::factory()->count(5)->for($event)->create();

    $this->withoutVite()
        ->actingAs($admin)
        ->get(route('admin.events.attendees.index', $event))
        ->assertOk()
        ->assertInertia(
            fn ($page) => $page
                ->component('Admin/Events/Attendees')
                ->has('attendees')
                ->has('event')
        );
});

it('attendees index is forbidden for non-admin users', function (): void {
    $user = User::factory()->create();
    $event = Event::factory()->create();

    $this->actingAs($user)
        ->get(route('admin.events.attendees.index', $event))
        ->assertForbidden();
});

it('attendees index redirects guests to login', function (): void {
    $event = Event::factory()->create();

    $this->get(route('admin.events.attendees.index', $event))
        ->assertRedirect(route('login'));
});

// ---------------------------------------------------------------------------
// Export — streamed CSV
// ---------------------------------------------------------------------------

it('export returns a 200 streamed csv response', function (): void {
    $admin = User::factory()->admin()->create();
    $event = Event::factory()->create();
    EventAttendee::factory()->count(3)->for($event)->create();

    $response = $this->actingAs($admin)
        ->get(route('admin.events.attendees.export', $event));

    $response->assertOk();
    $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
});

it('export csv body contains the header row', function (): void {
    $admin = User::factory()->admin()->create();
    $event = Event::factory()->create();
    EventAttendee::factory()->count(2)->for($event)->create();

    $content = $this->actingAs($admin)
        ->get(route('admin.events.attendees.export', $event))
        ->streamedContent();

    expect($content)->toContain('name')
        ->and($content)->toContain('email')
        ->and($content)->toContain('registered_at');
});

it('export csv body contains attendee emails', function (): void {
    $admin = User::factory()->admin()->create();
    $event = Event::factory()->create();
    $attendee = EventAttendee::factory()->for($event)->create(['email' => 'test-export@example.com']);

    $content = $this->actingAs($admin)
        ->get(route('admin.events.attendees.export', $event))
        ->streamedContent();

    expect($content)->toContain('test-export@example.com');
});

it('export csv first line is the exact 6-column header', function (): void {
    $admin = User::factory()->admin()->create();
    $event = Event::factory()->create();

    $content = $this->actingAs($admin)
        ->get(route('admin.events.attendees.export', $event))
        ->streamedContent();

    $lines = explode("\n", trim($content));
    expect($lines[0])->toBe('name,email,registered_at,confirmation_sent_at,reminder_3d_sent_at,reminder_24h_sent_at');
});

it('export csv neutralises formula injection in attendee name', function (): void {
    $admin = User::factory()->admin()->create();
    $event = Event::factory()->create();
    EventAttendee::factory()->for($event)->create([
        'name' => '=HYPERLINK("http://evil.example")',
        'email' => 'safe@example.com',
    ]);

    $content = $this->actingAs($admin)
        ->get(route('admin.events.attendees.export', $event))
        ->streamedContent();

    // The dangerous cell must be prefixed with a single quote.
    expect($content)->toContain("'=HYPERLINK");
    // The raw formula trigger must NOT appear unescaped as a standalone cell start.
    expect($content)->not->toContain(',=HYPERLINK');
});

it('export csv line count equals attendee count plus header for large batches', function (): void {
    $admin = User::factory()->admin()->create();
    $event = Event::factory()->create();
    EventAttendee::factory()->count(501)->for($event)->create();

    $content = $this->actingAs($admin)
        ->get(route('admin.events.attendees.export', $event))
        ->streamedContent();

    // Trim trailing newline then count lines: 1 header + 501 data rows = 502.
    $lines = array_filter(explode("\n", trim($content)));
    expect(count($lines))->toBe(502);
});

it('export is forbidden for non-admin users', function (): void {
    $user = User::factory()->create();
    $event = Event::factory()->create();

    $this->actingAs($user)
        ->get(route('admin.events.attendees.export', $event))
        ->assertForbidden();
});

it('export redirects guests to login', function (): void {
    $event = Event::factory()->create();

    $this->get(route('admin.events.attendees.export', $event))
        ->assertRedirect(route('login'));
});
