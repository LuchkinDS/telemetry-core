FROM php:8.3-cli-alpine

RUN apk add --no-cache git unzip linux-headers \
    && docker-php-ext-install sockets

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app
