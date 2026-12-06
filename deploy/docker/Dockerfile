# syntax=docker/dockerfile:1.7
# =============================================================================
# SAPA JIWA — Multi-Stage Production / Staging Dockerfile (Non-Root, Terpisah)
# =============================================================================
# Berkas ini adalah RANCANGAN TEMPLATE untuk server staging/produksi sekolah
# dengan arsitektur multi-container (lihat deploy/docker/docker-compose.staging.yml).
# Berbeda dari Dockerfile root (khusus demo Render all-in-one), image ini:
#   - Memisahkan target `app` (PHP-FPM/Reverb/Scheduler/Queue) dan `nginx`.
#   - Menjalankan seluruh proses runtime sebagai non-root (`www-data` / `nginx`).
#   - Tidak memasukkan secret (.env, APP_KEY, DB_PASSWORD, REVERB_APP_SECRET,
#     SAPA_BACKUP_ENCRYPTION_KEY) ke dalam layer image.
#   - Tidak menanamkan `localhost` atau `127.0.0.1` ke bundel frontend produksi.
# =============================================================================

ARG PG_MAJOR=17

# -----------------------------------------------------------------------------
# Tahap 1: Basis PHP 8.4 + Ekstensi + Klien PostgreSQL + Dependency Composer
# -----------------------------------------------------------------------------
FROM php:8.4-fpm-bookworm AS php-base

ARG PG_MAJOR=17

ENV DEBIAN_FRONTEND=noninteractive \
    COMPOSER_NO_INTERACTION=1

RUN apt-get update && apt-get install -y --no-install-recommends \
        ca-certificates \
        curl \
        gnupg \
        libfcgi-bin \
        libfreetype6-dev \
        libicu-dev \
        libjpeg62-turbo-dev \
        libonig-dev \
        libpng-dev \
        libpq-dev \
        libzip-dev \
        unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath \
        gd \
        intl \
        mbstring \
        opcache \
        pcntl \
        pdo_pgsql \
        pgsql \
        zip \
    && install -d /usr/share/postgresql-common/pgdg \
    && curl -fsSL https://www.postgresql.org/media/keys/ACCC4CF8.asc \
        -o /usr/share/postgresql-common/pgdg/apt.postgresql.org.asc \
    && echo "deb [signed-by=/usr/share/postgresql-common/pgdg/apt.postgresql.org.asc] https://apt.postgresql.org/pub/repos/apt bookworm-pgdg main" \
        > /etc/apt/sources.list.d/pgdg.list \
    && apt-get update \
    && apt-get install -y --no-install-recommends "postgresql-client-${PG_MAJOR}" \
    && apt-get purge -y --auto-remove gnupg \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

WORKDIR /var/www/html

COPY composer.json composer.lock ./
RUN composer install \
        --no-dev \
        --no-interaction \
        --no-progress \
        --prefer-dist \
        --no-scripts \
        --no-autoloader

# -----------------------------------------------------------------------------
# Tahap 2: Build Aset Frontend (Vite 8 + Tailwind CSS v4)
# -----------------------------------------------------------------------------
FROM node:24-bookworm-slim AS assets

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

COPY vite.config.js ./
COPY resources ./resources
COPY public ./public

# Tailwind memindai template pagination bawaan Laravel.
COPY --from=php-base \
    /var/www/html/vendor/laravel/framework/src/Illuminate/Pagination/resources/views/ \
    ./vendor/laravel/framework/src/Illuminate/Pagination/resources/views/

# HANYA kunci publik Reverb yang boleh menjadi build argument.
# Biarkan VITE_REVERB_HOST/PORT/SCHEME kosong agar resources/js/echo.js otomatis
# menggunakan same-origin (window.location) di balik Nginx, atau isi domain resmi
# staging/produksi — JANGAN pernah isi localhost atau 127.0.0.1.
ARG VITE_REVERB_APP_KEY=""
ARG VITE_REVERB_HOST=""
ARG VITE_REVERB_PORT=""
ARG VITE_REVERB_SCHEME=""

ENV VITE_REVERB_APP_KEY=${VITE_REVERB_APP_KEY} \
    VITE_REVERB_HOST=${VITE_REVERB_HOST} \
    VITE_REVERB_PORT=${VITE_REVERB_PORT} \
    VITE_REVERB_SCHEME=${VITE_REVERB_SCHEME}

RUN mkdir -p public/build storage/framework/views \
    && npm run build \
    && if grep -RqsE '(127\.0\.0\.1|localhost)' public/build/assets/*.js; then \
         echo "FATAL: Bundel frontend produksi masih mengandung 127.0.0.1 atau localhost!" >&2; \
         exit 1; \
       fi

# -----------------------------------------------------------------------------
# Tahap 3: Runtime Aplikasi (PHP-FPM / Reverb / Scheduler / Queue) — Non-Root
# -----------------------------------------------------------------------------
FROM php-base AS app

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr

COPY --chown=www-data:www-data . .
COPY --from=assets --chown=www-data:www-data /app/public/build ./public/build

COPY deploy/docker/php.ini /usr/local/etc/php/conf.d/zz-sapa-jiwa.ini
COPY deploy/docker/php-fpm.conf /usr/local/etc/php-fpm.d/www.conf
COPY deploy/docker/entrypoint.sh /usr/local/bin/sapa-entrypoint

RUN composer dump-autoload --no-dev --optimize --no-scripts \
    && rm -f /usr/local/bin/composer \
    && chmod 0755 /usr/local/bin/sapa-entrypoint \
    && mkdir -p \
        storage/app/private/attachments \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
        /var/backups/sapa-jiwa \
    && chown -R www-data:www-data storage bootstrap/cache /var/backups/sapa-jiwa \
    && chmod -R u+rwX,g+rX,o-rwx storage bootstrap/cache \
    && chmod 0700 /var/backups/sapa-jiwa

USER www-data

EXPOSE 9000

HEALTHCHECK --interval=30s --timeout=5s --start-period=25s --retries=3 \
    CMD ["sh", "-c", "REQUEST_METHOD=GET SCRIPT_NAME=/index.php REQUEST_URI=/up SCRIPT_FILENAME=/var/www/html/public/index.php cgi-fcgi -bind -connect 127.0.0.1:9000 | grep -q 'Application up'"]

ENTRYPOINT ["/usr/local/bin/sapa-entrypoint"]
CMD ["php-fpm"]

# -----------------------------------------------------------------------------
# Tahap 4: Reverse Proxy Nginx Non-Root (Hanya Aset Publik, Tanpa Kode PHP)
# -----------------------------------------------------------------------------
FROM nginxinc/nginx-unprivileged:1.27-alpine AS nginx

COPY --from=assets --chown=101:101 /app/public /var/www/html/public
COPY --chown=101:101 deploy/docker/nginx.staging.conf.template /etc/nginx/templates/default.conf.template

EXPOSE 8080 8443

HEALTHCHECK --interval=30s --timeout=5s --start-period=15s --retries=3 \
    CMD ["wget", "-qO-", "http://127.0.0.1:8080/up"]
