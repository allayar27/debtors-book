FROM composer:2.11.4@sha256:e9b7acaf51666397cca0df2e570b7e1bf01a3bb8154737244025b6e215baaa0e AS composer
FROM php:8.3-fpm-bookworm@sha256:9fb1ae5da3e6593cf37d1194317f3334325f5fbd8f75f7c6d9dba6467e1ceba5 AS php
FROM php AS development

ARG APP_UID=1000

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libicu-dev libzip-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" bcmath gd intl pdo_mysql zip \
    && rm -rf /var/lib/apt/lists/* \
    && useradd --create-home --uid "$APP_UID" --gid www-data app \
    && install -d -o app -g www-data /var/www/html/vendor /home/app/.composer

COPY --from=composer /usr/bin/composer /usr/local/bin/composer

ENV COMPOSER_HOME=/home/app/.composer
WORKDIR /var/www/html

FROM development AS deps
COPY composer.json composer.lock ./
RUN --mount=type=cache,target=/home/app/.composer/cache \
    composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress

FROM deps AS builder
COPY app app
COPY bootstrap bootstrap
COPY config config
COPY database/migrations database/migrations
COPY public public
COPY resources/views resources/views
COPY routes routes
COPY artisan ./
RUN mkdir -p bootstrap/cache storage/app/public/avatars storage/framework/cache/data \
        storage/framework/sessions storage/framework/views storage/logs \
    && composer dump-autoload --no-dev --optimize --no-interaction \
    && composer check-platform-reqs --no-dev

FROM php:8.3-fpm-alpine@sha256:2034c02a428d1d63db405617ee61a5c2d8562fbecd4b05782c6324c87f2d2939 AS runtime
ARG ALPINE_MIRROR=https://dl-4.alpinelinux.org/alpine
RUN --mount=type=cache,target=/var/cache/apk \
    sed -i "s|https://cdn.alpinelinux.org|$ALPINE_MIRROR|" /etc/apk/repositories \
    && apk --timeout 120 upgrade --update-cache \
    && apk --timeout 120 add icu-libs libzip libpng libjpeg-turbo freetype \
    && addgroup -g 1001 app && adduser -D -H -u 1001 -G app app \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

FROM runtime AS extensions
RUN --mount=type=cache,target=/var/cache/apk \
    apk --timeout 120 add $PHPIZE_DEPS icu-dev libzip-dev libpng-dev libjpeg-turbo-dev freetype-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" bcmath gd intl pdo_mysql zip

FROM runtime AS production
COPY --from=extensions /usr/local/lib/php/extensions/ /usr/local/lib/php/extensions/
COPY --from=extensions /usr/local/etc/php/conf.d/ /usr/local/etc/php/conf.d/
COPY docker/php/production.ini /usr/local/etc/php/conf.d/production.ini
COPY docker/php/production.conf /usr/local/etc/php-fpm.d/zzz-production.conf
WORKDIR /var/www/html
COPY --from=builder --chown=1001:1001 /var/www/html/ ./
USER 1001:1001
RUN php -r 'foreach (["bcmath", "gd", "intl", "pdo_mysql", "zip"] as $extension) { if (!extension_loaded($extension)) exit(1); }' \
    && php-fpm -t
HEALTHCHECK --interval=15s --timeout=5s --start-period=10s --retries=3 \
    CMD php -r 'exit(fsockopen("127.0.0.1", 9000) ? 0 : 1);'
CMD ["php-fpm"]
