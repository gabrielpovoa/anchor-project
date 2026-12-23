# Spec 04 — Registrar denúncia

- **Marco:** M2
- **Branches, nesta ordem:**
  1. `feature/report-tables`: tabelas `users`, `reports` e `report_status_history`
  2. `feature/crypto`: `App\Security\Crypto` e validação da `APP_KEY` (spec 12, antecipada pelo ADR 002)
  3. `feature/register-report`: formulário, validação, gravação e página de resultado
  4. `feature/rate-limit`: limite `report_submit` (o `RateLimiter` é definido na spec 05)
- **Requisitos:** RF-01, RNF-04 (troca do token), RNF-08 (campos 🔒), RNF-12 (`no-store`); regras de segurança 4, 5, 6, 7 e 11 do `CLAUDE.md`

## Objetivo

Qualquer pessoa, sem conta, registra uma denúncia em `/denunciar` e recebe **uma única vez** um protocolo e uma senha de acompanhamento. Nada no sistema liga a denúncia a quem a enviou, a não ser o que a própria pessoa escolher informar.

## Fora do escopo

- Anexos (RF-11, M4). O formulário ainda não tem campo de arquivo.
- Registro em `audit_logs` (tabela do M5). Quando ela existir, a criação da denúncia passa a ser registrada.
- Login e telas do painel (M3). A tabela `users` é criada agora só porque `reports` e `report_status_history` apontam para ela.
- Consulta por protocolo (spec 05).

---

## Parte 1 — Tabelas (`feature/report-tables`)

Uma migration por tabela, nesta ordem, porque cada uma aponta para a anterior:

| Arquivo | Tabela | Depende de |
| --- | --- | --- |
| `002_create_users.sql` | `users` | — |
| `003_create_reports.sql` | `reports` | `categories`, `users` |
| `004_create_report_status_history.sql` | `report_status_history` | `reports`, `users` |

Regras que valem para as três (spec técnica, seção 3):

- `ENGINE = InnoDB`, `utf8mb4`, collation `utf8mb4_0900_ai_ci`, igual a `categories`.
- Ids `INT UNSIGNED AUTO_INCREMENT`. Toda FK é `INT UNSIGNED` (o tipo precisa ser idêntico ao da coluna referenciada) e `ON DELETE RESTRICT`.
- Booleanos `TINYINT(1) NOT NULL`. Enums de domínio como `ENUM` no MySQL.
- Datas `DATETIME` em UTC (ver "Datas em UTC", abaixo).

### Tabela `users`

| Coluna | Tipo | Observação |
| --- | --- | --- |
| `id` | `INT UNSIGNED` PK | |
| `name` | `VARCHAR(100) NOT NULL` | |
| `email` | `VARCHAR(255) NOT NULL` | `UNIQUE`; a collation `_ai_ci` faz `Ana@x.com` e `ana@x.com` contarem como iguais |
| `password_hash` | `VARCHAR(255) NOT NULL` | Argon2id gera ~97 caracteres; 255 é a folga recomendada pela documentação do `password_hash` |
| `role` | `ENUM('admin','analyst','auditor') NOT NULL` | Sem `DEFAULT`: todo usuário é criado com o perfil escolhido de propósito |
| `is_active` | `TINYINT(1) NOT NULL DEFAULT 0` | Conta nasce inativa até um admin ativar |
| `created_at`, `updated_at` | `DATETIME NOT NULL` | |

### Tabela `reports`

| Coluna | Tipo | Observação |
| --- | --- | --- |
| `id` | `INT UNSIGNED` PK | Nunca exibido ao público |
| `protocol` | `CHAR(12) CHARACTER SET ascii COLLATE ascii_bin NOT NULL` | `UNIQUE`. `ascii`: 1 byte por caractere. `ascii_bin`: comparação exata, letra por letra |
| `access_key_hash` | `VARCHAR(255) NOT NULL` | Hash Argon2id da senha de acompanhamento |
| `category_id` | `INT UNSIGNED NOT NULL` | FK → `categories` |
| `status` | `ENUM('received','in_triage','investigating','awaiting_reporter','substantiated','unsubstantiated','archived') NOT NULL DEFAULT 'received'` | Os 7 status do PRD, seção 7 |
| `is_anonymous` | `TINYINT(1) NOT NULL DEFAULT 1` | Exceção consciente ao `DEFAULT 0`: na dúvida, a denúncia é anônima |
| `reporter_name` | `VARBINARY(1100) NULL` | 🔒 |
| `reporter_email` | `VARBINARY(1100) NULL` | 🔒 |
| `description` | `BLOB NOT NULL` | 🔒. Não é apagada na anonimização (Q4) |
| `occurred_on` | `DATE NULL` | Data aproximada do fato |
| `assigned_to` | `INT UNSIGNED NULL` | FK → `users`. `NULL` até um admin atribuir |
| `closed_at`, `anonymized_at` | `DATETIME NULL` | |
| `created_at`, `updated_at` | `DATETIME NOT NULL` | |

Índices: `UNIQUE(protocol)`; `(status, created_at)`; `(assigned_to, status)`; `(category_id)`. A justificativa de cada um está no `erd.md`.

**Restrição `CHECK` (anonimato garantido pelo banco):**

```sql
CONSTRAINT chk_reports_anonymous_has_no_identity
    CHECK (is_anonymous = 0 OR (reporter_name IS NULL AND reporter_email IS NULL))
```

A regra 7 diz que denúncia anônima não guarda identidade. A Action já garante isso, mas o `CHECK` é uma **segunda trava**: se um bug tentar gravar nome numa denúncia anônima, o MySQL recusa (erro 3819). Testado no MySQL 8.4 do projeto.

### Tabela `report_status_history`

| Coluna | Tipo | Observação |
| --- | --- | --- |
| `id` | `INT UNSIGNED` PK | |
| `report_id` | `INT UNSIGNED NOT NULL` | FK → `reports` |
| `from_status` | mesmo `ENUM` de `reports.status`, `NULL` | `NULL` só na criação |
| `to_status` | mesmo `ENUM`, `NOT NULL` | |
| `changed_by_type` | `ENUM('staff','reporter','system') NOT NULL` | Decisão Q1 |
| `changed_by` | `INT UNSIGNED NULL` | FK → `users` |
| `justification` | `VARCHAR(1000) NULL` | `NULL` na criação; obrigatória para a equipe (validado no M3) |
| `created_at` | `DATETIME NOT NULL` | |

Índice: `(report_id, created_at)`.

**Restrição `CHECK` (decisão Q1 no banco):**

```sql
CONSTRAINT chk_history_changed_by_only_for_staff
    CHECK ((changed_by_type = 'staff') = (changed_by IS NOT NULL))
```

Lê-se: "é da equipe" e "tem autor" são sempre verdadeiros juntos ou falsos juntos. A Q1 pedia a regra "na Action e coberta por teste"; o `CHECK` acrescenta a garantia no banco. Testado no MySQL 8.4 junto com a FK `ON DELETE RESTRICT`.

A tabela é **append-only** (spec técnica, seção 5): o Repository só terá `insert` e leituras.

### Datas em UTC

`created_at` e `updated_at` usam `DEFAULT CURRENT_TIMESTAMP` (e `updated_at` também `ON UPDATE CURRENT_TIMESTAMP`), para nenhuma Action precisar lembrar de preenchê-las.

O `CURRENT_TIMESTAMP` usa o fuso **da conexão**. O MySQL local está em UTC porque o `docker-compose.yml` passa `--default-time-zone=+00:00`, mas essa configuração não existe no MySQL da CI nem, necessariamente, em produção. Por isso a própria aplicação garante o fuso:

- `Database::fromEnv` passa `PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+00:00'"`. Esse comando roda automaticamente a cada conexão.
- Isso é uma mudança na spec 02, coberta por um teste novo no `DatabaseTest` (CA-07, abaixo).

---

## Parte 2 — Criptografia (`feature/crypto`)

Detalhada na spec 12 (`12-encryption.md`), escrita no início da branch. Resumo do que a Parte 3 usa:

- `Crypto::encrypt(string $plain): string` devolve `nonce || ciphertext` (`sodium_crypto_secretbox`, nonce aleatório de 24 bytes por valor).
- `Crypto::decrypt(string $stored): string` faz o inverso e lança exceção se o dado foi alterado.
- A `APP_KEY` é validada na subida da aplicação (spec técnica, seção 4). Chave ausente, inválida ou com tamanho diferente de 32 bytes impede a aplicação de subir.

---

## Parte 3 — Registro (`feature/register-report`)

### Rotas

| Método | Caminho | Faz |
| --- | --- | --- |
| `GET` | `/denunciar` | Mostra o formulário |
| `POST` | `/denunciar` | Valida, grava e mostra protocolo e senha |

### Formulário

| Campo (`name`) | Regra |
| --- | --- |
| `category_id` | Obrigatório. Id de uma categoria **ativa** |
| `description` | Obrigatório. De 30 a 10.000 caracteres (`mb_strlen`, depois de `trim`) |
| `occurred_on` | Opcional. Data `AAAA-MM-DD` válida e **não futura** |
| `is_anonymous` | `1` (sim) ou `0` (não). Marcado como "sim" por padrão |
| `reporter_name` | Opcional, até 100 caracteres. Só considerado se `is_anonymous = 0` |
| `reporter_email` | Opcional, até 255 caracteres, validado com `filter_var(..., FILTER_VALIDATE_EMAIL)`. Só considerado se `is_anonymous = 0` |
| `website` | **Honeypot**: campo oculto por CSS e fora da ordem de tabulação (`tabindex="-1"`, `autocomplete="off"`). Pessoas não o veem; robôs costumam preenchê-lo |
| `csrf_token` | Campo oculto com `Csrf::token()`, passado pelo controller ao template |

**Se a pessoa escolher "anônima"** e mesmo assim enviar nome ou e-mail (por exemplo, editando o HTML), esses valores são **descartados** antes de chegar à Action, e nunca são gravados.

### Validação

- Erros reexibem o formulário com status **422**, as mensagens de cada campo e os valores digitados (sempre com `e()`).
- O formulário de 422 também precisa de um token CSRF válido, para a pessoa poder corrigir e reenviar.
- **Honeypot preenchido:** nada é gravado e a resposta é um 422 com uma mensagem genérica ("Não foi possível registrar a denúncia. Tente de novo."), sem dizer o motivo.

### Protocolo e senha

- **Protocolo:** 12 caracteres, cada um escolhido com `random_int` no alfabeto `ABCDEFGHJKLMNPQRSTUVWXYZ23456789`. São 32 símbolos, sem `I`, `O`, `0` e `1`, que se confundem ao copiar à mão. Isso dá 32¹² ≈ 10¹⁸ combinações (60 bits).
- **Senha de acompanhamento:** 10 caracteres no mesmo alfabeto (50 bits). Guardada só como `password_hash(..., PASSWORD_ARGON2ID)` (regra 4), via `App\Security\PasswordHasher`.
- **Colisão de protocolo:** o `UNIQUE(protocol)` recusa um protocolo repetido. A Action gera outro e tenta de novo, até 3 vezes; na 4ª falha, erro 500. Com 60 bits, uma colisão é praticamente impossível, mas o código não pode depender da sorte.

### Gravação

- `RegisterReport` (`src/Domain/Report/Actions/`) recebe os dados já validados, gera protocolo e senha, criptografa os campos 🔒 com `Crypto` e chama o Repository.
- `ReportRepository::create()` grava, **numa única transação**, a linha em `reports` e a primeira linha em `report_status_history` (`from_status = NULL`, `to_status = 'received'`, `changed_by_type = 'reporter'`, `changed_by = NULL`). Ou as duas linhas existem, ou nenhuma.
- **Nunca são gravados:** IP, user agent ou id de sessão (regra 7). O id da denúncia **nunca** vai para a sessão (regra 11).

### Página de resultado

- É a **própria resposta do POST**, status 200, sem redirecionar (spec técnica, seção 8.3).
- Mostra protocolo e senha e avisa que a senha **não será exibida de novo**.
- Cabeçalho `Cache-Control: no-store` (RNF-12).
- Antes de responder, chama `Csrf::rotate()`. Um F5 reenvia o token antigo e recebe 419, sem criar denúncia duplicada.

---

## Parte 4 — Limite de envios (`feature/rate-limit`)

- Bucket `report_submit`: 3 envios a cada 10 minutos por origem. O 4º recebe **429**, e nada é gravado.
- A origem vira HMAC com `HMAC_KEY`; o IP nunca é guardado (RNF-06). Detalhes na spec 05.

---

## Critérios de aceite

### Parte 1 — Tabelas

| # | Critério | Teste |
| --- | --- | --- |
| CA-01 | As migrations criam `users`, `reports` e `report_status_history` | `MigratorTest` |
| CA-02 | Dois usuários com o mesmo e-mail (mesmo mudando maiúsculas) são recusados | `ReportTablesTest` |
| CA-03 | Uma denúncia nova sem `status` informado fica com `received` | `ReportTablesTest` |
| CA-04 | Denúncia com `category_id` inexistente é recusada (FK) | `ReportTablesTest` |
| CA-05 | Denúncia anônima com nome ou e-mail é recusada (`CHECK`) | `ReportTablesTest` |
| CA-06 | Histórico com `changed_by_type = 'staff'` sem `changed_by`, ou `reporter` com `changed_by`, é recusado (`CHECK`) | `ReportTablesTest` |
| CA-07 | A conexão usa o fuso UTC (`SELECT @@session.time_zone` devolve `+00:00`) | `DatabaseTest` |
| CA-08 | Não é possível apagar uma categoria que tem denúncia (`ON DELETE RESTRICT`) | `ReportTablesTest` |

### Parte 3 — Registro

| # | Critério | Teste |
| --- | --- | --- |
| CA-09 | O protocolo tem 12 caracteres, todos do alfabeto | `ProtocolGeneratorTest` |
| CA-10 | A senha tem 10 caracteres, todos do alfabeto | `ProtocolGeneratorTest` |
| CA-11 | A senha é guardada como hash Argon2id, e `password_verify` a aceita | `RegisterReportTest` |
| CA-12 | Descrição com menos de 30 ou mais de 10.000 caracteres → 422 | `ReportValidatorTest` |
| CA-13 | Categoria inexistente ou inativa → 422 | `ReportValidatorTest` |
| CA-14 | Data futura ou inválida → 422 | `ReportValidatorTest` |
| CA-15 | Denúncia anônima com nome e e-mail enviados → gravada sem nome e sem e-mail | `RegisterReportTest` |
| CA-16 | Denúncia registrada tem `status = received` e uma linha no histórico com `changed_by_type = reporter` | `ReportRepositoryTest` |
| CA-17 | Se a gravação do histórico falha, a denúncia também não é gravada (transação) | `ReportRepositoryTest` |
| CA-18 | Descrição, nome e e-mail gravados no banco não contêm o texto original | `ReportRepositoryTest` |
| CA-19 | Honeypot preenchido → 422 genérico e nada gravado | `ReportControllerTest` |
| CA-20 | A página de resultado tem `Cache-Control: no-store` | `ReportControllerTest` |
| CA-21 | Depois do registro, o token CSRF antigo deixa de valer | `ReportControllerTest` |
| CA-22 | `<script>` na descrição aparece como texto no formulário de 422 | `ReportControllerTest` |
| CA-23 | Nenhuma coluna de `reports` guarda IP, user agent ou id de sessão | Revisão do esquema (manual) |
| CA-24 | Atualizar a página de resultado (F5) → 419, sem denúncia nova | Manual (navegador) |

### Parte 4 — Limite

| # | Critério | Teste |
| --- | --- | --- |
| CA-25 | O 4º envio em 10 minutos → 429, e nada é gravado | `ReportControllerTest` |
| CA-26 | A tabela `rate_limits` não contém o IP | `RateLimiterTest` |

## Questões em aberto

- **Nomes de classes da Parte 3** (`ReportValidator`, `ProtocolGenerator`, `PasswordHasher`, `RegisterReport`): podem mudar quando a Parte 3 começar. Esta é a primeira funcionalidade com Validator e Action, e cada camada entra uma de cada vez (`CLAUDE.md`, modo de trabalho).
- **`composer audit` na CI:** a spec técnica (seção 9) prevê esse passo, mas ele ainda não está no `ci.yml`. Entra numa branch pequena, separada.
