<?php

namespace App\Services\Media;

use App\Models\Image;
use App\Services\ImageProcessing;
use App\Utils;
use Illuminate\Http\UploadedFile;

final readonly class ThumbnailGenerator
{
    public function makeThumbnail(Image $image, UploadedFile|string $data, int $max = 400, bool $force = false): void
    {
        $path = $image->thumbnailStoragePath();
        if (is_file($path) && ! $force) {
            return;
        }
        $temporary = null;
        try {
            if (! is_dir(dirname($path))) {
                mkdir(dirname($path), 0755, true);
            }
            $bytes = $data instanceof UploadedFile ? file_get_contents($data->getRealPath()) : $data;
            $thumbnail = ImageProcessing::thumbnail(ImageProcessing::read($bytes), $max);
            $temporary = tempnam(dirname($path), '.thumbnail-');
            if ($temporary === false || file_put_contents($temporary, $thumbnail) !== strlen($thumbnail)
                || ! rename($temporary, $path)) {
                throw new \RuntimeException('Failed to save image thumbnail.');
            }
        } catch (\Throwable $e) {
            Utils::e($e, '生成缩略图时出现异常');
        } finally {
            if (is_string($temporary) && is_file($temporary)) {
                unlink($temporary);
            }
        }
    }
}
