<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\Events\Actions\RegisterEventAttendeeAction;
use App\Domain\Events\Contracts\EventRepositoryInterface;
use App\Domain\Events\Exceptions\DuplicateAttendeeException;
use App\Http\Requests\StoreEventAttendeeRequest;
use Illuminate\Http\RedirectResponse;

class EventAttendeeController extends Controller
{
    public function store(
        string $eventId,
        StoreEventAttendeeRequest $request,
        EventRepositoryInterface $events,
        RegisterEventAttendeeAction $action,
    ): RedirectResponse {
        // Use findPublicOrFail so registering against a draft/cancelled event returns 404,
        // consistent with the show and calendar endpoints.
        $event = $events->findPublicOrFail($eventId);

        try {
            $action->execute($event, $request->toDto());
        } catch (DuplicateAttendeeException) {
            return back()->withErrors([
                'email' => 'This email is already registered for this event.',
            ]);
        }

        return back()->with('success', 'You are registered! Check your email for confirmation.');
    }
}
