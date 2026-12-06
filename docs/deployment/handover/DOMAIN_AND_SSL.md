# Panduan Domain, DNS, Reverse Proxy, SSL/TLS (HTTPS), dan WebSocket — SAPA JIWA

Dokumen ini memandu **Tim IT Sekolah** dalam menghubungkan SAPA JIWA ke subdomain resmi sekolah dengan enkripsi **HTTPS (TLS 1.2/1.3)** dan **WebSocket Aman (`wss://`)**.

---

## 1. Penetapan Subdomain & Konfigurasi DNS

Karena website sekolah lain sudah berjalan pada domain publik utama sekolah, disarankan menempatkan SAPA JIWA pada **subdomain khusus** agar konfigurasi cookie sesi, CSP, SSL, dan virtual host Nginx terisolasi bersih dari situs lain.

- **Contoh subdomain produksi**: `sapajiwa.<domain-sekolah>` *(ganti dengan domain resmi MTs Muhammadiyah 1 Samarinda)*.
- **Contoh subdomain staging (uji data dummy)**: `staging-sapajiwa.<domain-sekolah>`.

### Catatan DNS yang Perlu Ditambahkan pada Panel DNS Sekolah

| Tipe Record | Nama Host | Target / Nilai | Catatan |
|---|---|---|---|
| **A** *(atau CNAME)* | `sapajiwa` | `<IP_PUBLIK_SERVER_SEKOLAH>` *(atau target tunnel/proxy)* | Arahkan ke IP publik router/server yang sama dengan situs sekolah lainnya. |
| **AAAA** *(opsional)* | `sapajiwa` | `<IPv6_PUBLIK_SERVER>` | Isi hanya jika server memiliki IPv6 aktif dan Nginx dikonfigurasi untuk IPv6. |

### Verifikasi Resolusi DNS (Administrator Server)

- **Pelaksana**: Administrator Server.
- **Tujuan**: Memastikan subdomain sudah mengarah ke alamat IP yang benar sebelum penerbitan SSL.
- **Direktori**: Direktori mana saja.
- **Pengguna / Hak Akses**: User biasa.
- **Hasil yang Diharapkan**: Mengembalikan alamat IP publik server (atau proxy) sekolah yang diharapkan.

```bash
dig +short A <DOMAIN_SEKOLAH>
# atau jika dig belum terpasang:
getent hosts <DOMAIN_SEKOLAH>
```

---

## 2. Skenario Topologi Jaringan & Konfigurasi `TRUSTED_PROXIES`

Konfigurasi `TRUSTED_PROXIES` di `.env` sangat menentukan akurasi:
1. Deteksi HTTPS (`$request->isSecure()` → HSTS, cookie `Secure`, URL aset HTTPS).
2. Alamat IP klien sebenarnya pada `LoginThrottle` (anti brute-force) dan `AuditLog`.

> [!CAUTION]
> **Dilarang Menggunakan Wildcard `*`**:
> Kode `config/trustedproxy.php` **secara tegas menolak `*` dan `**`** demi mencegah pemalsuan header `X-Forwarded-For`. Selalu isi hanya IP/CIDR eksplisit proxy tepercaya (atau kosongkan jika Nginx langsung menerima koneksi klien).

| Skenario Topologi Server Sekolah | Nilai `TRUSTED_PROXIES` di `.env` | Pengaturan SSL/TLS di Nginx |
|---|---|---|
| **Skenario A — Nginx Langsung Menerima Koneksi Publik** *(Port 80/443 di-forward dari router/NAT ke server fisik aaPanel)* | *(kosongkan)*: `TRUSTED_PROXIES=` | Nginx melakukan terminasi SSL (Let's Encrypt / sertifikat sekolah) dan meneruskan `fastcgi_param HTTPS on;` ke PHP-FPM. |
| **Skenario B — Ada Reverse Proxy Internal / Load Balancer di Depan Server aaPanel** *(mis. Nginx/HAProxy/Traefik di mesin terpisah dengan IP `10.x.x.y` atau `192.168.x.y`)* | `TRUSTED_PROXIES=<IP_PROXY_INTERNAL>` | Proxy depan mengirim `X-Forwarded-For`, `X-Forwarded-Host`, `X-Forwarded-Port`, `X-Forwarded-Proto: https`; pastikan server aaPanel menolak koneksi HTTP langsung dari luar proxy. |
| **Skenario C — Menggunakan Cloudflare Tunnel (`cloudflared`) Lokal di Server yang Sama** | `TRUSTED_PROXIES=127.0.0.1` | `cloudflared` meneruskan traffic ke `127.0.0.1` dengan header `X-Forwarded-Proto: https`. Pastikan di Cloudflare Dashboard, mode SSL minimal **Full (Strict)** bila origin HTTPS dan **WebSockets** berstatus **ON**. |
| **Skenario D — Menggunakan Cloudflare Orange-Cloud Proxy (DNS Proxied)** | Isi daftar CIDR IP resmi Cloudflare (IPv4/IPv6) **dan** batasi firewall port 80/443 hanya menerima IP Cloudflare | Pasang **Cloudflare Origin CA Certificate** di Nginx aaPanel dan aktifkan SSL **Full (Strict)** serta fitur **WebSockets** di Cloudflare. |

---

## 3. Penerbitan dan Pembaruan Otomatis Sertifikat SSL/TLS

### Pilihan A — Let's Encrypt Melalui aaPanel *(Jika Port 80/443 Dapat Diakses Publik)*

1. Pastikan DNS subdomain sudah mengarah ke server dan blok `location ^~ /.well-known/acme-challenge/` pada virtual host Nginx aktif.
2. Buka aaPanel di `localhost` → **Website → pilih `<DOMAIN_SEKOLAH>` → SSL → Let's Encrypt**.
3. Pilih metode **File verification** (atau **DNS verification** bila port 80 diblokir ISP), centang `<DOMAIN_SEKOLAH>`, lalu klik **Apply**.
4. Aktifkan **Force HTTPS** (atau pastikan blok redirect `return 301 https://$host$request_uri;` sudah terpasang pada file konfigurasi Nginx).
5. Pastikan tugas perpanjangan otomatis sertifikat (Renew Let's Encrypt) aktif pada tab **Cron** aaPanel.

### Pilihan B — Let's Encrypt Melalui Certbot (Linux Standar)

- **Pelaksana**: Administrator Server.
- **Tujuan**: Menerbitkan sertifikat TLS Let's Encrypt dan mengaktifkan pembaruan otomatis.
- **Direktori**: Direktori mana saja.
- **Pengguna / Hak Akses**: `root` / `sudo`.
- **Hasil yang Diharapkan**: Sertifikat tersimpan di `/etc/letsencrypt/live/<DOMAIN_SEKOLAH>/fullchain.pem` dan `privkey.pem`, serta `certbot renew --dry-run` sukses.

```bash
sudo apt update && sudo apt install -y certbot python3-certbot-nginx
sudo certbot certonly --webroot -w /var/www/sapa-jiwa/public -d <DOMAIN_SEKOLAH>
sudo certbot renew --dry-run
```

### Pilihan C — Sertifikat Komersial / Wildcard Sekolah

1. Simpan berkas rantai sertifikat penuh (`fullchain.pem`) dan kunci privat (`privkey.pem`) pada direktori terlindungi (mis. `/etc/ssl/sapa-jiwa/` dengan `chmod 600 privkey.pem` milik `root:root`).
2. Arahkan `ssl_certificate` dan `ssl_certificate_key` di virtual host Nginx ke berkas tersebut.
3. Catat tanggal kedaluwarsa sertifikat pada kalender operasional Tim IT agar diperbarui minimal 30 hari sebelum habis masa berlaku.

---

## 4. Keselarasan Domain, HTTPS, dan WebSocket (`wss://`)

Setiap perubahan domain atau sertifikat HTTPS mengharuskan keselarasan pada **lima titik** berikut:

| Titik Konfigurasi | Lokasi | Nilai yang Wajib Selaras |
|---|---|---|
| 1. `APP_URL` | `.env` | `https://<DOMAIN_SEKOLAH>` |
| 2. `SESSION_SECURE_COOKIE` | `.env` | `true` |
| 3. `REVERB_ALLOWED_ORIGINS` | `.env` | `<DOMAIN_SEKOLAH>` *(tanpa `https://`, tanpa `*`)* |
| 4. `VITE_REVERB_*` | `.env` → **wajib `npm run build` ulang** | `VITE_REVERB_HOST="<DOMAIN_SEKOLAH>"`, `VITE_REVERB_PORT=443`, `VITE_REVERB_SCHEME=https`, `VITE_REVERB_APP_KEY="${REVERB_APP_KEY}"` |
| 5. Nginx Virtual Host | `/www/server/panel/vhost/nginx/<DOMAIN_SEKOLAH>.conf` | `server_name <DOMAIN_SEKOLAH>;`, `location /app` proxy ke `127.0.0.1:8080`, `location /apps` diblokir publik |

Setelah mengubah `.env`, selalu jalankan ulang:
- **Pelaksana**: Administrator Server.
- **Tujuan**: Memperbarui bundel frontend Vite dan cache konfigurasi Laravel agar selaras dengan domain HTTPS baru.
- **Direktori**: `<APP_DIR>`.
- **Pengguna / Hak Akses**: `<APP_USER>` (`www` / `sapa`).
- **Hasil yang Diharapkan**: Build sukses tanpa `127.0.0.1`/`localhost`, cache diperbarui, Reverb direstart.

```bash
cd "$APP_DIR"
sudo -u "$APP_USER" npm run build
sudo -u "$APP_USER" "$PHP_BIN" artisan config:cache
sudo systemctl restart sapa-jiwa-reverb.service
```

---

## 5. Pengujian HTTPS, HSTS, dan WebSocket Pasca-Konfigurasi

- **Pelaksana**: Administrator Server.
- **Tujuan**: Memverifikasi pengalihan HTTP→HTTPS, validitas sertifikat, header keamanan, blokir `/apps`, dan kesiapan handshake WebSocket `/app`.
- **Direktori**: Direktori mana saja.
- **Pengguna / Hak Akses**: User biasa.
- **Hasil yang Diharapkan**:
  1. HTTP port 80 mengembalikan `301 Moved Permanently` ke `https://<DOMAIN_SEKOLAH>`.
  2. `https://<DOMAIN_SEKOLAH>/up` mengembalikan `200 OK`.
  3. `https://<DOMAIN_SEKOLAH>/login` menampilkan header `Strict-Transport-Security`, `Content-Security-Policy` (tanpa `'unsafe-inline'`/`'unsafe-eval'`), `X-Frame-Options: DENY`, dan `Set-Cookie` berbendera `Secure; HttpOnly; SameSite=Lax`.
  4. `https://<DOMAIN_SEKOLAH>/apps` mengembalikan `403 Forbidden`.
  5. Permintaan Upgrade WebSocket ke `/app/<REVERB_APP_KEY>` menerima `101 Switching Protocols` (bukan `403`, `404`, atau `502`).

```bash
DOMAIN="<DOMAIN_SEKOLAH>"

# 1. Uji redirect HTTP -> HTTPS
curl -sSI "http://${DOMAIN}/" | head -n 10

# 2. Uji health check HTTPS
curl -sSI "https://${DOMAIN}/up" | head -n 10

# 3. Uji header keamanan & cookie Secure di /login
curl -sSI "https://${DOMAIN}/login" | grep -iE '^(HTTP/|strict-transport-security|content-security-policy|x-frame-options|x-content-type-options|set-cookie):'

# 4. Pastikan API internal Reverb (/apps) ditolak dari publik (HARUS 403)
curl -sSI "https://${DOMAIN}/apps" | head -n 5

# 5. Uji handshake WebSocket WSS lewat Nginx (ganti <REVERB_APP_KEY> dengan kunci publik di .env)
curl -sSI --http1.1 \
  -H "Connection: Upgrade" \
  -H "Upgrade: websocket" \
  -H "Sec-WebSocket-Version: 13" \
  -H "Sec-WebSocket-Key: dGhlIHNhbXBsZSBub25jZQ==" \
  -H "Origin: https://${DOMAIN}" \
  "https://${DOMAIN}/app/<REVERB_APP_KEY>?protocol=7&client=js&version=8.4.0&flash=false" | head -n 10
```

> **Catatan**: Jika langkah #5 mengembalikan `403`, periksa apakah `REVERB_ALLOWED_ORIGINS` cocok persis dengan `<DOMAIN_SEKOLAH>` dan apakah `sapa-jiwa-reverb.service` sudah direstart setelah `config:cache`. Jika mengembalikan `502 Bad Gateway`, periksa apakah daemon Reverb berjalan pada `127.0.0.1:8080`.
