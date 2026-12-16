# PRD — Apito: canal de denúncias em PHP

> Projeto de estudo, sem relação com nenhuma empresa. Construído apenas com conhecimento público.
> "Apito" é um nome provisório; troque à vontade (evite nomes parecidos com produtos existentes).

## 1. Visão

Um canal de denúncias web em PHP puro e MySQL. O denunciante relata um caso, de forma anônima ou identificada, recebe um **protocolo** e uma **senha** e acompanha o andamento sem criar conta. Uma equipe interna investiga, conversa com o denunciante pelo protocolo e encerra o caso. Tudo fica registrado numa trilha de auditoria.

## 2. Objetivos do projeto

1. Demonstrar fundamentos de back-end PHP **sem framework**: roteamento, sessão, CSRF, PDO, controle de acesso.
2. Demonstrar **modelagem de banco** com histórico, auditoria, índices justificados e migrations.
3. Demonstrar **segurança** aplicada (OWASP Top 10), com um teste automatizado para cada controle.
4. Demonstrar **privacidade por design** (LGPD): anonimato real, minimização, retenção e criptografia de campos.
5. Documentar decisões técnicas (ADRs) e o uso de IA no desenvolvimento.

## 3. Fora do escopo (MVP)

- Multiempresa (multi-tenant)
- Notificações por e-mail, SMS ou WhatsApp
- Autenticação em dois fatores
- Relatórios exportáveis (PDF, CSV)
- Anexos em PDF: metadados do arquivo (autor, software) podem identificar o denunciante, e sem dependência nova não há como limpá-los. Só imagens no MVP.
- Front-end SPA ou API pública
- Qualquer framework PHP (Laravel, Symfony, Slim) ou ORM

## 4. Perfis

| Perfil | Conta? | Resumo |
| --- | --- | --- |
| Denunciante | Não | Registra a denúncia e acompanha com protocolo e senha |
| Analista (`analyst`) | Sim | Investiga as denúncias atribuídas a ele |
| Administrador (`admin`) | Sim | Tudo do analista, mais atribuição, usuários, categorias, auditoria e painel |
| Auditor (`auditor`) | Sim | Somente leitura de denúncias encerradas e da auditoria, **sem identidade do denunciante** |

## 5. Requisitos funcionais

Cada requisito tem critérios de aceite. Cada critério vira pelo menos um teste.

### Área pública

**RF-01 Registrar denúncia**
- Campos: categoria (obrigatório), descrição (obrigatório, 30 a 10.000 caracteres), data aproximada do fato (opcional), anônima? (sim/não), nome e e-mail (opcionais, só se identificada), anexos (opcional).
- Ao enviar: gera protocolo de 12 caracteres com `random_int` sobre o alfabeto `ABCDEFGHJKLMNPQRSTUVWXYZ23456789` e uma senha de acompanhamento de 10 caracteres.
- A senha é exibida **uma única vez** e guardada só como hash (`password_hash`, Argon2id).
- Status inicial: `received`. Grava a primeira linha em `report_status_history` com `changed_by_type = 'reporter'`.
- Anti-abuso: rate limit `report_submit` de 3 envios a cada 10 minutos por origem (só HMAC, como no RNF-06); o 4º retorna 429. O formulário tem um campo honeypot oculto; se vier preenchido, nada é gravado e a resposta é um erro genérico.
- A página que exibe protocolo e senha é a própria resposta do POST, com `Cache-Control: no-store`.
- Após registro bem-sucedido, o token CSRF da sessão é trocado: atualizar a página reenvia o token antigo e recebe 419, sem criar denúncia duplicada.
- Aceite: denúncia anônima não grava IP, user agent nem vínculo com a sessão.

**RF-02 Consultar andamento**
- Entrada: protocolo + senha.
- Exibe status atual, histórico de status (sem nomes da equipe) e mensagens não internas.
- Erro sempre genérico: "Protocolo ou senha inválidos".
- Rate limit: 5 tentativas por minuto por origem; a 6ª retorna 429.

**RF-03 Responder ao analista**
- Com protocolo + senha válidos, o denunciante envia mensagem (1 a 5.000 caracteres) e anexos.
- Se o status for `awaiting_reporter`, a resposta muda o status para `investigating` (com registro no histórico, `changed_by_type = 'reporter'`).

**RF-04 Página de privacidade**
- Página estática explicando o que é coletado, por quanto tempo e quem acessa.

### Painel interno

**RF-05 Login**
- E-mail + senha. Rate limit de 5 tentativas por minuto por e-mail.
- `session_regenerate_id(true)` após login. Logout destrói a sessão.
- Usuário com `is_active = 0` não entra.

**RF-06 Listar denúncias**
- Analista vê só as atribuídas a ele; admin vê todas; auditor vê só encerradas.
- Filtros: status, categoria, período. Ordenação por lista fixa de colunas permitidas. Paginação de 20.

**RF-07 Detalhe da denúncia**
- Mostra dados, histórico, mensagens (incluindo notas internas) e anexos.
- Identidade do denunciante: visível para analista responsável e admin; **oculta para auditor**.
- Toda exibição da identidade gera registro em `audit_logs` (`action = 'reporter_identity_viewed'`).

**RF-08 Atribuir denúncia** (admin)
- Define `assigned_to`. Se o status for `received`, muda para `in_triage`.

**RF-09 Mudar status**
- Justificativa obrigatória (mínimo 10 caracteres).
- Só transições permitidas (ver seção 7). Qualquer outra é recusada com erro claro.
- Grava em `report_status_history` e em `audit_logs`.

**RF-10 Mensagens e notas internas**
- Analista envia mensagem ao denunciante ou nota interna (`is_internal = 1`), de 1 a 5.000 caracteres.
- Nota interna nunca aparece na área pública.

**RF-11 Anexos**
- Tipos aceitos: JPG e PNG, verificados pelo conteúdo com `finfo`. PDF fica fora do MVP (ver seção 3). Máximo 5 MB por arquivo, 5 arquivos por envio.
- Salvos em `storage/uploads/` (fora de `public/`) com nome `bin2hex(random_bytes(16))`.
- JPG e PNG são regravados com GD para remover EXIF. Guarda `sha256` do arquivo final.
- Download só por rota autenticada que passa pela Policy.

**RF-12 Usuários e categorias** (admin)
- CRUD simples. Usuário é desativado, nunca apagado.

**RF-13 Auditoria** (admin e auditor)
- Lista paginada de `audit_logs` com filtros por usuário, ação e período.

**RF-14 Painel** (admin)
- Totais por status e por categoria; denúncias abertas há mais de 30 dias.

### Rotinas

**RF-15 Anonimização**
- `bin/anonymize.php`, rodado pelo cron diariamente.
- Para denúncias encerradas há mais de `RETENTION_DAYS` (padrão 365): apaga nome, e-mail, anexos (arquivo e registro) e corpo das mensagens; mantém categoria, datas e status.
- Registra em `audit_logs` quantas denúncias foram anonimizadas.

**RF-16 Limpeza de rate limit**
- Remove registros expirados de `rate_limits`.

## 6. Modelo de dados

MySQL 8, `utf8mb4`, InnoDB. Todas as FKs com `ON DELETE RESTRICT`. Campos marcados com 🔒 são criptografados na aplicação (libsodium) e guardados como `VARBINARY`/`BLOB`.

| Tabela | Colunas | Índices |
| --- | --- | --- |
| `users` | id, name, email, password_hash, role ENUM('admin','analyst','auditor'), is_active, created_at, updated_at | UNIQUE(email) |
| `categories` | id, name, is_active | UNIQUE(name) |
| `reports` | id, protocol CHAR(12), access_key_hash, category_id FK, status, is_anonymous, reporter_name 🔒, reporter_email 🔒, description 🔒, occurred_on DATE NULL, assigned_to FK NULL, closed_at NULL, anonymized_at NULL, created_at, updated_at | UNIQUE(protocol); (status, created_at); (assigned_to, status); (category_id) |
| `report_status_history` | id, report_id FK, from_status NULL, to_status, changed_by_type ENUM('staff','reporter','system'), changed_by FK NULL (preenchido só quando `staff`), justification, created_at | (report_id, created_at) |
| `report_messages` | id, report_id FK, author_type ENUM('reporter','staff'), user_id FK NULL, body 🔒, is_internal, created_at | (report_id, created_at) |
| `attachments` | id, report_id FK, message_id FK NULL, original_name 🔒, stored_name, mime_type, size_bytes, sha256, created_at | (report_id) |
| `audit_logs` | id, user_id FK NULL, action, subject_type, subject_id, metadata JSON (sem dados pessoais), ip_address NULL (só da equipe), created_at | (subject_type, subject_id); (user_id, created_at) |
| `rate_limits` | id, bucket (ex.: `protocol_lookup`), key_hmac CHAR(64), attempts, expires_at | UNIQUE(bucket, key_hmac); (expires_at) |
| `migrations` | id, filename, applied_at | UNIQUE(filename) |

`report_status_history` e `audit_logs` só recebem `INSERT`.

## 7. Fluxo de status

Enum PHP `ReportStatus`:

| De | Pode ir para |
| --- | --- |
| `received` | `in_triage` |
| `in_triage` | `investigating`, `archived` |
| `investigating` | `awaiting_reporter`, `substantiated`, `unsubstantiated` |
| `awaiting_reporter` | `investigating` |
| `substantiated`, `unsubstantiated`, `archived` | nenhum (finais; preenchem `closed_at`) |

O mapa de transições fica num único lugar (`ReportStatus::canTransitionTo()`), usado pela Action `ChangeStatus`.

## 8. Rotas

| Método | Caminho | Quem | RF |
| --- | --- | --- | --- |
| GET | `/` | público | — |
| GET/POST | `/denunciar` | público | RF-01 |
| GET/POST | `/acompanhar` | público | RF-02 |
| POST | `/acompanhar/mensagem` | público (protocolo + senha) | RF-03 |
| GET | `/privacidade` | público | RF-04 |
| GET/POST | `/painel/login`, POST `/painel/logout` | equipe | RF-05 |
| GET | `/painel/denuncias` | equipe | RF-06 |
| GET | `/painel/denuncias/{id}` | equipe | RF-07 |
| POST | `/painel/denuncias/{id}/atribuir` | admin | RF-08 |
| POST | `/painel/denuncias/{id}/status` | analista, admin | RF-09 |
| POST | `/painel/denuncias/{id}/mensagens` | analista, admin | RF-10 |
| GET | `/painel/anexos/{id}` | equipe (Policy) | RF-11 |
| GET/POST | `/painel/usuarios`, `/painel/categorias` | admin | RF-12 |
| GET | `/painel/auditoria` | admin, auditor | RF-13 |
| GET | `/painel` | admin | RF-14 |

Todo POST exige token CSRF.

## 9. Requisitos não funcionais

### Segurança (não negociáveis)

| ID | Requisito | Teste |
| --- | --- | --- |
| RNF-01 | SQL só em Repositories, com PDO prepared statements, `ATTR_EMULATE_PREPARES = false`, `ERRMODE_EXCEPTION`. Nunca concatenar entrada do usuário. | Busca com `' OR 1=1 --` retorna vazio |
| RNF-02 | Toda rota do painel passa por Policy. | Analista A recebe 403 na denúncia do analista B |
| RNF-03 | Toda saída em template passa por `e()` (`htmlspecialchars`, `ENT_QUOTES`, UTF-8). Cabeçalho CSP. | `<script>` aparece como texto |
| RNF-04 | CSRF em todo POST, comparado com `hash_equals`. Token trocado após registro de denúncia. | POST sem token → 419; reenvio do registro → 419 |
| RNF-05 | Cookie de sessão `HttpOnly`, `Secure`, `SameSite=Lax`. | Id de sessão muda após login |
| RNF-06 | Rate limit guarda só HMAC da origem, nunca o IP. | 6ª tentativa → 429; tabela não contém IP |
| RNF-07 | Upload validado por conteúdo, fora de `public/`, nome aleatório. | `.php` renomeado para `.jpg` é recusado; PDF é recusado |
| RNF-08 | Campos 🔒 criptografados com `sodium_crypto_secretbox`, chave em `APP_KEY`. | Valor no banco não contém o texto original |
| RNF-09 | `display_errors = Off` fora do ambiente local; logs sem dados pessoais. | — |
| RNF-10 | Cabeçalhos: CSP, `X-Content-Type-Options: nosniff`, `Referrer-Policy: no-referrer`, `X-Frame-Options: DENY`. | Resposta contém os cabeçalhos |
| RNF-11 | Nenhum IP em logs do Nginx e do PHP-FPM nas rotas públicas (`log_format` sem `$remote_addr`; `access.format` do FPM sem `%R`). | Após requisição pública, o log não contém o IP do cliente |
| RNF-12 | `Cache-Control: no-store` em toda resposta que exibe protocolo ou senha. | Resposta do registro e do acompanhamento contém o cabeçalho |

### Qualidade

- PHP 8.3+, `declare(strict_types=1)` em todos os arquivos, PSR-4 e PSR-12.
- PHPStan nível 6 sem erros.
- PHPUnit: testes unitários (Actions, Policies, enum de status, validador) e de integração (Repositories com banco de teste).
- CI no GitHub Actions: PHPUnit, PHPStan, `composer audit`.
- Dependências de produção: apenas `vlucas/phpdotenv`. Dev: `phpunit/phpunit`, `phpstan/phpstan`.

## 10. Estrutura de pastas

```
public/index.php            front controller (único arquivo público)
config/                     bootstrap.php (monta as dependências à mão), routes.php (tabela de rotas)
src/
  Http/                     Router, Request, Response, Controllers/, Middleware/
  Domain/                   Report/, User/, Category/ (entidades, enums, Actions)
  Infra/                    Database (conexão PDO), Migrator
  Repository/               único lugar com SQL
  Policy/                   regras de acesso
  Security/                 Csrf, Crypto, RateLimiter, PasswordHasher
  Service/                  AuditLogger, FileStorage, Validator
  View/                     renderizador de templates e função e()
templates/                  public/, panel/, layout.php
database/migrations/        001_create_users.sql, 002_...
database/seeds/             dados fictícios para demo
bin/                        migrate.php, seed.php, anonymize.php, cleanup-rate-limits.php
storage/uploads/            anexos (fora do public, no .gitignore)
tests/                      Unit/, Integration/
docs/                       spec.md, specs/, adr/, erd.md, ai-workflow.md
docker/                     nginx.conf, php.ini
```

## 11. Marcos

| Marco | Semanas | Entrega | RFs |
| --- | --- | --- | --- |
| M0 Especificação | 1 | `docs/spec.md`, ERD, ADR 001, `CLAUDE.md` | — |
| M1 Base | 2–3 | Docker, roteador, PDO, migrations, sessão, CSRF, CI | RNF-01, 03, 04, 05 |
| M2 Área pública | 4–5 | Registro, consulta, rate limit | RF-01, 02, 04 |
| M3 Painel | 6–7 | Login, lista, detalhe, atribuição, status | RF-05 a 09 |
| M4 MVP completo | 8 | Mensagens e anexos | RF-03, 10, 11 |
| M5 Segurança e LGPD | 9–10 | Criptografia, auditoria, anonimização | RF-13, 15, 16, RNF-06 a 10 |
| M6 Apresentação | 11–12 | Painel admin, usuários, EXPLAIN, README, demo | RF-12, 14 |

## 12. Definição de pronto (para cada funcionalidade)

- [ ] Spec curta em `docs/specs/` com critérios de aceite
- [ ] Testes cobrindo os critérios, passando no CI
- [ ] PHPStan sem erros
- [ ] Nenhum SQL fora de `src/Repository/`
- [ ] Nenhuma saída de template sem `e()`
- [ ] Ação relevante registrada em `audit_logs`
- [ ] README ou ADR atualizado se houve decisão técnica
