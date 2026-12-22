<?php

declare(strict_types=1);

namespace Tests\Integration\Infra;

use App\Infra\Migrator;
use App\Repository\MigrationRepository;
use PDOException;
use Tests\Integration\DatabaseTestCase;

/**
 * Spec 04, CA-02 a CA-08: as travas do banco nas tabelas da denúncia.
 */
final class ReportTablesTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $migrations = dirname(__DIR__, 3) . '/database/migrations';
        (new Migrator(new MigrationRepository($this->pdo), $migrations))->migrate();
    }

    public function test_ca02_email_repetido_e_recusado(): void
    {
        $this->insertUser('ana@exemplo.com');

        $this->expectException(PDOException::class);
        $this->expectExceptionMessage('uq_users_email');

        $this->insertUser('ANA@exemplo.com');
    }

    private function insertUser(string $email): void
    {
        $this->pdo->prepare(
            'INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)'
        )->execute(['Ana', $email, 'hash-falso', 'analyst']);
    }
}
