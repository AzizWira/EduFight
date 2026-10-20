<?php
/**
 * Offline regression test: composer/vendor and network not required.
 * Confirms bootstrap avoids early config(), and provider parses trusted proxies
 * only when boot() is called (like the Laravel lifecycle).
 */

namespace Illuminate\Support {
    class ServiceProvider {}
}
namespace Illuminate\Http {
    class Request {
        public const HEADER_X_FORWARDED_FOR = 1;
        public const HEADER_X_FORWARDED_HOST = 2;
        public const HEADER_X_FORWARDED_PORT = 4;
        public const HEADER_X_FORWARDED_PROTO = 8;
    }
}
namespace Illuminate\Http\Middleware {
    class TrustProxies {
        public static array|string|null $ips = null;
        public static ?int $headers = null;
        public static function at(array|string $ips): void { self::$ips = $ips; }
        public static function withHeaders(int $headers): void { self::$headers = $headers; }
    }
}
namespace {
    function config(string $key, mixed $default = null): mixed {
        return $key === 'app.trusted_proxies' ? '127.0.0.1,::1' : $default;
    }
    $bootstrap = file_get_contents(dirname(__DIR__).'/bootstrap/app.php');
    if (str_contains($bootstrap, 'config(') && !str_contains($bootstrap, 'Do not call config()')) {
        fwrite(STDERR, 'FAIL: early config() call in bootstrap/app.php' . PHP_EOL);
        exit(1);
    }
    // Ignore comments to ensure there are no real config(...) calls in the bootstrap.
    $code = preg_replace('~/\*.*?\*/|//[^\n]*~s', '', $bootstrap);
    if (preg_match('/\bconfig\s*\(/', $code)) {
        fwrite(STDERR, 'FAIL: early config() call in bootstrap/app.php' . PHP_EOL);
        exit(1);
    }
    require dirname(__DIR__).'/app/Providers/AppServiceProvider.php';
    (new \App\Providers\AppServiceProvider())->boot();
    if (\Illuminate\Http\Middleware\TrustProxies::$ips !== ['127.0.0.1', '::1'] ||
        \Illuminate\Http\Middleware\TrustProxies::$headers !== 15) {
        fwrite(STDERR, 'FAIL: proxy configuration mismatch' . PHP_EOL);
        exit(1);
    }
    echo 'PASS: Laravel bootstrap avoids early config(), trusted proxies configured at provider boot.' . PHP_EOL;
}
