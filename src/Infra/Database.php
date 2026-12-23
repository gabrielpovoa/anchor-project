<?php

declare(strict_types=1);

namespace App\Infra;

use PDO;

/**
 * Único lugar que abre conexão com o banco (spec 02).
 * Toda conexão sai daqui com as mesmas opções seguras.
 */
final class Database
{
    /**
     * @param array<string, string> $env Variáveis DB_* (normalmente $_ENV, carregado do .env)
     */
    public static function fromEnv(array $env): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $env['DB_HOST'],
            $env['DB_PORT'],
            $env['DB_NAME'],
        );

        return new PDO($dsn, $env['DB_USER'], $env['DB_PASSWORD'], [
            // Erro de SQL vira exceção, em vez de um "false" fácil de ignorar.
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            // Prepared statement real: SQL e parâmetros chegam separados ao MySQL.
            PDO::ATTR_EMULATE_PREPARES => false,
            // Linhas como ['coluna' => valor], sem índices numéricos duplicados.
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Um comando por chamada: uma injeção não consegue emendar "; DROP TABLE ...".
            PDO::MYSQL_ATTR_MULTI_STATEMENTS => false,
            // Datas em UTC em qualquer servidor, sem depender da configuração do MySQL (spec 04).
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+00:00'",
        ]);
    }
}
