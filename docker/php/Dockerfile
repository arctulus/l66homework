FROM php:8.3-fpm-alpine

RUN apk add --no-cache \
    git \
    curl \
    libpq-dev \
    icu-dev \
    zip \
    unzip \
    linux-headers \
    $PHPIZE_DEPS

RUN docker-php-ext-install \
    pdo \
    pdo_pgsql \
    intl \
    opcache \
    sysvsem

RUN pecl install apcu xdebug && docker-php-ext-enable apcu xdebug

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/app

COPY docker/php/php.ini /usr/local/etc/php/conf.d/custom.ini

EXPOSE 9000

