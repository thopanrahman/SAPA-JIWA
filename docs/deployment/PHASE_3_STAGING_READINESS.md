# Fase 3 — Audit dan Kesiapan Deployment Staging SAPA JIWA

- **Tanggal Penyusunan**: 27 November 2026
- **Dokumen Referensi**:
  - `docs/deployment/PRODUCTION_READINESS_AUDIT.md`
  - `docs/deployment/PHASE_1_SECURITY_IMPLEMENTATION.md`
  - `docs/deployment/PHASE_2_OPERATIONAL_HARDENING.md`
  - `docs/deployment/01-kebutuhan-server.md` & `docs/deployment/05-layanan-background.md`
- **Baseline Kode Terverifikasi**:
  - *Automated test*: **270 / 270 passed**, **1.389 assertions** (`sapa_jiwa_test`)
  - *PHP syntax*: **193 / 193 berkas PHP lulus** (`0 error`)
  - `composer audit`: **0 advisory** (Symfony `v8.1.12`)
  - *Database migrations*: **16 / 16 `Ran`** (termasuk trigger PostgreSQL *append-only* `audit_logs_prevent_mutation()`)
  - *Frontend build*: berhasil secara lokal, namun bundel lokal saat ini masih memuat `127.0.0.1` dan **wajib dibangun ulang** untuk staging/produksi
- **Batas Pekerjaan Tahap Ini**: Audit menyeluruh, evaluasi strategi, penyusunan rancangan template Docker staging (tidak diaktifkan), dan prosedur staging menggunakan data dummy (`DemoDataSeeder`). **Belum ada deployment staging/produksi, belum ada spesifikasi server fiktif, tidak ada data siswa asli, tidak ada perubahan database, dan tidak ada perintah Git destruktif.**

---

## 1. Status Deployment Saat Ini (Audit Komponen)

Seluruh komponen berikut diaudit langsung dari kode sumber dan berkas konfigurasi aktual di repositori:

| Komponen | Kondisi Aktual di Repositori | Status | Celah / Catatan Operasional |
|---|---|---|---|
| **Dockerfile & Docker Compose** | Root `Dockerfile` + `render.yaml` + `deploy/render/*` adalah konfigurasi **khusus demo Render** (*all-in-one* `supervisord` sebagai `root`, `PORT=10000`, `TRUSTED_PROXIES=*`, `SAPA_DEMO_SEED=true`, `postgresql-client-18`, `memory_limit=128M`, tanpa volume persisten/backup, tanpa `HEALTHCHECK`). Pada Fase 3 ini telah disiapkan rancangan multi-container staging terpisah di `deploy/docker/` (**belum diaktifkan**). | **PARTIAL** *(template siap)* / **BLOCKED** *(izin Docker & spek server)* | Jangan memakai `Dockerfile` root / `render.yaml` untuk server sekolah; gunakan `deploy/docker/` bila Docker diizinkan IT sekolah. |
| **Nginx Reverse Proxy** | Template native `deploy/nginx/sapa-jiwa.conf` sudah dikeraskan (redirect 80→443, ACME, TLS 1.2/1.3, HSTS, `client_max_body_size 55M`, `fastcgi_param HTTPS on`, proxy WebSocket `/app`, isolasi `/apps` ke loopback). Template Docker non-root disiapkan di `deploy/docker/nginx.staging.conf.template`. | **PARTIAL** *(template)* / **BLOCKED** *(domain & TLS)* | Menunggu `<DOMAIN_SEKOLAH>`, sertifikat TLS valid, dan konfirmasi apakah ada reverse proxy sekolah di depan Nginx. |
| **PHP & Ekstensi** | Kode memerlukan `php ^8.3` (diuji `8.4.24`) + Laravel `13.42.0`. Ekstensi wajib dari kode: `pdo_pgsql`, `pgsql`, `mbstring`, `openssl` (AES-256-GCM), `tokenizer`, `xml`, `ctype`, `json`, `fileinfo` (deteksi MIME `AttachmentService`), `zip` (`ZipArchive` + `PhpSpreadsheet`), `bcmath`, `gd`, `intl`, `pcntl`, `opcache`. | **PASS** *(kebutuhan teridentifikasi)* / **BLOCKED** *(verifikasi host)* | Pastikan `memory_limit >= 256M`, `upload_max_filesize=12M`, `post_max_size=55M`, `expose_php=Off`, `display_errors=Off`. |
| **PostgreSQL** | Diuji pada PostgreSQL `17.11`; 16/16 migration + trigger *append-only* lulus. Membutuhkan akun aplikasi hak minimum (`sapa_jiwa_app`, non-superuser) dan versi `pg_dump`/`pg_restore` yang cocok dengan versi mayor server PostgreSQL. | **PASS** *(skema & migrasi)* / **BLOCKED** *(server target)* | Versi PostgreSQL server sekolah belum diketahui; `deploy/docker/` memakai `ARG PG_MAJOR=17` yang dapat disesuaikan. |
| **Laravel Reverb** | `laravel/reverb ^1.13`, `config/reverb.php` telah menolak wildcard `*` dan mengaktifkan rate limiting. Seluruh 4 event broadcast (`MessageSent`, `MessageUpdated`, `MessageRead`, `SystemAlertBroadcasted`) memakai `ShouldBroadcastNow` + `SafeBroadcast` (fallback aman ke HTTP bila Reverb turun). Unit `deploy/systemd/sapa-jiwa-reverb.service` & container `reverb` tersedia. | **PARTIAL** / **BLOCKED** *(domain & uji hidup)* | Nilai `REVERB_ALLOWED_ORIGINS` menunggu domain staging/sekolah; koneksi WSS nyata melalui jaringan/firewall sekolah belum diuji. |
| **Queue Worker** | `QUEUE_CONNECTION=database`, tabel `jobs`, `job_batches`, `failed_jobs` tersedia. Hasil audit kode: **0 kelas memakai `ShouldQueue`** saat ini. Unit `deploy/systemd/sapa-jiwa-queue.service` dan profil opsional `profiles: ["queue"]` di Compose sudah tersedia. | **PASS** *(opsional saat ini)* | Belum wajib diaktifkan untuk baseline sekarang, namun siap diaktifkan kapan saja saat pengiriman email/scan malware asinkron ditambahkan. |
| **Scheduler** | **WAJIB** aktif setiap menit. `routes/console.php` menjadwalkan 3 tugas: `sapa:backup` (dinamis, default `01:00`), `sapa:ops:check` (setiap jam: deteksi backup terlewat & ambang disk), dan `sapa:retention-notify` (`07:00`). Unit `deploy/systemd/sapa-jiwa-scheduler.{service,timer}` dan container `scheduler` tersedia. | **PARTIAL** *(unit/template siap)* / **BLOCKED** *(belum hidup di server)* | Tanpa scheduler, backup otomatis dan pemantauan operasional tidak berjalan. |
| **Vite Build** | Hasil inspeksi aktual: `public/build/assets/app-CmK9VotD.js` lokal saat ini **masih mengandung `127.0.0.1`** (`contains 127.0.0.1/localhost: True`). `resources/js/echo.js` sudah mendukung fallback same-origin (`window.location`). Selain itu, `vite.config.js` mengunduh font `Instrument Sans` dari Bunny Fonts saat build sementara Blade memuat `Plus Jakarta Sans`/`Nunito` dari Google Fonts CDN. | **FAIL** *(bundel lokal)* / **PARTIAL** *(solusi siap)* | **Dilarang** menyalin `public/build/` lokal ke staging/produksi. Wajib rebuild tanpa `localhost`/`127.0.0.1` (terjaga otomatis pada `deploy/docker/Dockerfile` & `entrypoint.sh`). |
| **Attachment Storage** | Disk privat `local` → `storage/app/private/attachments`, `'serve' => false`, akses eksklusif lewat `AttachmentController::download` + `AttachmentPolicy` (`system_admin` diblokir). | **PARTIAL** *(isolasi `PASS`, malware scan `FAIL`)* | Pemindaian malware ClamAV (`RISK-06`) belum diimplementasikan. |
| **Backup & Restore** | Enkripsi AEAD `AES-256-GCM` per chunk + SHA-256 + `backup_runs` + `Cache::lock` + kontrak off-site (`none`, `local_mount`, `s3`) + Web UI + CLI + `SAPA_BACKUP_ALLOW_WEB_RESTORE=false`. | **PARTIAL** *(kode `PASS`)* / **BLOCKED** *(drill & off-site)* | Belum ada `SAPA_BACKUP_PATH` nyata di server, kunci enkripsi di luar server, destinasi off-site sekolah, maupun *restore drill* pada DB terisolasi. |
| **Environment Production / Staging** | `deploy/env.production.example` & `deploy/docker/env.staging.example` lengkap tanpa rahasia. `.env` dan `.env.db.local` diabaikan oleh `.gitignore` dan `.dockerignore`. | **PASS** *(template)* / **BLOCKED** *(nilai produksi/staging)* | Seluruh rahasia harus dibuat unik untuk staging dan terpisah total dari produksi. |
| **Kebersihan Git & Baseline** | `git status --porcelain` menunjukkan **137 perubahan lokal belum di-commit** di atas commit `d2ef50e` dan **0 Git tag**. Terdapat berkas/folder liar di root (`logo sekolah.png`, `SAPA-JIWA/`) serta `storage/logs/laravel.log` (~2,57 MB, terabaikan Git). | **FAIL** | Wajib dilakukan review perubahan, pembersihan berkas liar non-kode secara aman, commit terstruktur, dan penandaan tag baseline sebelum staging. |

---

## 2. Rekomendasi Arsitektur

### Rekomendasi Utama (Kondisional terhadap Kebijakan IT Sekolah)

1. **Pilihan Rekomendasi Pertama — Docker Compose Multi-Container** *(jika kebijakan IT sekolah mengizinkan Docker Engine & Compose v2, dan RAM server staging/produksi ≥ 4 GB — disarankan 8 GB bila mengaktifkan ClamAV)*:
   - Memisahkan tanggung jawab ke container non-root khusus: `nginx` (satu-satunya pintu masuk HTTP/HTTPS & WSS), `app` (PHP 8.4-FPM), `reverb` (WebSocket internal), `scheduler` (`schedule:work`), `db` (PostgreSQL di jaringan `internal: true` tanpa port publik), serta profil opsional `queue` dan `clamav`.
   - Menjamin kesamaan versi PHP 8.4, ekstensi, dan `pg_dump`/`pg_restore` antara staging dan produksi serta mempermudah serah terima dan *rollback* berbasis tag image.
2. **Pilihan Alternatif Setara — Native Linux (Ubuntu 24.04 LTS / Debian 12 + Nginx + PHP 8.4-FPM + PostgreSQL + Systemd)** *(jika kebijakan IT sekolah melarang Docker, server ber-RAM ≤ 4 GB, atau tim IT sekolah jauh lebih terbiasa mengelola layanan systemd/LEMP secara langsung)*:
   - Seluruh template native (`deploy/nginx/sapa-jiwa.conf`, `deploy/systemd/sapa-jiwa-{reverb,scheduler,queue}.service`, `sapa-jiwa-scheduler.timer`) **sudah tersedia** di repositori.
   - **Docker tidak boleh dipaksakan** apabila kebijakan IT sekolah menolak containerisasi; keputusan final menunggu jawaban kuesioner pada Bagian 6.

### Rancangan Arsitektur Docker Multi-Container (`deploy/docker/`, Tidak Diaktifkan)

Template rancangan telah disiapkan pada direktori `deploy/docker/` (terpisah dari `Dockerfile` demo Render di root):
- `deploy/docker/Dockerfile` — *multi-stage* dengan 2 target runtime: `app` (`php:8.4-fpm-bookworm`, non-root `www-data`, `ARG PG_MAJOR=17`, verifikasi build anti-`localhost`, `HEALTHCHECK` FastCGI ke `/up`) dan `nginx` (`nginxinc/nginx-unprivileged:1.27-alpine`, hanya membawa `public/` tanpa source PHP maupun `.env`).
- `deploy/docker/docker-compose.staging.yml` — mendefinisikan jaringan terpisah `sapa_edge` dan `sapa_internal (internal: true)`, `restart: unless-stopped`, rotasi log JSON (`max-size: 10m`, `max-file: 5`), `no-new-privileges:true`, volume persisten (`sapa_pgdata`, `sapa_storage_private`, `sapa_storage_logs`, `sapa_clamav_db`), serta *bind mount* host terpisah untuk backup (`${SAPA_HOST_BACKUP_PATH}:/var/backups/sapa-jiwa`) agar arsip backup tidak pernah tersimpan hanya di dalam container.
- `deploy/docker/nginx.staging.conf.template` — proxy HTTPS (TLS 1.2/1.3, port internal 8443) + pengalihan HTTP (8080) dengan pengecualian `/up` hanya dari loopback container, proxy WSS `/app` ke `reverb:8080`, dan blokir penuh `/apps` dari luar jaringan internal.
- `deploy/docker/php.ini`, `deploy/docker/php-fpm.conf`, `deploy/docker/entrypoint.sh`, dan `deploy/docker/env.staging.example`.

---

## 3. Perbandingan Docker Compose vs Deployment Native Linux

| Kriteria | Docker Compose (Multi-Container) | Native Linux (Nginx + PHP-FPM + PG + Systemd) |
|---|---|---|
| **Kemudahan pemeliharaan sekolah** | Sangat konsisten jika admin paham dasar `docker compose ps/logs/exec`. Satu perintah mengelola seluruh stack; tidak perlu khawatir konflik paket PHP/Node/PostgreSQL antar aplikasi di host. | Sangat familiar bagi admin sekolah yang terbiasa Ubuntu/Debian (`systemctl`, `nginx -t`, `journalctl`, `apt upgrade`). Tidak memerlukan pembelajaran runtime container baru. |
| **Keamanan** | Isolasi proses & jaringan kuat (`db` pada jaringan `internal: true`, `nginx` tidak membawa kode PHP, `no-new-privileges`, container non-root). Tetap mewajibkan pengelolaan akses grup `docker` yang ketat dan pembaruan base image rutin. | Permukaan serangan lebih kecil (tanpa daemon Docker yang berhak root). Isolasi bergantung pada akun OS khusus (`sapa`, `www-data`, `postgres`), izin berkas `0750/0640`, hardening systemd (`NoNewPrivileges`, `PrivateTmp`), dan firewall UFW/nftables. |
| **Backup & restore** | Arsip backup ditulis dari container `app`/`scheduler` ke *host bind mount* terpisah (`/var/backups/sapa-jiwa`) dan salinan off-site; `pg_dump`/`pg_restore` selalu seversi dengan container `db`. Restore drill mudah diuji di container DB sementara tanpa menyentuh volume utama. | Langsung menggunakan `pg_dump`/`pg_restore` di host menuju partisi/mount `/var/backups/sapa-jiwa` dan NAS/NFS host. Sangat transparan bagi skrip backup eksisting sekolah, namun harus menjaga kesamaan versi mayor `postgresql-client` dan server. |
| **Kebutuhan resource** | Membutuhkan sedikit overhead daemon Docker & layer image (~200–400 MB RAM tambahan + ruang disk untuk image). Nyaman di **≥ 4 GB RAM** (atau **≥ 8 GB RAM** jika profil `clamav` aktif). | Overhead paling rendah; cocok untuk server fisik/VM sekolah dengan RAM terbatas (**4 GB RAM** cukup nyaman tanpa ClamAV; **6–8 GB RAM** dengan ClamAV). |
| **Kemudahan pembaruan aplikasi** | Sangat mudah dan deterministik: build image bertag baru → jalankan `migrate --force` → ganti container → *rollback* cukup kembali ke tag image sebelumnya. | Memerlukan disiplin rilis direktori (atau `git pull` terukur + `composer install --no-dev` + `npm run build` + `migrate --force` + reload PHP-FPM/Reverb). Risiko *drift* lingkungan lebih tinggi. |
| **Kemudahan serah terima** | Tinggi bila didampingi *runbook* standar (`docker compose` + `.env` terpisah); siapa pun dapat mereproduksi lingkungan identik di server pengganti dalam hitungan menit. | Bergantung pada dokumentasi instalasi OS, PPA PHP 8.4 (Ondřej Sury), repositori PGDG, unit systemd, dan konfigurasi Nginx agar server pengganti tidak berbeda konfigurasi. |

---

## 4. Komponen yang Perlu Disiapkan & Penguatan yang Masih Tertunda

Sesuai prinsip pemisahan tanggung jawab, seluruh pekerjaan lanjutan dipisahkan secara tegas antara **yang dapat dikerjakan sekarang di kode** dan **yang menunggu infrastruktur sekolah**:

### A. Dapat Dikerjakan Sekarang (Tanpa Menunggu Server Sekolah)

1. **Pengerasan CSP Bertahap (`RISK-10` — Status: `PARTIAL`)**
   - **Hasil Audit Aktual**:
     - `script-src` masih memuat `'unsafe-inline'` karena **7 blok `<script>` inline** (4 skrip anti-flicker tema identik pada `layouts/app.blade.php:44`, `layouts/bk-dashboard.blade.php:42`, `layouts/dashboard.blade.php:43`, `public/layout.blade.php:19`; 3 skrip modal `<dialog>` identik pada `public/bantuan.blade.php:359`, `public/feelings.blade.php:200`, `public/messages.blade.php:211`) dan **1 atribut `onsubmit=`** pada `resources/views/guru-bk/dashboard.blade.php:637`.
     - `script-src` masih memuat `'unsafe-eval'` karena **123 direktif Alpine.js** (`x-data`, `x-show`, `@click`, dll.) menggunakan paket standar `alpinejs ^3.17.5` (`new Function()`).
     - `style-src` memuat `'unsafe-inline'` (53 atribut `style="..."`, tag `<style>` pada layout, serta `x-show` Alpine) dan CDN `https://fonts.googleapis.com` / `https://fonts.gstatic.com` pada 5 layout Blade.
   - **Rencana Solusi Aman Tanpa Merusak Aplikasi**:
     - *Tahap CSP-1 (Risiko rendah, siap sebelum staging)*: Pindahkan 3 skrip `<dialog>` dan 1 konfirmasi `onsubmit=` (`data-confirm`) ke `resources/js/app.js`; pindahkan 4 skrip anti-flicker tema ke berkas statis ringan `public/assets/js/theme-init.js` (atau aktifkan `Vite::useCspNonce()`). Setelah verifikasi UI, **hapus `'unsafe-inline'` dari `script-src`**.
     - *Tahap CSP-2 (Refactor terukur pasca-staging / pra-produksi)*: Migrasi `alpinejs` → `@alpinejs/csp`, refaktor seluruh ekspresi inline menjadi modul `Alpine.data(...)`, dan *self-host* font (`Plus Jakarta Sans`, `Space Grotesk`, `Nunito`) sekaligus membersihkan `Instrument Sans` tak terpakai di `vite.config.js` agar tidak bergantung internet saat build/runtime. Baru setelah seluruh pengujian UI lulus, hapus `'unsafe-eval'`.
2. **Integrasi Kontrak & Layanan Pemindaian Malware ClamAV (`RISK-06` — Status: `FAIL` / `BLOCKED`)**
   - **Bagian kode yang bisa dikerjakan sekarang**: Buat antarmuka `App\Contracts\MalwareScanner`, implementasi `NullMalwareScanner` (bila `SAPA_CLAMAV_ENABLED=false`) dan `ClamAvSocketScanner` (mengirim stream berkas melalui protokol `zINSTREAM` TCP/Unix socket ke `clamd` tanpa mengeksekusi perintah shell), pasang pada `AttachmentService::assertValid()` dengan kebijakan *fail-closed* (`SAPA_CLAMAV_FAIL_CLOSED=true` di produksi) + pencatatan `SystemAlert` bila daemon ClamAV gagal dijangkau atau menemukan ancaman (uji otomatis menggunakan stream/socket palsu + string uji standar EICAR).
   - **Bagian yang menunggu server sekolah**: Instalasi daemon `clamav-daemon` (native) atau pengaktifan `--profile clamav` (Docker), alokasi tambahan RAM ~1,5–2 GB, serta pembaruan rutin database virus `freshclam`.
3. **Kebersihan Git, Baseline Commit, & Penandaan Tag (`RISK-08` — Status: `FAIL`)**
   - Audit saat ini: **137 berkas berubah/untracked** di branch `main` (di atas `d2ef50e`), **0 tag**.
   - **Perlindungan Data Wajib**: Pastikan `.env`, `.env.db.local`, `storage/logs/*`, `storage/app/backups/*`, dan `storage/app/private/*` tetap tidak masuk *staging area* Git (`git status` terverifikasi sudah mengabaikannya).
   - **Berkas liar yang perlu ditinjau pengelola proyek sebelum commit**:
     - `logo sekolah.png` (58 KB di root — duplikat dari `public/assets/brand/logo/logo-sekolah.png` dan belum masuk `.dockerignore`).
     - `SAPA-JIWA/` (subdirektori git kosong/usang di root berisi hanya `.git` dan `README.md`).
   - **Rekomendasi Alur Commit & Tagging Aman (Non-Destruktif)**:
     1. Tinjau ringkasan diff: `git status --short` dan `git diff --stat`.
     2. Pindahkan/arsipkan berkas non-kode di luar repo secara manual setelah disetujui pengelola proyek (tanpa `git reset --hard` atau `git clean`).
     3. Lakukan *commit* terkelompok secara logis:
        - Commit 1: Pembaruan UI Dashboard Pengelola, Guru BK, Siswa, dan aset logo resmi.
        - Commit 2: Sistem Notifikasi Kendala Otomatis (`SystemAlerts`).
        - Commit 3: Fase 1 — Perbaikan Keamanan Kritis (`RISK-02`, `RISK-04`, `RISK-07`, `RISK-10`, Nginx TLS).
        - Commit 4: Fase 2 — Penguatan Operasional (Audit IP/UA, enkripsi backup, Web UI backup/restore, pengaturan dinamis).
        - Commit 5: Fase 3 — Template Docker Staging (`deploy/docker/`) & dokumentasi kesiapan staging.
     4. Verifikasi tidak ada secret pada staged diff (`git diff --cached | grep -iE 'password=|secret=|base64:'`), jalankan `php artisan test`, lalu buat tag beranotasi: `git tag -a v0.9.0-staging-rc1 -m "Baseline kandidat staging pasca Fase 1-3"`.
4. **Build Vite Production Bersih (`RISK-08` — Status: `PARTIAL`)**
   - Kosongkan `VITE_REVERB_HOST`, `VITE_REVERB_PORT`, dan `VITE_REVERB_SCHEME` (atau isi domain resmi staging) serta isi hanya `VITE_REVERB_APP_KEY` publik saat `npm run build` agar `resources/js/echo.js` memakai *same-origin* di balik Nginx dan tidak pernah menanamkan `127.0.0.1` / `localhost`.
   - Catatan penting untuk jaringan intranet terisolasi: `vite.config.js` saat ini masih memuat `bunny('Instrument Sans')` yang membutuhkan akses internet ke `fonts.bunny.net` saat build; hapus atau ganti ke font lokal sebelum build di lingkungan *offline*.

### B. Membutuhkan Infrastruktur & Keputusan Sekolah (`BLOCKED`)

1. **HTTPS/TLS (`RISK-01`)**: Domain/subdomain resmi staging & produksi, sertifikat TLS (Let's Encrypt / CA internal sekolah), dan jadwal pembaruan otomatis.
2. **SMTP Sekolah**: Host, port, enkripsi (`MAIL_SCHEME=tls`/`smtps`), akun pengirim, dan kredensial untuk verifikasi email, reset password, serta jalur alert darurat *out-of-band*.
3. **Off-Site Backup (`RISK-05`)**: Penentuan destinasi cadangan di luar server utama (`local_mount` NAS/NFS/SMB atau `s3`/MinIO sekolah), kapasitas penyimpanan, dan brankas penyimpanan kunci `SAPA_BACKUP_ENCRYPTION_KEY` di luar server aplikasi.
4. **Trusted Proxy & Reverb Allowed Origins (`RISK-07`)**: Topologi jaringan (apakah ada reverse proxy / firewall proxy / NAT di depan Nginx) guna menetapkan nilai eksak `TRUSTED_PROXIES` dan `REVERB_ALLOWED_ORIGINS`.

---

## 5. Konfigurasi Environment yang Diperlukan (Staging vs Produksi)

Seluruh nilai rahasia **wajib dibuat unik untuk staging** dan **dilarang digunakan ulang di produksi**. Template lengkap tersedia di `deploy/docker/env.staging.example` (Docker) dan `deploy/env.production.example` (Native Linux).

| Kelompok | Variabel | Ketentuan Staging (Data Dummy) | Ketentuan Produksi |
|---|---|---|---|
| **Aplikasi** | `APP_ENV`, `APP_DEBUG`, `APP_KEY`, `APP_URL` | `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` acak unik (`base64:...`), `APP_URL=https://<DOMAIN_STAGING>` | `APP_KEY` terpisah total dari staging, `APP_URL=https://<DOMAIN_PRODUKSI>` |
| **Proxy & Sesi** | `TRUSTED_PROXIES`, `SESSION_ENCRYPT`, `SESSION_SECURE_COOKIE`, `SESSION_SAME_SITE` | `TRUSTED_PROXIES` kosong atau IP/CIDR proxy nyata; `SESSION_ENCRYPT=true`, `SESSION_SECURE_COOKIE=true` (jika HTTPS aktif), `lax` | Wajib `SESSION_SECURE_COOKIE=true` & `SESSION_ENCRYPT=true`; tanpa wildcard `*` |
| **Database** | `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_SSLMODE` | DB terpisah `sapa_jiwa_staging`, role non-superuser `sapa_jiwa_app`, password kuat unik; `DB_HOST=db` (Docker) atau `127.0.0.1` (Native) | DB terpisah `sapa_jiwa`; `DB_SSLMODE=require`/`verify-full` bila DB di host terpisah |
| **Reverb & Vite** | `REVERB_APP_ID`, `REVERB_APP_KEY`, `REVERB_APP_SECRET`, `REVERB_HOST`, `REVERB_PORT`, `REVERB_SCHEME`, `REVERB_ALLOWED_ORIGINS`, `VITE_REVERB_*` | `REVERB_HOST=reverb` (Docker) / `127.0.0.1` (Native), `REVERB_PORT=8080`, `REVERB_SCHEME=http` (internal); `REVERB_ALLOWED_ORIGINS=<DOMAIN_STAGING>`; `VITE_REVERB_HOST/PORT/SCHEME` dikosongkan untuk same-origin | Kredensial Reverb unik produksi; `REVERB_ALLOWED_ORIGINS=<DOMAIN_PRODUKSI>` |
| **Backup & Enkripsi** | `SAPA_BACKUP_PATH`, `SAPA_BACKUP_ENCRYPTION_KEY`, `SAPA_BACKUP_REQUIRE_ENCRYPTION`, `SAPA_BACKUP_ALLOW_WEB_RESTORE`, `SAPA_BACKUP_OFFSITE_*` | `SAPA_BACKUP_PATH=/var/backups/sapa-jiwa` (host terpisah), `REQUIRE_ENCRYPTION=true`, kunci uji tersendiri, `ALLOW_WEB_RESTORE=false`, uji `offsite_driver` sesuai target | Kunci produksi unik disimpan di luar server (password manager/brankas sekolah), `ALLOW_WEB_RESTORE=false`, off-site aktif & terverifikasi |
| **Audit & Privasi** | `SAPA_PRIVACY_VERSION`, `SAPA_AUDIT_MASK_IP`, `SAPA_AUDIT_RETENTION_DAYS` | `1.0`, `false` (atau `true` sesuai kebijakan sekolah), `365` | Mengikuti dokumen kebijakan privasi tertulis sekolah |
| **Email (SMTP)** | `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_SCHEME`, `MAIL_FROM_ADDRESS` | `smtp` ke akun uji/sandbox atau `log` selama belum ada SMTP staging | Wajib `smtp` resmi sekolah (`MAIL_SCHEME=tls` port 587 atau `smtps` port 465) |
| **Malware Scan (Persiapan)** | `SAPA_CLAMAV_ENABLED`, `SAPA_CLAMAV_HOST`, `SAPA_CLAMAV_PORT`, `SAPA_CLAMAV_FAIL_CLOSED` | Diaktifkan setelah integrasi ClamAV selesai & RAM server terkonfirmasi | Wajib `true` + `fail_closed=true` sebelum menerima unggahan siswa nyata |

---

## 6. Infrastruktur yang Menunggu Pihak Sekolah (`BLOCKED` — Kuesioner IT Sekolah)

Daftar berikut harus dimintakan jawaban tertulisnya kepada pengelola IT sekolah sebelum penyediaan server staging dimulai (tanpa mengasumsikan atau mengarang satu pun nilai):

| No | Kategori | Informasi yang Diminta dari IT Sekolah | Status |
|---|---|---|---|
| 1 | **OS & Versi** | Distribusi & versi OS server (mis. Ubuntu 24.04 LTS / Debian 12 / RHEL / Windows Server) serta arsitektur CPU (`amd64`/`arm64`). | **BLOCKED** |
| 2 | **Spesifikasi Resource** | Jumlah vCPU/Core, kapasitas RAM total & tersedia, kapasitas & jenis disk (SSD/HDD), serta rencana partisi terpisah untuk `/var/backups`. | **BLOCKED** |
| 3 | **Jaringan & Akses Publik** | IP lokal/VLAN server, apakah staging & produksi hanya diakses lewat jaringan internal sekolah (LAN/VPN) atau terbuka ke internet publik. | **BLOCKED** |
| 4 | **Akses SSH & Kewenangan** | Mekanisme akses admin (SSH key, VPN/bastion, akun `sudo`), siapa penanggung jawab operasional 24/7, dan jam maintenance yang diizinkan. | **BLOCKED** |
| 5 | **Domain / Subdomain** | Nama domain/subdomain resmi untuk staging dan produksi (serta pengelolaan DNS internal/eksternal). | **BLOCKED** |
| 6 | **TLS / Sertifikat** | Mekanisme sertifikat HTTPS: Let's Encrypt (port 80/DNS-01 terbuka), sertifikat komersial/wildcard sekolah, atau CA internal sekolah. | **BLOCKED** |
| 7 | **Kebijakan Docker** | Apakah instalasi Docker Engine & Docker Compose v2 diizinkan pada server sekolah, atau diwajibkan deployment native Linux tanpa container. | **BLOCKED** |
| 8 | **Firewall & Port** | Kebijakan firewall masuk/keluar: pembukaan port `80`/`443` (termasuk dukungan WebSocket upgrade), pemblokiran publik port `5432` & `8080`, dan akses keluar untuk `apt`/`composer`/`npm`/`freshclam` (atau keberadaan proxy HTTP sekolah). | **BLOCKED** |
| 9 | **Backup Storage / NAS** | Lokasi penyimpanan backup terpisah dari disk aplikasi dan destinasi *off-site* resmi (NAS SMB/NFS, server cadangan lain, atau S3/MinIO sekolah) beserta kuota kapasitasnya. | **BLOCKED** |
| 10 | **SMTP Sekolah** | Host SMTP, port, mode enkripsi (`STARTTLS`/`SMTPS`), alamat pengirim resmi, batas kirim harian, dan kebijakan SPF/DKIM. | **BLOCKED** |
| 11 | **Keamanan & Akses Data** | Kebijakan akses data konseling (konfirmasi non-akses admin IT ke isi pesan), kebijakan masking IP Audit Log, masa retensi log & data lulusan, serta persetujuan privasi tertulis sekolah. | **BLOCKED** |

---

## 7. Rencana Deployment Staging (Khusus Data Dummy)

> **Aturan Mutlak Staging**: Dilarang keras mengimpor data siswa, NIS, email, atau keluhan asli ke server staging. Gunakan **hanya data sintetis `DemoDataSeeder`** (`@sapa-jiwa.test`).

### Urutan Prosedur Staging (Berlaku untuk Jalur Docker maupun Native)

1. **Penyiapan Host & Direktori Terpisah**
   - Siapkan direktori backup di luar folder aplikasi dan di luar container:
     - Native: `sudo install -d -o sapa -g www-data -m 0750 /var/backups/sapa-jiwa`
     - Docker: `sudo install -d -o 33 -g 33 -m 0700 /var/backups/sapa-jiwa` *(UID/GID 33 = `www-data`)*
   - Pastikan firewall hanya membuka SSH (terbatas IP admin), HTTP `80`, dan HTTPS `443`; port `5432` (PostgreSQL) dan `8080` (Reverb) **diblokir dari jaringan eksternal**.
2. **Instalasi Dependency**
   - *Jalur Docker*: Instal Docker Engine + Docker Compose v2 plugin resmi; pastikan tidak ada secret di command history.
   - *Jalur Native*: Instal Nginx, PHP 8.4-FPM + ekstensi wajib (`pgsql`, `mbstring`, `xml`, `curl`, `zip`, `gd`, `intl`, `bcmath`, `opcache`), PostgreSQL + `postgresql-client` seversi, Composer 2, dan Node.js 24 (hanya untuk build frontend atau di server build terpisah).
3. **Konfigurasi Environment Staging**
   - Salin `deploy/docker/env.staging.example` → `.env.staging` (Docker) atau `deploy/env.production.example` → `.env` (Native), mode berkas `0640`.
   - Bangkitkan kunci unik staging: `APP_KEY` dan `SAPA_BACKUP_ENCRYPTION_KEY` (via `php artisan key:generate --show`), `REVERB_APP_ID`, `REVERB_APP_KEY` (URL-safe), `REVERB_APP_SECRET`, dan `DB_PASSWORD`.
   - Simpan salinan `SAPA_BACKUP_ENCRYPTION_KEY` staging di lokasi terpisah dari direktori backup. Pastikan `SAPA_BACKUP_ALLOW_WEB_RESTORE=false` dan `SAPA_BACKUP_REQUIRE_ENCRYPTION=true`.
4. **Database, Hak Minimum, Migration, & Data Dummy**
   - Buat database `sapa_jiwa_staging` serta role aplikasi non-superuser `sapa_jiwa_app` (`NOSUPERUSER NOCREATEDB NOCREATEROLE`) dengan hak baca/tulis pada skema aplikasi (role migrasi terpisah bila kebijakan sekolah mewajibkan).
   - Jalankan migrasi: `php artisan migrate --force --no-interaction` dan pastikan `php artisan migrate:status` menunjukkan `16/16 Ran`.
   - Isi **data sintetis saja** (dengan `SAPA_DEMO_ADMIN_PASSWORD` unik):
     `php artisan db:seed --class=DemoDataSeeder --force --no-interaction`.
5. **Build Frontend Produksi**
   - Pastikan `VITE_REVERB_HOST`, `VITE_REVERB_PORT`, dan `VITE_REVERB_SCHEME` kosong (same-origin) atau berisi domain staging resmi, dengan `VITE_REVERB_APP_KEY` cocok dengan `REVERB_APP_KEY`.
   - Jalankan build (`docker compose build` atau `npm ci && npm run build`) dan verifikasi `public/build/assets/*.js` **tidak mengandung `127.0.0.1` atau `localhost`**.
6. **Aktivasi Layanan Background (Reverb, Scheduler, Queue Opsional)**
   - *Jalur Docker*: `docker compose -f deploy/docker/docker-compose.staging.yml --env-file .env.staging up -d` (tambahkan `--profile queue` jika diperlukan).
   - *Jalur Native*: Pasang unit dari `deploy/systemd/` (`sapa-jiwa-reverb.service`, `sapa-jiwa-scheduler.service`, `sapa-jiwa-scheduler.timer`, opsional `sapa-jiwa-queue.service`), jalankan `systemctl daemon-reload && systemctl enable --now ...`, dan verifikasi `php artisan schedule:list` menampilkan `sapa:backup`, `sapa:ops:check`, dan `sapa:retention-notify`.
7. **Aktivasi Nginx & TLS**
   - Pasang sertifikat TLS valid, ganti placeholder `<DOMAIN_SEKOLAH>`, uji konfigurasi (`nginx -t`), muat ulang Nginx, dan pastikan `http://<DOMAIN_STAGING>` dialihkan `301` ke `https://<DOMAIN_STAGING>`.
8. **Verifikasi Storage & Backup Terenkripsi**
   - Pastikan direktori `storage/app/private/attachments` dapat ditulisi user aplikasi dan tidak dapat diakses via URL langsung (`/storage/...` mengembalikan 404).
   - Jalankan backup uji pertama: `php artisan sapa:backup`, pastikan berkas `.dump.enc`, `.zip.enc`, dan `.sha256` tercipta di `/var/backups/sapa-jiwa` (di luar folder aplikasi/container) serta `php artisan sapa:ops:check` sukses.
9. **Verifikasi Health Check**
   - Cek endpoint health check `GET https://<DOMAIN_STAGING>/up` → HTTP `200 OK`.
   - Cek header keamanan (`curl -I https://<DOMAIN_STAGING>/login`): pastikan hadir `Strict-Transport-Security`, `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Content-Security-Policy`, dan cookie sesi memiliki flag `Secure; HttpOnly; SameSite=Lax`.
   - Cek status container (`docker compose ps` semua `healthy`) atau systemd (`systemctl is-active nginx php8.4-fpm postgresql sapa-jiwa-reverb sapa-jiwa-scheduler.timer`).
   - Cek blokir internal: `curl -I https://<DOMAIN_STAGING>/apps` → harus `403 Forbidden`, dan scan port eksternal memastikan `5432` & `8080` tertutup.

---

## 8. Checklist Pengujian Staging (11 Area Wajib — Data Dummy)

| No | Area Uji | Skenario Pengujian Konkret pada Server Staging | Kriteria Lulus | Status |
|---|---|---|---|---|
| 1 | **Login Seluruh Role** | Uji login & logout untuk akun dummy Siswa, Guru BK (`bk.satu@sapa-jiwa.test`), dan Pengelola Sistem (`admin@sapa-jiwa.test`); uji salah password (rate limit + audit); uji timeout sesi. | Seluruh role masuk ke dashboard masing-masing, cookie `Secure`/`HttpOnly` aktif, percobaan gagal ter-throttle & tercatat. | **BLOCKED** *(menunggu server staging)* |
| 2 | **Pesan Siswa – Guru BK** | Siswa mengirim keluhan/pesan baru, Guru BK menerima & membalas; uji mode *real-time* (WSS `/app` tersambung tanpa error konsol) dan uji fallback saat Reverb dimatikan sementara. | Pesan tampil real-time saat Reverb hidup; saat Reverb mati pesan tetap tersimpan lewat HTTP dengan indikator mode tanpa real-time. | **BLOCKED** |
| 3 | **Notifikasi & Alert Operasional** | Uji notifikasi lonceng Siswa/Guru BK; uji laporan kendala manual (`IssueReport`); uji `php artisan sapa:ops:check` & simulasi kegagalan backup agar `SystemAlert` masuk realtime ke Pengelola Sistem dan terdeduplikasi. | Alert tersimpan di DB, tampil di Pusat Notifikasi Kendala, diterima realtime via `private-admin.alerts`, dan status penyelesaian tercatat di Audit Log. | **BLOCKED** |
| 4 | **Upload & Download Attachment** | Unggah berkas valid (PDF/JPG/DOCX ≤ batas dinamis), tolak ekstensi/MIME palsu (mis. PHP diganti `.jpg`) & ukuran melebihi batas; unduh sebagai Siswa pemilik dan Guru BK tertugas. | Berkas valid tersimpan di `storage/app/private/attachments`, berkas palsu ditolak, unduhan sah berhasil, URL `/storage/...` mengembalikan `404`. | **BLOCKED** |
| 5 | **Audit Log** | Periksa halaman `/admin/audit` dan panel detail slide-over setelah login sukses/gagal, perubahan akun, backup, dan ubah pengaturan; verifikasi IP klien nyata (bukan IP proxy salah) dan User-Agent tercatat; uji query `UPDATE`/`DELETE` langsung pada `audit_logs` ditolak trigger PostgreSQL. | IP, User-Agent, aksi, target, dan diff tercatat akurat tanpa rahasia; trigger *append-only* aktif. | **BLOCKED** |
| 6 | **Backup Terenkripsi** | Jalankan backup dari CLI (`sapa:backup`) dan dari Web UI (`/admin/backup`); periksa berkas `.dump.enc`, `.zip.enc`, dan `.sha256` di `/var/backups/sapa-jiwa` serta sinkronisasi off-site (bila sudah tersedia). | Arsip terenkripsi AES-256-GCM tercipta di luar folder aplikasi/container, tidak ada plaintext `.dump` tertinggal, riwayat `backup_runs` & Audit Log tercatat. | **BLOCKED** |
| 7 | **Verifikasi Integritas Backup** | Jalankan tombol **Verifikasi Integritas** di Web UI terhadap berkas valid; uji pula salinan berkas yang sengaja dimodifikasi 1 byte pada folder uji terpisah. | Berkas valid lulus verifikasi SHA-256 & tag autentikasi GCM; berkas rusak gagal terdeteksi dan memicu `SystemAlert` integritas. | **BLOCKED** |
| 8 | **Restore Drill pada Database Terisolasi** | Buat database sementara terpisah (`sapa_jiwa_restore_drill`), dekripsi & pulihkan arsip `.dump.enc` menggunakan `sapa:restore` (diarahkan ke DB drill terisolasi, **bukan** menimpa DB utama), lalu verifikasi jumlah baris tabel utama, trigger `audit_logs`, dan uji baca data; uji juga bahwa Web UI restore tetap diblokir (`SAPA_BACKUP_ALLOW_WEB_RESTORE=false`). | Restore penuh sukses pada DB terisolasi dengan data & trigger utuh, waktu pemulihan (RTO) tercatat, dan Web UI restore tetap terblokir default. | **BLOCKED** |
| 9 | **Pengaturan Sistem Dinamis** | Ubah batas unggah/jadwal backup di `/admin/settings` dan pastikan langsung memengaruhi validasi unggahan & `schedule:list`; uji kirim payload field server terlarang (`app_key`, `db_password`, `trusted_proxies`). | Pengaturan whitelist tersimpan + diff tercatat di Audit Log; payload kunci server/secret ditolak validasi (`prohibited`). | **BLOCKED** |
| 10 | **Akses Tidak Sah Lintas Role** | Uji `system_admin` mengakses `GET /lampiran/{id}`, `/pesan/*`, halaman keluhan/chat konseling, dan otorisasi channel `private-conversation.{id}`; uji Siswa A mengakses pesan/lampiran Siswa B; uji Siswa/Guru BK mengakses `/admin/backup/*` & `/admin/settings`. | Seluruh upaya akses tidak sah mengembalikan `403 Forbidden` (atau ditolak pada broadcast auth) tanpa membocorkan konten konseling. | **BLOCKED** |
| 11 | **Mobile Responsiveness** | Buka halaman login, dashboard, chat konseling, daftar keluhan, dan panel admin pada viewport ponsel (`360px`–`430px`) serta perangkat HP nyata (Android/iOS) di jaringan sekolah. | Tidak ada overflow horizontal, tombol aksi & formulir mudah ditekan, modal/slide-over dapat ditutup, dan chat tetap nyaman dipakai. | **BLOCKED** |

---

## 9. Risiko yang Masih Tersisa

| ID Risiko | Ringkasan Risiko | Status Saat Ini | Dampak & Rencana Penutupan |
|---|---|---|---|
| **RISK-01** | HTTPS/TLS nyata & pengalihan 80→443 | **BLOCKED** *(template `PASS`)* | Ditutup saat domain & sertifikat TLS sekolah terpasang di staging/produksi. |
| **RISK-02** | CVE dependensi PHP (Symfony) | **PASS** | Tetap bersih (`0 advisory`); wajib jalankan `composer audit` ulang setiap sebelum rilis. |
| **RISK-03** | UAT lapangan & persetujuan privasi tertulis sekolah | **BLOCKED** | Dijalankan pada tahap UAT setelah staging lulus pengujian teknis. |
| **RISK-04** | Privasi konseling (isolasi `system_admin`) | **PASS** | Tetap terjaga & wajib diverifikasi ulang pada Checklist Staging #10. |
| **RISK-05** | Enkripsi backup, off-site nyata, kunci terpisah, & *restore drill* | **PARTIAL** *(kode)* / **BLOCKED** *(infrastruktur & drill)* | Wajib lulus *restore drill* nyata (Checklist #8) + konfirmasi off-site sebelum produksi. |
| **RISK-06** | Pemindaian malware ClamAV pada lampiran | **FAIL** *(kode belum terintegrasi)* / **BLOCKED** *(daemon server)* | Siapkan kontrak & service ClamAV pada kode, lalu aktifkan daemon `clamd` bila RAM server mencukupi. |
| **RISK-07** | Nilai final `TRUSTED_PROXIES` & `REVERB_ALLOWED_ORIGINS` | **PASS** *(kode)* / **BLOCKED** *(nilai produksi)* | Diisi sesuai jawaban kuesioner IT sekolah dan diuji pada Checklist #2 & #5. |
| **RISK-08** | 137 perubahan Git belum di-commit/tag, berkas liar root, & bundel Vite lokal `127.0.0.1` | **FAIL** | Wajib diselesaikan sebelum deployment staging (commit terstruktur, tag baseline, pembersihan berkas liar, build Vite bersih). |
| **RISK-09** | Audit Log IP, User-Agent, login gagal, backup/restore | **PASS** | Terverifikasi penuh di lokal; verifikasi IP klien aktual di balik Nginx pada Checklist #5. |
| **RISK-10** | CSP masih memakai `'unsafe-inline'` & `'unsafe-eval'` | **PARTIAL** | Ditutup bertahap melalui CSP-1 (hapus `unsafe-inline` script) dan CSP-2 (migrasi `@alpinejs/csp` + self-host font). |
| **OPS-01** | Notifikasi darurat *out-of-band* (ketika DB/aplikasi down) | **BLOCKED** | Menunggu kredensial SMTP resmi sekolah & skrip pemantauan eksternal sederhana (health check `/up`). |
| **OPS-02** | Ketergantungan font eksternal (Bunny Fonts saat build, Google Fonts saat runtime) | **PARTIAL** | Risiko gagal build di server tanpa internet dan gangguan tampilan pada intranet tertutup; diatasi dengan self-hosting font di bundel Vite. |

---

## 10. Tugas AI Agent (Dapat Dikerjakan Berikutnya atas Persetujuan)

Pekerjaan teknis berikut aman dijalankan oleh AI agent pada repositori lokal **tanpa menunggu server sekolah** apabila Anda memberikan instruksi lanjutan:

1. **CSP Tahap 1 (Non-Breaking)**: Pindahkan 3 skrip `<dialog>` (`public/bantuan`, `public/feelings`, `public/messages`) dan 1 `onsubmit=` (`guru-bk/dashboard`) ke `resources/js/app.js`, pindahkan 4 skrip anti-flicker tema ke berkas statis/nonce, hapus `'unsafe-inline'` dari `script-src` di `SecurityHeaders.php`, dan tambahkan automated test verifikasi CSP.
2. **Integrasi Kode ClamAV (`RISK-06`)**: Implementasikan `MalwareScanner` contract + `ClamAvSocketScanner` (`zINSTREAM`) + konfigurasi `SAPA_CLAMAV_*` + fail-closed toggle pada `AttachmentService` beserta automated test menggunakan mock stream & signature uji EICAR.
3. **Self-Hosting Font & Pembersihan `vite.config.js` (`OPS-02`)**: Hapus `bunny('Instrument Sans')` yang tidak terpakai dan bundel font `Plus Jakarta Sans`, `Space Grotesk`, serta `Nunito` secara lokal agar build dan runtime bekerja penuh di intranet sekolah tanpa akses CDN eksternal.
4. **Higiene `.dockerignore` & Verifikasi Template**: Tambahkan pengecualian `logo sekolah.png` dan berkas demo Render pada `.dockerignore` (serta verifikasi `docker compose config` jika Docker CLI tersedia).
5. **Penyusunan Skrip *Smoke Test* Otomatis Staging**: Siapkan skrip pemeriksaan pasca-deploy non-destruktif (`/up`, header keamanan, blokir `/apps`, verifikasi `public/build` bebas `localhost`).

---

## 11. Tugas Manual Pengelola Proyek & IT Sekolah

1. **Mengumpulkan Jawaban Kuesioner IT Sekolah (Bagian 6)**: Memastikan OS, CPU/RAM/disk, kebijakan Docker vs Native, domain/subdomain, sertifikat TLS, topologi proxy, firewall, SMTP, dan lokasi backup/off-site.
2. **Meninjau Diff Git, Membersihkan Berkas Liar, Commit, & Tagging Baseline**:
   - Memeriksa 137 perubahan lokal, memindahkan/menghapus berkas liar non-kode (`logo sekolah.png`, `SAPA-JIWA/`) secara terkendali, melakukan commit bertahap sesuai kelompok fitur/fase, memastikan tidak ada `.env`/rahasia/backup yang ikut ter-commit, dan menandai baseline (`v0.9.0-staging-rc1`).
3. **Menyiapkan Server Staging & Brankas Rahasia**:
   - Provisioning VM/server staging terpisah dari server produksi, menerbitkan sertifikat TLS, membuat akun DB non-superuser, membangkitkan rahasia unik staging (`APP_KEY`, `SAPA_BACKUP_ENCRYPTION_KEY`, `DB_PASSWORD`, `REVERB_APP_SECRET`), dan menyimpan salinan kunci enkripsi backup di luar server.
4. **Menjalankan Pengujian Staging & *Restore Drill* Nyata**:
   - Mengeksekusi seluruh 11 butir Checklist Pengujian Staging (Bagian 8) menggunakan data dummy (`DemoDataSeeder`), termasuk uji *restore* nyata ke database terisolasi dan dokumentasi waktu pemulihan (RTO).
5. **Koordinasi UAT Lapangan & Persetujuan Privasi (`RISK-03`)**:
   - Melaksanakan UAT menggunakan perangkat asli siswa/Guru BK/Pengelola (panduan `docs/uat/`) serta memperoleh persetujuan privasi tertulis dari pihak sekolah sebelum melangkah ke produksi.

---

## 12. Kriteria Kelulusan (Go / No-Go Gate)

### A. Kriteria Kelulusan Sebelum Memulai Deployment Staging

Deployment staging **BELUM BOLEH dimulai (`NO-GO`)** sebelum seluruh butir wajib berikut berstatus **`PASS`**:

| No | Kriteria Gate Pra-Staging | Status Saat Ini |
|---|---|---|
| 1 | Jawaban tertulis IT sekolah untuk seluruh 11 butir kebutuhan infrastruktur (Bagian 6), termasuk keputusan **Docker vs Native Linux**. | **BLOCKED** |
| 2 | Seluruh perubahan Fase 1–3 sudah ditinjau, berkas liar dibersihkan, di-commit bersih tanpa secret/`.env`/backup, dan diberi tag baseline (mis. `v0.9.0-staging-rc1`). | **FAIL** |
| 3 | Seluruh automated test (`270/270`), `php -l`, dan `composer audit` (`0 advisory`) lulus pada commit baseline yang di-tag. | **PASS** *(lokal, perlu diulang pasca-commit)* |
| 4 | Bundel frontend staging dibangun ulang dengan konfigurasi domain/same-origin dan terverifikasi **bebas `127.0.0.1` / `localhost`**. | **FAIL** *(bundel lokal)* |
| 5 | Kredensial & kunci staging unik tersedia terpisah dari lokal/produksi, dengan `APP_DEBUG=false`, `SAPA_BACKUP_REQUIRE_ENCRYPTION=true`, `SAPA_BACKUP_ALLOW_WEB_RESTORE=false`, dan **hanya menggunakan data dummy**. | **BLOCKED** |

### B. Kriteria Tambahan Sebelum Staging Boleh Naik ke Produksi

- Seluruh **11 area Checklist Pengujian Staging** (Bagian 8) berstatus **`PASS`**, termasuk **uji *restore drill* nyata** pada database terisolasi dan verifikasi akses tidak sah lintas role.
- Penyimpanan **off-site backup nyata** aktif dan teruji salin + verifikasi integritasnya, serta salinan `SAPA_BACKUP_ENCRYPTION_KEY` produksi tersimpan aman di luar server aplikasi.
- **ClamAV (`RISK-06`)** terintegrasi dan aktif (atau terdapat persetujuan risiko tertulis dari pimpinan sekolah bila ditunda sementara).
- **SMTP resmi sekolah** teruji mengirim email verifikasi/reset password, **HTTPS/TLS** valid aktif, dan **UAT lapangan + persetujuan privasi tertulis (`RISK-03`)** telah ditandatangani.
