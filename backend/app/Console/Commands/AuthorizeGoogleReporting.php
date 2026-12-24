<?php

namespace App\Console\Commands;

use App\Services\Google\GoogleCredentialsFactory;
use App\Support\OAuthPkce;
use Google\Client;
use Illuminate\Console\Command;
use RuntimeException;

class AuthorizeGoogleReporting extends Command
{
    protected $signature = 'google:authorize-reporting
        {--client= : Path to the downloaded Desktop OAuth client JSON}
        {--output= : Path for the generated authorized_user credentials}
        {--port=53682 : Local loopback callback port}';

    protected $description = 'Authorize read-only GA4 and Search Console reporting with OAuth PKCE';

    public function handle(): int
    {
        try {
            $clientPath = $this->validatedInputPath($this->option('client'));
            $outputPath = $this->validatedOutputPath($this->option('output'));
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $port = filter_var($this->option('port'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1024, 'max_range' => 65535],
        ]);

        if ($port === false) {
            $this->error('The callback port must be between 1024 and 65535.');

            return self::FAILURE;
        }

        try {
            $config = json_decode((string) file_get_contents($clientPath), true, flags: JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            $this->error('The Desktop OAuth client file is not valid JSON.');

            return self::FAILURE;
        }

        $installed = $config['installed'] ?? null;

        if (! is_array($installed) || empty($installed['client_id']) || empty($installed['client_secret'])) {
            $this->error('The client file must be a Desktop OAuth client configuration.');

            return self::FAILURE;
        }

        $redirectUri = "http://127.0.0.1:{$port}";
        $verifier = OAuthPkce::verifier();
        $state = bin2hex(random_bytes(32));

        $client = new Client;
        $client->setAuthConfig($config);
        $client->setRedirectUri($redirectUri);
        $client->setAccessType('offline');
        $client->setPrompt('consent');
        $client->setIncludeGrantedScopes(false);
        $client->setScopes([
            GoogleCredentialsFactory::ANALYTICS_SCOPE,
            GoogleCredentialsFactory::SEARCH_CONSOLE_SCOPE,
        ]);

        $authorizationUrl = $client->createAuthUrl(null, [
            'state' => $state,
            'code_challenge' => OAuthPkce::challenge($verifier),
            'code_challenge_method' => 'S256',
        ]);

        $server = @stream_socket_server("tcp://127.0.0.1:{$port}", $errorCode, $errorMessage);

        if ($server === false) {
            $this->error("Unable to start the loopback callback: {$errorMessage} ({$errorCode}).");

            return self::FAILURE;
        }

        $this->newLine();
        $this->info('Open this Google authorization URL in your browser:');
        $this->line($authorizationUrl);
        $this->newLine();
        $this->line('Waiting up to five minutes for the secure loopback callback...');

        $connection = @stream_socket_accept($server, 300);
        fclose($server);

        if ($connection === false) {
            $this->error('Authorization callback timed out. No credentials were written.');

            return self::FAILURE;
        }

        $requestLine = fgets($connection);
        $query = $this->callbackQuery($requestLine ?: '');
        $success = isset($query['code']) && hash_equals($state, (string) ($query['state'] ?? ''));
        $response = $success
            ? '<h1>Authorization received</h1><p>You may close this window.</p>'
            : '<h1>Authorization failed</h1><p>Return to the terminal for details.</p>';
        fwrite($connection, "HTTP/1.1 200 OK\r\nContent-Type: text/html; charset=utf-8\r\nConnection: close\r\n\r\n{$response}");
        fclose($connection);

        if (! $success) {
            $this->error('The callback was denied or its state did not match. No credentials were written.');

            return self::FAILURE;
        }

        try {
            $token = $client->fetchAccessTokenWithAuthCode((string) $query['code'], $verifier);
        } catch (\Throwable) {
            $this->error('Google rejected the authorization exchange. No credentials were written.');

            return self::FAILURE;
        }

        if (! empty($token['error']) || empty($token['refresh_token'])) {
            $this->error('Google did not return a refresh token. Revoke prior consent and retry if necessary.');

            return self::FAILURE;
        }

        $credentials = [
            'type' => 'authorized_user',
            'client_id' => $installed['client_id'],
            'client_secret' => $installed['client_secret'],
            'refresh_token' => $token['refresh_token'],
        ];

        $written = file_put_contents(
            $outputPath,
            json_encode($credentials, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            LOCK_EX
        );

        if ($written === false) {
            $this->error('The protected credential file could not be written.');

            return self::FAILURE;
        }

        chmod($outputPath, 0o600);
        $this->info('Authorized-user credentials were written with permission 600.');

        return self::SUCCESS;
    }

    private function validatedInputPath(mixed $path): string
    {
        if (! is_string($path) || $path === '' || ! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException('Provide a readable Desktop OAuth client file with --client.');
        }

        return $path;
    }

    private function validatedOutputPath(mixed $path): string
    {
        if (! is_string($path) || $path === '') {
            throw new RuntimeException('Provide a protected output path with --output.');
        }

        if (file_exists($path)) {
            throw new RuntimeException('The output file already exists; it will not be overwritten.');
        }

        $directory = realpath(dirname($path));

        if ($directory === false || ! is_writable($directory)) {
            throw new RuntimeException('The output directory does not exist or is not writable.');
        }

        $publicPath = realpath(public_path());

        if ($publicPath !== false && ($directory === $publicPath || str_starts_with($directory, $publicPath.DIRECTORY_SEPARATOR))) {
            throw new RuntimeException('Credentials cannot be written inside the public directory.');
        }

        return $directory.DIRECTORY_SEPARATOR.basename($path);
    }

    private function callbackQuery(string $requestLine): array
    {
        if (! preg_match('#^GET\s+([^\s]+)#', $requestLine, $matches)) {
            return [];
        }

        parse_str((string) parse_url($matches[1], PHP_URL_QUERY), $query);

        return $query;
    }
}
