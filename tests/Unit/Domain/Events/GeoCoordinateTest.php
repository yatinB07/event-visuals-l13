<?php

use App\Domain\Events\ValueObjects\GeoCoordinate;

describe('GeoCoordinate', function () {
    it('constructs with valid coordinates', function () {
        $coord = new GeoCoordinate(51.5074, -0.1278);

        expect($coord->latitude)->toBe(51.5074)
            ->and($coord->longitude)->toBe(-0.1278);
    });

    it('accepts boundary latitude values', function (float $lat) {
        $coord = new GeoCoordinate($lat, 0.0);
        expect($coord->latitude)->toBe($lat);
    })->with([-90.0, 90.0, 0.0]);

    it('accepts boundary longitude values', function (float $lng) {
        $coord = new GeoCoordinate(0.0, $lng);
        expect($coord->longitude)->toBe($lng);
    })->with([-180.0, 180.0, 0.0]);

    it('throws on latitude below -90', function () {
        new GeoCoordinate(-90.1, 0.0);
    })->throws(InvalidArgumentException::class, 'Latitude must be between -90 and 90.');

    it('throws on latitude above 90', function () {
        new GeoCoordinate(90.1, 0.0);
    })->throws(InvalidArgumentException::class, 'Latitude must be between -90 and 90.');

    it('throws on longitude below -180', function () {
        new GeoCoordinate(0.0, -180.1);
    })->throws(InvalidArgumentException::class, 'Longitude must be between -180 and 180.');

    it('throws on longitude above 180', function () {
        new GeoCoordinate(0.0, 180.1);
    })->throws(InvalidArgumentException::class, 'Longitude must be between -180 and 180.');

    it('calculates distance between two coordinates', function () {
        $london = new GeoCoordinate(51.5074, -0.1278);
        $paris = new GeoCoordinate(48.8566, 2.3522);

        $distance = $london->distanceTo($paris);

        expect($distance)->toBeGreaterThan(340.0)->toBeLessThan(345.0);
    });

    it('returns zero distance for identical coordinates', function () {
        $coord = new GeoCoordinate(40.7128, -74.0060);
        expect($coord->distanceTo($coord))->toBe(0.0);
    });
});
