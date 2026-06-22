<?php

declare(strict_types=1);

namespace App\Infrastructure\Events\Storage;

use App\Domain\Events\Contracts\ImageStorage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

final readonly class PublicDiskImageStorage implements ImageStorage
{
    private function disk(): Filesystem
    {
        /** @var Filesystem */
        return Storage::disk((string) config('events.image_disk', 'public'));
    }

    public function store(UploadedFile $file, string $directory): string
    {
        $path = $file->store($directory, (string) config('events.image_disk', 'public'));

        if ($path === false) {
            throw new \RuntimeException("Failed to store uploaded file in directory [{$directory}].");
        }

        return $path;
    }

    public function delete(string $path): void
    {
        $this->disk()->delete($path);
    }
}
