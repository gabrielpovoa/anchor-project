<?php

declare(strict_types=1);

namespace Tests\Unit\Controller;

use App\Controller\PageController;
use App\Http\Request;
use PHPUnit\Framework\TestCase;

final class PageControllerTest extends TestCase
{
    public function test_pagina_de_privacidade_devolve_200(): void
    {
        $controller = new PageController(365);

        $response = $controller->privacy(new Request('GET', '/privacidade', []));

        self::assertSame(200, $response->status);
    }

    public function test_pagina_informa_o_prazo_de_retencao(): void
    {
        $controller = new PageController(30);

        $response = $controller->privacy(new Request('GET', '/privacidade', []));

        self::assertStringContainsString('30 dias', $response->body);
    }

    public function test_pagina_afirma_que_ip_e_navegador_nao_sao_guardados(): void
    {
        $controller = new PageController(365);

        $response = $controller->privacy(new Request('GET', '/privacidade', []));

        self::assertStringContainsString('O que nunca guardamos', $response->body);
        self::assertStringContainsString('Seu endereço IP, seu navegador', $response->body);
    }
}
