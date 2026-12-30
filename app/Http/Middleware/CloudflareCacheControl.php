<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CloudflareCacheControl
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('up')) {
            return $next($request);
        }

        $response = $next($request);

        $existing = (string) $response->headers->get('Cache-Control', '');
        if ($existing === '' || ! str_contains($existing, 'max-age=')) {
            $response->headers->set('Cache-Control', 'private, no-store, max-age=0');
        }

        $response->headers->set('Vary', 'Accept, X-Inertia', false);

        return $response;
    }
}
