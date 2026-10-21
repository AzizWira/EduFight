<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/Support/OAuthOrigin.php';
use function App\Support\google_callback_for_host;

$callbacks = [
    'https://edufight.awicode.com/auth/google-callback.php',
    'http://127.0.0.1:8000/auth/google-callback.php',
    'https://hula-backless-uninvited.ngrok-free.dev/auth/google-callback.php',
];
$assert = static function ($condition, string $message): void {
    if (!$condition) {fwrite(STDERR, "FAIL: {$message}\n"); exit(1);}
};
$assert(google_callback_for_host($callbacks, 'edufight.awicode.com', 80) === $callbacks[0], 'Hostinger HTTPS proxy with internal port 80');
$assert(google_callback_for_host($callbacks, 'edufight.awicode.com', 443) === $callbacks[0], 'Public HTTPS');
$assert(google_callback_for_host($callbacks, '127.0.0.1', 8000) === $callbacks[1], 'Local development');
$assert(google_callback_for_host($callbacks, '127.0.0.1', 8001) === null, 'Incorrect local port is rejected');
$assert(google_callback_for_host($callbacks, 'unknown.example.com', 443) === null, 'Unconfigured host is rejected');
$assert(google_callback_for_host($callbacks, 'hula-backless-uninvited.ngrok-free.dev', 80) === $callbacks[2], 'Ngrok through local proxy');
echo "PASS: OAuth whitelist host matching behind HTTPS proxy; invalid hosts/ports rejected.\n";
