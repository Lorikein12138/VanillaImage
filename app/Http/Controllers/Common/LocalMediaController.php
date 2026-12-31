<?php

namespace App\Http\Controllers\Common;

use App\Models\Image;
use App\Services\LocalMedia;
use App\Services\Seo;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class LocalMediaController
{
    public function __invoke(Request $request, LocalMedia $media, Seo $seo): BinaryFileResponse
    {
        abort_unless(in_array($request->method(), ['GET', 'HEAD'], true), 404);
        $resolved = $media->resolve($request->getPathInfo(), $request->getHost());
        abort_if($resolved === null, 404);

        [$file, $mime, $images] = $resolved;
        // Thumbnails have no original records and must never be indexed.
        $indexable = $images->isNotEmpty()
            && $images->every(fn (Image $image) => $seo->canIndexImage($image, sourceVerified: true));

        return response()->file($file, [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'X-Robots-Tag' => $indexable ? 'index' : 'noindex',
        ]);
    }
}
