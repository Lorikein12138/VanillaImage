<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Filesystem\Filesystem;
use ImagickException;
use RuntimeException;

final readonly class UserAvatar
{
    private const EDGE = 256;

    public function __construct(private Filesystem $files) {}

    public function url(User $user): ?string
    {
        $bytes = $user->id ? $this->read($user) : null;

        return $bytes === null ? null : route('avatar.show', [
            'user' => $user->id, 'version' => hash('sha256', $bytes),
        ]);
    }

    public function read(User $user): ?string
    {
        $path = $this->path($user);
        $bytes = is_file($path) ? @file_get_contents($path, length: 1024 * 1024 + 1) : false;
        if (! $bytes || strlen($bytes) > 1024 * 1024) {
            return null;
        }
        $size = @getimagesizefromstring($bytes);

        return $size && $size[2] === IMAGETYPE_PNG && $size[0] === self::EDGE && $size[1] === self::EDGE
            ? $bytes : null;
    }

    public function prepare(string $bytes): ?string
    {
        $size = @getimagesizefromstring($bytes);
        if (! $size || ! in_array($size[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_WEBP], true)
            || min($size[0], $size[1]) < 1 || max($size[0], $size[1]) > 4096 || $size[0] * $size[1] > 12000000) {
            return null;
        }

        try {
            $image = ImageProcessing::read($bytes);
            if ($image->getNumberImages() !== 1 || $image->getImageWidth() !== $size[0]
                || $image->getImageHeight() !== $size[1]) {
                return null;
            }
            $image->autoOrient();
            $image->stripImage();
            $image->cropThumbnailImage(self::EDGE, self::EDGE);
            $image->setImagePage(0, 0, 0, 0);

            return ImageProcessing::encode($image, 'png');
        } catch (ImagickException) {
            return null;
        }
    }

    public function save(User $user, string $png): void
    {
        $path = $this->path($user);
        $directory = dirname($path);
        $this->files->ensureDirectoryExists($directory, 0750, true);
        $temporary = tempnam($directory, '.avatar-');
        if ($temporary === false) {
            throw new RuntimeException('Failed to stage user avatar.');
        }

        try {
            if (dirname($temporary) !== realpath($directory)
                || $this->files->put($temporary, $png) !== strlen($png)
                || ! $this->files->move($temporary, $path)) {
                throw new RuntimeException('Failed to save user avatar.');
            }
        } finally {
            if (is_file($temporary)) {
                $this->files->delete($temporary);
            }
        }
    }

    public function reset(User $user): void
    {
        $path = $this->path($user);
        if (is_file($path) && ! $this->files->delete($path) && is_file($path)) {
            throw new RuntimeException('Failed to remove user avatar.');
        }
    }

    private function path(User $user): string
    {
        return storage_path('app/avatars/'.$user->id.'.png');
    }
}
