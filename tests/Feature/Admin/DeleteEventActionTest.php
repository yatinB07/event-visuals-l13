<?php

declare(strict_types=1);

use App\Application\Events\Actions\DeleteEventAction;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('delete action removes the event from the database', function () {
    $event = Event::factory()->create();

    $action = app(DeleteEventAction::class);
    $action->execute($event);

    expect(Event::count())->toBe(0);
});

it('destroy endpoint deletes the event and redirects to index', function () {
    $admin = User::factory()->admin()->create();
    $event = Event::factory()->create();

    $this->actingAs($admin)
        ->delete(route('admin.events.destroy', $event))
        ->assertRedirect(route('admin.events.index'));

    expect(Event::count())->toBe(0);
});
