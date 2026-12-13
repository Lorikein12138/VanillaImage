<?php

namespace App\Services\Upload;

use App\Exceptions\UploadException;
use App\Models\Image;
use App\Models\Strategy;
use App\Models\User;
use App\Services\Storage\FilesystemFactory;
use App\Utils;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use League\Flysystem\FilesystemException;
use Throwable;

final readonly class UploadWriter
{
    public function __construct(private FilesystemFactory $filesystems) {}

    public function save(
        Image $image,
        UploadedFile $file,
        ?User $user,
        ?int $albumId,
        ?Closure $nextTimestampName = null,
    ): void {
        try {
            DB::transaction(function () use ($image, $file, $user, $albumId, $nextTimestampName) {
                Strategy::lockStorage();
                if ($albumId > 0 && ! $image->album()->where('user_id', $image->user_id)->lockForUpdate()->first()) {
                    throw new UploadException('不存在的相册');
                }
                $strategy = Strategy::query()->findOrFail($image->strategy_id);

                $images = Image::query()->where('strategy_id', $strategy->id);
                $existing = (clone $images)->where('md5', $image->md5)->where('sha1', $image->sha1)->latest('id')->first();
                if ($existing && $this->imagesInDirectory($images, $existing->path)->where('name', $existing->name)
                    ->where(fn (Builder $query) => $query->where('md5', '<>', $image->md5)->orWhere('sha1', '<>', $image->sha1))
                    ->exists()) {
                    // Older uploads could have written different bytes to the same path.
                    $existing = null;
                }
                $filesystem = null;
                $newPath = null;

                try {
                    if ($existing) {
                        $image->fill($existing->only('path', 'name'));
                    } else {
                        $filesystem = $this->filesystems->forStrategy($strategy);
                        $paths = $this->imagesInDirectory($images, $image->path);
                        $stem = Str::beforeLast($image->name, '.');
                        $offset = 0;
                        while ((clone $paths)->where('name', $image->name)->exists() || $filesystem->fileExists($image->pathname)) {
                            if ($nextTimestampName !== null) {
                                $image->name = $nextTimestampName(++$offset);
                                continue;
                            }
                            $suffix = '-'.Str::random(10).'.'.$image->extension;
                            $image->name = mb_strcut($stem, 0, 255 - strlen($suffix), 'UTF-8').$suffix;
                        }
                    }

                    // Complete the database writes before creating a new storage object.
                    if (! $image->save()) {
                        throw new UploadException('图片记录保存失败');
                    }
                    $user?->increment('image_num');
                    $image->album?->increment('image_num');

                    if ($filesystem !== null) {
                        $handle = fopen($file->getRealPath(), 'rb');
                        if ($handle === false) {
                            throw new UploadException('图片上传失败');
                        }
                        $newPath = $image->pathname;
                        try {
                            $filesystem->writeStream($newPath, $handle);
                        } finally {
                            if (is_resource($handle)) {
                                fclose($handle);
                            }
                        }
                    }
                } catch (Throwable $error) {
                    if ($newPath !== null && DB::connection()->getPdo()->inTransaction()) {
                        try {
                            $filesystem->delete($newPath);
                        } catch (Throwable $cleanupError) {
                            Utils::e($cleanupError, '清理未完成的图片上传时出现异常');
                        }
                    }
                    throw $error;
                }
            });
        } catch (FilesystemException $e) {
            Utils::e($e, '保存图片时出现异常');
            throw new UploadException(config('app.debug', false) ? $e->getMessage() : '图片上传失败');
        } catch (UploadException $e) {
            throw $e;
        } catch (Throwable $e) {
            Utils::e($e, '保存图片记录时出现异常');
            throw new UploadException('图片记录保存失败');
        }
    }

    private function imagesInDirectory(Builder $images, ?string $path): Builder
    {
        return (clone $images)->where(function (Builder $query) use ($path) {
            $query->where('path', $path ?? '');
            if ($path === null || $path === '') {
                $query->orWhereNull('path');
            }
        });
    }

    public function reject(Image $image, ?User $user): void
    {
        DB::transaction(function () use ($image, $user) {
            $user?->decrement('image_num');
            $image->album?->decrement('image_num');
            // The deleting hook removes physical bytes that a rollback cannot restore.
            $image->delete();
        });
    }
}
