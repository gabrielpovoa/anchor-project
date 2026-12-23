# Especificação técnica — Apito

> Marco M0. Este documento traduz o [PRD](PRD.md) (o **quê**) em decisões técnicas (o **como**).
> O PRD continua sendo a fonte dos requisitos; aqui não repetimos critérios de aceite, só os referenciamos.
> Cada funcionalidade terá depois sua spec curta em `docs/specs/` (ver seção 10).

## 1. Glossário

| Termo | Significado |
| --- | --- |
| Denúncia (`report`) | Relato registrado pelo denunciante |
| Protocolo | Identificador público da denúncia, 12 caracteres |
| Senha de acompanhamento (`access_key`) | Segredo de 10 caracteres entregue uma única vez; no banco só o hash |
| Equipe (`staff`) | Usuários com conta: `admin`, `analyst`, `auditor` |
| Origem | Quem faz a requisição pública; no rate limit vira um HMAC, nunca um IP guardado |
| Campo 🔒 | Campo criptografado pela aplicação com libsodium antes de ir ao banco |

## 2. Arquitetura

### 2.1 Camadas

```
HTTP  ──▶  public/index.php ──▶ Middleware ──▶ Router ──▶ Controller
                                                            │  valida entrada (Validator)
                                                            │  pergunta à Policy
                                                            ▼
                                                          Action  ──▶ Repository ──▶ MySQL (PDO)
                                                            │
                                                            └──▶ AuditLogger
Controller ◀── resultado ── Action
Controller ──▶ View (template + e()) ──▶ Response
```

| Camada | Pasta | Pode depender de | Não pode |
| --- | --- | --- | --- |
| Front controller | `public/index.php` | tudo (monta as dependências) | ter regra de negócio |
| Middleware | `src/Http/Middleware/` | Security, Request/Response | acessar banco direto |
| Controller | `src/Http/Controllers/` | Validator, Policy, Action, View | ter SQL ou regra de negócio |
| Action | `src/Domain/**/Actions/` | Repository, AuditLogger, Crypto, enums | conhecer `$_POST`, sessão ou HTML |
| Repository | `src/Repository/` | PDO | decidir regra de negócio |
| Policy | `src/Policy/` | entidades do domínio | consultar banco (recebe os dados prontos) |
| View | `src/View/`, `templates/` | `e()` | chamar Repository |

**Por quê:** cada camada tem um motivo único para mudar. Se um bug for de SQL, só olhamos `Repository`; se for de permissão, só `Policy`. Também facilita testes: Actions e Policies são testáveis sem HTTP e sem banco.

### 2.2 Ciclo de uma requisição

1. Nginx encaminha tudo que não é arquivo estático para `public/index.php`.
2. O front controller inclui `config/bootstrap.php`, que carrega `.env` (phpdotenv), valida a configuração (seção 4), configura erros e cria as dependências à mão (sem container de injeção).
3. Middlewares em ordem fixa: **cabeçalhos de segurança → sessão → CSRF (só POST) → autenticação (só `/painel/*`)**.
4. O Router casa método + caminho com uma tabela de rotas declarada em um único arquivo (`config/routes.php`), com parâmetros `{id}` validados como inteiro.
5. O Controller valida a entrada, chama a Policy (no painel) e a Action, e devolve uma `Response`.
6. Exceções não tratadas viram página de erro genérica (500) e uma linha de log **sem dados pessoais**.

**Por quê sem container de DI:** o grafo de objetos é pequeno; montá-lo à mão em um arquivo deixa explícito quem depende de quem, o que é didático. Se crescer demais, revisamos em um ADR.

### 2.3 Códigos HTTP usados

| Código | Quando |
| --- | --- |
| 200 / 302 | Sucesso; POST bem-sucedido redireciona (padrão PRG), **exceto** o registro de denúncia (ver 8.3) |
| 403 | Policy negou acesso |
| 404 | Rota ou recurso inexistente |
| 419 | Token CSRF ausente ou inválido (convenção não oficial, adotada pelo PRD) |
| 422 | Validação falhou (o formulário é reexibido com erros) |
| 429 | Rate limit excedido |
| 500 | Erro inesperado, mensagem genérica |

## 3. Convenções

- `declare(strict_types=1)` em todo arquivo; PSR-4 (`App\` → `src/`), PSR-12.
- Código, classes, tabelas e colunas em inglês; textos para o usuário, comentários e docs em português.
- **Datas:** colunas `DATETIME` gravadas sempre em **UTC**; conversão para `America/Sao_Paulo` só na exibição. *Por quê:* `TIMESTAMP` do MySQL tem limite em 2038 e converte fuso implicitamente, o que confunde.
- **Ids:** `INT UNSIGNED AUTO_INCREMENT`. Ids sequenciais só aparecem no painel, sempre atrás de Policy; o público só vê o protocolo.
- **Booleanos:** `TINYINT(1)` com `NOT NULL DEFAULT 0`.
- **Enums de domínio** (`status`, `role`, `author_type`): `ENUM` no MySQL **e** enum PHP. *Por quê:* o banco garante o valor mesmo se alguém errar no código; o custo (adicionar um valor exige migration) é aceitável, pois mudar o fluxo de status deve ser uma decisão registrada.
- **Migrations:** arquivos `.sql` numerados (`001_create_users.sql`), aplicados em ordem por `bin/migrate.php`, que registra cada um na tabela `migrations`. Migrations nunca são editadas depois de aplicadas; corrige-se com uma nova.

## 4. Configuração (`.env`)

| Variável | Uso |
| --- | --- |
| `APP_ENV` | `local`, `test` ou `production` (controla `display_errors`) |
| `APP_URL` | URL base, usada em redirecionamentos |
| `APP_KEY` | Chave de 32 bytes (base64) para `sodium_crypto_secretbox` (campos 🔒) |
| `HMAC_KEY` | Chave de 32 bytes (base64) para o HMAC do rate limit |
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` | Conexão PDO |
| `DB_ROOT_PASSWORD` | Usada só pelo contêiner do MySQL na criação do banco; a aplicação nunca conecta como root |
| `RETENTION_DAYS` | Dias até anonimizar denúncias encerradas (padrão 365) |

**Por quê duas chaves:** separar a chave de criptografia da chave de HMAC evita que vazar uma comprometa o outro uso. O repositório terá só `.env.example`; `.env` fica no `.gitignore`.

**Geração das chaves:** cada uma com `random_bytes(32)`, em base64:

```bash
docker compose exec app php -r 'echo base64_encode(random_bytes(32)), PHP_EOL;'
```

**Validação no bootstrap:** `config/bootstrap.php` decodifica `APP_KEY` e `HMAC_KEY` com `base64_decode($valor, true)` (modo estrito) e **recusa subir a aplicação** (exceção e saída com erro) se alguma estiver ausente, não for base64 válido ou não tiver exatamente 32 bytes (`SODIUM_CRYPTO_SECRETBOX_KEYBYTES`). *Por quê:* uma chave vazia ou curta não pode passar despercebida e virar dado "criptografado" com chave fraca; é melhor falhar alto na subida.

## 5. Modelo de dados

O diagrama e a justificativa de cada índice estão em [`erd.md`](erd.md). Decisões complementares:

- **Campos 🔒** são guardados como `nonce (24 bytes) || ciphertext`. O ciphertext tem 16 bytes a mais (MAC) que o texto. Por isso:
  - `reporter_name`, `reporter_email`, `original_name`: `VARBINARY(1100)` (255 caracteres × até 4 bytes + 40).
  - `description`, `body`: `BLOB` (até 64 KB; 10.000 caracteres × 4 bytes + 40 cabe com folga).
- Campos 🔒 **não são pesquisáveis** pelo banco (nem `LIKE`, nem índice). Isso é aceito: nenhum RF exige busca por nome, e-mail ou texto.
- `report_status_history` e `audit_logs` são **append-only**: o Repository dessas tabelas só tem métodos `insert` e de leitura. Como reforço opcional, o usuário MySQL da aplicação pode não ter `UPDATE`/`DELETE` nelas (a decidir no M5).
- `audit_logs.subject_id` **não tem FK**, porque aponta para tabelas diferentes conforme `subject_type` (relação polimórfica).
- Anonimização (RF-15) zera `reporter_name`, `reporter_email` e `body` (por isso esses campos aceitam `NULL`) e preenche `anonymized_at`.

## 6. Fluxo de status

Implementado como enum PHP `App\Domain\Report\ReportStatus` com:

- `canTransitionTo(self $to): bool` — único lugar com o mapa da seção 7 do PRD;
- `isFinal(): bool` — `substantiated`, `unsubstantiated`, `archived`.

A Action `ChangeStatus` é o único caminho para mudar status. Ela, em **uma transação**: verifica a transição, atualiza `reports.status` (e `closed_at` se final), insere em `report_status_history` e registra em `audit_logs`. As Actions `AssignReport` (RF-08) e `ReplyAsReporter` (RF-03) reutilizam `ChangeStatus` em vez de alterar o status por conta própria.

## 7. Segurança: onde cada controle mora

| RNF | Implementação | Onde | Teste (PRD) |
| --- | --- | --- | --- |
| 01 | PDO com `ATTR_EMULATE_PREPARES=false`, `ERRMODE_EXCEPTION`; `ORDER BY` só por whitelist | `src/Repository/` | `' OR 1=1 --` retorna vazio |
| 02 | Policy chamada em todo Controller do painel | `src/Policy/` | Analista A → 403 na denúncia de B |
| 03 | `e()` + CSP sem `unsafe-inline` para scripts | `src/View/`, middleware | `<script>` vira texto |
| 04 | Token por sessão (`random_bytes(32)`), comparado com `hash_equals` | `src/Security/Csrf.php` | POST sem token → 419 |
| 05 | Cookie `HttpOnly`, `Secure`, `SameSite=Lax`; `session_regenerate_id(true)` no login | middleware de sessão | Id muda após login |
| 06 | `hash_hmac('sha256', origem, HMAC_KEY)`; janela fixa via `INSERT … ON DUPLICATE KEY UPDATE` | `src/Security/RateLimiter.php` | 6ª tentativa → 429 |
| 07 | Só JPG/PNG via `finfo`, limite de tamanho, nome `bin2hex(random_bytes(16))`, GD regrava toda imagem | `src/Service/FileStorage.php` | `.php` renomeado → recusado; PDF → recusado |
| 08 | `sodium_crypto_secretbox` com nonce aleatório por valor | `src/Security/Crypto.php` | Banco não contém o texto |
| 09 | `display_errors=Off` fora de `local`; logger que recebe só ids e códigos | `docker/php.ini`, bootstrap | — |
| 10 | Cabeçalhos fixos em todas as respostas | middleware | Resposta contém os cabeçalhos |
| 11 | `log_format` do Nginx sem `$remote_addr` e `access.format` do FPM sem `%R` nas rotas públicas | `docker/nginx.conf`, config do FPM | Log não contém o IP do cliente |
| 12 | `Cache-Control: no-store` nas respostas com protocolo ou senha | Controllers do registro e do acompanhamento | Cabeçalho presente |

**Detalhe na consulta por protocolo (RF-02):** se o protocolo não existir, a aplicação ainda executa `password_verify` contra um hash fixo. *Por quê:* sem isso, a resposta para protocolo inexistente seria mais rápida, e um atacante poderia descobrir protocolos válidos medindo o tempo (ataque de temporização).

O hash fixo precisa ter **o mesmo algoritmo e os mesmos parâmetros** dos hashes reais (Argon2id, mesmos `memory_cost`, `time_cost` e `threads`); se o custo for diferente, o tempo também será. Por isso:

- ele é gerado uma vez pelo próprio `App\Security\PasswordHasher` (a mesma função que gera os hashes verdadeiros) e guardado como constante em `PasswordHasher`;
- **não** é gerado a cada requisição: no PHP-FPM cada requisição começa do zero, então gerar o hash na hora somaria um `password_hash` ao `password_verify`, e o caminho "protocolo inexistente" ficaria *mais lento*, o que também vaza informação;
- um teste unitário garante que `password_needs_rehash($hashFixo, ...)` com os parâmetros atuais retorna `false`. Se alguém mudar o custo do Argon2id e esquecer de regenerar o hash fixo, o teste quebra.

**Tailwind via CDN e CSP:** a CSP precisará liberar o domínio do CDN em `script-src`. Fica anotado como risco (ver seção 11).

## 8. Privacidade por design

### 8.1 O que é guardado

| Dado | Anônima | Identificada | Criptografado | Apagado na anonimização |
| --- | --- | --- | --- | --- |
| Categoria, datas, status | sim | sim | não | não |
| Descrição | sim | sim | 🔒 | não* |
| Nome, e-mail | não | opcional | 🔒 | sim |
| Mensagens (corpo) | sim | sim | 🔒 | sim |
| Anexos (só JPG/PNG, sem EXIF) | opcional | opcional | nome original 🔒 | sim (arquivo e registro) |
| IP, user agent, id de sessão | **nunca** | **nunca** | — | — |

\* O PRD não manda apagar a descrição. Ver questão Q4.

### 8.2 Onde o IP poderia vazar (e como evitamos)

O IP não pode ser gravado "em lugar nenhum", o que vai além do banco:

- **Logs de acesso do Nginx e do PHP-FPM (RNF-11):** por padrão gravam o IP de toda requisição. Nas rotas públicas, o Nginx usa um `log_format` sem `$remote_addr` e o FPM um `access.format` sem `%R`. A implementar no M1.
- **Logs do PHP:** o logger da aplicação nunca recebe IP de requisições públicas.
- **Rate limit:** só o HMAC, e com `expires_at` curto; a rotina RF-16 apaga os vencidos.
- **Cabeçalhos `X-Forwarded-For`:** ignorados; a origem é sempre `REMOTE_ADDR` (não confiamos em cabeçalhos que o cliente pode forjar).
- **`audit_logs.ip_address`:** só preenchido para ações da equipe.

### 8.3 Sessão na área pública

A área pública precisa de sessão para o token CSRF, mas a sessão **nunca recebe** id de denúncia, protocolo ou senha. Por isso o registro de denúncia mostra protocolo e senha **na própria resposta do POST** (sem redirecionar e sem guardar em "flash").

Essa página tem dois cuidados:

1. **`Cache-Control: no-store`**, para a senha não ficar no cache do navegador nem reaparecer pelo botão Voltar.
2. **Troca do token CSRF logo após um registro bem-sucedido.** Sem o redirecionamento do padrão PRG, atualizar a página faria o navegador reenviar o formulário e criar uma denúncia duplicada. Com o token trocado, o reenvio chega com o token antigo e cai em 419.
   - A página de 419 traz uma mensagem amigável e genérica ("Este formulário expirou ou já foi enviado. Volte e tente de novo."), sem confirmar se uma denúncia foi criada.
   - Efeito colateral aceito: outras abas abertas na mesma sessão também recebem 419 no próximo envio.

## 9. Estratégia de testes

- **Unitários** (`tests/Unit/`): `ReportStatus`, Validator, Policies, Actions (com Repositories falsos escritos à mão), `Crypto`, `Csrf`, gerador de protocolo.
- **Integração** (`tests/Integration/`): Repositories contra um banco `apito_test`, recriado com as migrations; cada teste roda dentro de uma transação desfeita no fim.
- **Segurança:** cada linha da tabela da seção 7 tem ao menos um teste com o nome do RNF (ex.: `test_rnf01_sql_injection_returns_empty`).
- Fluxo: testes escritos a partir dos critérios de aceite **antes** da implementação.
- CI (GitHub Actions): PHPUnit, PHPStan nível 6, `composer audit`.

## 10. Specs por funcionalidade (a escrever)

| Marco | Arquivo em `docs/specs/` | Cobre |
| --- | --- | --- |
| M1 | `00-docker.md` | Ambiente Docker: PHP-FPM, Nginx, MySQL (RNF-09 parcial, RNF-11) |
| M1 | `01-base-http.md` | Router, Request/Response, middlewares, cabeçalhos (RNF-03, 10) |
| M1 | `02-database-migrations.md` | PDO, `bin/migrate.php` (RNF-01) |
| M1 | `03-session-csrf.md` | Sessão e CSRF (RNF-04, 05) |
| M2 | `04-register-report.md` | RF-01 |
| M2 | `05-track-report.md` | RF-02, rate limit (RNF-06) |
| M2 | `06-privacy-page.md` | RF-04 |
| M3 | `07-login.md` | RF-05 |
| M3 | `08-list-and-detail.md` | RF-06, RF-07 |
| M3 | `09-assign-and-status.md` | RF-08, RF-09 |
| M4 | `10-messages.md` | RF-03, RF-10 |
| M4 | `11-attachments.md` | RF-11 (RNF-07) |
| M2 | `12-encryption.md` | RNF-08 (antecipada para o M2, ver ADR 002) |
| M5 | `13-audit.md` | RF-13 |
| M5 | `14-retention.md` | RF-15, RF-16 |
| M6 | `15-admin.md` | RF-12, RF-14 |

## 11. Questões em aberto e riscos

Precisam de decisão antes do marco indicado.

| # | Questão | Proposta | Marco |
| --- | --- | --- | --- |
| ~~Q1~~ | ~~`changed_by = NULL` não distingue denunciante de sistema.~~ | **Decidido:** coluna `changed_by_type ENUM('staff','reporter','system')`; `changed_by` preenchido só quando `staff` (regra garantida na Action e coberta por teste). | — |
| ~~Q2~~ | ~~`/denunciar` sem limite de envios.~~ | **Decidido:** rate limit `report_submit` (3 a cada 10 min por origem, só HMAC; o 4º → 429) e campo honeypot (preenchido → nada gravado, erro genérico). PRD, RF-01. | — |
| ~~Q3~~ | ~~Metadados de PDF podem identificar o denunciante.~~ | **Decidido:** sem PDF no MVP; anexos só JPG e PNG, todos regravados com GD. PRD, seções 3 e RF-11. | — |
| Q4 | A descrição é mantida na anonimização, mas pode conter dados pessoais escritos pelo denunciante. | Manter (é o valor histórico do caso), mas registrar no RF-04 que ela é preservada. Alternativa: apagar também. | M5 |
| ~~Q5~~ | ~~Tamanho máximo de mensagens.~~ | **Decidido:** 1 a 5.000 caracteres (PRD, RF-03 e RF-10). `BLOB` comporta: 5.000 × 4 + 40 ≈ 20 KB. | — |
| Q6 | Tailwind via CDN obriga a CSP a confiar num domínio externo e não tem SRI estável. | Aceitar no MVP; no M6, gerar o CSS localmente e remover o CDN. | M6 |
| Q7 | Troca de `APP_KEY` exigiria recriptografar tudo. | Fora do escopo do MVP; documentar a limitação no README. | M6 |
