<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Events\Contracts\EventAttendeeRepositoryInterface;
use App\Http\Controllers\Controller;
use App\Infrastructure\Events\Export\AttendeeCsvExporter;
use App\Models\Event;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class EventAttendeeController extends Controller
{
    public function index(Event $event, EventAttendeeRepositoryInterface $attendees): Response
    {
        $paginator = $attendees->paginateForEvent(
            event: $event,
            perPage: (int) config('events.pagination_size', 50),
        );

        return Inertia::render('Admin/Events/Attendees', [
            'event' => $event,
            'attendees' => $paginator,
        ]);
    }

    public function export(
        Event $event,
        EventAttendeeRepositoryInterface $attendees,
        AttendeeCsvExporter $exporter,
    ): StreamedResponse {
        $lazy = $attendees->lazyForEvent($event);

        $filename = 'attendees-'.$event->id.'-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(
            callback: static function () use ($lazy, $exporter): void {
                $exporter->stream($lazy);
            },
            name: $filename,
            headers: ['Content-Type' => 'text/csv; charset=UTF-8'],
        );
    }
}
