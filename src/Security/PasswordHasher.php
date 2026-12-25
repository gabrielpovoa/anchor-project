<?php

declare(strict_types=1);

namespace App\Security;

/**
 * Hash de senhas com Argon2id (regra 4): guarda só o resumo, nunca a senha.
 */
final class PasswordHasher
{
    public function hash(#[\SensitiveParameter] string $plain): string
    {
        return password_hash($plain, PASSWORD_ARGON2ID);
    }

    public function verify(#[\SensitiveParameter] string $plain, string $hash): bool
    {
        return password_verify($plain, $hash);
    }
}
