#!/usr/bin/env bash
# =============================================================================
# Entrypoint Non-Root Multi-Role Container — SAPA JIWA (Staging / Produksi)
# =============================================================================
# Peran yang didukung:
#   - php-fpm   : server web aplikasi utama
#   - reverb    : server WebSocket Laravel Reverb (internal port 8080)
#   - scheduler : penjadwalan Laravel (`schedule:work`)
#   - queue     : worker antrean database (`queue:work`)
#
# Catatan keamanan:
#   - Tidak pernah menjalankan `db:seed` secara otomatis.
#   - Tidak pernah menimpa atau mereset database.
#   - Gagal cepat jika variabel wajib kosong atau bundel Vite memuat localhost.
# =============================================================================
set -Eeuo pipefail

cd /var/www/html

fail() {
    echo "FATAL: $*" >&2
    exit 1
}

# 1. Validasi environment dasar (tanpa mencetak nilai secret).
[[ -n "${APP_KEY:-}" ]] || fail "APP_KEY wajib diisi melalui environment runtime."
[[ "${APP_KEY}" == base64:* ]] || fail "Format APP_KEY harus diawali 'base64:'."
[[ -n "${DB_HOST:-}" && -n "${DB_DATABASE:-}" && -n "${DB_USERNAME:-}" && -n "${DB_PASSWORD:-}" ]] \
    || fail "Konfigurasi DB_HOST, DB_DATABASE, DB_USERNAME, dan DB_PASSWORD wajib diisi."

if [[ "${APP_ENV:-production}" == "production" && "${APP_DEBUG:-false}" == "true" ]]; then
    fail "APP_DEBUG tidak boleh bernilai true pada APP_ENV=production."
fi

# 2. Pastikan direktori runtime yang dapat ditulis sudah tersedia.
mkdir -p \
    storage/app/private/attachments \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

# 3. Pastikan bundel frontend ada dan bersih dari alamat pengembangan lokal.
[[ -f public/build/manifest.json ]] || fail "Bundel frontend public/build/manifest.json tidak ditemukan."

if [[ "${APP_ENV:-production}" == "production" ]]; then
    if grep -RqsE '(127\.0\.0\.1|localhost)' public/build/assets/*.js 2>/dev/null; then
        fail "Bundel frontend produksi terdeteksi memuat 127.0.0.1 atau localhost."
    fi
fi

role="${1:-php-fpm}"

case "$role" in
    php-fpm)
        php artisan package:discover --ansi --no-interaction
        php artisan config:cache --no-interaction
        php artisan route:cache --no-interaction
        php artisan view:cache --no-interaction
        exec /usr/local/sbin/php-fpm --nodaemonize
        ;;
    reverb)
        php artisan config:cache --no-interaction
        exec php artisan reverb:start --host=0.0.0.0 --port=8080 --no-interaction
        ;;
    scheduler)
        php artisan config:cache --no-interaction
        exec php artisan schedule:work --no-interaction
        ;;
    queue)
        php artisan config:cache --no-interaction
        exec php artisan queue:work --sleep=3 --tries=3 --timeout=90 --no-interaction
        ;;
    *)
        exec "$@"
        ;;
esac
