<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Events\Actions\CreateEventAction;
use App\Application\Events\Actions\DeleteEventAction;
use App\Application\Events\Actions\UpdateEventAction;
use App\Domain\Events\Contracts\EventRepositoryInterface;
use App\Domain\Events\Enums\EventStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreEventRequest;
use App\Http\Requests\Admin\UpdateEventRequest;
use App\Models\Event;
use App\Models\EventImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class EventController extends Controller
{
    public function index(Request $request, EventRepositoryInterface $events): Response
    {
        $status = $request->filled('status')
            ? EventStatus::tryFrom($request->string('status')->toString())
            : null;

        $search = $request->filled('search')
            ? $request->string('search')->toString()
            : null;

        $paginator = $events->paginateForAdmin(
            status: $status,
            search: $search,
            perPage: (int) config('events.pagination_size', 50),
        );

        return Inertia::render('Admin/Events/Index', [
            'events' => $paginator,
            'filters' => [
                'status' => $request->input('status'),
                'search' => $request->input('search'),
            ],
            'statuses' => array_column(EventStatus::cases(), 'value'),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Event::class);

        return Inertia::render('Admin/Events/Create', [
            'statuses' => array_column(EventStatus::cases(), 'value'),
            'types' => config('events.types'),
        ]);
    }

    public function store(StoreEventRequest $request, CreateEventAction $action): RedirectResponse
    {
        $this->authorize('create', Event::class);

        $action->execute($request->toDto($request->user()?->id));

        return redirect()->route('admin.events.index')
            ->with('flash', ['message' => 'Event created successfully.']);
    }

    public function edit(Event $event): Response
    {
        $this->authorize('update', $event);

        $event->loadMissing('images');

        return Inertia::render('Admin/Events/Edit', [
            'event' => [
                'id' => $event->id,
                'type' => $event->type,
                'status' => $event->status,
                'latitude' => $event->latitude,
                'longitude' => $event->longitude,
                'location_label' => $event->location_label,
                'timezone' => $event->timezone,
                'created_time' => $event->created_time,
                'payload' => $event->payload,
                'images' => $event->images->map(fn (EventImage $img) => [
                    'id' => $img->id,
                    'path' => $img->path,
                    'sort_order' => $img->sort_order,
                ])->values()->all(),
            ],
            'statuses' => array_column(EventStatus::cases(), 'value'),
            'types' => config('events.types'),
        ]);
    }

    public function update(UpdateEventRequest $request, Event $event, UpdateEventAction $action): RedirectResponse
    {
        $this->authorize('update', $event);

        $action->execute($event, $request->toDto());

        return redirect()->route('admin.events.index')
            ->with('flash', ['message' => 'Event updated successfully.']);
    }

    public function destroy(Event $event, DeleteEventAction $action): RedirectResponse
    {
        $this->authorize('delete', $event);

        $action->execute($event);

        return redirect()->route('admin.events.index')
            ->with('flash', ['message' => 'Event deleted successfully.']);
    }
}
