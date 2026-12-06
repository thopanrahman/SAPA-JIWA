# Panduan Troubleshooting — SAPA JIWA (Native Linux & aaPanel)

Dokumen ini merangkum masalah operasional yang paling sering muncul saat pemasangan dan pengoperasian SAPA JIWA di server Linux / aaPanel, beserta langkah diagnosis dan solusinya.

---

## 1. Error HTTP 500 Segera Setelah Instalasi

**Gejala**: Membuka `https://<DOMAIN_SEKOLAH>` menampilkan `500 Server Error` atau halaman kosong.

**Pemeriksaan**:
- **Direktori**: `<APP_DIR>`.
- **Pengguna**: `root` / `<APP_USER>`.
```bash
tail -n 60 storage/logs/laravel*.log
tail -n 30 /www/wwwlogs/<DOMAIN_SEKOLAH>.error.log 2>/dev/null || tail -n 30 /var/log/nginx/sapa-jiwa.error.log
```

**Penyebab Umum & Solusi**:
1. **`open_basedir restriction in effect` (Sangat Umum di aaPanel!)**:
   - Penyebab: aaPanel memasang `public/.user.ini` dengan `open_basedir` terbatas ke folder `public/`.
   - Solusi: Di aaPanel → **Website → Settings → Site directory**, matikan **`Anti-XSS attack (open_basedir)`**, atau hapus via terminal:
     ```bash
     sudo chattr -i <APP_DIR>/public/.user.ini 2>/dev/null || true
     sudo rm -f <APP_DIR>/public/.user.ini
     sudo /etc/init.d/php-fpm-84 restart
     ```
2. **Permission `storage/` atau `bootstrap/cache/` salah**:
   - Solusi:
     ```bash
     sudo chown -R www:www <APP_DIR>/storage <APP_DIR>/bootstrap/cache
     sudo find <APP_DIR>/storage <APP_DIR>/bootstrap/cache -type d -exec chmod 750 {} \;
     sudo find <APP_DIR>/storage <APP_DIR>/bootstrap/cache -type f -exec chmod 640 {} \;
     ```
3. **`APP_KEY` kosong atau migrasi belum dijalankan**:
   - Solusi: Jalankan `php artisan key:generate --force`, jalankan migrasi (`DATABASE_SETUP.md`), lalu `php artisan config:cache`.

---

## 2. Error `419 Page Expired` atau Login Berhasil Tetapi Langsung Keluar

**Gejala**: Formulir login mengembalikan `419 Page Expired`, atau setelah login langsung kembali ke `/login`.

**Penyebab Umum & Solusi**:
1. **Akses lewat `http://` saat `SESSION_SECURE_COOKIE=true`**:
   - Solusi: Pastikan situs diakses melalui `https://` dengan sertifikat valid dan Nginx meneruskan `fastcgi_param HTTPS on;` ke PHP-FPM.
2. **Reverse proxy di depan Nginx tidak masuk `TRUSTED_PROXIES`**:
   - Solusi: Jika ada reverse proxy/Cloudflare Tunnel di depan Nginx, isi IP/CIDR proxy tersebut di `TRUSTED_PROXIES` pada `.env` (jangan `*`), lalu jalankan `php artisan config:cache`.
3. **Salah konfigurasi `APP_URL` atau `SESSION_DOMAIN`**:
   - Solusi: Pastikan `APP_URL=https://<DOMAIN_SEKOLAH>` dan `SESSION_DOMAIN=null`, lalu jalankan `php artisan config:cache`.
4. **Jam sistem server melenceng jauh**:
   - Solusi: Verifikasi NTP sinkron dengan `timedatectl status`.

---

## 3. Aset CSS/JS/Font Gagal Dimuat (404) atau Diblokir CSP (`Mixed Content`)

**Gejala**: Halaman tampil polos tanpa gaya Tailwind, atau DevTools Console menampilkan `Refused to load stylesheet/script` atau `404 /build/manifest.json`.

**Penyebab Umum & Solusi**:
1. **Build frontend Vite belum dijalankan** (paket handover sengaja tidak menyertakan `public/build/` lokal):
   - Solusi: Jalankan `npm ci && npm run build` di `<APP_DIR>` setelah `.env` produksi diisi.
2. **URL aset dihasilkan sebagai `http://` saat dibuka via `https://` (di balik proxy/tunnel)**:
   - Solusi: Pastikan `fastcgi_param HTTPS on;` ada di Nginx (untuk terminasi langsung) atau `TRUSTED_PROXIES=<IP_PROXY>` terisi benar di `.env` (untuk reverse proxy depan), lalu `php artisan config:cache`.
3. **Sisa berkas `public/hot`**:
   - Solusi: Pastikan tidak ada file `public/hot` di server produksi (`rm -f <APP_DIR>/public/hot`).

---

## 4. Chat Tidak Real-Time / WebSocket `wss://` Gagal Terhubung

**Gejala**: Ruang chat menampilkan **"Mode tanpa real-time"** atau DevTools menunjukkan `WebSocket connection to 'wss://...' failed` / `ws://127.0.0.1:8080`.

**Pemeriksaan**:
```bash
grep -oE 'wsHost:"[^"]*"|127\.0\.0\.1|localhost' <APP_DIR>/public/build/assets/*.js
sudo systemctl status sapa-jiwa-reverb.service --no-pager
sudo ss -ltnp | grep 8080
tail -n 40 /var/log/sapa-jiwa/reverb.err.log
```

**Penyebab Umum & Solusi**:
1. **Bundel JS masih memuat `127.0.0.1` atau `VITE_REVERB_APP_KEY` tidak cocok dengan `REVERB_APP_KEY`**:
   - Solusi: Perbaiki `VITE_REVERB_*` di `.env` (`VITE_REVERB_HOST="<DOMAIN_SEKOLAH>"`, `VITE_REVERB_PORT=443`, `VITE_REVERB_SCHEME=https`, `VITE_REVERB_APP_KEY="${REVERB_APP_KEY}"`), jalankan ulang `npm run build`, lalu muat ulang browser (hard refresh `Ctrl+Shift+R`).
2. **HTTP `403` saat handshake `/app`**:
   - Penyebab: `REVERB_ALLOWED_ORIGINS` tidak cocok dengan hostname domain, atau masih ada wildcard `*` yang ditolak.
   - Solusi: Setel `REVERB_ALLOWED_ORIGINS=<DOMAIN_SEKOLAH>`, jalankan `php artisan config:cache`, dan restart `sudo systemctl restart sapa-jiwa-reverb.service`.
3. **HTTP `502 Bad Gateway` pada `/app`**:
   - Penyebab: Daemon `sapa-jiwa-reverb` mati atau Nginx salah mem-proxy port.
   - Solusi: Nyalakan `sudo systemctl restart sapa-jiwa-reverb.service` dan pastikan blok `location /app` di Nginx memiliki `proxy_http_version 1.1;`, `Upgrade`, dan `Connection "Upgrade";`.

---

## 5. Unggahan Lampiran Ditolak (`422` atau `413 Request Entity Too Large`)

### A. HTTP `413 Request Entity Too Large`
- **Penyebab**: Batas ukuran body di Nginx atau `php.ini` terlalu kecil (default Nginx hanya `1M`, default PHP `2M`/`8M`).
- **Solusi**: Pastikan Nginx memakai `client_max_body_size 55M;` dan PHP memakai `upload_max_filesize = 12M` serta `post_max_size = 55M`, lalu reload Nginx & PHP-FPM.

### B. HTTP `422` — *"Layanan pemeriksaan keamanan lampiran sedang tidak tersedia..."* (ClamAV Fail-Closed)
- **Pemeriksaan**:
  ```bash
  cd "$APP_DIR"
  sudo -u "$APP_USER" "$PHP_BIN" artisan sapa:clamav:health
  sudo systemctl status clamav-daemon --no-pager
  ls -la /run/clamav/clamd.ctl
  id www   # pastikan "clamav" ada di daftar groups!
  ```
- **Penyebab Umum & Solusi**:
  1. `CLAMAV_ENABLED` masih `false` di `.env` (pada `APP_ENV=production`, nilai `false` selalu menolak unggahan secara fail-closed).
     - Solusi: Setelah daemon hidup, ubah `CLAMAV_ENABLED=true` di `.env` dan jalankan `php artisan config:cache`.
  2. `Permission denied` ke `/run/clamav/clamd.ctl`:
     - Solusi: Tambahkan user PHP-FPM (`www` atau `www-data`) ke grup `clamav` (`sudo usermod -aG clamav www`), pastikan `LocalSocketMode 660` di `/etc/clamav/clamd.conf`, lalu restart `clamav-daemon` dan `php-fpm`.
  3. `clamav-daemon` mati karena kehabisan memori (**OOM Killer**):
     - Cek dengan `dmesg -T | grep -iE 'oom|clamd' | tail -n 20` dan `free -h`.
     - Solusi: Tambah RAM fisik server (direkomendasikan >= 6–8 GB total untuk stack penuh + ClamAV) atau pastikan swap 2–4 GB aktif.
  4. Database signature belum terunduh (`/var/lib/clamav` kosong):
     - Solusi: Jalankan `sudo systemctl stop clamav-freshclam && sudo freshclam && sudo systemctl start clamav-freshclam clamav-daemon`.
  5. `stream_socket_client` dinonaktifkan di `disable_functions` PHP aaPanel:
     - Solusi: Hapus `stream_socket_client` dari `disable_functions` PHP di aaPanel dan restart PHP-FPM.

---

## 6. Backup atau Restore Gagal (`pg_dump` / `proc_open` / Permission)

**Pemeriksaan**:
```bash
tail -n 40 <APP_DIR>/storage/logs/backup.log
cd "$APP_DIR" && sudo -u "$APP_USER" "$PHP_BIN" artisan sapa:backup --dry-run
```

**Penyebab Umum & Solusi**:
1. **`Call to undefined function proc_open()` (Sangat Umum di aaPanel!)**:
   - Penyebab: aaPanel menonaktifkan `proc_open` secara default, sementara `BackupManagerService` memanggil `pg_dump`/`pg_restore` via `Illuminate\Support\Facades\Process`.
   - Solusi: Di aaPanel → **PHP 8.4 → Settings → Disabled functions**, hapus `proc_open`, lalu restart PHP-FPM.
2. **`pg_dump: not found` atau `server version mismatch`**:
   - Solusi: Cari path `pg_dump` yang versi mayornya sama/lebih baru dari PostgreSQL server (`which pg_dump` atau `/www/server/pgsql/bin/pg_dump`), lalu isi path absolutnya pada `PG_DUMP_PATH` dan `PG_RESTORE_PATH` di `.env`, lalu `php artisan config:cache`.
3. **`Kunci enkripsi backup wajib dikonfigurasi`**:
   - Penyebab: `SAPA_BACKUP_REQUIRE_ENCRYPTION=true` aktif namun `SAPA_BACKUP_ENCRYPTION_KEY` masih kosong.
   - Solusi: Bangkitkan dengan `php artisan key:generate --show`, simpan di `.env` **dan** di brankas IT di luar server, lalu `php artisan config:cache`.
4. **`must be owner of table ...` saat menjalankan `php artisan sapa:restore`**:
   - Penyebab: Menjalankan `sapa:restore` menggunakan role runtime minimum `sapa_jiwa_app`.
   - Solusi: Jalankan `sapa:restore` dengan override sementara `DB_USERNAME=sapa_jiwa_migrate` sesuai `BACKUP_RESTORE_GUIDE.md` Bagian 4 Langkah 3.
5. **Gagal menulis ke `/var/backups/sapa-jiwa` atau `/mnt/nas-...`**:
   - Solusi: Pastikan kepemilikan & izin direktori dapat ditulisi user aplikasi (`www` / `sapa`) dan tidak diblokir oleh `open_basedir`.

---

## 7. Masalah PostgreSQL 15+ Saat Migrasi (`permission denied for schema public`)

**Gejala**: `php artisan migrate --force` gagal dengan `SQLSTATE[42501]: Insufficient privilege: 7 ERROR: permission denied for schema public` atau setelah migrasi `sapa_jiwa_app` mendapat `permission denied for sequence ...`.

**Solusi**: Jalankan ulang perintah pemberian hak skema `public` dan `ALTER DEFAULT PRIVILEGES FOR ROLE sapa_jiwa_migrate` sebagaimana tercantum pada **`DATABASE_SETUP.md` Bagian 3**, dan pastikan migrasi selalu dijalankan menggunakan akun `sapa_jiwa_migrate`.

---

## 8. Email Verifikasi / Reset Password Tidak Terkirim

**Penyebab Umum & Solusi**:
1. `MAIL_MAILER` masih `log` (tautan hanya ditulis ke `storage/logs/laravel-*.log`).
2. Menggunakan `MAIL_ENCRYPTION=tls` alih-alih **`MAIL_SCHEME=tls`** (Laravel 11–13 membaca `MAIL_SCHEME`, bukan `MAIL_ENCRYPTION`).
3. Port SMTP `587`/`465` diblokir firewall keluar, atau kredensial App Password SMTP salah.
4. Uji koneksi SMTP secara aman ke email operator (bukan siswa):
   ```bash
   cd "$APP_DIR"
   sudo -u "$APP_USER" "$PHP_BIN" artisan tinker --execute="\Illuminate\Support\Facades\Mail::raw('Uji SMTP SAPA JIWA', fn (\$m) => \$m->to('<email-uji-it@sekolah.sch.id>')->subject('Uji SMTP')); echo 'TERKIRIM' . PHP_EOL;"
   ```

---

## 9. Scheduler / Backup Otomatis Tidak Berjalan

**Pemeriksaan**:
```bash
cat /etc/cron.d/sapa-jiwa 2>/dev/null || systemctl list-timers | grep sapa-jiwa
tail -n 30 /var/log/sapa-jiwa/scheduler.log
grep CRON /var/log/syslog 2>/dev/null | grep schedule | tail -n 10
```

**Solusi**:
- Pastikan path binary PHP di cron menunjuk PHP `8.3+`/`8.4` (pada aaPanel gunakan `/www/server/php/84/bin/php`, karena `/usr/bin/php` terkadang menunjuk versi PHP lebih lama).
- Pastikan user cron (`www` / `sapa`) sama dengan pemilik `storage/` dan `/var/backups/sapa-jiwa`.
- Jalankan uji manual sekali: `sudo -u www /www/server/php/84/bin/php <APP_DIR>/artisan schedule:run`.

---

## 10. Pesan `ERROR: audit_logs bersifat append-only`

**Penjelasan**: Ini **BUKAN bug**, melainkan perlindungan keamanan integritas PostgreSQL yang disengaja (`audit_logs_prevent_mutation()`). Tabel `audit_logs` menolak segala perintah `UPDATE` dan `DELETE` langsung (kecuali *anonymization* otomatis `actor_user_id -> NULL` ketika akun aktor dihapus melalui mekanisme aplikasi). Jangan menghapus trigger ini di produksi.
