<?php

use App\Infrastructure\Events\Services\PayloadEventPresenter;
use App\Models\Event;

describe('PayloadEventPresenter', function () {
    function makeEvent(array $payload): Event
    {
        $event = new Event;
        $event->forceFill(['payload' => $payload]);

        return $event;
    }

    it('extracts title from payload name', function () {
        $presenter = new PayloadEventPresenter;
        $event = makeEvent(['name' => 'Tech Summit 2024']);

        expect($presenter->title($event))->toBe('Tech Summit 2024');
    });

    it('falls back to Untitled Event when name missing', function () {
        $presenter = new PayloadEventPresenter;
        $event = makeEvent([]);

        expect($presenter->title($event))->toBe('Untitled Event');
    });

    it('extracts description', function () {
        $presenter = new PayloadEventPresenter;
        $event = makeEvent(['description' => 'Great event for all.']);

        expect($presenter->description($event))->toBe('Great event for all.');
    });

    it('returns empty string when description missing', function () {
        $presenter = new PayloadEventPresenter;
        $event = makeEvent([]);

        expect($presenter->description($event))->toBe('');
    });

    it('extracts venue name', function () {
        $presenter = new PayloadEventPresenter;
        $event = makeEvent(['venue' => ['name' => 'City Hall', 'capacity' => 500]]);

        expect($presenter->venueName($event))->toBe('City Hall');
    });

    it('extracts min price as float', function () {
        $presenter = new PayloadEventPresenter;
        $event = makeEvent(['pricing' => ['currency' => 'USD', 'min_price' => '25.50']]);

        expect($presenter->minPrice($event))->toBe(25.50);
    });

    it('returns null when price missing', function () {
        $presenter = new PayloadEventPresenter;
        $event = makeEvent([]);

        expect($presenter->minPrice($event))->toBeNull();
    });

    it('extracts tags array', function () {
        $presenter = new PayloadEventPresenter;
        $event = makeEvent(['tags' => ['live', 'featured']]);

        expect($presenter->tags($event))->toBe(['live', 'featured']);
    });
});
