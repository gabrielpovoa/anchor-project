<?php

declare(strict_types=1);

namespace Tests\Integration\Repository;

use App\Infra\Migrator;
use App\Repository\MigrationRepository;
use App\Repository\ReportRepository;
use App\Security\Crypto;
use PDO;
use PDOException;
use Tests\Integration\DatabaseTestCase;

/**
 * Spec 04, CA-16 a CA-18: a gravação da denúncia.
 */
final class ReportRepositoryTest extends DatabaseTestCase
{
    private ReportRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $migrations = dirname(__DIR__, 3) . '/database/migrations';
        (new Migrator(new MigrationRepository($this->pdo), $migrations))->migrate();

        $this->repository = new ReportRepository($this->pdo);
    }

    public function test_ca16_denuncia_nasce_received_com_historico_do_denunciante(): void
    {
        $reportId = $this->createReport();

        $stmt = $this->pdo->prepare('SELECT status FROM reports WHERE id = ?');
        $stmt->execute([$reportId]);
        self::assertSame('received', $stmt->fetchColumn());

        $stmt = $this->pdo->prepare(
            'SELECT from_status, to_status, changed_by_type, changed_by FROM report_status_history WHERE report_id = ?'
        );
        $stmt->execute([$reportId]);
        self::assertSame(
            [['from_status' => null, 'to_status' => 'received', 'changed_by_type' => 'reporter', 'changed_by' => null]],
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    public function test_ca17_falha_no_historico_nao_deixa_denuncia_gravada(): void
    {
        // Sem a tabela do histórico, o segundo INSERT falha depois de o primeiro já ter rodado.
        $this->pdo->exec('DROP TABLE report_status_history');

        try {
            $this->createReport();
            self::fail('A gravação deveria ter falhado sem a tabela do histórico.');
        } catch (PDOException) {
            // Esperado: o histórico não pôde ser gravado.
        }

        self::assertSame(0, $this->pdo->query('SELECT COUNT(*) FROM reports')->fetchColumn());
    }

    public function test_ca18_campos_cifrados_saem_do_banco_intactos_e_sem_texto_aberto(): void
    {
        $crypto = new Crypto(random_bytes(SODIUM_CRYPTO_SECRETBOX_KEYBYTES));
        $plain = [
            'reporter_name' => 'José da Silva',
            'reporter_email' => 'jose@exemplo.com',
            'description' => 'Desvio de verba na licitação 🚨',
        ];

        $reportId = $this->createReport(
            isAnonymous: false,
            reporterName: $crypto->encrypt($plain['reporter_name']),
            reporterEmail: $crypto->encrypt($plain['reporter_email']),
            description: $crypto->encrypt($plain['description']),
        );

        $stmt = $this->pdo->prepare('SELECT reporter_name, reporter_email, description FROM reports WHERE id = ?');
        $stmt->execute([$reportId]);
        /** @var array{reporter_name: string, reporter_email: string, description: string} $row */
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        foreach ($plain as $column => $text) {
            self::assertStringNotContainsString($text, $row[$column]);
            self::assertSame($text, $crypto->decrypt($row[$column]));
        }
    }

    private function createReport(
        bool $isAnonymous = true,
        ?string $reporterName = null,
        ?string $reporterEmail = null,
        string $description = 'descrição já cifrada',
    ): int {
        $this->pdo->prepare('INSERT INTO categories (name) VALUES (?)')->execute(['Fraude']);

        return $this->repository->create(
            protocol: 'ABCDEFGHJKLM',
            accessKeyHash: 'hash-falso',
            categoryId: (int) $this->pdo->lastInsertId(),
            isAnonymous: $isAnonymous,
            reporterName: $reporterName,
            reporterEmail: $reporterEmail,
            description: $description,
            occurredOn: null,
        );
    }
}
