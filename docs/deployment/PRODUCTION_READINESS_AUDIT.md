# Audit Kesiapan Produksi (Production Readiness Audit) — SAPA JIWA

- **Tanggal Audit**: 26 November 2026
- **Lingkungan Pengujian**: Lingkungan pengembangan lokal (Windows, PHP 8.4.24, Node.js v24.21.0, PostgreSQL lokal, database pengujian terisolasi `sapa_jiwa_test`)
- **Ruang Lingkup**: Evaluasi menyeluruh berbasis pemeriksaan kode aktual, konfigurasi, migration, route, policy, dependency audit, build frontend, dan automated test suite (tanpa mengubah kode aplikasi, tanpa mengubah data produksi, tanpa melakukan deployment).
- **Status Akhir Kelayakan Produksi**: **FAIL / BELUM SIAP DEPLOYMENT PRODUKSI** (aplikasi inti fungsional dan teruji kuat pada 252 test, tetapi terdapat beberapa blocker keamanan, dependency CVE baru, kebijakan privasi `system_admin`, enkripsi/off-site backup, HTTPS/Nginx, UAT lapangan, dan informasi infrastruktur sekolah yang masih `BLOCKED`).

> **Legenda Status**:
> - **PASS**: Sudah memenuhi standar kesiapan produksi berdasarkan verifikasi kode/pengujian aktual.
> - **PARTIAL**: Baru sebagian terpenuhi; masih ada celah fungsional, keamanan, atau operasional.
> - **FAIL**: Belum memenuhi standar produksi atau ditemukan masalah yang harus diperbaiki sebelum go-live.
> - **BLOCKED**: Belum dapat diverifikasi karena memerlukan informasi, keputusan kebijakan, akun, atau akses server sekolah.

---

## 1. Ringkasan Kondisi Proyek

Secara arsitektural, aplikasi SAPA JIWA dibangun di atas **Laravel 13 (`v13.42.0`)**, **Blade + Tailwind CSS v4 + Alpine.js**, **PostgreSQL**, dan **Laravel Reverb (`v1.13.0`)**. Alur fungsional inti bagi tiga peran utama (Siswa, Guru BK, Pengelola Sistem) sudah berjalan solid dan terverifikasi melalui 252 pengujian fitur otomatis.

Namun, audit kode aktual menemukan **beberapa perbedaan penting** dibanding laporan kesiapan sebelumnya (14 November 2026), termasuk:
1. Fitur **Dashboard Pengelola Sistem** dan **Sistem Notifikasi Kendala Otomatis & Laporan Manual (System Alerts)** telah selesai diimplementasikan dan lulus pengujian.
2. Ditemukan **5 CVE keamanan baru** (dilaporkan 25 November 2026) pada 3 paket Symfony yang terpasang di `composer.lock`.
3. Ditemukan **kontradiksi otorisasi nyata** pada `ConversationPolicy`, `MessagePolicy`, dan `AttachmentPolicy`: akun `system_admin` secara teknis masih dapat mengunduh lampiran konseling privat melalui `GET /lampiran/{attachment}` dan berlangganan channel WebSocket `private-conversation.{id}` (yang menyiarkan isi pesan penuh), meskipun UI menyatakan konten konseling terpisah.
4. Perubahan kode terbaru masih berada di working tree Git (~103 berkas berubah/baru) dan belum di-commit atau diberi tag rilis.

### Ringkasan Status per Area

| No | Area Audit | Status | Ringkasan Temuan Aktual |
|---|---|---|---|
| 1 | Fitur Siswa | **PASS** | Registrasi kode aktivasi + NIS, keluhan immutable, chat 1 percakapan permanen, lampiran privat, pengumuman, notifikasi, profil, dan formulir *Laporkan Kendala* berjalan baik dan lulus test. |
| 2 | Fitur Guru BK | **PASS** | Dashboard analitik, daftar keluhan, pesan mendesak, percakapan terisolasi per periode assignment, kode aktivasi kelas (1 aktif/kelas, kuota terkunci), pengumuman, motivasi, laporan/ekspor, penghapusan siswa + Deletion Ledger, dan *Laporkan Kendala* lulus test. |
| 3 | Dashboard Pengelola Sistem | **PASS** | Shell operasional, ringkasan sistem, manajemen pengguna (Guru BK & siswa), kelas + detail, roster + impor CSV/XLSX, Audit Log, Deletion Ledger, Pusat Notifikasi Kendala, monitoring backup, dan tampilan pengaturan sistem berjalan baik. |
| 4 | Autentikasi & Otorisasi | **PARTIAL** | Login, verifikasi email `signed`, ganti password awal, kebijakan password 15 karakter (maks 72 byte), persetujuan privasi, session timeout idle/absolut, dan `LoginThrottle` progresif **PASS**; namun `system_admin` masih lolos policy pada unduh lampiran & WebSocket chat (`FAIL`), serta kegagalan login belum dicatat ke Audit Log. |
| 5 | Chat & Notifikasi | **PARTIAL** | Chat assignment-scoped, visibilitas per akun, notifikasi generik non-sensitif, dan fallback saat Reverb offline **PASS**; namun `POST /pesan/{conversation}` belum memakai rate limit `throttle`, dan Reverb `allowed_origins` masih wildcard `['*']`. |
| 6 | Sistem Kendala & Alert | **PASS** | Deteksi otomatis exception (5xx/DB/storage/backup/scheduler/Reverb), laporan manual Siswa & Guru BK anti-spoofing, 4 severity, 5 status, deduplikasi, sanitasi rahasia, realtime Reverb `private-admin.alerts`, dan Audit Log telah lulus 18 test khusus. |
| 7 | Audit Log | **PARTIAL** | Append-only dilindungi trigger PostgreSQL (`BEFORE UPDATE`/`BEFORE DELETE`), fitur pencarian/filter/diff lengkap **PASS**; tetapi belum menyimpan IP & User-Agent (**FAIL**), serta login gagal dan `sapa:restore` belum dicatat ke `audit_logs`. |
| 8 | Manajemen Data & Roster | **PASS** | Pemisahan roster resmi vs akun, impor CSV/XLSX upsert dengan preview + konfirmasi + riwayat pindah kelas, sinkronisasi status lulus, dan Deletion Ledger pseudonim berjalan konsisten. |
| 9 | Backup & Restore | **FAIL** | CLI `sapa:backup`, `sapa:backup:list`, `sapa:restore --force`, monitoring RPO 24 jam di Web UI, dan deteksi kegagalan `sapa:backup` ke System Alerts sudah ada; **tetapi** arsip backup belum terenkripsi, belum ada salinan off-site, restore belum pernah diuji terisolasi, dan `sapa:restore` belum menulis Audit Log maupun alert kegagalan. |
| 10 | Pengaturan Sistem | **PARTIAL** | Halaman `GET /admin/settings` menyajikan konfigurasi server aktual secara jujur tanpa membocorkan secret; seluruh parameter masih read-only (belum ada penyimpanan konfigurasi operasional dinamis di database bila dibutuhkan). |
| 11 | Keamanan & Privasi Data | **FAIL** | Terdapat 5 CVE Symfony baru (`composer audit`), akses `system_admin` ke lampiran/WebSocket percakapan, tidak ada pemindaian malware (ClamAV), tidak ada CSP, `TRUSTED_PROXIES` default `*` bila tidak disetel, rute `storage/{path}` dari `serve => true`, dan konfigurasi Nginx contoh tanpa HTTPS/TLS. |
| 12 | Kesiapan Infrastruktur & Deployment | **BLOCKED** | Spesifikasi server sekolah, domain, sertifikat TLS, SMTP resmi, lokasi backup off-site, serta hasil UAT lapangan + persetujuan sekolah belum tersedia. |

---

## 2. Fitur yang Sudah Siap

Berdasarkan pemeriksaan kode sumber, policy, dan 252 pengujian otomatis (`1.163` asersi):

1. **Autentikasi & Siklus Akun** (`PASS`)
   - Registrasi mandiri siswa tervalidasi terhadap `student_rosters` (NIS + nama) dan kode aktivasi kelas yang di-hash dengan penguncian transaksi (`StudentRegistrationService`, `ActivationCodeService`).
   - Kebijakan password minimal 15 karakter dan penolakan eksplisit > 72 byte untuk mencegah silent truncation bcrypt (`app/Support/PasswordRules.php`).
   - Wajib verifikasi email (`signed` URL), wajib ganti password awal untuk akun Guru BK baru (`EnsurePasswordChanged`), dan wajib persetujuan kebijakan privasi (`EnsurePrivacyConsented`).
   - Rotasi session ID saat login & ganti password (sesi lain dihapus dari tabel `sessions`), idle timeout 30 menit, dan batas umur absolut 12 jam (siswa/Guru BK) serta 8 jam (Pengelola Sistem) melalui `EnforceSessionTimeout`.
   - Rate limit progresif berbasis email+IP (`LoginThrottle`: 5 percobaan/menit, kunci bertingkat 15/30/60 menit).
2. **Layanan Konseling Siswa & Guru BK** (`PASS`)
   - Keluhan siswa bersifat immutable (tidak ada update/delete) dengan penanda prioritas `is_urgent` terpisah dari kategori (`ComplaintService`, `ComplaintPolicy`).
   - Satu percakapan permanen per siswa dengan isolasi pesan berdasarkan periode `ConversationAssignment` (Guru BK baru tidak dapat membaca pesan periode Guru BK lama, dan sebaliknya).
   - Visibilitas per akun (`*_visibilities`) hanya menyembunyikan tampilan bagi akun bersangkutan tanpa menghapus sumber data.
   - Pengumuman, pesan motivasi publik tanpa data pribadi guru, laporan agregat & individu BK, ekspor laporan, dan penghapusan permanen data siswa yang menjaga roster induk serta menulis `deletion_ledger_entries` pseudonim (`StudentDeletionService`).
3. **Dashboard Pengelola Sistem** (`PASS`)
   - Overview sistem dengan pemeriksaan koneksi PDO nyata (`Database Terhubung`), status RPO backup aktual, dan ringkasan perhatian administratif.
   - Manajemen pengguna (pembuatan akun Guru BK, aktivasi/nonaktif akun dengan larangan menonaktifkan diri sendiri atau admin lain, proteksi anti-manipulasi role/NIP).
   - Manajemen kelas & detail siswa per kelas, manajemen roster + impor massal CSV/XLSX (preview -> confirm) dengan riwayat perpindahan kelas.
   - Penelusuran Audit Log (pencarian, filter kategori/role/aktor/aksi/hasil/tanggal, panel detail + diff sebelum/sesudah) dan penampil Deletion Ledger.
4. **Sistem Notifikasi Kendala Otomatis & Laporan Manual (System Alerts)** (`PASS`)
   - Deteksi otomatis exception backend (`bootstrap/app.php` -> `SystemAlertService`) dengan pengecualian error normal (validasi, 401, 403, 404, 429, CSRF).
   - Deteksi infrastruktur: kegagalan `sapa:backup` (tahap database & lampiran), `ScheduledTaskFailed`, kegagalan tulis penyimpanan lampiran (`AttachmentService`), dan kegagalan broadcast Reverb (`SafeBroadcast` dengan anti-rekursi).
   - Formulir *Laporkan Kendala* khusus Siswa & Guru BK (`/laporkan-kendala`) dengan proteksi anti-spoofing (`prohibited` pada field identitas/role/severity/source) dan `throttle:10,5`.
   - Deduplikasi kejadian identik dalam jendela waktu (`SAPA_ALERT_DEDUP_MINUTES`), fail-safe guard, sanitasi rahasia & sensor penuh pesan exception pada rute konseling sensitif (`AlertSanitizer`).
   - Realtime broadcast melalui `PrivateChannel('admin.alerts')` khusus `system_admin` aktif + lonceng topbar, dropdown, toast non-intrusif, dan Pusat Notifikasi Kendala (`/admin/kendala`) dengan 5 status penanganan yang seluruhnya tercatat di `audit_logs`.

---

## 3. Fitur yang Belum Siap

| Fitur / Komponen | Status | Kekurangan Aktual pada Kode/Konfigurasi |
|---|---|---|
| Pemisahan Privasi `system_admin` di Level Policy/Channel | **FAIL** | `ConversationPolicy::view()`, `MessagePolicy::view()`, `AttachmentPolicy::download()`, dan `ComplaintPolicy::view()` masih mengembalikan `true` untuk `system_admin`. Akibatnya admin dapat mengunduh lampiran konseling via `GET /lampiran/{attachment}` dan terotorisasi pada WebSocket `private-conversation.{id}` (event `MessageSent` membawa isi chat penuh). |
| Pembaruan Keamanan Dependency (Symfony) | **FAIL** | `composer audit` mendeteksi 5 CVE baru pada `symfony/http-kernel` (`v8.1.11`), `symfony/mailer` (`v8.1.10`), dan `symfony/routing` (`v8.1.11`). Wajib upgrade ke `>= v8.1.12`. |
| Pemindaian Malware Lampiran | **FAIL** | `AttachmentService::storeFor()` meng-hardcode `scan_status = 'clean'` tanpa integrasi antivirus (ClamAV) meski komentar kode menyatakan wajib sebelum produksi. |
| Enkripsi Backup, Off-Site Copy & Uji Restore | **FAIL** | `BackupDatabase` menghasilkan `.dump` dan `.zip` tak terenkripsi di disk lokal yang sama; `RestoreBackup` belum pernah diuji pada DB terisolasi, tidak menulis `audit_logs`, dan tidak mengirim alert bila restore gagal. |
| Audit Log IP, User-Agent & Login Gagal | **FAIL** | Tabel `audit_logs` dan `AuditLogger` tidak menyimpan alamat IP maupun User-Agent; percobaan login gagal / penguncian akun tidak tercatat di `audit_logs`. |
| Konfigurasi Transport HTTPS, CSP & Reverb Origin | **FAIL** | `deploy/nginx/sapa-jiwa.conf` hanya mendengar port 80 (tanpa TLS/443, tanpa redirect HTTPS, tanpa `fastcgi_param HTTPS on`); CSP belum diimplementasikan di `SecurityHeaders`; `config/reverb.php` mengizinkan `allowed_origins => ['*']` dan rate limiting Reverb mati. |
| Pengaturan Sistem Dinamis | **PARTIAL** | Halaman `/admin/settings` masih murni read-only dari `config/*` dan `.env`. |
| Integrasi Eksekusi Backup di Web UI | **PARTIAL** | Web UI baru menampilkan status/riwayat/log/kegagalan backup; pemicuan backup terenkripsi & verifikasi integritas masih CLI-only. |
| Notifikasi Kegagalan Backup Out-of-Band & Missed Schedule | **PARTIAL** | Kegagalan `sapa:backup` sudah memicu `system_alerts` + `notifications` + Reverb; namun belum ada kanal eksternal (email/webhook) saat DB down dan belum ada deteksi aktif bila cron/scheduler mati total (missed run). |
| Rate Limiting Endpoint Chat, Keluhan & Impor | **PARTIAL** | `POST /pesan/{conversation}`, `POST /siswa/keluhan`, dan `POST /admin/rosters/import/confirm` belum memiliki middleware `throttle`. |
| Kebersihan Repository & Artefak Build | **FAIL** | ~103 berkas perubahan belum di-commit/tag; artefak `public/build/assets/app-CmK9VotD.js` menanamkan `127.0.0.1` dari `.env` lokal; `storage/logs/laravel.log` sebesar 2,54 MB masih berisi log dev; terdapat berkas tak terpakai (`logo sekolah.png` di root, subdirektori `SAPA-JIWA/`). |
| Integrasi SMTP Nyata & UAT Lapangan | **BLOCKED** | `MAIL_MAILER` lokal masih `log`; akun SMTP sekolah belum tersedia; UAT lapangan dan persetujuan privasi sekolah belum dilaksanakan. |

---

## 4. Hasil Pemeriksaan Empat Temuan Sebelumnya

Pemeriksaan dilakukan langsung pada migration, model, service, controller, command, route, dan view.

### Temuan 1: Audit Log belum menyimpan IP dan User-Agent
- **Status**: **FAIL** (Benar belum selesai — 0% diimplementasikan).
- **Apakah sebagian sudah diimplementasikan?**: Belum sama sekali.
- **File & komponen terkait**:
  - `database/migrations/2026_11_11_000008_create_governance_tables.php` (baris 30–85): tabel `audit_logs` hanya memiliki kolom `audit_log_id`, `actor_user_id`, `occurred_at`, `action`, `target_type`, `target_id`, `result`, `metadata`. **Catatan teknis penting**: fungsi trigger PostgreSQL `audit_logs_prevent_mutation()` mendaftar setiap kolom secara eksplisit dalam klausa `IF TG_OP = 'UPDATE' ...`, sehingga penambahan kolom `ip_address` dan `user_agent` wajib ikut memperbarui fungsi trigger tersebut agar anonymization saat hapus akun tetap berjalan.
  - `app/Models/AuditLog.php`: tidak ada kolom `ip_address`/`user_agent` di `$fillable`.
  - `app/Services/AuditLogger.php`: metode `log()` tidak membaca `request()->ip()` maupun `request()->userAgent()`.
  - `app/Services/AuditPresenter.php` & `resources/views/admin/audit/index.blade.php`: panel detail hanya menampilkan `metadata`, belum menampilkan IP/User-Agent.
- **Risiko jika dibawa ke produksi**: Saat terjadi insiden keamanan (pengambilalihan akun, penyalahgunaan akses Pengelola/Guru BK, atau perubahan roster mencurigakan), administrator tidak memiliki jejak asal jaringan maupun perangkat/browser untuk investigasi forensik.
- **Rekomendasi penyelesaian**:
  1. Buat migration baru untuk menambah kolom `ip_address` (`string(45)`, nullable) dan `user_agent` (`string(512)`, nullable) pada `audit_logs`, sekaligus perbarui fungsi trigger PostgreSQL `audit_logs_prevent_mutation()` agar tetap menjaga immutability kedua kolom baru.
  2. Perbarui `AuditLogger::log()` untuk menangkap IP (menghormati `TRUSTED_PROXIES` yang aman) dan User-Agent yang dipangkas aman saat dijalankan dari konteks HTTP (dan `null`/`cli` saat dari Artisan).
  3. Tambahkan pencatatan `auth.login_failed` dan `auth.lockout` pada `AuthenticatedSessionController` (tanpa mencatat password).
  4. Tampilkan IP dan ringkasan User-Agent di panel detail Audit Log sesuai kebijakan privasi sekolah.

### Temuan 2: Backup/restore belum terintegrasi ke Web UI
- **Status**: **PARTIAL** (Monitoring sudah terintegrasi ke Web UI; eksekusi backup/restore masih CLI-only).
- **Apakah sebagian sudah diimplementasikan?**: Ya, sisi pemantauan sudah tersedia.
  - `app/Http/Controllers/Admin/BackupController.php`, `app/Services/BackupStatusService.php`, dan `resources/views/admin/backup/index.blade.php` sudah menampilkan status RPO 24 jam, daftar berkas `.dump` dan `.zip` aktual (harian & bulanan), 30 baris terakhir `storage/logs/backup.log`, daftar notifikasi kegagalan backup dari `system_alerts`, jumlah entri Deletion Ledger, riwayat audit `backup.*`/`restore.*`, serta panduan SOP restore.
  - Namun eksekusi `sapa:backup` (`app/Console/Commands/BackupDatabase.php`) dan `sapa:restore --force` (`app/Console/Commands/RestoreBackup.php`) hanya tersedia melalui CLI Artisan (tidak ada endpoint POST/download di Web UI).
- **File & komponen terkait**:
  - `app/Http/Controllers/Admin/BackupController.php`
  - `app/Services/BackupStatusService.php`
  - `app/Console/Commands/BackupDatabase.php`, `app/Console/Commands/RestoreBackup.php`, `app/Console/Commands/ListBackups.php`
  - `resources/views/admin/backup/index.blade.php`
  - `routes/web.php` (hanya `GET admin/backup`)
- **Risiko jika dibawa ke produksi**:
  - **Restore** via Web UI justru berisiko sangat tinggi (destruktif, memerlukan penghentian PHP-FPM/Reverb/scheduler dan penerapan ulang Deletion Ledger), sehingga **restore tetap sangat disarankan tetap CLI-only** sesuai SOP.
  - Risiko aktual di produksi adalah: (a) berkas backup yang dihasilkan belum dienkripsi dan hanya berada di disk lokal yang sama, (b) Pengelola Sistem belum dapat memicu backup on-demand secara aman (mis. pra-pembaruan) tanpa akses SSH, dan (c) `sapa:backup` sukses serta `sapa:restore` belum menulis catatan permanen ke `audit_logs`.
- **Rekomendasi penyelesaian**:
  1. Pertahankan **restore sebagai CLI-only** demi keamanan, tetapi lengkapi `sapa:restore` agar mencatat audit log (`restore.completed`/`restore.failed`) dan membuat backup pre-restore otomatis serta validasi checksum.
  2. Tambahkan enkripsi arsip backup (mis. `age`/GPG) dan skrip sinkronisasi off-site pada lapisan backup sebelum produksi.
  3. (Opsional sesuai kebutuhan operasional sekolah) Tambahkan tombol **"Jalankan Backup Manual"** yang aman di Web UI via queue/lock agar tidak timeout pada HTTP, disertai konfirmasi password admin dan pencatatan Audit Log (`backup.triggered`).

### Temuan 3: Pengaturan sistem masih read-only
- **Status**: **PARTIAL** (Halaman konfigurasi read-only sudah lengkap dan jujur; belum ada mekanisme ubah pengaturan di backend/DB).
- **Apakah sebagian sudah diimplementasikan?**: Ya, tampilan read-only seluruh parameter keamanan, privasi, runtime non-sensitif, dan jadwal scheduler sudah diimplementasikan.
- **File & komponen terkait**:
  - `app/Http/Controllers/Admin/SystemSettingsController.php` (hanya metode `index()`)
  - `resources/views/admin/settings/index.blade.php`
  - `routes/web.php` (hanya `GET admin/settings`)
  - `config/sapa.php`, `config/session.php`
- **Risiko jika dibawa ke produksi**:
  - Risiko keamanan justru **rendah** jika parameter infrastruktur (`APP_ENV`, `APP_DEBUG`, DB/SMTP/Reverb secret, `SESSION_SECURE_COOKIE`) tetap read-only berbasis `.env` server.
  - Risiko operasional bersifat **sedang**: bila sekolah perlu menaikkan versi kebijakan privasi (`privacy_policy_version`), mengubah masa berlaku kode aktivasi (`activation_code.ttl_days`), jendela deduplikasi alert (`alerts.dedup_window_minutes`), atau informasi kontak operasional sekolah, saat ini perubahan selalu memerlukan akses SSH/edit `.env` + `config:cache`.
- **Rekomendasi penyelesaian**:
  1. Pertahankan seluruh parameter keamanan/infrastruktur kritis tetap dikendalikan oleh `.env` server (read-only di UI).
  2. Jika sekolah memerlukan fleksibilitas operasional dari dashboard, buat tabel `system_settings` khusus untuk daftar putih parameter non-kritis (mis. `privacy_policy_version`, `activation_code.ttl_days`, `alerts.dedup_window_minutes`, teks kontak darurat/kebijakan sekolah) lengkap dengan validasi ketat, konfirmasi, dan Audit Log (`settings.updated`) berisi diff sebelum/sesudah.

### Temuan 4: Notifikasi kegagalan backup belum tersedia
- **Status**: **PARTIAL** (**Koreksi penting terhadap laporan lama**: mekanisme notifikasi kegagalan backup internal **SUDAH diimplementasikan** pada kode saat ini, namun belum lengkap untuk skenario kegagalan total/eksternal).
- **Apakah sebagian sudah diimplementasikan?**: **Ya, sebagian besar sudah berjalan dan teruji!**
  - Di `app/Console/Commands/BackupDatabase.php` (baris 69–103): saat `pg_dump` gagal atau `archiveAttachments()` melempar exception, perintah menulis baris `backup gagal` tersanitasi (tanpa `PGPASSWORD`) ke `storage/logs/backup.log` dan memanggil `SystemAlertService::recordBackupFailure()`.
  - `SystemAlertService::recordBackupFailure()` membuat catatan `Critical` (tahap database) atau `High` (tahap lampiran) di `system_alerts`, membuat notifikasi internal untuk semua `system_admin` aktif melalui `NotificationService::systemAlertCreated()`, mencatat `alert.created` di `audit_logs`, dan menyiarkan event realtime `SystemAlertBroadcasted` ke `private-admin.alerts`.
  - `AppServiceProvider` (baris 25–35) juga menangkap event `ScheduledTaskFailed` dari Laravel Scheduler.
  - `Admin\BackupController` & `resources/views/admin/backup/index.blade.php` menampilkan daftar kegagalan backup aktual, dan pengujian otomatis `SystemAlertTest::test_backup_gagal_mencatat_log_dan_memicu_kendala_critical_serta_notifikasi_pengelola` **LULUS**.
- **Bagian yang masih belum selesai**:
  1. **Out-of-band alerting**: Jika server PostgreSQL sendiri mati saat backup berjalan, `SystemAlertService` melakukan fail-safe ke `laravel.log` sehingga tidak ada notifikasi keluar (email/SMTP atau webhook) yang mencapai admin saat web/DB down.
  2. **Deteksi jadwal terlewat (missed-schedule / dead-man's switch)**: Jika systemd timer / cron berhenti berjalan, `sapa:backup` tidak pernah dieksekusi sehingga tidak ada alert kegagalan yang tercipta secara aktif (hanya terlihat pasif di UI sebagai "Melebihi target RPO 24 jam").
  3. **Kegagalan `sapa:restore`**: `RestoreBackup.php` belum memanggil `SystemAlertService` atau `AuditLogger`.
- **Risiko jika dibawa ke produksi**: Kegagalan total database atau matinya scheduler server dapat tidak disadari segera apabila Pengelola Sistem tidak membuka dashboard secara berkala.
- **Rekomendasi penyelesaian**:
  1. Tambahkan pengiriman email darurat (saat SMTP produksi sudah aktif) atau webhook notifikasi untuk alert berlevel `Critical` (termasuk kegagalan backup & kegagalan koneksi DB).
  2. Tambahkan pemeriksaan terjadwal ringan atau health-check eksternal yang memicu alert bila berkas `.dump` terbaru berusia > 26 jam.
  3. Kaitkan `RestoreBackup.php` dengan `AuditLogger` dan `SystemAlertService`.

---

## 5. Hasil Audit Keamanan Produksi

*(Seluruh pemeriksaan dilakukan tanpa menampilkan nilai secret, password, token, atau data pribadi.)*

| No | Area Keamanan | Status | Bukti Aktual pada Kode & Konfigurasi |
|---|---|---|---|
| 1 | `APP_DEBUG` & `APP_ENV` | **PARTIAL** | `.env` lokal saat ini `APP_ENV=local`, `APP_DEBUG=true`, `LOG_LEVEL=debug`. `deploy/env.production.example` dan `Dockerfile` sudah benar (`APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=warning`). Wajib dipastikan server menggunakan acuan produksi, bukan `.env` lokal atau `.env.example`. |
| 2 | Pengelolaan Secret & `.env` | **PASS** (lokal) / **BLOCKED** (server) | `.gitignore` mengecualikan `.env` dan `.env.*` (kecuali `.env.example`). `git ls-files` memastikan `.env` dan `.env.db.local` tidak terlacak Git. Bundel `public/build/assets/*.js` tidak memuat `APP_KEY`, `DB_PASSWORD`, maupun `REVERB_APP_SECRET`. Catatan: berkas lokal `.env.db.local` ada di direktori kerja—jangan pernah ikut tersalin saat deployment manual. |
| 3 | Password Hashing & Kebijakan | **PASS** | Menggunakan hashing bcrypt default Laravel (`BCRYPT_ROUNDS=12` di `.env.example`). `PasswordRules` mewajibkan minimal 15 karakter dan menolak input > 72 byte (mencegah silent truncation). Ganti password memaksa rotasi sesi dan memutus semua sesi lain di tabel `sessions`. |
| 4 | Middleware & Role Authorization | **PARTIAL** | Seluruh 108 route diperiksa via `php artisan route:list -v`. Grup `/admin/*`, `/counselor/*`, `/siswa/*`, dan `/laporkan-kendala` menegakkan rantai `web -> auth -> verified -> password.changed -> privacy.consent -> role:*`. Namun 2 celah serius ditemukan: (a) rute bersama `/lampiran/{attachment}` dan channel broadcast `conversation.{id}` tidak memblokir `system_admin`, dan (b) `config/filesystems.php` menyalakan `'serve' => true` pada disk `local` yang mempublikasikan rute `GET/PUT storage/{path}`. |
| 5 | Perlindungan Data Siswa & Percakapan | **FAIL** | Isolasi antar-siswa dan antar-periode Guru BK (`ConversationAssignment`) berjalan ketat dan teruji. **Namun**, `ConversationPolicy::view()` (baris 23), `MessagePolicy::view()` (baris 19), `AttachmentPolicy::download()` (delegasi ke `MessagePolicy::view()`), dan `ComplaintPolicy::view()` (baris 25) masih mengizinkan `system_admin`. Karena `MessageSent` menyiarkan isi pesan penuh ke `private-conversation.{id}` dan `GET /lampiran/{attachment}` hanya memanggil `Gate::authorize('download', $attachment)`, **`system_admin` saat ini dapat mengunduh lampiran konseling privat dan menyadap WebSocket chat siswa**, bertentangan dengan pernyataan batas kewenangan pada dashboard admin. |
| 6 | Validasi Upload Attachment | **FAIL** | `AttachmentService` memvalidasi jumlah maks 5 berkas, 10 MB/berkas, 50 MB total, daftar putih ekstensi, deteksi MIME via `finfo`, magic-byte signature dasar (gambar/PDF/ZIP-Office), penyimpanan nama acak di disk privat (`storage/app/private`), dan header `X-Content-Type-Options: nosniff`. **Namun**, pemindaian malware (ClamAV) belum ada (`scan_status` di-hardcode `'clean'`), dan `'serve' => true` pada disk `local` sebaiknya dimatikan. |
| 7 | Proteksi Endpoint Sensitif & Rate Limit | **PARTIAL** | Login (`throttle:10,1` + `LoginThrottle` progresif), registrasi (`throttle:5,1`), lupa/reset password & verifikasi email (`throttle:6,1`), dan laporkan kendala (`throttle:10,5`) terlindungi. **Namun**, `POST /pesan/{conversation}`, `POST /siswa/keluhan`, dan `POST /admin/rosters/import/confirm` belum memiliki `throttle`. |
| 8 | Keamanan Database | **PARTIAL** | Menggunakan Eloquent/parameterized queries; `audit_logs` dilindungi trigger PostgreSQL `BEFORE UPDATE/DELETE`; `config/database.php` mendukung `sslmode` (`DB_SSLMODE`, default `prefer`). Namun hak akses akun DB produksi hak minimum (pemisahan user runtime vs user migration) belum dapat diverifikasi (`BLOCKED`) dan `DB_SSLMODE` tidak tercantum eksplisit di `deploy/env.production.example`. |
| 9 | Trusted Proxy, Cookie & HTTPS | **FAIL** | `bootstrap/app.php` baris 25 menyetel `$trustedProxies = env('TRUSTED_PROXIES', '*');` — berbahaya jika `TRUSTED_PROXIES` tidak didefinisikan di `.env` produksi karena header `X-Forwarded-For` dapat dipalsukan untuk melewati `LoginThrottle`. `deploy/nginx/sapa-jiwa.conf` belum memiliki blok TLS/443, pengalihan HTTP->HTTPS, maupun `fastcgi_param HTTPS`. `SecurityHeaders` belum menyertakan Content-Security-Policy (CSP). `.env.example` belum mencantumkan `SESSION_SECURE_COOKIE` dan menyetel `SESSION_ENCRYPT=false`. |
| 10 | Keamanan Reverb / WebSocket | **FAIL** | Channel privat `conversation.{id}`, `online.{id}`, dan `admin.alerts` melewati `/broadcasting/auth` dengan CSRF. Namun: (a) `config/reverb.php` baris 85 meng-hardcode `'allowed_origins' => ['*']`, (b) rate limiting Reverb nonaktif (`false`), (c) `system_admin` masih lolos otorisasi channel `conversation.{id}`, (d) `deploy/nginx/sapa-jiwa.conf` mengekspos `location /apps` ke jaringan publik, dan (e) bundel `public/build/assets/app-CmK9VotD.js` saat ini masih menanamkan `127.0.0.1` dari `.env` lokal. |
| 11 | Backup & Pemulihan Data | **FAIL** | Belum ada enkripsi arsip backup, belum ada penyalinan off-site otomatis, belum ada uji restore terisolasi, `sapa:restore` belum menulis Audit Log, dan direktori lokal masih menyimpan 4 berkas backup uji lama (11 Nov 2026). |
| 12 | Audit Aktivitas Administratif & Dependency | **FAIL** | Aksi CRUD admin & penanganan alert sudah tercatat di `audit_logs` append-only; **namun** IP/User-Agent dan login gagal belum dicatat, serta `composer audit` menemukan **5 CVE baru (25 Nov 2026)** pada `symfony/http-kernel`, `symfony/mailer`, dan `symfony/routing`. |
| 13 | XSS / Output Escaping | **PASS** | Pemindaian seluruh berkas `.blade.php` menghasilkan **0 penggunaan `{!! ... !!}`**; seluruh output menggunakan auto-escaping `{{ ... }}`. |

---

## 6. Hasil Pengujian Lengkap

Seluruh pemeriksaan dijalankan ulang secara aktual pada 26 November 2026 tanpa menyentuh database produksi (`phpunit.xml` menggunakan `APP_ENV=testing` dan database terpisah `sapa_jiwa_test`):

| Pemeriksaan | Perintah | Hasil Aktual | Status |
|---|---|---|---|
| Automated Feature & Unit Test | `php artisan test` | **252 test, 252 passed, 0 failed, 1.163 assertions** (durasi 56,97 detik) | **PASS** |
| PHP Syntax Check | `php -l` pada seluruh file `.php` di `app/`, `bootstrap/`, `config/`, `database/`, `routes/`, `tests/` | **179 berkas diperiksa, 0 syntax error** | **PASS** |
| Blade Raw Output Scan | Pencarian `{!!` pada seluruh `resources/views/**/*.blade.php` | **0 temuan** | **PASS** |
| Validasi Composer | `composer validate --strict` | `./composer.json is valid` | **PASS** |
| Audit Keamanan Dependency PHP | `composer audit --no-interaction` | **5 advisory CVE pada 3 paket**: `symfony/http-kernel` `v8.1.11` (`CVE-2026-133743`), `symfony/mailer` `v8.1.10` (`CVE-2026-133751`, `CVE-2026-133755`), `symfony/routing` `v8.1.11` (`CVE-2026-133746`, `CVE-2026-133754`) — seluruhnya ditambal di `>= v8.1.12` | **FAIL** |
| Audit Keamanan Dependency JS | `npm audit --omit=dev` | **0 vulnerabilities** | **PASS** |
| Build Frontend | `npm run build` (Vite v8.3.8) | Build berhasil (`657 ms`; `app-CswSBgVD.css` 214,63 KB, `app-CmK9VotD.js` 153,99 KB), **tetapi** artefak saat ini mengandung `127.0.0.1` dari `.env` lokal (`has_127=True`) — wajib build ulang dengan variabel produksi | **PARTIAL** |
| Status Migration (Read-Only) | `php artisan migrate:status` | **14 / 14 migration berstatus `Ran`** (Batch 1–3, termasuk `2026_11_26_000001_create_system_alerts_tables`) | **PASS** |
| Pemeriksaan Route & Middleware | `php artisan route:list -v` | **108 route terdaftar**; middleware auth/verified/password.changed/privacy.consent/role konsisten, tetapi rute `GET/PUT storage/{path}` ikut aktif akibat `'serve' => true` dan `/lampiran/{attachment}` tanpa restriksi role | **PARTIAL** |
| Pemeriksaan Scheduler | `php artisan schedule:list` | **2 tugas terjadwal**: `0 1 * * * sapa:backup` dan `0 7 * * * sapa:retention-notify` | **PASS** |
| Kebersihan Git & Log Lokal | `git status --short` & inspeksi `storage/logs` | ~103 berkas uncommitted (`72 M`, `31 ??`); `storage/logs/laravel.log` 2,54 MB; berkas liar `logo sekolah.png` di root dan folder `SAPA-JIWA/` terlacak | **FAIL** |

---

## 7. Risiko Kritis dan Tinggi

| ID | Tingkat | Status | Risiko & Bukti Aktual | Dampak Bisnis / Keamanan | Mitigasi Wajib |
|---|---|---|---|---|---|
| **RISK-01** | **KRITIS** | **FAIL** | **Konfigurasi Nginx tanpa HTTPS/TLS** (`deploy/nginx/sapa-jiwa.conf` hanya port 80, tanpa redirect 301 dan `fastcgi_param HTTPS`). | Password, cookie sesi, dan isi konseling sensitif siswa dapat disadap dalam jaringan sekolah/internet. | Tambahkan blok TLS 443 dengan sertifikat valid, redirect 80->443, `fastcgi_param HTTPS on`, dan HSTS. |
| **RISK-02** | **KRITIS** | **FAIL** | **5 CVE baru pada paket Symfony** (`symfony/http-kernel` `8.1.11`, `symfony/mailer` `8.1.10`, `symfony/routing` `8.1.11`), termasuk bypass TLS/STARTTLS pada Mailer (`CVE-2026-133751`, `CVE-2026-133755`) dan manipulasi host URL (`CVE-2026-133743`, `CVE-2026-133746`, `CVE-2026-133754`). | Risiko serangan MITM pada email verifikasi/reset password dan manipulasi tautan/host oleh header tak tepercaya. | Jalankan `composer update symfony/http-kernel symfony/mailer symfony/routing` ke `>= v8.1.12`, verifikasi `composer audit` bersih, dan jalankan ulang seluruh test. |
| **RISK-03** | **KRITIS** | **BLOCKED** | **UAT lapangan dan persetujuan privasi sekolah belum dilaksanakan** (belum ada penetapan kontak darurat, SOP siswa berisiko, dan persetujuan resmi sekolah). | Peluncuran layanan konseling siswa nyata tanpa tata kelola operasional/privasi berisiko hukum dan keselamatan siswa. | Laksanakan UAT terstruktur menggunakan instrumen `docs/uat/*` dan dapatkan persetujuan tertulis pihak sekolah sebelum go-live. |
| **RISK-04** | **TINGGI** | **FAIL** | **Akses `system_admin` ke lampiran privat & WebSocket percakapan** (`ConversationPolicy::view`, `MessagePolicy::view`, `AttachmentPolicy::download`, `ComplaintPolicy::view` mengembalikan `true` untuk `system_admin`). | Pengelola Sistem dapat mengunduh lampiran konseling siswa lewat `/lampiran/{attachment}` dan menyadap chat realtime lewat `private-conversation.{id}`, melanggar pemisahan privasi yang diklaim di UI. | Cabut izin `system_admin` pada `ConversationPolicy`, `MessagePolicy`, `AttachmentPolicy`, dan `ComplaintPolicy` (kecuali sekolah secara eksplisit menginginkan model berbeda), serta kunci rute `/lampiran/*` dan `/pesan/*` dengan `role:student,counselor`. |
| **RISK-05** | **TINGGI** | **FAIL** | **Backup belum terenkripsi, belum off-site, dan restore belum pernah diuji** (`BackupDatabase.php`, `RestoreBackup.php`). | Dump PostgreSQL berisi seluruh data konseling terbuka di disk yang sama; kegagalan disk menghapus aplikasi + backup sekaligus; prosedur restore belum terbukti berhasil. | Terapkan enkripsi arsip (`age`/GPG), sinkronisasi ke penyimpanan terpisah, dan lakukan uji restore pada DB terisolasi sebelum go-live. |
| **RISK-06** | **TINGGI** | **FAIL** | **Tidak ada pemindaian malware pada lampiran unggahan** (`AttachmentService.php` menandai semua berkas `'clean'`). | Pengguna dapat mengunggah dokumen berbahaya (PDF/Office/ZIP bermuatan malware) yang kemudian diunduh Guru BK atau siswa. | Integrasikan pemindaian antivirus (ClamAV `clamdscan`) pada alur unggah atau tetapkan status `quarantined` sampai dipindai worker. |
| **RISK-07** | **TINGGI** | **FAIL** | **`TRUSTED_PROXIES` default `'*'` di `bootstrap/app.php`** (bila variabel kosong/tidak disetel) dan **`allowed_origins => ['*']` di `config/reverb.php`**. | Penyerang dapat memalsukan header `X-Forwarded-For` untuk mem-bypass `LoginThrottle` / rate limiter, serta membuka koneksi WebSocket dari origin tak sah. | Ubah default `TRUSTED_PROXIES` menjadi `null`/kosong kecuali diisi eksplisit IP proxy tepercaya; jadikan `REVERB_ALLOWED_ORIGINS` berbasis env sesuai domain sekolah dan aktifkan rate limiting Reverb. |
| **RISK-08** | **TINGGI** | **FAIL** | **Artefak build frontend menanamkan `127.0.0.1`** & **~103 berkas belum di-commit/tag**. | Fitur realtime WebSocket gagal total di produksi jika artefak lokal ikut terdeploy; rilis tidak dapat diaudit atau di-rollback secara presisi tanpa commit & tag Git. | Bersihkan berkas liar, commit & tag rilis resmi, dan bangun ulang aset (`npm run build`) memakai environment produksi. |
| **RISK-09** | **TINGGI** | **FAIL** | **Audit Log belum mencatat IP, User-Agent, login gagal, dan aktivitas restore** (`audit_logs`, `AuditLogger`, `AuthenticatedSessionController`, `RestoreBackup`). | Jejak forensik tidak lengkap saat menyelidiki percobaan brute-force, akses tidak sah, atau pemulihan data darurat. | Tambah kolom `ip_address` & `user_agent` (+ update trigger PostgreSQL), catat `auth.login_failed`/`auth.lockout`, dan catat `restore.*`/`backup.completed`. |
| **RISK-10** | **SEDANG-TINGGI** | **PARTIAL** | **Rute `storage/{path}` aktif (`serve => true`), tidak ada CSP, `location /apps` terekspos di Nginx, serta endpoint chat/keluhan/impor tanpa `throttle`**. | Memperluas permukaan serangan (spam pesan/keluhan, XSS tanpa CSP, eksposur internal API Reverb). | Setel `'serve' => false` pada disk `local`, tambahkan `throttle` pada endpoint tulis chat/keluhan/impor, batasi `/apps` hanya internal bila Reverb & PHP satu host, dan susun CSP produksi. |

---

## 8. Kebutuhan Deployment & Informasi Server yang Belum Diketahui

### A. Kebutuhan Teknis yang Sudah Diketahui dari Kode

| Komponen | Spesifikasi yang Dibutuhkan Kode | Catatan Teknis |
|---|---|---|
| **Sistem Operasi** | Linux server LTS (mis. Ubuntu Server 22.04/24.04 LTS atau Debian 12 Bookworm) | Seluruh unit `systemd` dan konfigurasi Nginx di `deploy/` menargetkan Linux. |
| **Perangkat Keras (Estimasi Awal)** | Min. 2 vCPU, 4 GB RAM, 40 GB SSD terpisah dari ruang backup | Estimasi 1 sekolah menengah (belum diuji beban produksi nyata; tersedia skrip `tools/loadtest.mjs`). |
| **PHP & Ekstensi** | PHP **8.3+** (teruji pada **8.4.24**; `Dockerfile` memakai `php:8.4-fpm-bookworm`). Ekstensi wajib: `pdo_pgsql`, `pgsql`, `mbstring`, `openssl`, `fileinfo`, `zip`, `bcmath`, `intl`, `gd`, `xml`, `ctype`, `tokenizer`, `opcache`, `pcntl` (untuk Reverb). | `php.ini` wajib mengatur `upload_max_filesize >= 12M`, `post_max_size >= 55M`, `expose_php = Off`, `display_errors = Off`. |
| **PostgreSQL** | PostgreSQL **14+** (teruji lokal 17.x; `Dockerfile` memasang `postgresql-client-18`). Wajib tersedia `pg_dump` & `pg_restore` dengan versi mayor **sama atau lebih baru** dari server PostgreSQL. | Wajib mendukung PL/pgSQL (trigger `audit_logs_no_update`/`audit_logs_no_delete`) dan kolom `jsonb`. |
| **Web Server / Reverse Proxy** | Nginx + PHP-FPM (`deploy/nginx/sapa-jiwa.conf` sebagai dasar, perlu ditambah blok TLS 443 + `client_max_body_size 55M`). | Document root **wajib** `public/`. Blokir akses ke berkas tersembunyi (`location ~ /\.`). |
| **Node.js & Vite** | Node.js **22 atau 24** (`v24.21.0` lokal) hanya saat tahap build (`npm ci && npm run build`). | Tidak perlu dijalankan di runtime produksi. `VITE_REVERB_*` harus cocok dengan domain & HTTPS produksi saat build. |
| **Laravel Reverb (WebSocket)** | Proses daemon persisten (`php artisan reverb:start --host=127.0.0.1 --port=8080`) di belakang Nginx proxy `/app` dengan `Upgrade` WebSocket (`deploy/systemd/sapa-jiwa-reverb.service`). | Aplikasi memiliki fallback aman (`SafeBroadcast`) bila Reverb mati, tetapi fitur chat realtime dan toast alert Pengelola memerlukan Reverb aktif. |
| **Scheduler (Wajib)** | Cron `* * * * * php artisan schedule:run` atau `systemd` timer (`deploy/systemd/sapa-jiwa-scheduler.timer`). | Menjalankan `sapa:backup` (01:00) dan `sapa:retention-notify` (07:00). |
| **Queue Worker (Opsional / Kondisional)** | Unit `deploy/systemd/sapa-jiwa-queue.service` tersedia; saat ini semua event broadcast memakai `ShouldBroadcastNow` dan belum ada queued job berat. | Menjadi **wajib** jika pengiriman email SMTP, pemindaian ClamAV asinkron, atau pemicuan backup dari Web UI dimasukkan ke antrean (`QUEUE_CONNECTION=database`). |
| **Storage Lampiran Privat** | Disk persisten pada `storage/app/private/attachments` (bukan di `public/`, tidak memerlukan `storage:link`), izin tulis khusus user layanan (`www-data`/`sapa`). | Harus ikut ter-backup bersama database agar konsisten. |
| **Backup Terpisah (Off-Site)** | Penyimpanan terpisah dari disk aplikasi (NAS sekolah / server kedua / S3-compatible object storage) + enkripsi arsip (`age`/GPG) dengan kunci disimpan terpisah. | Wajib sebelum go-live (`RISK-05`). |
| **HTTPS & Domain** | Subdomain resmi sekolah + sertifikat TLS valid (mis. Let's Encrypt atau sertifikat institusi) dengan pembaruan otomatis. | Wajib untuk `SESSION_SECURE_COOKIE=true`, HSTS, dan WebSocket `wss://`. |
| **Docker (Opsi Deployment)** | `Dockerfile` multi-stage sudah tersedia (tetapi saat ini dikonfigurasi untuk demo Render: `supervisord` 1 container, `PORT=10000`, `SAPA_DEMO_SEED` opsional). | **Layak dipertimbangkan** bila IT sekolah sudah terbiasa dengan Docker Compose (memisahkan container `app`, `reverb`, `scheduler`, `nginx`, `postgres` + named volumes persisten). Namun untuk VPS/server sekolah tunggal konvensional, deployment native Linux (`Nginx + PHP-FPM + systemd + PostgreSQL`) lebih sederhana dirawat oleh tim IT sekolah. |

### B. Informasi yang Masih Harus Dikonfirmasi kepada IT Sekolah (`BLOCKED`)

*(Tidak diasumsikan; seluruh butir berikut berstatus **BLOCKED** sampai dikonfirmasi resmi oleh pihak sekolah/IT.)*

1. **Jenis & lokasi server**: Apakah menggunakan server fisik on-premise di sekolah, VM lokal, atau VPS cloud? Bagaimana konektivitas internet / IP publik / NAT / firewall sekolah?
2. **Spesifikasi perangkat keras & OS aktual**: CPU, RAM, kapasitas disk, partisi storage, versi OS yang diizinkan, serta akses SSH/sudo dan mekanisme pemeliharaan jarak jauh.
3. **Topologi akses pengguna**: Apakah aplikasi hanya diakses dari jaringan lokal (LAN/Wi-Fi sekolah) atau juga dari internet publik (rumah siswa)?
4. **Domain & sertifikat TLS**: Domain/subdomain resmi sekolah yang akan dipakai (mis. `sapajiwa.<domain-sekolah>`) dan apakah port 80/443 dapat dibuka untuk ACME/Let's Encrypt atau menggunakan sertifikat internal/Cloudflare Tunnel.
5. **Layanan Email (SMTP)**: Akun SMTP resmi sekolah/penyedia email (host, port, TLS, batas pengiriman harian, SPF/DKIM) untuk verifikasi email siswa dan reset password.
6. **Ketersediaan PostgreSQL & kebijakan akun DB**: Apakah PostgreSQL dipasang satu mesin atau server DB terpisah? Versi PostgreSQL yang disetujui? Kebijakan pemisahan akun DB runtime vs migrasi.
7. **Lokasi & kebijakan penyimpanan backup off-site**: Media/lokasi penyimpanan cadangan terpisah milik sekolah (NAS, Google Drive/S3 institusi, server cadangan), siapa pemegang kunci enkripsi backup, serta target RPO/RTO yang disepakati sekolah.
8. **Kebijakan privasi & tata kelola sekolah**:
   - Konfirmasi formal apakah Pengelola Sistem **mutlak dilarang** mengakses isi keluhan/chat/lampiran (konsisten dengan UI saat ini).
   - Kebijakan pencatatan IP & User-Agent pada Audit Log (apakah disimpan utuh atau di-mask sebagian).
   - Kontak darurat & SOP penanganan siswa berisiko (krisis) serta persetujuan versi awal Kebijakan Privasi (`v1.0`).
9. **Preferensi metode deployment**: Native Linux (`Nginx + PHP-FPM + systemd`) atau Docker Compose.

---

## 9. Daftar Pekerjaan yang Harus Dilakukan AI Agent

*(Menunggu arahan/persetujuan pengguna sebelum dieksekusi — belum ada perubahan kode dilakukan pada tahap audit ini.)*

1. **[KRITIS] Patch 5 CVE Symfony**: Perbarui `symfony/http-kernel`, `symfony/mailer`, dan `symfony/routing` ke `>= v8.1.12` via Composer, verifikasi `composer audit` 0 advisory, dan jalankan ulang seluruh test suite.
2. **[TINGGI] Tutup celah akses `system_admin` pada konten konseling**: Perketat `ConversationPolicy`, `MessagePolicy`, `AttachmentPolicy`, dan `ComplaintPolicy` agar `system_admin` tidak dapat mengunduh lampiran (`/lampiran/{attachment}`) maupun menyadap WebSocket `private-conversation.{id}` (dan tambahkan middleware `role:student,counselor` pada rute pesan/lampiran + regression test).
3. **[TINGGI] Perkeras keamanan transport, proxy, storage, dan Reverb**:
   - Ubah default `TRUSTED_PROXIES` pada `bootstrap/app.php` dari `'*'` menjadi kosong/aman kecuali diisi eksplisit di `.env`.
   - Jadikan `allowed_origins` pada `config/reverb.php` berbasis variabel env `REVERB_ALLOWED_ORIGINS` (bukan hardcoded `['*']`) dan aktifkan opsi rate limiting Reverb.
   - Ubah `'serve' => false` pada disk `local` di `config/filesystems.php` untuk menonaktifkan rute `GET/PUT storage/{path}`.
   - Tambahkan `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`, `TRUSTED_PROXIES`, `REVERB_ALLOWED_ORIGINS`, dan `DB_SSLMODE` pada template konfigurasi (`.env.example` / `deploy/env.production.example`).
   - Lengkapi `deploy/nginx/sapa-jiwa.conf` dengan blok HTTPS (443), pengalihan 301 HTTP->HTTPS, `fastcgi_param HTTPS on`, dan pembatasan akses `/apps`.
   - Susun middleware Content-Security-Policy (CSP) yang kompatibel dengan bundel Vite, Google Fonts/local fonts, Alpine.js, dan Reverb WSS.
4. **[TINGGI] Lengkapi Audit Log (Temuan 1) & Audit Keamanan**:
   - Migration penambahan `ip_address` & `user_agent` pada `audit_logs` + pembaruan trigger PostgreSQL `audit_logs_prevent_mutation()`.
   - Update `AuditLogger`, `AuditPresenter`, dan view `admin/audit/index.blade.php`.
   - Catat `auth.login_failed` / `auth.lockout` di `AuthenticatedSessionController` dan `backup.completed` / `restore.completed` / `restore.failed` + alert kegagalan di `BackupDatabase` & `RestoreBackup`.
5. **[TINGGI] Perkuat Proteksi Endpoint & Lampiran**:
   - Tambahkan `throttle` pada `POST /pesan/{conversation}`, `POST /siswa/keluhan`, dan `POST /admin/rosters/import/confirm`.
   - Siapkan abstraksi/hook pemindaian malware ClamAV (`AttachmentService` + konfigurasi `SAPA_CLAMAV_ENABLED`/`SAPA_CLAMAV_BINARY`) agar mudah diaktifkan pada server Linux produksi.
6. **[TINGGI] Lengkapi Ekosistem Backup & Alerting Out-of-Band (Temuan 2 & 4)**:
   - Tambahkan opsi enkripsi arsip (`age`/GPG) dan verifikasi checksum SHA-256 pada `sapa:backup`, serta dokumentasi/skrip sinkronisasi off-site.
   - Tambahkan perintah pemeriksaan RPO/missed-schedule (`sapa:backup:check`) dan kanal notifikasi email darurat (saat SMTP aktif) untuk alert `Critical`.
   - (Opsional jika disetujui) Tambahkan tombol pemicu backup on-demand di Web UI melalui antrean + konfirmasi password admin.
7. **[SEDANG] Pengaturan Operasional Dinamis Terbatas (Temuan 3 — Opsional)**:
   - Jika diinginkan pengelola proyek, tambahkan tabel `system_settings` dan UI edit hanya untuk parameter operasional non-rahasia (versi kebijakan privasi, TTL kode aktivasi, jendela deduplikasi alert) lengkap dengan Audit Log diff.
8. **[SEDANG] Kebersihan Repository & Docker Produksi (jika memilih Docker)**:
   - Hapus berkas liar (`logo sekolah.png` di root, evaluasi/bersihkan subdirektori `SAPA-JIWA/`).
   - Jika sekolah memilih Docker, buatkan `docker-compose.production.yml` terpisah dari `render.yaml` (dengan persistent volumes, PostgreSQL terpisah, Reverb, Scheduler, dan Nginx TLS).

---

## 10. Daftar Pekerjaan yang Harus Dilakukan Pengelola Proyek Secara Manual

1. **Koordinasi & Konfirmasi dengan IT Sekolah**: Mengumpulkan jawaban seluruh 9 butir pada Bagian 8.B (server, OS, jaringan, domain, TLS, SMTP, PostgreSQL, media backup off-site, dan metode deployment).
2. **Keputusan Tata Kelola & Privasi Sekolah**: Mendapatkan pengesahan resmi terkait batas kewenangan `system_admin`, kebijakan pencatatan IP/User-Agent, teks Kebijakan Privasi v1.0, kontak darurat, dan SOP penanganan kasus mendesak/berisiko.
3. **Pelaksanaan UAT Lapangan**: Melaksanakan uji penerimaan dengan perwakilan Siswa, Guru BK, dan Pengelola Sistem (menggunakan `docs/uat/*`) serta mendokumentasikan berita acara persetujuan.
4. **Provisioning Server & Infrastruktur**:
   - Menyiapkan server Linux, firewall (hanya buka 80/443 + SSH terbatas), PostgreSQL, Nginx, PHP-FPM 8.4, dan ClamAV (bila diaktifkan).
   - Membuat akun database PostgreSQL hak minimum (terpisah antara akun runtime aplikasi dan akun migration/DBA).
   - Menyiapkan domain/DNS dan menerbitkan sertifikat HTTPS/TLS (serta auto-renewal).
   - Menyiapkan akun SMTP resmi sekolah dan menguji keterkiriman email verifikasi & reset password.
5. **Manajemen Secret & Environment Produksi**:
   - Membuat `.env` produksi langsung di server (tidak pernah di-commit ke Git) dengan `APP_KEY` baru (`php artisan key:generate`), password DB kuat, `REVERB_APP_SECRET` acak, dan `APP_DEBUG=false`.
   - Tidak menyalin `storage/logs/laravel.log`, `.env.db.local`, atau backup uji lokal ke server produksi.
   - Tidak menjalankan `DemoDataSeeder` di server produksi; membuat akun Pengelola Sistem pertama secara aman dan mengimpor roster resmi sekolah.
6. **Penyiapan Backup Off-Site & Uji Restore Terisolasi**:
   - Menyiapkan lokasi penyimpanan cadangan terpisah dan menyimpan kunci dekripsi backup secara aman di luar server aplikasi.
   - Menjalankan simulasi backup terenkripsi -> restore ke database uji terisolasi -> verifikasi data & Deletion Ledger sebelum membuka akses pengguna.
7. **Version Control & Release Tagging**: Meninjau perubahan Git yang belum di-commit, melakukan commit terstruktur, dan membuat tag rilis (mis. `v1.0.0-rc1` -> `v1.0.0`).
8. **Smoke Test Pasca-Deployment**: Menjalankan checklist 16 bagian pada `docs/deployment/08-smoke-test.md` di server produksi sebelum diumumkan ke siswa.

---

## 11. Rekomendasi Urutan Pekerjaan Menuju Deployment

| Fase | Fokus Pekerjaan | Pelaksana Utama | Kriteria Selesai (Exit Criteria) |
|---|---|---|---|
| **Fase 1: Perbaikan Keamanan Kritis & Dependency** | Patch 5 CVE Symfony; cabut akses `system_admin` di policy chat/lampiran; perkeras `TRUSTED_PROXIES`, `reverb.php`, `filesystems.php` (`serve => false`), dan `throttle` endpoint tulis. | AI Agent | `composer audit` = 0 advisory; 0 celah akses lampiran/WS admin; seluruh test lulus. |
| **Fase 2: Penguatan Audit, Backup & Konfigurasi Produksi** | Tambah IP & User-Agent di `audit_logs` (+ update trigger PG), log login gagal & restore; siapkan enkripsi backup, check RPO, email alert `Critical`, konfigurasi Nginx HTTPS/TLS & CSP, hook ClamAV, dan opsional Web UI pengaturan/backup. | AI Agent | Seluruh 4 temuan tertutup sesuai keputusan; seluruh test + lint + build lulus. |
| **Fase 3: Kebersihan Repo & Release Candidate** | Bersihkan berkas liar (`logo sekolah.png`, `SAPA-JIWA/`), commit terstruktur, buat tag RC (`v1.0.0-rc1`). | Pengelola Proyek (+ AI Agent) | Working tree Git bersih dan bertag rilis. |
| **Fase 4: Konfirmasi Infrastruktur & UAT Lapangan** | Konfirmasi 9 butir ke IT sekolah; siapkan lingkungan staging/uji; jalankan UAT bersama Siswa, Guru BK, dan Pengelola; sahkan Kebijakan Privasi & SOP darurat. | Pengelola Proyek & Sekolah | Berita acara UAT & persetujuan tertulis sekolah ditandatangani. |
| **Fase 5: Provisioning Server & Uji Restore** | Siapkan server, PostgreSQL (user hak minimum), Nginx HTTPS, Reverb, Scheduler, SMTP, ClamAV, backup terenkripsi off-site; build frontend dengan `.env` produksi; jalankan **uji restore terisolasi**. | IT Sekolah & Pengelola Proyek | HTTPS/WSS aktif, bundel JS bebas `127.0.0.1`, email terkirim nyata, uji restore berhasil. |
| **Fase 6: Go-Live Terkendali & Smoke Test** | Jalankan `migrate --force`, buat akun admin awal & impor roster resmi (tanpa `DemoDataSeeder`), jalankan `docs/deployment/08-smoke-test.md`, pantau Pusat Notifikasi Kendala & Audit Log selama 7 hari pertama. | Pengelola Proyek & IT Sekolah | Seluruh 16 bagian smoke test `PASS` dan backup harian pertama terverifikasi off-site. |
