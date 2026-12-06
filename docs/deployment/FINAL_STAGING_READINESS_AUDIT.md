# Audit Final Kesiapan Staging (Final Staging Readiness Audit): SAPA JIWA

- **Tanggal Audit**: 27 November 2026
- **Sifat Audit**: **READ-ONLY** *(tidak ada perubahan kode aplikasi, tidak ada eksekusi migrasi database, tidak ada perubahan `.env`/konfigurasi, tidak ada penghapusan/pemindahan berkas, tidak ada operasi Git yang mengubah status repositori, tidak ada deployment, dan tidak ada penggunaan data siswa asli).*
- **Ruang Lingkup**: Evaluasi menyeluruh atas seluruh proyek SAPA JIWA pasca-implementasi Fase 1 hingga Fase 6 (Security Hardening, Operational Hardening, Staging Readiness Templates, CSP Stage 1, CSP Stage 2, dan ClamAV Integration).
- **Lingkungan Verifikasi Aktual**: Mesin lokal Windows, PHP `8.4.24`, Laravel `13.42.0`, Composer `2.11.2`, Vite `v8.3.8`, PostgreSQL lokal (database uji terisolasi `sapa_jiwa_test` untuk PHPUnit; pembacaan status read-only pada `sapa_jiwa`).
- **Keputusan Akhir**: **READY WITH CONDITIONS** *(Tahap 2 di level kode aplikasi telah **SELESAI / PASS**, namun eksekusi deployment Tahap 4 Staging **belum boleh dijalankan hari ini** sebelum prasyarat BLOCKER repositori Git dan seluruh prasyarat `BLOCKED BY SCHOOL INFRASTRUCTURE` dipenuhi).*

> **Legenda Klasifikasi**:
> - **BLOCKER**: Masalah atau prasyarat wajib yang harus diselesaikan sebelum deployment staging dapat dimulai dengan aman.
> - **WARNING**: Kondisi yang perlu diperhatikan/dirapikan, tetapi tidak mutlak menghalangi dimulainya staging.
> - **READY / PASS**: Telah diverifikasi secara aktual dan memenuhi persyaratan kesiapan.
> - **BLOCKED BY SCHOOL INFRASTRUCTURE**: Belum dapat diverifikasi atau diaktifkan karena menunggu informasi, keputusan, atau penyediaan infrastruktur dari pihak sekolah (bukan kesalahan kode aplikasi).

---

## 1. Executive Summary

Secara fungsional, keamanan, dan kesiapan operasional di level kode sumber, aplikasi **SAPA JIWA telah menyelesaikan seluruh pekerjaan Tahap 2 (Fase 1 sampai Fase 6)** dengan hasil verifikasi aktual yang sangat solid:

- **296 / 296 automated test lulus** (`2.588 assertions`, `0 failed`) pada database uji terisolasi `sapa_jiwa_test`.
- **0 error sintaks** pada **204 / 204 berkas PHP** dan **14 / 14 berkas JavaScript**.
- **0 advisory CVE** pada `composer audit --locked` dan **0 kerentanan** pada `npm audit --omit=dev`.
- **CSP ketat Tahap 2 terverifikasi penuh** (`script-src 'self'`, `style-src 'self'`, `font-src 'self' data:`) dengan **0** `{!! !!}`, **0** inline `<script>`, **0** `<style>`, **0** `on*=`, **0** `style=`, dan **0** CDN font eksternal pada seluruh **85 template Blade**, serta **12 berkas font `.woff2` self-hosted**.
- **Privasi konseling `system_admin` tertutup di 3 lapis** (Policy, middleware rute `role:student,counselor`, dan channel broadcast WebSocket).
- **Integrasi ClamAV fail-closed** (`MalwareScanner`, `ClamAvSocketScanner` protokol `zINSTREAM`/`INSTREAM`, `DisabledMalwareScanner`, staging & karantina privat, anti path traversal) serta **enkripsi backup AES-256-GCM + SHA-256 + Audit Log IP/User-Agent append-only** telah terverifikasi di kode dan pengujian otomatis.

Namun, proyek **belum dapat langsung di-deploy ke staging hari ini tanpa pemenuhan prasyarat wajib**, karena dua kategori BLOCKER nyata:
1. **BLOCKER Repositori & Rilis (Internal Tim)**: Terdapat **187 entri perubahan belum di-commit** (`122 modified`, `65 untracked`) di atas commit `d2ef50e`, **0 Git tag**, serta 2 artefak liar (`SAPA-JIWA` masih terlacak di index Git dan `logo sekolah.png` di root). Selain itu, bundel lokal `public/build/assets/app-DAw28WHX.js` masih memuat `127.0.0.1` dari `.env` lokal sehingga wajib di-build ulang bersih di lingkungan staging.
2. **BLOCKER Infrastruktur Sekolah (`BLOCKED BY SCHOOL INFRASTRUCTURE`)**: Seluruh 10 prasyarat server dan tata kelola sekolah (OS, CPU/RAM/disk, kebijakan Docker vs Native, domain/subdomain staging, DNS & sertifikat TLS, firewall/topologi proxy, akses SSH, penyimpanan backup terpisah/off-site, SMTP, serta kebijakan privasi/data sekolah) belum tersedia dan belum terkonfirmasi secara tertulis.

---

## 2. Kesimpulan Kesiapan Proyek

| Dimensi Evaluasi | Status | Ringkasan Bukti Aktual (27 November 2026) |
|---|---|---|
| **Kode Aplikasi & Fitur Inti (Siswa, Guru BK, Pengelola)** | **READY / PASS** | 296/296 test lulus, 110 rute aktif, 0 error sintaks PHP/JS. |
| **Keamanan Aplikasi (Privasi, CSP Tahap 2, Auth, Rate Limit, Audit)** | **READY / PASS** *(kode)* | Isolasi `system_admin`, CSP tanpa `unsafe-inline`/`unsafe-eval`, `TRUSTED_PROXIES` aman, Reverb tanpa wildcard, trigger append-only PostgreSQL teruji. |
| **Integrasi Kode ClamAV (Fail-Closed)** | **READY / PASS** *(kode)* / **BLOCKED BY SCHOOL INFRASTRUCTURE** *(daemon)* | Kode `ClamAvSocketScanner` & fail-closed teruji penuh; daemon `clamd` & `freshclam` belum terpasang/aktif di server sekolah. |
| **Backup Terenkripsi & Restore Guard** | **READY / PASS** *(kode)* / **BLOCKED BY SCHOOL INFRASTRUCTURE** *(off-site & drill)* | AES-256-GCM + SHA-256 + `Cache::lock` + Web UI & guard CLI lulus test; lokasi backup host, off-site nyata, dan restore drill terisolasi belum dieksekusi di server sekolah. |
| **Build & Dependency (Composer, NPM, Vite)** | **READY / PASS** *(clean build terverifikasi)* / **WARNING** *(bundel lokal)* | `composer audit` = 0 CVE, `npm audit --omit=dev` = 0 CVE; clean build Vite di direktori terisolasi lulus (`606 ms`, bebas `127.0.0.1`/`localhost`); bundel lokal `public/build/` masih memuat `127.0.0.1`. |
| **Kebersihan Repository & Manajemen Rilis Git** | **BLOCKER** *(internal tim)* | 187 entri uncommitted (`122 M`, `65 ??`), 0 tag, `SAPA-JIWA` terlacak, `logo sekolah.png` liar di root. |
| **Infrastruktur & Tata Kelola Sekolah** | **BLOCKER** (`BLOCKED BY SCHOOL INFRASTRUCTURE`) | 10/10 parameter infrastruktur server, jaringan, TLS, SMTP, off-site, dan persetujuan kebijakan sekolah belum dikonfirmasi. |

---

## 3. Status Tahap 2: Penyelesaian Aplikasi

**Kesimpulan Tahap 2: SELESAI (`READY / PASS` di level kode aplikasi).**

Seluruh 6 fase penyelesaian dan penguatan aplikasi telah tuntas tanpa regresi:

| Fase | Lingkup | Status Kode Aktual | Bukti Verifikasi Aktual |
|---|---|---|---|
| **Fase 1** | Security Hardening (`RISK-02`, `RISK-04`, `RISK-07`, `RISK-10`, Nginx TLS template) | **READY / PASS** | `PhaseOneSecurityHardeningTest` lulus; `composer audit` 0 CVE; 0 rute `storage.local`; `system_admin` ditolak pada seluruh policy, rute, & channel konseling. |
| **Fase 2** | Operational Hardening (Audit IP/UA, enkripsi backup AES-256-GCM, Web UI backup/restore terkontrol, `sapa:ops:check`, pengaturan dinamis whitelist) | **READY / PASS** | `PhaseTwoOperationalHardeningTest` & `SystemAlertTest` lulus; 10 kunci whitelist + proteksi `prohibited` pada kunci sensitif teruji. |
| **Fase 3** | Audit Kesiapan & Template Multi-Container Staging (`deploy/docker/*`) | **READY / PASS** *(template)* | Template Docker non-root (`app`, `nginx`, `db`, `reverb`, `scheduler`, profil `queue` & `clamav`) dan template Native Linux (`deploy/nginx/`, `deploy/systemd/`) tersedia. |
| **Fase 4** | CSP Stage 1 (Penghapusan `'unsafe-inline'` pada `script-src`) | **READY / PASS** | `CspStageOneTest` lulus; 0 `<script>` inline & 0 atribut `on*=` pada 85 Blade. |
| **Fase 5** | CSP Stage 2 (`@alpinejs/csp`, penghapusan `'unsafe-eval'` & `style-src 'unsafe-inline'`, self-hosting 3 font variabel Fontsource OFL-1.1) | **READY / PASS** *(statis & HTTP)* / **WARNING** *(uji browser nyata saat staging)* | `CspStageTwoTest` lulus; 0 `new Function`, 0 `eval(`, 0 `<style>`, 0 `style=`, 0 CDN font eksternal, 12 berkas `.woff2` terbundel. |
| **Fase 6** | Integrasi ClamAV Fail-Closed (`MalwareScanner`, `ClamAvSocketScanner`, staging & karantina privat, anti path traversal, `sapa:clamav:health`) | **READY / PASS** *(kode)* | `ClamAvSocketScannerTest` (7 unit test) & `ClamAvAttachmentIntegrationTest` (10 feature test) lulus 100%; migrasi backward-compatible tersedia. |

**Tidak diperlukan fase penambahan fitur baru lagi pada Tahap 2.** Pekerjaan lanjutan murni berupa higiene repositori/rilis (sebelum staging), koordinasi infrastruktur dengan IT sekolah, dan verifikasi lapangan saat staging.

---

## 4. Status Kesiapan Tahap 4: Deployment Staging

**Status Kesiapan Tahap 4: `READY WITH CONDITIONS` (NO-GO untuk eksekusi hari ini sampai prasyarat BLOCKER dipenuhi).**

- **Dari sisi kode aplikasi**: Aplikasi siap di-deploy ke lingkungan staging **khusus data dummy (`DemoDataSeeder`)** dengan arsitektur Docker Compose (`deploy/docker/`) maupun Native Linux (`deploy/nginx/` + `deploy/systemd/`).
- **Dari sisi gerbang masuk staging (Entry Gate)**: Deployment staging **belum boleh dimulai** sebelum:
  1. Repositori Git dirapikan, berkas liar ditangani, seluruh perubahan Fase 1-6 di-commit terstruktur, dan dibuat tag baseline kandidat staging (mis. `v0.9.0-staging-rc1`).
  2. Pihak IT sekolah menyediakan server staging terisolasi serta jawaban tertulis atas 10 butir kebutuhan infrastruktur (Bagian 11).

---

## 5. Hasil Audit Repository dan Git

Pemeriksaan dilakukan secara read-only menggunakan `git status --porcelain=v1`, `git branch -vv`, `git log -n 5`, `git tag -l`, `git ls-files`, serta inspeksi `.gitignore`, `.dockerignore`, `storage/`, dan `docs/deployment/`.

### A. Status Working Tree & Branch Aktual
- **Branch**: `main` pada commit terakhir `d2ef50e` (`chore(deploy): konfigurasi deployment`).
- **Git Tag**: **0 tag** (belum ada penandaan rilis/baseline).
- **Perubahan Belum Di-Commit**: **187 entri** pada `git status --porcelain=v1`:
  - **122 berkas dimodifikasi** (`71` di `resources/`, `30` di `app/`, `4` di `routes/`, `4` di `docs/`, `3` di `config/`, `2` di `deploy/`, serta `1` masing-masing di `bootstrap/`, `tests/`, `composer.lock`, `package.json`, `package-lock.json`, `vite.config.js`, `phpunit.xml`, `.env.example`).
  - **65 berkas/direktori baru (untracked)** mencakup fitur Fase 1-6, Dashboard Pengelola Sistem, System Alerts, migrasi baru (`2026_11_26_000001` s.d. `2026_11_27_000001`), `deploy/docker/`, test suite baru, laporan `docs/deployment/PHASE_*.md`, serta berkas liar `logo sekolah.png`.
  - **0 berkas terhapus**.

### B. Pemeriksaan Secret, Data Sensitif, & Berkas Liar
- **Proteksi Secret di Git (`READY / PASS`)**:
  - `.gitignore` mengecualikan `.env`, `.env.*` (kecuali `.env.example`), `/public/build`, `/public/hot`, `/vendor`, `/node_modules`, dan `/storage/*.key`.
  - `storage/app/.gitignore`, `storage/app/private/.gitignore`, dan `storage/logs/.gitignore` mengecualikan seluruh isi runtime (`*`, kecuali `!.gitignore`).
  - `git ls-files` mengonfirmasi **tidak ada** `.env`, `.env.db.local`, `laravel.log`, `backup.log`, `.dump`, `.zip`, maupun berkas lampiran privat yang terlacak oleh Git.
- **Berkas Lokal di Disk (Tidak Terlacak Git, Jangan Ikut Disalin Manual)**:
  - `.env` (`1.423 B`), `.env.db.local` (`306 B`)
  - `storage/logs/laravel.log` (`2,64 MB`), `storage/logs/backup.log` (`268 B`)
  - `storage/app/backups/`: 4 berkas backup uji tak terenkripsi dari 11 Nov 2026 (`2` berkas `.dump` @ 106 KB + `2` berkas `.zip` @ 605 B)
  - `storage/app/private/attachments/`: 3 berkas uji/demo lokal (`16 B`, `26 B`, `42 B`)
- **Artefak Liar / Tidak Disengaja (`BLOCKER` kebersihan rilis)**:
  - `logo sekolah.png` (`58.687 B`, untracked di root): duplikat dari `public/assets/brand/logo/logo-sekolah.png` dan **belum dikecualikan di `.dockerignore`** (berpotensi ikut tersalin ke image Docker jika tidak dibersihkan atau ditambahkan ke `.dockerignore`).
  - `SAPA-JIWA/` (folder bersarang berisi `.git` dan `README.md`): **masih terlacak di index Git** (meski sudah dikecualikan di `.dockerignore`).
  - Root `Dockerfile`, `render.yaml`, dan `deploy/render/` merupakan artefak demo Render (tidak boleh dipakai untuk server sekolah; gunakan `deploy/docker/` atau Native Linux).

### C. Konsistensi Dokumentasi Deployment (`WARNING`)
- Dokumen `PRODUCTION_READINESS_AUDIT.md` dan `PHASE_1` s.d. `PHASE_6` tersusun kronologis dan konsisten satu sama lain.
- Namun, indeks [docs/deployment/README.md](file:///D:/Punya%20Thopan/Bantu%20bantu/SAPA_JIWA_/docs/deployment/README.md) masih mencantumkan ringkasan historis Tahap 7 (`214` test, `98` route, `13` migrasi) dan belum mencantumkan daftar dokumen `PRODUCTION_READINESS_AUDIT.md`, `PHASE_1`–`PHASE_6`, maupun `FINAL_STAGING_READINESS_AUDIT.md`.

---

## 6. Hasil Audit Build dan Dependency

### A. Composer & PHP Dependencies (`READY / PASS`)
- `composer.json` menargetkan `php ^8.3` (diverifikasi lokal PHP `8.4.24`), `laravel/framework ^13.17` (`v13.42.0`), `laravel/reverb ^1.13`, `phpoffice/phpspreadsheet ^5.11`.
- `composer validate --strict`: `./composer.json is valid`.
- `composer audit --no-interaction --locked`: **`No security vulnerability advisories found.`** (`0 CVE`, paket Symfony berada pada versi tambalan aman `>= v8.1.12`).

### B. Node/NPM & Frontend Dependencies (`READY / PASS`)
- `package.json` menggunakan `@alpinejs/csp ^3.17.5` (tanpa `alpinejs` non-CSP), 3 paket font variabel Fontsource (`@fontsource-variable/plus-jakarta-sans`, `space-grotesk`, `nunito`, lisensi SIL OFL-1.1), `laravel-echo ^2.6.3`, `pusher-js ^8.6.0`, `tailwindcss ^4.0.0`, `vite ^8.0.0`.
- `npm audit --omit=dev`: **`found 0 vulnerabilities`**.
- `vite.config.js` bersih dari referensi CDN eksternal (Bunny Fonts sudah dihapus).

### C. Verifikasi Production Build Vite (`READY / PASS` pada clean build / `WARNING` pada bundel lokal)
1. **Inspeksi Bundel Lokal Aktual (`public/build/assets/app-DAw28WHX.js`, tidak dimodifikasi)**:
   - `new Function`: `False` | `eval(`: `False` | Secret key names: `False` | Google/Bunny Fonts di CSS: `False` | Font `.woff2`: `12` berkas.
   - **TEMUAN (`WARNING` / wajib rebuild di staging)**: `127.0.0.1=True` (`wsHost: "127.0.0.1"` tertanam karena di-build dengan `.env` pengembangan lokal). **Dilarang menyalin folder `public/build/` lokal ke server staging.**
2. **Uji Clean Production Build Vite (terisolasi di direktori scratch tanpa menimpa `public/build/`)**:
   - Dijalankan dengan variabel produksi/staging (`VITE_REVERB_HOST=staging.sekolah.example`, `VITE_REVERB_PORT=443`, `VITE_REVERB_SCHEME=https`, `VITE_REVERB_APP_KEY=staging-public-key-placeholder`).
   - Hasil aktual: **`✓ built in 606ms`** (`18 modules`, CSS `220,06 kB`, JS `195,54 kB`, `12` berkas `.woff2`).
   - Verifikasi artefak hasil build bersih: `127.0.0.1=False`, `localhost=False`, `stagingHost=True`, `newFunction=False`, `eval=False`, `externalFontCdn=False`.
   - Baik `deploy/docker/Dockerfile` (baris 110) maupun `deploy/docker/entrypoint.sh` (baris 48) juga memiliki guard otomatis yang menggagalkan build/startup bila `127.0.0.1` atau `localhost` ditemukan pada bundel produksi.

### D. Konfigurasi Produksi Laravel
- **Default Kode & Template (`READY / PASS`)**:
  - `config/app.php`: default `env='production'`, `debug=false`, `cipher='AES-256-CBC'`, `timezone='UTC'`.
  - `deploy/env.production.example` & `deploy/docker/env.staging.example`: menyetel `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=warning` (`daily` pada Native, `stderr` pada Docker), `SESSION_DRIVER=database`, `SESSION_LIFETIME=30`, `SESSION_ENCRYPT=true`, `SESSION_SECURE_COOKIE=true`, `SESSION_SAME_SITE=lax`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`, `FILESYSTEM_DISK=local`, `TRUSTED_PROXIES=` (kosong), `REVERB_ALLOWED_ORIGINS=<DOMAIN>` (tanpa `*`), `SAPA_BACKUP_REQUIRE_ENCRYPTION=true`, `SAPA_BACKUP_ALLOW_WEB_RESTORE=false`, dan `CLAMAV_ENABLED=false` (menunggu daemon).
  - `config/session.php` memakai `serialization => 'json'` dan `http_only => true`; `config/cache.php` menyetel `serializable_classes => false`.
- **Konfigurasi Mesin Lokal Saat Ini (Catatan Normal Pengembangan)**:
  - `php artisan about` menunjukkan `.env` lokal memakai `APP_ENV=local`, `APP_DEBUG=ENABLED`, `MAIL_MAILER=log`, `APP_URL=localhost:8000` (tidak pernah disalin ke server staging).

---

## 7. Hasil Audit Keamanan

| Area Keamanan | Status | Bukti Pemeriksaan Aktual |
|---|---|---|
| **Isolasi Privasi `system_admin`** | **READY / PASS** | `ConversationPolicy`, `MessagePolicy`, `AttachmentPolicy`, dan `ComplaintPolicy` secara eksplisit mengembalikan `false` untuk `isSystemAdmin()`. Rute `/pesan/*` dan `/lampiran/*` dibatasi `role:student,counselor`. Channel WebSocket `conversation.{conversation}` dan `online.{conversation}` di `routes/channels.php` menolak `! $user->is_active \|\| $user->isSystemAdmin()`, sedangkan `admin.alerts` khusus `system_admin` aktif. Terverifikasi oleh `PhaseOneSecurityHardeningTest`. |
| **Rate Limiting & Trusted Proxy** | **READY / PASS** *(kode)* / **BLOCKED BY SCHOOL INFRASTRUCTURE** *(nilai proxy final)* | 6 *named rate limiter* berbasis `user_id` terdaftar di `AppServiceProvider` + `LoginThrottle` progresif (5 gagal -> 15/30/60 menit) + `throttle:6,1` pada `POST /password/change`. `bootstrap/app.php` menyetel default `TRUSTED_PROXIES=''` (anti spoofing `X-Forwarded-For`); nilai final menunggu topologi jaringan sekolah. |
| **Reverb Allowed Origins & Rate Limit** | **READY / PASS** *(kode)* / **BLOCKED BY SCHOOL INFRASTRUCTURE** *(domain final)* | `config/reverb.php` menolak wildcard `*`, mem-parse hostname eksplisit dari `REVERB_ALLOWED_ORIGINS`, dan mengaktifkan `rate_limiting.enabled=true` (60/60s). |
| **Private Storage & Akses Berkas** | **READY / PASS** | `config/filesystems.php` menyetel `'serve' => false` pada disk `local` (`storage/app/private`). `php artisan route:list --path=storage` menghasilkan **0 rute**. Tidak ada symlink `public/storage`. |
| **Audit Log & Masking Sensitif** | **READY / PASS** | Trigger PostgreSQL `audit_logs_prevent_mutation()` mencegah `UPDATE`/`DELETE` (teruji di `DatabaseSchemaTest` & `PhaseTwoOperationalHardeningTest`). `AuditLogger` mencatat IP tepercaya (dengan opsi `SAPA_AUDIT_MASK_IP`), User-Agent tersanitasi, menyensor kunci rahasia secara rekursif (`FORBIDDEN_METADATA_KEYS` + `AlertSanitizer`), serta mencatat `auth.login_failed`, `auth.lockout`, `backup.*`, `restore.*`, `settings.updated`, dan `attachment.*`. |
| **Content Security Policy (CSP Stage 2)** | **READY / PASS** *(kode & HTTP)* / **WARNING** *(browser E2E belum dijalankan)* | `SecurityHeaders.php` mengirim `script-src 'self'`, `style-src 'self'`, `font-src 'self' data:`, `frame-ancestors 'none'`, `object-src 'none'`, `base-uri 'self'`, `form-action 'self'`, plus HSTS & `upgrade-insecure-requests` pada HTTPS produksi. Scan rekursif aktual atas **85 template Blade**: `0` `{!! !!}`, `0` `<script>` inline, `0` `<style>`, `0` `on*=`, `0` `style=`, `0` CDN font eksternal. |
| **Konfigurasi HTTPS / Nginx** | **READY / PASS** *(template)* / **BLOCKED BY SCHOOL INFRASTRUCTURE** *(domain & sertifikat TLS)* | Template Native (`deploy/nginx/sapa-jiwa.conf`) dan Docker (`deploy/docker/nginx.staging.conf.template`) sudah menerapkan redirect 80->443, TLS 1.2/1.3, HSTS, `fastcgi_param HTTPS on`, `client_max_body_size 55M`, proxy WSS `/app`, dan blokir `/apps`. Placeholder `<DOMAIN_SEKOLAH>` dan sertifikat TLS menunggu IT sekolah. |

---

## 8. Hasil Audit ClamAV

| Aspek ClamAV | Status | Bukti Pemeriksaan Aktual |
|---|---|---|
| **Kontrak & Klien Socket** | **READY / PASS** *(kode)* | `App\Contracts\MalwareScanner`, `MalwareScanResult`, `ClamAvSocketScanner` (`zINSTREAM`/`INSTREAM`, chunk streaming 64 KB, `connect_timeout`, `timeout`, validasi respons ketat, `ping()`), `DisabledMalwareScanner`, dan `php artisan sapa:clamav:health` tersedia dan teruji. |
| **Kebijakan Fail-Closed** | **READY / PASS** *(kode)* | Seluruh status gagal (`unavailable`, `timeout`, `invalid_response`, `error`) menolak unggahan (`422`) dan menghapus seluruh berkas staging. Pada `APP_ENV=production`, `CLAMAV_ENABLED=false` **tetap fail-closed** meskipun `CLAMAV_ALLOW_BYPASS_IN_NON_PRODUCTION=true`. |
| **Akses Hanya File `clean` & Isolasi Privat** | **READY / PASS** *(kode)* | `Attachment::isAvailable()` hanya mengizinkan `scan_status === 'clean'`. `AttachmentController::download()` memverifikasi policy, status `clean`, `hasSafePublishedStorageKey()`, batas direktori `realpath` (`storage/app/private/attachments/`), dan header `nosniff` + `Cache-Control: no-store, private`. Direktori `attachments-staging` & `attachments-quarantine` berada di bawah `storage/app/private/` di luar `public/` dan di luar `attachments/` (tidak ikut ter-backup). |
| **Daemon ClamAV, RAM, Disk, `freshclam`, & Uji EICAR Nyata** | **BLOCKED BY SCHOOL INFRASTRUCTURE** | **Daemon `clamd` belum terpasang dan belum aktif** (`CLAMAV_ENABLED=false` pada template). Aktivasi nyata membutuhkan konfirmasi tambahan ~1,5–2 GB RAM (disarankan total server >= 6–8 GB RAM), ~1–2 GB ruang disk untuk `/var/lib/clamav`, akses `freshclam` (internet/proxy/mirror lokal), isolasi socket/TCP internal (dilarang membuka port `3310` publik), serta uji unggah berkas standar EICAR 68-byte nyata di server staging Linux. |

---

## 9. Hasil Audit Backup dan Restore

| Aspek Backup & Restore | Status | Bukti Pemeriksaan Aktual |
|---|---|---|
| **Enkripsi AES-256-GCM & Integritas SHA-256** | **READY / PASS** *(kode)* | `BackupCryptoService` mengenkripsi streaming per chunk 4 MB (`AES-256-GCM` + AAD indeks chunk/EOF + tag 16 byte) menggunakan kunci 256-bit eksklusif dari environment (`SAPA_BACKUP_ENCRYPTION_KEY`), membuat pendamping `.sha256`, menghapus plaintext sementara pascaenkripsi, dan gagal aman bila `SAPA_BACKUP_REQUIRE_ENCRYPTION=true` tanpa kunci. |
| **Web UI Backup/Restore & Pengamanan** | **READY / PASS** *(kode)* | Rute `GET/POST /admin/backup/*` dilindungi `role:system_admin` + `throttle:admin-write`, `Cache::lock('sapa:backup-restore-lock', 1800)`, validasi nama berkas anti path traversal, serta pemblokiran default Web UI restore (`SAPA_BACKUP_ALLOW_WEB_RESTORE=false`, diarahkan ke CLI `php artisan sapa:restore`). |
| **Alert Kegagalan & Pemantauan RPO** | **READY / PASS** *(internal)* / **BLOCKED BY SCHOOL INFRASTRUCTURE** *(out-of-band SMTP)* | Kegagalan backup (`Critical`/`High`), restore (`Critical`), verifikasi integritas (`High`), jadwal terlewat (`sapa:ops:check`), dan ambang disk masuk ke `SystemAlertService` + notifikasi Pengelola + Reverb + `audit_logs`. Jalur peringatan eksternal saat DB/web down menunggu SMTP/monitoring sekolah. |
| **Penyimpanan Terpisah / Off-Site & Uji Restore Nyata** | **BLOCKED BY SCHOOL INFRASTRUCTURE** | Kontrak `BackupOffsiteStore` (`none`, `local_mount`, `s3`) siap dan driver `local_mount` teruji otomatis; **namun** lokasi host `SAPA_BACKUP_PATH`, destinasi off-site nyata milik sekolah (NAS/NFS/SMB/S3), penyimpanan kunci enkripsi di luar server, dan **restore drill nyata pada DB PostgreSQL terisolasi** belum dilaksanakan di infrastruktur sekolah. |

---

## 10. Hasil Audit Layanan Operasional

Disesuaikan secara akurat dengan implementasi aktual proyek SAPA JIWA (tidak mengasumsikan layanan yang tidak dipakai kode):

| Layanan | Kebutuhan di Kode Aktual | Status Kode / Template | Status Operasional di Server Sekolah |
|---|---|---|---|
| **PostgreSQL (`>= 14`, teruji `17.x`)** | **WAJIB** (DB utama, session, cache, queue table, trigger PL/pgSQL `audit_logs`, `jsonb`). | **READY / PASS** (17 migrasi siap; 16 Ran lokal + 1 Pending baru `2026_11_27_000001`). | **BLOCKED BY SCHOOL INFRASTRUCTURE** (menunggu server, versi PG, & akun non-superuser `sapa_jiwa_app`). |
| **Redis** | **TIDAK DIGUNAKAN / TIDAK WAJIB** (`0` pemakaian `Redis::` di `app/`; cache, session, queue memakai PostgreSQL; Reverb scaling nonaktif `false`). | **READY / PASS** *(tidak diperlukan untuk skala 1 sekolah)*. | **NOT REQUIRED** (kecuali skala multi-node di masa depan). |
| **Laravel Reverb** | **WAJIB untuk realtime** (4 event `ShouldBroadcastNow` + fallback aman `SafeBroadcast` ke HTTP jika Reverb turun). | **READY / PASS** (`config/reverb.php`, `deploy/systemd/sapa-jiwa-reverb.service`, container `reverb`). | **BLOCKED BY SCHOOL INFRASTRUCTURE** (menunggu domain `REVERB_ALLOWED_ORIGINS` & uji WSS lewat firewall). |
| **Laravel Scheduler** | **WAJIB** (3 tugas di `routes/console.php`: `sapa:backup`, `sapa:ops:check`, `sapa:retention-notify`). | **READY / PASS** (`deploy/systemd/sapa-jiwa-scheduler.{service,timer}`, container `scheduler`). | **BLOCKED BY SCHOOL INFRASTRUCTURE** (belum hidup di server target). |
| **Queue Worker** | **OPSIONAL saat ini** (`0` kelas memakai `ShouldQueue` di `app/`; seluruh broadcast memakai `ShouldBroadcastNow`). | **READY / PASS** (unit `sapa-jiwa-queue.service` & profil Docker `queue` tersedia bila email/job asinkron ditambah). | **OPTIONAL** (belum wajib diaktifkan untuk staging baseline). |
| **SMTP (Email)** | **WAJIB untuk verifikasi email & reset password** (`User implements MustVerifyEmail`, `RegisteredUserController`, `ProfileController`, `EmailVerificationController`). | **READY / PASS** *(kode Laravel Mail + `MAIL_SCHEME=tls`/`smtps`)*; lokal masih `MAIL_MAILER=log`. | **BLOCKED BY SCHOOL INFRASTRUCTURE** (belum ada akun SMTP staging/sekolah). |
| **ClamAV (`clamd` + `freshclam`)** | **WAJIB untuk unggahan lampiran di produksi** (kebijakan fail-closed mutlak pada `APP_ENV=production`). | **READY / PASS** *(kode & profil Docker `clamav`)*. | **BLOCKED BY SCHOOL INFRASTRUCTURE** (daemon belum terpasang/aktif; menunggu konfirmasi RAM >= 6-8 GB). |
| **Nginx & HTTPS (TLS 1.2/1.3)** | **WAJIB** (terminasi TLS, proxy PHP-FPM, proxy WSS `/app`, blokir `/apps`, `SESSION_SECURE_COOKIE=true`). | **READY / PASS** *(template Native & Docker)*. | **BLOCKED BY SCHOOL INFRASTRUCTURE** (menunggu domain & sertifikat TLS sekolah). |
| **Penyimpanan Lampiran Privat** | **WAJIB** (`storage/app/private/attachments`, `attachments-staging`, `attachments-quarantine`, disk persisten, hak akses `www-data`/`sapa`). | **READY / PASS** (`serve => false`, tanpa symlink `public/storage`). | **BLOCKED BY SCHOOL INFRASTRUCTURE** (menunggu volume/partisi persisten server sekolah). |
| **Monitoring & Health Check** | **WAJIB** (endpoint `/up`, `sapa:ops:check`, `sapa:clamav:health`, Pusat Notifikasi Kendala `/admin/kendala`, serta pemantauan eksternal saat server/DB down). | **READY / PASS** *(internal)* / **WARNING** *(monitoring eksternal/out-of-band belum ada)*. | **BLOCKED BY SCHOOL INFRASTRUCTURE** (menunggu pemantauan uptime/SMTP sekolah). |

---

## 11. Hasil Audit Infrastruktur Sekolah

Seluruh 10 informasi infrastruktur sekolah berikut diperiksa terhadap dokumentasi proyek (`PRODUCTION_READINESS_AUDIT.md`, `PHASE_3_STAGING_READINESS.md`, `PHASE_6_CLAMAV_INTEGRATION.md`) dan seluruhnya **belum tersedia / belum dikonfirmasi tertulis**:

| No | Item Infrastruktur Sekolah | Status | Dampak terhadap Tahap 4 (Staging) |
|---|---|---|---|
| 1 | Sistem operasi server (distro, versi LTS, arsitektur CPU) | **BLOCKED BY SCHOOL INFRASTRUCTURE** | Menentukan paket instalasi PHP 8.4, PostgreSQL, ClamAV, dan image platform (`amd64`/`arm64`). |
| 2 | CPU, RAM, dan kapasitas disk / partisi terpisah | **BLOCKED BY SCHOOL INFRASTRUCTURE** | Kritis menentukan kelayakan aktivasi daemon ClamAV (~1,5–2 GB RAM tambahan) dan retensi backup. |
| 3 | Kebijakan penggunaan Docker vs Native Linux | **BLOCKED BY SCHOOL INFRASTRUCTURE** | Menentukan apakah memakai `deploy/docker/docker-compose.staging.yml` atau `deploy/nginx/` + `deploy/systemd/`. |
| 4 | Domain / subdomain staging (dan produksi) | **BLOCKED BY SCHOOL INFRASTRUCTURE** | Diperlukan untuk `APP_URL`, `REVERB_ALLOWED_ORIGINS`, `VITE_REVERB_HOST`, dan `server_name` Nginx. |
| 5 | DNS dan sertifikat TLS (Let's Encrypt / komersial / CA internal) | **BLOCKED BY SCHOOL INFRASTRUCTURE** | Wajib untuk HTTPS, `SESSION_SECURE_COOKIE=true`, HSTS, dan WebSocket `wss://`. |
| 6 | Firewall, akses jaringan (LAN vs publik), proxy depan, & akses `freshclam` | **BLOCKED BY SCHOOL INFRASTRUCTURE** | Menentukan nilai `TRUSTED_PROXIES`, pembukaan 80/443, blokir 5432/8080/3310, dan update signature ClamAV. |
| 7 | Akses SSH, akun non-root/sudo, dan mekanisme deployment | **BLOCKED BY SCHOOL INFRASTRUCTURE** | Diperlukan untuk provisioning, migrasi, konfigurasi `.env.staging`, dan pemeliharaan. |
| 8 | Penyimpanan backup terpisah / destinasi off-site & brankas kunci enkripsi | **BLOCKED BY SCHOOL INFRASTRUCTURE** | Diperlukan untuk `SAPA_BACKUP_PATH`, `SAPA_BACKUP_OFFSITE_DRIVER` (`local_mount`/`s3`), dan uji restore drill. |
| 9 | Layanan email SMTP resmi (staging / sekolah) | **BLOCKED BY SCHOOL INFRASTRUCTURE** | Wajib agar verifikasi email siswa, reset password, dan alert darurat dapat diuji nyata (bukan `MAIL_MAILER=log`). |
| 10 | Kebijakan penyimpanan data, masking IP Audit Log, SOP karantina ClamAV, & persetujuan privasi sekolah | **BLOCKED BY SCHOOL INFRASTRUCTURE** | Menentukan `SAPA_AUDIT_MASK_IP`, `SAPA_AUDIT_RETENTION_DAYS`, `CLAMAV_INFECTED_ACTION`, dan legalitas operasional sebelum UAT/produksi. |

---

## 12. Hasil Pengujian Aktual (27 November 2026)

Seluruh pemeriksaan di bawah dijalankan **secara langsung saat audit ini** (bukan sekadar mengutip laporan lama):

| No | Pemeriksaan | Perintah Aktual | Hasil Aktual (27 Nov 2026) | Status |
|---|---|---|---|---|
| 1 | **PHPUnit Test Suite** (`sapa_jiwa_test`) | `php artisan test` | **296 / 296 passed, 0 failed, 2.588 assertions** (`58,88s`) | **READY / PASS** |
| 2 | **PHP Syntax Check** | `php -l` seluruh berkas `.php` (`app`, `bootstrap`, `config`, `database`, `routes`, `tests`) | **204 / 204 berkas lulus, 0 syntax error** | **READY / PASS** |
| 3 | **JavaScript Syntax Check** | `node --check` seluruh berkas `.js` (`resources/js/**`, `public/assets/js/**`) | **14 / 14 berkas lulus, 0 syntax error** | **READY / PASS** |
| 4 | **Laravel Pint (Full Repo)** | `php vendor/bin/pint --test` | **16 berkas** memiliki catatan gaya format ringan (`ordered_imports`, `fully_qualified_strict_types`, `no_unused_imports`, `line_ending` pada `DemoDataSeeder.php`; seluruh berkas baru Fase 6 bersih) | **WARNING** |
| 5 | **Validasi & Audit Composer** | `composer validate --strict` & `composer audit --no-interaction --locked` | `./composer.json is valid` & **`No security vulnerability advisories found.`** (`0 CVE`) | **READY / PASS** |
| 6 | **Audit Dependency NPM** | `npm audit --omit=dev` | **`found 0 vulnerabilities`** (`0 CVE`) | **READY / PASS** |
| 7 | **Clean Production Vite Build** | `npx vite build --outDir <scratch>` dengan `VITE_REVERB_*` staging/produksi | **Berhasil (`606 ms`)**, 18 modul, `12` `.woff2`, **`127.0.0.1=False`**, **`localhost=False`**, **`new Function=False`**, **`eval(=False`**, **`externalFontCdn=False`** | **READY / PASS** |
| 8 | **Inspeksi `public/build/` Lokal** | Scan `public/build/assets/app-DAw28WHX.js` & `app-E9Ygq_2s.css` | Memuat **`127.0.0.1=True`** (`wsHost` dari `.env` lokal) | **WARNING** *(wajib rebuild di staging)* |
| 9 | **Scan Rekursif Blade & CSP** | Scan 85 berkas `resources/views/**/*.blade.php` + `CspStageTwoTest` (38 rute HTTP) | **0 `{!! !!}`**, **0 `<script>` inline**, **0 `<style>`**, **0 `on*=`**, **0 `style=`**, **0 CDN font eksternal**; seluruh 38 rute mengembalikan CSP ketat | **READY / PASS** |
| 10 | **Route & Middleware** | `php artisan route:list` (`--json`, `--path=storage`, `--path=lampiran -v`, `--path=pesan -v`) | **110 rute** terdaftar; **0 rute `storage`**; `/lampiran/*` & `/pesan/*` terlindungi `role:student,counselor` & `throttle:*` | **READY / PASS** |
| 11 | **Scheduler** | `php artisan schedule:list` | **3 tugas terjadwal**: `sapa:backup` (`01:00`), `sapa:ops:check` (tiap jam), `sapa:retention-notify` (`07:00`) | **READY / PASS** |
| 12 | **Migration Status (Read-Only)** | `php artisan migrate:status` (tanpa menjalankan migrasi) | **16 / 17 `Ran`** (Batch 1–4) pada DB lokal `sapa_jiwa`; **1 / 17 `Pending`**: `2026_11_27_000001_update_attachments_scan_metadata` (teruji penuh pada `sapa_jiwa_test`) | **READY / PASS** *(pending sesuai aturan read-only; dijalankan saat deploy staging)* |

---

## 13. Daftar BLOCKER

Seluruh butir berikut **wajib diselesaikan sebelum deployment staging dimulai**:

| ID | Kondisi / Masalah | Dampak | Sumber | Tindakan yang Diperlukan | Waktu Penyelesaian |
|---|---|---|---|---|---|
| **BLK-01** | **187 perubahan lokal belum di-commit, 0 Git tag, serta artefak liar (`SAPA-JIWA/` terlacak di Git & `logo sekolah.png` di root belum masuk `.dockerignore`)** | Rilis staging tidak dapat diaudit, tidak reprodusibel, sulit di-rollback secara presisi, dan `logo sekolah.png` berpotensi ikut tersalin ke Docker build context. | Manajemen Repositori / Rilis (Internal Tim) | Tinjau diff, keluarkan/bersihkan `SAPA-JIWA/` dan `logo sekolah.png` secara aman, tambahkan pengecualian relevan di `.dockerignore`, buat commit terstruktur per fase (tanpa `.env`/log/backup), verifikasi `php artisan test`, lalu buat tag baseline (mis. `v0.9.0-staging-rc1`). | **Wajib sebelum staging** |
| **BLK-02** | **Server staging sekolah, spesifikasi OS/CPU/RAM/disk, akses SSH, dan keputusan Docker vs Native Linux belum tersedia** | Belum ada target mesin yang valid untuk instalasi, tidak dapat menentukan jalur Docker vs Native maupun apakah RAM mencukupi untuk mengaktifkan daemon ClamAV. | **Infrastruktur Sekolah** (`BLOCKED BY SCHOOL INFRASTRUCTURE`) | Dapatkan konfirmasi tertulis IT sekolah atas kuesioner 10 butir infrastruktur dan sediakan akses server staging terisolasi. | **Wajib sebelum staging** |
| **BLK-03** | **Domain/subdomain staging, DNS, sertifikat TLS/HTTPS, serta topologi firewall/reverse proxy belum tersedia** | Tidak dapat mengisi `APP_URL`, `REVERB_ALLOWED_ORIGINS`, `TRUSTED_PROXIES`, dan blok TLS 443 Nginx; cookie `Secure`, HSTS, dan WebSocket `wss://` tidak dapat diuji secara valid. | **Infrastruktur Sekolah** (`BLOCKED BY SCHOOL INFRASTRUCTURE`) | Konfirmasikan domain staging, mekanisme sertifikat TLS, serta topologi jaringan/firewall (port 80/443 terbuka, port 5432/8080/3310 tertutup dari publik) dengan IT sekolah. | **Wajib sebelum staging** |
| **BLK-04** | **Daemon ClamAV (`clamd` + `freshclam`) belum terpasang/aktif pada server target, sementara aplikasi bersifat fail-closed mutlak di `APP_ENV=production`** | Apabila staging dijalankan dengan `APP_ENV=production` dan `CLAMAV_ENABLED=false` (atau daemon belum hidup), seluruh unggahan lampiran akan ditolak sementara (`422`), sehingga fitur lampiran tidak dapat lulus uji staging. | **Infrastruktur Sekolah** (`BLOCKED BY SCHOOL INFRASTRUCTURE`) | Setelah RAM server terkonfirmasi (>= 6–8 GB), pasang `clamav-daemon` + `clamav-freshclam` (Native Unix socket) atau aktifkan `--profile clamav` (Docker internal), verifikasi `php artisan sapa:clamav:health` (`PONG`), lalu aktifkan `CLAMAV_ENABLED=true` di staging. | **Wajib saat provisioning / sebelum uji fitur lampiran staging** |
| **BLK-05** | **Lokasi penyimpanan backup terpisah (`SAPA_BACKUP_PATH`), destinasi off-site, brankas kunci enkripsi di luar server, & kredensial SMTP belum tersedia** | Backup terenkripsi, uji restore drill terisolasi, verifikasi email siswa, dan reset password tidak dapat diverifikasi secara nyata pada staging. | **Infrastruktur Sekolah** (`BLOCKED BY SCHOOL INFRASTRUCTURE`) | Tentukan partisi backup terpisah + destinasi off-site (NAS/NFS/S3) + lokasi simpan `SAPA_BACKUP_ENCRYPTION_KEY` di luar server + akun SMTP uji/staging sekolah. | **Wajib sebelum staging (minimal untuk uji menyeluruh & sebelum produksi)** |

---

## 14. Daftar WARNING

Butir berikut tidak menghalangi dimulainya persiapan staging, tetapi wajib diperhatikan dan ditangani secara terkendali:

| ID | Kondisi / Masalah | Dampak | Sumber | Tindakan yang Diperlukan | Waktu Penyelesaian |
|---|---|---|---|---|---|
| **WRN-01** | **Bundel frontend lokal `public/build/assets/app-DAw28WHX.js` mengandung `127.0.0.1`** | Jika disalin manual ke server staging, koneksi WebSocket Reverb di browser akan gagal total. (`public/build` sudah diabaikan Git & `.dockerignore`.) | Lingkungan Pengembangan Lokal | Jangan pernah menyalin `public/build/` lokal. Selalu jalankan `npm ci && npm run build` di server/CI staging dengan `VITE_REVERB_*` staging (atau kosong untuk same-origin) dan verifikasi 0 kemunculan `127.0.0.1`/`localhost`. | **Saat build staging** |
| **WRN-02** | **Belum ada pengujian browser nyata (E2E) pasca-migrasi CSP Stage 2 (`@alpinejs/csp`)** | PHPUnit memverifikasi header CSP, HTML render, dan 85 template Blade, tetapi tidak mengeksekusi JS engine browser nyata; potensi bug interaksi halus `@alpinejs/csp` baru terlihat di browser. | Keterbatasan Tooling Uji Lokal | Laksanakan checklist smoke test browser (DevTools Console & Network) untuk semua 3 role + halaman publik + mobile viewport saat staging (`0` error JS, `0` pelanggaran CSP, `0` request font eksternal). | **Saat pengujian staging** |
| **WRN-03** | **16 berkas PHP memiliki catatan gaya format pada `php vendor/bin/pint --test` (sebagian besar `ordered_imports`, `fully_qualified_strict_types`, `no_unused_imports`, dan CRLF pada `DemoDataSeeder.php`)** | Tidak berdampak pada keamanan maupun runtime (`0` error sintaks, `296/296` test lulus), tetapi menurunkan konsistensi gaya kode. | Kode Aplikasi (kebersihan gaya) | Jalankan `php vendor/bin/pint` pada commit terpisah (style-only) sebelum atau sesudah baseline tag jika diinginkan. | **Opsional sebelum staging / pasca-baseline** |
| **WRN-04** | **Migrasi `2026_11_27_000001_update_attachments_scan_metadata` berstatus `Pending` di DB lokal `sapa_jiwa`** | Normal karena audit/implementasi tidak menyentuh DB non-testing; di staging wajib memastikan seluruh 17/17 migrasi berstatus `Ran`. | Operasional Deployment | Jalankan `php artisan migrate --force --no-interaction` saat deploy staging (dan DB lokal pengembang bila dipakai). | **Saat deploy staging** |
| **WRN-05** | **Indeks `docs/deployment/README.md` masih mencerminkan statistik lama (`214` test, `98` route, `13` migrasi) dan belum menautkan `PHASE_1`–`PHASE_6` & laporan final ini** | Dapat membingungkan tim IT sekolah saat membaca dokumentasi deployment pertama kali. | Dokumentasi | Perbarui `docs/deployment/README.md` agar menautkan laporan terbaru (`PHASE_1` s.d. `PHASE_6` dan `FINAL_STAGING_READINESS_AUDIT.md`) saat merapikan commit baseline. | **Sebelum serah terima staging** |
| **WRN-06** | **Artefak demo Render (`Dockerfile` root, `render.yaml`, `deploy/render/`) masih berdampingan dengan template produksi (`deploy/docker/`) & berkas lokal lama (`storage/app/backups/` 4 file lama, `laravel.log` 2,64 MB)** | Risiko salah pilih Dockerfile oleh operator bila tidak membaca panduan; berkas log/backup lokal hanya ada di mesin dev (diabaikan Git & `.dockerignore`). | Kebersihan Repositori & Mesin Lokal | Pastikan runbook staging secara tegas hanya memakai `deploy/docker/docker-compose.staging.yml` (atau Native Linux) dan jangan menyalin `storage/` lokal ke server. | **Saat deployment staging** |
| **WRN-07** | **Belum ada pemantauan/alerting eksternal *out-of-band* bila PostgreSQL atau web server mati total & belum ada SOP pembersihan berkala direktori `attachments-quarantine/`** | Kegagalan total DB/scheduler hanya terlihat saat dashboard dibuka bila belum ada uptime probe `/up` atau notifikasi email darurat; berkas karantina dapat menumpuk seiring waktu. | Operasional Infrastruktur | Pasang uptime check eksternal ke `GET /up`, tetapkan SOP pembersihan `attachments-quarantine/` (atau set `CLAMAV_INFECTED_ACTION=delete`), dan evaluasi jalur alert SMTP darurat saat SMTP aktif. | **Saat staging / sebelum produksi** |

---

## 15. Daftar Tindakan Sebelum Staging (Berurutan & Terprioritas)

### Prioritas 1: Tindakan Internal Tim (Dapat Dilakukan Segera Tanpa Menunggu Sekolah)
1. **Rapikan Kebersihan Repositori (`BLK-01`)**:
   - Tinjau seluruh 187 perubahan lokal (`git diff --stat`), pastikan tidak ada `.env`, `.env.db.local`, log, atau backup yang masuk staging area Git.
   - Tangani berkas liar `logo sekolah.png` dan subfolder `SAPA-JIWA/` secara aman serta tambahkan pengecualian yang perlu di `.dockerignore`.
   - (Opsional) Perbarui indeks `docs/deployment/README.md` dan rapikan 16 berkas gaya Pint.
   - Lakukan **commit terstruktur** per kelompok fase (Dashboard Admin & SystemAlerts -> Fase 1 -> Fase 2 -> Fase 3 -> Fase 4 & 5 CSP -> Fase 6 ClamAV -> Audit Final), jalankan ulang `php artisan test`, lalu buat tag rilis kandidat staging (`v0.9.0-staging-rc1`).

### Prioritas 2: Koordinasi Wajib dengan Pihak & IT Sekolah (`BLK-02` s.d. `BLK-05`)
2. **Kirimkan Kuesioner Infrastruktur 10 Butir (Bagian 11)** ke IT sekolah dan dapatkan konfirmasi tertulis:
   - OS, vCPU, RAM (konfirmasi kecukupan RAM >= 6–8 GB untuk ClamAV), kapasitas disk/partisi backup.
   - Pilihan jalur deployment: **Docker Compose (`deploy/docker/`)** atau **Native Linux (`Nginx + PHP 8.4-FPM + PostgreSQL + Systemd`)**.
   - Domain/subdomain staging, mekanisme sertifikat TLS, topologi firewall/proxy (`TRUSTED_PROXIES`), dan akses keluar `freshclam`.
   - Akses SSH non-root, lokasi backup terpisah + destinasi off-site + lokasi brankas kunci `SAPA_BACKUP_ENCRYPTION_KEY`, serta akun SMTP uji/staging.
   - Kebijakan privasi/retensi data, masking IP, dan tindakan karantina ClamAV (`quarantine` vs `delete`).

### Prioritas 3: Eksekusi Tahap 4 (Staging dengan Data Dummy `DemoDataSeeder`)
3. **Provisioning & Deploy Staging Terisolasi**:
   - Gunakan **hanya data sintetis `DemoDataSeeder`** (dilarang keras mengimpor data siswa asli).
   - Bangkitkan rahasia unik staging (`APP_KEY`, `SAPA_BACKUP_ENCRYPTION_KEY`, `DB_PASSWORD`, `REVERB_*`), jalankan `php artisan migrate --force` (pastikan 17/17 `Ran`), dan bangun ulang aset Vite secara bersih (`npm ci && npm run build`) dengan verifikasi 0 `127.0.0.1`/`localhost`.
   - Aktifkan Nginx TLS, Reverb, Scheduler, dan daemon ClamAV (`php artisan sapa:clamav:health` -> `PONG`), lalu jalankan seluruh checklist pengujian staging: browser E2E CSP Stage 2, uji EICAR 68-byte nyata + simulasi `clamd` mati, backup terenkripsi + verifikasi integritas + **restore drill nyata pada DB terisolasi**, dan uji akses lintas role (`system_admin` tetap 403 pada konten konseling).

---

## 16. Rekomendasi Keputusan Akhir

### Keputusan: **READY WITH CONDITIONS**

**Alasan Berbasis Bukti Aktual**:
1. **Tahap 2 (Penyelesaian Aplikasi & Penguatan Keamanan/Operasional) dinyatakan SELESAI (`READY / PASS`)**: Seluruh 6 fase implementasi telah tuntas, tidak ada celah kode kritis yang tersisa, `296/296` automated test (`2.588` assertions) lulus, `0` CVE PHP/NPM, `0` error sintaks pada 204 berkas PHP & 14 berkas JS, `0` pelanggaran statis CSP Stage 2 pada 85 Blade, dan clean Vite production build terverifikasi bersih bebas `127.0.0.1`/`localhost`.
2. **Tahap 4 (Deployment Staging) bersyarat ketat (`READY WITH CONDITIONS`, bukan `READY FOR STAGING` langsung hari ini)**:
   - Eksekusi deployment **tidak boleh dimulai** sebelum **1 BLOCKER internal repositori (`BLK-01`: pembersihan berkas liar, commit terstruktur, dan tag baseline Git)** serta **4 BLOCKER infrastruktur sekolah (`BLK-02` s.d. `BLK-05`: penyediaan server, domain/TLS/jaringan, daemon ClamAV, serta backup/off-site/SMTP)** terpenuhi.
   - Pemisahan ini penting secara tata kelola: **tidak ada kegagalan pada kode aplikasi**; penghambat utama saat ini adalah higiene rilis Git (internal, cepat diselesaikan) dan ketersediaan infrastruktur + keputusan teknis dari pihak sekolah (`BLOCKED BY SCHOOL INFRASTRUCTURE`).
