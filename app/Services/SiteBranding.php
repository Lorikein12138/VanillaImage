<?php

namespace App\Services;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Log;
use ImagickException;
use RuntimeException;

final readonly class SiteBranding
{
    public function __construct(private Filesystem $files) {}

    public function url(string $kind): string
    {
        $path = $this->path($kind);
        $hash = is_file($path) ? @hash_file('sha256', $path) : false;

        return $hash ? route('site-branding.show', ['kind' => $kind, 'v' => $hash]) : asset('favicon.ico');
    }

    public function read(string $kind): ?string
    {
        $path = $this->path($kind);
        $bytes = is_file($path) ? @file_get_contents($path, length: 512 * 1024 + 1) : false;

        return $bytes !== false ? $bytes : null;
    }

    public function contentType(string $bytes, string $kind): ?string
    {
        if (strlen($bytes) > 512 * 1024) {
            return null;
        }

        $image = @getimagesizefromstring($bytes);
        if (! $image || min($image[0], $image[1]) < 1 || max($image[0], $image[1]) > 2048) {
            return null;
        }

        return match ($image[2]) {
            IMAGETYPE_PNG => 'image/png',
            IMAGETYPE_JPEG => 'image/jpeg',
            IMAGETYPE_WEBP => 'image/webp',
            IMAGETYPE_ICO => $kind === 'favicon' ? 'image/x-icon' : null,
            default => null,
        };
    }

    public function save(string $kind, string $bytes): void
    {
        $path = $this->path($kind);
        $directory = dirname($path);
        $this->files->ensureDirectoryExists($directory, 0750, true);
        $temporary = tempnam($directory, '.branding-');
        if ($temporary === false) {
            throw new RuntimeException('Failed to stage site branding.');
        }

        try {
            if (dirname($temporary) !== realpath($directory)
                || file_put_contents($temporary, $bytes) !== strlen($bytes)
                || ! rename($temporary, $path)) {
                throw new RuntimeException('Failed to save site branding.');
            }
        } finally {
            if (is_file($temporary) && ! @unlink($temporary)) {
                Log::warning('Failed to remove staged site branding file.');
            }
        }
    }

    public function accepts(string $bytes, string $kind): bool
    {
        if ($this->contentType($bytes, $kind) === null) {
            return false;
        }

        try {
            $image = ImageProcessing::read($bytes);
            $image->clear();

            return true;
        } catch (ImagickException) {
            return false;
        }
    }

    public function reset(string $kind): void
    {
        $path = $this->path($kind);
        if (is_file($path) && ! @unlink($path) && is_file($path)) {
            throw new RuntimeException('Failed to reset site branding.');
        }
    }

    private function path(string $kind): string
    {
        return storage_path('app/site-branding/'.$kind);
    }
}
