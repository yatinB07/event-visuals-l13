<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Events\Contracts\EventRepositoryInterface;
use App\Infrastructure\Events\Calendar\IcsCalendarWriter;
use Illuminate\Http\Response;

final class EventCalendarController extends Controller
{
    /**
     * Download the .ics calendar file for a single public event.
     *
     * Draft and cancelled events 404 via findPublicOrFail — identical to the
     * detail-page scoping so visibility is always consistent.
     */
    public function __invoke(string $id, EventRepositoryInterface $events, IcsCalendarWriter $writer): Response
    {
        $event = $events->findPublicOrFail($id);

        $ics = $writer->write($event);

        $filename = ($event->id).'.ics';

        return response($ics, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
