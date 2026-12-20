<?php

declare(strict_types=1);

use App\Controller\CategoryController;
use App\Http\Request;
use App\Http\Router;
use App\Http\Session;
use App\Infra\Database;
use App\Repository\CategoryRepository;

require dirname(__DIR__) . '/vendor/autoload.php';

Dotenv\Dotenv::createImmutable(dirname(__DIR__))->load();
Session::start();

// Peças: conexão, repositórios e controllers.
$pdo = Database::fromEnv($_ENV);
$categoryController = new CategoryController(new CategoryRepository($pdo));

// Rotas: qual caminho leva a qual página.
$router = new Router();
$router->get('/', $categoryController->index(...));

// Despacho: atender a requisição e responder.
$request = Request::fromGlobals();
$response = $router->dispatch($request);
$response->send();
