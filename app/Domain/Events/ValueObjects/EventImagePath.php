<?php

namespace App\Domain\Events\ValueObjects;

use InvalidArgumentException;

final readonly class EventImagePath
{
    public function __construct(
        public string $path,
        public int $sortOrder,
    ) {
        if (trim($path) === '') {
            throw new InvalidArgumentException('Image path cannot be empty.');
        }

        if ($sortOrder < 0) {
            throw new InvalidArgumentException('Sort order must be non-negative.');
        }
    }

    public function storagePath(): string
    {
        return 'storage/'.$this->path;
    }

    public function publicUrl(): string
    {
        return asset($this->storagePath());
    }
}
