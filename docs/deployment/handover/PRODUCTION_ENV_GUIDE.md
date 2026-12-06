# Panduan Konfigurasi Environment Produksi (`.env`) — SAPA JIWA

Dokumen ini menjelaskan seluruh variabel konfigurasi `.env` produksi untuk SAPA JIWA. Seluruh nilai rahasia pada dokumen ini menggunakan **placeholder** (`<...>`).

> [!CAUTION]
> **Aturan Mutlak Keamanan `.env`**:
> 1. **JANGAN** menyalin `.env` dari mesin pengembangan atau memakai `.env.example` langsung di produksi (karena memakai `APP_ENV=local`, `APP_DEBUG=true`, `SESSION_SECURE_COOKIE=false`, `MAIL_MAILER=log`, dan `localhost`).
> 2. **Gunakan `docs/deployment/handover/templates/env.production.template`** (atau `deploy/env.production.example`) sebagai dasar penyusunan `.env` di server.
> 3. **JANGAN** pernah mengirim isi `.env` yang sudah diisi rahasia melalui WhatsApp, email biasa, tangkapan layar, atau commit ke Git.
> 4. Setel hak akses berkas `.env` ketat ke **`chmod 640`** milik user aplikasi/web server.

---

## 1. Sumber Nilai Variabel (Diisi Tim IT vs Dihasilkan Perintah Laravel/OS)

| Kategori | Variabel | Siapa yang Menyiapkan? |
|---|---|---|
| **Dihasilkan oleh Perintah Laravel / OpenSSL di Server** | `APP_KEY`, `SAPA_BACKUP_ENCRYPTION_KEY`, `REVERB_APP_ID`, `REVERB_APP_KEY`, `REVERB_APP_SECRET`, `DB_PASSWORD` | **Administrator Server** (dibangkitkan unik di server sekolah, **tidak** dikirim oleh Tim Pengembang). |
| **Diisi Sesuai Infrastruktur Sekolah** | `APP_URL`, `TRUSTED_PROXIES`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `REVERB_ALLOWED_ORIGINS`, `VITE_REVERB_HOST`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_SCHEME`, `MAIL_FROM_ADDRESS`, `SAPA_BACKUP_PATH`, `SAPA_BACKUP_OFFSITE_*`, `CLAMAV_SOCKET` | **Administrator Server / Tim IT Sekolah** berdasarkan data `SERVER_INFORMATION_CHECKLIST.md`. |
| **Nilai Tetap Keamanan Produksi (Jangan Diubah Sembarangan)** | `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_DRIVER=database`, `SESSION_LIFETIME=30`, `SESSION_ENCRYPT=true`, `SESSION_SECURE_COOKIE=true`, `SESSION_SAME_SITE=lax`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`, `FILESYSTEM_DISK=local`, `SAPA_BACKUP_REQUIRE_ENCRYPTION=true`, `SAPA_BACKUP_ALLOW_WEB_RESTORE=false` | **Sudah ditetapkan oleh aplikasi** sesuai aturan PRD & audit keamanan. |

---

## 2. Perintah Pembangkitan Kunci dan Rahasia Unik di Server

Seluruh perintah di bawah dijalankan oleh **Administrator Server** di terminal server produksi.

- **Tujuan**: Membangkitkan kunci acak kriptografis yang kuat dan unik khusus server sekolah.
- **Direktori**: Direktori root aplikasi (mis. `/www/wwwroot/<DOMAIN_SEKOLAH>` atau `/var/www/sapa-jiwa`).
- **Pengguna / Hak Akses**: User aplikasi (`www` pada aaPanel atau `sapa` pada Linux standar).
- **Hasil yang Diharapkan**: String acak aman ditampilkan (atau langsung ditulis ke `.env` untuk `APP_KEY`).

```bash
# 1. Buat berkas .env dari template produksi (hanya jika .env belum ada)
cp docs/deployment/handover/templates/env.production.template .env
chmod 640 .env

# 2. Hasilkan APP_KEY langsung ke berkas .env
# (Pada aaPanel gunakan /www/server/php/84/bin/php jika /usr/bin/php bukan PHP 8.4)
php artisan key:generate --force

# 3. Hasilkan SAPA_BACKUP_ENCRYPTION_KEY (salin hasil ke .env DAN simpan salinan di brankas IT di luar server!)
php artisan key:generate --show

# 4. Hasilkan kredensial acak untuk Laravel Reverb (jalankan satu per satu dan salin ke .env)
# REVERB_APP_ID (angka 6-9 digit)
shuf -i 100000-999999 -n 1
# REVERB_APP_KEY (alfanumerik URL-safe, bersifat publik ke browser via VITE_REVERB_APP_KEY)
openssl rand -hex 16
# REVERB_APP_SECRET (RAHASIA server, jangan pernah dibagikan ke browser)
openssl rand -hex 32
```

> [!WARNING]
> **Simpan `SAPA_BACKUP_ENCRYPTION_KEY` di Luar Server**:
> Jika server fisik mengalami kerusakan disk total, berkas `.dump.enc` dan `.zip.enc` dari backup off-site **tidak dapat didekripsi tanpa `SAPA_BACKUP_ENCRYPTION_KEY`**. Simpan kunci ini secara aman di *password manager* atau brankas terenkripsi milik Tim IT Sekolah (terpisah dari server dan terpisah dari media backup).

---

## 3. Penjelasan Lengkap Setiap Variabel `.env` Produksi

### A. Aplikasi & Keamanan Dasar

| Variabel | Contoh Nilai Produksi | Penjelasan |
|---|---|---|
| `APP_NAME` | `"SAPA JIWA"` | Nama aplikasi yang muncul pada judul halaman dan pengirim email. |
| `APP_ENV` | `production` | **WAJIB `production`**. Mengaktifkan mode produksi, HSTS, penguncian fail-closed ClamAV mutlak, dan menonaktifkan fitur dev. |
| `APP_KEY` | `base64:<dihasilkan key:generate>` | Kunci enkripsi AES-256-CBC Laravel (sesi, signed URL verifikasi email). |
| `APP_DEBUG` | `false` | **WAJIB `false`**. Mencegah stack trace, query SQL, dan variabel lingkungan bocor ke browser saat error. |
| `APP_URL` | `https://<DOMAIN_SEKOLAH>` | URL HTTPS resmi aplikasi tanpa garis miring di akhir (mis. `https://sapajiwa.mtsm1samarinda.sch.id`). |
| `APP_LOCALE` | `id` | Bahasa utama antarmuka dan validasi (Bahasa Indonesia). |
| `APP_FALLBACK_LOCALE` | `en` | Bahasa cadangan framework. |
| `APP_FAKER_LOCALE` | `id_ID` | Locale pengujian (tidak dipakai runtime produksi). |
| `BCRYPT_ROUNDS` | `12` | Cost hashing bcrypt (minimal 12; boleh di-benchmark di CPU server agar hashing ~150–300 ms). |
| `SAPA_PRIVACY_VERSION` | `1.0` | Versi kebijakan privasi aktif. Menaikkan angka ini memaksa seluruh siswa & Guru BK menyetujui ulang kebijakan baru. |

### B. Reverse Proxy & Logging

| Variabel | Contoh Nilai Produksi | Penjelasan |
|---|---|---|
| `TRUSTED_PROXIES` | *(kosong)* atau `<IP_CIDR_PROXY>` | **Kosongkan** jika Nginx berjalan langsung di mesin yang sama dan meneruskan `fastcgi_param HTTPS on;` ke PHP-FPM. Isi IP/CIDR eksplisit jika ada reverse proxy/load balancer di depan Nginx (mis. `127.0.0.1` untuk tunnel lokal, atau IP proxy internal sekolah). **Catatan kode (`config/trustedproxy.php`)**: Wildcard `*` dan `**` otomatis ditolak demi mencegah pemalsuan `X-Forwarded-For`. |
| `LOG_CHANNEL` | `stack` | Channel log utama. |
| `LOG_STACK` | `daily` | Rotasi log harian otomatis (`storage/logs/laravel-YYYY-MM-DD.log`). |
| `LOG_DAILY_DAYS` | `14` | Menyimpan file log aplikasi selama 14 hari terakhir agar disk tidak penuh. |
| `LOG_LEVEL` | `warning` | Mencatat `warning`, `error`, `critical` saja; jangan gunakan `debug` di produksi. |

### C. Database PostgreSQL

| Variabel | Contoh Nilai Produksi | Penjelasan |
|---|---|---|
| `DB_CONNECTION` | `pgsql` | **WAJIB `pgsql`**. Aplikasi menggunakan fitur spesifik PostgreSQL (`jsonb`, trigger PL/pgSQL). |
| `DB_HOST` | `127.0.0.1` | Alamat server PostgreSQL (loopback lokal jika satu mesin). |
| `DB_PORT` | `5432` | Port PostgreSQL standar. |
| `DB_DATABASE` | `sapa_jiwa` | Nama database produksi. |
| `DB_USERNAME` | `sapa_jiwa_app` | Akun runtime hak minimum (`SELECT, INSERT, UPDATE, DELETE` — bukan superuser). |
| `DB_PASSWORD` | `<PASSWORD_DB_KUAT>` | Kata sandi acak kuat khusus `sapa_jiwa_app` (gunakan tanda kutip ganda `"..."` jika mengandung karakter spesial seperti `#` atau `$`). |
| `DB_SSLMODE` | `prefer` | Gunakan `prefer` untuk koneksi loopback lokal, atau `require`/`verify-full` bila PostgreSQL berada di server terpisah. |
| `DB_TIMEZONE` | `UTC` | **WAJIB `UTC`** agar selaras dengan `config('app.timezone')` dan tidak menggeser timestamp pesan/audit. |

### D. Sesi, Cache, Queue, dan Storage

| Variabel | Contoh Nilai Produksi | Penjelasan |
|---|---|---|
| `SESSION_DRIVER` | `database` | Menyimpan sesi di tabel PostgreSQL `sessions` (mendukung pembatalan sesi lain saat ganti password). |
| `SESSION_LIFETIME` | `30` | Batas *idle timeout* 30 menit sesuai PRD (batas absolut 12 jam siswa/BK & 8 jam Pengelola dikunci di `config/sapa.php`). |
| `SESSION_ENCRYPT` | `true` | Mengenkripsi payload sesi di database. |
| `SESSION_SECURE_COOKIE` | `true` | **WAJIB `true`** di produksi; cookie sesi hanya dikirim melalui HTTPS. |
| `SESSION_SAME_SITE` | `lax` | Perlindungan CSRF cookie standar. |
| `SESSION_DOMAIN` | `null` | Biarkan `null` agar cookie hanya berlaku untuk host domain SAPA JIWA (tidak bocor ke subdomain lain). |
| `CACHE_STORE` | `database` | Memakai tabel `cache` & `cache_locks` PostgreSQL (tanpa Redis). |
| `QUEUE_CONNECTION` | `database` | Memakai tabel `jobs` PostgreSQL (tanpa Redis). |
| `FILESYSTEM_DISK` | `local` | Menunjuk ke disk privat `storage/app/private` (`serve => false`). |

### E. Real-Time WebSocket (Laravel Reverb & Vite)

| Variabel | Contoh Nilai Produksi | Penjelasan |
|---|---|---|
| `BROADCAST_CONNECTION` | `reverb` | Mengaktifkan broadcast melalui Laravel Reverb (bisa diubah ke `null` sementara bila Reverb sengaja belum diaktifkan). |
| `REVERB_APP_ID` | `<ID_ANGKA_ACAK>` | ID aplikasi internal Reverb. |
| `REVERB_APP_KEY` | `<KEY_PUBLIK_ACAK>` | Kunci publik untuk autentikasi handshake browser ke Reverb. |
| `REVERB_APP_SECRET` | `<SECRET_RAHASIA_64_HEX>` | Rahasia tanda tangan server PHP ↔ Reverb (**JANGAN** bocor ke frontend). |
| `REVERB_HOST` | `127.0.0.1` | Host tujuan saat backend PHP mendorong event ke Reverb lewat loopback lokal (sehingga `/apps` tidak perlu dibuka ke publik). |
| `REVERB_PORT` | `8080` | Port loopback lokal untuk komunikasi PHP → Reverb. |
| `REVERB_SCHEME` | `http` | Skema internal loopback PHP → Reverb di dalam mesin yang sama. |
| `REVERB_SERVER_HOST` | `127.0.0.1` | Alamat bind proses daemon `reverb:start` (loopback saja, bukan `0.0.0.0`). |
| `REVERB_SERVER_PORT` | `8080` | Port bind proses daemon `reverb:start`. |
| `REVERB_ALLOWED_ORIGINS` | `<DOMAIN_SEKOLAH>` | Hostname resmi yang diizinkan membuka WebSocket (pisahkan koma jika lebih dari satu; wildcard `*` ditolak oleh `config/reverb.php`). |
| `REVERB_APP_RATE_LIMITING_ENABLED` | `true` | Pembatasan laju pesan WebSocket (default 60/60 detik). |
| `VITE_REVERB_APP_KEY` | `"${REVERB_APP_KEY}"` | Dibaca oleh `npm run build` agar browser memakai kunci publik yang sama. **Jika diubah, wajib `npm run build` ulang!** |
| `VITE_REVERB_HOST` | `"<DOMAIN_SEKOLAH>"` | Host publik WebSocket di browser (atau kosongkan `""` agar otomatis mengikuti `window.location.hostname` pada `resources/js/echo.js`). **Dilarang `127.0.0.1` atau `localhost`!** |
| `VITE_REVERB_PORT` | `443` | Port publik HTTPS/WSS melalui Nginx. |
| `VITE_REVERB_SCHEME` | `https` | Mengaktifkan `forceTLS: true` (`wss://`) di browser. |

### F. Konfigurasi Email (SMTP)

| Variabel | Contoh Nilai Produksi | Penjelasan |
|---|---|---|
| `MAIL_MAILER` | `smtp` | Menggunakan server SMTP resmi sekolah (jangan pakai `log` di produksi). |
| `MAIL_HOST` | `<HOST_SMTP_SEKOLAH>` | Alamat host server SMTP (mis. `smtp.gmail.com` atau mail server sekolah). |
| `MAIL_PORT` | `587` | Port `587` (STARTTLS) atau `465` (SMTPS/SSL). |
| `MAIL_SCHEME` | `tls` | **Penting (Laravel 11–13)**: Gunakan `MAIL_SCHEME=tls` (port 587) atau `MAIL_SCHEME=smtps` (port 465). Variabel lama `MAIL_ENCRYPTION` tidak dibaca oleh `config/mail.php`. |
| `MAIL_USERNAME` | `<USERNAME_SMTP>` | Username akun SMTP. |
| `MAIL_PASSWORD` | `<PASSWORD_SMTP>` | Password / App Password akun SMTP. |
| `MAIL_FROM_ADDRESS` | `"no-reply@<DOMAIN_EMAIL_SEKOLAH>"` | Alamat pengirim resmi yang terverifikasi SPF/DKIM. |
| `MAIL_FROM_NAME` | `"${APP_NAME}"` | Nama pengirim (`SAPA JIWA`). |

### G. Backup, Enkripsi, Off-Site, dan Audit Log

| Variabel | Contoh Nilai Produksi | Penjelasan |
|---|---|---|
| `PG_DUMP_PATH` | `/usr/bin/pg_dump` | Path absolut biner `pg_dump` (cek dengan `which pg_dump`; pada aaPanel PostgreSQL bisa berbeda, mis. `/www/server/pgsql/bin/pg_dump`). |
| `PG_RESTORE_PATH` | `/usr/bin/pg_restore` | Path absolut biner `pg_restore` (cek dengan `which pg_restore`). |
| `SAPA_BACKUP_PATH` | `/var/backups/sapa-jiwa` | Direktori absolut di luar folder aplikasi dan di luar web root (`chmod 750`). |
| `SAPA_BACKUP_DIR` | `backups` | Nama subfolder fallback bila `SAPA_BACKUP_PATH` kosong (di produksi selalu isi `SAPA_BACKUP_PATH`). |
| `SAPA_BACKUP_ENCRYPTION_KEY` | `base64:<KUNCI_256_BIT_UNIK>` | Kunci eksklusif enkripsi AEAD **AES-256-GCM** untuk arsip `.dump.enc` dan `.zip.enc`. Wajib berbeda dari `APP_KEY`. |
| `SAPA_BACKUP_REQUIRE_ENCRYPTION` | `true` | **WAJIB `true`** di produksi; proses backup akan gagal aman jika kunci belum disetel agar tidak pernah menulis backup plaintext. |
| `SAPA_BACKUP_ALLOW_WEB_RESTORE` | `false` | **WAJIB `false`**; restore hanya dijalankan melalui CLI saat jendela maintenance. |
| `SAPA_BACKUP_OFFSITE_DRIVER` | `local_mount` *(atau `none` sementara / `s3`)* | `local_mount` menyalin otomatis arsip terenkripsi + `.sha256` ke direktori mount NAS/NFS/SMB; `s3` memerlukan pemasangan paket `league/flysystem-aws-s3-v3` dan variabel `AWS_*`. |
| `SAPA_BACKUP_OFFSITE_PATH` | `<PATH_MOUNT_NAS_OFFSITE>` | Wajib diisi jika `SAPA_BACKUP_OFFSITE_DRIVER=local_mount` (mis. `/mnt/nas-sekolah/sapa-jiwa`). |
| `SAPA_BACKUP_OFFSITE_DISK` | `s3` | Nama disk di `config/filesystems.php` jika memakai driver `s3`. |
| `SAPA_BACKUP_OFFSITE_PREFIX` | `sapa-jiwa-backups` | Prefix folder di bucket S3/MinIO jika memakai driver `s3`. |
| `SAPA_AUDIT_MASK_IP` | `false` *(atau `true` sesuai kebijakan)* | Jika `true`, menyamarkan oktet terakhir IPv4 (`/24`) atau blok belakang IPv6 (`/48`) di Audit Log. |
| `SAPA_AUDIT_RETENTION_DAYS` | `365` | Kebijakan retensi Audit Log (minimum 365 hari sesuai PRD). |

### H. Antivirus Lampiran (ClamAV)

| Variabel | Contoh Nilai Produksi | Penjelasan |
|---|---|---|
| `CLAMAV_ENABLED` | `true` *(setelah `clamd` aktif & lulus `sapa:clamav:health`)* | Mengaktifkan pemindaian `zINSTREAM` ke `clamd`. **Perhatian**: Pada `APP_ENV=production`, menyetel `false` akan **menolak semua unggahan lampiran (fail-closed)**; flag `CLAMAV_ALLOW_BYPASS_IN_NON_PRODUCTION` selalu diabaikan di produksi. |
| `CLAMAV_SOCKET` | `/run/clamav/clamd.ctl` | Path Unix domain socket `clamd` lokal (diprioritaskan jika tidak kosong). Kosongkan jika memakai TCP loopback. |
| `CLAMAV_HOST` | `127.0.0.1` | Host TCP `clamd` (hanya dipakai jika `CLAMAV_SOCKET` kosong). |
| `CLAMAV_PORT` | `3310` | Port TCP `clamd` lokal (hanya loopback). |
| `CLAMAV_CONNECT_TIMEOUT` | `5` | Batas waktu koneksi ke `clamd` dalam detik. |
| `CLAMAV_TIMEOUT` | `15` | Batas waktu total streaming pemindaian per berkas (detik). |
| `CLAMAV_INFECTED_ACTION` | `quarantine` | `quarantine` memindahkan file terinfeksi ke `storage/app/private/attachments-quarantine/` berekstensi `.quarantine`, atau `delete` untuk langsung menghapus. |

---

## 4. Verifikasi Pasca-Pengisian `.env` (Checklist Anti-Salah Konfigurasi)

Jalankan perintah verifikasi berikut oleh **Administrator Server** setelah `.env` diisi dan `php artisan config:cache` dijalankan:

- **Tujuan**: Memastikan `APP_ENV=production`, `APP_DEBUG=false`, driver sesuai, dan tidak ada nilai lokal tertinggal.
- **Direktori**: Root aplikasi (mis. `/www/wwwroot/<DOMAIN_SEKOLAH>`).
- **Pengguna / Hak Akses**: User aplikasi (`www` / `sapa`).
- **Hasil yang Diharapkan**: Environment `production`, Debug Mode `OFF`, Database `pgsql`, Session `database`, Cache `database`, tidak ada `localhost` di `APP_URL`.

```bash
php artisan config:clear
php artisan about --only=environment,drivers
grep -E '^(APP_ENV|APP_DEBUG|APP_URL|SESSION_SECURE_COOKIE|SESSION_ENCRYPT|SAPA_BACKUP_REQUIRE_ENCRYPTION|SAPA_BACKUP_ALLOW_WEB_RESTORE|CLAMAV_ENABLED|TRUSTED_PROXIES|REVERB_ALLOWED_ORIGINS)=' .env
```

> **Pengecekan Wajib**:
> - `APP_ENV=production`
> - `APP_DEBUG=false`
> - `APP_URL=https://...` (bukan `http://`, bukan `localhost`, bukan IP lokal)
> - `SESSION_SECURE_COOKIE=true`
> - `SAPA_BACKUP_REQUIRE_ENCRYPTION=true`
> - `SAPA_BACKUP_ALLOW_WEB_RESTORE=false`
> - Tidak ada `CLAMAV_ALLOW_BYPASS_IN_NON_PRODUCTION=true` di `.env` produksi.
