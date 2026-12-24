<?php

namespace Tests\Unit;

use App\Services\Google\GoogleAuthErrorSanitizer;
use App\Services\Google\GoogleCredentialsFactory;
use App\Support\OAuthPkce;
use Google\Auth\Credentials\ServiceAccountCredentials;
use Google\Auth\Credentials\UserRefreshCredentials;
use GuzzleHttp\Psr7\Response;
use RuntimeException;
use Tests\TestCase;

class GoogleCredentialsFactoryTest extends TestCase
{
    private array $temporaryFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->temporaryFiles as $file) {
            @unlink($file);
        }

        parent::tearDown();
    }

    public function test_oauth_credentials_refresh_with_only_read_only_scopes(): void
    {
        $path = $this->credentialFile([
            'type' => 'authorized_user',
            'client_id' => 'client-id',
            'client_secret' => 'client-secret',
            'refresh_token' => 'refresh-token',
        ]);
        config()->set('services.google.auth_mode', 'oauth');
        config()->set('services.google.oauth_credentials_path', $path);

        $credentials = app(GoogleCredentialsFactory::class)->make();
        $requestBody = '';
        $token = $credentials->fetchAuthToken(function ($request) use (&$requestBody) {
            $requestBody = (string) $request->getBody();

            return new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'access_token' => 'short-lived-token',
                'expires_in' => 3600,
                'token_type' => 'Bearer',
            ]));
        });

        $this->assertInstanceOf(UserRefreshCredentials::class, $credentials);
        $this->assertSame('short-lived-token', $token['access_token']);
        $this->assertStringContainsString(GoogleCredentialsFactory::ANALYTICS_SCOPE, $credentials->getCacheKey());
        $this->assertStringContainsString(GoogleCredentialsFactory::SEARCH_CONSOLE_SCOPE, $credentials->getCacheKey());
        $this->assertStringNotContainsString('scope=', $requestBody);
    }

    public function test_service_account_mode_remains_supported(): void
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048]);
        openssl_pkey_export($key, $privateKey);
        $path = $this->credentialFile([
            'type' => 'service_account',
            'client_email' => 'reporting@example.test',
            'private_key' => $privateKey,
            'private_key_id' => 'test-key',
            'client_id' => '123456',
            'token_uri' => 'https://oauth2.googleapis.com/token',
        ]);
        config()->set('services.google.auth_mode', 'service_account');
        config()->set('services.google.credentials_path', $path);

        $this->assertInstanceOf(ServiceAccountCredentials::class, app(GoogleCredentialsFactory::class)->make());
    }

    public function test_world_readable_credentials_are_rejected(): void
    {
        $path = $this->credentialFile([
            'client_id' => 'client-id',
            'client_secret' => 'client-secret',
            'refresh_token' => 'refresh-token',
        ]);
        chmod($path, 0o644);
        config()->set('services.google.auth_mode', 'oauth');
        config()->set('services.google.oauth_credentials_path', $path);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('must not be accessible to other users');

        app(GoogleCredentialsFactory::class)->make();
    }

    public function test_pkce_values_are_url_safe_and_deterministic(): void
    {
        $verifier = OAuthPkce::verifier();

        $this->assertMatchesRegularExpression('/^[A-Za-z0-9_-]{43,128}$/', $verifier);
        $this->assertSame(OAuthPkce::challenge($verifier), OAuthPkce::challenge($verifier));
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9_-]{43}$/', OAuthPkce::challenge($verifier));
    }

    public function test_revoked_token_errors_are_sanitized(): void
    {
        $message = GoogleAuthErrorSanitizer::message(new RuntimeException(
            'invalid_grant: token has been expired or revoked client_secret=do-not-log'
        ));

        $this->assertSame(
            'Google reporting authorization has expired or been revoked. Re-authorize offline access.',
            $message
        );
        $this->assertStringNotContainsString('do-not-log', $message);
    }

    private function credentialFile(array $contents): string
    {
        $path = tempnam(sys_get_temp_dir(), 'google-credentials-');
        file_put_contents($path, json_encode($contents));
        chmod($path, 0o600);
        $this->temporaryFiles[] = $path;

        return $path;
    }
}
