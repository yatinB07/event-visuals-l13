<?php

declare(strict_types=1);

namespace App\Domain\Events\ValueObjects;

/**
 * Pure, stateless helper that derives a single availability state string
 * from the raw booking figures.  No framework dependencies — safe to unit-test
 * without booting Laravel.
 *
 * Possible return values: 'sold_out' | 'filling_fast' | 'available'
 */
final class SeatAvailability
{
    /**
     * Derive the availability state.
     *
     * @param  string  $status  The event's raw status value (e.g. 'sold_out', 'published').
     * @param  int  $bookedCount  Number of confirmed attendees.
     * @param  int|null  $capacity  Total seat capacity, or null when unlimited/unknown.
     * @param  float  $threshold  Fraction (0–1) at which "filling fast" kicks in (default 0.8).
     * @return string 'sold_out' | 'filling_fast' | 'available'
     */
    public static function state(
        string $status,
        int $bookedCount,
        ?int $capacity,
        float $threshold = 0.8,
    ): string {
        // Explicit sold_out status always wins.
        if ($status === 'sold_out') {
            return 'sold_out';
        }

        // Treat zero or null capacity as unlimited — never sold-out by count.
        if ($capacity !== null && $capacity > 0) {
            if ($bookedCount >= $capacity) {
                return 'sold_out';
            }

            if (($bookedCount / $capacity) >= $threshold) {
                return 'filling_fast';
            }
        }

        return 'available';
    }
}
