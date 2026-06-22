<?php

use App\Domain\Events\Enums\ReminderType;
use Tests\TestCase;

// These tests require a booted Laravel app so that config() resolves
// correctly via the container — they therefore extend TestCase.
uses(TestCase::class);

describe('ReminderType', function () {
    it('three days returns the configured hours (default 72)', function () {
        config(['events.reminders.three_day_hours' => 72]);

        expect(ReminderType::ThreeDays->hoursAhead())->toBe(72);
    });

    it('twenty four hours returns the configured hours (default 24)', function () {
        config(['events.reminders.day_hours' => 24]);

        expect(ReminderType::TwentyFourHours->hoursAhead())->toBe(24);
    });

    it('three_day_hours is env/config-driven', function () {
        config(['events.reminders.three_day_hours' => 48]);

        expect(ReminderType::ThreeDays->hoursAhead())->toBe(48);
    });

    it('day_hours is env/config-driven', function () {
        config(['events.reminders.day_hours' => 12]);

        expect(ReminderType::TwentyFourHours->hoursAhead())->toBe(12);
    });

    it('returns correct mail labels', function (ReminderType $type, string $label) {
        expect($type->labelForMail())->toBe($label);
    })->with([
        [ReminderType::ThreeDays, '3 days'],
        [ReminderType::TwentyFourHours, '24 hours'],
    ]);

    it('creates from valid string values', function (string $value, ReminderType $expected) {
        expect(ReminderType::from($value))->toBe($expected);
    })->with([
        ['three_days', ReminderType::ThreeDays],
        ['twenty_four_hours', ReminderType::TwentyFourHours],
    ]);
});
