<?php

namespace App\Services\Google;

use Throwable;

class GoogleAuthErrorSanitizer
{
    public static function message(Throwable $exception): string
    {
        $message = strtolower($exception->getMessage());

        if (str_contains($message, 'invalid_grant') || str_contains($message, 'token has been expired or revoked')) {
            return 'Google reporting authorization has expired or been revoked. Re-authorize offline access.';
        }

        if (str_contains($message, 'insufficient') || str_contains($message, 'permission')) {
            return 'Google reporting authorization does not have access to the requested property.';
        }

        return 'Google reporting synchronization failed. Review the protected analytics log for the exception type.';
    }
}
