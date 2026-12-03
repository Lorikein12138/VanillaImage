<?php

namespace Tests\Unit;

use App\Services\ImageProcessing;
use Imagick;
use ImagickPixel;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ImageProcessingTest extends TestCase
{
    public static function imageFormats(): array
    {
        return [
            'JPEG' => ['jpg'], 'PNG' => ['png'], 'GIF' => ['gif'],
            'TIFF' => ['tif'], 'BMP' => ['bmp'], 'ICO' => ['ico'],
            'PSD' => ['psd'], 'WebP' => ['webp'],
        ];
    }

    #[DataProvider('imageFormats')]
    public function test_it_builds_a_png_thumbnail_from_each_default_image_format(string $format): void
    {
        $source = new Imagick();
        $source->newImage(32, 24, new ImagickPixel('blue'));
        $source->setImageDepth(8);
        $bytes = ImageProcessing::encode($source, $format);
        $decoded = ImageProcessing::read($bytes);
        $thumbnail = ImageProcessing::thumbnail($decoded, 16);

        $this->assertStringStartsWith("\x89PNG\r\n\x1a\n", $thumbnail);
        $resized = ImageProcessing::read($thumbnail);
        $this->assertSame(16, $resized->getImageWidth());
        $this->assertSame(12, $resized->getImageHeight());
    }

    public function test_a_small_transparent_thumbnail_keeps_its_dimensions_and_alpha(): void
    {
        $source = new Imagick();
        $source->newImage(4, 2, new ImagickPixel('transparent'), 'png');
        $decoded = ImageProcessing::read(ImageProcessing::thumbnail($source, 16));

        $this->assertSame(4, $decoded->getImageWidth());
        $this->assertSame(2, $decoded->getImageHeight());
        $this->assertSame(0.0, $decoded->getImagePixelColor(0, 0)->getColorValue(Imagick::COLOR_ALPHA));
    }
}
