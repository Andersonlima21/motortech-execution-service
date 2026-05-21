FROM php:8.2-fpm-alpine AS base

RUN apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS oniguruma-dev libxml2-dev autoconf g++ make postgresql-dev \
    && apk add --no-cache git unzip libzip-dev icu-dev postgresql-libs \
    && docker-php-ext-install -j$(nproc) bcmath mbstring opcache pcntl sockets zip intl pdo_pgsql pgsql \
    && apk del .build-deps

COPY --from=composer:2.7 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/execution

COPY composer.json composer.lock* ./
RUN composer install --no-dev --no-scripts --prefer-dist --no-interaction --no-progress || true

COPY . .

RUN composer install --no-dev --optimize-autoloader --no-interaction --no-progress \
    && chown -R www-data:www-data /var/www/execution/storage /var/www/execution/bootstrap

EXPOSE 9000

CMD ["php-fpm"]
