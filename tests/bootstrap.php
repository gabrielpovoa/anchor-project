<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

// Carrega o .env sem sobrescrever o que o phpunit.xml já definiu (ex.: DB_NAME=apito_test).
Dotenv\Dotenv::createImmutable(dirname(__DIR__))->safeLoad();
