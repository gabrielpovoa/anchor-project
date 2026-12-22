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

    public function test_ca03_denuncia_nova_comeca_como_received(): void
    {
        $categoryId = $this->insertCategory();
        $reportId = $this->insertReport($categoryId);

        $stmt = $this->pdo->prepare('SELECT status FROM reports WHERE id = ?');
        $stmt->execute([$reportId]);
        $status = $stmt->fetchColumn();

        self::assertSame('received', $status);
    }

    public function test_ca04_categoria_inexistente_e_recusada(): void
    {
        $this->expectException(PDOException::class);
        $this->expectExceptionMessage('fk_reports_category');

        $this->insertReport(999);
    }

    private function insertUser(string $email): void
    {
        $this->pdo->prepare(
            'INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)'
        )->execute(['Ana', $email, 'hash-falso', 'analyst']);
    }

    private function insertCategory(): int
    {
        $this->pdo->prepare('INSERT INTO categories (name) VALUES (?)')->execute(['Fraude']);

        return (int) $this->pdo->lastInsertId();
    }

    private function insertReport(int $categoryId): int
    {
        $this->pdo->prepare(
            'INSERT INTO reports (protocol, access_key_hash, category_id, description) VALUES (?, ?, ?, ?)'
        )->execute(['ABCDEFGHJKLM', 'hash-falso', $categoryId, 'descrição de teste']);

        return (int) $this->pdo->lastInsertId();
    }
}
