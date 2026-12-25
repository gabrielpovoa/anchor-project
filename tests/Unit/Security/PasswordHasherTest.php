<?php

declare(strict_types=1);

namespace Tests\Unit\Security;

use App\Security\PasswordHasher;
use PHPUnit\Framework\TestCase;

final class PasswordHasherTest extends TestCase
{
    public function test_ca11_hash_usa_argon2id_e_nao_contem_a_senha(): void
    {
        $hasher = new PasswordHasher();

        $hash = $hasher->hash('K7PX2MQ9RT');

        self::assertStringStartsWith('$argon2id$', $hash);
        self::assertStringNotContainsString('K7PX2MQ9RT', $hash);
    }

    public function test_ca11_verify_aceita_a_senha_certa(): void
    {
        $hasher = new PasswordHasher();
        $hash = $hasher->hash('K7PX2MQ9RT');

        self::assertTrue($hasher->verify('K7PX2MQ9RT', $hash));
    }

    public function test_ca11_verify_recusa_a_senha_errada(): void
    {
        $hasher = new PasswordHasher();
        $hash = $hasher->hash('K7PX2MQ9RT');

        self::assertFalse($hasher->verify('K7PX2MQ9RS', $hash));
    }
}
