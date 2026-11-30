# syntax=docker/dockerfile:1

FROM node:22-bookworm-slim AS frontend

WORKDIR /workspace

COPY package.json .npmrc ./
RUN npm install --ignore-scripts --no-audit --no-fund

COPY resources ./resources
COPY vite.config.js ./
COPY public ./public
RUN npm run build

FROM php:8.5-fpm-bookworm AS php-extensions

RUN docker-php-ext-install -j"$(nproc)" pcntl pdo_mysql

FROM php:8.5-fpm-bookworm AS php-runtime

RUN apt-get update \
    && apt-get install -y --no-install-recommends ffmpeg libfcgi-bin libonig5 \
    && rm -rf /var/lib/apt/lists/*

COPY --from=php-extensions /usr/local/lib/php/extensions/ /usr/local/lib/php/extensions/
COPY --from=php-extensions /usr/local/etc/php/conf.d/ /usr/local/etc/php/conf.d/

FROM php-runtime AS app-build

RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
WORKDIR /var/www/html

ENV COMPOSER_ALLOW_SUPERUSER=1

COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --prefer-dist \
    --no-scripts \
    --no-autoloader

COPY . .
COPY --from=frontend /workspace/public/build ./public/build

RUN composer dump-autoload \
        --no-dev \
        --no-interaction \
        --classmap-authoritative \
        --no-scripts \
    && php artisan package:discover --ansi \
    && mkdir -p \
        storage/app/private \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/testing \
        storage/framework/views \
        storage/logs \
    && ln -s ../storage/app/public public/storage \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rwX storage bootstrap/cache

FROM php-runtime AS runtime

WORKDIR /var/www/html
ENV HOME=/tmp

COPY --from=app-build /var/www/html /var/www/html
COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/php/www.conf /usr/local/etc/php-fpm.d/www.conf
COPY --chmod=755 docker/entrypoint.sh /usr/local/bin/docker-entrypoint

USER www-data

EXPOSE 9000

ENTRYPOINT ["/usr/local/bin/docker-entrypoint"]
CMD ["php-fpm", "-F"]

HEALTHCHECK --interval=10s --timeout=3s --retries=5 --start-period=15s \
    CMD ["sh", "-ec", "SCRIPT_NAME=/fpm-ping SCRIPT_FILENAME=/fpm-ping REQUEST_METHOD=GET cgi-fcgi -bind -connect 127.0.0.1:9000 2>/dev/null | grep -q '^pong$'"]

FROM nginxinc/nginx-unprivileged:1.28-alpine AS web

COPY --from=runtime --chown=101:101 /var/www/html/public /var/www/html/public
COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf

EXPOSE 8080

HEALTHCHECK --interval=10s --timeout=3s --retries=5 --start-period=10s \
    CMD wget -q --spider http://127.0.0.1:8080/up || exit 1
