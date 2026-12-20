# Spec 02 — Conexão PDO e migrations

- **Marco:** M1
- **Branch:** `feature/migrations`
- **Requisitos:** RNF-01 (parte da conexão), estrutura de dados da seção 6 do PRD

## Objetivo

1. Uma única forma de abrir conexão com o banco, já com as opções seguras.
2. Um comando (`bin/migrate.php`) que aplica, em ordem, os arquivos `.sql` ainda não aplicados e registra cada um na tabela `migrations`.
3. A primeira migration: tabela `categories`.
4. Duas categorias de teste para a demo: "Assédio moral" e "Fraude".

## Fora do escopo

- Demais tabelas (uma migration por vez, nas próximas specs).
- `bin/seed.php` (por ora o seed é aplicado com o cliente `mysql`; o script vem depois).
- Desfazer migrations (*rollback*): corrige-se com uma nova migration (spec técnica, seção 3).

## Decisões

### Conexão (`src/Infra/Database.php`)

`Database::fromEnv(array $env): PDO` lê `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` e abre a conexão com:

| Opção | Valor | Por quê |
| --- | --- | --- |
| DSN `charset` | `utf8mb4` | `utf8` do MySQL só guarda até 3 bytes por caractere; emoji e alguns ideogramas quebram |
| `ATTR_ERRMODE` | `ERRMODE_EXCEPTION` | Erro de SQL vira exceção em vez de `false` silencioso |
| `ATTR_EMULATE_PREPARES` | `false` | O MySQL recebe o SQL e os parâmetros **separados** (prepared statement real); a entrada do usuário nunca vira parte do texto SQL |
| `ATTR_DEFAULT_FETCH_MODE` | `FETCH_ASSOC` | Linhas como `['coluna' => valor]`, sem os índices numéricos duplicados |
| `MYSQL_ATTR_MULTI_STATEMENTS` | `false` | Um `query`/`exec` executa um único comando. Se um dia houver uma injeção de SQL, ela não consegue emendar `; DROP TABLE ...` |

**Pasta nova `src/Infra/`:** guarda infraestrutura que não é regra de negócio nem acesso a uma tabela (conexão, runner de migrations). Atualizar a seção 10 do PRD.

### Migrations

- **Arquivos:** `database/migrations/NNN_descricao.sql` (três dígitos, minúsculas, `_`). Um nome fora desse padrão é **erro**, não é ignorado, para um arquivo mal nomeado não passar despercebido.
- **Um comando SQL por arquivo.** Consequência direta de `MULTI_STATEMENTS = false`, e também mais seguro: no MySQL, `CREATE`/`ALTER` não podem ser desfeitos por transação (fazem *commit* implícito). Com um comando por arquivo, cada migration ou aplica inteira ou falha inteira.
- **Ordem:** alfabética pelo nome do arquivo (por isso o número com zeros à esquerda).
- **Falha:** a execução para no primeiro erro; a migration que falhou **não** é registrada, e as seguintes não rodam. O comando sai com código diferente de 0.
- **Tabela `migrations`:** criada pelo próprio runner (`CREATE TABLE IF NOT EXISTS`), porque ele precisa dela antes de aplicar qualquer arquivo.
- **Camadas:** a regra "SQL só em Repository" vale aqui também.
  - `App\Repository\MigrationRepository`: cria a tabela `migrations`, lista as aplicadas e aplica um arquivo (executa o SQL e registra o nome).
  - `App\Infra\Migrator`: lê a pasta, valida nomes, decide o que falta e chama o Repository. Não toca no PDO.
  - `bin/migrate.php`: só monta os objetos, chama o `Migrator` e imprime o resultado.

### Tabela `categories`

```sql
id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
name       VARCHAR(100) NOT NULL, UNIQUE
is_active  TINYINT(1) NOT NULL DEFAULT 1
```

- `is_active` começa em `1`: categoria criada já fica disponível (exceção consciente ao padrão `DEFAULT 0` da spec técnica).
- Com a collation `utf8mb4_0900_ai_ci`, o `UNIQUE(name)` não diferencia maiúsculas nem acentos: "Fraude", "fraude" e "Fráude" contam como a mesma categoria.

### Seed

`database/seeds/001_categories.sql`, idempotente (rodar duas vezes não duplica nem dá erro).

### Banco de testes

- Testes de integração usam o banco **`apito_test`**, nunca o `apito`.
- Criado por `docker/mysql/init/01-create-test-db.sh`, que o MySQL executa na primeira inicialização. Como o volume atual já existe, roda-se o script uma vez à mão.
- **Trava de segurança:** o helper de testes que apaga tabelas recusa rodar se o nome do banco não terminar em `_test`.

### Composer

Criado o `composer.json` com autoload PSR-4 (`App\` → `src/`, `Tests\` → `tests/`) e só as dependências já permitidas pelo `CLAUDE.md`: `vlucas/phpdotenv`; dev `phpunit/phpunit`, `phpstan/phpstan`.

## Critérios de aceite

| # | Critério | Teste |
| --- | --- | --- |
| CA-01 | A conexão usa `ERRMODE_EXCEPTION` | `DatabaseTest` |
| CA-02 | A conexão usa prepared statements reais | `DatabaseTest` |
| CA-03 | A conexão usa `utf8mb4` e guarda emoji sem perda | `DatabaseTest` |
| CA-04 | Dois comandos num mesmo `exec` são recusados | `DatabaseTest` |
| CA-05 | Migrations pendentes são aplicadas em ordem de nome | `MigratorTest` |
| CA-06 | Cada migration aplicada fica registrada em `migrations` | `MigratorTest` |
| CA-07 | Rodar de novo não reaplica nada | `MigratorTest` |
| CA-08 | Só os arquivos novos são aplicados numa segunda execução | `MigratorTest` |
| CA-09 | Uma migration com erro interrompe a execução e não é registrada | `MigratorTest` |
| CA-10 | Nome de arquivo fora do padrão gera erro | `MigratorTest` |
| CA-11 | As migrations do projeto criam `categories` com `UNIQUE(name)` | `MigratorTest` |
| CA-12 | `bin/migrate.php` aplica as migrations no banco `apito` e, rodado de novo, informa que não há pendentes | Manual |
| CA-13 | Após o seed, `categories` tem "Assédio moral" e "Fraude"; rodar o seed de novo não duplica | Manual |
