<?php

declare(strict_types=1);

namespace App\Http;

final class Request
{
    /**
     * @param array<string, mixed> $query Parâmetros da URL (o que vem depois do ?)
     * @param array<string, mixed> $body  Campos do formulário enviado por POST
     */
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly array $query,
        public readonly array $body = [],
    ) {
    }

    public static function fromGlobals(): self
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        if (!is_string($method)) {
            $method = 'GET';
        }

        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

        if (!is_string($path)) {
            $path = '/';
        }

        return new self($method, $path, $_GET, $_POST);
    }
}
