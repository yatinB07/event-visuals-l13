<?php

use App\Domain\Events\Enums\EventStatus;

describe('EventStatus', function () {
    it('creates from valid string values', function (string $value, EventStatus $expected) {
        expect(EventStatus::from($value))->toBe($expected);
    })->with([
        ['draft', EventStatus::Draft],
        ['published', EventStatus::Published],
        ['cancelled', EventStatus::Cancelled],
        ['sold_out', EventStatus::SoldOut],
    ]);

    it('returns null for invalid value via tryFrom', function () {
        expect(EventStatus::tryFrom('unknown'))->toBeNull();
    });

    it('has correct backing values', function () {
        expect(EventStatus::Draft->value)->toBe('draft')
            ->and(EventStatus::Published->value)->toBe('published')
            ->and(EventStatus::Cancelled->value)->toBe('cancelled')
            ->and(EventStatus::SoldOut->value)->toBe('sold_out');
    });
});
