<?php

declare(strict_types=1);

namespace Tests\Unit\Security;

use App\Security\ProtocolGenerator;
use PHPUnit\Framework\TestCase;

final class ProtocolGeneratorTest extends TestCase
{
    public function test_ca09_protocolo_tem_12_caracteres_do_alfabeto(): void
    {
        $protocol = (new ProtocolGenerator())->protocol();

        self::assertMatchesRegularExpression('/^[ABCDEFGHJKLMNPQRSTUVWXYZ23456789]{12}$/', $protocol);
    }

    public function test_ca10_senha_tem_10_caracteres_do_alfabeto(): void
    {
        $accessKey = (new ProtocolGenerator())->accessKey();

        self::assertMatchesRegularExpression('/^[ABCDEFGHJKLMNPQRSTUVWXYZ23456789]{10}$/', $accessKey);
    }
}
