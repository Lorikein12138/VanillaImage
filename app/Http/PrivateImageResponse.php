<?php

namespace App\Http;

use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class PrivateImageResponse extends Response
{
    public function __construct(Request $request, string $bytes, string $type, ?string $version = null)
    {
        $etag = hash('sha256', $bytes);
        abort_if($version !== null && $version !== $etag, 404);

        parent::__construct($bytes, 200, [
            'Content-Type' => $type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-cache',
        ]);
        $this->setEtag($etag);
        $this->isNotModified($request);
    }
}
