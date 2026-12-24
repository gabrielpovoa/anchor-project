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

    public function test_ca09_mil_protocolos_so_usam_o_alfabeto(): void
    {
        $generator = new ProtocolGenerator();

        // Uma amostra só deixaria passar um símbolo a mais no alfabeto na maior parte das vezes.
        for ($i = 0; $i < 1000; $i++) {
            self::assertMatchesRegularExpression('/^[ABCDEFGHJKLMNPQRSTUVWXYZ23456789]{12}$/', $generator->protocol());
        }
    }

    public function test_ca09_protocolos_seguidos_sao_diferentes(): void
    {
        $generator = new ProtocolGenerator();

        self::assertNotSame($generator->protocol(), $generator->protocol());
    }
}
