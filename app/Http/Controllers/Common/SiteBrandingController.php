<?php

namespace App\Http\Controllers\Common;

use App\Http\PrivateImageResponse;
use App\Services\SiteBranding;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class SiteBrandingController
{
    public function __invoke(Request $request, string $kind, SiteBranding $branding): Response
    {
        $bytes = $branding->read($kind);
        $type = $bytes === null ? null : $branding->contentType($bytes, $kind);
        abort_if($type === null, 404);

        return new PrivateImageResponse($request, $bytes, $type);
    }
}
