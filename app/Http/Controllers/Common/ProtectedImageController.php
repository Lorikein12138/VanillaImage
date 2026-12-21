<?php

namespace App\Http\Controllers\Common;

use App\Enums\GroupConfigKey;
use App\Http\Controllers\Controller;
use App\Models\Image;
use App\Services\Media\ProtectedImage;
use App\Services\Seo;
use App\Utils;
use League\Flysystem\FilesystemException;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ProtectedImageController extends Controller
{
    public function __invoke(ProtectedImage $service, string $key, string $extension): StreamedResponse
    {
        $image = Image::query()
            ->with('group')
            ->where('key', $key)
            ->where('extension', strtolower($extension))
            ->firstOr(fn () => abort(404));

        abort_unless($image->group?->configs->get(GroupConfigKey::IsEnableOriginalProtection), 404);

        try {
            [$contents, $mimetype] = $service->read($image);
        } catch (FilesystemException $e) {
            Utils::e($e, '图片输出时出现异常');
            abort(404);
        }

        return response()->stream(function () use ($contents) {
            echo $contents;
        }, headers: ['Content-Type' => $mimetype, 'X-Content-Type-Options' => 'nosniff',
            'X-Robots-Tag' => app(Seo::class)->canIndexImage($image) ? 'index' : 'noindex']);
    }
}
