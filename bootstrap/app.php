<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up'
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Do not call config() / env() here: at this point Laravel's
        // configuration repository may not have been bootstrapped yet.
        // The proxy list is registered in AppServiceProvider::boot() instead.
        // Laravel's default global TrustProxies middleware stays enabled.
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Exception reporting is controlled by APP_DEBUG.
    })
    ->create();
