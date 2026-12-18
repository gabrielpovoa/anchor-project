<?php

declare(strict_types=1);

use App\Repository\CategoryRepository;
use App\Infra\Database;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;

require dirname(__DIR__) . '/vendor/autoload.php';

Dotenv\Dotenv::createImmutable(dirname(__DIR__))->load();

// Páginas: o que cada uma faz.
$showCategories = function (Request $request): Response {
    $pdo = Database::fromEnv($_ENV);

    $search = $request->query['search'] ?? '';

    if (!is_string($search) || mb_strlen($search) > 100) {
        $search = '';
    }

    $categoryRepository = new CategoryRepository($pdo);
    $categories = $categoryRepository->searchActive($search);

    return new Response(render('categories', [
        'categories' => $categories,
        'search' => $search,
    ]));
};

// Rotas: qual caminho leva a qual página.
$router = new Router();
$router->get('/', $showCategories);

// Despacho: atender a requisição e responder.
$request = Request::fromGlobals();
$response = $router->dispatch($request);
$response->send();
