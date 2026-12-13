<?php

namespace App\Http\Controllers\Common;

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

        $response = response($bytes, 200, [
            'Content-Type' => $type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-cache',
        ]);
        $response->setEtag(hash('sha256', $bytes));
        $response->isNotModified($request);

        return $response;
    }
}
