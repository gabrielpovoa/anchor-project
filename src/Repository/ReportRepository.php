<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;
use Throwable;

final class ReportRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * Grava a denúncia e a primeira linha do histórico. Nome, e-mail e descrição já chegam cifrados.
     */
    public function create(
        string $protocol,
        string $accessKeyHash,
        int $categoryId,
        bool $isAnonymous,
        ?string $reporterName,
        ?string $reporterEmail,
        string $description,
        ?string $occurredOn,
    ): int {
        $this->pdo->beginTransaction();

        try {
            $this->pdo->prepare(
                'INSERT INTO reports (protocol, access_key_hash, category_id, is_anonymous,'
                . ' reporter_name, reporter_email, description, occurred_on)'
                . ' VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                $protocol,
                $accessKeyHash,
                $categoryId,
                $isAnonymous ? 1 : 0,
                $reporterName,
                $reporterEmail,
                $description,
                $occurredOn,
            ]);
            $reportId = (int) $this->pdo->lastInsertId();

            $this->pdo->prepare(
                'INSERT INTO report_status_history (report_id, from_status, to_status, changed_by_type)'
                . " VALUES (?, NULL, 'received', 'reporter')"
            )->execute([$reportId]);

            $this->pdo->commit();
        } catch (Throwable $e) {
            // Desfaz a denúncia já inserida: ou as duas linhas existem, ou nenhuma (spec 04).
            $this->pdo->rollBack();
            throw $e;
        }

        return $reportId;
    }
}
