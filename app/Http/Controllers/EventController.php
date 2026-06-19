<?php

namespace App\Http\Controllers;

use App\Application\Events\Actions\ListEventsAction;
use App\Application\Events\DTOs\EventListingFilter;
use App\Domain\Events\Contracts\EventRepositoryInterface;
use App\Domain\Events\Enums\EventStatus;
use App\Http\Resources\EventCardResource;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Events/Index', [
            'filters' => [
                'status' => $request->status,
                'from' => $request->input('from', '2023-01-01'),
                'to' => $request->input('to'),
                'location' => $request->input('location'),
            ],
            'statuses' => array_column(EventStatus::cases(), 'value'),
            'locations' => array_column(config('event_locations'), 'name'),
        ]);
    }

    public function data(Request $request, ListEventsAction $action): JsonResponse
    {
        $start = microtime(true);

        $filter = new EventListingFilter(
            status: $request->filled('status') ? EventStatus::tryFrom($request->string('status')->toString()) : null,
            from: $request->filled('from') ? CarbonImmutable::parse($request->string('from')->toString())->startOfDay() : null,
            to: $request->filled('to') ? CarbonImmutable::parse($request->string('to')->toString())->endOfDay() : null,
            location: $request->filled('location') ? $request->string('location')->toString() : null,
            page: (int) $request->input('page', 1),
        );

        $paginator = $action->execute($filter);

        $stats = [
            'ms' => (int) round((microtime(true) - $start) * 1000),
            'bytes' => strlen((string) json_encode($paginator->items())),
        ];

        return response()->json([
            'data' => EventCardResource::collection($paginator->items()),
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'total' => $paginator->total(),
            'stats' => $stats,
        ]);
    }

    public function visualData(Request $request, ListEventsAction $action): JsonResponse
    {
        $filter = new EventListingFilter(
            status: $request->filled('status') ? EventStatus::tryFrom($request->string('status')->toString()) : null,
            from: $request->filled('from') ? CarbonImmutable::parse($request->string('from')->toString())->startOfDay() : null,
            to: $request->filled('to') ? CarbonImmutable::parse($request->string('to')->toString())->endOfDay() : null,
            location: $request->filled('location') ? $request->string('location')->toString() : null,
            page: (int) $request->input('page', 1),
        );

        $paginator = $action->execute($filter);

        return response()->json([
            'data' => EventCardResource::collection($paginator->items()),
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'total' => $paginator->total(),
        ]);
    }

    public function show(string $id, EventRepositoryInterface $events): Response
    {
        $event = $events->findOrFail($id);

        return Inertia::render('Events/Show', [
            'event' => $event,
        ]);
    }
}
