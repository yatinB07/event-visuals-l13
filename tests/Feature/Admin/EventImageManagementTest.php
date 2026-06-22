<?php

declare(strict_types=1);

use App\Models\Event;
use App\Models\EventImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('public');
});

/**
 * Returns a tiny valid 1×1 JPEG as an UploadedFile without requiring GD.
 * The binary is a real JFIF-compliant image that passes mimes:jpg,jpeg validation.
 */
function fakeJpeg(string $name = 'photo.jpg'): UploadedFile
{
    // phpcs:ignore
    $jpeg = base64_decode('/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAAgGBgcGBQgHBwcJCQgKDBQNDAsLDBkSEw8UHRofHh0aHBwgJC4nICIsIxwcKDcpLDAxNDQ0Hyc5PTgyPC4zNDL/2wBDAQkJCQwLDBgNDRgyIRwhMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjL/wAARCAABAAEDASIAAhEBAxEB/8QAFAABAAAAAAAAAAAAAAAAAAAACf/EABQQAQAAAAAAAAAAAAAAAAAAAAD/xAAUAQEAAAAAAAAAAAAAAAAAAAAA/8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAwDAQACEQMRAD8AJQAB/9k=');

    return UploadedFile::fake()->createWithContent($name, $jpeg);
}

/**
 * Returns a tiny valid 1×1 PNG as an UploadedFile without requiring GD.
 */
function fakePng(string $name = 'photo.png'): UploadedFile
{
    // phpcs:ignore
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

    return UploadedFile::fake()->createWithContent($name, $png);
}

// ---------------------------------------------------------------------------
// Upload
// ---------------------------------------------------------------------------

it('admin can upload a jpg image and the EventImage row is created', function (): void {
    $admin = User::factory()->admin()->create();
    $event = Event::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.events.images.store', $event), ['image' => fakeJpeg()])
        ->assertRedirect();

    expect(EventImage::where('event_id', $event->id)->count())->toBe(1);

    $image = EventImage::where('event_id', $event->id)->first();
    expect($image)->not->toBeNull();

    Storage::disk('public')->assertExists($image->path);
});

it('admin can upload a png image', function (): void {
    $admin = User::factory()->admin()->create();
    $event = Event::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.events.images.store', $event), ['image' => fakePng()])
        ->assertRedirect();

    expect(EventImage::where('event_id', $event->id)->count())->toBe(1);
});

it('sort_order increments correctly on successive uploads', function (): void {
    $admin = User::factory()->admin()->create();
    $event = Event::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.events.images.store', $event), ['image' => fakeJpeg('a.jpg')]);

    $this->actingAs($admin)
        ->post(route('admin.events.images.store', $event), ['image' => fakeJpeg('b.jpg')]);

    $orders = EventImage::where('event_id', $event->id)->orderBy('sort_order')->pluck('sort_order')->all();
    expect($orders)->toBe([0, 1]);
});

it('rejects an html file renamed to jpg based on content sniffing', function (): void {
    $admin = User::factory()->admin()->create();
    $event = Event::factory()->create();

    // Build a real temp file (not fake()) so the MIME sniffer inspects actual bytes.
    // UploadedFile::fake() derives MIME from the extension, bypassing sniffing.
    $tmpPath = tempnam(sys_get_temp_dir(), 'evil');
    file_put_contents($tmpPath, '<html><body><script>alert(1)</script></body></html>');
    $file = new UploadedFile($tmpPath, 'evil.jpg', null, null, true);

    $this->actingAs($admin)
        ->post(route('admin.events.images.store', $event), ['image' => $file])
        ->assertSessionHasErrors(['image']);

    @unlink($tmpPath);
});

it('rejects an svg upload with a validation error', function (): void {
    $admin = User::factory()->admin()->create();
    $event = Event::factory()->create();
    $file = UploadedFile::fake()->createWithContent(
        'evil.svg',
        '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>',
    );

    $this->actingAs($admin)
        ->post(route('admin.events.images.store', $event), ['image' => $file])
        ->assertSessionHasErrors(['image']);
});

it('rejects an oversized file with a validation error', function (): void {
    $admin = User::factory()->admin()->create();
    $event = Event::factory()->create();

    // Create a file larger than max_size_kb (default 4096 KB).
    $maxKb = (int) config('events.upload.max_size_kb', 4096);
    $file = UploadedFile::fake()->create('big.jpg', $maxKb + 1, 'image/jpeg');

    $this->actingAs($admin)
        ->post(route('admin.events.images.store', $event), ['image' => $file])
        ->assertSessionHasErrors(['image']);
});

it('rejects an upload when the event already has max_per_event images', function (): void {
    $admin = User::factory()->admin()->create();
    $event = Event::factory()->create();
    $max = (int) config('events.upload.max_per_event', 8);

    EventImage::factory()->count($max)->create(['event_id' => $event->id]);

    $this->actingAs($admin)
        ->post(route('admin.events.images.store', $event), ['image' => fakeJpeg('extra.jpg')])
        ->assertSessionHasErrors(['image']);
});

// ---------------------------------------------------------------------------
// Reorder
// ---------------------------------------------------------------------------

it('reorder updates sort_order to match the given array order', function (): void {
    $admin = User::factory()->admin()->create();
    $event = Event::factory()->create();

    $images = EventImage::factory()->count(3)->sequence(
        ['sort_order' => 0],
        ['sort_order' => 1],
        ['sort_order' => 2],
    )->create(['event_id' => $event->id]);

    $reversed = $images->pluck('id')->reverse()->values()->all();

    $this->actingAs($admin)
        ->put(route('admin.events.images.reorder', $event), ['ids' => $reversed])
        ->assertRedirect();

    foreach ($reversed as $position => $id) {
        expect(EventImage::find($id)->sort_order)->toBe($position);
    }
});

it('reorder silently ignores ids that belong to a different event', function (): void {
    $admin = User::factory()->admin()->create();
    $event = Event::factory()->create();
    $otherEvent = Event::factory()->create();

    $myImage = EventImage::factory()->create(['event_id' => $event->id, 'sort_order' => 0]);
    $foreignImage = EventImage::factory()->create(['event_id' => $otherEvent->id, 'sort_order' => 0]);

    $this->actingAs($admin)
        ->put(route('admin.events.images.reorder', $event), ['ids' => [$foreignImage->id, $myImage->id]])
        ->assertRedirect();

    // myImage lands at position 1 (index 1 in the array); foreign is skipped entirely.
    expect(EventImage::find($myImage->id)->sort_order)->toBe(1);
    // Foreign image sort_order unchanged.
    expect(EventImage::find($foreignImage->id)->sort_order)->toBe(0);
});

// ---------------------------------------------------------------------------
// Delete
// ---------------------------------------------------------------------------

it('destroy removes the EventImage row and the file from disk', function (): void {
    $admin = User::factory()->admin()->create();
    $event = Event::factory()->create();

    $jpeg = base64_decode('/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAAgGBgcGBQgHBwcJCQgKDBQNDAsLDBkSEw8UHRofHh0aHBwgJC4nICIsIxwcKDcpLDAxNDQ0Hyc5PTgyPC4zNDL/2wBDAQkJCQwLDBgNDRgyIRwhMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjL/wAARCAABAAEDASIAAhEBAxEB/8QAFAABAAAAAAAAAAAAAAAAAAAACf/EABQQAQAAAAAAAAAAAAAAAAAAAAD/xAAUAQEAAAAAAAAAAAAAAAAAAAAA/8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAwDAQACEQMRAD8AJQAB/9k=');
    Storage::disk('public')->put("events/{$event->id}/del.jpg", $jpeg);
    $path = "events/{$event->id}/del.jpg";

    $image = EventImage::factory()->create(['event_id' => $event->id, 'path' => $path]);

    $this->actingAs($admin)
        ->delete(route('admin.events.images.destroy', [$event, $image]))
        ->assertRedirect();

    expect(EventImage::find($image->id))->toBeNull();
    Storage::disk('public')->assertMissing($path);
});

it('destroy returns 404 and does NOT delete when image belongs to a different event', function (): void {
    $admin = User::factory()->admin()->create();
    $eventA = Event::factory()->create();
    $eventB = Event::factory()->create();

    // Image that belongs to event B
    $jpeg = base64_decode('/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAAgGBgcGBQgHBwcJCQgKDBQNDAsLDBkSEw8UHRofHh0aHBwgJC4nICIsIxwcKDcpLDAxNDQ0Hyc5PTgyPC4zNDL/2wBDAQkJCQwLDBgNDRgyIRwhMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjL/wAARCAABAAEDASIAAhEBAxEB/8QAFAABAAAAAAAAAAAAAAAAAAAACf/EABQQAQAAAAAAAAAAAAAAAAAAAAD/xAAUAQEAAAAAAAAAAAAAAAAAAAAA/8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAwDAQACEQMRAD8AJQAB/9k=');
    Storage::disk('public')->put("events/{$eventB->id}/foreign.jpg", $jpeg);
    $foreignPath = "events/{$eventB->id}/foreign.jpg";
    $foreignImage = EventImage::factory()->create(['event_id' => $eventB->id, 'path' => $foreignPath]);

    // Attempt to delete eventB's image via eventA's URL — must be 404.
    $this->actingAs($admin)
        ->delete(route('admin.events.images.destroy', [$eventA, $foreignImage]))
        ->assertNotFound();

    // Row must still exist.
    expect(EventImage::find($foreignImage->id))->not->toBeNull();

    // File must still exist on disk.
    Storage::disk('public')->assertExists($foreignPath);
});

// ---------------------------------------------------------------------------
// Authorization
// ---------------------------------------------------------------------------

it('image store is forbidden for a non-admin user', function (): void {
    $user = User::factory()->create();
    $event = Event::factory()->create();

    $this->actingAs($user)
        ->post(route('admin.events.images.store', $event), ['image' => fakeJpeg()])
        ->assertForbidden();
});

it('image store redirects guests to login', function (): void {
    $event = Event::factory()->create();

    $this->post(route('admin.events.images.store', $event), ['image' => fakeJpeg()])
        ->assertRedirect(route('login'));
});

it('image reorder is forbidden for a non-admin user', function (): void {
    $user = User::factory()->create();
    $event = Event::factory()->create();

    $this->actingAs($user)
        ->put(route('admin.events.images.reorder', $event), ['ids' => []])
        ->assertForbidden();
});

it('image reorder redirects guests to login', function (): void {
    $event = Event::factory()->create();

    $this->put(route('admin.events.images.reorder', $event), ['ids' => []])
        ->assertRedirect(route('login'));
});

it('image destroy is forbidden for a non-admin user', function (): void {
    $user = User::factory()->create();
    $event = Event::factory()->create();
    $image = EventImage::factory()->create(['event_id' => $event->id]);

    $this->actingAs($user)
        ->delete(route('admin.events.images.destroy', [$event, $image]))
        ->assertForbidden();
});

it('image destroy redirects guests to login', function (): void {
    $event = Event::factory()->create();
    $image = EventImage::factory()->create(['event_id' => $event->id]);

    $this->delete(route('admin.events.images.destroy', [$event, $image]))
        ->assertRedirect(route('login'));
});
