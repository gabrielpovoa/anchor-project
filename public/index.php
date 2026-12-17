<?php

declare(strict_types=1);

use App\Repository\CategoryRepository;
use App\Infra\Database;

require dirname(__DIR__) . '/vendor/autoload.php';

Dotenv\Dotenv::createImmutable(dirname(__DIR__))->load();

header('Content-Type: text/html; charset=utf-8');

$pdo = Database::fromEnv($_ENV);

$busca = $_GET['search'] ?? '';

if (!is_string($busca)) {
    $busca = '';
}

$categoryRepository = new CategoryRepository($pdo);
$category = $categoryRepository->searchActive($busca);

require dirname(__DIR__) . '/templates/categories.php';
