# Laporan Deployment SAPA JIWA V2 — Railway + Neon + Resend

- **Tanggal:** 6 Desember 2026
- **Lokasi Proyek V2:** `D:\Punya Thopan\bantu bantu 3\SAPA_JIWA_`
- **Branch & Commit Terdeploy:** `thopanrahman/SAPA-JIWA` branch `v2` (commit `edae5d3`)
- **Isolasi Proyek V1:** Folder V1 (`D:\Punya Thopan\Bantu bantu\SAPA_JIWA_`), branch GitHub `main`, dan folder nested `SAPA_JIWA_\SAPA-JIWA` **tidak disentuh/diubah**.
- **Biaya / Paket:** **Rp 0** — seluruh layanan menggunakan paket gratis/trial tanpa aktivasi layanan berbayar, tanpa pembelian domain, dan tanpa komitmen tagihan.

---

## 1. Status Deployment

| Area | Status | Ringkasan |
|---|---|---|
| **Deployment Aplikasi (Railway)** | **PASS** | Online, aktif, healthcheck `/up` HTTP 200 (50 ms), HTTPS aktif |
| **Database Cloud (Neon PostgreSQL)** | **PASS** | Database khusus V2 `sapa_jiwa_v2` aktif di AWS Singapore (`ap-southeast-1`), SSL `require` |
| **Migrasi Database V2** | **PASS** | Seluruh migrasi selesai (`DONE`), 33 tabel terbentuk, 0 data V1 |
| **Konfigurasi Resend (Email)** | **PASS (Terbatas)** | `MAIL_MAILER=resend` (HTTPS API) aktif dan terverifikasi `Delivered` ke email pemilik akun Resend; **belum siap untuk semua responden eksternal** karena domain kustom belum diverifikasi |
| **Pengujian Aplikasi Online (Publik & Auth)** | **PASS** | Halaman publik, aset HTTPS, keamanan header, verifikasi email nyata, login, privasi, dashboard, profil, keluhan, chat (kirim + edit), reset password, dan logout seluruhnya PASS |
| **Pengujian Lintas Responden / Multi-Akun Cloud** | **BLOCKED / NOT TESTED** | Terhalang batas domain uji Resend (`onboarding@resend.dev` hanya mengirim ke email pemilik akun) |

---

## 2. URL Publik Aplikasi

- **URL Utama (HTTPS):** `https://sapa-jiwa-demo-production.up.railway.app`
- **Healthcheck Endpoint:** `https://sapa-jiwa-demo-production.up.railway.app/up` (HTTP 200 — `Application up. HTTP request received.`)
- **WebSocket Same-Origin (Reverb):** `wss://sapa-jiwa-demo-production.up.railway.app/app/sapa-jiwa-v2-public-key` (HTTP 101 Switching Protocols)

---

## 3. Hosting yang Digunakan

- **Platform:** Railway (`https://railway.com`)
- **Paket:** Free / Trial (`30 days or $5.00 left`, target biaya Rp 0, tanpa kartu kredit/upgrade)
- **Project:** `cozy-charm` (`7f6cfe82-b77e-407c-8283-fd127a997438`)
- **Service:** `sapa-jiwa-demo` (`92ad32f0-b93b-471b-8c0a-b7ef00702757`)
- **Repository & Branch:** `thopanrahman/SAPA-JIWA` — branch **`v2`** (bukan `main`)
- **Runtime & Build:** Multi-stage `Dockerfile` (PHP 8.4-FPM Bookworm + Nginx + Supervisor + Laravel Reverb + Node 24 Vite build) dengan konfigurasi `railway.json`
- **Port & Proxy:** Target port publik `10000` (`PORT=10000`), Reverb internal di `127.0.0.1:8081` (menghindari bentrok port `8080`), `TRUSTED_PROXIES` diatur ke CIDR privat/loopback/CGNAT eksplisit tanpa wildcard `*`.
- **Kebersihan Resource:** Service Railway Postgres bawaan (`sapa-jiwa-db`) beserta volume 500 MB yang sempat terbuat otomatis dari `render.yaml` sudah **dihapus**, sehingga tidak memakan kredit Trial dan database 100% memakai Neon.

---

## 4. Database yang Digunakan

- **Platform:** Neon Serverless PostgreSQL (`https://console.neon.tech`)
- **Paket:** Free Plan (`$0/month`, 100 CU-hours/bulan, 1 GB storage, auto scale-to-zero)
- **Organisasi:** `org-square-term-15795637`
- **Project:** `sapa-jiwa-v2` (`cold-meadow-87559490`)
- **Region:** AWS Asia Pacific 1 — Singapore (`ap-southeast-1`)
- **Versi PostgreSQL:** PostgreSQL 18
- **Nama Database:** `sapa_jiwa_v2` (terpisah penuh dari V1; 0 data produksi/pribadi V1)
- **Keamanan Koneksi:** `DB_SSLMODE=require`, `DB_TIMEZONE=UTC`, menggunakan direct endpoint Neon (tidak ada kredensial/password yang disimpan di repository maupun laporan).

---

## 5. Status Migrasi Database

- **Status:** **PASS**
- **Eksekusi:** Dijalankan otomatis melalui `deploy/render/entrypoint.sh` (`php artisan migrate --force --no-interaction`) saat startup container di Railway.
- **Verifikasi Skema:**
  - Seluruh migrasi hingga `2026_12_06_000001_v2_roles_email_and_chat_simulation` berstatus `DONE`.
  - Terkonfirmasi **33 tabel** di schema `sapa_jiwa_v2.public` (termasuk `users`, `complaints`, `conversations`, `messages`, `attachments`, `announcements`, `motivational_messages`, `notifications`, `privacy_consents`, `audit_logs`, `sessions`, `jobs`, `failed_jobs`, `migrations`, dll.).
  - Sebelum pengujian live dimulai, tabel `users` terverifikasi memiliki **0 baris** (bersih). Setelah pengujian live dengan 1 akun uji sintetis, tabel `failed_jobs` dan `system_alerts` tetap **0 baris**.

---

## 6. Status Konfigurasi Resend

- **Status:** **PASS (Untuk Pengujian Terbatas ke Email Pemilik Akun)** | **BLOCKED (Untuk Pengiriman ke Semua Responden Eksternal)**
- **Paket:** Resend Free Plan (`$0/month`, 3.000 email/bulan, 100 email/hari)
- **API Key:** Key khusus `sapa-jiwa-v2` (`Sending access`) disimpan aman hanya di Railway Environment Variables (`RESEND_API_KEY` dan `MAIL_PASSWORD`).
- **Transport:** Menggunakan **`MAIL_MAILER=resend`** via **Resend HTTPS API (port 443)** (`app/Mail/ResendHttpTransport.php`, tanpa dependency Composer tambahan).
  - *Alasan teknis:* Railway memblokir seluruh port SMTP keluar (`25`, `465`, `587`, `2525`) pada paket Free, Trial, dan Hobby. Variabel SMTP Resend (`MAIL_HOST=smtp.resend.com`, `MAIL_PORT=587`, `MAIL_USERNAME=resend`, `MAIL_ENCRYPTION=tls`, `MAIL_PASSWORD`) tetap disiapkan bila aplikasi kelak dipindah ke VPS atau paket yang mengizinkan SMTP keluar.
- **Alamat Pengirim Saat Ini:** `SAPA JIWA <onboarding@resend.dev>`
- **Batasan Penting (Jujur):**
  - **Belum ada domain kustom yang diverifikasi di Resend.**
  - Dengan `onboarding@resend.dev`, Resend **hanya mengizinkan pengiriman email ke alamat email pemilik akun Resend (`thopanrahman@gmail.com`)**.
  - **Email BELUM siap digunakan untuk responden evaluasi UI/UX dengan alamat email eksternal** sampai domain/subdomain milik sendiri ditambahkan, diverifikasi DNS-nya (SPF/DKIM) di Resend, dan `MAIL_FROM_ADDRESS` diperbarui ke alamat pada domain terverifikasi tersebut.

---

## 7. Hasil Pengujian Aplikasi Online

### A. Akses Aplikasi, Aset, & Navigasi
| Uji | Status | Bukti Aktual |
|---|---|---|
| Healthcheck `/up` | **PASS** | HTTP 200 (`Application up. HTTP request received. Response rendered in 50ms.`) |
| Beranda `/` | **PASS** | HTTP 200, 0 console error, 0 aset gagal, tanpa mixed content (`http://`) |
| 6 Halaman Publik (`/`, `/kenali-perasaan`, `/ruang-cerita`, `/pesan-untuk-jiwa`, `/butuh-bantuan`, `/tentang-kami`) | **PASS** | Seluruhnya HTTP 200, CSS/JS/font/gambar termuat normal via HTTPS |
| Halaman Auth (`/register`, `/login`, `/forgot-password`) | **PASS** | HTTP 200; `/register` hanya menampilkan role `Siswa` & `Guru` (tanpa Admin/Guru BK, tanpa NIS/kode aktivasi); `/login` hanya email + password |
| Log Runtime Railway (`dcfe4899`) | **PASS** | 214 baris log diperiksa: **0** error HTTP 500/502/503/504/Exception |

### B. Fitur Utama Terautentikasi (Akun Uji Sintetis Role `student`)
| Uji | Status | Bukti Aktual |
|---|---|---|
| Login & Gerbang Persetujuan Privasi (`/privasi`) | **PASS** | Login akun terverifikasi diarahkan ke `/privasi` (versi `1.0`); setelah menyetujui masuk ke `/dashboard` dan tercatat di `privacy_consents` |
| Dashboard (`/dashboard`) | **PASS** | HTTP 200, 0 request gagal |
| Profil & Immutability Role (`/profil`, `/profil/ubah`) | **PASS** | Role `Siswa` tidak memiliki input ubah; pembaruan nama ke `Uji Siswa V2 Verified` tersimpan di UI & Neon `public.users` |
| Pengaduan / Keluhan (`/keluhan/baru`, `/keluhan`, `/keluhan/1`) | **PASS** | Submit keluhan sintetis (`Cemas`, `Akademik`) tersimpan di Neon `public.complaints` (`complaint_id=1`) dan tampil di daftar/detail |
| Ruang Cerita / Chat (`/percakapan`) | **PASS** | Percakapan permanen otomatis terbentuk (`conversation_id=1`), indikator `Real-time aktif` + WebSocket `101`, kirim pesan (`POST /pesan/1` HTTP 200), edit pesan menampilkan penanda `Diedit` & `edited_at` tersimpan di Neon `public.messages` |
| Pengumuman, Notifikasi, Laporkan Kendala (`/pengumuman`, `/notifikasi`, `/laporkan-kendala`) | **PASS** | Seluruhnya HTTP 200, tanpa request gagal |
| Logout & Proteksi Sesi (`POST /logout`) | **PASS** | Logout ke `/login` (`Anda telah keluar.`); akses ulang `/dashboard` dialihkan ke `/login` |

### C. Keamanan & Isolasi Data
| Uji | Status | Bukti Aktual |
|---|---|---|
| Isolasi Rute V1 (`/admin`, `/counselor/dashboard`) — Guest & Logged-in | **PASS** | Keduanya mengembalikan **HTTP 404** baik saat belum login maupun saat sudah login |
| Security Headers | **PASS** | CSP ketat (`script-src 'self'`, `style-src 'self'`, `wss://sapa-jiwa-demo-production.up.railway.app`), HSTS (`max-age=31536000; includeSubDomains`), `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Permissions-Policy`, `Referrer-Policy` |
| Database Cloud Khusus V2 & Tanpa Data V1 | **PASS** | Hanya terhubung ke Neon `sapa_jiwa_v2`; tabel awal 0 baris; 0 data V1 |
| Kebersihan Rahasia | **PASS** | Tidak ada `.env`, API key, atau password database di GitHub, source code, atau frontend |
| Test Suite & Build Lokal Pra-Deployment | **PASS** | `npm run build` PASS (`vite v8.3.8`); `php artisan test` **194/194 PASS** (1.964 assertions) |

---

## 8. Hasil Pengujian Registrasi, Verifikasi Email, & Reset Password

| Uji | Status | Bukti Aktual |
|---|---|---|
| Validasi Password Pendek & Konfirmasi Tidak Cocok (`/register`) | **PASS** | Ditolak bersih di `/register` (minimum 15 karakter & konfirmasi wajib cocok), tanpa error 500 |
| Registrasi `student` (`thopanrahman@gmail.com`) | **PASS** | Redirect ke `/email/verify` dengan pesan konfirmasi |
| Pengiriman Email Verifikasi Nyata via Resend | **PASS** | Terverifikasi di dashboard Resend (`https://resend.com/emails`, ID `01a24bc7-dacd-749f-a718-68e310cded97`): `SAPA JIWA <onboarding@resend.dev>` → `thopanrahman@gmail.com`, status **`delivered`** |
| Penolakan Login Sebelum Verifikasi | **PASS** | Login ditolak dan diarahkan kembali ke `/email/verify` (`Email Anda belum diverifikasi...`) |
| Pengiriman Ulang Email Verifikasi | **PASS** | `POST /email/verification-notification` HTTP 302 → email baru `delivered` di Resend |
| Penolakan Email Duplikat Case-Insensitive (`THOPANRAHMAN@GMAIL.COM`) | **PASS** | Ditolak dengan `"The email has already been taken."`, tidak membuat duplikat di `public.users` |
| Klik Tautan Verifikasi Signed URL | **PASS** | Redirect ke `/login` (`Email berhasil diverifikasi...`), kolom `email_verified_at` terisi di Neon `public.users` |
| Permintaan & Pengiriman Email Reset Password (`/forgot-password`) | **PASS** | Pesan generik tampil; email `Reset your password` (ID `01a24bd2-b63e-7d16-885c-b9e3383dee26`) berstatus **`delivered`** di Resend |
| Reset Password & Login Password Baru (`/reset-password/...`) | **PASS** | Password berhasil diperbarui; password lama ditolak (`Email atau password tidak sesuai.`); login dengan password baru berhasil masuk ke `/dashboard` |

---

## 9. Kendala yang Ditemukan dan Perbaikannya

1. **Pemblokiran Port SMTP Keluar oleh Railway (Free/Trial/Hobby):**
   - *Masalah:* Railway memblokir port SMTP keluar (`25/465/587/2525`) pada paket Free, Trial, dan Hobby, sehingga `MAIL_MAILER=smtp` tidak dapat menjangkau `smtp.resend.com:587`.
   - *Perbaikan:* Menambahkan transport Resend HTTPS API tanpa dependency Composer tambahan ([app/Mail/ResendHttpTransport.php](file:///d:/Punya%20Thopan/bantu%20bantu%203/SAPA_JIWA_/app/Mail/ResendHttpTransport.php), didaftarkan di [app/Providers/AppServiceProvider.php](file:///d:/Punya%20Thopan/bantu%20bantu%203/SAPA_JIWA_/app/Providers/AppServiceProvider.php) + unit test [tests/Unit/Mail/ResendHttpTransportTest.php](file:///d:/Punya%20Thopan/bantu%20bantu%203/SAPA_JIWA_/tests/Unit/Mail/ResendHttpTransportTest.php)) dan memakai `MAIL_MAILER=resend` (HTTPS port 443).
2. **Kegagalan Migrasi DDL Pertama pada Endpoint `-pooler` Neon:**
   - *Masalah:* Deployment pertama memakai host pooler Neon (`ep-dawn-sky-bittwrzq-pooler...`) dan gagal pada `0001_01_01_000000_create_users_table` (`SQLSTATE[25P02]` saat `create index "users_role_index"`).
   - *Perbaikan:* Mengarahkan `DB_HOST` ke **direct endpoint Neon** (`ep-dawn-sky-bittwrzq.c-5.ap-southeast-1.aws.neon.tech`) dengan `DB_SSLMODE=require`. Seluruh migrasi langsung berjalan mulus hingga `DONE`.
3. **Auto-Import `render.yaml` Membuat Postgres Bawaan di Railway:**
   - *Masalah:* Saat pertama mengimpor repo `thopanrahman/SAPA-JIWA` (default `main`), Railway otomatis membuat service `sapa-jiwa-db`, volume 500 MB, dan 36 variabel V1 (`SAPA_DEMO_SEED=true`).
   - *Perbaikan:* Mengganti branch ke **`v2`**, menghapus service `sapa-jiwa-db` + volume 500 MB, dan mengganti seluruh variabel dengan daftar bersih V2 (`SAPA_DEMO_SEED=false`) yang mengarah ke Neon.
4. **Potensi Bentrok Port `8080`, Trusted Proxy, & Pemborosan Kuota Scheduler:**
   - *Masalah:* Nginx dan Reverb sama-sama berpotensi memakai port `8080`; `config/trustedproxy.php` menolak wildcard `*`; `schedule:work` memanggil database tiap menit (menghalangi Neon scale-to-zero dan Railway sleep).
   - *Perbaikan:* Memperbarui `railway.json`, `deploy/render/entrypoint.sh`, `nginx.conf.template`, dan `supervisord.conf` agar Reverb memakai port `8081`, `TRUSTED_PROXIES` memakai CIDR privat/loopback/CGNAT eksplisit, dan `ENABLE_SCHEDULER=false` aktif di paket gratis.
5. **Observasi Minor (Non-Blocker, Dicatat Jujur):**
   - Pada `/percakapan`, bubble pesan yang baru ditambahkan secara AJAX belum menampilkan tombol `Ubah`/`Sembunyikan` hingga halaman di-reload; setelah reload, kedua tombol tampil dan berfungsi normal.
   - Pada log boot Reverb di Railway sempat muncul peringatan libpq `/root/.postgresql/postgresql.crt: Permission denied` karena proses `www-data` mewarisi `HOME=/root`; tidak memengaruhi koneksi DB maupun WebSocket (`101`).
   - Flake 1 detik pada `AuthenticationTest.php` diperbaiki dengan `$this->freezeTime()`.

---

## 10. Pengujian yang Belum Dapat Dilakukan

| Item | Status | Alasan |
|---|---|---|
| Registrasi & verifikasi email untuk responden eksternal (email selain `thopanrahman@gmail.com`) | **BLOCKED** | Domain kustom belum diverifikasi di Resend (`onboarding@resend.dev` hanya mengirim ke email pemilik akun Resend) |
| Registrasi live akun role `teacher` tersendiri di cloud & perbandingan akses live kedua role | **NOT TESTED** | Terbatas 1 alamat email penerima aktif di `onboarding@resend.dev` (sudah lulus pada automated tests lokal `RoleAccessTest`, `StudentRegistrationTest`, `AuthenticationTest`) |
| Uji isolasi data lintas akun secara live di cloud (User A mencoba akses resource User B) | **NOT TESTED** | Membutuhkan 2 akun terverifikasi berbeda di cloud (sudah lulus pada automated tests lokal `ComplaintAccessTest`, `MessageAccessTest`, `PolicyTest`) |
| Uji unggah lampiran chat di cloud | **NOT TESTED** | `CLAMAV_ENABLED=false` pada `APP_ENV=production` menyebabkan unggahan lampiran sengaja ditolak secara *fail-closed* demi keamanan; ClamAV daemon tidak dipasang di paket gratis |
| Uji fitur sembunyikan pesan/keluhan di browser live | **NOT TESTED** | Tidak dijalankan pada sesi uji browser live ini (sudah lulus pada automated tests lokal) |
| Inspeksi langsung atribut `Secure`/`HttpOnly`/`SameSite` pada header `Set-Cookie` via browser | **NOT TESTED** | Header `Set-Cookie` disaring oleh sandbox browser; konfigurasi server sudah mengaktifkan `SESSION_SECURE_COOKIE=true`, `SESSION_SAME_SITE=lax`, `SESSION_ENCRYPT=true`, dan `http_only=true` |

---

## 11. Environment Variables yang Sudah Disiapkan di Railway

*(Nama variabel saja — tanpa nilai rahasia)*

- **Aplikasi & Runtime:** `APP_NAME`, `APP_ENV`, `APP_DEBUG`, `APP_KEY`, `APP_URL`, `APP_LOCALE`, `APP_FALLBACK_LOCALE`, `APP_FAKER_LOCALE`, `PORT`, `LOG_CHANNEL`, `LOG_LEVEL`, `ENABLE_SCHEDULER`, `SAPA_PRIVACY_VERSION`, `SAPA_DEMO_SEED`, `CLAMAV_ENABLED`
- **Database (Neon PostgreSQL):** `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_SSLMODE`, `DB_TIMEZONE`
- **Sesi, Proxy, Cache, Queue, Storage:** `SESSION_DRIVER`, `SESSION_LIFETIME`, `SESSION_ENCRYPT`, `SESSION_SECURE_COOKIE`, `SESSION_SAME_SITE`, `TRUSTED_PROXIES`, `CACHE_STORE`, `QUEUE_CONNECTION`, `FILESYSTEM_DISK`
- **WebSocket (Laravel Reverb):** `BROADCAST_CONNECTION`, `REVERB_APP_ID`, `REVERB_APP_KEY`, `REVERB_APP_SECRET`, `REVERB_HOST`, `REVERB_PORT`, `REVERB_SCHEME`, `REVERB_SERVER_HOST`, `REVERB_SERVER_PORT`
- **Email (Resend):** `MAIL_MAILER`, `RESEND_API_KEY`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`

---

## 12. Langkah Manual yang Masih Diperlukan

1. **Verifikasi Domain Kustom di Resend (Wajib sebelum membuka evaluasi UI/UX untuk banyak responden):**
   - Tambahkan domain/subdomain Anda di `https://resend.com/domains` dan pasang DNS record (SPF, DKIM, DMARC) sesuai panduan Resend.
   - Setelah domain berstatus `Verified`, ubah variabel Railway `MAIL_FROM_ADDRESS` dari `onboarding@resend.dev` ke alamat pada domain tersebut (mis. `no-reply@domainanda.tld`), lalu redeploy.
   - Setelah itu, jalankan uji registrasi akun `teacher` dan uji isolasi lintas akun menggunakan 2 email berbeda.
2. **Pembersihan Akun Uji Sintetis (Opsional):**
   - Saat ini terdapat 1 akun uji sintetis (`thopanrahman@gmail.com` — `Uji Siswa V2 Verified`, beserta 1 keluhan, 1 percakapan, 1 pesan) di Neon `sapa_jiwa_v2` dari hasil verifikasi pasca-deployment. Anda dapat membiarkannya untuk demo/pengujian lanjutan atau menghapusnya melalui SQL Editor Neon jika ingin memulai evaluasi dari database kosong.
3. **Pemantauan Kuota Gratis:**
   - Railway Trial (`$5.00` / 30 hari, lalu Free Plan `$5/bulan`) dan Neon Free (`100 CU-hours/bulan`, `1 GB` storage) tidak menagih biaya otomatis tanpa kartu kredit, namun service dapat berhenti sementara jika kredit/kuota habis.
4. **Dukungan Lampiran (Bila Diperlukan):**
   - Untuk mengizinkan unggah lampiran di produksi tanpa menurunkan keamanan, diperlukan service ClamAV (`clamd`) dan penyimpanan persisten (volume / S3-compatible object storage).
