<?php

namespace App\Services;

use App\Enums\GroupConfigKey;
use App\Exceptions\UploadException;
use App\Models\Image;
use App\Services\Media\ContentScanner;
use App\Services\Media\ThumbnailGenerator;
use App\Services\Upload\UploadInput;
use App\Services\Upload\UploadPath;
use App\Services\Upload\UploadPolicy;
use App\Services\Upload\UploadProcessor;
use App\Services\Upload\UploadWriter;

final readonly class ImageService
{
    public function __construct(
        private UploadPolicy $policy,
        private UploadProcessor $processor,
        private UploadPath $paths,
        private UploadWriter $writer,
        private ContentScanner $scanner,
        private ThumbnailGenerator $thumbnails,
    ) {}

    public function store(UploadInput $input): Image
    {
        [$image, $configs] = $this->policy->prepare($input);
        $file = $this->processor->process($input->file, $configs);
        $extension = strtolower($file->getClientOriginalExtension());
        $filename = $this->paths->expand(
            $configs->get(GroupConfigKey::PathNamingRule).'/'.$configs->get(GroupConfigKey::FileNamingRule),
            $file,
            $input->user?->id,
        );
        $pathname = ltrim($filename.".{$extension}", '/');

        [$width, $height] = @getimagesize($file->getRealPath()) ?: [400, 400];

        $image->fill([
            'md5' => md5_file($file->getRealPath()),
            'sha1' => sha1_file($file->getRealPath()),
            'path' => str_contains($pathname, '/') ? dirname($pathname) : '',
            'name' => basename($pathname),
            'origin_name' => $file->getClientOriginalName(),
            'size' => $file->getSize() / 1024,
            'mimetype' => $file->getMimeType(),
            'extension' => $extension,
            'width' => $width,
            'height' => $height,
            'is_unhealthy' => false,
            'uploaded_ip' => $input->ip,
        ]);

        $this->writer->save($image, $file, $input->user, $input->albumId);

        // 图片检测，跳过 tif、ico 以及 psd 格式
        if ($configs->get(GroupConfigKey::IsEnableScan) && ! in_array($extension, ['psd', 'ico', 'tif'])) {
            $scanConfigs = $configs->get(GroupConfigKey::ScanConfigs);
            if ($this->scanner->scan(
                driver: $scanConfigs['driver'],
                configs: collect($scanConfigs['drivers'][$scanConfigs['driver']]),
                image: $image,
                file: $file,
            )) {
                // 标记 or 删除
                if ($configs->get(GroupConfigKey::ScannedAction) === 'delete') {
                    $this->writer->reject($image, $input->user);
                    throw new UploadException('图片涉嫌违规，禁止上传。');
                } else {
                    $image->is_unhealthy = true;
                    $image->save();
                }
            }
        }

        // 生成缩略图
        $this->thumbnails->makeThumbnail($image, $file);

        return $image;
    }
}
