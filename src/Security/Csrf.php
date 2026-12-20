<?php

declare(strict_types=1);

namespace App\Security;

final class Csrf
{
    private const SESSION_KEY = 'csrf_token';

    public static function token(): string
    {
        if (!isset($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = self::newToken();
        }

        return $_SESSION[self::SESSION_KEY];
    }

    public static function isValid(mixed $token): bool
    {
        $expected = $_SESSION[self::SESSION_KEY] ?? null;

        return is_string($expected)
            && is_string($token)
            && hash_equals($expected, $token);
    }

    public static function rotate(): void
    {
        $_SESSION[self::SESSION_KEY] = self::newToken();
    }

    private static function newToken(): string
    {
        return bin2hex(random_bytes(32));
    }
}
