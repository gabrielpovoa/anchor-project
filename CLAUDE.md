# CLAUDE.md

Contexto para o Claude Code neste repositório. Leia antes de qualquer tarefa.

## O projeto

Apito: canal de denúncias em **PHP puro** (sem framework, sem ORM) e MySQL. É um projeto de estudo e de portfólio: o objetivo é mostrar fundamentos de back-end, modelagem de banco e segurança. O PRD completo está em `docs/PRD.md`; a especificação de cada funcionalidade, em `docs/specs/`.

O autor está aprendendo. **Explique cada decisão em poucas linhas** e prefira código simples e legível a soluções espertas.

## Stack

- PHP 8.3+, Composer (autoload PSR-4, namespace `App\`), PSR-12
- MySQL 8 via PDO
- Templates PHP puros com a função `e()` para escapar saída; Tailwind via CDN
- PHPUnit, PHPStan (nível 6)
- Docker Compose: `app` (PHP-FPM), `nginx`, `db` (MySQL)

## Comandos

```bash
docker compose up -d                                  # sobe o ambiente
docker compose exec app composer install
docker compose exec app php bin/migrate.php           # aplica migrations pendentes
docker compose exec app php bin/seed.php              # dados fictícios
docker compose exec app vendor/bin/phpunit            # testes
docker compose exec app vendor/bin/phpstan analyse    # análise estática
```

## Arquitetura (respeite as camadas)

- `public/index.php` é o único arquivo público.
- **Controllers** são finos: validam a entrada (Validator), chamam uma Action, devolvem Response.
- **Actions** (`src/Domain/**/Actions/`) contêm a regra de negócio. Uma classe por caso de uso.
- **Repositories** (`src/Repository/`) são o **único lugar com SQL**.
- **Policies** (`src/Policy/`) decidem acesso. Toda rota do painel chama uma Policy.
- **AuditLogger** registra ações relevantes; as Actions o chamam.
- Transições de status só via `ReportStatus::canTransitionTo()` e a Action `ChangeStatus`.

## Regras de segurança (não negociáveis)

1. SQL sempre com prepared statements e parâmetros. **Nunca** concatenar ou interpolar entrada do usuário em SQL. Ordenação dinâmica só por lista fixa de colunas.
2. Toda saída em template passa por `e()`. Nunca imprimir variável crua.
3. Todo POST valida token CSRF com `hash_equals`.
4. Senhas e senha de acompanhamento: `password_hash` com `PASSWORD_ARGON2ID`; nunca guardar em texto.
5. Aleatoriedade: só `random_bytes` / `random_int`. Nunca `rand`, `mt_rand` ou `uniqid` para segurança.
6. Campos sensíveis (marcados no PRD) criptografados com libsodium via `App\Security\Crypto`.
7. Denúncia anônima: **não gravar IP, user agent ou id de sessão** em lugar nenhum. Rate limit guarda só HMAC.
8. Uploads: validar com `finfo`, salvar em `storage/uploads/` com nome aleatório, regravar imagens com GD.
9. Nunca logar dados pessoais. Nunca commitar `.env`.
10. Não implemente criptografia própria: use as funções nativas.
11. Nunca gravar id de denúncia na sessão.

## Modo de trabalho

O autor está aprendendo e não consegue acompanhar quando o Claude escreve tudo. **Esta seção prevalece sobre "Como trabalhar comigo" e "Arquitetura"** quando houver conflito.

- **O Claude é professor.** Explica o próximo passo em linguagem simples e diz o que escrever. **Não cria nem edita arquivos sem o autor pedir.**
- **O autor escreve o código** e mostra; o Claude revisa e aponta problemas, **principalmente de segurança**.
- **Um conceito novo por vez.** Todo termo técnico vem com uma explicação de uma frase.
- **Começar simples:** sem repository e sem camadas por enquanto. As camadas entram depois, uma de cada vez, quando o autor estiver pronto.
- **As "Regras de segurança" continuam valendo sempre**, inclusive no código simples (prepared statements, escape de saída, segredos só no `.env`).

## Como trabalhar comigo

- **Uma funcionalidade por sessão.** Comece lendo a spec em `docs/specs/` indicada no pedido.
- **Testes primeiro:** escreva os testes a partir dos critérios de aceite, mostre, e só depois implemente.
- **Não adicione dependências** do Composer sem pedir. Permitidas hoje: `vlucas/phpdotenv`; dev: `phpunit/phpunit`, `phpstan/phpstan`.
- **Git flow** (git-flow AVH já inicializado): `main` = versões publicadas, `develop` = integração. Cada funcionalidade em `feature/<nome-curto>`, criada com `git flow feature start` a partir de `develop`. Um release por marco (`git flow release start m1`), com tag. Nunca commitar direto em `main` ou `develop`.
- **Mostre o diff e espere aprovação** antes de commitar. Commits pequenos, mensagem em português no imperativo (ex.: "Adiciona rate limit na consulta por protocolo").
- Ao terminar, rode PHPUnit e PHPStan e informe o resultado.
- Se uma decisão técnica relevante surgir, proponha um ADR curto em `docs/adr/`.
- Código, nomes de classes e tabelas em inglês. Comentários, docs e mensagens ao usuário em português.
