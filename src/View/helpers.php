<?php

declare(strict_types=1);

function e(string $str): string
{
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

/**
 * Gera o HTML de um template de templates/ e devolve como string.
 *
 * @param array<string, mixed> $data Cada chave vira uma variável no template
 */
function render(string $template, array $data = []): string
{
    extract($data, EXTR_SKIP);

    ob_start();
    require dirname(__DIR__, 2) . '/templates/' . $template . '.php';
    $html = ob_get_clean();

    if ($html === false) {
        throw new \RuntimeException('Erro ao gerar o template');
    }

    return $html;
}
