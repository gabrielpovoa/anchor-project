<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use App\Http\Request;
use App\Http\Response;
use App\Http\Router;
use PHPUnit\Framework\TestCase;

final class RouterTest extends TestCase
{
    public function test_rota_registrada_devolve_a_resposta_da_pagina(): void
    {
        // Preparar: um router com uma página de mentira em GET /
        $router = new Router();
        $router->get('/', fn (Request $request): Response => new Response('início'));

        // Agir: despachar uma requisição falsa para GET /
        $response = $router->dispatch(new Request('GET', '/', []));

        // Conferir: veio a resposta da página, com status 200
        self::assertSame(200, $response->status);
        self::assertSame('início', $response->body);
    }

    public function test_caminho_desconhecido_devolve_404(): void
    {
        $router = new Router();
        $router->get('/', fn (Request $request): Response => new Response('início'));

        $response = $router->dispatch(new Request('GET', '/nao-existe', []));

        self::assertSame(404, $response->status);
    }

    public function test_metodo_nao_permitido_devolve_405(): void
    {
        $router = new Router();
        $router->get('/', fn (Request $request): Response => new Response('início'));

        $response = $router->dispatch(new Request('POST', '/', []));

        self::assertSame(405, $response->status);
    }

    public function test_resposta_405_informa_os_metodos_permitidos(): void
    {
        $router = new Router();
        $router->get('/', fn (Request $request): Response => new Response('início'));

        $response = $router->dispatch(new Request('POST', '/', []));

        self::assertSame('GET', $response->headers['Allow'] ?? null);
    }
}
