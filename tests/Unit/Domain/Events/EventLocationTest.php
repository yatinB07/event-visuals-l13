<?php

use App\Domain\Events\ValueObjects\EventLocation;
use App\Domain\Events\ValueObjects\GeoCoordinate;

describe('EventLocation', function () {
    it('constructs with label, timezone and coordinate', function () {
        $coordinate = new GeoCoordinate(51.5074, -0.1278);
        $location = new EventLocation('London', 'Europe/London', $coordinate);

        expect($location->label)->toBe('London')
            ->and($location->timezone)->toBe('Europe/London')
            ->and($location->coordinate)->toBe($coordinate);
    });

    it('holds coordinate reference correctly', function () {
        $coordinate = new GeoCoordinate(48.8566, 2.3522);
        $location = new EventLocation('Paris', 'Europe/Paris', $coordinate);

        expect($location->coordinate->latitude)->toBe(48.8566)
            ->and($location->coordinate->longitude)->toBe(2.3522);
    });
});
