# syntax=docker/dockerfile:1.7

# ---------------------------------------------------------------------------
# SAPA JIWA — image demo publik (Nginx + PHP-FPM + Reverb + scheduler).
#
# Satu container menjalankan seluruh proses agar WebSocket dapat diproksikan
# same-origin melalui Nginx pada path /app dan /apps. Database tetap berada
# di layanan PostgreSQL terpisah (Render Postgres).
# ---------------------------------------------------------------------------

# ---------------------------------------------------------------------------
# Tahap 1: basis PHP + dependency Composer
#
# Tahap ini dipakai bersama oleh build aset (untuk view pagination Laravel)
# dan runtime, sehingga Composer hanya dijalankan sekali.
# ---------------------------------------------------------------------------
FROM php:8.4-fpm-bookworm AS php-base

ENV DEBIAN_FRONTEND=noninteractive \
    APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    BROADCAST_CONNECTION=reverb \
    COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_NO_INTERACTION=1

# Ekstensi yang dibutuhkan Laravel, Reverb, dan PhpSpreadsheet.
RUN apt-get update && apt-get install -y --no-install-recommends \
        ca-certificates \
        curl \
        git \
        gettext-base \
        libfreetype6-dev \
        libicu-dev \
        libjpeg62-turbo-dev \
        libonig-dev \
        libpng-dev \
        libpq-dev \
        libzip-dev \
        nginx \
        supervisor \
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
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Klien PostgreSQL 18 agar pg_dump/pg_restore cocok dengan Render Postgres 18.
RUN install -d /usr/share/postgresql-common/pgdg \
    && curl -fsSL https://www.postgresql.org/media/keys/ACCC4CF8.asc \
        -o /usr/share/postgresql-common/pgdg/apt.postgresql.org.asc \
    && echo "deb [signed-by=/usr/share/postgresql-common/pgdg/apt.postgresql.org.asc] https://apt.postgresql.org/pub/repos/apt bookworm-pgdg main" \
        > /etc/apt/sources.list.d/pgdg.list \
    && apt-get update \
    && apt-get install -y --no-install-recommends postgresql-client-18 \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

WORKDIR /var/www/html

# Lapisan dependency dipisahkan dari kode agar cache build lebih efektif.
# Autoloader dibuat pada tahap runtime setelah kode aplikasi tersedia.
COPY composer.json composer.lock ./
RUN composer install \
        --no-dev \
        --no-interaction \
        --no-progress \
        --prefer-dist \
        --no-scripts \
        --no-autoloader

# ---------------------------------------------------------------------------
# Tahap 2: build aset frontend
# ---------------------------------------------------------------------------
FROM node:24-bookworm-slim AS assets

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

COPY vite.config.js ./
COPY resources ./resources

# app.css memindai view pagination bawaan Laravel. Tanpa berkas ini, kelas
# Tailwind untuk pagination tidak ikut ke bundel produksi.
COPY --from=php-base \
    /var/www/html/vendor/laravel/framework/src/Illuminate/Pagination/resources/views/ \
    ./vendor/laravel/framework/src/Illuminate/Pagination/resources/views/

# Render meneruskan environment variable sebagai build argument. Hanya
# REVERB_APP_KEY (kunci publik untuk klien) yang ikut dibangun ke bundel.
# REVERB_APP_SECRET dan APP_KEY tidak boleh menjadi build argument.
ARG REVERB_APP_KEY=""
ENV VITE_REVERB_APP_KEY=${REVERB_APP_KEY}

RUN mkdir -p public storage/framework/views \
    && npm run build

# ---------------------------------------------------------------------------
# Tahap 3: runtime PHP
# ---------------------------------------------------------------------------
FROM php-base AS runtime

COPY . .

COPY --from=assets /app/public/build ./public/build

RUN composer dump-autoload --no-dev --optimize --no-scripts \
    && mkdir -p \
        storage/app/private/attachments \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rwX storage bootstrap/cache

COPY deploy/render/nginx.conf.template /etc/nginx/templates/sapa-jiwa.conf.template
COPY deploy/render/php-fpm-www.conf /usr/local/etc/php-fpm.d/www.conf
COPY deploy/render/php.ini /usr/local/etc/php/conf.d/zz-sapa-jiwa.ini
COPY deploy/render/supervisord.conf /etc/supervisor/supervisord.conf
COPY deploy/render/entrypoint.sh /usr/local/bin/sapa-entrypoint

RUN chmod +x /usr/local/bin/sapa-entrypoint \
    && rm -f /etc/nginx/sites-enabled/default

EXPOSE 10000

ENTRYPOINT ["/usr/local/bin/sapa-entrypoint"]
CMD ["supervisord", "-c", "/etc/supervisor/supervisord.conf", "-n"]
