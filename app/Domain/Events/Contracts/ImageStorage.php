<?php

declare(strict_types=1);

namespace App\Domain\Events\Contracts;

use Illuminate\Http\UploadedFile;

interface ImageStorage
{
    /**
     * Store the uploaded file under the given directory and return the stored relative path.
     */
    public function store(UploadedFile $file, string $directory): string;

    /**
     * Delete the file at the given relative path.
     */
    public function delete(string $path): void;
}
