# Perbaikan URL Asset HTTPS Cloudflare Quick Tunnel: SAPA JIWA

- **Tanggal**: 27 November 2026
- **Tujuan**: Memastikan Laravel menghasilkan URL aset (`@vite`, `asset()`, `favicon.png`, `theme-init.js`) menggunakan **HTTPS** saat SAPA JIWA lokal diakses melalui **Cloudflare Quick Tunnel** (`https://<subdomain>.trycloudflare.com`), tanpa melemahkan Content Security Policy (CSP), tanpa wildcard trusted proxy (`*`), dan tanpa mengubah konfigurasi produksi.
- **Status**: **PASS** *(seluruh perbaikan, `config:clear`, probe HTTP langsung, Pint, dan 300/300 automated test lulus).*

---

## 1. Akar Penyebab Masalah

1. **Header `X-Forwarded-Proto: https` Diabaikan (`TRUSTED_PROXIES` Kosong di `.env` Lokal)**:
   - Cloudflare Quick Tunnel (`cloudflared`) menerima permintaan pengunjung lewat HTTPS (`https://<random>.trycloudflare.com`), lalu meneruskannya lewat HTTP lokal (`http://127.0.0.1:8000`) sambil mengirim header `Host: <random>.trycloudflare.com`, `X-Forwarded-Proto: https`, dan `X-Forwarded-For: <IP pengunjung>`.
   - Pada `.env` lokal sebelumnya, variabel `TRUSTED_PROXIES` belum disetel sehingga middleware `Illuminate\Http\Middleware\TrustProxies` tidak mempercayai koneksi dari `127.0.0.1`.
   - Akibatnya, Symfony/Laravel mengabaikan `X-Forwarded-Proto: https`, menganggap request berasal dari skema `http`, dan menghasilkan tautan `http://<random>.trycloudflare.com/build/assets/app-*.css`, `http://.../app-*.js`, dan `http://.../favicon.png`.
   - Browser yang membuka halaman lewat `https://` memblokir seluruh aset `http://` tersebut karena melanggar CSP same-origin (`style-src 'self'`, `script-src 'self'`, `img-src 'self'`) serta aturan *mixed content*.
2. **Temuan Tambahan pada `bootstrap/app.php`**:
   - Pembacaan `env('TRUSTED_PROXIES', '')` dilakukan langsung di `bootstrap/app.php` (tidak kompatibel jika `php artisan config:cache` aktif), masih mengizinkan cabang wildcard `'*'`, dan masih menyertakan bitmask `Request::HEADER_X_FORWARDED_AWS_ELB` yang tidak diperlukan.
3. **Pemeriksaan `APP_URL`**:
   - Pada `.env` lokal, `APP_URL=http://localhost:8000` **bukan** penyebab URL aset HTTP saat request HTTP masuk. Pada siklus request web, `asset()` dan `@vite()` menggunakan skema + host dari request aktual (`$request->getSchemeAndHttpHost()`), selama `ASSET_URL` tidak disetel. Oleh karena itu, `APP_URL` tetap dipertahankan `http://localhost:8000` dan tidak pernah diisi URL Quick Tunnel sementara.

---

## 2. Perubahan yang Diterapkan

| Berkas | Perubahan | Alasan Keamanan & Teknis |
|---|---|---|
| `config/trustedproxy.php` *(baru)* | Menambahkan berkas konfigurasi standar Laravel yang dibaca langsung oleh `Illuminate\Http\Middleware\TrustProxies`, mem-parse daftar IP/CIDR dari `TRUSTED_PROXIES`, **menolak tegas wildcard `*` dan `**`**, dan mengembalikan array kosong `[]` secara default. | Kompatibel dengan `php artisan config:cache`, mencegah wildcard ke seluruh jaringan, serta mengembalikan `[]` (bukan `null`) sehingga auto-trust bawaan tidak pernah aktif. |
| `bootstrap/app.php` | Mengganti pembacaan `env('TRUSTED_PROXIES')` langsung & bitmask `HEADER_X_FORWARDED_AWS_ELB` menjadi `$middleware->trustProxies(headers: ...)` yang hanya mempercayai 4 header proxy esensial: `HEADER_X_FORWARDED_FOR`, `HEADER_X_FORWARDED_HOST`, `HEADER_X_FORWARDED_PORT`, dan `HEADER_X_FORWARDED_PROTO`. | Prinsip hak minimum header proxy; daftar IP tepercaya diambil terpusat dari `config/trustedproxy.php`. |
| `.env` *(khusus lokal, tidak terlacak Git)* | Menambahkan `TRUSTED_PROXIES=127.0.0.1` dengan komentar pengingat demo lokal. `APP_URL=http://localhost:8000` dipertahankan. | Hanya mempercayai koneksi loopback IPv4 lokal `127.0.0.1` dari `cloudflared` tanpa memperluas kepercayaan ke jaringan LAN/publik. |
| `phpunit.xml` | Menambahkan `<env name="TRUSTED_PROXIES" value=""/>`. | Mengisolasi test suite otomatis dari `.env` lokal agar pengujian keamanan default tanpa proxy (`PhaseOneSecurityHardeningTest`) tetap deterministik. |
| `tests/Feature/Security/TrustedProxyHttpsAssetTest.php` *(baru)* | Menambahkan 4 pengujian otomatis (tunnel HTTPS loopback + CSP ketat, penolakan spoofing non-loopback, akses langsung localhost/127.0.0.1 HTTP, dan penolakan wildcard di `config/trustedproxy.php`). | Memastikan perbaikan terverifikasi otomatis dan mencegah regresi. |

**Yang Sengaja Tidak Diubah**:
- `app/Http/Middleware/SecurityHeaders.php` (CSP tetap ketat: `script-src 'self'`, `style-src 'self'`, `font-src 'self' data:`, `img-src 'self' data: blob:`, tanpa `'unsafe-inline'` maupun `'unsafe-eval'`).
- Seluruh autentikasi, otorisasi, policy, dan logika bisnis percakapan.
- Template produksi dan staging (`deploy/env.production.example`, `deploy/docker/env.staging.example`, `deploy/nginx/sapa-jiwa.conf`).

---

## 3. Cara Menjalankan Server Lokal & Cloudflare Quick Tunnel

Agar koneksi `cloudflared` ke Laravel selalu menggunakan IPv4 loopback `127.0.0.1` (bukan `localhost` yang pada Windows sering ter-resolve ke IPv6 `::1`), jalankan dua perintah berikut secara konsisten:

1. **Bersihkan cache konfigurasi dan jalankan Laravel pada `127.0.0.1:8000`** *(jika `php artisan serve` sudah berjalan sebelumnya, hentikan lalu jalankan ulang agar `.env` terbaru terbaca)*:
   ```powershell
   php artisan config:clear
   php artisan serve --host=127.0.0.1 --port=8000
   ```
2. **Jalankan Cloudflare Quick Tunnel ke origin `http://127.0.0.1:8000`**:
   ```powershell
   cloudflared tunnel --url http://127.0.0.1:8000
   ```
3. Buka URL HTTPS sementara (`https://<subdomain>.trycloudflare.com`) yang ditampilkan `cloudflared`. Seluruh CSS, JS Vite, `theme-init.js`, dan favicon akan dimuat melalui `https://` dengan status `200 OK` tanpa blokir CSP.

> **Catatan Realtime (Opsional saat Demo)**: Bundel lokal `public/build/` masih terhubung ke konfigurasi lokal (`VITE_REVERB_HOST=127.0.0.1`). Fitur chat tetap bekerja penuh melalui fallback HTTP aman (`SafeBroadcast`) saat diakses lewat Quick Tunnel tanpa perlu membongkar konfigurasi Reverb produksi.

---

## 4. Hasil Verifikasi Aktual

| Pemeriksaan | Perintah / Metode | Hasil Aktual | Status |
|---|---|---|---|
| **Bersihkan Cache Konfigurasi** | `php artisan config:clear` | `Configuration cache cleared successfully.` | **PASS** |
| **Sintaks PHP** | `php -l` pada `config/trustedproxy.php`, `bootstrap/app.php`, `tests/Feature/Security/TrustedProxyHttpsAssetTest.php` | `0 syntax error` | **PASS** |
| **Laravel Pint** | `php vendor/bin/pint --test config/trustedproxy.php tests/Feature/Security/TrustedProxyHttpsAssetTest.php` | `{"tool":"pint","result":"passed"}` | **PASS** |
| **Probe HTTP Langsung (Simulasi Cloudflare Quick Tunnel via `127.0.0.1`)** | `php artisan serve --host=127.0.0.1 --port=8019` + request `Host: place-incredible-thousands-perhaps.trycloudflare.com`, `X-Forwarded-Proto: https`, `X-Forwarded-For: 198.51.100.24` | HTTP `200 OK`; seluruh 4 aset utama (`app-E9Ygq_2s.css`, `app-DAw28WHX.js`, `theme-init.js`, `favicon.png`) memakai **`https://place-incredible-thousands-perhaps.trycloudflare.com/...`**; **0** URL `http://` tunnel; header CSP tetap ketat (`script-src 'self'; style-src 'self'; img-src 'self' data: blob:; ...; connect-src 'self' wss://place-incredible-thousands-perhaps.trycloudflare.com ...`) | **PASS** |
| **Probe HTTP Langsung (Akses Localhost / Loopback Langsung)** | `GET http://127.0.0.1:8019/login` tanpa header proxy | HTTP `200 OK`; aset tetap disajikan melalui `http://127.0.0.1:8019/build/assets/...` dan `http://127.0.0.1:8019/favicon.png` | **PASS** |
| **Automated Test Suite Lengkap** | `php artisan test` | **300 / 300 passed, 0 failed, 2.627 assertions** (`83,39s`), termasuk 4 test baru di `TrustedProxyHttpsAssetTest` serta seluruh `PhaseOneSecurityHardeningTest`, `CspStageOneTest`, `CspStageTwoTest`, dan `ClamAvAttachmentIntegrationTest` | **PASS** |

---

## 5. Cara Mengembalikan Konfigurasi Demo Setelah Selesai

Setelah sesi demonstrasi Cloudflare Quick Tunnel selesai:

1. Hentikan proses `cloudflared` (`Ctrl + C`).
2. Pada berkas `.env` lokal, kosongkan kembali `TRUSTED_PROXIES`:
   ```env
   TRUSTED_PROXIES=
   ```
   *(atau hapus baris `TRUSTED_PROXIES=127.0.0.1` tersebut).*
3. Bersihkan cache konfigurasi dan restart server lokal bila sedang berjalan:
   ```powershell
   php artisan config:clear
   ```
4. Perubahan pada `config/trustedproxy.php`, `bootstrap/app.php`, `phpunit.xml`, dan `tests/Feature/Security/TrustedProxyHttpsAssetTest.php` bersifat aman untuk dipertahankan permanen karena:
   - Nilai default `TRUSTED_PROXIES` tetap kosong (`[]`) ketika tidak disetel.
   - Wildcard `*` ditolak secara eksplisit.
   - Kompatibel dengan `php artisan config:cache` pada staging dan produksi.
