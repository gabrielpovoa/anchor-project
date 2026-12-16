<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

/**
 * Acesso à tabela "migrations" e execução dos arquivos de migration (spec 02).
 */
final class MigrationRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * O runner precisa da tabela antes de aplicar qualquer migration,
     * por isso ela é criada aqui e não num arquivo .sql.
     */
    public function ensureTable(): void
    {
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS migrations (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                filename VARCHAR(255) NOT NULL,
                applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uq_migrations_filename (filename)
            ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci'
        );
    }

    /**
     * @return list<string>
     */
    public function appliedFilenames(): array
    {
        /** @var list<string> $filenames */
        $filenames = $this->pdo->query('SELECT filename FROM migrations ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);

        return $filenames;
    }

    /**
     * Executa o SQL do arquivo e, só se der certo, registra o nome.
     */
    public function apply(string $filename, string $sql): void
    {
        $this->pdo->exec($sql);

        $stmt = $this->pdo->prepare('INSERT INTO migrations (filename) VALUES (?)');
        $stmt->execute([$filename]);
    }
}
