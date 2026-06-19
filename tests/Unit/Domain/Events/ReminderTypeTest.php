<?php

use App\Domain\Events\Enums\ReminderType;

describe('ReminderType', function () {
    it('three days is 72 hours ahead', function () {
        expect(ReminderType::ThreeDays->hoursAhead())->toBe(72);
    });

    it('twenty four hours is 24 hours ahead', function () {
        expect(ReminderType::TwentyFourHours->hoursAhead())->toBe(24);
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
