# Deployment dan Serah Terima (Tahap 12)

- Status: **belum dieksekusi**. Server, domain, dan akun belum tersedia; artikel ini adalah runbook yang siap dijalankan.
- Prasyarat keputusan sekolah: server sekolah atau VPS, domain/subdomain, akun email pengirim, persetujuan UAT.

## 1. Kebutuhan server

| Komponen | Rekomendasi |
|---|---|
| OS | Ubuntu Server 24.04 LTS |
| Web server | Nginx |
| PHP | 8.4 + PHP-FPM, ekstensi `pgsql`, `pdo_pgsql`, `mbstring`, `xml`, `zip`, `intl`, `bcmath` |
| Database | PostgreSQL 17 |
| Node.js | 22/24 (untuk build aset) |
| Proses persisten | Reverb, queue worker, scheduler |

Minimal: 2 vCPU, 4 GB RAM, 40 GB SSD. 200 pengguna bersamaan memerlukan uji beban terpisah.

## 2. Langkah instalasi

```bash
# 1. Pengguna & direktori
sudo adduser --disabled-login sapa
sudo mkdir -p /var/www/sapa-jiwa /var/log/sapa-jiwa
sudo chown -R sapa:www-data /var/www/sapa-jiwa /var/log/sapa-jiwa

# 2. Kode
sudo -u sapa git clone <repository> /var/www/sapa-jiwa
cd /var/www/sapa-jiwa

# 3. Dependency
composer install --no-dev --optimize-autoloader
npm ci && npm run build

# 4. Environment
cp deploy/env.production.example .env
php artisan key:generate
# isi DB, Reverb, MAIL, APP_URL

# 5. Database
php artisan migrate --force

# 6. Hak akses
sudo chown -R sapa:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache

# 7. Optimasi
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## 3. Nginx, PHP-FPM, HTTPS

1. Salin `deploy/nginx/sapa-jiwa.conf` ke `/etc/nginx/sites-available/`, sesuaikan `server_name`, `root`, dan socket PHP-FPM.
2. Aktifkan situs, lalu `nginx -t && systemctl reload nginx`.
3. Terbitkan sertifikat: `certbot --nginx -d sapa.example.sch.id`.
4. Pastikan `/app` mem-proxy ke Reverb (8008/8080) dan `REVERB_SCHEME=https`, `REVERB_PORT=443`.

## 4. Layanan persisten

```bash
sudo cp deploy/systemd/sapa-jiwa-*.service deploy/systemd/sapa-jiwa-scheduler.timer /etc/systemd/system/
sudo systemctl daemon-reload
sudo systemctl enable --now sapa-jiwa-reverb sapa-jiwa-queue sapa-jiwa-scheduler.timer
sudo systemctl status sapa-jiwa-reverb sapa-jiwa-queue
```

Cek scheduler: `systemctl list-timers | grep sapa`.

## 5. Backup terpisah

- Scheduler menjalankan `sapa:backup` pukul 01:00 (retensi 30 hari, arsip bulanan 3 bulan).
- Wajib: enkripsi arsip + salin ke lokasi off-site (mis. object storage/rsync ke server lain).
- Jadwalkan uji restore triwulanan di lingkungan terisolasi.
- Catat RPO target 24 jam dan RTO 12 jam; buktikan lewat latihan.

## 6. Monitoring

- Uptime halaman `/up` (health check bawaan Laravel).
- Log: `storage/logs/laravel.log`, `queue.err.log`, `reverb.err.log`, `scheduler.err.log`.
- Metrik: CPU/RAM/disk, koneksi PostgreSQL, queue lag, jumlah koneksi Reverb, ukuran storage, kegagalan backup.
- Notifikasi kegagalan backup ke Pengelola (prosedur manual sampai otomatisasi tersedia).

## 7. Verifikasi pasca-deploy

- [ ] `php artisan about` menampilkan environment production
- [ ] Login tiap role berhasil
- [ ] HTTPS aktif; cookie `Secure`
- [ ] WebSocket tersambung (chat muncul tanpa reload)
- [ ] Unggah/unduh lampiran privat berfungsi
- [ ] Email verifikasi & reset terkirim lewat SMTP
- [ ] Backup manual & terjadwal berjalan
- [ ] Log tidak memuat data sensitif

## 8. UAT dan serah terima

Checklist UAT (diisi bersama Guru BK dan sekolah):

- [ ] Registrasi siswa dengan kode aktivasi (data sintetis)
- [ ] Kirim keluhan + prioritas
- [ ] Pilih/ganti Guru BK dan verifikasi batas akses riwayat
- [ ] Chat real-time dua perangkat + lampiran
- [ ] Pengumuman, motivasi, notifikasi
- [ ] Laporan agregat & individu, cetak PDF
- [ ] Penghapusan data siswa (data uji) + ledger
- [ ] Backup/restore di lingkungan uji
- [ ] Kompatibilitas browser (Chrome, Edge, Firefox, Safari; mobile)
- [ ] Kebijakan privasi & prosedur keadaan mendesak disahkan sekolah

Serah terima:

- Akses repository, akun server, domain/DNS, dan email pengirim diserahkan ke sekolah.
- Dokumentasi: README, `docs/*`, runbook ini, prosedur backup/restore, SOP insiden.
- Daftar akun Pengelola Sistem dan prosedur rotasi kredensial.

## 9. Rollback

1. Hentikan queue/Reverb.
2. `git checkout <tag-stabil>` lalu `composer install --no-dev`.
3. Restore database dari backup terakhir (lihat `docs/backup.md`).
4. Jalankan `php artisan migrate --force` bila perlu.
5. Nyalakan layanan dan verifikasi.

## 10. Blocker saat ini

- Server/VPS, domain, dan akun email **belum tersedia**; deployment belum dapat dieksekusi.
- Sertifikat TLS dan DNS harus dimiliki sekolah.
- UAT, persetujuan kepala sekolah, dan pengesahan kebijakan privasi belum dilakukan.
- Temuan kritis pada `docs/security-report.md` (malware scan, enkripsi backup) harus selesai lebih dulu.
