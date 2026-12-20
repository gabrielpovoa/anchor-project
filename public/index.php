<?php

declare(strict_types=1);

use App\Controller\CategoryController;
use App\Controller\PageController;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;
use App\Http\Session;
use App\Infra\Database;
use App\Repository\CategoryRepository;
use App\Security\Csrf;

require dirname(__DIR__) . '/vendor/autoload.php';

Dotenv\Dotenv::createImmutable(dirname(__DIR__))->load();
Session::start();

// Peças: conexão, repositórios e controllers.
$pdo = Database::fromEnv($_ENV);
$categoryController = new CategoryController(new CategoryRepository($pdo));
$pageController = new PageController((int) ($_ENV['RETENTION_DAYS'] ?? 365));

// Rotas: qual caminho leva a qual página.
$router = new Router();
$router->get('/', $categoryController->index(...));
$router->get('/privacidade', $pageController->privacy(...));

// Despacho: atender a requisição e responder.
$request = Request::fromGlobals();
$safeMethods = ['GET', 'HEAD'];

if (!in_array($request->method, $safeMethods, true) && !Csrf::isValid($request->body['csrf_token'] ?? null)) {
    $response = new Response('Este formulário expirou ou já foi enviado. Volte e tente de novo.', 419);
} else {
    $response = $router->dispatch($request);
}

$response->send();
