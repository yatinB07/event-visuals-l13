<?php

declare(strict_types=1);

use App\Domain\Events\ValueObjects\SeatAvailability;

// --- sold_out by status ---

it('returns sold_out when status is sold_out regardless of capacity', function () {
    expect(SeatAvailability::state('sold_out', 0, 1000, 0.8))->toBe('sold_out');
    expect(SeatAvailability::state('sold_out', 0, null, 0.8))->toBe('sold_out');
    expect(SeatAvailability::state('sold_out', 50, 1000, 0.8))->toBe('sold_out');
});

// --- sold_out by count ---

it('returns sold_out when booked count equals capacity', function () {
    expect(SeatAvailability::state('published', 100, 100, 0.8))->toBe('sold_out');
});

it('returns sold_out when booked count exceeds capacity', function () {
    expect(SeatAvailability::state('published', 101, 100, 0.8))->toBe('sold_out');
});

// --- filling_fast ---

it('returns filling_fast when booked/capacity equals the threshold', function () {
    // 80 / 100 = 0.80 — exactly at threshold
    expect(SeatAvailability::state('published', 80, 100, 0.8))->toBe('filling_fast');
});

it('returns filling_fast when booked/capacity is above the threshold', function () {
    // 85 / 100 = 0.85 — above threshold, below full
    expect(SeatAvailability::state('published', 85, 100, 0.8))->toBe('filling_fast');
});

it('returns filling_fast when booked/capacity is just below the threshold boundary', function () {
    // 79 / 100 = 0.79 — just below threshold
    expect(SeatAvailability::state('published', 79, 100, 0.8))->toBe('available');
});

// --- available ---

it('returns available when booked count is well below threshold', function () {
    expect(SeatAvailability::state('published', 10, 100, 0.8))->toBe('available');
});

it('returns available when capacity is null', function () {
    expect(SeatAvailability::state('published', 999, null, 0.8))->toBe('available');
});

it('returns available when capacity is zero', function () {
    // Zero capacity means unlimited — never sold out by count
    expect(SeatAvailability::state('published', 999, 0, 0.8))->toBe('available');
});

it('returns available when no attendees and no capacity', function () {
    expect(SeatAvailability::state('published', 0, null, 0.8))->toBe('available');
});

// --- custom threshold ---

it('respects a custom threshold', function () {
    // threshold = 0.5: 50/100 = 0.5 → filling_fast
    expect(SeatAvailability::state('published', 50, 100, 0.5))->toBe('filling_fast');
    // 49/100 = 0.49 → available
    expect(SeatAvailability::state('published', 49, 100, 0.5))->toBe('available');
});
