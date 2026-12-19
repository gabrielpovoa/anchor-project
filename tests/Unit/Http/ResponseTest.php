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
}
