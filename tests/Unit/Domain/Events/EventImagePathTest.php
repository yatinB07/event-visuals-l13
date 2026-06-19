<?php

use App\Domain\Events\ValueObjects\EventImagePath;

describe('EventImagePath', function () {
    it('constructs with valid path and sort order', function () {
        $image = new EventImagePath('events/placeholders/1.jpg', 0);

        expect($image->path)->toBe('events/placeholders/1.jpg')
            ->and($image->sortOrder)->toBe(0);
    });

    it('throws on empty path', function () {
        new EventImagePath('', 0);
    })->throws(InvalidArgumentException::class, 'Image path cannot be empty.');

    it('throws on blank whitespace path', function () {
        new EventImagePath('   ', 0);
    })->throws(InvalidArgumentException::class, 'Image path cannot be empty.');

    it('throws on negative sort order', function () {
        new EventImagePath('events/image.jpg', -1);
    })->throws(InvalidArgumentException::class, 'Sort order must be non-negative.');

    it('generates the storage path', function () {
        $image = new EventImagePath('events/placeholders/1.jpg', 0);
        expect($image->storagePath())->toBe('storage/events/placeholders/1.jpg');
    });
});
