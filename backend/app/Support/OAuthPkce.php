<?php

namespace App\Support;

class OAuthPkce
{
    public static function verifier(): string
    {
        return self::base64Url(random_bytes(64));
    }

    public static function challenge(string $verifier): string
    {
        return self::base64Url(hash('sha256', $verifier, true));
    }

    private static function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
