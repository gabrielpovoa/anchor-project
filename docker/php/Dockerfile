# Imagem do serviço "app": PHP-FPM com as extensões do Apito (spec 00).
# Debian em vez de Alpine: instalar o GD com JPEG/PNG é mais simples.
FROM php:8.3-fpm

# Bibliotecas de sistema que o GD precisa para ler e gravar JPEG e PNG,
# e unzip para o Composer extrair os pacotes.
# Tudo num RUN só, apagando o cache do apt no fim, para não inflar a imagem.
RUN apt-get update \
    && apt-get install -y --no-install-recommends libjpeg62-turbo-dev libpng-dev unzip \
    && docker-php-ext-configure gd --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" gd pdo_mysql opcache \
    && rm -rf /var/lib/apt/lists/*
# sodium, fileinfo e mbstring já vêm compilados na imagem oficial.

# Composer copiado da imagem oficial dele: sem baixar script de instalação.
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Faz o www-data do contêiner ter o mesmo UID/GID do seu usuário no host.
# Assim, arquivos criados aqui dentro (ex.: vendor/) continuam editáveis por você.
ARG UID=1000
ARG GID=1000
RUN groupmod -o -g "${GID}" www-data \
    && usermod -o -u "${UID}" -g www-data www-data

# Configurações do projeto. O prefixo "zz-" garante que carreguem por último
# e sobrescrevam os padrões da imagem.
COPY php.ini /usr/local/etc/php/conf.d/zz-apito.ini
COPY zz-apito.conf /usr/local/etc/php-fpm.d/zz-apito.conf

# O Composer guarda cache na "home" do usuário; a do www-data (/var/www) é do root.
ENV COMPOSER_HOME=/tmp/composer

WORKDIR /var/www/html

# Nada roda como root dentro do contêiner, nem o FPM nem o "docker compose exec".
USER www-data
