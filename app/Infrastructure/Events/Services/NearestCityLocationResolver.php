<?php

declare(strict_types=1);

namespace App\Infrastructure\Events\Services;

use App\Domain\Events\ValueObjects\EventLocation;
use App\Domain\Events\ValueObjects\GeoCoordinate;

final readonly class NearestCityLocationResolver
{
    /** @var array<int, array{name: string, timezone: string, lat: float, lng: float}> */
    private array $anchors;

    /** @param array<int, array{name: string, timezone: string, lat: float, lng: float}>|null $anchors */
    public function __construct(?array $anchors = null)
    {
        $this->anchors = $anchors ?? config('event_locations');
    }

    public function resolve(float $latitude, float $longitude): EventLocation
    {
        $coordinate = new GeoCoordinate($latitude, $longitude);
        $nearest = $this->findNearest($coordinate);

        return new EventLocation(
            label: $nearest['name'],
            timezone: $nearest['timezone'],
            coordinate: $coordinate,
        );
    }

    /** @return array{name: string, timezone: string, lat: float, lng: float} */
    private function findNearest(GeoCoordinate $coordinate): array
    {
        $best = null;
        $bestDistance = PHP_FLOAT_MAX;

        foreach ($this->anchors as $anchor) {
            $anchorCoord = new GeoCoordinate($anchor['lat'], $anchor['lng']);
            $distance = $coordinate->distanceTo($anchorCoord);

            if ($distance < $bestDistance) {
                $bestDistance = $distance;
                $best = $anchor;
            }
        }

        return $best ?? $this->anchors[0];
    }
}
