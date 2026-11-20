# Panduan Deployment SAPA JIWA

Runbook ini **belum dijalankan**. Nilai yang belum diketahui ditulis sebagai `<...>` dan harus diisi sekolah atau operator. Tidak ada rahasia yang ditulis di dokumen ini.

Contoh perintah memakai Linux (Ubuntu Server) dengan asumsi Nginx + PHP-FPM + PostgreSQL. Bila memilih hosting terkelola, sesuaikan langkah yang tidak tersedia dan catat perbedaannya.

## 1. Prasyarat server

| Butir | Nilai |
| --- | --- |
| Alamat server | `<IP atau hostname>` |
| Nama domain | `<domain sekolah>` |
| Sistem operasi | `<OS dan versi>` |
| PHP | `<versi>`, minimum 8.3 |
| Ekstensi PHP | `pdo_pgsql pgsql mbstring openssl fileinfo zip bcmath intl gd ctype json tokenizer curl xml` |
| PostgreSQL | `<versi>`, minimum 14 |
| Composer | 2.x |
| Node.js | 22 atau 24 (hanya untuk build) |
| Web server | `<Nginx atau Apache>` |
| Pengguna sistem aplikasi | `<mis. sapa>` |
| Direktori aplikasi | `<mis. /var/www/sapa-jiwa>` |
| Penanggung jawab server | `<nama dan kontak>` |

Pemeriksaan awal:

```bash
php -v
php -m | grep -E 'pdo_pgsql|pgsql|mbstring|zip|intl|gd|bcmath|fileinfo'
psql --version
node -v && npm -v
composer --version
```

## 2. Dependency

```bash
cd <direktori aplikasi>
composer install --no-dev --optimize-autoloader
npm ci
```

`npm ci` memakai `package-lock.json`. Jangan memakai `npm install` pada rilis karena dapat mengubah versi.

## 3. Instalasi aplikasi

```bash
sudo mkdir -p <direktori aplikasi>
sudo chown <pengguna>:www-data <direktori aplikasi>
sudo -u <pengguna> git clone <repository> <direktori aplikasi>
cd <direktori aplikasi>
git checkout <tag rilis>
```

## 4. Konfigurasi environment

```bash
cp deploy/env.production.example .env
php artisan key:generate
```

Isi nilai berikut pada `.env` tanpa menyalinnya ke dokumen atau obrolan: `APP_URL`, `APP_KEY` (dihasilkan perintah di atas), `DB_*`, `REVERB_*`, `MAIL_*`. Pastikan:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://<domain>
LOG_STACK=daily
LOG_LEVEL=warning
LOG_DAILY_DAYS=14
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=lax
DB_CONNECTION=pgsql
FILESYSTEM_DISK=local
MAIL_SCHEME=tls
```

Jangan memakai `.env.example` sebagai acuan produksi karena belum memuat `SESSION_SECURE_COOKIE`.

## 5. Database dan pengguna database

```sql
CREATE DATABASE sapa_jiwa WITH ENCODING 'UTF8';
CREATE USER sapa_jiwa_migrate WITH PASSWORD '<sandi migrasi>';
CREATE USER sapa_jiwa_app WITH PASSWORD '<sandi aplikasi>';
GRANT ALL PRIVILEGES ON DATABASE sapa_jiwa TO sapa_jiwa_migrate;
GRANT CONNECT ON DATABASE sapa_jiwa TO sapa_jiwa_app;
\c sapa_jiwa
GRANT USAGE ON SCHEMA public TO sapa_jiwa_app;
GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO sapa_jiwa_app;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO sapa_jiwa_app;
ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO sapa_jiwa_app;
```

Akun aplikasi tidak boleh memiliki hak `DROP`, `ALTER`, atau `CREATEROLE`. Simpan sandi di pengelola kata sandi sekolah, bukan di dokumen ini.

## 6. Prosedur deployment kode

Ringkas (rincian berurutan ada di `07-rencana-deployment-rollback.md`):

```bash
php artisan down --render="errors::503"   # bila perlu
git fetch --tags && git checkout <tag rilis>
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
sudo systemctl restart php8.4-fpm
php artisan up
```

Urutan penting: `npm run build` harus dijalankan **di server** (atau di mesin rilis dengan `.env` produksi) agar alamat WebSocket pada bundel tidak menunjuk ke `127.0.0.1`.

## 7. Backup sebelum perubahan

```bash
php artisan sapa:backup
php artisan sapa:backup:list
```

Pastikan dua berkas baru muncul (dump dan zip) dengan ukuran wajar. Bila backup gagal, **hentikan deployment**.

## 8. Migration yang aman

```bash
php artisan migrate --pretend     # periksa rencana
php artisan migrate --force
php artisan migrate:status
```

Aturan: tidak memakai `migrate:fresh`, `db:wipe`, atau rollback pada data nyata. Bila ada migration yang menghapus kolom, hentikan dan minta persetujuan tertulis.

## 9. Build frontend

```bash
npm ci
npm run build
```

Periksa hasil: `public/build/manifest.json` ada, bundel baru memuat domain produksi.

```bash
grep -o 'wsHost:"[^"]*"' public/build/assets/*.js
```

Hasil yang benar: `wsHost:"<domain sekolah>"`. Bila masih `127.0.0.1`, `.env` produksi belum terpasang saat build.

## 10. Web server dan document root

Document root wajib `<direktori aplikasi>/public`.

Contoh Nginx: `deploy/nginx/sapa-jiwa.conf`. Sesuaikan `server_name`, `root`, dan socket PHP-FPM.

```bash
sudo cp deploy/nginx/sapa-jiwa.conf /etc/nginx/sites-available/sapa-jiwa
sudo ln -s /etc/nginx/sites-available/sapa-jiwa /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
```

Tambahkan pada blok PHP bila belum ada:

```nginx
fastcgi_param HTTPS $https if_not_empty;
```

## 11. HTTPS

Contoh Nginx yang tersedia hanya memuat `listen 80`. Tambahkan blok 443 dan pengalihan:

```nginx
server {
    listen 80;
    server_name <domain>;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl http2;
    server_name <domain>;
    ssl_certificate     /etc/letsencrypt/live/<domain>/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/<domain>/privkey.pem;
    # ... blok lokasi yang sama dengan contoh
}
```

Atau terbitkan sertifikat dengan `certbot --nginx -d <domain>`. Verifikasi:

```bash
curl -I http://<domain>     # harus 301 ke https
curl -I https://<domain>    # harus 200 dan memuat Strict-Transport-Security
```

## 12. Storage dan izin

```bash
sudo chown -R <pengguna>:www-data storage bootstrap/cache
sudo find storage bootstrap/cache -type d -exec chmod 750 {} \;
sudo find storage bootstrap/cache -type f -exec chmod 640 {} \;
```

Tidak perlu membuat symlink `public/storage`; lampiran bersifat privat dan disajikan lewat pengendali.

## 13. Queue worker

Belum dibutuhkan selama tidak ada job berantrean. Bila nanti diaktifkan:

```bash
sudo cp deploy/systemd/sapa-jiwa-queue.service /etc/systemd/system/
sudo systemctl daemon-reload
sudo systemctl enable --now sapa-jiwa-queue
```

## 14. Scheduler

```bash
sudo cp deploy/systemd/sapa-jiwa-scheduler.service deploy/systemd/sapa-jiwa-scheduler.timer /etc/systemd/system/
sudo systemctl daemon-reload
sudo systemctl enable --now sapa-jiwa-scheduler.timer
systemctl list-timers | grep sapa
```

Alternatif cron:

```cron
* * * * * cd <direktori aplikasi> && php artisan schedule:run >> /dev/null 2>&1
```

## 15. WebSocket (Reverb)

```bash
sudo cp deploy/systemd/sapa-jiwa-reverb.service /etc/systemd/system/
sudo systemctl daemon-reload
sudo systemctl enable --now sapa-jiwa-reverb
sudo systemctl status sapa-jiwa-reverb
```

Pastikan `REVERB_PORT=443` dan `REVERB_SCHEME=https`, Nginx mem-proxy `/app` dan `/apps`, lalu **build ulang aset**.

## 16. Mail

Isi `MAIL_MAILER=smtp` beserta host, port, pengguna, sandi, `MAIL_SCHEME=tls`, dan `MAIL_FROM_ADDRESS`. Uji dengan akun uji milik operator, bukan akun siswa:

```bash
php artisan tinker
# Mail::raw('uji', fn ($m) => $m->to('<email-uji-operator>')->subject('Uji SMTP'));
```

Jangan mengirim email ke pengguna nyata selama UAT.

## 17. Backup dan restore

Lihat `04-database-backup-restore.md`. Ringkas:

```bash
php artisan sapa:backup
php artisan sapa:backup:list
```

Wajib ditambahkan sebelum rilis: enkripsi arsip, salinan ke lokasi terpisah, dan uji restore di lingkungan terisolasi.

## 18. Monitoring

| Yang dipantau | Cara |
| --- | --- |
| Aplikasi hidup | `GET https://<domain>/up` |
| Galat aplikasi | `storage/logs/laravel-<tanggal>.log` |
| Backup | `storage/logs/backup.log`, isi direktori backup |
| Reverb | `journalctl -u sapa-jiwa-reverb`, port 8080 |
| Scheduler | `journalctl -u sapa-jiwa-scheduler`, `systemctl list-timers` |
| Database | `pg_isready`, jumlah koneksi, ukuran database |
| Disk | `df -h`, ukuran `storage/app/private/attachments` |

Belum ada sistem peringatan otomatis. Pemeriksaan dilakukan manual sampai alat monitoring disediakan.

## 19. Troubleshooting

| Gejala | Kemungkinan penyebab | Tindakan |
| --- | --- | --- |
| Halaman 500 setelah deploy | `APP_KEY` kosong, izin `storage` salah, atau migration belum jalan | Periksa `storage/logs/laravel-*.log`, jalankan `php artisan migrate:status`, perbaiki izin |
| Halaman menampilkan galat detail | `APP_DEBUG` masih `true` | Set `APP_DEBUG=false`, `php artisan config:cache` |
| Aset tidak termuat (404) | `public/build` tidak ikut terunggah atau build gagal | Jalankan `npm run build` di server, periksa `manifest.json` |
| Chat tidak real-time | Reverb mati atau bundel menunjuk `127.0.0.1` | Nyalakan service, periksa `wsHost` pada bundel, build ulang |
| Pesan terkirim tetapi tidak muncul | WebSocket putus; data tetap tersimpan | Muat ulang halaman; periksa log Reverb |
| Login berhasil tetapi langsung keluar | Cookie `Secure` aktif sementara diakses lewat HTTP, atau `APP_URL` salah | Akses lewat HTTPS, sesuaikan `APP_URL`, `php artisan config:clear` |
| Unggah lampiran gagal 413 | Batas Nginx terlalu kecil | Sesuaikan `client_max_body_size` dan `upload_max_filesize`/`post_max_size` |
| Lupa password tidak mengirim email | `MAIL_MAILER=log` | Isi konfigurasi SMTP, uji dengan email operator |
| Backup gagal | `pg_dump` tidak ditemukan atau versi tidak cocok | Perbaiki `PG_DUMP_PATH`, pastikan versi ≥ server |
| Scheduler tidak berjalan | Timer tidak aktif | `systemctl enable --now sapa-jiwa-scheduler.timer`, cek `schedule:list` |
| Error 419 saat mengirim formulir | Sesi kedaluwarsa atau domain cookie salah | Periksa `SESSION_DOMAIN`, `APP_URL`, waktu server |

## 20. Rollback

Ringkas (rincian di `07-rencana-deployment-rollback.md`):

```bash
php artisan down
git checkout <tag sebelumnya>
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan config:cache && php artisan route:cache && php artisan view:cache
sudo systemctl restart php8.4-fpm sapa-jiwa-reverb
php artisan up
```

Perubahan schema tidak otomatis dikembalikan. Bila rilis memuat migration yang tidak kompatibel ke belakang, rollback kode saja tidak cukup; ikuti prosedur pemulihan pada dokumen rencana rollback.

## 21. Kontak dan peran operasional

Diisi sekolah. Jangan diisi nama atau nomor rekaan.

| Peran | Nama | Kontak | Jam siap |
| --- | --- | --- | --- |
| Penanggung jawab sistem | `<isi>` | `<isi>` | `<isi>` |
| Administrator server | `<isi>` | `<isi>` | `<isi>` |
| Guru BK penanggung jawab | `<isi>` | `<isi>` | `<isi>` |
| Pengelola Sistem | `<isi>` | `<isi>` | `<isi>` |
| Kepala sekolah (pengesahan) | `<isi>` | `<isi>` | `<isi>` |
| Vendor atau pengembang | `<isi>` | `<isi>` | `<isi>` |

## 22. Larangan saat deployment

1. Jangan menjalankan `migrate:fresh`, `db:wipe`, atau `sapa:restore` pada basis data aktif.
2. Jangan mengunggah `.env` lokal pengembangan ke server.
3. Jangan menyalin `storage/logs` pengembangan ke server.
4. Jangan menyalin `public/build` dari mesin pengembangan tanpa memeriksa alamat WebSocket.
5. Jangan mengirim email ke pengguna nyata selama pengujian.
6. Jangan memakai data konseling nyata untuk smoke test.
