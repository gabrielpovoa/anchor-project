<?php

declare(strict_types=1);

namespace App\Infra;

use App\Repository\MigrationRepository;
use PDOException;

/**
 * Aplica, em ordem de nome, os arquivos .sql ainda não aplicados (spec 02).
 * Decide o que rodar; quem executa SQL é o MigrationRepository.
 */
final class Migrator
{
    /** Ex.: 001_create_categories.sql */
    private const FILENAME_PATTERN = '/^\d{3}_[a-z0-9_]+\.sql$/';

    public function __construct(
        private readonly MigrationRepository $repository,
        private readonly string $directory,
    ) {
    }

    /**
     * @return list<string> Arquivos aplicados nesta execução
     */
    public function migrate(): array
    {
        $this->repository->ensureTable();
        $alreadyApplied = $this->repository->appliedFilenames();

        $applied = [];
        foreach ($this->filenames() as $filename) {
            if (in_array($filename, $alreadyApplied, true)) {
                continue;
            }

            $sql = (string) file_get_contents($this->directory . '/' . $filename);

            try {
                $this->repository->apply($filename, $sql);
            } catch (PDOException $e) {
                // Para no primeiro erro: as migrations seguintes não rodam.
                throw new MigrationException("Falha ao aplicar {$filename}: {$e->getMessage()}", 0, $e);
            }

            $applied[] = $filename;
        }

        return $applied;
    }

    /**
     * @return list<string> Nomes dos .sql da pasta, em ordem alfabética
     */
    private function filenames(): array
    {
        $paths = glob($this->directory . '/*.sql');
        if ($paths === false) {
            throw new MigrationException("Não foi possível ler a pasta {$this->directory}.");
        }

        $filenames = array_map('basename', $paths);
        sort($filenames, SORT_STRING);

        foreach ($filenames as $filename) {
            if (preg_match(self::FILENAME_PATTERN, $filename) !== 1) {
                throw new MigrationException(
                    "Nome de migration inválido: {$filename}. Use NNN_descricao.sql (ex.: 001_create_categories.sql)."
                );
            }
        }

        return $filenames;
    }
}
