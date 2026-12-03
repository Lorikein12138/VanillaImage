<?php

namespace App\Services;

use Imagick;
use ImagickException;
use ImagickPixel;

final class ImageProcessing
{
    public static function read(string $bytes): Imagick
    {
        $image = new Imagick();
        if (str_starts_with($bytes, "\x00\x00\x01\x00")) {
            $image->setFormat('ICO');
        }
        $image->readImageBlob($bytes);
        $image->setFirstIterator();

        return $image;
    }

    public static function encode(Imagick $image, string $format, int $quality = 100): string
    {
        $format = strtolower($format);
        if (! in_array($format, ['jpeg', 'jpg', 'png', 'gif', 'tif', 'tiff', 'bmp', 'ico', 'psd', 'webp', 'avif', 'heic'], true)) {
            throw new ImagickException('Unsupported output format.');
        }
        $format = match ($format) {
            'jpg' => 'jpeg',
            'tif' => 'tiff',
            default => $format,
        };
        $image->setFormat($format);
        $image->setImageFormat($format);
        $image->setImageCompressionQuality(max(1, min(100, $quality)));

        return $image->getImageBlob();
    }

    public static function flatten(Imagick $image): Imagick
    {
        if (in_array(strtoupper($image->getImageFormat()), ['GIF', 'WEBP'], true)
            && $image->getNumberImages() > 1) {
            $image = $image->coalesceImages();
            $image->setFirstIterator();
        }

        return $image->getImage();
    }

    public static function asset(string $path): string
    {
        $base = realpath(storage_path('app/public'));
        $file = realpath(storage_path('app/public/'.trim($path, '/')));
        if ($base === false || $file === false || ! str_starts_with($file, $base.DIRECTORY_SEPARATOR) || ! is_file($file)) {
            throw new ImagickException('Image resource is unavailable.');
        }

        return $file;
    }

    public static function thumbnail(Imagick $image, int $max): string
    {
        $image = self::flatten($image);
        $width = $image->getImageWidth();
        $height = $image->getImageHeight();
        if ($width > $max && $height > $max) {
            $scale = min($max / $width, $max / $height);
            $image->thumbnailImage(max(1, (int) ($width * $scale)), max(1, (int) ($height * $scale)));
        }
        $image->setImagePage(0, 0, 0, 0);

        return self::encode($image, 'png');
    }

    public static function pixel(string $color): ImagickPixel
    {
        if (preg_match('/\A[0-9a-f]{3,8}\z/iD', $color)) {
            $color = '#'.$color;
        }

        return new ImagickPixel($color);
    }
}
