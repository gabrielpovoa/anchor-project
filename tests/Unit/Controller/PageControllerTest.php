<?php

declare(strict_types=1);

namespace Tests\Unit\Controller;

use App\Controller\PageController;
use App\Http\Request;
use App\Http\Response;
use PHPUnit\Framework\TestCase;

final class PageControllerTest extends TestCase
{
    public function test_pagina_de_privacidade_devolve_200(): void
    {
        $response = $this->privacyPage();

        self::assertSame(200, $response->status);
    }

    public function test_pagina_informa_o_prazo_de_retencao(): void
    {
        $response = $this->privacyPage(30);

        self::assertStringContainsString('30 dias', $response->body);
    }

    public function test_pagina_afirma_que_ip_e_navegador_nao_sao_guardados(): void
    {
        $response = $this->privacyPage();

        self::assertStringContainsString('O que nunca guardamos', $response->body);
        self::assertStringContainsString('Seu endereço IP, seu navegador', $response->body);
    }

    public function test_pagina_avisa_que_a_descricao_permanece(): void
    {
        $response = $this->privacyPage();

        self::assertStringContainsString('O que permanece', $response->body);
        self::assertStringContainsString('que formam o registro histórico do caso', $response->body);
        self::assertStringContainsString('não escreva seu nome nem outros dados pessoais', $response->body);
    }

    private function privacyPage(int $retentionDays = 365): Response
    {
        $controller = new PageController($retentionDays);

        return $controller->privacy(new Request('GET', '/privacidade', []));
    }
}
