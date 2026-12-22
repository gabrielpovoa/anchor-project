<?php

declare(strict_types=1);

namespace Tests\Integration\Infra;

use App\Infra\MigrationException;
use App\Infra\Migrator;
use App\Repository\MigrationRepository;
use PDO;
use PDOException;
use Tests\Integration\DatabaseTestCase;

/**
 * Spec 02, CA-05 a CA-11: runner de migrations.
 * Cada teste usa uma pasta temporária com arquivos .sql de exemplo.
 */
final class MigratorTest extends DatabaseTestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->directory = sys_get_temp_dir() . '/apito-migrations-' . bin2hex(random_bytes(4));
        mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory . '/*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->directory);
    }

    public function test_ca05_aplica_pendentes_em_ordem_de_nome(): void
    {
        // Criados fora de ordem de propósito.
        $this->writeMigration('002_create_b.sql', 'CREATE TABLE b (id INT)');
        $this->writeMigration('001_create_a.sql', 'CREATE TABLE a (id INT)');

        $applied = $this->migrator($this->directory)->migrate();

        self::assertSame(['001_create_a.sql', '002_create_b.sql'], $applied);
        self::assertTrue($this->tableExists('a'));
        self::assertTrue($this->tableExists('b'));
    }

    public function test_ca06_registra_cada_migration_aplicada(): void
    {
        $this->writeMigration('001_create_a.sql', 'CREATE TABLE a (id INT)');
        $this->writeMigration('002_create_b.sql', 'CREATE TABLE b (id INT)');

        $this->migrator($this->directory)->migrate();

        self::assertSame(['001_create_a.sql', '002_create_b.sql'], $this->recordedMigrations());
    }

    public function test_ca07_segunda_execucao_nao_reaplica_nada(): void
    {
        $this->writeMigration('001_create_a.sql', 'CREATE TABLE a (id INT)');
        $migrator = $this->migrator($this->directory);
        $migrator->migrate();

        self::assertSame([], $migrator->migrate());
        self::assertSame(['001_create_a.sql'], $this->recordedMigrations());
    }

    public function test_ca08_aplica_so_os_arquivos_novos(): void
    {
        $this->writeMigration('001_create_a.sql', 'CREATE TABLE a (id INT)');
        $migrator = $this->migrator($this->directory);
        $migrator->migrate();

        $this->writeMigration('002_create_b.sql', 'CREATE TABLE b (id INT)');

        self::assertSame(['002_create_b.sql'], $migrator->migrate());
    }

    public function test_ca09_erro_interrompe_e_nao_registra(): void
    {
        $this->writeMigration('001_create_a.sql', 'CREATE TABLE a (id INT)');
        $this->writeMigration('002_quebrada.sql', 'CREATE TABEL b (id INT)');
        $this->writeMigration('003_create_c.sql', 'CREATE TABLE c (id INT)');

        try {
            $this->migrator($this->directory)->migrate();
            self::fail('Era esperada uma exceção na migration 002.');
        } catch (MigrationException $e) {
            self::assertStringContainsString('002_quebrada.sql', $e->getMessage());
        }

        self::assertSame(['001_create_a.sql'], $this->recordedMigrations());
        self::assertFalse($this->tableExists('c'));
    }

    public function test_ca10_nome_fora_do_padrao_gera_erro(): void
    {
        $this->writeMigration('create_a.sql', 'CREATE TABLE a (id INT)');

        $this->expectException(MigrationException::class);
        $this->migrator($this->directory)->migrate();
    }

    public function test_ca11_migrations_do_projeto_criam_categories(): void
    {
        $this->migrator(dirname(__DIR__, 3) . '/database/migrations')->migrate();

        self::assertTrue($this->tableExists('categories'));

        // is_active começa em 1.
        $this->pdo->prepare('INSERT INTO categories (name) VALUES (?)')->execute(['Fraude']);
        self::assertSame(1, (int) $this->pdo->query('SELECT is_active FROM categories')->fetchColumn());

        // UNIQUE(name) sem diferenciar maiúsculas nem acentos.
        try {
            $this->pdo->prepare('INSERT INTO categories (name) VALUES (?)')->execute(['fráude']);
            self::fail('Era esperado erro de nome duplicado.');
        } catch (PDOException $e) {
            self::assertSame('23000', $e->getCode());
        }
    }

    public function test_spec04_ca01_migrations_do_projeto_criam_as_tabelas_da_denuncia(): void
    {
        $this->migrator(dirname(__DIR__, 3) . '/database/migrations')->migrate();

        self::assertTrue($this->tableExists('users'));
        self::assertTrue($this->tableExists('reports'));
        self::assertTrue($this->tableExists('report_status_history'));
    }

    private function migrator(string $directory): Migrator
    {
        return new Migrator(new MigrationRepository($this->pdo), $directory);
    }

    private function writeMigration(string $filename, string $sql): void
    {
        file_put_contents($this->directory . '/' . $filename, $sql);
    }

    private function tableExists(string $table): bool
    {
        // SHOW TABLES não aceita placeholder em prepared statement real; o information_schema aceita.
        $stmt = $this->pdo->prepare(
            'SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
        );
        $stmt->execute([$table]);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * @return list<string>
     */
    private function recordedMigrations(): array
    {
        /** @var list<string> $filenames */
        $filenames = $this->pdo->query('SELECT filename FROM migrations ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);

        return $filenames;
    }
}
