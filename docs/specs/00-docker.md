# Spec 00 — Ambiente Docker

- **Marco:** M1
- **Branch:** `feature/docker`
- **Requisitos:** base para todo o M1; já cobre parte do RNF-09 (erros) e o RNF-11 (logs sem IP)

## Objetivo

Subir o ambiente local com um comando (`docker compose up -d`): PHP-FPM, Nginx e MySQL conversando entre si, com as extensões que o projeto vai usar e configurações seguras desde o início.

## Fora do escopo

- Roteador, bootstrap e conexão PDO da aplicação (specs 01 e 02). Aqui `public/index.php` é só um marcador.
- Ambiente de produção e HTTPS.
- CI (GitHub Actions), que entra junto com os testes.

## Serviços

| Serviço | Imagem | Papel | Porta no host |
| --- | --- | --- | --- |
| `app` | build de `docker/php/Dockerfile` a partir de `php:8.3-fpm` | Executa o PHP | nenhuma (só a rede interna, porta 9000) |
| `nginx` | `nginx:1.27-alpine` | Recebe HTTP e repassa para o `app` | `127.0.0.1:${APP_PORT:-8088}` → 80 |
| `db` | `mysql:8.4` | Banco | `127.0.0.1:${DB_FORWARD_PORT:-33306}` → 3306 |

**Por quê essas escolhas:**

- **`php:8.3-fpm` (Debian) em vez de Alpine:** instalar o GD com JPEG/PNG é mais simples e os erros de compilação são mais fáceis de entender. A imagem fica maior, o que não importa em desenvolvimento.
- **`mysql:8.4`:** é a versão LTS da série 8 (o PRD pede MySQL 8).
- **Portas só em `127.0.0.1`:** sem isso, o Docker expõe o banco e o site para a rede inteira, passando por cima do firewall do host.
- **Portas 8088 e 33306:** 8080, 3306 e 3307 já estão ocupadas nesta máquina. Como vêm do `.env`, cada pessoa ajusta sem mexer no compose.

## Decisões de configuração

### PHP (`docker/php/`)

- **Extensões:** `pdo_mysql` e `gd` (com JPEG e PNG) instaladas; `sodium`, `fileinfo` e `mbstring` já vêm na imagem oficial; `opcache` habilitado.
- **Composer:** copiado da imagem oficial `composer:2` (`COPY --from=composer:2`), sem instalar via script.
- **Usuário:** o PHP-FPM roda como `www-data`, com UID/GID iguais aos do usuário do host (build args, padrão 1000). *Por quê:* a pasta do projeto é montada como volume; se o contêiner criar arquivos como root (ex.: `vendor/`), você não consegue editá-los ou apagá-los fora dele.
- **`php.ini`** (`docker/php/php.ini`), valores seguros por padrão:
  - `expose_php = Off` (não anuncia a versão do PHP nos cabeçalhos);
  - `display_errors = Off`, `log_errors = On` (o bootstrap liga a exibição só com `APP_ENV=local`, na spec 01);
  - `date.timezone = UTC` (spec técnica, seção 3);
  - `upload_max_filesize = 5M`, `post_max_size = 30M` (RF-11: 5 arquivos de 5 MB mais o formulário);
  - `allow_url_fopen = Off` (o projeto não busca nada por URL; reduz o impacto de SSRF).
- **Log de acesso do FPM (RNF-11):** a imagem oficial grava cada requisição com `%R` (IP do cliente). Um arquivo `zz-apito.conf` sobrescreve `access.format` sem `%R`.

### Nginx (`docker/nginx/default.conf`)

- `root` em `public/`; tudo que não for arquivo existente vai para `index.php` (front controller).
- Só `index.php` é executado pelo PHP; qualquer outro `.php` retorna 404.
- Arquivos ocultos (`.env`, `.git`) retornam 404.
- `server_tokens off` (não anuncia a versão do Nginx).
- `client_max_body_size 30m`, alinhado ao `post_max_size`.
- **RNF-11:** `log_format` sem `$remote_addr` em todo o site. *Por quê em todo o site:* separar formato por rota complica a configuração, e o IP que a equipe precisa já vai para `audit_logs` pela aplicação.

**Limitação conhecida:** o *error log* do Nginx não tem formato configurável e inclui `client: <IP>` em erros ligados a uma requisição (ex.: falha ao falar com o PHP). Em desenvolvimento o IP é o do gateway da rede Docker (`172.x`), que não identifica ninguém. Para produção (fora do escopo), a saída é `error_log` em nível `crit` ou desligado nas rotas públicas; registrar num ADR quando chegarmos lá.

### MySQL

- Banco, usuário e senhas vêm do `.env` (`DB_NAME`, `DB_USER`, `DB_PASSWORD`, `DB_ROOT_PASSWORD`).
- `--character-set-server=utf8mb4 --collation-server=utf8mb4_0900_ai_ci --default-time-zone=+00:00`.
- Dados num volume nomeado (`db-data`), que sobrevive a `docker compose down`.
- `healthcheck` com `mysqladmin ping`; o `app` só sobe depois que o banco estiver saudável (`depends_on: condition: service_healthy`).

### Segredos

- O `docker compose` lê o `.env` da raiz só para **substituir variáveis** no `docker-compose.yml`.
- O contêiner `app` **não** recebe o `.env` como variáveis de ambiente (`env_file`); a aplicação lê o arquivo montado via phpdotenv. *Por quê:* variáveis de ambiente aparecem em `docker inspect` e são herdadas por processos filhos.

### Novas variáveis no `.env`

| Variável | Padrão | Uso |
| --- | --- | --- |
| `APP_PORT` | 8088 | Porta do site no host |
| `DB_FORWARD_PORT` | 33306 | Porta do MySQL no host (para DBeaver, etc.) |

`APP_URL` passa a ser `http://localhost:8088`.

## Arquivos

```
docker-compose.yml
docker/php/Dockerfile
docker/php/php.ini
docker/php/zz-apito.conf
docker/nginx/default.conf
public/index.php              marcador temporário
storage/uploads/.gitkeep
```

## Critérios de aceite

Infraestrutura não se testa bem com PHPUnit, então cada critério é um comando com resultado esperado. Eles podem virar um script de verificação depois.

| # | Comando | Esperado |
| --- | --- | --- |
| CA-01 | `docker compose up -d --build` e `docker compose ps` | Os 3 serviços `running`; `db` como `healthy` |
| CA-02 | `docker compose exec app php -v` | PHP 8.3.x |
| CA-03 | `docker compose exec app php -m` | Lista contém `pdo_mysql`, `gd`, `sodium`, `fileinfo`, `mbstring`, `Zend OPcache` |
| CA-04 | `docker compose exec app php -r 'var_dump(gd_info()["JPEG Support"], gd_info()["PNG Support"]);'` | `bool(true)` duas vezes |
| CA-05 | `docker compose exec app composer --version` | Composer 2.x |
| CA-06 | `docker compose exec app id -u` | Mesmo valor de `id -u` no host |
| CA-07 | `curl -i http://localhost:8088/` | `200`, corpo do marcador; sem cabeçalho `X-Powered-By`; `Server: nginx` sem versão |
| CA-08 | `curl -i http://localhost:8088/.env` e `curl -i http://localhost:8088/qualquer.php` | `404` nos dois |
| CA-09 | Do `app`, conectar ao `db` com PDO usando `DB_USER`/`DB_PASSWORD` | Conecta; `SELECT @@character_set_server, @@time_zone` → `utf8mb4`, `+00:00` |
| CA-10 | Após uma requisição, `docker compose logs nginx app` | Nenhuma linha contém o IP do cliente (ex.: `172.` da rede Docker) |
| CA-11 | `ss -ltn` no host | Portas 8088 e 33306 escutando só em `127.0.0.1` |
| CA-12 | `docker compose down && docker compose up -d` | Dados do banco preservados (volume) |
