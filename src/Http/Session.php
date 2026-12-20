<?php

declare(strict_types=1);

namespace App\Http;

final class Session
{
    /**
     * Opções do session_start(): cookie protegido e id só criado pelo servidor (RNF-05).
     *
     * @return array<string, bool|string>
     */
    public static function options(): array
    {
        return [
            'name' => 'apito_session',
            'cookie_httponly' => true,
            'cookie_secure' => true,
            'cookie_samesite' => 'Lax',
            'use_strict_mode' => true,
            'use_only_cookies' => true,
        ];
    }

    public static function start(): void
    {
        session_start(self::options());
    }
}
