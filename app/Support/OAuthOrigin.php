<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Resolve one of the operator-approved Google OAuth callback URLs by public hostname.
 * The scheme reported by Laravel may be HTTP on shared hosting behind an HTTPS proxy.
 * Never synthesize an OAuth redirect from untrusted forwarded headers or arbitrary hosts.
 */
function google_callback_for_host(array $callbacks, string $requestHost, int $requestPort): ?string
{
    $requestHost = strtolower(rtrim(trim($requestHost), '.'));
    foreach ($callbacks as $callback) {
        $parts = parse_url($callback);
        if (!is_array($parts) || !isset($parts['scheme'], $parts['host'], $parts['path'])) {
            continue;
        }
        if (strtolower($parts['host']) !== $requestHost) {
            continue;
        }
        // Local dev may use http://127.0.0.1:8000. Ports on public HTTPS
        // websites may be rewritten by reverse proxies, so only enforce explicit ports.
        if (isset($parts['port']) && (int) $parts['port'] !== $requestPort) {
            continue;
        }
        return $callback;
    }
    return null;
}
