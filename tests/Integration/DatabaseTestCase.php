<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Infra\Database;
use PDO;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Base dos testes de integração: conecta no banco de testes e começa
 * cada teste com o banco vazio.
 */
abstract class DatabaseTestCase extends TestCase
{
    protected PDO $pdo;

    protected function setUp(): void
    {
        $this->pdo = Database::fromEnv(self::env());
        $this->dropAllTables();
    }

    /**
     * @return array<string, string>
     */
    protected static function env(): array
    {
        /** @var array<string, string> $env */
        $env = $_ENV;

        return $env;
    }

    private function dropAllTables(): void
    {
        $database = (string) $this->pdo->query('SELECT DATABASE()')->fetchColumn();

        // Trava de segurança: nunca apagar tabelas fora de um banco de testes.
        if (!str_ends_with($database, '_test')) {
            throw new RuntimeException(
                "Recusado: os testes só apagam tabelas de bancos *_test (banco atual: {$database})."
            );
        }

        /** @var list<string> $tables */
        $tables = $this->pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);

        $this->pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        foreach ($tables as $table) {
            $this->pdo->exec('DROP TABLE `' . str_replace('`', '``', $table) . '`');
        }
        $this->pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }
}
