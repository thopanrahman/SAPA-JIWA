# Panduan Konfigurasi Nginx & PHP-FPM — SAPA JIWA

Dokumen ini menjelaskan konfigurasi virtual host **Nginx** dan parameter **PHP-FPM** produksi untuk SAPA JIWA, mencakup dua variasi lingkungan:
1. **Lingkungan aaPanel** (`/www/server/panel/vhost/nginx/<DOMAIN_SEKOLAH>.conf`) — *prioritas sesuai kondisi server sekolah*.
2. **Lingkungan Linux Standar (Ubuntu/Debian apt)** (`/etc/nginx/sites-available/sapa-jiwa`).

Template siap pakai tersedia di:
- `docs/deployment/handover/templates/nginx-aapanel.conf.example`
- `docs/deployment/handover/templates/nginx-standard-linux.conf.example`
- `docs/deployment/handover/templates/php-production.ini.example`

---

## 1. Prinsip Keamanan Wajib pada Web Server

| Aturan Wajib | Konfigurasi | Tujuan Keamanan |
|---|---|---|
| **Document Root = `public/`** | `root <APP_DIR>/public;` | Mencegah `.env`, `storage/`, `app/`, `config/`, dan `vendor/` pernah berada di dalam web root. |
| **Blokir File Tersembunyi** | `location ~ /\.(?!well-known).* { deny all; }` | Memblokir akses ke `.env`, `.htaccess`, `.git`, `.user.ini` sambil tetap mengizinkan tantangan ACME `/.well-known/acme-challenge/`. |
| **Blokir Jalur Sensitif / PHP di Direktori Aset** | `location ~* ^/(?:assets\|build)/.*\.php$ { deny all; }` | Pertahanan berlapis agar tidak ada skrip PHP yang dieksekusi dari folder aset statis. |
| **Redirect Wajib HTTPS** | `return 301 https://$host$request_uri;` | Memastikan seluruh login, cookie sesi, dan percakapan berjalan di atas TLS 1.2/1.3. |
| **Batas Upload Lampiran** | `client_max_body_size 55M;` | Mendukung batas aplikasi 5 lampiran × 10 MB = 50 MB + overhead multipart. |
| **Timeout PHP-FPM Memadai** | `fastcgi_read_timeout 120s;` | Mencegah HTTP 504 saat pemindaian ClamAV, impor roster XLSX, atau ekspor laporan. |
| **Proxy WebSocket `/app`** | `proxy_pass http://127.0.0.1:8080;` + `Upgrade`/`Connection` | Menyalurkan `wss://<DOMAIN>/app` ke daemon Laravel Reverb lokal. |
| **Blokir Publik `/apps`** | `allow 127.0.0.1; allow ::1; deny all;` | Mencegah endpoint internal push API Reverb diakses dari internet/LAN. |
| **Parameter HTTPS ke PHP-FPM** | `fastcgi_param HTTPS on;` | Memastikan Laravel mengenali koneksi HTTPS sehingga mengirim cookie `Secure` dan header HSTS. |
| **Sembunyikan Versi Server** | `server_tokens off;` | Mengurangi eksposur informasi versi Nginx. |

> [!CAUTION]
> **Jangan Menimpa Header `Content-Security-Policy` di Nginx**:
> SAPA JIWA membangun header `Content-Security-Policy` (CSP Tahap 2 ketat + `connect-src` WebSocket dinamis) melalui middleware `App\Http\Middleware\SecurityHeaders`. Jangan menambahkan header `Content-Security-Policy` duplikat di Nginx agar tidak bentrok dengan direktif `connect-src` WebSocket.

---

## 2. Hal Khusus yang Wajib Diperhatikan pada aaPanel

aaPanel memiliki beberapa perilaku bawaan yang sering menyebabkan error pada aplikasi Laravel jika tidak disesuaikan:

1. **Matikan `Anti-XSS attack (open_basedir)` / `.user.ini`**:
   - Secara default aaPanel membuat `<APP_DIR>/public/.user.ini` dengan `open_basedir=/www/wwwroot/<DOMAIN>/public/:/tmp/`.
   - Ini memblokir PHP mengakses `../vendor`, `../storage`, `/var/backups/sapa-jiwa`, dan `/run/clamav/clamd.ctl`.
   - **Solusi**: Di GUI aaPanel → **Website → Settings → Site directory**, arahkan **Running directory** ke **`/public`** dan **matikan centang `Anti-XSS attack (open_basedir)`**.
   - Jika berkas `.user.ini` masih tersisa di `public/` atau root aplikasi, hapus melalui terminal (`sudo chattr -i <APP_DIR>/public/.user.ini && sudo rm -f <APP_DIR>/public/.user.ini`).
2. **Jangan Menggunakan `include snippets/fastcgi-php.conf;`**:
   - File `snippets/fastcgi-php.conf` hanya ada pada Nginx bawaan Ubuntu/Debian `apt`, **tidak ada** pada Nginx aaPanel (`/www/server/nginx/`).
   - Pada aaPanel, gunakan blok `fastcgi_pass unix:/tmp/php-cgi-84.sock;` (sesuaikan nomor versi PHP, mis. `83` atau `84`) bersama `include fastcgi.conf;` atau `include enable-php-84.conf;`.
3. **Periksa Versi Nginx untuk Direktif `http2`**:
   - Pada Nginx `>= 1.25.1` (sering digunakan aaPanel terbaru), gunakan:
     ```nginx
     listen 443 ssl;
     listen [::]:443 ssl;
     http2 on;
     ```
   - Pada Nginx `< 1.25.1` (mis. Ubuntu 22.04 apt Nginx 1.18), gunakan `listen 443 ssl http2;`.
4. **Cek Blok Default Caching Ekstensi aaPanel**:
   - Blok bawaan aaPanel seperti `location ~ .*\.(js|css)?$` tetap aman untuk aset di `public/build/` dan `public/assets/`, **selama** tidak pernah menangkap rute aplikasi `/lampiran/*` (rute unduh lampiran SAPA JIWA berbentuk `/lampiran/{id}` tanpa ekstensi sehingga selalu masuk ke Laravel + otorisasi `AttachmentPolicy`).

---

## 3. Contoh Konfigurasi Nginx — Varian A: aaPanel *(Prioritas)*

Lokasi berkas di aaPanel: `/www/server/panel/vhost/nginx/<DOMAIN_SEKOLAH>.conf` (juga tersedia pada `templates/nginx-aapanel.conf.example`).

Ganti placeholder `<DOMAIN_SEKOLAH>`, `<PATH_SERTIFIKAT_FULLCHAIN>`, `<PATH_KUNCI_PRIVAT>`, dan versi socket PHP (`php-cgi-84.sock`) sesuai server Anda:

```nginx
# 1. Pengalihan wajib HTTP (80) -> HTTPS (443)
server {
    listen 80;
    listen [::]:80;
    server_name <DOMAIN_SEKOLAH>;

    location ^~ /.well-known/acme-challenge/ {
        root /www/wwwroot/<DOMAIN_SEKOLAH>/public;
        allow all;
    }

    location / {
        return 301 https://$host$request_uri;
    }
}

# 2. Virtual Host HTTPS (443) — SAPA JIWA (aaPanel)
server {
    listen 443 ssl;
    listen [::]:443 ssl;
    # Jika Nginx < 1.25.1, hapus baris `http2 on;` dan ubah listen menjadi `listen 443 ssl http2;`
    http2 on;
    server_name <DOMAIN_SEKOLAH>;

    # Document root WAJIB menunjuk ke direktori public/ Laravel
    root /www/wwwroot/<DOMAIN_SEKOLAH>/public;
    index index.php;

    charset utf-8;
    client_max_body_size 55M;
    server_tokens off;

    # Sertifikat SSL/TLS (contoh lokasi standar aaPanel Let's Encrypt)
    ssl_certificate     <PATH_SERTIFIKAT_FULLCHAIN>;
    ssl_certificate_key <PATH_KUNCI_PRIVAT>;
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_prefer_server_ciphers off;
    ssl_session_timeout 1d;
    ssl_session_cache shared:SapaJiwaSSL:10m;
    ssl_session_tickets off;

    # Header keamanan tambahan di lapisan Nginx
    add_header Strict-Transport-Security "max-age=31536000; includeSubDomains" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-Frame-Options "DENY" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;
    add_header Permissions-Policy "camera=(), microphone=(), geolocation=()" always;

    # Routing utama Laravel
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    # Tolak eksekusi PHP dari direktori aset statis
    location ~* ^/(?:assets|build)/.*\.php$ {
        deny all;
    }

    # Tolak seluruh berkas/direktori tersembunyi (.env, .git, .user.ini) kecuali .well-known
    location ~ /\.(?!well-known).* {
        deny all;
    }

    # PHP-FPM aaPanel (sesuaikan socket php-cgi-84.sock / php-cgi-83.sock)
    location ~ \.php$ {
        try_files $uri =404;
        fastcgi_pass unix:/tmp/php-cgi-84.sock;
        fastcgi_index index.php;
        include fastcgi.conf;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_param DOCUMENT_ROOT $realpath_root;
        fastcgi_param HTTPS on;
        fastcgi_param HTTP_X_FORWARDED_PROTO https;
        fastcgi_read_timeout 120s;
    }

    # Proxy WebSocket publik Laravel Reverb (WSS -> loopback 127.0.0.1:8080)
    location /app {
        proxy_http_version 1.1;
        proxy_set_header Host $host;
        proxy_set_header Upgrade $http_upgrade;
        proxy_set_header Connection "Upgrade";
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto https;
        proxy_read_timeout 3600s;
        proxy_send_timeout 3600s;
        proxy_pass http://127.0.0.1:8080;
    }

    # Blokir API internal Reverb (/apps) dari jaringan luar
    location /apps {
        allow 127.0.0.1;
        allow ::1;
        deny all;

        proxy_http_version 1.1;
        proxy_set_header Host $host;
        proxy_set_header X-Forwarded-Proto https;
        proxy_pass http://127.0.0.1:8080;
    }

    # Cache aset statis Vite (hashed filename)
    location ^~ /build/assets/ {
        expires 30d;
        access_log off;
        add_header Cache-Control "public, immutable";
    }

    access_log /www/wwwlogs/<DOMAIN_SEKOLAH>.log;
    error_log  /www/wwwlogs/<DOMAIN_SEKOLAH>.error.log warn;
}
```

---

## 4. Contoh Konfigurasi Nginx — Varian B: Linux Ubuntu/Debian Standar

Gunakan template `docs/deployment/handover/templates/nginx-standard-linux.conf.example` (atau `deploy/nginx/sapa-jiwa.conf`). Perbedaan utama dari varian aaPanel:
- `root /var/www/sapa-jiwa/public;`
- `fastcgi_pass unix:/run/php/php8.4-fpm.sock;`
- `include fastcgi_params;` (atau `include snippets/fastcgi-php.conf;`)
- Log berada di `/var/log/nginx/sapa-jiwa.access.log` dan `/var/log/nginx/sapa-jiwa.error.log`.

---

## 5. Pengujian Sintaks & Aktivasi Konfigurasi Nginx

### Pada Lingkungan aaPanel

- **Pelaksana**: Administrator Server.
- **Tujuan**: Menguji sintaks konfigurasi Nginx aaPanel tanpa memutus website sekolah lainnya, lalu memuat ulang (*graceful reload*).
- **Direktori**: Direktori mana saja.
- **Pengguna / Hak Akses**: `root` / `sudo`.
- **Hasil yang Diharapkan**: Muncul `syntax is ok` dan `test is successful`, lalu Nginx reload tanpa memutus layanan website sekolah lain.

```bash
sudo /www/server/nginx/sbin/nginx -t
sudo /etc/init.d/nginx reload
# atau bila memakai systemd: sudo systemctl reload nginx
```

### Pada Lingkungan Linux Standar (Ubuntu/Debian)

- **Pelaksana**: Administrator Server.
- **Tujuan**: Mengaktifkan situs `sapa-jiwa`, menguji sintaks Nginx, dan memuat ulang Nginx.
- **Direktori**: Root aplikasi (`/var/www/sapa-jiwa`).
- **Pengguna / Hak Akses**: `root` / `sudo`.
- **Hasil yang Diharapkan**: `nginx: configuration file /etc/nginx/nginx.conf test is successful`.

```bash
sudo cp docs/deployment/handover/templates/nginx-standard-linux.conf.example /etc/nginx/sites-available/sapa-jiwa
# Edit seluruh placeholder <DOMAIN_SEKOLAH> dan path sertifikat terlebih dahulu!
sudo nano /etc/nginx/sites-available/sapa-jiwa
sudo ln -sf /etc/nginx/sites-available/sapa-jiwa /etc/nginx/sites-enabled/sapa-jiwa
sudo nginx -t && sudo systemctl reload nginx
```

---

## 6. Rekomendasi Konfigurasi PHP Produksi (`php.ini`)

Terapkan pengaturan berikut melalui aaPanel (**App Store → PHP 8.4 → Settings → Configuration**) atau pada `/etc/php/8.4/fpm/conf.d/99-sapa-jiwa.ini` (template lengkap ada di `templates/php-production.ini.example`):

```ini
expose_php = Off
display_errors = Off
display_startup_errors = Off
log_errors = On

memory_limit = 256M
upload_max_filesize = 12M
post_max_size = 55M
max_execution_time = 120
max_input_time = 120
max_input_vars = 3000

date.timezone = UTC

opcache.enable = 1
opcache.enable_cli = 0
opcache.memory_consumption = 128
opcache.interned_strings_buffer = 16
opcache.max_accelerated_files = 10000
opcache.validate_timestamps = 0
opcache.save_comments = 1
```

> **Catatan `opcache.validate_timestamps = 0`**: Pada mode ini PHP tidak mengecek perubahan file tiap request (performa maksimal). Oleh karena itu, **setiap kali ada pembaruan kode SAPA JIWA**, wajib melakukan `reload`/`restart` PHP-FPM agar OPcache diperbarui.

### Restart PHP-FPM Setelah Perubahan `php.ini`

- **Pelaksana**: Administrator Server.
- **Tujuan**: Menerapkan perubahan `php.ini` dan memverifikasi tidak ada error konfigurasi PHP-FPM.
- **Direktori**: Direktori mana saja.
- **Pengguna / Hak Akses**: `root` / `sudo`.
- **Hasil yang Diharapkan**: PHP-FPM berhasil restart dan berstatus aktif.

```bash
# Varian aaPanel (contoh PHP 8.4)
sudo /etc/init.d/php-fpm-84 reload

# Varian Linux Standar (Ubuntu/Debian)
sudo php-fpm8.4 -t && sudo systemctl reload php8.4-fpm
```
