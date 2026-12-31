<?php

namespace App\Services;

use App\Services\Media\PrivateImageStorage;
use ImagickException;

final readonly class SiteBranding
{
    public function __construct(private PrivateImageStorage $storage) {}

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
        $this->storage->save($this->path($kind), $bytes, 'site branding');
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
        $this->storage->reset($this->path($kind), 'Failed to reset site branding.');
    }

    private function path(string $kind): string
    {
        return storage_path('app/site-branding/'.$kind);
    }
}
