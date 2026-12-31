FROM composer:2 AS composer
FROM php:8.4-cli
RUN apt-get update && apt-get install -y --no-install-recommends unzip git libzip-dev libonig-dev libxml2-dev && docker-php-ext-install pdo_mysql mbstring zip && rm -rf /var/lib/apt/lists/*
COPY --from=composer /usr/bin/composer /usr/local/bin/composer
WORKDIR /app
