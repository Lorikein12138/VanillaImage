<?php

namespace App\Services\Media;

use App\Enums\StrategyKey;
use App\Models\Image;
use App\Models\Strategy;
use App\Services\LocalMedia;
use App\Utils;
use Illuminate\Support\Facades\Cache;
use Throwable;

final class ImageCleanup
{
    public function removeUnused(Image $image): void
    {
        rescue(fn () => Cache::forget("image_{$image->key}"));

        try {
            $image->getConnection()->transaction(function () use ($image) {
                // UploadWriter can reuse the same pathname while a deletion is committing.
                Strategy::lockStorage();
                if (! Image::query()->where('md5', $image->md5)->exists()) {
                    @unlink($image->thumbnailStoragePath());
                }

                if ($image->strategy && ! $this->hasOtherReference($image)) {
                    $image->filesystem()->delete($image->pathname);
                }
            });
        } catch (Throwable $error) {
            Utils::e($error, '删除图片文件时发生异常');
        }
    }

    private function hasOtherReference(Image $image): bool
    {
        $references = Image::query()->where('name', $image->name);
        if ($image->strategy->key === StrategyKey::Local) {
            // A second strategy may mount a subdirectory of the first one's root.
            $file = realpath(LocalMedia::root($image->strategy).'/'.$image->pathname);

            return $references->whereHas('strategy', fn ($query) => $query->where('key', StrategyKey::Local))
                ->with('strategy')->select(['id', 'strategy_id', 'path', 'name'])->lazyById()
                ->contains(fn (Image $other) => realpath(LocalMedia::root($other->strategy).'/'.$other->pathname) === $file);
        }

        // Different endpoints can address the same bucket and object.
        $bucket = $image->strategy->configs->get('bucket');

        return $references->inDirectory($image->path)->whereHas('strategy', function ($query) use ($bucket) {
            $query->where('key', '<>', StrategyKey::Local);
            if ($bucket) {
                $query->where('configs->bucket', $bucket);
            }
        })->exists();
    }
}
