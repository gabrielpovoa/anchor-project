<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use App\Http\Response;
use PHPUnit\Framework\TestCase;

final class ResponseTest extends TestCase
{
    public function test_cabecalhos_informados_somam_aos_padroes(): void
    {
        $response = new Response('corpo', 200, ['Allow' => 'GET']);

        self::assertSame('GET', $response->headers['Allow'] ?? null);
        self::assertSame('text/html; charset=utf-8', $response->headers['Content-Type'] ?? null);
    }

    public function test_cabecalho_informado_substitui_o_padrao_de_mesmo_nome(): void
    {
        $response = new Response('corpo', 200, ['Content-Type' => 'application/json']);

        self::assertSame('application/json', $response->headers['Content-Type'] ?? null);
    }

    public function test_toda_resposta_traz_os_cabecalhos_de_seguranca(): void
    {
        $response = new Response('corpo');

        self::assertSame('nosniff', $response->headers['X-Content-Type-Options'] ?? null);
        self::assertSame('DENY', $response->headers['X-Frame-Options'] ?? null);
        self::assertSame('no-referrer', $response->headers['Referrer-Policy'] ?? null);
        self::assertSame(
            "default-src 'self'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'",
            $response->headers['Content-Security-Policy'] ?? null,
        );
    }
}
