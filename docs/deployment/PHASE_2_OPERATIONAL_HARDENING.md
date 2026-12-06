# Laporan Implementasi Fase 2 — Penguatan Operasional SAPA JIWA

- **Tanggal Implementasi**: 26 November 2026
- **Dokumen Referensi**:
  - `docs/deployment/PRODUCTION_READINESS_AUDIT.md`
  - `docs/deployment/PHASE_1_SECURITY_IMPLEMENTATION.md`
- **Cakupan**: Penguatan operasional **Fase 2** pada Audit Log (IP & User-Agent + login gagal/lockout), Enkripsi & Integritas Backup (AES-256-GCM + SHA-256 + path terpisah + kontrak off-site), Integrasi Backup & Restore terkontrol pada Web UI, Notifikasi Kegagalan Operasional terdeduplikasi, dan Pengaturan Sistem Dinamis berbasis whitelist.
- **Lingkungan Pengujian**: Lingkungan lokal (Windows, PHP 8.4.24, OpenSSL `AES-256-GCM`, Node.js v24.21.0, database uji terisolasi `sapa_jiwa_test`). Tidak ada deployment produksi, tidak ada impor data siswa nyata, tidak ada penghapusan/reset database atau backup yang ada, dan tidak ada operasi Git destruktif.

> **Catatan Kejujuran Verifikasi**:
> Seluruh 270 *automated test* (1.389 *assertions*) memverifikasi logika aplikasi, trigger PostgreSQL, enkripsi/dekripsi, deteksi tampering, deduplikasi alert, otorisasi Web UI, dan validasi pengaturan pada lingkungan uji lokal. **Automated test tidak menggantikan verifikasi infrastruktur produksi**: penyimpanan *off-site* nyata (NAS/S3/server cadangan sekolah), *restore drill* terhadap database terisolasi pada server sekolah, pengiriman notifikasi *out-of-band* (SMTP saat database tidak aktif), serta pengelolaan kunci enkripsi di luar server aplikasi tetap berstatus **`BLOCKED`** hingga informasi dan infrastruktur server sekolah tersedia.

---

## Ringkasan Status per Area Fase 2

| No | Area Operasional | Status | Catatan Ringkas |
|---|---|---|---|
| 1 | Audit Log — IP, User-Agent, Login Gagal, & Trigger Append-Only | **PASS** | Kolom, trigger PostgreSQL, sanitasi rahasia, opsi masking IP, dan tampilan detail terverifikasi. |
| 2 | Mekanisme Backup & Enkripsi | **PASS** *(kode)* / **BLOCKED** *(kunci produksi)* | Enkripsi AEAD `AES-256-GCM` per chunk + SHA-256 + path terpisah + lock konkurensi teruji; pembuatan & penyimpanan aman `SAPA_BACKUP_ENCRYPTION_KEY` di luar server menunggu operasional server sekolah. |
| 3 | Penyimpanan Off-Site | **PARTIAL** *(driver)* / **BLOCKED** *(tujuan sekolah)* | Kontrak `BackupOffsiteStore` + driver `none`, `local_mount` (teruji otomatis), dan `s3` siap; destinasi off-site aktual menunggu spesifikasi IT sekolah. |
| 4 | Mekanisme Restore | **PARTIAL** *(guard & uji simulasi)* / **BLOCKED** *(drill nyata)* | Pre-flight verifikasi, kunci konkurensi, snapshot pra-restore, Audit Log, alert Critical, dan guard CLI/Web teruji lewat simulasi aman; restore nyata pada server sekolah belum dijalankan dan `SAPA_BACKUP_ALLOW_WEB_RESTORE` bernilai `false` secara default. |
| 5 | Integrasi Web UI Backup & Restore | **PASS** | Eksekusi backup on-demand, riwayat, status integritas/enkripsi/off-site, verifikasi arsip, dan form restore dengan konfirmasi ganda terlindungi `role:system_admin` + `throttle:admin-write`. |
| 6 | Sistem Notifikasi Operasional | **PASS** *(internal)* / **BLOCKED** *(out-of-band SMTP)* | Menggunakan ulang `SystemAlertService` + `NotificationService` + Reverb dengan deduplikasi untuk backup gagal, restore gagal, integritas gagal, jadwal terlewat, dan disk penuh; jalur email darurat menunggu SMTP sekolah. |
| 7 | Pengaturan Sistem Dinamis | **PASS** | 10 kunci operasional whitelist di `system_settings`, validasi batas aman, penolakan eksplisit kunci server/secret, fallback default, dan audit diff sebelum/sesudah. |

---

## 1. Implementasi Audit Log (`PASS`)

1. **Skema & Trigger PostgreSQL Append-Only**:
   - Migration `database/migrations/2026_11_26_000002_add_ip_and_user_agent_to_audit_logs.php` menambahkan kolom `ip_address` (`varchar(45)`, nullable), `user_agent` (`varchar(512)`, nullable), serta indeks komposit `audit_logs_ip_occurred_idx (ip_address, occurred_at)`.
   - Fungsi trigger `audit_logs_prevent_mutation()` diperbarui agar ikut mengunci `ip_address` dan `user_agent` dari segala perintah `UPDATE` maupun `DELETE`, sambil tetap mengizinkan `ON DELETE SET NULL` pada `actor_user_id` saat akun pengguna dihapus.
2. **Pencatatan IP, User-Agent, Proxy, & Sanitasi Metadata**:
   - `App\Services\AuditLogger` membaca alamat IP dari `$request->ip()` sehingga secara otomatis menghormati konfigurasi `TRUSTED_PROXIES` (hasil Fase 1 — default kosong, mencegah pemalsuan header `X-Forwarded-For`). Pada proses CLI murni (`app()->runningInConsole()` tanpa unit test HTTP), alamat loopback palsu tidak dicatat.
   - Opsi privasi `SAPA_AUDIT_MASK_IP` (`config('sapa.audit.mask_ip')`, default `false`) tersedia bila kebijakan sekolah mewajibkan penyamaran oktet terakhir IPv4 (`/24`) atau blok belakang IPv6 (`/48`). Kebijakan retensi tercatat di `SAPA_AUDIT_RETENTION_DAYS` (default `365`).
   - `user_agent` dibersihkan dari karakter kontrol dan dibatasi maksimal 512 karakter.
   - Sanitasi rekursif pada `metadata` menyensor kunci terlarang (`password`, `token`, `secret`, `cookie`, `authorization`, `content`, `body`, `message`, `encryption_key`, `dsn`, dll.) menjadi `[DISENSOR]` serta memotong pola token/credential via `AlertSanitizer::sanitizeText()` agar tidak membocorkan rahasia ataupun isi percakapan konseling.
3. **Cakupan Peristiwa Penting & Antarmuka Detail**:
   - `App\Http\Controllers\Auth\AuthenticatedSessionController` kini mencatat `auth.login_failed` (dengan `email_hash` SHA-256 terpotong dan alasan, tanpa password) serta `auth.lockout` ketika throttle terpicu, melengkapi pencatatan `auth.login`, `auth.logout`, mutasi akun/kelas/roster, backup, restore, dan pengaturan sistem.
   - `App\Services\AuditPresenter` menambahkan kategori `settings`, label aksi baru (`auth.login_failed`, `auth.lockout`, `backup.*`, `restore.*`, `settings.updated`), serta mengekspos `ip_address` dan `user_agent` pada payload detail.
   - `App\Http\Controllers\Admin\AuditController` menyertakan pencarian terhadap `ip_address` dan `user_agent`.
   - `resources/views/admin/audit/index.blade.php` menampilkan IP secara ringkas di baris tabel dan kartu penuh **"Asal Jaringan & Perangkat"** (IP + User-Agent) pada panel slide-over detail Audit Log.

---

## 2. Mekanisme Backup dan Enkripsi (`PASS` Kode / `BLOCKED` Kunci Produksi)

1. **Enkripsi Teruji (`App\Services\BackupCryptoService`)**:
   - Menggunakan **AES-256-GCM** melalui ekstensi PHP OpenSSL (`openssl_encrypt`/`openssl_decrypt`) dengan format streaming terautentikasi per *chunk* 4 MB (`SAPABKP1` header magic + version + nonce acak 12 byte per chunk + tag autentikasi 16 byte + *Additional Authenticated Data* berisi indeks chunk dan flag akhir EOF untuk mencegah pemotongan maupun penukaran urutan chunk).
   - Kunci 256-bit dibaca **eksklusif dari environment** (`SAPA_BACKUP_ENCRYPTION_KEY`, mendukung format `base64:...` seperti `php artisan key:generate --show` atau 64 karakter hex). Kunci **tidak pernah disimpan** di database, source code, log, maupun arsip backup.
   - Ketika `SAPA_BACKUP_REQUIRE_ENCRYPTION=true` (nilai produksi), proses backup **gagal secara aman** jika kunci tidak dikonfigurasi, dan berkas plaintext sementara (`.dump` / `.zip`) langsung dihapus setelah enkripsi selesai.
2. **Integritas File (SHA-256) & Lokasi Terpisah**:
   - Setiap arsip menghasilkan berkas pendamping `<nama>.sha256` berisi hash SHA-256; verifikasi integritas memeriksa kecocokan checksum sekaligus memverifikasi tag autentikasi dekripsi AES-256-GCM terhadap seluruh chunk tanpa meninggalkan plaintext di disk.
   - Lokasi penyimpanan mendukung direktori absolut di luar folder aplikasi melalui `SAPA_BACKUP_PATH` (contoh produksi: `/var/backups/sapa-jiwa`). Jika kosong pada pengembangan lokal, sistem jatuh kembali ke `storage/app/<SAPA_BACKUP_DIR>` dan menandai secara eksplisit bahwa penyimpanan belum terpisah dari folder aplikasi.
3. **Pelacakan Eksekusi & Kunci Konkurensi**:
   - Tabel `backup_runs` (model `App\Models\BackupRun`) mencatat jenis operasi (`backup`/`restore`), status (`running`/`completed`/`failed`), sumber pemicu (`cli`/`scheduler`/`web_ui`), aktor, nama & ukuran berkas DB/lampiran, hash SHA-256, status enkripsi & algoritma, status verifikasi checksum, status sinkronisasi off-site, ringkasan error tersanitasi, serta waktu mulai/selesai.
   - `App\Services\BackupManagerService` menggunakan kunci konkurensi eksklusif `Cache::lock('sapa:backup-restore-lock', 1800)` untuk mencegah dua proses backup/restore berjalan bersamaan.
   - Eksekusi `pg_dump` dan `pg_restore` menggunakan array argumen via `Illuminate\Support\Facades\Process` (tanpa shell interpolation) serta validasi nama berkas ketat (`basename` + regex whitelist) untuk mencegah *path traversal* maupun *command injection*.

---

## 3. Penyimpanan Off-Site (`PARTIAL` Implementasi / `BLOCKED` Infrastruktur Sekolah)

- Disediakan kontrak `App\Contracts\BackupOffsiteStore` beserta 3 implementasi jujur yang dapat dipilih melalui `SAPA_BACKUP_OFFSITE_DRIVER`:
  1. **`none` (`NullOffsiteStore`)**: Default bila infrastruktur off-site sekolah belum dikonfigurasi. Secara eksplisit melaporkan `not_configured` dan **tidak pernah berpura-pura sukses**.
  2. **`local_mount` (`LocalMountOffsiteStore`)**: Menyalin arsip terenkripsi + `.sha256` ke direktori *mount* jaringan terpisah (NAS / SMB / NFS / SFTP mount) yang ditetapkan pada `SAPA_BACKUP_OFFSITE_PATH`, lalu memverifikasi ulang ukuran & hash SHA-256 berkas tujuan pasca-salin. Sudah terverifikasi penuh pada automated test.
  3. **`s3` (`LaravelDiskOffsiteStore`)**: Mengunggah arsip + `.sha256` melalui Laravel Filesystem disk kompatibel S3 (`SAPA_BACKUP_OFFSITE_DISK` dan `SAPA_BACKUP_OFFSITE_PREFIX`, mis. MinIO atau S3 sekolah) dengan verifikasi keberadaan dan ukuran berkas pasca-unggah.
- Jika unggahan off-site gagal, status run ditandai `failed` pada kolom `offsite_status`, dicatat ke Audit Log, dan memicu `SystemAlert` operasional.
- **Status `BLOCKED`**: Belum terhubung ke NAS, server cadangan, atau bucket S3 nyata milik sekolah sampai IT sekolah menentukan lokasi dan kredensial resmi.

---

## 4. Mekanisme Restore (`PARTIAL` Guard & Simulasi / `BLOCKED` Drill Nyata)

1. **Alur Pengamanan Restore (`BackupManagerService::restoreFromBackup`)**:
   - Validasi nama berkas ketat (hanya berkas database `.dump` / `.dump.enc` di dalam direktori backup resmi).
   - Verifikasi *pre-flight* checksum SHA-256 dan validitas dekripsi AES-256-GCM **sebelum** menyentuh database.
   - Kunci konkurensi eksklusif `Cache::lock('sapa:backup-restore-lock', 1800)`.
   - Pembuatan *pre-restore safety snapshot* otomatis sebelum `pg_restore` dijalankan (terenkripsi bila kunci tersedia).
   - Dekripsi ke berkas sementara terisolasi yang wajib dihapus di blok `finally` baik saat sukses maupun gagal.
   - Seluruh upaya dicatat pada tabel `backup_runs`, `storage/logs/backup.log` (tersanitasi), dan `audit_logs` (`restore.started`, `restore.completed`, `restore.failed`, `restore.blocked`). Kegagalan restore otomatis memicu `SystemAlert` bertingkat **Critical**.
2. **Pembatasan Eksekusi Web UI vs CLI**:
   - Restore dari Web UI **diblokir secara default** (`SAPA_BACKUP_ALLOW_WEB_RESTORE=false`) karena menimpa database live di tengah sesi HTTP berisiko korupsi transaksi. Ketika dicoba dalam keadaan default, sistem tetap menjalankan validasi konfirmasi & verifikasi integritas arsip, menolak eksekusi secara aman, dan mencatat `restore.blocked` di Audit Log, sambil mengarahkan operator ke prosedur CLI resmi (`php artisan down` → `php artisan sapa:restore <file> --force` → `php artisan up`).
   - Bila sekolah secara sadar mengaktifkan `SAPA_BACKUP_ALLOW_WEB_RESTORE=true` pada jendela maintenance terkendali, Web UI tetap mewajibkan 3 lapis konfirmasi eksplisit (password akun Pengelola Sistem saat ini, frasa persis `RESTORE DATABASE`, dan centang kesiapan maintenance + audit Deletion Ledger).
- **Status `BLOCKED`**: Uji *restore drill* nyata menggunakan `pg_restore` terhadap salinan database PostgreSQL terisolasi pada server sekolah belum dilakukan (pengujian otomatis menggunakan `Process::fake()` agar tidak menyentuh ataupun menimpa database lokal/produksi).

---

## 5. Integrasi Web UI (`PASS`)

- **Rute Baru** (`routes/web.php`, seluruhnya di bawah `role:system_admin` + `throttle:admin-write` untuk aksi tulis):
  - `GET /admin/backup` (`admin.backup.index`)
  - `POST /admin/backup/run` (`admin.backup.run`) — menjalankan backup on-demand (DB + lampiran).
  - `POST /admin/backup/verify` (`admin.backup.verify`) — memverifikasi integritas SHA-256 & keterbacaan enkripsi AES-256-GCM.
  - `POST /admin/backup/restore` (`admin.backup.restore`) — antarmuka restore terkontrol dengan konfirmasi ganda.
- **Tampilan (`resources/views/admin/backup/index.blade.php`)**:
  - Kartu status operasional nyata: status backup terakhir, status enkripsi (`AES-256-GCM` vs belum dikonfigurasi), status lokasi penyimpanan (terpisah vs di dalam aplikasi) & persentase kapasitas disk, status sinkronisasi off-site, dan status kunci konkurensi.
  - Tabel riwayat eksekusi `backup_runs` (operasi, status, sumber pemicu, ukuran, enkripsi, checksum, off-site, dan ringkasan kegagalan tersanitasi) serta daftar berkas arsip dengan tombol **Verifikasi Integritas** per berkas.
  - Panel restore terkontrol dengan pemilihan berkas `.dump`/`.dump.enc` valid, peringatan eksplisit dampak penimpaan data & Deletion Ledger, serta panduan SOP CLI `php artisan sapa:restore`.

---

## 6. Sistem Notifikasi Operasional (`PASS` Internal / `BLOCKED` Out-of-Band)

- **Menggunakan Ulang Infrastruktur Eksisting** (tanpa tabel/controller notifikasi duplikat): seluruh peringatan operasional masuk ke `App\Services\SystemAlertService` → tabel `system_alerts` → `NotificationService` (notifikasi lonceng Pengelola Sistem) → broadcast realtime Reverb (`private-admin.alerts`) dengan *fingerprinting* dan jendela deduplikasi dinamis (`alerts_dedup_window_minutes`).
- **Jenis Kendala Operasional yang Dideteksi**:
  1. **Backup gagal** (`recordBackupFailure`, tingkat *Critical*).
  2. **Restore gagal** (`recordRestoreFailure`, tingkat *Critical*).
  3. **Verifikasi integritas / dekripsi backup gagal** (`recordBackupIntegrityFailure`, tingkat *High*).
  4. **Jadwal backup terlewat / belum pernah berjalan** (`recordMissedBackupSchedule`, tingkat *High*) — diperiksa setiap jam melalui command baru `php artisan sapa:ops:check` (`App\Console\Commands\CheckOperationalHealth`) di `routes/console.php`.
  5. **Kapasitas penyimpanan mendekati ambang penuh** (`recordStorageCapacityWarning`, tingkat *High*) — diperiksa pada setiap eksekusi backup dan setiap jam melalui `sapa:ops:check`.
- **Status `BLOCKED`**: Peringatan *out-of-band* (email SMTP / webhook eksternal ketika PostgreSQL atau aplikasi sendiri sedang down) masih menunggu konfigurasi server SMTP resmi sekolah.

---

## 7. Pengaturan Sistem Dinamis (`PASS`)

- **Penyimpanan & Layanan**: Tabel `system_settings` (model `App\Models\SystemSetting`) dikelola oleh `App\Services\SystemSettingsService` dengan cache aman dan *fallback* otomatis ke nilai default bila tabel belum dimigrasi atau nilai tidak valid.
- **Daftar 10 Pengaturan Operasional yang Diizinkan (*Whitelist*)**:
  1. `upload_max_file_mb` (1–10 MB, default `10`) — langsung dibaca oleh `AttachmentService::maxFileBytes()` (hard-cap 10 MB).
  2. `upload_max_files` (1–5 berkas, default `5`) — langsung dibaca oleh `AttachmentService::maxFiles()` (hard-cap 5 berkas).
  3. `backup_daily_retention_days` (7–365 hari, default `30`).
  4. `backup_monthly_retention_months` (1–24 bulan, default `3`).
  5. `backup_schedule_time` (`HH:MM`, default `01:00`) — dibaca oleh `routes/console.php` untuk `sapa:backup`.
  6. `backup_missed_threshold_hours` (6–168 jam, default `26`) — ambang deteksi `sapa:ops:check`.
  7. `backup_storage_warning_percent` (50–95%, default `85`) — ambang peringatan disk `sapa:ops:check`.
  8. `alerts_dedup_window_minutes` (5–180 menit, default `30`) — jendela deduplikasi `SystemAlertService`.
  9. `alerts_notify_missed_backup` (boolean, default `true`).
  10. `alerts_notify_storage_warning` (boolean, default `true`).
- **Pembatasan Keamanan & Audit**:
  - Endpoint `PUT /admin/settings` (`App\Http\Controllers\Admin\SystemSettingsController`) secara eksplisit menerapkan aturan validasi `prohibited` pada 15+ kunci sensitif server/environment (`app_key`, `app_env`, `app_debug`, `db_host`, `db_username`, `db_password`, `trusted_proxies`, `reverb_app_secret`, `backup_encryption_key`, `backup_path`, `backup_allow_web_restore`, `mail_password`, `aws_secret_access_key`, dll.) sehingga **tidak pernah mengedit `.env` ataupun menyentuh secret dari Web UI**.
  - Setiap perubahan tercatat di `audit_logs` (`action = settings.updated`, `target_type = system_settings`) lengkap dengan diff `old_<key>` dan `new_<key>`.
  - Halaman `resources/views/admin/settings/index.blade.php` memisahkan dengan jelas bagian **Pengaturan Operasional Dinamis** (termasuk keterangan efek langsung vs proses `schedule:run`) dari bagian **Konfigurasi Teknis Sistem (Read-Only)**.

---

## 8. Hasil Pengujian Lengkap

Seluruh verifikasi dijalankan pada lingkungan lokal setelah perubahan terakhir selesai:

| Pemeriksaan | Perintah | Hasil Aktual | Status |
|---|---|---|---|
| Automated Test Suite (`sapa_jiwa_test`) | `php artisan test` | **270 / 270 passed, 0 failed, 1.389 assertions** (`48,91s`), mencakup 10 skenario uji baru pada `PhaseTwoOperationalHardeningTest` dan seluruh 260 test sebelumnya | **PASS** |
| PHP Syntax Check | `php -l` seluruh file PHP (`app`, `bootstrap`, `config`, `database`, `routes`, `tests`) | **193 / 193 berkas lulus, 0 error** | **PASS** |
| Audit Dependency PHP | `composer audit --no-interaction` | `No security vulnerability advisories found.` (0 CVE) | **PASS** |
| Build Frontend | `npm run build` | Berhasil (`1.16s`, manifest + CSS/JS terbangun bersih) | **PASS** *(lokal)* / **PARTIAL** *(wajib rebuild produksi)* |
| Status Migrasi Database | `php artisan migrate:status` | **16 / 16 migration `Ran`** (Batch 1–4) | **PASS** |
| Verifikasi Jadwal Scheduler | `php artisan schedule:list` | 3 jadwal terdaftar: `sapa:backup` (`0 1 * * *`), `sapa:ops:check` (`0 * * * *`), `sapa:retention-notify` (`0 7 * * *`) | **PASS** |
| Verifikasi Route & Middleware | `php artisan route:list --path=admin/backup -v` & `--path=admin/settings -v` | 4 rute backup + 2 rute settings seluruhnya terlindungi `role:system_admin`, dan seluruh rute `POST`/`PUT` terlindungi `throttle:admin-write` | **PASS** |
| Verifikasi CLI Backup Dry-Run & List | `php artisan sapa:backup --dry-run` & `php artisan sapa:backup:list` | Keluaran akurat, menampilkan status enkripsi, lokasi folder, dan status off-site tanpa mengubah data | **PASS** |

---

## 9. File yang Berubah dan Ditambahkan

### File Baru (Ditambahkan pada Fase 2)
1. `database/migrations/2026_11_26_000002_add_ip_and_user_agent_to_audit_logs.php`
2. `database/migrations/2026_11_26_000003_create_backup_runs_and_system_settings_tables.php`
3. `app/Models/BackupRun.php`
4. `app/Models/SystemSetting.php`
5. `app/Contracts/BackupOffsiteStore.php`
6. `app/Services/Backup/NullOffsiteStore.php`
7. `app/Services/Backup/LocalMountOffsiteStore.php`
8. `app/Services/Backup/LaravelDiskOffsiteStore.php`
9. `app/Services/BackupCryptoService.php`
10. `app/Services/BackupManagerService.php`
11. `app/Services/SystemSettingsService.php`
12. `app/Console/Commands/CheckOperationalHealth.php`
13. `tests/Feature/Admin/PhaseTwoOperationalHardeningTest.php`
14. `docs/deployment/PHASE_2_OPERATIONAL_HARDENING.md`

### File Diubah (Dimodifikasi pada Fase 2)
1. `app/Models/AuditLog.php` — penambahan `ip_address` & `user_agent` ke `$fillable`.
2. `app/Services/AuditLogger.php` — pencatatan IP tepercaya, masking IP opsional, sanitasi User-Agent, dan penyensoran rekursif metadata sensitif.
3. `app/Services/AuditPresenter.php` — kategori `settings`, label aksi autentikasi/backup/restore/settings, dan payload detail IP/User-Agent.
4. `app/Http/Controllers/Auth/AuthenticatedSessionController.php` — pencatatan Audit Log `auth.login_failed` & `auth.lockout`.
5. `app/Http/Controllers/Admin/AuditController.php` — dukungan pencarian berdasarkan IP dan User-Agent.
6. `app/Http/Controllers/Admin/BackupController.php` — aksi `run`, `verify`, dan `restore` terkontrol dengan konfirmasi ganda.
7. `app/Http/Controllers/Admin/SystemSettingsController.php` — aksi `update` dengan validasi whitelist dan penolakan kunci server/secret.
8. `app/Services/AttachmentService.php` — pembacaan batas dinamis `upload_max_file_mb` dan `upload_max_files` dengan hard-cap aman.
9. `app/Services/BackupStatusService.php` — pembacaan path terpisah, arsip `.enc`/`.sha256`, riwayat `backup_runs`, kapasitas disk, off-site, dan status lock.
10. `app/Services/SystemAlertService.php` — jendela deduplikasi dinamis serta metode `recordRestoreFailure`, `recordBackupIntegrityFailure`, `recordMissedBackupSchedule`, dan `recordStorageCapacityWarning`.
11. `app/Console/Commands/BackupDatabase.php`, `RestoreBackup.php`, `ListBackups.php` — integrasi penuh dengan `BackupManagerService`, enkripsi, checksum, dan off-site.
12. `config/sapa.php` — penambahan konfigurasi `backup.*` dan `audit.*`.
13. `routes/web.php` — pendaftaran rute `POST admin/backup/{run,verify,restore}` dan `PUT admin/settings`.
14. `routes/console.php` — penjadwalan dinamis `sapa:backup` + pemeriksaan berkala `sapa:ops:check`.
15. `resources/views/admin/audit/index.blade.php` — tampilan IP dan User-Agent di daftar serta panel detail.
16. `resources/views/admin/backup/index.blade.php` — antarmuka backup on-demand, riwayat, verifikasi integritas, dan restore terkontrol.
17. `resources/views/admin/settings/index.blade.php` — formulir pengaturan operasional dinamis + kartu konfigurasi teknis read-only.
18. `.env.example`, `deploy/env.production.example`, dan `docs/ERD.md` — dokumentasi variabel environment Fase 2 dan pembaruan skema ERD.

---

## 10. Konfigurasi yang Masih Diperlukan

Variabel environment Fase 2 berikut telah didokumentasikan di `.env.example` dan `deploy/env.production.example` tanpa nilai rahasia, dan wajib dilengkapi saat penyiapan server sekolah:

| Variabel Environment | Nilai Default / Template | Kewajiban di Produksi |
|---|---|---|
| `SAPA_BACKUP_PATH` | `/var/backups/sapa-jiwa` | **Wajib** direktori absolut di luar folder aplikasi dengan izin ketat (`0700` milik user aplikasi/cron). |
| `SAPA_BACKUP_ENCRYPTION_KEY` | Kosong | **Wajib** diisi kunci 256-bit acak (`php artisan key:generate --show`) yang juga disimpan aman di *password manager* / brankas kunci terpisah dari server & arsip backup. |
| `SAPA_BACKUP_REQUIRE_ENCRYPTION` | `true` (produksi) | **Wajib `true`** di produksi agar backup plaintext ditolak. |
| `SAPA_BACKUP_ALLOW_WEB_RESTORE` | `false` | **Pertahankan `false`**; hanya ubah sementara bila disetujui SOP maintenance, atau gunakan CLI `php artisan sapa:restore`. |
| `SAPA_BACKUP_OFFSITE_DRIVER` | `none` | Ubah ke `local_mount` (NAS/NFS/SMB) atau `s3` (MinIO/S3 sekolah) sesuai infrastruktur. |
| `SAPA_BACKUP_OFFSITE_PATH` | Kosong | Wajib diisi bila `SAPA_BACKUP_OFFSITE_DRIVER=local_mount`. |
| `SAPA_BACKUP_OFFSITE_DISK` / `PREFIX` | `s3` / `sapa-jiwa-backups` | Wajib dilengkapi kredensial disk S3 (`AWS_*`) bila `SAPA_BACKUP_OFFSITE_DRIVER=s3`. |
| `SAPA_AUDIT_MASK_IP` | `false` | Set `true` bila kebijakan privasi sekolah mewajibkan penyamaran oktet terakhir IP di Audit Log. |
| `SAPA_AUDIT_RETENTION_DAYS` | `365` | Sesuaikan dengan kebijakan retensi audit sekolah (minimal 1 tahun). |

---

## 11. Risiko yang Belum Terselesaikan (Matriks `RISK-01` s.d. `RISK-10` Pasca-Fase 2)

| ID Risiko | Ringkasan Risiko | Status Pasca-Fase 2 | Penjelasan Status Aktual |
|---|---|---|---|
| **RISK-01** | Konfigurasi Nginx HTTPS/TLS & pengalihan 80→443 | **BLOCKED** *(template: PASS)* | Menunggu domain resmi & sertifikat TLS server sekolah. |
| **RISK-02** | 5 CVE paket Symfony | **PASS** | Tetap bersih (`v8.1.12`, `composer audit` = 0 advisory). |
| **RISK-03** | UAT lapangan & persetujuan privasi sekolah | **BLOCKED** | Menunggu uji coba lapangan bersama Siswa, Guru BK, Pengelola, dan persetujuan tertulis sekolah. |
| **RISK-04** | Privasi konseling (`system_admin` dilarang baca pesan/lampiran/WS) | **PASS** | Tetap terlindungi dan teruji (seluruh test Fase 1 lulus). |
| **RISK-05** | Enkripsi backup, off-site copy, dan uji restore | **PARTIAL** *(kode)* / **BLOCKED** *(infrastruktur & drill)* | Enkripsi AES-256-GCM, SHA-256, path terpisah, kontrak/driver off-site, dan guard restore sudah selesai; destinasi off-site nyata, kunci produksi terpisah, dan *restore drill* nyata pada server sekolah masih menunggu infrastruktur sekolah. |
| **RISK-06** | Pemindaian malware (ClamAV) pada unggahan lampiran | **FAIL / BLOCKED** | Belum terintegrasi; membutuhkan daemon `clamd` di server Linux sekolah dan hook pemindaian saat unggah lampiran. |
| **RISK-07** | `TRUSTED_PROXIES` & `REVERB_ALLOWED_ORIGINS` | **PASS** *(kode)* / **BLOCKED** *(nilai produksi)* | Menunggu topologi reverse proxy & domain resmi sekolah. |
| **RISK-08** | Artefak build lokal (`127.0.0.1`) & kebersihan commit/tag Git | **PARTIAL** | Perubahan lokal belum di-commit/tag; aset Vite produksi wajib di-build ulang menggunakan `.env` produksi dan berkas non-kode di root (`logo sekolah.png`, dll.) perlu dibersihkan sebelum rilis. |
| **RISK-09** | Audit Log IP, User-Agent, login gagal, dan audit backup/restore | **PASS** | Selesai penuh, trigger append-only terverifikasi, dan tercatat di detail UI. |
| **RISK-10** | Rute `storage.local`, rate limiting, isolasi `/apps`, dan CSP | **PARTIAL** | Hanya pengerasan lanjutan CSP (migrasi ke nonce + `@alpinejs/csp` + self-hosting font untuk menghilangkan `'unsafe-inline'`/`'unsafe-eval'`) yang masih tersisa sebagai peningkatan lanjutan. |

Selain itu, jalur **notifikasi darurat *out-of-band*** (email SMTP atau webhook eksternal ketika database PostgreSQL tidak dapat diakses) masih berstatus **`BLOCKED`** menunggu penyediaan layanan SMTP/alerting sekolah.

---

## 12. Kebutuhan yang Menunggu Informasi Server Sekolah (`BLOCKED`)

Daftar informasi dan prasyarat dari pihak sekolah / IT sekolah sebelum dapat melangkah ke uji deployment staging maupun produksi:

1. **Domain resmi HTTPS, sertifikat TLS, dan topologi reverse proxy** (`APP_URL`, `TRUSTED_PROXIES`, `REVERB_ALLOWED_ORIGINS`, `VITE_REVERB_HOST`, dan `deploy/nginx/sapa-jiwa.conf`).
2. **Lokasi penyimpanan backup terpisah & destinasi off-site resmi** (`SAPA_BACKUP_PATH`, pilihan `local_mount` NAS/NFS vs `s3`/MinIO, serta jadwal & penanggung jawab penyimpanan salinan kunci `SAPA_BACKUP_ENCRYPTION_KEY` di luar server aplikasi).
3. **Kredensial SMTP resmi sekolah** (`MAIL_*`) untuk verifikasi email, reset password, dan jalur notifikasi darurat *out-of-band*.
4. **Lingkungan staging/server uji terisolasi** untuk menjalankan **uji *restore drill* nyata** (`pg_restore` dari arsip `.dump.enc`), verifikasi cron scheduler (`* * * * * php artisan schedule:run`), queue worker, dan Reverb systemd/Supervisor.
5. **Konfirmasi instalasi ClamAV (`clamd`)** di server Linux sekolah untuk menutup `RISK-06` (pemindaian malware lampiran).
6. **Kebijakan privasi tertulis sekolah** mengenai masking IP Audit Log (`SAPA_AUDIT_MASK_IP`), periode retensi (`SAPA_AUDIT_RETENTION_DAYS`), dan jadwal pelaksanaan UAT lapangan (`RISK-03`).
