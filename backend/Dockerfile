FROM php:8.5-fpm-bookworm

ARG UID=1000
ARG GID=1000

ENV DEBIAN_FRONTEND=noninteractive \
    COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_MEMORY_LIMIT=-1

# --- OS パッケージ ---
RUN apt-get update && apt-get install -y --no-install-recommends \
        git \
        curl \
        unzip \
        ca-certificates \
        libpng-dev \
        libjpeg62-turbo-dev \
        libfreetype6-dev \
        libzip-dev \
        libicu-dev \
        libxml2-dev \
        libonig-dev \
        default-mysql-client \
        sudo \
    && rm -rf /var/lib/apt/lists/*

# --- PHP 拡張 ---
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_mysql \
        mbstring \
        exif \
        pcntl \
        bcmath \
        gd \
        zip \
        intl \
        opcache

# Redis 拡張
RUN pecl install redis \
    && docker-php-ext-enable redis

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# php.ini
COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-app.ini

# --- 作業ユーザ（ホストと UID/GID を合わせてボリューム権限問題を防ぐ） ---
RUN if ! getent group "${GID}" >/dev/null; then groupadd -g "${GID}" app; fi \
    && if ! id -u "${UID}" >/dev/null 2>&1; then \
           useradd -u "${UID}" -g "${GID}" -m -s /bin/bash app; \
       fi \
    && echo "app ALL=(ALL) NOPASSWD:ALL" > /etc/sudoers.d/app

WORKDIR /var/www/html

USER "${UID}:${GID}"

EXPOSE 9000
CMD ["php-fpm"]
