# syntax=docker/dockerfile:1

FROM --platform=$BUILDPLATFORM composer:2 AS composer_deps
WORKDIR /app
COPY composer.json composer.lock ./
RUN --mount=type=cache,target=/tmp/composer-cache \
    COMPOSER_CACHE_DIR=/tmp/composer-cache \
    composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts

FROM --platform=$BUILDPLATFORM php:8.5-cli-alpine AS asset_builder
WORKDIR /app
RUN apk add --no-cache nodejs npm sqlite-dev \
    && docker-php-ext-install -j$(nproc) pdo_sqlite
COPY package.json package-lock.json ./
RUN --mount=type=cache,target=/root/.npm npm ci
COPY --from=composer_deps /app/vendor ./vendor
COPY . .
RUN php artisan wayfinder:generate --with-form || true
RUN npm run build

FROM php:8.5-fpm-alpine AS runtime
WORKDIR /var/www/html

RUN apk add --no-cache \
    nginx \
    supervisor \
    curl \
    gettext \
    tzdata \
    sqlite \
    sqlite-libs \
    sqlite-dev \
    libzip-dev \
    icu-dev \
    oniguruma-dev \
    libpng-dev \
    libjpeg-turbo-dev \
    freetype-dev \
    libwebp-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) pdo_sqlite intl mbstring zip pcntl gd exif \
    && rm -rf /var/cache/apk/*

COPY --from=composer_deps /app/vendor ./vendor
COPY . .
COPY --from=asset_builder /app/public/build ./public/build
COPY --from=asset_builder /app/resources/js/actions ./resources/js/actions
COPY --from=asset_builder /app/resources/js/routes ./resources/js/routes

COPY docker/nginx.conf.template /etc/nginx/templates/default.conf.template
COPY docker/supervisord.conf /etc/supervisord.conf.template
COPY docker/php.ini /usr/local/etc/php/conf.d/99-app.ini
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh \
    && mkdir -p /data /data/backups /var/log/supervisor /run/nginx \
    && chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache /data

ARG APP_BUILD_SHA=""
ARG APP_BUILD_DATE=""

ENV PORT=8080 \
    TZ=Pacific/Auckland \
    APP_TIMEZONE=UTC \
    APP_ENV=production \
    APP_DEBUG=false \
    APP_BUILD_SHA=${APP_BUILD_SHA} \
    APP_BUILD_DATE=${APP_BUILD_DATE} \
    DB_CONNECTION=sqlite \
    DB_DATABASE=/data/database.sqlite \
    QUEUE_CONNECTION=database \
    SESSION_DRIVER=database \
    SESSION_LIFETIME=43200 \
    SESSION_EXPIRE_ON_CLOSE=false

EXPOSE 8080

HEALTHCHECK --interval=30s --timeout=5s --start-period=15s --retries=3 \
    CMD sh -c 'curl -fsS "http://127.0.0.1:${PORT:-8080}/up" >/dev/null || exit 1'

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["/usr/bin/supervisord", "-c", "/etc/supervisord.conf"]
