<?php

namespace App\Providers;

use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // All configuration becomes available during the boot stage.
    }

    public function boot(): void
    {
        // Set trusted proxies only after Laravel has loaded .env and config.
        // Trusting all proxies would allow clients to spoof HTTPS / host.
        $configured = trim((string) config('app.trusted_proxies', ''));
        if ($configured === '') {
            return;
        }

        $proxies = array_values(array_filter(array_map('trim', explode(',', $configured))));
        if ($proxies === []) {
            return;
        }

        TrustProxies::at($proxies === ['*'] ? '*' : $proxies);
        TrustProxies::withHeaders(
            Request::HEADER_X_FORWARDED_FOR |
            Request::HEADER_X_FORWARDED_HOST |
            Request::HEADER_X_FORWARDED_PORT |
            Request::HEADER_X_FORWARDED_PROTO
        );
    }
}
