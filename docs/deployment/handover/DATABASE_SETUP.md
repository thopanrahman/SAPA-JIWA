# Panduan Penyiapan Database PostgreSQL & Migrasi — SAPA JIWA

Dokumen ini memandu **Administrator Server / Tim IT Sekolah** dalam menyiapkan PostgreSQL secara aman (prinsip hak akses minimum), menjalankan seluruh **17 file migrasi SAPA JIWA**, serta menyiapkan akun awal pada lingkungan **staging** maupun **produksi**.

> [!CAUTION]
> **Larangan Mutlak pada Database Produksi**:
> - **JANGAN** menjalankan `php artisan migrate:fresh`, `php artisan migrate:refresh`, `php artisan db:wipe`, atau `php artisan migrate:rollback` pada database yang berisi data nyata.
> - **JANGAN** menjalankan `DemoDataSeeder` pada database produksi (seeder tersebut hanya berisi data dummy `@sapa-jiwa.test` dan sandi contoh untuk staging/pengujian).
> - **JANGAN** menggunakan akun superuser (`postgres`) pada berkas `.env` aplikasi.

---

## 1. Pilihan Instalasi PostgreSQL pada Server Linux / aaPanel

SAPA JIWA memerlukan **PostgreSQL >= 14** (teruji penuh pada **PostgreSQL 17.11**) beserta biner `pg_dump` dan `pg_restore` dengan versi mayor yang sama atau lebih baru.

### Perbandingan Pemasangan di Lingkungan aaPanel

| Pendekatan | Kelebihan | Hal yang Perlu Diperhatikan |
|---|---|---|
| **Paket OS Resmi Ubuntu/Debian (Repositori PGDG) — *(Direkomendasikan)*** | Stabil di `systemd` (`postgresql.service`), pembaruan keamanan rutin via `apt`, `pg_dump`/`pg_restore` otomatis ada di `/usr/bin/`, tidak bergantung plugin panel. | Dikelola melalui terminal (`psql`, `systemctl`), bukan GUI aaPanel. |
| **PostgreSQL Manager di App Store aaPanel** | Dapat dipantau dari antarmuka aaPanel (localhost). | Lokasi biner berbeda (umumnya `/www/server/pgsql/bin/pg_dump` dan `/www/server/pgsql/bin/pg_restore`). Pastikan versi PostgreSQL >= 14 dan tulis path absolutnya pada `PG_DUMP_PATH` & `PG_RESTORE_PATH` di `.env`. |

### Langkah Instalasi PostgreSQL 16/17 via Paket OS (Ubuntu 22.04/24.04 LTS / Debian 12)

*(Lewati jika PostgreSQL >= 14 sudah terpasang di server.)*

- **Pelaksana**: Administrator Server.
- **Tujuan**: Memasang server PostgreSQL dan klien (`psql`, `pg_dump`, `pg_restore`).
- **Direktori**: Direktori mana saja (mis. `~`).
- **Pengguna / Hak Akses**: `root` atau akun dengan `sudo`.
- **Hasil yang Diharapkan**: Layanan `postgresql` berstatus `active (running)` dan `psql --version` menampilkan versi >= 14.

```bash
sudo apt update
sudo apt install -y postgresql postgresql-client
sudo systemctl enable --now postgresql
sudo systemctl status postgresql --no-pager
psql --version && pg_dump --version && pg_restore --version
```

---

## 2. Isolasi Jaringan PostgreSQL (Loopback Saja)

Pastikan PostgreSQL **hanya** menerima koneksi lokal (`127.0.0.1` / `localhost`) dan tidak terbuka ke jaringan luar.

- **Pelaksana**: Administrator Server.
- **Tujuan**: Memverifikasi PostgreSQL hanya mendengarkan pada `127.0.0.1:5432`.
- **Direktori**: Direktori mana saja.
- **Pengguna / Hak Akses**: `root` / `sudo`.
- **Hasil yang Diharapkan**: `listen_addresses` bernilai `'localhost'` dan `ss -ltnp` hanya menampilkan `127.0.0.1:5432` (bukan `0.0.0.0:5432` atau `*:5432`).

```bash
sudo -u postgres psql -c "SHOW listen_addresses;"
sudo ss -ltnp | grep 5432
```

Jika ternyata PostgreSQL mendengar pada `*` atau `0.0.0.0`, edit `/etc/postgresql/<versi>/main/postgresql.conf` agar `listen_addresses = 'localhost'`, pastikan `pg_hba.conf` memakai metode `scram-sha-256` untuk `127.0.0.1/32` dan `::1/128`, lalu restart `sudo systemctl restart postgresql`.

---

## 3. Pembuatan Database dan Role Hak Minimum (Kompatibel PostgreSQL 15/16/17+)

SAPA JIWA memisahkan dua akun PostgreSQL non-superuser:
1. **`sapa_jiwa_migrate`**: Pemilik database/skema, digunakan **hanya** saat menjalankan `php artisan migrate --force` dan saat operasi pemulihan darurat `php artisan sapa:restore`.
2. **`sapa_jiwa_app`**: Akun runtime yang dipasang di `.env` aplikasi; hanya memiliki hak `SELECT, INSERT, UPDATE, DELETE` pada tabel dan `USAGE, SELECT` pada sequence, **tanpa** hak `DROP`, `ALTER`, `CREATE`, `SUPERUSER`, `CREATEDB`, atau `CREATEROLE`.

> [!IMPORTANT]
> **Catatan Khusus PostgreSQL 15+**:
> Sejak PostgreSQL 15, peran `PUBLIC` tidak lagi memiliki hak `CREATE` pada skema `public`. Oleh karena itu, perintah di bawah menetapkan `sapa_jiwa_migrate` sebagai pemilik database dan pemilik/penerima `GRANT USAGE, CREATE ON SCHEMA public`, serta menggunakan `ALTER DEFAULT PRIVILEGES FOR ROLE sapa_jiwa_migrate` agar seluruh tabel dan sequence baru hasil migrasi otomatis dapat diakses oleh `sapa_jiwa_app`.

- **Pelaksana**: Administrator Server.
- **Tujuan**: Membuat role `sapa_jiwa_migrate`, role `sapa_jiwa_app`, database `sapa_jiwa` ber-encoding `UTF8`, serta hak akses minimum.
- **Direktori**: Direktori mana saja.
- **Pengguna / Hak Akses**: `sudo` menuju user sistem `postgres`.
- **Hasil yang Diharapkan**: Role dan database terbentuk tanpa error; `\du` menunjukkan kedua role tidak memiliki atribut `Superuser`, `Create DB`, maupun `Create role`.

Ganti `<PASSWORD_MIGRATE_KUAT>` dan `<PASSWORD_APP_KUAT>` dengan kata sandi acak unik (minimal 24 karakter, simpan di brankas IT):

```bash
sudo -u postgres psql <<'SQL'
CREATE ROLE sapa_jiwa_migrate LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOINHERIT
    PASSWORD '<PASSWORD_MIGRATE_KUAT>';

CREATE ROLE sapa_jiwa_app LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOINHERIT
    PASSWORD '<PASSWORD_APP_KUAT>';

CREATE DATABASE sapa_jiwa
    WITH OWNER = sapa_jiwa_migrate
    ENCODING = 'UTF8'
    LC_COLLATE = 'C.UTF-8'
    LC_CTYPE = 'C.UTF-8'
    TEMPLATE = template0;

REVOKE ALL ON DATABASE sapa_jiwa FROM PUBLIC;
GRANT CONNECT, TEMP ON DATABASE sapa_jiwa TO sapa_jiwa_migrate;
GRANT CONNECT ON DATABASE sapa_jiwa TO sapa_jiwa_app;
SQL
```

*(Catatan: Jika `C.UTF-8` tidak tersedia di OS tertentu, gunakan `en_US.UTF-8` atau hapus baris `LC_COLLATE`/`LC_CTYPE` dan `TEMPLATE`.)*

Lanjutkan dengan mengatur hak skema `public` di dalam database `sapa_jiwa`:

```bash
sudo -u postgres psql -d sapa_jiwa <<'SQL'
ALTER SCHEMA public OWNER TO sapa_jiwa_migrate;
REVOKE CREATE ON SCHEMA public FROM PUBLIC;

GRANT USAGE, CREATE ON SCHEMA public TO sapa_jiwa_migrate;
GRANT USAGE ON SCHEMA public TO sapa_jiwa_app;

ALTER DEFAULT PRIVILEGES FOR ROLE sapa_jiwa_migrate IN SCHEMA public
    GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO sapa_jiwa_app;

ALTER DEFAULT PRIVILEGES FOR ROLE sapa_jiwa_migrate IN SCHEMA public
    GRANT USAGE, SELECT ON SEQUENCES TO sapa_jiwa_app;

ALTER DEFAULT PRIVILEGES FOR ROLE sapa_jiwa_migrate IN SCHEMA public
    GRANT EXECUTE ON FUNCTIONS TO sapa_jiwa_app;
SQL
```

### Verifikasi Koneksi Akun Runtime

- **Tujuan**: Memastikan akun `sapa_jiwa_app` dapat terhubung lewat TCP `127.0.0.1:5432`.
- **Direktori**: Direktori mana saja.
- **Pengguna / Hak Akses**: User biasa / `www` / `sapa`.
- **Hasil yang Diharapkan**: Koneksi berhasil dan menampilkan nama database `sapa_jiwa` serta user `sapa_jiwa_app`.

```bash
psql -h 127.0.0.1 -p 5432 -U sapa_jiwa_app -d sapa_jiwa -c "SELECT current_database(), current_user, version();"
```

---

## 4. Daftar Seluruh 17 Migrasi SAPA JIWA

Pastikan ke-17 berkas migrasi berikut tersedia lengkap di `database/migrations/` sebelum menjalankan migrasi:

| No | Nama Migrasi | Ringkasan Skema |
|---|---|---|
| 1 | `0001_01_01_000000_create_users_table` | Tabel `users` (`user_id`, `role`, `is_active`, `must_change_password`), `password_reset_tokens`, `sessions`. |
| 2 | `0001_01_01_000001_create_cache_table` | Tabel `cache` dan `cache_locks` (dipakai lock backup/restore & throttle). |
| 3 | `0001_01_01_000002_create_jobs_table` | Tabel `jobs`, `job_batches`, `failed_jobs`. |
| 4 | `2026_11_11_000001_create_classes_and_student_rosters_tables` | Tabel `classes`, `student_rosters`, `student_class_histories`. |
| 5 | `2026_11_11_000002_create_activation_codes_tables` | Tabel `activation_codes` (partial unique 1 kode aktif/kelas) dan `activation_code_usages`. |
| 6 | `2026_11_11_000003_create_complaints_and_conversations_tables` | Tabel `complaints` (terpisah dari pesan) dan `conversations` (1 permanen/siswa). |
| 7 | `2026_11_11_000004_create_conversation_assignments_table` | Tabel `conversation_assignments` (riwayat penugasan Guru BK tanpa tumpang tindih). |
| 8 | `2026_11_11_000005_create_messages_and_attachments_tables` | Tabel `messages` (terkait `assignment_id`, tanpa `complaint_id`) dan `attachments`. |
| 9 | `2026_11_11_000006_create_visibility_tables` | Tabel visibilitas per akun: `complaint_visibilities`, `message_visibilities`, `conversation_visibilities`, `attachment_visibilities`. |
| 10 | `2026_11_11_000007_create_announcements_and_notifications_tables` | Tabel `announcements`, `motivational_messages`, `notifications`. |
| 11 | `2026_11_11_000008_create_governance_tables` | Tabel `privacy_consents`, `audit_logs` + trigger PL/pgSQL *append-only* (`audit_logs_prevent_mutation()`), dan `deletion_ledger_entries`. |
| 12 | `2026_11_12_000001_add_graduated_at_to_student_rosters` | Kolom `graduated_at` pada `student_rosters` untuk retensi 1 tahun pasca-kelulusan. |
| 13 | `2026_11_12_000002_add_profile_fields_to_users` | Kolom profil tambahan pada `users`. |
| 14 | `2026_11_26_000001_create_system_alerts_tables` | Tabel `system_alerts` dan `system_alert_histories` (Pusat Notifikasi Kendala). |
| 15 | `2026_11_26_000002_add_ip_and_user_agent_to_audit_logs` | Kolom `ip_address` & `user_agent` pada `audit_logs` + pembaruan trigger *append-only*. |
| 16 | `2026_11_26_000003_create_backup_runs_and_system_settings_tables` | Tabel `backup_runs` dan `system_settings` (whitelist 10 pengaturan dinamis). |
| 17 | `2026_11_27_000001_update_attachments_scan_metadata` | Kolom `scanned_at`, `scan_engine`, indeks `attachments_scan_status_idx`, dan perluasan constraint `scan_status` ClamAV (`pending`, `clean`, `infected`, `failed` + backward-compatible). |

---

## 5. Menjalankan Migrasi Secara Aman

Jalankan migrasi dengan akun **`sapa_jiwa_migrate`** melalui override variabel lingkungan sesi sementara (sehingga berkas `.env` permanen tetap hanya menyimpan kredensial runtime `sapa_jiwa_app`).

- **Pelaksana**: Administrator Server.
- **Tujuan**: Meninjau rencana migrasi (`--pretend`), mengeksekusi seluruh 17 migrasi, lalu memverifikasi status.
- **Direktori**: Root aplikasi (mis. `/www/wwwroot/<DOMAIN_SEKOLAH>` atau `/var/www/sapa-jiwa`).
- **Pengguna / Hak Akses**: User aplikasi (`www` / `sapa`).
- **Hasil yang Diharapkan**: Seluruh **17 / 17** migrasi berstatus **`Ran`** tanpa error.

```bash
# Catatan: awali perintah dengan spasi (atau gunakan read -s) agar password tidak tercatat di shell history
read -s -p "Masukkan password sapa_jiwa_migrate: " MIGRATE_PASS && echo ""

# 1. Pastikan config cache belum mengunci DB_USERNAME lama saat migrasi
php artisan config:clear

# 2. Tinjau rencana SQL tanpa mengubah database (opsional, disarankan saat pembaruan)
DB_USERNAME=sapa_jiwa_migrate DB_PASSWORD="$MIGRATE_PASS" php artisan migrate --pretend --force

# 3. Jalankan migrasi
DB_USERNAME=sapa_jiwa_migrate DB_PASSWORD="$MIGRATE_PASS" php artisan migrate --force --no-interaction

# 4. Bersihkan variabel password dari memori shell
unset MIGRATE_PASS

# 5. Verifikasi status migrasi menggunakan akun runtime normal (.env -> sapa_jiwa_app)
php artisan migrate:status
```

### Verifikasi Trigger Append-Only `audit_logs`

- **Tujuan**: Memastikan trigger PostgreSQL yang melindungi integritas `audit_logs` terpasang aktif.
- **Direktori**: Direktori mana saja.
- **Pengguna / Hak Akses**: `sudo` menuju user `postgres`.
- **Hasil yang Diharapkan**: Muncul dua trigger: `audit_logs_no_update` dan `audit_logs_no_delete`.

```bash
sudo -u postgres psql -d sapa_jiwa -c "\d audit_logs"
```

---

## 6. Pembuatan Akun Awal (Staging vs Produksi)

### A. Untuk Server Staging / Uji Coba Saja (Data Dummy)

> **Peringatan**: Hanya dijalankan pada server **staging terisolasi** yang tidak berisi data siswa asli.

- **Pelaksana**: Administrator Server.
- **Tujuan**: Mengisi data sintetis (`@sapa-jiwa.test`) untuk pengujian UAT/smoke test.
- **Direktori**: Root aplikasi.
- **Pengguna / Hak Akses**: User aplikasi (`www` / `sapa`).
- **Hasil yang Diharapkan**: Tercipta akun dummy Pengelola Sistem, 2 Guru BK, 2 kelas (`7A`, `7B`), 15 roster dummy, 4 akun siswa dummy, dan contoh percakapan.

```bash
# Tetapkan password admin staging unik (>= 15 karakter)
read -s -p "Password admin staging (>=15 karakter): " DEMO_ADMIN_PASS && echo ""
SAPA_DEMO_ADMIN_PASSWORD="$DEMO_ADMIN_PASS" php artisan db:seed --class=DemoDataSeeder --force --no-interaction
unset DEMO_ADMIN_PASS
```

### B. Untuk Server Produksi (TANPA `DemoDataSeeder`)

Pada server produksi, database harus tetap bersih tanpa data dummy. Administrator Server membuat **satu akun Pengelola Sistem (`system_admin`) awal** melalui `php artisan tinker` dengan `must_change_password = true` agar wajib mengganti kata sandi saat login pertama.

- **Pelaksana**: Administrator Server.
- **Tujuan**: Membuat akun Pengelola Sistem pertama di produksi sesuai kebijakan password PRD (minimal 15 karakter, maksimal 72 byte).
- **Direktori**: Root aplikasi.
- **Pengguna / Hak Akses**: User aplikasi (`www` / `sapa`).
- **Hasil yang Diharapkan**: Tercipta 1 record pada tabel `users` dengan `role = system_admin`, `email_verified_at` terisi, `must_change_password = true`, dan `is_active = true`.

```bash
php artisan tinker
```

Di dalam sesi interaktif Tinker, jalankan blok PHP berikut (ganti placeholder dengan nama, email resmi admin IT sekolah, dan password sementara >= 15 karakter):

```php
\App\Models\User::create([
    'name' => '<NAMA_PENGELOLA_SISTEM>',
    'email' => '<email-admin@sekolah.sch.id>',
    'password' => '<PASSWORD_SEMENTARA_MIN_15_KARAKTER>',
    'role' => \App\Models\User::ROLE_SYSTEM_ADMIN,
    'email_verified_at' => now(),
    'must_change_password' => true,
    'is_active' => true,
]);
exit
```

**Langkah setelah pembuatan akun admin awal**:
1. Login melalui HTTPS `https://<DOMAIN_SEKOLAH>/login`.
2. Ganti password awal pada layar wajib ganti password.
3. Setujui Kebijakan Privasi (`v1.0`).
4. Buat akun Guru BK, daftar kelas, dan impor roster siswa resmi sekolah langsung melalui Dashboard Pengelola Sistem.
