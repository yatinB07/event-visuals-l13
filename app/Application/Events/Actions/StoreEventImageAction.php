<?php

declare(strict_types=1);

namespace App\Application\Events\Actions;

use App\Domain\Events\Contracts\EventImageRepositoryInterface;
use App\Domain\Events\Contracts\ImageStorage;
use App\Models\Event;
use App\Models\EventImage;
use Illuminate\Http\UploadedFile;
use Throwable;

final readonly class StoreEventImageAction
{
    public function __construct(
        private ImageStorage $storage,
        private EventImageRepositoryInterface $images,
    ) {}

    public function execute(Event $event, UploadedFile $file): EventImage
    {
        $path = $this->storage->store($file, "events/{$event->id}");

        try {
            $sortOrder = $this->images->nextSortOrder($event);

            return $this->images->create($event, $path, $sortOrder);
        } catch (Throwable $e) {
            // If the DB insert fails, remove the already-stored file to prevent orphans.
            $this->storage->delete($path);

            throw $e;
        }
    }
}
