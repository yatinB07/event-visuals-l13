<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Events\Queries\EventAnalyticsQuery;
use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

final class DashboardController extends Controller
{
    public function index(EventAnalyticsQuery $query): Response
    {
        $summary = $query->get();

        return Inertia::render('Admin/Dashboard', [
            'totalEvents' => $summary->totalEvents,
            'eventsByStatus' => $summary->eventsByStatus,
            'upcomingCount' => $summary->upcomingCount,
            'totalRegistrations' => $summary->totalRegistrations,
            'confirmedRegistrations' => $summary->confirmedRegistrations,
            'remindersSent' => $summary->remindersSent,
            'registrationsOverTime' => $summary->registrationsOverTime,
            'topEvents' => $summary->topEvents,
        ]);
    }
}
