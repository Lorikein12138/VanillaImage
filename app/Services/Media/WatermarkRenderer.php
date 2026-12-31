<?php

namespace App\Services\Media;

use App\Enums\ConfigKey;
use App\Enums\GroupConfigKey;
use App\Enums\Watermark\FontOption;
use App\Enums\Watermark\ImageOption;
use App\Services\ImageProcessing;
use App\Utils;
use Illuminate\Support\Collection;
use Imagick;
use ImagickDraw;
use ImagickPixel;

final readonly class WatermarkRenderer
{
    public function render(string $bytes, string $extension, Collection $configs): string
    {
        return ImageProcessing::encode(
            $this->stickWatermark($bytes, collect($configs->get(GroupConfigKey::WatermarkConfigs))),
            $extension,
            (int) $configs->get(GroupConfigKey::ImageSaveQuality, 100),
        );
    }

    private function stickWatermark(string $bytes, Collection $configs): Imagick
    {
        $driver = $configs->get('driver');
        $options = collect($configs->get('drivers')[$driver] ?? []);
        $image = ImageProcessing::flatten(ImageProcessing::read($bytes));
        $watermark = $driver === 'image' ? $this->imageWatermark($options) : $this->fontWatermark($options);
        $position = $options->get(FontOption::Position, 'bottom-right');
        $x = (int) $options->get(FontOption::X, 10);
        $y = (int) $options->get(FontOption::Y, 10);
        $width = $image->getImageWidth();
        $height = $image->getImageHeight();
        $watermarkWidth = $watermark->getImageWidth();
        $watermarkHeight = $watermark->getImageHeight();

        if ($position === 'tiled') {
            $stepX = max($watermarkWidth, $watermarkWidth + $x, 1);
            $stepY = max($watermarkHeight, $watermarkHeight + $y, 1);
            if (ceil($width / $stepX) * ceil($height / $stepY) > 10000) {
                throw new \ImagickException('Watermark tiling exceeds the image processing limit.');
            }
            for ($left = 0; $left < $width; $left += $stepX) {
                for ($top = 0; $top < $height; $top += $stepY) {
                    $image->compositeImage($watermark, Imagick::COMPOSITE_OVER, $left, $top);
                }
            }
        } else {
            $x = match ($position) {
                'top', 'center', 'bottom' => (int) (($width - $watermarkWidth) / 2) + $x,
                'top-right', 'right', 'bottom-right' => $width - $watermarkWidth - $x,
                default => $x,
            };
            $y = match ($position) {
                'left', 'center', 'right' => (int) (($height - $watermarkHeight) / 2) + $y,
                'bottom-left', 'bottom', 'bottom-right' => $height - $watermarkHeight - $y,
                default => $y,
            };
            $image->compositeImage($watermark, Imagick::COMPOSITE_OVER, $x, $y);
        }

        return $image;
    }

    private function imageWatermark(Collection $options): Imagick
    {
        $path = ImageProcessing::asset((string) $options->get(ImageOption::Image));
        $image = ImageProcessing::flatten(ImageProcessing::read(file_get_contents($path)));
        $opacity = (int) $options->get(ImageOption::Opacity, 0);
        $angle = (int) $options->get(ImageOption::Rotate, 0);
        $width = (int) $options->get(ImageOption::Width, 0);
        $height = (int) $options->get(ImageOption::Height, 0);
        if ($opacity > 0 && $opacity < 100) {
            $image->setImageAlphaChannel(Imagick::ALPHACHANNEL_ACTIVATE);
            $image->evaluateImage(Imagick::EVALUATE_MULTIPLY, $opacity / 100, Imagick::CHANNEL_ALPHA);
        }
        if ($angle) {
            $image->rotateImage(new ImagickPixel('transparent'), -$angle);
        }
        $scale = min(
            $width > 0 ? $width / $image->getImageWidth() : 1,
            $height > 0 ? $height / $image->getImageHeight() : 1,
            1,
        );
        if ($scale < 1) {
            $image->thumbnailImage(max(1, (int) ($image->getImageWidth() * $scale)),
                max(1, (int) ($image->getImageHeight() * $scale)));
        }
        $image->setImagePage(0, 0, 0, 0);

        return $image;
    }

    private function fontWatermark(Collection $options): Imagick
    {
        $draw = new ImagickDraw();
        $draw->setFont(ImageProcessing::asset((string) $options->get(FontOption::Font)));
        $draw->setFontSize(max(1, min(512, (int) $options->get(FontOption::Size, 50))));
        $draw->setFillColor(ImageProcessing::pixel((string) $options->get(FontOption::Color, '000000')));
        $text = mb_substr(urldecode($options->get(FontOption::Text, Utils::config(ConfigKey::AppName))), 0, 256);
        $image = new Imagick();
        $metrics = $image->queryFontMetrics($draw, $text);
        $image->newImage(max(1, (int) ceil($metrics['textWidth']) + 2),
            max(1, (int) ceil($metrics['textHeight']) + 2), new ImagickPixel('transparent'), 'png');
        $image->annotateImage($draw, 0, $metrics['ascender'], 0, $text);
        $angle = (int) $options->get(FontOption::Angle, 0);
        if ($angle) {
            $image->rotateImage(new ImagickPixel('transparent'), -$angle);
        }
        $image->setImagePage(0, 0, 0, 0);

        return $image;
    }
}
