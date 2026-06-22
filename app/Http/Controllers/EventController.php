<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\Events\Actions\ListEventsAction;
use App\Application\Events\DTOs\EventCardData;
use App\Application\Events\DTOs\EventDetailData;
use App\Application\Events\DTOs\EventListingFilter;
use App\Domain\Events\Contracts\EventRepositoryInterface;
use App\Domain\Events\Enums\EventStatus;
use App\Domain\Events\ValueObjects\SeatAvailability;
use App\Http\Resources\EventCardResource;
use App\Http\Resources\EventDetailResource;
use App\Http\Resources\EventMapMarkerResource;
use App\Infrastructure\Events\Services\PayloadEventPresenter;
use App\Models\EventImage;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Events/Index', [
            'locations' => array_column(config('event_locations'), 'name'),
            'types' => config('events.types'),
            'map' => [
                'tile_url' => config('events.map.tile_url'),
                'attribution' => config('events.map.attribution'),
                'max_markers' => config('events.map_max_markers'),
            ],
        ]);
    }

    public function visualData(Request $request, ListEventsAction $action): JsonResponse
    {
        $filter = $this->filterFromRequest($request);
        $paginator = $action->execute($filter);

        return response()->json([
            'data' => EventCardResource::collection($paginator->items()),
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'total' => $paginator->total(),
        ]);
    }

    public function mapData(Request $request, EventRepositoryInterface $events): JsonResponse
    {
        $filter = $this->filterFromRequest($request, includeMapBounds: true);

        $limit = (int) config('events.map_max_markers', 500);
        $markers = $events->getMapMarkers($filter, $limit);

        return response()->json([
            'data' => EventMapMarkerResource::collection($markers),
            'count' => count($markers),
            'capped_at' => $limit,
        ]);
    }

    /**
     * Return a single EventCardResource for the given public event.
     * Used by the map popup "Details" button to open the slide-over without
     * loading the full Inertia detail page.
     * Returns 404 for non-public events (draft / cancelled).
     */
    public function card(string $id, EventRepositoryInterface $events, PayloadEventPresenter $presenter): JsonResponse
    {
        $event = $events->findPublicOrFail($id);

        $attendeesCount = (int) ($event->attendees_count ?? 0);
        $capacity = $presenter->capacity($event);

        $data = new EventCardData(
            id: $event->id,
            title: $presenter->title($event),
            description: $presenter->description($event),
            status: $event->status,
            type: $event->type,
            locationLabel: $event->location_label ?? 'Unknown',
            timezone: $event->timezone ?? 'UTC',
            latitude: (float) ($event->latitude ?? 0.0),
            longitude: (float) ($event->longitude ?? 0.0),
            startsAt: (int) $event->created_time,
            endsAt: $presenter->endsAt($event),
            venueName: $presenter->venueName($event),
            capacity: $capacity,
            minPrice: $presenter->minPrice($event),
            currency: $presenter->currency($event),
            imageUrls: $event->images->map(fn (EventImage $img): string => asset('storage/'.$img->path))->values()->all(),
            tags: $presenter->tags($event),
            attendeesCount: $attendeesCount,
        );

        return response()->json((new EventCardResource($data))->resolve());
    }

    public function show(string $id, EventRepositoryInterface $events, PayloadEventPresenter $presenter): Response
    {
        $event = $events->findPublicOrFail($id);

        $attendeesCount = (int) ($event->attendees_count ?? 0);
        $capacity = $presenter->capacity($event);

        $detail = new EventDetailData(
            id: $event->id,
            title: $presenter->title($event),
            description: $presenter->description($event),
            type: $event->type,
            status: $event->status,
            locationLabel: $event->location_label ?? 'Unknown',
            timezone: $event->timezone ?? 'UTC',
            latitude: (float) ($event->latitude ?? 0.0),
            longitude: (float) ($event->longitude ?? 0.0),
            startsAt: (int) $event->created_time,
            endsAt: $presenter->endsAt($event),
            venueName: $presenter->venueName($event),
            capacity: $capacity,
            minPrice: $presenter->minPrice($event),
            currency: $presenter->currency($event),
            tags: $presenter->tags($event),
            imageUrls: $event->images->map(fn (EventImage $img): string => asset('storage/'.$img->path))->values()->all(),
            attendeesCount: $attendeesCount,
            availability: SeatAvailability::state(
                $event->status,
                $attendeesCount,
                $capacity,
                (float) config('events.filling_fast_threshold', 0.8),
            ),
        );

        return Inertia::render('Events/Show', [
            'event' => (new EventDetailResource($detail))->resolve(),
        ]);
    }

    /**
     * Build an EventListingFilter from the current request.
     * Shared by visualData() and mapData() to avoid duplication.
     */
    private function filterFromRequest(Request $request, bool $includeMapBounds = false): EventListingFilter
    {
        return new EventListingFilter(
            status: $request->filled('status') ? EventStatus::tryFrom($request->string('status')->toString()) : null,
            from: $request->filled('from') ? CarbonImmutable::parse($request->string('from')->toString())->startOfDay() : null,
            to: $request->filled('to') ? CarbonImmutable::parse($request->string('to')->toString())->endOfDay() : null,
            location: $request->filled('location') ? $request->string('location')->toString() : null,
            type: $request->filled('type') ? $request->string('type')->toString() : null,
            search: $request->filled('search') ? $request->string('search')->toString() : null,
            page: (int) $request->input('page', 1),
            minLat: $includeMapBounds && $request->filled('minLat') ? (float) $request->input('minLat') : null,
            maxLat: $includeMapBounds && $request->filled('maxLat') ? (float) $request->input('maxLat') : null,
            minLng: $includeMapBounds && $request->filled('minLng') ? (float) $request->input('minLng') : null,
            maxLng: $includeMapBounds && $request->filled('maxLng') ? (float) $request->input('maxLng') : null,
        );
    }
}
