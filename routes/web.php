<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\EventAttendeeController;
use App\Http\Controllers\EventCalendarController;
use App\Http\Controllers\EventController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
    Route::resource('events', Admin\EventController::class)->except(['show']);

    Route::post('events/{event}/images', [Admin\EventImageController::class, 'store'])->name('events.images.store');
    Route::put('events/{event}/images/reorder', [Admin\EventImageController::class, 'reorder'])->name('events.images.reorder');
    Route::delete('events/{event}/images/{image}', [Admin\EventImageController::class, 'destroy'])->name('events.images.destroy');

    Route::get('events/{event}/attendees', [Admin\EventAttendeeController::class, 'index'])->name('events.attendees.index');
    Route::get('events/{event}/attendees/export', [Admin\EventAttendeeController::class, 'export'])->name('events.attendees.export');
});

Route::inertia('/', 'Home')->name('home');

Route::get('events', [EventController::class, 'index'])->name('events.index');
Route::get('events/visual-data', [EventController::class, 'visualData'])->name('events.visual-data');
Route::get('events/map-data', [EventController::class, 'mapData'])->name('events.map-data');
// {event} is intentionally bound as a plain string and re-fetched via findPublicOrFail,
// so only published/sold_out events are publicly accessible (draft/cancelled return 404).
Route::get('events/{event}', [EventController::class, 'show'])->name('events.show');
// Single-event card endpoint — used by the map popup Details button.
// Returns EventCardResource JSON; 404 for non-public events.
Route::get('events/{event}/card', [EventController::class, 'card'])->name('events.card');
// Same public-status scoping as events.show — {event} is a plain string parameter.
Route::get('events/{event}/calendar', EventCalendarController::class)->name('events.calendar');
Route::post('events/{event}/attendees', [EventAttendeeController::class, 'store'])->name('events.attendees.store');

Route::inertia('about', 'About')->name('about');
Route::inertia('contact', 'Contact')->name('contact');
Route::inertia('faq', 'Faq')->name('faq');

Route::inertia('dashboard', 'Dashboard')->name('dashboard');

require __DIR__.'/settings.php';
