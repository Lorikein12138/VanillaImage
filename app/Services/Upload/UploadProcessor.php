<?php

namespace App\Services\Upload;

use App\Enums\GroupConfigKey;
use App\Enums\Watermark\Mode;
use App\Exceptions\UploadException;
use App\Services\ImageProcessing;
use App\Services\Media\WatermarkRenderer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

final readonly class UploadProcessor
{
    public function __construct(private WatermarkRenderer $watermarks) {}

    public function process(UploadedFile $file, Collection $configs): UploadedFile
    {
        $extension = strtolower($file->getClientOriginalExtension());
        // 图片处理，跳过 ico 和 gif
        if (! in_array($extension, ['ico', 'gif'])) {
            // 图片保存质量与格式
            $quality = $configs->get(GroupConfigKey::ImageSaveQuality, 100);
            $format = $configs->get(GroupConfigKey::ImageSaveFormat);
            if ($quality < 100 || $format) {
                // 获取拓展名，判断是否需要转换
                $format = $format ?: $extension;
                $filename = Str::replaceLast($file->getClientOriginalExtension(), $format, $file->getClientOriginalName());
                $path = $file->getRealPath();
                $processed = ImageProcessing::read(file_get_contents($path));
                if (file_put_contents($path, ImageProcessing::encode($processed, $format, (int) $quality)) === false) {
                    throw new UploadException('图片处理失败');
                }
                clearstatcache(true, $path);
                $file = new UploadedFile($path, $filename);
                // 重新设置拓展名
                $extension = $format;
            }

            // 是否启用水印，覆盖原图片
            if (
                $configs->get(GroupConfigKey::IsEnableWatermark) &&
                collect($configs->get(GroupConfigKey::WatermarkConfigs))->get('mode', Mode::Overlay) == Mode::Overlay
            ) {
                $path = $file->getRealPath();
                $watermarkImage = $this->watermarks->stickWatermark(file_get_contents($path), collect($configs->get(GroupConfigKey::WatermarkConfigs)));
                if (file_put_contents($path, ImageProcessing::encode($watermarkImage, $extension, (int) $quality)) === false) {
                    throw new UploadException('图片处理失败');
                }
                clearstatcache(true, $path);
                $file = new UploadedFile($path, $file->getClientOriginalName());
            }
        }

        return $file;
    }
}
