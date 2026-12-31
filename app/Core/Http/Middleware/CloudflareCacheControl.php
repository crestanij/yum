<?php

namespace App\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CloudflareCacheControl
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->is('up')) {
            return $response;
        }

        $hasExplicitCaching = $response->headers->hasCacheControlDirective('public')
            || $response->headers->hasCacheControlDirective('max-age')
            || $response->headers->hasCacheControlDirective('s-maxage');

        if (! $hasExplicitCaching) {
            $response->headers->set('Cache-Control', 'private, no-store, max-age=0');
        }

        $response->headers->set('Vary', 'Accept, X-Inertia', false);

        return $response;
    }
}
