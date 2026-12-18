<?php

declare(strict_types=1);

use App\Repository\CategoryRepository;
use App\Infra\Database;
use App\Http\Request;

require dirname(__DIR__) . '/vendor/autoload.php';

Dotenv\Dotenv::createImmutable(dirname(__DIR__))->load();

header('Content-Type: text/html; charset=utf-8');

$request = Request::fromGlobals();

if ($request->path === '/') {
    $pdo = Database::fromEnv($_ENV);

    $search = $request->query['search'] ?? '';

    if (!is_string($search) || mb_strlen($search) > 100) {
        $search = '';
    }

    $categoryRepository = new CategoryRepository($pdo);
    $categories = $categoryRepository->searchActive($search);

    render('categories', [
        'categories' => $categories,
        'search' => $search,
    ]);
} else {
    http_response_code(404);
    echo 'Página não encontrada';
}
