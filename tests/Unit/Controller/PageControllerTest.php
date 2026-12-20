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
}
