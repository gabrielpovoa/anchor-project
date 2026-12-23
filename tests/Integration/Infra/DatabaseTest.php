<?php

declare(strict_types=1);

namespace Tests\Integration\Infra;

use PDO;
use PDOException;
use Tests\Integration\DatabaseTestCase;

/**
 * Spec 02, CA-01 a CA-04: opções seguras da conexão PDO.
 */
final class DatabaseTest extends DatabaseTestCase
{
    public function test_ca01_erros_de_sql_viram_excecao(): void
    {
        self::assertSame(PDO::ERRMODE_EXCEPTION, $this->pdo->getAttribute(PDO::ATTR_ERRMODE));

        $this->expectException(PDOException::class);
        $this->pdo->query('SELECT * FROM tabela_que_nao_existe');
    }

    public function test_ca02_usa_prepared_statements_reais(): void
    {
        self::assertFalse((bool) $this->pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES));

        // O payload clássico de injeção volta como texto comum: nunca vira SQL.
        $payload = "' OR 1=1 --";
        $stmt = $this->pdo->prepare('SELECT ? AS valor');
        $stmt->execute([$payload]);

        self::assertSame($payload, $stmt->fetchColumn());
    }

    public function test_ca03_usa_utf8mb4_e_guarda_emoji(): void
    {
        $charset = $this->pdo->query('SELECT @@character_set_connection')->fetchColumn();
        self::assertSame('utf8mb4', $charset);

        $this->pdo->exec('CREATE TEMPORARY TABLE texto (valor VARCHAR(50)) DEFAULT CHARSET = utf8mb4');
        $texto = 'Denúncia 🚨 recebida';
        $this->pdo->prepare('INSERT INTO texto (valor) VALUES (?)')->execute([$texto]);

        self::assertSame($texto, $this->pdo->query('SELECT valor FROM texto')->fetchColumn());
    }

    public function test_ca04_recusa_dois_comandos_no_mesmo_exec(): void
    {
        $this->expectException(PDOException::class);
        $this->pdo->exec('SELECT 1; SELECT 2');
    }

    public function test_spec04_ca07_conexao_usa_utc(): void
    {
        $timeZone = $this->pdo->query('SELECT @@session.time_zone')->fetchColumn();

        self::assertSame('+00:00', $timeZone);
    }
}
