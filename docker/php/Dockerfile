# Multi-arch compatible (linux/amd64 and linux/arm64 / Oracle Ampere)
FROM php:8.4-fpm-bookworm AS base

RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    curl \
    unzip \
    libpq-dev \
    libzip-dev \
    libicu-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libsodium-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_pgsql \
        pgsql \
        bcmath \
        intl \
        zip \
        gd \
        pcntl \
        opcache \
        sodium \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apt-get purge -y --auto-remove -o APT::AutoRemove::RecommendsImportant=false \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Non-root runtime user
RUN groupadd -g 1000 apnaexim && useradd -u 1000 -g apnaexim -m -s /bin/bash apnaexim \
    && mkdir -p /var/www/html/storage/logs /var/www/html/bootstrap/cache \
    && chown -R apnaexim:apnaexim /var/www/html

WORKDIR /var/www/html

FROM base AS development
COPY docker/php/php-fpm.conf /usr/local/etc/php-fpm.d/zz-apnaexim.conf
COPY docker/php/php.ini /usr/local/etc/php/conf.d/99-apnaexim.ini
USER apnaexim
EXPOSE 9000
CMD ["php-fpm"]

FROM base AS production
COPY docker/php/php-fpm.conf /usr/local/etc/php-fpm.d/zz-apnaexim.conf
COPY docker/php/php.ini /usr/local/etc/php/conf.d/99-apnaexim.ini
COPY --chown=apnaexim:apnaexim . /var/www/html
RUN composer install --no-dev --optimize-autoloader --no-interaction --no-progress
USER apnaexim
EXPOSE 9000
CMD ["php-fpm"]
