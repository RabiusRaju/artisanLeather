<?php

namespace App\Services\Google;

use Google\Auth\Credentials\ServiceAccountCredentials;
use Google\Auth\Credentials\UserRefreshCredentials;
use Google\Auth\FetchAuthTokenInterface;
use RuntimeException;

class GoogleCredentialsFactory
{
    public const ANALYTICS_SCOPE = 'https://www.googleapis.com/auth/analytics.readonly';

    public const SEARCH_CONSOLE_SCOPE = 'https://www.googleapis.com/auth/webmasters.readonly';

    public function make(): FetchAuthTokenInterface
    {
        $mode = config('services.google.auth_mode', 'service_account');
        $path = match ($mode) {
            'oauth' => config('services.google.oauth_credentials_path'),
            'service_account' => config('services.google.credentials_path'),
            default => throw new RuntimeException('Unsupported Google authentication mode.'),
        };

        $path = $this->validatedCredentialPath($path);
        $scopes = [self::ANALYTICS_SCOPE, self::SEARCH_CONSOLE_SCOPE];

        try {
            return match ($mode) {
                'oauth' => new UserRefreshCredentials($scopes, $path),
                'service_account' => new ServiceAccountCredentials($scopes, $path),
            };
        } catch (\Throwable $exception) {
            throw new RuntimeException('Google reporting credentials are invalid or incomplete.', 0, $exception);
        }
    }

    private function validatedCredentialPath(mixed $path): string
    {
        if (! is_string($path) || $path === '' || ! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException('Google reporting credentials are not configured or readable.');
        }

        $permissions = fileperms($path);

        if ($permissions !== false && ($permissions & 0o007) !== 0) {
            throw new RuntimeException('Google reporting credentials must not be accessible to other users.');
        }

        return $path;
    }
}
