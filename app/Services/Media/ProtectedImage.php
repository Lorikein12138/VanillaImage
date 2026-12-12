<?php

namespace App\Services\Media;

use App\Enums\GroupConfigKey;
use App\Enums\Watermark\Mode;
use App\Models\Image;
use App\Services\ImageProcessing;
use Illuminate\Support\Facades\Cache;

final class ProtectedImage
{
    public function __construct(private readonly WatermarkRenderer $watermark)
    {
    }

    /** @return array{string, string} Image bytes and MIME type. */
    public function read(Image $image): array
    {
        $cacheKey = "image_{$image->key}";
        $contents = Cache::get($cacheKey);
        if ($contents === null) {
            $contents = $this->render($image);
            $ttl = (int) $image->group->configs->get(GroupConfigKey::ImageCacheTtl, 0);
            if ($ttl) {
                Cache::remember($cacheKey, $ttl, fn () => $contents);
            }
        }

        // Keep original-format bytes in cache and only convert for browser output.
        if (in_array($image->extension, ['psd', 'tif', 'bmp'], true)) {
            $preview = ImageProcessing::flatten(ImageProcessing::read($contents));

            return [ImageProcessing::encode($preview, 'png'), 'image/png'];
        }

        return [$contents, $image->mimetype];
    }

    private function render(Image $image): string
    {
        $contents = $image->filesystem()->read($image->pathname);
        $configs = $image->group->configs;
        $options = collect($configs->get(GroupConfigKey::WatermarkConfigs));

        if ($configs->get(GroupConfigKey::IsEnableWatermark)
            && $options->get('mode', Mode::Overlay) == Mode::Dynamic
            && ! in_array($image->extension, ['ico', 'gif'], true)
        ) {
            return ImageProcessing::encode($this->watermark->stickWatermark($contents, $options), $image->extension);
        }

        return $contents;
    }
}
