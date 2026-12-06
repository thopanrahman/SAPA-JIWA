# Panduan Native Deployment (Linux / aaPanel) — SAPA JIWA

Panduan ini menyajikan urutan langkah instalasi **dari nol hingga aplikasi aktif online** menggunakan metode **Native Deployment Linux** (Nginx + PHP-FPM + PostgreSQL + systemd/Cron + ClamAV) yang kompatibel dengan pengelolaan **aaPanel**.

> [!NOTE]
> **Konvensi Path & User pada Panduan Ini**:
> - **Lingkungan aaPanel** *(umumnya)*: direktori aplikasi `/www/wwwroot/<DOMAIN_SEKOLAH>`, user/group `www:www`, PHP CLI `/www/server/php/84/bin/php`, socket PHP-FPM `/tmp/php-cgi-84.sock`.
> - **Lingkungan Linux Standar (Ubuntu/Debian tanpa aaPanel)**: direktori aplikasi `/var/www/sapa-jiwa`, user/group `sapa:www-data`, PHP CLI `/usr/bin/php8.4`, socket PHP-FPM `/run/php/php8.4-fpm.sock`.
>
> Sesuaikan path dan user pada perintah berikut sesuai jawaban di `SERVER_INFORMATION_CHECKLIST.md`. Untuk kesederhanaan contoh, variabel `<APP_DIR>` dan `<PHP_BIN>` menandai lokasi yang perlu disesuaikan.

---

## Ringkasan Pemisahan Tahap

| Tahap | Pelaksana | Ringkasan |
|---|---|---|
| **Tahap 0** | **Tim Pengembang** | Menyiapkan dan memverifikasi paket `SAPA_JIWA_DEPLOYMENT_HANDOVER.zip` bebas kredensial/data pribadi, lalu menyerahkannya ke Tim IT Sekolah. |
| **Tahap 1–11** | **Administrator Server / Tim IT Sekolah** | Memeriksa server, memasang prasyarat, mengekstrak kode, membuat DB, menyusun `.env`, menginstal dependency PHP & build Vite, menjalankan migrasi, mengonfigurasi Nginx + SSL, menyalakan Reverb + Scheduler + ClamAV, dan menjalankan pengujian pasca-deploy. |

---

## Tahap 0 — Penyerahan Paket (Dijalankan oleh Tim Pengembang)

Paket handover telah disiapkan oleh Tim Pengembang dalam bentuk berkas:
- `SAPA_JIWA_DEPLOYMENT_HANDOVER.zip`

Tim Pengembang menyerahkan berkas ZIP beserta checksum SHA-256 kepada Tim IT Sekolah melalui media aman (USB/transfer internal/storage resmi sekolah — **bukan** repositori publik).

### Verifikasi Integritas Paket di Server (Administrator Server)

- **Pelaksana**: Administrator Server.
- **Tujuan**: Memastikan berkas ZIP tidak rusak saat pemindahan ke server.
- **Direktori**: Direktori tempat ZIP diunggah (mis. `/tmp` atau `/root/handover`).
- **Pengguna / Hak Akses**: `root` atau akun `sudo`.
- **Hasil yang Diharapkan**: Nilai SHA-256 cocok dengan checksum yang diberikan Tim Pengembang.

```bash
sha256sum SAPA_JIWA_DEPLOYMENT_HANDOVER.zip
```

---

## Tahap 1 — Verifikasi & Penyiapan Prasyarat Server (Administrator Server)

### 1.1 Periksa Kondisi Server & Lengkapi `SERVER_INFORMATION_CHECKLIST.md`

Pastikan server memenuhi persyaratan di `SERVER_REQUIREMENTS.md` (terutama versi PHP >= 8.3 / 8.4, PostgreSQL >= 14, Composer 2, Node.js 22/24, dan RAM tersedia bila mengaktifkan ClamAV).

### 1.2 Pemasangan PHP 8.4 + Ekstensi Wajib

#### Jalur A — Jika Menggunakan aaPanel
1. Akses panel aaPanel di `localhost` (konsol lokal server atau SSH tunnel).
2. Buka **App Store → PHP 8.4** (atau PHP 8.3 jika 8.4 belum tersedia di aaPanel server Anda) lalu klik **Install**.
3. Setelah terpasang, klik **Settings** pada PHP 8.4:
   - Tab **Install extensions**: pastikan terpasang `pgsql`, `pdo_pgsql`, `fileinfo`, `intl`, `opcache`, `exif` *(ekstensi inti seperti `mbstring`, `openssl`, `zip`, `gd`, `bcmath`, `xml`, `curl` umumnya sudah terkompilasi — verifikasi lewat CLI)*.
   - Tab **Disabled functions**: **hapus** `proc_open`, `putenv`, `pcntl_signal`, `pcntl_async_signals`, `pcntl_alarm`, `pcntl_waitpid` dari daftar blokir (lihat alasan teknis di `SERVER_REQUIREMENTS.md`).
   - Tab **Configuration**: sesuaikan nilai dari `docs/deployment/handover/templates/php-production.ini.example` (`memory_limit = 256M`, `upload_max_filesize = 12M`, `post_max_size = 55M`, `max_execution_time = 120`, `expose_php = Off`, `display_errors = Off`).

#### Jalur B — Jika Menggunakan Ubuntu 22.04/24.04 LTS Standar (`apt`)
- **Tujuan**: Memasang PHP 8.4-FPM, PHP CLI, dan seluruh ekstensi wajib.
- **Direktori**: Direktori mana saja.
- **Pengguna / Hak Akses**: `root` / `sudo`.
- **Hasil yang Diharapkan**: `php8.4 -v` dan `php8.4 -m` menampilkan seluruh ekstensi wajib.

```bash
sudo apt update
sudo apt install -y software-properties-common curl unzip git
sudo add-apt-repository -y ppa:ondrej/php
sudo apt update
sudo apt install -y php8.4-fpm php8.4-cli php8.4-pgsql php8.4-mbstring \
    php8.4-xml php8.4-curl php8.4-zip php8.4-bcmath php8.4-gd php8.4-intl \
    php8.4-opcache
```

#### Verifikasi Ekstensi PHP (Berlaku untuk aaPanel maupun Linux Standar)

- **Tujuan**: Memastikan seluruh ekstensi PHP wajib terpasang dan `proc_open` aktif.
- **Direktori**: Direktori mana saja.
- **Pengguna / Hak Akses**: User biasa / `root`.
- **Hasil yang Diharapkan**: Menampilkan PHP `8.3+`/`8.4+`, seluruh ekstensi wajib tersedia (`MISSING: none`), dan `proc_open=OK`.

```bash
# Pada aaPanel ganti PHP_BIN menjadi /www/server/php/84/bin/php
PHP_BIN=$(command -v /www/server/php/84/bin/php || command -v php8.4 || command -v php)
$PHP_BIN -v
$PHP_BIN -r '
$req = ["pdo_pgsql","pgsql","mbstring","openssl","fileinfo","zip","bcmath","intl","gd","xml","xmlreader","xmlwriter","dom","libxml","SimpleXML","ctype","curl","json","tokenizer","filter","hash","iconv","zlib"];
$loaded = array_map("strtolower", get_loaded_extensions());
$miss = array_filter($req, fn($e) => !in_array(strtolower($e), $loaded, true));
echo "MISSING: " . ($miss ? implode(", ", $miss) : "none") . PHP_EOL;
echo "proc_open=" . (function_exists("proc_open") ? "OK" : "DISABLED") . PHP_EOL;
echo "stream_socket_client=" . (function_exists("stream_socket_client") ? "OK" : "DISABLED") . PHP_EOL;
'
```

### 1.3 Pemasangan Composer 2 dan Node.js 22/24 LTS

- **Tujuan**: Memastikan Composer 2 dan Node.js 22/24 LTS tersedia untuk instalasi dependency dan build frontend Vite.
- **Direktori**: Direktori mana saja.
- **Pengguna / Hak Akses**: `root` / `sudo`.
- **Hasil yang Diharapkan**: `composer --version` (>= 2.x), `node -v` (>= v22.13 atau v24.x), `npm -v` tampil tanpa error.

```bash
# Cek jika sudah terpasang
composer --version || {
    curl -sS https://getcomposer.org/installer -o /tmp/composer-setup.php
    sudo php /tmp/composer-setup.php --install-dir=/usr/local/bin --filename=composer
    rm -f /tmp/composer-setup.php
}

# Cek Node.js (harus >= 22.13 atau 24 LTS untuk Vite 8)
node -v || {
    curl -fsSL https://deb.nodesource.com/setup_22.x | sudo -E bash -
    sudo apt install -y nodejs
}
composer --version && node -v && npm -v
```

*(Pada aaPanel, Node.js juga dapat dipasang via App Store → Node.js Version Manager, namun pastikan versi yang aktif di CLI adalah 22.13+ atau 24 LTS.)*

---

## Tahap 2 — Penyiapan Direktori Aplikasi, Log, dan Backup Terpisah

- **Pelaksana**: Administrator Server.
- **Tujuan**: Membuat direktori aplikasi, direktori backup di luar folder aplikasi (`/var/backups/sapa-jiwa`), direktori log layanan (`/var/log/sapa-jiwa`), dan mengekstrak paket ZIP handover.
- **Direktori**: Direktori tempat `SAPA_JIWA_DEPLOYMENT_HANDOVER.zip` disimpan.
- **Pengguna / Hak Akses**: `root` / `sudo`.
- **Hasil yang Diharapkan**: Seluruh source code SAPA JIWA berada di `<APP_DIR>` dan direktori `/var/backups/sapa-jiwa` serta `/var/log/sapa-jiwa` siap digunakan.

```bash
# Sesuaikan APP_DIR, APP_USER, dan APP_GROUP:
# - aaPanel      : APP_DIR=/www/wwwroot/<DOMAIN_SEKOLAH>, APP_USER=www, APP_GROUP=www
# - Linux standar: APP_DIR=/var/www/sapa-jiwa, APP_USER=sapa, APP_GROUP=www-data
APP_DIR="/www/wwwroot/<DOMAIN_SEKOLAH>"
APP_USER="www"
APP_GROUP="www"

sudo mkdir -p "$APP_DIR"
sudo install -d -o "$APP_USER" -g "$APP_GROUP" -m 0750 /var/backups/sapa-jiwa
sudo install -d -o "$APP_USER" -g "$APP_GROUP" -m 0750 /var/log/sapa-jiwa

# Ekstrak paket handover ke direktori aplikasi
sudo unzip -q SAPA_JIWA_DEPLOYMENT_HANDOVER.zip -d "$APP_DIR"
sudo chown -R "$APP_USER:$APP_GROUP" "$APP_DIR"

# Verifikasi berkas penting tersedia dan tidak ada .env lokal terbawa
ls -la "$APP_DIR"
test ! -f "$APP_DIR/.env" && echo "OK: Tidak ada .env bawaan di paket"
```

> [!WARNING]
> **Peringatan Khusus aaPanel (`.user.ini` / `open_basedir`)**:
> Jika Anda membuat situs lewat GUI aaPanel terlebih dahulu, aaPanel otomatis membuat berkas tersembunyi `public/.user.ini` (berisi `open_basedir=/www/wwwroot/<DOMAIN>/public/:/tmp/`) yang dilindungi atribut *immutable* (`chattr +i`). Hal tersebut akan **mematahkan Laravel** karena `public/index.php` membutuhkan akses ke `../vendor`, `../storage`, `/var/backups/sapa-jiwa`, dan `/run/clamav/clamd.ctl`.
> Di GUI aaPanel → **Website → Settings → Site directory**, **matikan centang `Anti-XSS attack (open_basedir)`** (atau hapus `.user.ini` setelah melepas atribut `chattr -i`).

---

## Tahap 3 — Penyiapan Database PostgreSQL

Ikuti langkah lengkap pada **`DATABASE_SETUP.md`** Bagian 1 sampai Bagian 3:
1. Pastikan PostgreSQL >= 14 berjalan hanya pada `127.0.0.1:5432`.
2. Buat role non-superuser `sapa_jiwa_migrate` dan `sapa_jiwa_app`.
3. Buat database `sapa_jiwa` ber-encoding `UTF8` dengan hak skema `public` kompatibel PostgreSQL 15+.
4. Verifikasi koneksi `psql -h 127.0.0.1 -p 5432 -U sapa_jiwa_app -d sapa_jiwa`.

---

## Tahap 4 — Penyusunan `.env` Produksi dan Pembangkitan Kunci

Ikuti rincian setiap variabel di **`PRODUCTION_ENV_GUIDE.md`**.

- **Pelaksana**: Administrator Server.
- **Tujuan**: Membuat `.env` produksi dari template aman, membangkitkan seluruh rahasia unik, dan mengunci hak akses berkas `640`.
- **Direktori**: `<APP_DIR>` (root aplikasi).
- **Pengguna / Hak Akses**: `<APP_USER>` (`www` atau `sapa`).
- **Hasil yang Diharapkan**: Berkas `.env` terisi lengkap dengan nilai produksi dan hak akses `-rw-r-----` (`640`).

```bash
cd "$APP_DIR"
sudo -u "$APP_USER" cp docs/deployment/handover/templates/env.production.template .env
sudo chmod 640 .env

# Bangkitkan kunci acak (catat SAPA_BACKUP_ENCRYPTION_KEY di brankas IT di luar server!)
echo "=== SAPA_BACKUP_ENCRYPTION_KEY ==="
sudo -u "$APP_USER" $PHP_BIN -r 'echo "base64:" . base64_encode(random_bytes(32)) . PHP_EOL;'
echo "=== REVERB_APP_ID / KEY / SECRET ==="
shuf -i 100000-999999 -n 1
openssl rand -hex 16
openssl rand -hex 32
```

Edit `.env` menggunakan `sudo -u "$APP_USER" nano .env` dan isi seluruh placeholder (`APP_URL`, `DB_PASSWORD`, `REVERB_*`, `VITE_REVERB_*`, `MAIL_*`, `SAPA_BACKUP_PATH`, `SAPA_BACKUP_ENCRYPTION_KEY`, `PG_DUMP_PATH`, `PG_RESTORE_PATH`, `CLAMAV_SOCKET`).
*(Biarkan `CLAMAV_ENABLED=false` dulu sampai Tahap 9 selesai memverifikasi daemon `clamd`, lalu ubah ke `true` sebelum go-live.)*

---

## Tahap 5 — Instalasi Dependency PHP (Composer) & Generate `APP_KEY`

- **Pelaksana**: Administrator Server.
- **Tujuan**: Memasang seluruh paket PHP produksi sesuai `composer.lock` tanpa paket dev, lalu membangkitkan `APP_KEY`.
- **Direktori**: `<APP_DIR>`.
- **Pengguna / Hak Akses**: `<APP_USER>` (`www` atau `sapa`).
- **Hasil yang Diharapkan**: Direktori `vendor/` terbentuk tanpa error, `APP_KEY=base64:...` terisi di `.env`.

```bash
cd "$APP_DIR"
# Jika PHP default bukan 8.4 (umum pada aaPanel), panggil composer melalui PHP_BIN:
COMPOSER_BIN=$(command -v composer)
sudo -u "$APP_USER" "$PHP_BIN" "$COMPOSER_BIN" install --no-dev --optimize-autoloader --no-interaction

# Generate APP_KEY produksi (jalankan 1x saja pada instalasi baru!)
sudo -u "$APP_USER" "$PHP_BIN" artisan key:generate --force
```

---

## Tahap 6 — Build Aset Frontend Produksi (Vite)

> [!IMPORTANT]
> **Urutan Wajib**: Jalankan langkah ini **SETELAH** `REVERB_APP_KEY` dan `VITE_REVERB_*` diisi benar di `.env` produksi!

- **Pelaksana**: Administrator Server.
- **Tujuan**: Memasang paket build frontend deterministik (`npm ci`), membangun aset CSS/JS/font ke `public/build/`, dan memverifikasi bundel bebas `127.0.0.1` / `localhost`.
- **Direktori**: `<APP_DIR>`.
- **Pengguna / Hak Akses**: `<APP_USER>` (`www` atau `sapa`).
- **Hasil yang Diharapkan**: Tercipta `public/build/manifest.json`, aset CSS/JS, dan 12 berkas font `.woff2`; pencarian `127.0.0.1` dan `localhost` pada `public/build/assets/*.js` menghasilkan **0 kecocokan**.

```bash
cd "$APP_DIR"
sudo -u "$APP_USER" npm ci --no-audit
sudo -u "$APP_USER" npm run build

# Verifikasi wajib: bundel produksi TIDAK BOLEH mengandung 127.0.0.1 atau localhost
ls -la public/build/manifest.json public/build/assets/
if grep -qE '127\.0\.0\.1|localhost' public/build/assets/*.js; then
    echo "GAGAL: Bundel JS masih memuat 127.0.0.1 atau localhost! Periksa VITE_REVERB_* di .env lalu build ulang."
    exit 1
else
    echo "LULUS: Bundel produksi bebas 127.0.0.1 dan localhost."
fi
```

*(Opsional pasca-build: Direktori `node_modules/` tidak dibutuhkan saat runtime, namun boleh dipertahankan bila server melakukan build ulang saat pembaruan rilis berikutnya.)*

---

## Tahap 7 — Migrasi Database, Akun Awal, Permission, & Cache Optimasi

### 7.1 Jalankan Seluruh 17 Migrasi

Ikuti perintah di **`DATABASE_SETUP.md` Bagian 5** menggunakan akun `sapa_jiwa_migrate`, lalu pastikan `php artisan migrate:status` menunjukkan **17/17 `Ran`**.

### 7.2 Buat Akun Pengelola Sistem Pertama (Produksi) atau Data Dummy (Staging)

- **Produksi**: Ikuti **`DATABASE_SETUP.md` Bagian 6B** (membuat 1 akun `system_admin` via `tinker`, **tanpa** `DemoDataSeeder`).
- **Staging (uji coba saja)**: Ikuti **`DATABASE_SETUP.md` Bagian 6A** (`DemoDataSeeder`).

### 7.3 Atur Hak Akses Direktori & Optimasi Cache Laravel

- **Pelaksana**: Administrator Server.
- **Tujuan**: Mengamankan kepemilikan dan mode berkas `storage/`, `bootstrap/cache/`, `.env`, serta membangun cache konfigurasi, rute, dan view produksi.
- **Direktori**: `<APP_DIR>`.
- **Pengguna / Hak Akses**: `root`/`sudo` untuk `chown`/`chmod`, lalu `<APP_USER>` untuk Artisan.
- **Hasil yang Diharapkan**: Tidak ada error permission; `config:cache`, `route:cache`, `view:cache` berhasil; tidak ada symlink `public/storage`.

```bash
cd "$APP_DIR"

# Pastikan direktori runtime privat tersedia
sudo -u "$APP_USER" mkdir -p storage/app/private/attachments \
    storage/app/private/attachments-staging \
    storage/app/private/attachments-quarantine \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

# Terapkan hak akses aman (jangan pernah gunakan chmod 777)
sudo chown -R "$APP_USER:$APP_GROUP" storage bootstrap/cache
sudo find storage bootstrap/cache -type d -exec chmod 750 {} \;
sudo find storage bootstrap/cache -type f -exec chmod 640 {} \;
sudo chmod 640 .env

# Pastikan TIDAK ada symlink public/storage
test ! -L public/storage && echo "OK: Tidak ada symlink public/storage"

# Bangun cache produksi
sudo -u "$APP_USER" "$PHP_BIN" artisan optimize:clear
sudo -u "$APP_USER" "$PHP_BIN" artisan config:cache
sudo -u "$APP_USER" "$PHP_BIN" artisan route:cache
sudo -u "$APP_USER" "$PHP_BIN" artisan view:cache
```

---

## Tahap 8 — Konfigurasi Nginx, Domain, dan SSL/TLS

Ikuti panduan lengkap pada **`NGINX_CONFIGURATION.md`** dan **`DOMAIN_AND_SSL.md`**:
1. Arahkan DNS subdomain sekolah (mis. `sapajiwa.<domain-sekolah>`) ke IP publik server / proxy sekolah.
2. Buat virtual host Nginx dengan document root **`<APP_DIR>/public`**.
3. Pasang sertifikat SSL/TLS valid (Let's Encrypt via aaPanel/Certbot atau sertifikat sekolah) dan aktifkan redirect HTTP (80) → HTTPS (443).
4. Pastikan blok proxy WebSocket `location /app` ke `http://127.0.0.1:8080`, blokir publik `location /apps`, blokir file tersembunyi `/.env`, `client_max_body_size 55M`, `fastcgi_read_timeout 120s`, dan `fastcgi_param HTTPS on;` terpasang.
5. Uji sintaks (`nginx -t`) dan muat ulang Nginx serta PHP-FPM.

---

## Tahap 9 — Aktivasi Layanan Background (Reverb, Scheduler, ClamAV)

Ikuti panduan rinci pada **`SERVICES_CONFIGURATION.md`**:
1. **Laravel Reverb**: Pasang dan aktifkan `sapa-jiwa-reverb.service` di `systemd` (atau Supervisor aaPanel) agar mendengar pada `127.0.0.1:8080`.
2. **Laravel Scheduler (Wajib)**: Pasang Cron tiap menit (`* * * * * ... artisan schedule:run`) atau `sapa-jiwa-scheduler.timer`. Verifikasi dengan `php artisan schedule:list` (3 tugas: `sapa:backup`, `sapa:ops:check`, `sapa:retention-notify`).
3. **Queue Worker**: Opsional saat ini (belum ada job `ShouldQueue`).
4. **ClamAV (`clamd` + `freshclam`)**:
   - Pastikan sisa RAM memadai (~1,5–2 GB khusus `clamd`).
   - Pasang `clamav-daemon` dan `clamav-freshclam`, jalankan `sudo freshclam`, atur Unix socket `/run/clamav/clamd.ctl` (`0660`), tambahkan `<APP_USER>` ke grup `clamav`, dan restart PHP-FPM.
   - Ubah `CLAMAV_ENABLED=true` di `.env`, jalankan `php artisan config:cache`, dan pastikan `php artisan sapa:clamav:health` mengembalikan exit code `0` (`PONG`).

---

## Tahap 10 — Uji Backup Terenkripsi & Verifikasi Keamanan

1. Ikuti **`BACKUP_RESTORE_GUIDE.md`** untuk menjalankan backup uji pertama (`php artisan sapa:backup`) dan memverifikasi terciptanya `.dump.enc`, `.zip.enc`, serta `.sha256` di `/var/backups/sapa-jiwa` (beserta salinan off-site bila sudah terpasang).
2. Lakukan pemeriksaan menyeluruh pada **`SECURITY_CHECKLIST.md`**.
3. Laksanakan seluruh skenario uji pada **`POST_DEPLOYMENT_TEST.md`** menggunakan akun uji (bukan data siswa nyata).

---

## Tahap 11 — Prosedur Pembaruan Rilis & Rollback Singkat

### Pembaruan Kode di Masa Depan
1. Jalankan backup segar (`php artisan sapa:backup`) dan verifikasi hasilnya (`php artisan sapa:backup:list`). Jika gagal, **hentikan pembaruan**.
2. Aktifkan mode pemeliharaan: `php artisan down --render="errors::503"`.
3. Perbarui berkas aplikasi (tanpa menimpa `.env` maupun `storage/`).
4. Jalankan `composer install --no-dev --optimize-autoloader`, `npm ci && npm run build` (verifikasi bebas `127.0.0.1`), dan `php artisan migrate --force` (menggunakan `sapa_jiwa_migrate`).
5. Jalankan `php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache`.
6. Restart PHP-FPM dan `sapa-jiwa-reverb`.
7. Nonaktifkan mode pemeliharaan (`php artisan up`) dan jalankan smoke test singkat.

---

## Catatan Mengenai Alternatif Docker (Hanya Jika Disetujui Tim IT)

Jalur utama instalasi di atas adalah **Native Linux / aaPanel**. Apabila di kemudian hari Tim IT Sekolah secara resmi memutuskan memindahkan SAPA JIWA ke Docker Engine + Docker Compose v2, template multi-container non-root tersedia sebagai referensi di direktori `deploy/docker/` (`docker-compose.staging.yml`, `Dockerfile`, `env.staging.example`). **Jangan** menggunakan konfigurasi demo Render (`render.yaml` / `deploy/render/`).
