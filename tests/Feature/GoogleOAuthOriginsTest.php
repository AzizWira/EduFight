<?php
namespace Tests\Feature;

use Tests\TestCase;

class GoogleOAuthOriginsTest extends TestCase
{
    private function credentials(): void
    {
        config()->set('services.google.client_id', '123-test.apps.googleusercontent.com');
        config()->set('services.google.client_secret', 'fake-secret-not-production');
        config()->set('services.google.redirect', 'http://127.0.0.1:8000/auth/google-callback.php');
        config()->set('services.google.redirect_alternates', 'https://example.ngrok-free.dev/auth/google-callback.php');
    }

    public function test_google_start_from_localhost_uses_localhost_callback(): void
    {
        $this->credentials();
        $response = $this->get('http://127.0.0.1:8000/auth/google-start.php');
        $response->assertRedirect();
        $url = $response->headers->get('Location');
        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $url);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        $this->assertSame('http://127.0.0.1:8000/auth/google-callback.php', $query['redirect_uri']);
        $this->assertNotEmpty($query['state']);
    }

    public function test_google_start_from_ngrok_uses_ngrok_callback(): void
    {
        $this->credentials();
        $response = $this->get('https://example.ngrok-free.dev/auth/google-start.php');
        $response->assertRedirect();
        parse_str((string) parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);
        $this->assertSame('https://example.ngrok-free.dev/auth/google-callback.php', $query['redirect_uri']);
    }

    public function test_production_host_behind_https_terminating_proxy_still_uses_secure_callback(): void
    {
        $this->credentials();
        config()->set('services.google.redirect', 'https://edufight.awicode.com/auth/google-callback.php');
        // Hostinger's PHP backend may see HTTP after SSL terminates upstream.
        $response = $this->get('http://edufight.awicode.com/auth/google-start.php');
        $response->assertRedirect();
        parse_str((string) parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);
        $this->assertSame('https://edufight.awicode.com/auth/google-callback.php', $query['redirect_uri']);
    }

    public function test_google_start_rejects_unconfigured_origin_instead_of_mixing_sessions(): void
    {
        $this->credentials();
        $this->get('https://unregistered.example/auth/google-start.php')->assertStatus(409);
    }

    public function test_callback_failure_stays_on_ngrok_origin_not_localhost(): void
    {
        $this->credentials();
        $response = $this->get('https://example.ngrok-free.dev/auth/google-callback.php?state=wrong');
        $response->assertRedirect();
        $this->assertStringStartsWith(
            'https://example.ngrok-free.dev/?auth_error=',
            $response->headers->get('Location')
        );
    }
}
