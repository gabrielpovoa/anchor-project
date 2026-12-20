<?php

declare(strict_types=1);

// Aplica as migrations pendentes de database/migrations (spec 02).
// Uso: docker compose exec app php bin/migrate.php

use App\Infra\Database;
use App\Infra\MigrationException;
use App\Infra\Migrator;
use App\Repository\MigrationRepository;

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';

Dotenv\Dotenv::createImmutable($root)->load();

/** @var array<string, string> $env */
$env = $_ENV;

$migrator = new Migrator(
    new MigrationRepository(Database::fromEnv($env)),
    $root . '/database/migrations',
);

try {
    $applied = $migrator->migrate();
} catch (MigrationException $e) {
    fwrite(STDERR, 'Erro: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

if ($applied === []) {
    echo 'Nenhuma migration pendente.' . PHP_EOL;
    exit(0);
}

foreach ($applied as $filename) {
    echo "Aplicada: {$filename}" . PHP_EOL;
}
