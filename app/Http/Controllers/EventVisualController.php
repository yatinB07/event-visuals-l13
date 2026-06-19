<?php

namespace App\Http\Controllers;

use App\Domain\Events\Enums\EventStatus;
use Inertia\Inertia;
use Inertia\Response;

class EventVisualController extends Controller
{
    public function one(): Response
    {
        return Inertia::render('Events/VisualOne', [
            'statuses' => array_column(EventStatus::cases(), 'value'),
            'locations' => array_column(config('event_locations'), 'name'),
        ]);
    }

    public function two(): Response
    {
        return Inertia::render('Events/VisualTwo', [
            'statuses' => array_column(EventStatus::cases(), 'value'),
            'locations' => array_column(config('event_locations'), 'name'),
        ]);
    }
}
