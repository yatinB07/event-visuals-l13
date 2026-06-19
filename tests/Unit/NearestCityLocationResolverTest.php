<?php

use App\Infrastructure\Events\Services\NearestCityLocationResolver;

$testAnchors = [
    ['name' => 'London', 'timezone' => 'Europe/London', 'lat' => 51.5074, 'lng' => -0.1278],
    ['name' => 'New York', 'timezone' => 'America/New_York', 'lat' => 40.7128, 'lng' => -74.0060],
    ['name' => 'Tokyo', 'timezone' => 'Asia/Tokyo', 'lat' => 35.6762, 'lng' => 139.6503],
    ['name' => 'Paris', 'timezone' => 'Europe/Paris', 'lat' => 48.8566, 'lng' => 2.3522],
];

describe('NearestCityLocationResolver', function () use ($testAnchors) {
    it('resolves London coordinates to London', function () use ($testAnchors) {
        $resolver = new NearestCityLocationResolver($testAnchors);
        $location = $resolver->resolve(51.5074, -0.1278);

        expect($location->label)->toBe('London')
            ->and($location->timezone)->toBe('Europe/London');
    });

    it('resolves New York coordinates to New York', function () use ($testAnchors) {
        $resolver = new NearestCityLocationResolver($testAnchors);
        $location = $resolver->resolve(40.7128, -74.0060);

        expect($location->label)->toBe('New York')
            ->and($location->timezone)->toBe('America/New_York');
    });

    it('resolves Tokyo coordinates to Tokyo', function () use ($testAnchors) {
        $resolver = new NearestCityLocationResolver($testAnchors);
        $location = $resolver->resolve(35.6762, 139.6503);

        expect($location->label)->toBe('Tokyo')
            ->and($location->timezone)->toBe('Asia/Tokyo');
    });

    it('preserves the original coordinate', function () use ($testAnchors) {
        $resolver = new NearestCityLocationResolver($testAnchors);
        $location = $resolver->resolve(48.8566, 2.3522);

        expect($location->coordinate->latitude)->toBe(48.8566)
            ->and($location->coordinate->longitude)->toBe(2.3522);
    });
});
