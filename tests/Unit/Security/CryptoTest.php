<?php

declare(strict_types=1);

namespace Tests\Unit\Security;

use App\Security\Crypto;
use App\Security\CryptoException;
use PHPUnit\Framework\TestCase;

final class CryptoTest extends TestCase
{
    public function test_ca01_chave_com_tamanho_errado_e_recusada(): void
    {
        $this->expectException(CryptoException::class);

        new Crypto(random_bytes(16));
    }
}
