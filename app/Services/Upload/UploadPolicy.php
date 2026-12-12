<?php

namespace App\Services\Upload;

use App\Enums\ConfigKey;
use App\Enums\GroupConfigKey;
use App\Enums\ImagePermission;
use App\Enums\UserConfigKey;
use App\Enums\UserStatus;
use App\Exceptions\UploadException;
use App\Models\Group;
use App\Models\Image;
use App\Utils;
use Illuminate\Support\Collection;

final readonly class UploadPolicy
{
    public function __construct(private UploadLimits $limits) {}

    /** @return array{Image, Collection} */
    public function prepare(UploadInput $input): array
    {
        $user = $input->user;
        $file = $input->file;
        $albumId = $input->albumId;
        if ($user === null && ! Utils::config(ConfigKey::IsAllowGuestUpload, true)) {
            throw new UploadException('管理员关闭了游客上传');
        }

        $image = new Image();
        /** @var Group $group */
        $group = ! is_null($user) ? $user->group : Group::query()->where('is_guest', true)->first();
        // 组配置
        $configs = $group->configs;
        // 储存策略
        $strategies = $group->strategies()->get();
        if ($strategies->isEmpty()) {
            throw new UploadException('没有可用的储存，请联系管理员。');
        }

        $extension = strtolower($file->getClientOriginalExtension());

        if (! in_array($extension, $configs->get(GroupConfigKey::AcceptedFileSuffixes))) {
            throw new UploadException('不支持的文件类型');
        }

        if ($file->getSize() / 1024 > $configs->get(GroupConfigKey::MaximumFileSize)) {
            throw new UploadException("图片大小超出限制");
        }
        $imageInfo = @getimagesize($file->getRealPath());
        $expectedExtension = match ($extension) {
            'jpeg', 'jpg' => IMAGETYPE_JPEG, 'png' => IMAGETYPE_PNG,
            'gif' => IMAGETYPE_GIF, 'tif', 'tiff' => [IMAGETYPE_TIFF_II, IMAGETYPE_TIFF_MM],
            'bmp' => IMAGETYPE_BMP, 'ico' => IMAGETYPE_ICO, 'psd' => IMAGETYPE_PSD,
            'webp' => IMAGETYPE_WEBP, 'avif' => IMAGETYPE_AVIF,
            default => [],
        };
        if (! $imageInfo || ! in_array($imageInfo[2], (array) $expectedExtension, true)) {
            throw new UploadException('不支持的文件类型');
        }

        // 图片所属组
        $image->group_id = $group->id;
        // 图片默认权限
        $image->permission = ImagePermission::Private;

        if ($input->strategyId !== null) {
            if (! $strategy = $strategies->find($input->strategyId)) {
                throw new UploadException('选定的策略不存在');
            }
        } else {
            // 没有指定则选择第一个策略
            $strategy = $strategies->first();
        }

        $image->strategy_id = $strategy->id;

        // 默认储存策略
        if (! is_null($user)) {
            if (Utils::config(ConfigKey::IsUserNeedVerify) && ! $user->email_verified_at) {
                throw new UploadException('账户未验证');
            }

            if ($user->status !== UserStatus::Normal) {
                throw new UploadException('账号状态异常');
            }

            if ($file->getSize() / 1024 + $user->images()->sum('size') > $user->capacity) {
                throw new UploadException('储存空间不足');
            }

            if ($albumId !== null) {
                if ($albumId > 0) {
                    if (! $user->albums()->whereKey($albumId)->exists()) {
                        throw new UploadException('不存在的相册');
                    }
                    $image->album_id = $albumId;
                }
            } elseif (($defaultAlbumId = $user->configs->get(UserConfigKey::DefaultAlbum))
                && $user->albums()->where('id', $defaultAlbumId)->exists()) {
                $image->album_id = $defaultAlbumId;
            }

            $image->user_id = $user->id;
            // 用户设置的图片默认权限
            $image->permission = $user->configs->get(UserConfigKey::DefaultPermission, ImagePermission::Private);
        }

        $this->limits->check($configs, $user, $input->ip);

        return [$image, $configs];
    }
}
