FROM php:8.2-fpm-alpine

RUN apk add --no-cache libpq-dev $PHPIZE_DEPS \
    && docker-php-ext-install pdo_pgsql \
    && apk del $PHPIZE_DEPS

WORKDIR /var/www/html
