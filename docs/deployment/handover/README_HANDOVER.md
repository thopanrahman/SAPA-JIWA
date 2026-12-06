# Paket Handover Deployment — SAPA JIWA

Dokumen ini adalah titik masuk utama bagi **Tim IT MTs Muhammadiyah 1 Samarinda** untuk memahami isi paket handover, prasyarat server, serta urutan langkah pemasangan aplikasi **SAPA JIWA** pada server fisik sekolah menggunakan metode **Native Deployment Linux (kompatibel aaPanel)**.

> [!IMPORTANT]
> **Status Kesiapan Infrastruktur & Lingkungan**:
> Aplikasi SAPA JIWA telah melalui audit keamanan dan pengujian otomatis pada lingkungan pengembangan lokal. Namun, **deployment ke server sekolah belum pernah dieksekusi** karena spesifikasi server fisik, konfigurasi aaPanel, versi PHP/PostgreSQL, kapasitas RAM/disk, domain, sertifikat SSL, SMTP, dan lokasi backup sekolah belum dikonfirmasi. Jangan mengasumsikan server saat ini telah memenuhi seluruh kebutuhan aplikasi sebelum melakukan verifikasi sesuai panduan ini.

---

## 1. Gambaran Umum Aplikasi

**SAPA JIWA** adalah website layanan pendampingan, penyampaian keluhan, dan komunikasi konseling privat antara **Siswa** dan **Guru Bimbingan dan Konseling (BK)** MTs Muhammadiyah 1 Samarinda, disertai peran **Pengelola Sistem** untuk administrasi teknis yang diaudit.

| Aspek | Kondisi Aktual di Kode Sumber |
|---|---|
| **Backend** | Laravel `13.x` (`^13.17`, teruji `13.42.0`), PHP `^8.3` (teruji `8.4.24`) |
| **Frontend** | Blade, Tailwind CSS `4.x`, `@alpinejs/csp 3.17.5` (tanpa `eval`), Vite `8.x`, 3 font variabel *self-hosted* (Fontsource SIL OFL-1.1, tanpa CDN eksternal) |
| **Database** | PostgreSQL `>= 14` (teruji `17.11`), 17 file migrasi, trigger PL/pgSQL *append-only* pada `audit_logs` |
| **Real-time** | Laravel Reverb (`^1.13`) + Laravel Echo (WebSocket `wss://`), dengan fallback HTTP aman (`SafeBroadcast`) bila WebSocket berhenti |
| **Antivirus Lampiran** | Integrasi **ClamAV (`clamd`)** dengan kebijakan **fail-closed mutlak** di mode produksi (`APP_ENV=production`) |
| **Backup & Keamanan** | Backup database + lampiran terenkripsi **AES-256-GCM** (`SAPABKP1`) + checksum SHA-256 + CSP Tahap 2 ketat + isolasi privasi `system_admin` |
| **Metode Deployment Prioritas** | **Native Linux** (Nginx + PHP-FPM + PostgreSQL + systemd/Cron + ClamAV), kompatibel dengan pengelolaan **aaPanel** |

---

## 2. Pemisahan Tanggung Jawab (Tim Pengembang vs Tim IT Sekolah)

| Pihak | Tanggung Jawab |
|---|---|
| **Tim Pengembang** | Menyiapkan source code bersih bebas kredensial/data pribadi, menguji otomatis di lingkungan lokal, menyusun dokumentasi handover dan template konfigurasi, serta menyerahkan paket `SAPA_JIWA_DEPLOYMENT_HANDOVER.zip`. |
| **Administrator Server / Tim IT Sekolah** | Melengkapi lembar informasi server, memverifikasi & memasang prasyarat OS/PHP/PostgreSQL/Node.js/Nginx/ClamAV, membuat database & akun hak minimum, mengisi `.env` produksi dan membangkitkan seluruh rahasia unik server, membangun aset produksi (`npm ci && npm run build`), mengonfigurasi virtual host Nginx/aaPanel + SSL/TLS, menjalankan layanan background (`systemd`/Cron), melakukan backup off-site, dan menuntaskan pengujian pasca-deployment. |

> [!CAUTION]
> **Pengelola Sistem / Tim IT Tidak Memiliki Akses Isi Konseling**:
> Secara desain keamanan dan privasi PRD SAPA JIWA, peran `system_admin` diblokir di sisi server (Policy, middleware rute, dan channel WebSocket) dari membaca isi keluhan, pesan chat, dan lampiran siswa. Jangan melemahkan pembatasan ini atau menonaktifkan Content Security Policy (CSP) selama deployment.

---

## 3. Urutan Membaca Dokumentasi Handover

Baca dan ikuti dokumen di direktori `docs/deployment/handover/` secara berurutan:

| Urutan | Nama Dokumen | Fokus Utama |
|---|---|---|
| **1** | `README_HANDOVER.md` *(dokumen ini)* | Gambaran umum paket, pembagian peran, isi ZIP, dan peta baca. |
| **2** | `SERVER_INFORMATION_CHECKLIST.md` | Formulir pengisian data server sekolah yang belum tersedia (isi sebelum instalasi). |
| **3** | `SERVER_REQUIREMENTS.md` | Kebutuhan OS, PHP & ekstensi, PostgreSQL, Node.js, Nginx, Reverb, Scheduler, ClamAV, RAM/CPU/Disk, port, dan catatan khusus aaPanel. |
| **4** | `DATABASE_SETUP.md` | Penyiapan PostgreSQL, pembuatan database, pemisahan role migrasi vs runtime (PostgreSQL 15+), 17 migrasi, dan pembuatan akun admin pertama. |
| **5** | `PRODUCTION_ENV_GUIDE.md` | Panduan lengkap penyusunan `.env` produksi, placeholder, pembangkitan kunci rahasia, dan pencegahan kebocoran nilai development. |
| **6** | `DEPLOYMENT_GUIDE.md` | Runbook instalasi langkah demi langkah dari ekstraksi paket hingga aplikasi aktif secara native (aaPanel & Linux standar). |
| **7** | `NGINX_CONFIGURATION.md` | Konfigurasi virtual host Nginx (varian aaPanel & Linux standar), document root `public/`, proteksi file sensitif, proxy WebSocket `/app`, blokir `/apps`, dan tuning PHP-FPM. |
| **8** | `SERVICES_CONFIGURATION.md` | Konfigurasi daemon Laravel Reverb, Queue Worker (opsional), Laravel Scheduler (Cron / systemd timer), ClamAV (`clamd` + `freshclam`), serta izin direktori. |
| **9** | `DOMAIN_AND_SSL.md` | Penetapan subdomain sekolah, DNS, SSL/TLS (HTTPS), `TRUSTED_PROXIES`, dan verifikasi WebSocket `wss://`. |
| **10** | `SECURITY_CHECKLIST.md` | Daftar periksa pengerasan keamanan wajib sebelum layanan dibuka untuk siswa dan Guru BK. |
| **11** | `BACKUP_RESTORE_GUIDE.md` | Backup terenkripsi AES-256-GCM, penyimpanan terpisah/off-site, verifikasi integritas, prosedur restore CLI, dekripsi lampiran, dan Deletion Ledger. |
| **12** | `POST_DEPLOYMENT_TEST.md` | Checklist pengujian pasca-instalasi (data uji/dummy, tanpa data siswa nyata) sebelum go-live. |
| **13** | `TROUBLESHOOTING.md` | Diagnosis dan solusi masalah umum pada Linux Native dan aaPanel. |

### Template Konfigurasi Siap Adaptasi (`docs/deployment/handover/templates/`)

Seluruh template contoh konfigurasi tanpa rahasia tersedia di `docs/deployment/handover/templates/`:

| Berkas Template | Kegunaan |
|---|---|
| `templates/env.production.template` | Contoh `.env` produksi lengkap dengan placeholder aman. |
| `templates/nginx-aapanel.conf.example` | Contoh virtual host Nginx untuk lingkungan aaPanel. |
| `templates/nginx-standard-linux.conf.example` | Contoh virtual host Nginx untuk Linux Ubuntu/Debian standar. |
| `templates/php-production.ini.example` | Rekomendasi parameter PHP produksi (upload, memori, OPcache, keamanan). |
| `templates/sapa-jiwa-reverb.service.example` | Unit `systemd` untuk Laravel Reverb (WebSocket). |
| `templates/sapa-jiwa-queue.service.example` | Unit `systemd` opsional untuk Laravel Queue Worker. |
| `templates/sapa-jiwa-scheduler.service.example` | Unit `systemd` oneshot untuk `php artisan schedule:run`. |
| `templates/sapa-jiwa-scheduler.timer.example` | Unit `systemd` timer tiap menit untuk scheduler. |
| `templates/crontab-sapa-jiwa.example` | Contoh entri Cron Linux / aaPanel Cron tiap menit. |
| `templates/clamd-local.conf.example` | Contoh konfigurasi lokal `clamd.conf` (Unix socket privat, tanpa port publik). |

---

## 4. Isi Paket Handover (`SAPA_JIWA_DEPLOYMENT_HANDOVER.zip`)

### A. Berkas yang Disertakan

- **Source code aplikasi Laravel**: `app/`, `bootstrap/` (tanpa cache PHP lokal), `config/`, `database/` (seluruh 17 migrasi, factories, seeders), `public/` (termasuk aset statis & `assets/js/theme-init.js`, **tanpa** `public/build/` lokal yang mengandung `127.0.0.1`), `resources/`, `routes/`, `artisan`.
- **Manifes & penguncian dependency**: `composer.json`, `composer.lock`, `package.json`, `package-lock.json`, `vite.config.js`, `.npmrc`, `.env.example`, `.editorconfig`, `.gitattributes`, `.gitignore`, `phpunit.xml`.
- **Struktur kosong direktori runtime**: `storage/` (hanya kerangka direktori & `.gitignore`, bebas log/session/cache/backup/lampiran lokal) dan `bootstrap/cache/.gitignore`.
- **Artefak referensi & pengujian**: `deploy/` (template native Linux & referensi), `tests/` (automated test untuk verifikasi opsional pada staging), `tools/loadtest.mjs` (uji beban opsional).
- **Dokumentasi lengkap**: `README.md`, `PRD.md`, `docs/` (termasuk `docs/deployment/handover/` beserta seluruh template dan dokumen audit historis).

### B. Berkas yang Sengaja DIKELUARKAN Demi Keamanan & Kebersihan

| Berkas / Direktori | Alasan Dikeluarkan dari Paket Handover |
|---|---|
| `.env`, `.env.db.local`, `.env.*` | Memuat kredensial & konfigurasi lokal pengembang; tim IT wajib membuat `.env` baru dari template produksi. |
| `storage/app/backups/*` | Berisi berkas backup uji lokal; tidak boleh ikut masuk paket instalasi. |
| `storage/app/private/attachments/*` | Berisi berkas lampiran uji/demo lokal; server target harus mulai dari penyimpanan bersih. |
| `storage/logs/*`, `storage/framework/views/*`, `storage/framework/sessions/*`, `storage/framework/cache/*`, `storage/framework/testing/*` | Berisi log, cache, dan artefak sementara mesin pengembangan. |
| `bootstrap/cache/*.php` | Cache konfigurasi/paket mesin lokal; harus dibangun ulang oleh `composer install` dan `php artisan optimize` di server target. |
| `public/build/` dan `public/hot` | Bundel Vite lokal masih menanamkan `127.0.0.1` dari `.env` lokal. Wajib dibangun ulang bersih (`npm ci && npm run build`) di server sekolah setelah `REVERB_APP_KEY` produksi diisi. |
| `vendor/` dan `node_modules/` | Bergantung platform OS/PHP/CPU (Windows vs Linux); wajib diinstal ulang di server Linux melalui `composer install --no-dev --optimize-autoloader` dan `npm ci`. |
| `.git/`, `SAPA-JIWA/`, `.phpunit.result.cache` | Metadata Git, subdirektori repositori bersarang tidak terpakai, dan cache test lokal. |
| `logo sekolah.png` (di root) | Duplikat liar di root; aset logo resmi yang dipakai aplikasi sudah ada di `public/assets/brand/logo/logo-sekolah.png`. |
| `Dockerfile` (root), `render.yaml`, `deploy/render/` | Konfigurasi khusus demo publik Render free-tier (`TRUSTED_PROXIES=*`, single-container root `supervisord`) yang **tidak aman** dan **tidak ditujukan** untuk server sekolah. |

---

## 5. Catatan Penting Mengenai aaPanel & Alternatif Docker

1. **Prioritas Utama — Native Linux + aaPanel**: Seluruh panduan di direktori ini dirancang untuk server fisik Linux yang dikelola dengan aaPanel (Nginx + PHP-FPM + PostgreSQL + systemd/Cron + ClamAV). Bagian khusus yang **tidak otomatis** disediakan aaPanel (seperti `open_basedir`/`.user.ini`, `disable_functions`, systemd Reverb, dan ClamAV daemon) dijelaskan secara eksplisit pada `NGINX_CONFIGURATION.md` dan `SERVICES_CONFIGURATION.md`.
2. **Akses Panel aaPanel**: Karena panel aaPanel sekolah hanya dibuka pada `localhost`, konfigurasi melalui antarmuka aaPanel dilakukan langsung dari konsol lokal server fisik (atau melalui *SSH port forwarding* oleh administrator server bila SSH internal diaktifkan). Seluruh perintah instalasi juga dapat dijalankan sepenuhnya melalui terminal Linux tanpa bergantung pada GUI aaPanel.
3. **Docker Hanya Alternatif Kondisional**: Template Docker multi-container (`deploy/docker/`) tetap ada di paket sebagai referensi pasif, **bukan jalur utama**, dan hanya digunakan bila tim IT sekolah secara eksplisit memilih dan menyetujui penggunaan Docker.

---

## 6. Dokumen Referensi Historis Lainnya di Repository

Untuk penelusuran latar belakang arsitektur, kebutuhan bisnis, dan riwayat pengerasan keamanan:
- `PRD.md`, `docs/SRS.md`, `docs/design.md`, `docs/ERD.md`
- `docs/deployment/FINAL_STAGING_READINESS_AUDIT.md`
- `docs/deployment/PHASE_4_CSP_STAGE_1.md` & `docs/deployment/PHASE_5_CSP_STAGE_2.md`
- `docs/deployment/PHASE_6_CLAMAV_INTEGRATION.md`
- `docs/deployment/CLOUDFLARE_QUICK_TUNNEL_FIX.md`
- `docs/uat/` (instrumen uji penerimaan pengguna bersama sekolah)
