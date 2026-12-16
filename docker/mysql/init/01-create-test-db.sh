#!/bin/sh
# Cria o banco de testes "<DB_NAME>_test" e dá acesso ao usuário da aplicação (spec 02).
# O MySQL roda os scripts desta pasta só na PRIMEIRA inicialização (volume vazio).
# Para um volume que já existe, rode uma vez:
#   docker compose exec db /docker-entrypoint-initdb.d/01-create-test-db.sh
set -eu

mysql -uroot -p"$MYSQL_ROOT_PASSWORD" <<SQL
CREATE DATABASE IF NOT EXISTS \`${MYSQL_DATABASE}_test\`
    CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
GRANT ALL PRIVILEGES ON \`${MYSQL_DATABASE}_test\`.* TO '${MYSQL_USER}'@'%';
SQL
