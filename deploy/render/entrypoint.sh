#!/usr/bin/env bash
#
# Entrypoint container demo SAPA JIWA di Render.
# Tugas: validasi environment, siapkan storage, jalankan migration/seed,
# cache konfigurasi, lalu serahkan proses ke Supervisor.
#
set -Eeuo pipefail

umask 0002

APP_DIR="/var/www/html"
cd "$APP_DIR"

fail() {
    echo "FATAL: $*" >&2
    exit 1
}

trap 'echo "FATAL: entrypoint gagal pada baris ${LINENO}." >&2' ERR

# ---------------------------------------------------------------------------
# 1. Validasi environment wajib
# ---------------------------------------------------------------------------
PORT="${PORT:-10000}"
[[ "$PORT" =~ ^[0-9]+$ ]] || fail "PORT harus berupa angka, diterima: ${PORT}"
export PORT

if [[ -z "${APP_KEY:-}" ]]; then
    fail "APP_KEY belum diisi. Buat dengan 'php artisan key:generate --show' lalu simpan sebagai environment variable APP_KEY."
fi

if [[ "${APP_KEY}" != base64:* ]]; then
    fail "APP_KEY harus diawali 'base64:'. Gunakan output 'php artisan key:generate --show'."
fi

if ! php -r '$key = (string) getenv("APP_KEY"); $decoded = base64_decode(substr($key, 7), true); exit($decoded !== false && strlen($decoded) === 32 ? 0 : 1);'; then
    fail "APP_KEY tidak valid: isi base64 harus mendekode menjadi 32 byte."
fi

: "${DB_HOST:?DB_HOST wajib diisi}"
: "${DB_PORT:?DB_PORT wajib diisi}"
: "${DB_DATABASE:?DB_DATABASE wajib diisi}"
: "${DB_USERNAME:?DB_USERNAME wajib diisi}"
: "${DB_PASSWORD:?DB_PASSWORD wajib diisi}"

export DB_CONNECTION="${DB_CONNECTION:-pgsql}"

# APP_URL dipakai untuk tautan CLI/email. Di Render, RENDER_EXTERNAL_URL
# tersedia otomatis sehingga tidak perlu diisi manual untuk domain onrender.com.
if [[ -z "${APP_URL:-}" && -n "${RENDER_EXTERNAL_URL:-}" ]]; then
    export APP_URL="${RENDER_EXTERNAL_URL}"
fi

if [[ -z "${APP_URL:-}" ]]; then
    export APP_URL="http://localhost:${PORT}"
fi

APP_URL="${APP_URL%/}"
export APP_URL

[[ "$APP_URL" =~ ^https?:// ]] || fail "APP_URL harus diawali http:// atau https://, diterima: ${APP_URL}"

# Render berada di belakang edge proxy yang mengakhiri TLS. Tanpa trusted
# proxy, Laravel mengira request masih HTTP dan cookie Secure tidak terkirim.
if [[ -z "${TRUSTED_PROXIES:-}" && "${RENDER:-}" == "true" ]]; then
    export TRUSTED_PROXIES="*"
fi

if [[ "${BROADCAST_CONNECTION:-reverb}" == "reverb" ]]; then
    : "${REVERB_APP_ID:?REVERB_APP_ID wajib diisi}"
    : "${REVERB_APP_KEY:?REVERB_APP_KEY wajib diisi}"
    : "${REVERB_APP_SECRET:?REVERB_APP_SECRET wajib diisi}"
fi

# ---------------------------------------------------------------------------
# 2. Siapkan direktori storage
# ---------------------------------------------------------------------------
mkdir -p \
    storage/app/private/attachments \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache

# ---------------------------------------------------------------------------
# 3. Pastikan bundel frontend cocok dengan konfigurasi Reverb
# ---------------------------------------------------------------------------
[[ -f public/build/manifest.json ]] || fail "Bundel frontend tidak ditemukan di public/build. Build image tidak lengkap."

if [[ "${BROADCAST_CONNECTION:-reverb}" == "reverb" ]]; then
    if ! grep -RqsF -- "${REVERB_APP_KEY}" public/build/assets; then
        fail "REVERB_APP_KEY tidak ditemukan di bundel frontend. Pastikan nilainya tersedia sebagai build argument saat image dibangun."
    fi
fi

# ---------------------------------------------------------------------------
# 4. Konfigurasi Nginx (port dinamis dari Render)
# ---------------------------------------------------------------------------
envsubst '${PORT}' \
    < /etc/nginx/templates/sapa-jiwa.conf.template \
    > /etc/nginx/conf.d/default.conf

# ---------------------------------------------------------------------------
# 5. Discovery paket, migration, dan data demo opsional
# ---------------------------------------------------------------------------
echo "Menjalankan package discovery..."
php artisan package:discover --ansi

echo "Menjalankan migration..."
attempt=1
until php artisan migrate --force --no-interaction; do
    if (( attempt >= 10 )); then
        fail "Migration gagal setelah 10 percobaan. Periksa log di atas dan koneksi database Render."
    fi

    echo "Database belum siap; percobaan ${attempt}/10, menunggu 5 detik..."
    attempt=$((attempt + 1))
    sleep 5
done

if [[ "${SAPA_DEMO_SEED:-false}" == "true" ]]; then
    echo "Mengisi data demo sintetis..."
    php artisan db:seed --class=DemoDataSeeder --force --no-interaction
fi

# ---------------------------------------------------------------------------
# 6. Cache produksi
# ---------------------------------------------------------------------------
echo "Membangun cache konfigurasi, rute, dan view..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Cache ditulis sebagai root; berikan kepemilikan agar PHP-FPM dapat
# membaca/menulis ulang bila diperlukan.
chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache

echo "SAPA JIWA siap menerima koneksi pada port ${PORT}."

if [[ $# -eq 0 ]]; then
    set -- supervisord -c /etc/supervisor/supervisord.conf -n
fi

exec "$@"
