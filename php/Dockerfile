FROM php:8.2-fpm

RUN apt-get update && apt-get install -y \
    libzip-dev zip unzip git curl \
    libmemcached-dev \
    libmemcached11 \
    libonig-dev \
    zlib1g-dev \
    libssl-dev \
    pkg-config \
    libicu-dev \
    && docker-php-ext-install pdo pdo_mysql mysqli intl mbstring opcache

# Memcached
RUN pecl install memcached && docker-php-ext-enable memcached

# Redis
RUN pecl install redis && docker-php-ext-enable redis

# Xdebug
RUN pecl install xdebug && docker-php-ext-enable xdebug

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html