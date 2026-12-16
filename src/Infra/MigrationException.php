<?php

declare(strict_types=1);

namespace App\Infra;

use RuntimeException;

/**
 * Falha ao aplicar migrations: nome de arquivo inválido ou erro de SQL.
 */
final class MigrationException extends RuntimeException
{
}
