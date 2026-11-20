# SAPA JIWA

Website pendampingan dan komunikasi konseling siswa dengan Guru Bimbingan dan Konseling (BK) untuk MTs Muhammadiyah 1 Samarinda.

> Status: **fondasi teknis Tahap 2 selesai**. Laravel berjalan lokal, terhubung ke PostgreSQL, dan frontend dasar (Blade + Tailwind CSS + Alpine.js + Vite) sudah terpasang. Fitur bisnis (autentikasi, keluhan, chat) **belum** dibangun.

## Tujuan

SAPA JIWA membantu siswa mengenali perasaan, menyampaikan keluhan kepada Guru BK, berkomunikasi secara privat melalui chat, membaca pengumuman, dan memperoleh pesan motivasi. Sistem mendukung proses komunikasi dan pencatatan; tidak menggantikan penilaian profesional Guru BK maupun layanan darurat.

## Pengguna dan peran

- **Siswa**: membuat akun, menyampaikan keluhan, menggunakan chat, membaca pengumuman dan motivasi.
- **Guru BK**: mengelola keluhan dan percakapan sesuai penugasan, pengumuman, motivasi, serta kode aktivasi kelas.
- **Pengelola Sistem**: mengelola akun dan operasional teknis dengan hak akses penuh yang diaudit.

## Teknologi yang digunakan

| Lapisan | Teknologi |
|---|---|
| Backend | Laravel 13.42.0 (PHP 8.4.24) |
| Tampilan | Blade + Tailwind CSS 4 + Alpine.js 3 |
| Build frontend | Vite 8 + `laravel-vite-plugin` |
| Database | PostgreSQL 17.11 |
| Dependency manager | Composer 2.11.2, npm 12.2.2, Node.js 24.21.0 |
| Chat real-time | Laravel Reverb + Laravel Echo melalui WebSocket |
| Web server produksi | Nginx + PHP-FPM |
| Server produksi | Ubuntu Server LTS (rekomendasi) |
| Penyimpanan lampiran awal | Private local storage; siapkan adapter agar dapat berpindah ke object storage |
| Email | SMTP/layanan email transaksional untuk verifikasi dan reset password |

Versi runtime harus dipilih berdasarkan matriks dukungan resmi Laravel saat implementasi dimulai. `composer.lock` dan `package-lock.json` adalah catatan versi dependency aktual.

## Persyaratan lingkungan

- PHP **8.4.24** dengan ekstensi `pdo_pgsql`, `pgsql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `fileinfo`, `bcmath`, `curl`.
- Composer 2.11.2 atau lebih baru.
- PostgreSQL 17.11, service berjalan pada `127.0.0.1:5432`.
- Node.js 24.x dan npm 12.x.
- Git.

> **Penting di mesin pengembangan ini:** `php` di `PATH` masih menunjuk XAMPP PHP 8.0.30. Selalu panggil PHP 8.4.24 Laragon secara eksplisit:
> `C:\laragon\bin\php\php-8.4.24-Win32-vs17-x64\php.exe`
> Contoh: `C:\laragon\bin\php\php-8.4.24-Win32-vs17-x64\php.exe artisan serve`.

### Database

Role aplikasi khusus (bukan superuser) dan dua database:

| Item | Nilai |
|---|---|
| Role aplikasi | `sapa_jiwa_app` |
| Database utama | `sapa_jiwa` |
| Database pengujian | `sapa_jiwa_test` |

Password role aplikasi **hanya** disimpan di `.env` lokal dan tidak boleh masuk Git. `.env` sudah tercantum di `.gitignore`.

## Instalasi dependency

```powershell
# Dependency PHP
composer install

# Dependency frontend
npm install
```

Jika `npm install` terlihat hanya memasang beberapa paket, kemungkinan `NODE_ENV=production` aktif sehingga devDependencies dilewati. Paksa pemasangan lengkap:

```powershell
$env:NODE_ENV = 'development'
npm install --include=dev
```

## Konfigurasi `.env`

Salin contoh lalu sesuaikan:

```powershell
Copy-Item .env.example .env
```

Isi nilai berikut pada `.env`:

```dotenv
APP_NAME="SAPA JIWA"
APP_URL=http://localhost:8000

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=sapa_jiwa
DB_USERNAME=sapa_jiwa_app
DB_PASSWORD=<password role aplikasi, jangan di-commit>
DB_TIMEZONE=UTC
```

Lalu buat application key:

```powershell
C:\laragon\bin\php\php-8.4.24-Win32-vs17-x64\php.exe artisan key:generate
```

`.env.example` tidak boleh berisi kredensial asli.

Catatan cache konfigurasi: bila `.env` diubah tetapi aplikasi masih memakai nilai lama, jalankan `php artisan config:clear`. Konfigurasi tidak di-cache pada lingkungan pengembangan.

## Menjalankan server Laravel

```powershell
C:\laragon\bin\php\php-8.4.24-Win32-vs17-x64\php.exe artisan serve
```

Buka <http://127.0.0.1:8000>.

## Menjalankan Vite

Mode pengembangan (hot reload):

```powershell
npm run dev
```

Build produksi (aset masuk ke `public/build`):

```powershell
npm run build
```

Halaman Blade memuat aset melalui `@vite(['resources/css/app.css', 'resources/js/app.js'])`, sehingga **`npm run build` wajib dijalankan** sebelum menguji halaman tanpa Vite dev server.

## Menjalankan migration

```powershell
C:\laragon\bin\php\php-8.4.24-Win32-vs17-x64\php.exe artisan migrate
```

Cek status:

```powershell
C:\laragon\bin\php\php-8.4.24-Win32-vs17-x64\php.exe artisan migrate:status
```

Tahap ini memakai migration bawaan Laravel ditambah skema SAPA JIWA (kelas, roster, kode aktivasi, keluhan, percakapan, assignment, pesan, lampiran, visibilitas, pengumuman, notifikasi, privasi, audit, deletion ledger). Rincian tabel, constraint, indeks, dan strategi penghapusan ada di [`docs/database.md`](docs/database.md).

Mengisi database dengan data sintetis:

```powershell
C:\laragon\bin\php\php-8.4.24-Win32-vs17-x64\php.exe migrate:fresh --seed
```

> `migrate:fresh` **menghapus seluruh tabel**. Jangan dijalankan pada database yang berisi data penting.

Struktur data dan seeder tersedia; fitur keluhan dan chat belum dibangun.

### Akun demo (data sintetis)

| Peran | Email | Password |
|---|---|---|
| Pengelola Sistem | `admin@sapa-jiwa.test` | `DemoPassword!2026` |
| Guru BK | `bk.satu@sapa-jiwa.test` | `DemoPassword!2026` |
| Guru BK | `bk.dua@sapa-jiwa.test` | `DemoPassword!2026` |
| Siswa | `siswa01@sapa-jiwa.test` … `siswa04@sapa-jiwa.test` | `DemoPassword!2026` |

Password demo hanya untuk pengembangan lokal, bukan kredensial nyata.

## Autentikasi dan hak akses

- Login/logout untuk tiga role: `/login`, `POST /logout`.
- Area terproteksi: `/siswa` (Siswa), `/counselor` (Guru BK), `/admin` (Pengelola Sistem).
- Middleware: `role`, `password.changed`, `privacy.consent`; `verified` untuk email.
- Policy per resource: `UserPolicy`, `StudentRosterPolicy`, `ComplaintPolicy`, `ConversationPolicy`, `MessagePolicy`.
- Sesi: idle 30 menit; batas absolut 12 jam (Siswa/Guru BK) dan 8 jam (Pengelola).
- Password minimal 15 karakter, maksimum 72 byte.
- Verifikasi email dan reset password memakai tautan email; pada lingkungan lokal tautan tercatat di `storage/logs/laravel.log`.
- Persetujuan privasi disimpan per versi kebijakan (`SAPA_PRIVACY_VERSION`, default `1.0`).

Rincian ada di [`docs/authentication.md`](docs/authentication.md).

## Data siswa dan registrasi

- **Pengelola Sistem**: `/admin/classes` (kelas dan tahun ajaran) dan `/admin/rosters` (roster siswa, impor CSV/XLSX dengan pratinjau).
- **Guru BK**: `/counselor/activation-codes` — kode aktivasi per kelas, berlaku 7 hari, kuota = jumlah siswa aktif kelas yang belum punya akun; kode baru mencabut kode sebelumnya.
- **Siswa**: `/register` — daftar dengan NIS roster + kode aktivasi, lalu verifikasi email.

Impor roster bersifat upsert, mencatat perpindahan kelas, dan tidak menghapus data yang tidak ada di berkas. Rincian ada di [`docs/registration.md`](docs/registration.md).

## Keluhan siswa

- **Siswa**: `/siswa/keluhan` — riwayat keluhan, `/siswa/keluhan/baru` — form perasaan (7 pilihan), kategori berwarna (5 kategori), isi keluhan, dan penanda prioritas.
- Keluhan bersifat immutable: tidak ada route ubah/hapus.
- Keluhan pertama membuat satu ruang percakapan permanen untuk siswa.
- **Guru BK**: `/counselor/keluhan` — semua keluhan dengan filter nama/NIS, kelas, kategori, dan prioritas.
- Siswa dapat menyembunyikan keluhan dari tampilan akunnya sendiri; Guru BK tetap melihatnya.

Rincian ada di [`docs/complaints.md`](docs/complaints.md).

## Percakapan dan chat real-time

- **Siswa**: `/siswa/percakapan` — memilih Guru BK saat pertama membuka chat, mengganti Guru BK kapan saja, riwayat penugasan.
- **Guru BK**: `/counselor/percakapan` — daftar siswa yang pernah ditugaskan, jumlah pesan belum dibaca.
- Akses pesan mengikuti periode penugasan: Guru BK baru tidak membaca pesan lama, Guru BK lama tidak membaca pesan setelah penugasan berakhir.
- Fitur: kirim pesan, edit (penanda "Diedit"), sembunyikan per akun, tanda terbaca, indikator online, dan lampiran privat (maks 5 berkas, 10 MB/berkas, 50 MB total).

Menjalankan real-time (tiga terminal):

```powershell
# 1. WebSocket server
C:\laragon\bin\php\php-8.4.24-Win32-vs17-x64\php.exe artisan reverb:start

# 2. Web server
C:\laragon\bin\php\php-8.4.24-Win32-vs17-x64\php.exe artisan serve

# 3. Vite (hot reload) — atau `npm run build` untuk aset produksi
npm run dev
```

Konfigurasi WebSocket memakai `REVERB_*` dan `VITE_REVERB_*` di `.env`. Untuk produksi gunakan WSS (`REVERB_SCHEME=https`) dan `SESSION_SECURE_COOKIE=true`.

Rincian ada di [`docs/chat.md`](docs/chat.md), termasuk batasan keamanan lampiran: **pemindaian malware belum diintegrasikan** dan wajib ditambahkan sebelum produksi.

## Informasi pendukung

- **Pengumuman**: Guru BK membuat/mengubah/menghapus (`/counselor/pengumuman`); siswa membaca yang sudah terbit (`/siswa/pengumuman`).
- **Pesan motivasi**: dibuat Guru BK (`/counselor/motivasi`), dibaca siswa (`/siswa/motivasi`).
- **Notifikasi internal** (`/notifikasi`): keluhan baru, keluhan prioritas, dan pesan baru; isi selalu generik tanpa data privat.
- **Bantuan** (`/bantuan`): panduan keadaan mendesak dan kontak sekolah.

Rincian ada di [`docs/information.md`](docs/information.md).

## Dashboard dan laporan

- Dashboard Guru BK (`/counselor`): total siswa, total keluhan, keluhan prioritas, pesan belum dibaca, statistik kategori dan perasaan.
- Filter keluhan: nama/NIS, kelas, kategori, prioritas, dan rentang tanggal.
- Laporan agregat (`/counselor/laporan`) diekspor ke **CSV** dan **XLSX**.
- Laporan individu per siswa ditampilkan sebagai halaman siap cetak (Cetak/Simpan PDF dari browser).
- Setiap ekspor dan pembukaan laporan individu dicatat di audit.

Rincian ada di [`docs/reports.md`](docs/reports.md).

## Keamanan dan operasional

- **Audit log**: `/admin/audit` (Pengelola) + `/admin/audit/ledger`; audit bersifat append-only.
- **Penghapusan data siswa**: Guru BK menghapus permanen dari detail siswa (konfirmasi NIS + centang), tercatat di audit dan deletion ledger; roster sekolah tetap.
- **Retensi**: siswa lulus otomatis dinonaktifkan; setelah satu tahun Guru BK menerima notifikasi (keputusan hapus tetap manual).
- **Backup**: `php artisan sapa:backup` (database + lampiran), `sapa:backup:list`, `sapa:restore <file> --force` (destruktif). Terjadwal harian 01:00, retensi 30 hari, arsip bulanan 3 bulan.
- **Header keamanan**: nosniff, X-Frame-Options DENY, Referrer-Policy, Permissions-Policy; HSTS saat HTTPS di produksi.

Rincian dan daftar temuan wajib sebelum peluncuran ada di [`docs/security-report.md`](docs/security-report.md) dan [`docs/backup.md`](docs/backup.md).

## Deployment

Artefak siap pakai ada di `deploy/`:

- `deploy/nginx/sapa-jiwa.conf` — Nginx + proxy WebSocket.
- `deploy/systemd/` — Reverb, queue worker, scheduler (timer).
- `deploy/env.production.example` — contoh `.env` produksi.
- `Dockerfile`, `.dockerignore`, `render.yaml`, `deploy/render/` — demo publik di Render free tier (data sintetis; bukan produksi).

**Status produksi: belum dieksekusi.** Server/VPS, domain, akun email, dan persetujuan sekolah belum tersedia. Runbook lengkap (instalasi, HTTPS/WSS, backup off-site, monitoring, UAT, serah terima, rollback) ada di [`docs/deployment.md`](docs/deployment.md). Panduan demo Render ada di [`docs/deployment/10-render-demo.md`](docs/deployment/10-render-demo.md); demo tersebut tidak mengubah status kelayakan produksi.

## Menjalankan pengujian

```powershell
C:\laragon\bin\php\php-8.4.24-Win32-vs17-x64\php.exe artisan test
```

`phpunit.xml` diarahkan ke database pengujian `sapa_jiwa_test` dengan role `sapa_jiwa_app`; password diambil dari `.env`. Jangan mengisi data siswa asli ke database pengujian.

## Dokumen acuan

- [`PRD.md`](PRD.md): tujuan produk, ruang lingkup, kebutuhan dan aturan bisnis.
- [`AGENTS.md`](AGENTS.md): instruksi wajib untuk AI coding agent.
- [`docs/design.md`](docs/design.md): arsitektur dan keputusan desain teknis.
- [`docs/SRS.md`](docs/SRS.md): kebutuhan fungsional dan non-fungsional.
- [`docs/ERD.md`](docs/ERD.md): rancangan entitas, relasi, dan aturan integritas data.
- [`docs/database.md`](docs/database.md): struktur tabel, constraint, indeks, dan seeder yang sudah diimplementasikan.
- [`docs/authentication.md`](docs/authentication.md): alur login, role, policy, keamanan sesi, verifikasi email, reset password, dan persetujuan privasi.
- [`docs/registration.md`](docs/registration.md): pengelolaan kelas, impor roster CSV/XLSX, kode aktivasi, dan registrasi siswa.
- [docs/complaints.md](docs/complaints.md): pilihan perasaan, kategori berwarna, aturan keluhan, prioritas, dan hak akses Guru BK.
- [docs/chat.md](docs/chat.md): percakapan, penugasan Guru BK, chat real-time, read/unread, edit, dan lampiran privat.
- [docs/information.md](docs/information.md): pengumuman, pesan motivasi, notifikasi internal, dan halaman bantuan.
- [docs/reports.md](docs/reports.md): dashboard statistik, filter, laporan agregat CSV/XLSX, dan laporan individu.
- [docs/security-report.md](docs/security-report.md): hasil uji keamanan, temuan, dan daftar perbaikan sebelum peluncuran.
- [docs/backup.md](docs/backup.md): prosedur backup, retensi, dan restore.
- [docs/deployment.md](docs/deployment.md): runbook deployment, UAT, dan serah terima.
- [`docs/implementation-plan.md`](docs/implementation-plan.md): tahapan implementasi dan pengujian.
- [`docs/environment-report.md`](docs/environment-report.md): catatan kondisi lingkungan Tahap 1.

## Status pengerjaan

1. [x] Siapkan PHP, Composer, Node.js, PostgreSQL dan Git.
2. [x] Buat proyek Laravel dan konfigurasi koneksi PostgreSQL.
3. [ ] Implementasikan skema database dan otorisasi. — *skema database selesai (Tahap 3); policy/otorisasi belum.*
4. [x] Implementasikan autentikasi dan registrasi siswa.
5. [x] Implementasikan keluhan, penugasan BK, dan chat.
6. [x] Implementasikan pengumuman, motivasi, notifikasi, lampiran dan laporan.
7. [ ] Uji keamanan, performa, backup, pemulihan dan kesiapan sekolah. — *uji otomatis & backup selesai; load test 200 pengguna dan UAT browser belum.*
8. [ ] Deployment dan serah terima. — *artefak deployment siap (`deploy/`); belum dieksekusi karena server/domain belum tersedia.*

## Prinsip privasi

Jangan memasukkan data siswa sungguhan, NIS/NIK, keluhan, isi chat, password, token, atau kredensial server ke repository, prompt AI, issue publik, maupun contoh kode. Gunakan data sintetis untuk pengembangan dan pengujian.
