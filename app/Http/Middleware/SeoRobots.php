<?php

namespace App\Http\Middleware;

use App\Services\Seo;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class SeoRobots
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        if ($response->headers->has('X-Robots-Tag')) {
            if ($response instanceof BinaryFileResponse || $response instanceof StreamedResponse) {
                // Both permissions and global indexing can change in either direction.
                // Keep cached bytes reusable with revalidation of the current indexing response.
                $response->headers->removeCacheControlDirective('max-age');
                $response->headers->addCacheControlDirective('no-cache');
            }
            return $response;
        }

        if ($response->isSuccessful() && ($request->routeIs('seo.photo')
            || ($request->routeIs('/') && app(Seo::class)->homeIndexable()))) {
            return $response;
        }

        $response->headers->set('X-Robots-Tag', 'noindex');

        return $response;
    }
}
