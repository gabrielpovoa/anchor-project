<?php

declare(strict_types=1);

namespace App\Http;

final class Router
{
    /**
     * Rotas registradas: método => caminho => função que atende.
     *
     * @var array<string, array<string, callable(Request): Response>>
     */
    private array $routes = [];

    /**
     * @param callable(Request): Response $handler
     */
    public function get(string $path, callable $handler): void
    {
        $this->routes['GET'][$path] = $handler;
    }

    public function dispatch(Request $request): Response
    {
        $handler = $this->routes[$request->method][$request->path] ?? null;

        if ($handler === null) {
            foreach ($this->routes as $pathOfMethod) {
                if (isset($pathOfMethod[$request->path])) {
                    return new Response('Método não permitido', 405);
                }
            }
            return new Response('Página não encontrada', 404);
        }

        return $handler($request);
    }
}
