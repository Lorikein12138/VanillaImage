<?php

namespace App\Services\Media;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Log;
use RuntimeException;

final readonly class PrivateImageStorage
{
    public function __construct(private Filesystem $files) {}

    public function save(string $path, string $bytes, string $label): void
    {
        $directory = dirname($path);
        $this->files->ensureDirectoryExists($directory, 0750, true);
        $temporary = tempnam($directory, '.image-');
        if ($temporary === false) {
            throw new RuntimeException("Failed to stage {$label}.");
        }

        try {
            // tempnam can fall back to the system temp directory, outside the target filesystem.
            if (dirname($temporary) !== realpath($directory)
                || $this->files->put($temporary, $bytes) !== strlen($bytes)
                || ! $this->files->move($temporary, $path)) {
                throw new RuntimeException("Failed to save {$label}.");
            }
        } finally {
            if (is_file($temporary) && ! $this->files->delete($temporary)) {
                Log::warning("Failed to remove staged {$label} file.");
            }
        }
    }

    public function reset(string $path, string $failureMessage): void
    {
        if (is_file($path) && ! $this->files->delete($path)) {
            clearstatcache(true, $path);
            if (is_file($path)) {
                throw new RuntimeException($failureMessage);
            }
        }
    }
}
