<?php

use App\Core\Http\Middleware\CloudflareCacheControl;
use App\Core\Http\Middleware\EnsureUserIsAdmin;
use App\Core\Http\Middleware\HandleInertiaRequests;
use App\Core\Http\Middleware\VerifyCloudflareAccess;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: [
            __DIR__.'/../routes/core.php',
            __DIR__.'/../routes/web.php',
        ],
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO
        );

        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
        ]);

        $middleware->prependToPriorityList(
            AuthenticatesRequests::class,
            VerifyCloudflareAccess::class,
        );

        $middleware->web(append: [
            CloudflareCacheControl::class,
            VerifyCloudflareAccess::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
