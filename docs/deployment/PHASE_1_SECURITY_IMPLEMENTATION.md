# Laporan Implementasi Fase 1 — Perbaikan Keamanan Kritis SAPA JIWA

- **Tanggal Implementasi**: 26 November 2026
- **Basis Referensi**: `docs/deployment/PRODUCTION_READINESS_AUDIT.md`
- **Cakupan**: Perbaikan keamanan kritis & tinggi **Fase 1** (`RISK-04`, `RISK-02`, `RISK-07`, `RISK-10`, dan template HTTPS `RISK-01`). **Fase 2** (IP/User-Agent Audit Log, enkripsi backup/off-site/restore, ClamAV, pengaturan dinamis) **belum dijalankan** dan menunggu arahan berikutnya.
- **Lingkungan Pengujian**: Lingkungan lokal (Windows, PHP 8.4.24, Node.js v24.21.0, database uji terisolasi `sapa_jiwa_test`). Tidak ada deployment produksi, tidak ada perubahan data pengguna/produksi, dan tidak ada operasi Git destruktif.

> **Catatan Kejujuran Verifikasi**:
> Seluruh pengujian otomatis (260 test) memverifikasi logika aplikasi, otorisasi, konfigurasi, dan header pada lingkungan pengujian lokal. **Automated test saja tidak menjamin seluruh keamanan produksi**: keamanan operasional tetap bergantung pada konfigurasi server sekolah (TLS/sertifikat nyata, firewall, hak minimum user PostgreSQL, pemindaian malware, backup terenkripsi off-site, serta hasil UAT dan tata kelola sekolah).

---

## 1. Daftar Masalah yang Diperbaiki

1. **Penutupan Akses `system_admin` ke Konten Konseling (`RISK-04`)**
   - Menghapus pengecualian otomatis `isSystemAdmin()` pada `ConversationPolicy`, `MessagePolicy`, `AttachmentPolicy`, dan `ComplaintPolicy`.
   - Menambahkan pembatasan middleware `role:student,counselor` pada rute pesan (`/pesan/*`) dan lampiran (`/lampiran/*`) sebagai *defense-in-depth*.
   - Menambahkan pemeriksaan eksplisit `! $user->is_active || $user->isSystemAdmin()` pada otorisasi channel privat WebSocket `conversation.{conversation}` dan presence channel `online.{conversation}` di `routes/channels.php`.
   - Memverifikasi tidak ada jalur tidak langsung pada seluruh controller `app/Http/Controllers/Admin/*` yang membaca isi keluhan, pesan, percakapan, atau lampiran konseling.
   - Kemampuan Pengelola Sistem mengelola akun, kelas, roster, Audit Log, Deletion Ledger, Pusat Notifikasi Kendala (`private-admin.alerts`), monitoring backup, dan pengaturan sistem tetap berfungsi penuh.
2. **Penambalan 5 CVE Symfony (`RISK-02`)**
   - Memperbarui `symfony/http-kernel`, `symfony/mailer`, dan `symfony/routing` (beserta dependensi patch terkait) ke **`v8.1.12`** tanpa upgrade major framework (Laravel tetap `v13.42.0`) dan tanpa mengabaikan dependency conflict.
   - `composer audit --no-interaction` kini bersih (**0 advisory**).
3. **Pengerasan Konfigurasi Jaringan & Penyimpanan (`RISK-07`, `RISK-10`)**
   - **`TRUSTED_PROXIES` (`bootstrap/app.php`)**: Default diubah dari wildcard `'*'` menjadi kosong (`''`) sehingga Laravel tidak mempercayai header `X-Forwarded-*` dari klien langsung kecuali proxy dikonfigurasi secara eksplisit di `.env` sesuai topologi sekolah.
   - **Laravel Reverb (`config/reverb.php`)**: Menghapus hardcoded `'allowed_origins' => ['*']` dan menggantinya dengan parsing ter-normalisasi (hostname-only sesuai mekanisme `Server::verifyOrigin()` Reverb) dari `REVERB_ALLOWED_ORIGINS` (dengan penolakan wildcard `*`, fallback ke host `APP_URL`, serta dukungan otomatis `localhost` & `127.0.0.1` pada lingkungan non-produksi). Rate limiting Reverb diaktifkan secara default (`REVERB_APP_RATE_LIMITING_ENABLED=true`).
   - **Filesystem Privat (`config/filesystems.php`)**: Mengubah `'serve' => false` pada disk `local` (`storage/app/private`) sehingga rute bawaan `GET /storage/{path}` (`storage.local`) dan `PUT /storage/{path}` (`storage.local.upload`) tidak lagi didaftarkan. Aset publik di `public/assets/` dan `public/build/` tidak terpengaruh; lampiran privat tetap dilayani eksklusif melalui `AttachmentController::download` + policy.
4. **Rate Limiting Endpoint Sensitif Berbasis Pengguna (`RISK-10`)**
   - Mendaftarkan 6 *named rate limiter* di `AppServiceProvider` yang dikunci per `user_id` (bukan hanya IP) agar siswa/Guru BK di balik satu IP NAT Wi-Fi sekolah tidak saling memblokir:
     - `chat-messages`: 30 permintaan/menit per pengguna + sub-batas 15 unggahan lampiran/menit bila menyertakan berkas (`POST/PATCH/POST` pada `/pesan/*` dan sembunyikan lampiran).
     - `chat-attachments-download`: 60 unduhan/menit per pengguna (`GET /lampiran/{attachment}`).
     - `student-complaints`: 10 permintaan per 5 menit per pengguna (`POST /siswa/keluhan`, sembunyikan keluhan, pilih Guru BK).
     - `roster-import`: 10 permintaan per 5 menit per pengguna (`POST /admin/rosters/import/preview` & `confirm`).
     - `admin-write`: 60 aksi tulis/menit per pengguna pada endpoint mutasi Pengelola Sistem (`users`, `classes`, `rosters`, `kendala`).
     - `counselor-write`: 30 aksi tulis/ekspor/menit per pengguna pada endpoint sensitif Guru BK (`activation-codes`, `students.destroy`, `reports.export`, `announcements`, `motivations`).
   - Menambahkan `throttle:6,1` pada `POST /password/change` di `routes/auth.php` (melengkapi proteksi yang sudah ada pada login, register, reset password, verifikasi email, dan laporkan kendala).
5. **Content Security Policy (CSP) yang Kompatibel (`RISK-10`)**
   - Menambahkan header `Content-Security-Policy` di `app/Http/Middleware/SecurityHeaders.php` dengan directive aman (`default-src 'self'`, `base-uri 'self'`, `form-action 'self'`, `frame-ancestors 'none'`, `object-src 'none'`, `img-src 'self' data: blob:`, `font-src 'self' data: https://fonts.gstatic.com`, `style-src 'self' 'unsafe-inline' https://fonts.googleapis.com`, `script-src 'self' 'unsafe-inline' 'unsafe-eval'`, `connect-src` dinamis untuk `'self'` + WebSocket `ws:`/`wss:` Reverb + dukungan Vite HMR lokal saat `public/hot` ada, serta `upgrade-insecure-requests` pada HTTPS produksi).
6. **Template Konfigurasi HTTPS/TLS Nginx (`RISK-01`)**
   - Memperbarui `deploy/nginx/sapa-jiwa.conf` menjadi template HTTPS/TLS lengkap (redirect 301 port 80→443 + pengecualian ACME `/.well-known/acme-challenge/`, blok TLS 1.2/1.3 port 443, `fastcgi_param HTTPS on`, `fastcgi_param HTTP_X_FORWARDED_PROTO https`, header keamanan termasuk HSTS, proxy WebSocket `/app`, dan pembatasan path internal `/apps` hanya untuk loopback `127.0.0.1` / `::1`) dengan placeholder eksplisit `<DOMAIN_SEKOLAH>`, `<PATH_SERTIFIKAT_FULLCHAIN>`, dan `<PATH_KUNCI_PRIVAT>` tanpa mengarang domain atau sertifikat fiktif.
   - Menyelaraskan template environment di `.env.example` dan `deploy/env.production.example`.

---

## 2. File yang Diubah dan Ditambahkan

### File Diubah
1. `app/Policies/ConversationPolicy.php` — mencabut akses `system_admin` pada `viewAny()` dan `view()`.
2. `app/Policies/MessagePolicy.php` — mencabut akses `system_admin` pada `view()` dan `update()`.
3. `app/Policies/AttachmentPolicy.php` — penolakan eksplisit `system_admin` pada `download()`.
4. `app/Policies/ComplaintPolicy.php` — mencabut akses `system_admin` pada `viewAny()` dan `view()`.
5. `routes/channels.php` — penolakan eksplisit akun nonaktif dan `system_admin` pada `conversation.{conversation}` dan `online.{conversation}`.
6. `routes/web.php` — pembatasan `role:student,counselor` pada `/pesan/*` dan `/lampiran/*`, serta pemasangan middleware `throttle:*` pada endpoint tulis sensitif.
7. `routes/auth.php` — penambahan `throttle:6,1` pada `POST /password/change`.
8. `app/Providers/AppServiceProvider.php` — pendaftaran 6 *named rate limiter* berbasis pengguna.
9. `bootstrap/app.php` — perubahan default `TRUSTED_PROXIES` dari `'*'` menjadi kosong (`''`).
10. `config/reverb.php` — penggantian `allowed_origins` wildcard menjadi daftar hostname eksplisit berbasis `REVERB_ALLOWED_ORIGINS` + aktivasi default `rate_limiting`.
11. `config/filesystems.php` — perubahan `'serve' => false` pada disk `local`.
12. `app/Http/Middleware/SecurityHeaders.php` — penambahan header `Content-Security-Policy` yang kompatibel dengan Blade, Alpine.js, Vite, dan Reverb.
13. `deploy/nginx/sapa-jiwa.conf` — pembaruan template HTTPS/TLS, pengalihan 80→443, `fastcgi_param HTTPS on`, dan isolasi `/apps`.
14. `deploy/env.production.example` & `.env.example` — dokumentasi `TRUSTED_PROXIES`, `REVERB_ALLOWED_ORIGINS`, `REVERB_APP_RATE_LIMITING_ENABLED`, `SESSION_SECURE_COOKIE`, `DB_SSLMODE`, dan pemisahan `REVERB_HOST` loopback vs `VITE_REVERB_HOST` publik.
15. `composer.lock` — pembaruan aman paket Symfony terdampak CVE ke `v8.1.12`.

### File Ditambahkan
1. `tests/Feature/Security/PhaseOneSecurityHardeningTest.php` — 8 pengujian otomatis khusus verifikasi pengerasan keamanan Fase 1.
2. `docs/deployment/PHASE_1_SECURITY_IMPLEMENTATION.md` — dokumen laporan ini.

---

## 3. Perubahan Kebijakan Akses

| Sumber Daya / Jalur | Sebelum Fase 1 (`system_admin`) | Sesudah Fase 1 (`system_admin`) | Siswa Pemilik | Siswa Lain | Guru BK Tertugas | Guru BK Lain |
|---|---|---|---|---|---|---|
| `ComplaintPolicy::viewAny` & `view` | Diizinkan (`true`) | **Ditolak (`false`)** | Diizinkan (milik sendiri) | Ditolak | Diizinkan (sesuai PRD) | Diizinkan (sesuai PRD) |
| `ConversationPolicy::viewAny` & `view` | Diizinkan (`true`) | **Ditolak (`false`)** | Diizinkan (milik sendiri) | Ditolak | Diizinkan (pernah ditugaskan) | Ditolak |
| `MessagePolicy::view` | Diizinkan (`true`) | **Ditolak (`false`)** | Diizinkan (milik sendiri) | Ditolak | Diizinkan (hanya periode assignment) | Ditolak |
| `AttachmentPolicy::download` | Diizinkan (`true`) | **Ditolak (`false`)** | Diizinkan | Ditolak | Diizinkan (sesuai periode pesan) | Ditolak |
| `GET /lampiran/{attachment}` | **200 OK (Celah)** | **403 Forbidden** (middleware + policy) | 200 OK | 403 | 200 OK | 403 |
| `POST/PATCH /pesan/*` & `POST /lampiran/*/sembunyikan` | Ditolak sebagian di policy | **403 Forbidden** (middleware + policy) | Sesuai policy | 403 | Sesuai assignment aktif | 403 |
| WS `private-conversation.{id}` & `presence-online.{id}` | **Diizinkan (Celah)** | **Ditolak (`false`)** | Diizinkan (bila aktif) | Ditolak | Diizinkan (bila aktif & tertugas) | Ditolak |
| WS `private-admin.alerts` | Diizinkan (bila aktif) | **Tetap Diizinkan (bila aktif)** | Ditolak | Ditolak | Ditolak | Ditolak |
| Panel Admin (`/admin/*`: users, classes, rosters, audit, alerts, backup, settings) | Diizinkan | **Tetap Diizinkan Penuh** | 403 | 403 | 403 | 403 |

---

## 4. Hasil `composer audit` & Pembaruan Paket

Pembaruan dilakukan melalui `composer update symfony/http-kernel symfony/mailer symfony/routing --with-all-dependencies --no-interaction` tanpa mengabaikan konflik dependency dan tanpa upgrade major Laravel (`laravel/framework` tetap `v13.42.0`):

| Paket | Versi Sebelum | Versi Sesudah | CVE yang Ditutup |
|---|---|---|---|
| `symfony/http-kernel` | `v8.1.11` | **`v8.1.12`** | `CVE-2026-133743` |
| `symfony/mailer` | `v8.1.10` | **`v8.1.12`** | `CVE-2026-133751`, `CVE-2026-133755` |
| `symfony/routing` | `v8.1.11` | **`v8.1.12`** | `CVE-2026-133746`, `CVE-2026-133754` |
| `symfony/http-foundation` | `v8.1.11` | **`v8.1.12`** | Dependensi terkait |
| `symfony/mime` | `v8.1.10` | **`v8.1.12`** | Dependensi terkait |
| `symfony/var-dumper` | `v8.1.10` | **`v8.1.12`** | Dependensi terkait |
| `symfony/polyfill-php85` | `v1.43.0` | **`v1.44.0`** | Dependensi terkait |
| `egulias/email-validator` | `4.0.4` | **`4.0.5`** | Dependensi terkait |

- **Hasil `composer audit --no-interaction` pasca-pembaruan**: `No security vulnerability advisories found.` (**PASS**).

---

## 5. Hasil Pengujian Wajib Lengkap

| Pemeriksaan | Perintah | Hasil Aktual | Status |
|---|---|---|---|
| Automated Test Suite (DB terisolasi `sapa_jiwa_test`) | `php artisan test` | **260 / 260 passed, 0 failed, 1.288 assertions** (termasuk 8 test baru di `PhaseOneSecurityHardeningTest`) | **PASS** |
| Audit Dependency PHP | `composer audit --no-interaction` | `No security vulnerability advisories found.` (0 CVE) | **PASS** |
| PHP Syntax Check | `php -l` seluruh file PHP (`app`, `bootstrap`, `config`, `database`, `routes`, `tests`) | **180 / 180 berkas lulus, 0 error** | **PASS** |
| Build Frontend | `npm run build` | Berhasil (`1.01s`; manifest + CSS/JS terbangun bersih) | **PASS** (lokal) / **PARTIAL** (wajib rebuild dengan `.env` produksi) |
| Verifikasi Route Storage | `php artisan route:list --path=storage` | **0 route ditemukan** (`storage.local` & `storage.local.upload` terhapus) | **PASS** |
| Verifikasi Route & Middleware Pesan/Lampiran | `php artisan route:list --path=lampiran` & `--path=pesan` | Terlindungi `auth`, `verified`, `password.changed`, `privacy.consent`, `role:student,counselor`, dan `throttle:*` | **PASS** |
| Pengujian Otorisasi Seluruh Role & WebSocket | `PhaseOneSecurityHardeningTest` + `PolicyTest` + `RoleAccessTest` + `SystemAlertTest` | Seluruh skenario `system_admin`, `counselor`, `student`, akun nonaktif, dan channel privat lulus | **PASS** |

---

## 6. Status Risiko `RISK-01` s.d. `RISK-10` Pasca-Fase 1

| ID Risiko | Ringkasan Risiko | Status Pasca-Fase 1 | Penjelasan Status Aktual |
|---|---|---|---|
| **RISK-01** | Konfigurasi Nginx HTTPS/TLS & pengalihan 80→443 | **BLOCKED** *(template: PASS)* | Template `deploy/nginx/sapa-jiwa.conf` sudah dilengkapi TLS 1.2/1.3, redirect 301, HSTS, dan `fastcgi_param HTTPS on`; aktivasi nyata tetap **BLOCKED** sampai domain & sertifikat TLS server sekolah tersedia. |
| **RISK-02** | 5 CVE baru pada paket Symfony | **PASS** | Seluruh paket Symfony diperbarui ke `v8.1.12` dan `composer audit` bersih (0 advisory). |
| **RISK-03** | UAT lapangan & persetujuan privasi sekolah | **BLOCKED** | Membutuhkan pelaksanaan lapangan bersama Siswa, Guru BK, Pengelola, dan persetujuan tertulis pihak sekolah. |
| **RISK-04** | Akses `system_admin` ke percakapan, lampiran & WebSocket | **PASS** | Ditutup di 3 lapisan (Policy, middleware route `role:student,counselor`, dan otorisasi broadcast channel) serta terbukti melalui automated test. |
| **RISK-05** | Enkripsi backup, off-site copy, dan uji restore | **FAIL** | Masuk cakupan **Fase 2** + infrastruktur backup sekolah (belum dikerjakan pada Fase 1). |
| **RISK-06** | Pemindaian malware (ClamAV) pada unggahan lampiran | **FAIL** | Masuk cakupan **Fase 2** + instalasi daemon ClamAV di server Linux sekolah. |
| **RISK-07** | `TRUSTED_PROXIES` wildcard & Reverb `allowed_origins` wildcard | **PASS** *(kode)* / **BLOCKED** *(nilai produksi)* | Kode tidak lagi memakai default wildcard `*` dan rate limiting Reverb aktif; nilai final `TRUSTED_PROXIES` dan `REVERB_ALLOWED_ORIGINS` menunggu topologi/domain server sekolah. |
| **RISK-08** | Artefak build lokal (`127.0.0.1`) & perubahan Git belum di-commit/tag | **PARTIAL** | Perubahan lokal tetap utuh tanpa reset; commit terstruktur, tagging rilis, dan rebuild aset dengan `.env` produksi dilakukan sebelum deployment. |
| **RISK-09** | Audit Log IP, User-Agent, login gagal, dan audit restore | **FAIL** | Masuk cakupan **Fase 2** (belum dikerjakan pada Fase 1). |
| **RISK-10** | Rute `storage.local`, rate limiting tulis, isolasi `/apps`, dan CSP | **PARTIAL** | `storage.local` nonaktif (**PASS**), rate limiting per pengguna terpasang (**PASS**), isolasi `/apps` di template Nginx (**PASS**), header CSP aktif (**PARTIAL**: masih memakai `'unsafe-inline'` dan `'unsafe-eval'` agar tidak mematahkan inline dark-mode script Blade & Alpine.js v3 standar; migrasi ke nonce + `@alpinejs/csp` dicatat sebagai pengerasan lanjutan). |

---

## 7. Risiko yang Masih Tersisa (Belum Tertutup di Fase 1)

1. **Cakupan Fase 2 (Kode/Aplikasi)**:
   - Audit Log belum menyimpan IP address, User-Agent, percobaan login gagal/lockout, serta aktivitas `sapa:backup` sukses / `sapa:restore` (`RISK-09`).
   - Enkripsi arsip backup (`age`/GPG), verifikasi checksum, deteksi missed-schedule RPO, kanal alert darurat out-of-band (email/webhook saat DB down), dan hook pemindaian malware ClamAV (`RISK-05`, `RISK-06`).
   - Pengerasan lanjutan CSP menuju nonce-based + `@alpinejs/csp` + self-hosting Google Fonts untuk menghilangkan `'unsafe-inline'` dan `'unsafe-eval'`.
   - Keputusan & implementasi opsional untuk pengaturan operasional dinamis dan pemicu backup on-demand di Web UI.
2. **Cakupan Infrastruktur & Kebijakan Sekolah**:
   - Pengujian penetrasi / verifikasi TLS nyata, akun database hak minimum, pengujian beban nyata, uji restore terisolasi, pembersihan log pengembangan (`storage/logs/laravel.log`), kebersihan berkas liar (`logo sekolah.png`, `SAPA-JIWA/`), commit/tag Git, serta UAT lapangan + persetujuan privasi sekolah (`RISK-01`, `RISK-03`, `RISK-08`).

---

## 8. Konfigurasi yang Menunggu Informasi Server Sekolah (`BLOCKED`)

Sebelum mengaktifkan konfigurasi di server sekolah, nilai placeholder berikut wajib diisi berdasarkan konfirmasi IT sekolah:

| Variabel / Lokasi | Nilai Saat Ini | Yang Harus Diisi Setelah Server Sekolah Diketahui |
|---|---|---|
| `APP_URL` (`deploy/env.production.example`) | `https://<DOMAIN_SEKOLAH>` | Subdomain HTTPS resmi sekolah. |
| `TRUSTED_PROXIES` (`deploy/env.production.example`) | Kosong (`''`) | Kosong bila langsung Nginx→PHP-FPM satu host; isi `127.0.0.1` atau IP/CIDR spesifik proxy/load balancer sekolah bila berada di belakang reverse proxy tambahan. |
| `REVERB_ALLOWED_ORIGINS` (`deploy/env.production.example`) | `<DOMAIN_SEKOLAH>` | Hostname domain resmi sekolah (tanpa `*`). |
| `VITE_REVERB_HOST` (`deploy/env.production.example`) | `<DOMAIN_SEKOLAH>` | Hostname domain resmi sekolah, lalu jalankan ulang `npm run build` di server/CI produksi. |
| `server_name`, `ssl_certificate`, `ssl_certificate_key` (`deploy/nginx/sapa-jiwa.conf`) | `<DOMAIN_SEKOLAH>`, `<PATH_SERTIFIKAT_FULLCHAIN>`, `<PATH_KUNCI_PRIVAT>` | Domain resmi + path sertifikat TLS valid yang diterbitkan di server sekolah. |
| `fastcgi_pass` (`deploy/nginx/sapa-jiwa.conf`) | `unix:/run/php/php8.4-fpm.sock` | Sesuaikan dengan versi PHP-FPM aktual di server sekolah (8.3 atau 8.4). |
| `DB_SSLMODE` (`deploy/env.production.example`) | `prefer` | Ubah ke `require` / `verify-full` bila PostgreSQL berada pada mesin terpisah melalui jaringan. |
| `MAIL_*` (`deploy/env.production.example`) | Kosong (`smtp`) | Kredensial SMTP resmi sekolah untuk verifikasi email & reset password. |
