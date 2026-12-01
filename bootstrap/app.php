<?php

use App\Http\Middleware\ResolveVillageContext;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            require __DIR__.'/../routes/installer.php';
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $trustedProxies = array_filter(array_map(
            'trim',
            explode(',', (string) env('TRUSTED_PROXIES', '127.0.0.1,::1'))
        ));

        $middleware->trustProxies(at: $trustedProxies);
        $middleware->prependToGroup('web', ResolveVillageContext::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
