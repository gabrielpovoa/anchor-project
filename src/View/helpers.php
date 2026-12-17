<?php

declare(strict_types=1);

function e(string $str): string
{
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

/**
 * Mostra um template de templates/ com os dados informados.
 *
 * @param array<string, mixed> $data Cada chave vira uma variável no template
 */
function render(string $template, array $data = []): void
{
    extract($data, EXTR_SKIP);

    require dirname(__DIR__, 2) . '/templates/' . $template . '.php';
}
