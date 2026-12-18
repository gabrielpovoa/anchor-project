<?php

declare(strict_types=1);

use App\Repository\CategoryRepository;
use App\Infra\Database;
use App\Http\Request;
use App\Http\Response;

require dirname(__DIR__) . '/vendor/autoload.php';

Dotenv\Dotenv::createImmutable(dirname(__DIR__))->load();

$request = Request::fromGlobals();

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

if ($request->path === '/') {
    $response = $showCategories($request);
} else {
    $response = new Response('Página não encontrada', 404);
}

$response->send();
