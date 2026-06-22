<?php

declare(strict_types=1);

namespace App\Application\Events\Actions;

use App\Domain\Events\Contracts\EventImageRepositoryInterface;
use App\Domain\Events\Contracts\ImageStorage;
use App\Models\EventImage;

final readonly class DeleteEventImageAction
{
    public function __construct(
        private ImageStorage $storage,
        private EventImageRepositoryInterface $images,
    ) {}

    public function execute(EventImage $image): void
    {
        $this->storage->delete($image->path);
        $this->images->delete($image);
    }
}
