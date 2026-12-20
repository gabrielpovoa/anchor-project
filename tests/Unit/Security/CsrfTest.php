<?php

declare(strict_types=1);

namespace Tests\Unit\Security;

use App\Security\Csrf;
use PHPUnit\Framework\TestCase;

final class CsrfTest extends TestCase
{
    protected function setUp(): void
    {
        // Cada teste começa com uma sessão vazia.
        $_SESSION = [];
    }

    public function test_token_tem_64_caracteres_hexadecimais(): void
    {
        $token = Csrf::token();

        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $token);
    }

    public function test_token_se_mantem_na_mesma_sessao(): void
    {
        $first = Csrf::token();
        $second = Csrf::token();

        self::assertSame($first, $second);
    }

    public function test_sessoes_diferentes_recebem_tokens_diferentes(): void
    {
        $firstSession = Csrf::token();

        // Simula uma nova sessão.
        $_SESSION = [];

        $secondSession = Csrf::token();

        self::assertNotSame($firstSession, $secondSession);
    }

    public function test_aceita_o_token_da_sessao(): void
    {
        $token = Csrf::token();

        self::assertTrue(Csrf::isValid($token));
    }

    public function test_recusa_token_diferente(): void
    {
        Csrf::token(); // Gera um token na sessão.

        self::assertFalse(Csrf::isValid('token-errado'));
    }

    public function test_recusa_quando_o_token_nao_foi_enviado(): void
    {
        Csrf::token();

        self::assertFalse(Csrf::isValid(null));
    }

    public function test_recusa_token_que_nao_e_texto(): void
    {
        Csrf::token();

        self::assertFalse(Csrf::isValid(['array']));
    }

    public function test_recusa_quando_a_sessao_nao_tem_token(): void
    {
        self::assertFalse(Csrf::isValid(''));
    }

    public function test_rotate_troca_o_token(): void 
    {
        $old = Csrf::token();

        Csrf::rotate();

        $new = Csrf::token();

        self::assertNotSame($old, $new);
    }

    public function test_token_antigo_e_recusado_depois_da_troca(): void
    {
        $old = Csrf::token();

        Csrf::rotate();

        self::assertFalse(Csrf::isValid($old));
    }
}
