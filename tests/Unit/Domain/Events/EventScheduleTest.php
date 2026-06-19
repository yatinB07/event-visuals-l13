<?php

use App\Domain\Events\ValueObjects\EventSchedule;
use Carbon\CarbonImmutable;

describe('EventSchedule', function () {
    it('constructs with a CarbonImmutable start time', function () {
        $startsAt = CarbonImmutable::parse('2025-07-15 18:00:00', 'America/New_York');
        $schedule = new EventSchedule($startsAt);

        expect($schedule->startsAt)->toBe($startsAt);
    });

    it('returns UTC ISO8601 string', function () {
        $startsAt = CarbonImmutable::parse('2025-07-15 18:00:00', 'America/New_York');
        $schedule = new EventSchedule($startsAt);

        $iso = $schedule->toUtcIso8601();

        expect($iso)->toBe('2025-07-15T22:00:00+00:00');
    });

    it('reports future events correctly', function () {
        $schedule = new EventSchedule(CarbonImmutable::now()->addDays(5));
        expect($schedule->isFuture())->toBeTrue()
            ->and($schedule->isPast())->toBeFalse();
    });

    it('reports past events correctly', function () {
        $schedule = new EventSchedule(CarbonImmutable::now()->subDays(5));
        expect($schedule->isPast())->toBeTrue()
            ->and($schedule->isFuture())->toBeFalse();
    });
});
