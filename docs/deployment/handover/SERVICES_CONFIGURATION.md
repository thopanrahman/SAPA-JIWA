# Panduan Konfigurasi Layanan Background & Antivirus — SAPA JIWA

Dokumen ini menjelaskan seluruh layanan pendukung yang harus dijalankan di sisi server Linux agar SAPA JIWA berfungsi penuh di produksi:
1. **Laravel Reverb** (WebSocket real-time)
2. **Laravel Scheduler** (Cron / systemd timer — **WAJIB**)
3. **Queue Worker** (**OPSIONAL** untuk rilis awal)
4. **ClamAV Daemon & Freshclam** (**WAJIB** untuk unggahan lampiran di produksi)
5. **Ringkasan Komponen yang Tidak Otomatis Dikelola aaPanel**

> [!IMPORTANT]
> **Jangan Mengasumsikan aaPanel Menyiapkan Layanan Ini Secara Otomatis**:
> aaPanel hanya mengelola Nginx, PHP-FPM, dan (opsional) PostgreSQL/Cron dasar. **Laravel Reverb**, **systemd unit**, serta **ClamAV (`clamav-daemon` + `clamav-freshclam`)** wajib dipasang dan dikonfigurasi secara manual oleh Administrator Server melalui terminal Linux.

---

## 1. Ringkasan Status Layanan Berdasarkan Audit Kode Aktual

| Layanan | Status Kebutuhan | Mekanisme Pengelolaan Disarankan | Perintah Utama |
|---|---|---|---|
| **PHP-FPM & Nginx** | **WAJIB** | aaPanel / `systemd` | Melayani HTTP/HTTPS dan proxy WebSocket |
| **PostgreSQL** | **WAJIB** | `systemd` (`postgresql.service`) / aaPanel | Menyimpan data, sesi, cache, audit log |
| **Laravel Scheduler** | **WAJIB** | Cron OS / Cron aaPanel / `systemd` timer | `php artisan schedule:run` setiap 1 menit |
| **Laravel Reverb** | **Sangat Disarankan** *(fallback HTTP aman bila mati)* | `systemd` (`sapa-jiwa-reverb.service`) atau Supervisor aaPanel | `php artisan reverb:start --host=127.0.0.1 --port=8080` |
| **ClamAV (`clamd` + `freshclam`)** | **WAJIB untuk fitur lampiran produksi** *(fail-closed mutlak)* | `systemd` (`clamav-daemon`, `clamav-freshclam`) | Unix socket `/run/clamav/clamd.ctl` |
| **Queue Worker** | **OPSIONAL saat ini** (`0` kelas `ShouldQueue`) | `systemd` (`sapa-jiwa-queue.service`, pasang hanya bila kelak diperlukan) | `php artisan queue:work --sleep=1 --tries=3 --timeout=90` |
| **Redis** | **TIDAK DIGUNAKAN** | Tidak perlu dipasang | — |

---

## 2. Konfigurasi Laravel Reverb (WebSocket Real-Time)

Template siap pakai tersedia di `docs/deployment/handover/templates/sapa-jiwa-reverb.service.example`.

### A. Pemasangan Menggunakan `systemd` *(Direkomendasikan)*

- **Pelaksana**: Administrator Server.
- **Tujuan**: Menjalankan Laravel Reverb sebagai daemon persisten pada `127.0.0.1:8080` yang otomatis hidup saat reboot dan otomatis restart bila crash.
- **Direktori**: Root aplikasi (`<APP_DIR>`).
- **Pengguna / Hak Akses**: `root` / `sudo`.
- **Hasil yang Diharapkan**: Layanan `sapa-jiwa-reverb` berstatus `active (running)` dan port `127.0.0.1:8080` berstatus `LISTEN`.

```bash
# 1. Salin template unit systemd
sudo cp docs/deployment/handover/templates/sapa-jiwa-reverb.service.example /etc/systemd/system/sapa-jiwa-reverb.service

# 2. Edit User, Group, WorkingDirectory, dan path binary PHP!
#    - aaPanel      : User=www, Group=www, WorkingDirectory=/www/wwwroot/<DOMAIN>, ExecStart=/www/server/php/84/bin/php artisan reverb:start --host=127.0.0.1 --port=8080
#    - Linux standar: User=sapa, Group=www-data, WorkingDirectory=/var/www/sapa-jiwa, ExecStart=/usr/bin/php8.4 artisan reverb:start --host=127.0.0.1 --port=8080
sudo nano /etc/systemd/system/sapa-jiwa-reverb.service

# 3. Aktifkan dan jalankan layanan
sudo systemctl daemon-reload
sudo systemctl enable --now sapa-jiwa-reverb.service

# 4. Verifikasi status & port loopback (PASTIKAN 127.0.0.1:8080, BUKAN 0.0.0.0:8080!)
sudo systemctl status sapa-jiwa-reverb.service --no-pager
sudo ss -ltnp | grep 8080
```

### B. Alternatif: Supervisor Manager di aaPanel

Jika tim IT lebih memilih memantau proses Reverb melalui **App Store → Supervisor Manager** di aaPanel (localhost):
- **Name**: `sapa-jiwa-reverb`
- **Run User**: `www`
- **Run Dir**: `/www/wwwroot/<DOMAIN_SEKOLAH>`
- **Start Command**: `/www/server/php/84/bin/php artisan reverb:start --host=127.0.0.1 --port=8080`
- **Processes**: `1`

> **Catatan**: Pilih **salah satu** saja (`systemd` ATAU Supervisor aaPanel), jangan menjalankan keduanya bersamaan agar tidak terjadi konflik port `8080`.

---

## 3. Konfigurasi Laravel Scheduler (**WAJIB**)

Scheduler menjalankan 3 perintah terjadwal di `routes/console.php`:
1. `sapa:backup` — Harian (default pukul `01:00` UTC, dapat diubah melalui Dashboard Pengelola Sistem).
2. `sapa:ops:check` — Setiap jam (`hourly`) untuk mendeteksi jadwal backup terlewat dan peringatan kapasitas disk.
3. `sapa:retention-notify` — Harian pukul `07:00` UTC untuk notifikasi berakhirnya retensi 1 tahun siswa lulus.

Pilih **salah satu** dari dua cara berikut:

### Pilihan 1 — Cron Linux `/etc/cron.d/sapa-jiwa` *(Paling Sederhana & Universal)*

Template ada di `docs/deployment/handover/templates/crontab-sapa-jiwa.example`.

- **Pelaksana**: Administrator Server.
- **Tujuan**: Menjalankan `php artisan schedule:run` tepat setiap 1 menit sebagai user aplikasi.
- **Direktori**: Direktori mana saja.
- **Pengguna / Hak Akses**: `root` / `sudo`.
- **Hasil yang Diharapkan**: File `/etc/cron.d/sapa-jiwa` terpasang dengan izin `644` milik `root:root`, dan log cron menunjukkan eksekusi tiap menit tanpa error.

```bash
# Sesuaikan user (www / sapa), direktori aplikasi, dan path PHP CLI:
sudo tee /etc/cron.d/sapa-jiwa >/dev/null <<'CRON'
SHELL=/bin/bash
PATH=/usr/local/sbin:/usr/local/bin:/sbin:/bin:/usr/sbin:/usr/bin
* * * * * www cd /www/wwwroot/<DOMAIN_SEKOLAH> && /www/server/php/84/bin/php artisan schedule:run >> /var/log/sapa-jiwa/scheduler.log 2>&1
CRON
sudo chmod 644 /etc/cron.d/sapa-jiwa
```

*(Jika memakai **Cron aaPanel**: buat tugas tipe **Shell Script**, periode **N Minutes = 1**, isi skrip `sudo -u www bash -c 'cd /www/wwwroot/<DOMAIN_SEKOLAH> && /www/server/php/84/bin/php artisan schedule:run'` — namun `/etc/cron.d/sapa-jiwa` lebih ringan dan tidak bergantung antarmuka panel.)*

### Pilihan 2 — `systemd` Timer

Template tersedia di `templates/sapa-jiwa-scheduler.service.example` dan `templates/sapa-jiwa-scheduler.timer.example`:

- **Pelaksana**: Administrator Server.
- **Tujuan**: Menjalankan `schedule:run` setiap menit melalui `systemd` timer.
- **Direktori**: Root aplikasi (`<APP_DIR>`).
- **Pengguna / Hak Akses**: `root` / `sudo`.
- **Hasil yang Diharapkan**: `systemctl list-timers` menampilkan `sapa-jiwa-scheduler.timer` aktif.

```bash
sudo cp docs/deployment/handover/templates/sapa-jiwa-scheduler.service.example /etc/systemd/system/sapa-jiwa-scheduler.service
sudo cp docs/deployment/handover/templates/sapa-jiwa-scheduler.timer.example /etc/systemd/system/sapa-jiwa-scheduler.timer
sudo nano /etc/systemd/system/sapa-jiwa-scheduler.service   # sesuaikan User, Group, WorkingDirectory, PHP binary
sudo systemctl daemon-reload
sudo systemctl enable --now sapa-jiwa-scheduler.timer
systemctl list-timers --all | grep sapa-jiwa
```

### Verifikasi Jadwal Terdaftar di Laravel

- **Pelaksana**: Administrator Server.
- **Tujuan**: Memverifikasi 3 tugas terjadwal terbaca benar oleh aplikasi.
- **Direktori**: `<APP_DIR>`.
- **Pengguna / Hak Akses**: `<APP_USER>` (`www` / `sapa`).
- **Hasil yang Diharapkan**: Tampil 3 baris: `sapa:backup`, `sapa:ops:check`, dan `sapa:retention-notify`.

```bash
cd "$APP_DIR"
sudo -u "$APP_USER" "$PHP_BIN" artisan schedule:list
```

---

## 4. Konfigurasi Queue Worker (**OPSIONAL Saat Ini**)

Berdasarkan audit kode aktual, belum ada kelas job `ShouldQueue` sehingga queue worker **belum wajib diaktifkan** pada rilis awal ini.

Apabila di masa depan ditambahkan job asinkron (mis. antrean SMTP), aktifkan unit template `templates/sapa-jiwa-queue.service.example`:

- **Pelaksana**: Administrator Server *(hanya bila dibutuhkan)*.
- **Tujuan**: Menjalankan worker antrean database Laravel secara persisten.
- **Direktori**: `<APP_DIR>`.
- **Pengguna / Hak Akses**: `root` / `sudo`.
- **Hasil yang Diharapkan**: `sapa-jiwa-queue.service` berstatus `active (running)`.

```bash
sudo cp docs/deployment/handover/templates/sapa-jiwa-queue.service.example /etc/systemd/system/sapa-jiwa-queue.service
sudo nano /etc/systemd/system/sapa-jiwa-queue.service   # sesuaikan User, Group, WorkingDirectory, PHP binary
sudo systemctl daemon-reload
sudo systemctl enable --now sapa-jiwa-queue.service
sudo systemctl status sapa-jiwa-queue.service --no-pager
```

---

## 5. Konfigurasi ClamAV Daemon & Freshclam (**WAJIB untuk Lampiran Produksi**)

> [!WARNING]
> **Periksa Sisa RAM Terlebih Dahulu**:
> `clamav-daemon` (`clamd`) membutuhkan **~1,5 GB hingga 2,0 GB RAM residen** untuk memuat basis data signature virus di memori. Jalankan `free -h` sebelum memasang ClamAV; pastikan server memiliki ruang RAM memadai (dan swap 2–4 GB) agar tidak memicu *OOM Killer* yang mengganggu PostgreSQL atau website sekolah lain.

### 5.1 Instalasi `clamav-daemon` dan `clamav-freshclam`

- **Pelaksana**: Administrator Server.
- **Tujuan**: Memasang mesin pemindai antivirus ClamAV dan updater database signature `freshclam`.
- **Direktori**: Direktori mana saja.
- **Pengguna / Hak Akses**: `root` / `sudo`.
- **Hasil yang Diharapkan**: Paket `clamav-daemon` dan `clamav-freshclam` terpasang.

```bash
sudo apt update
sudo apt install -y clamav-daemon clamav-freshclam
```

### 5.2 Unduh Signature Awal (`freshclam`)

- **Pelaksana**: Administrator Server.
- **Tujuan**: Mengunduh database signature virus (`main.cvd`, `daily.cvd`, `bytecode.cvd`) sebelum menyalakan `clamd`.
- **Direktori**: Direktori mana saja.
- **Pengguna / Hak Akses**: `root` / `sudo`.
- **Hasil yang Diharapkan**: `freshclam` selesai tanpa error dan berkas `.cvd`/`.cld` tersimpan di `/var/lib/clamav/`.

```bash
sudo systemctl stop clamav-freshclam
sudo freshclam
sudo systemctl enable --now clamav-freshclam
ls -lh /var/lib/clamav/
```

*(Jika server berada di balik proxy HTTP sekolah, konfigurasi `HTTPProxyServer` dan `HTTPProxyPort` pada `/etc/clamav/freshclam.conf` sebelum menjalankan `sudo freshclam`. Jika server benar-benar offline tanpa internet, siapkan mirror lokal `PrivateMirror` menggunakan `cvdupdate`.)*

### 5.3 Konfigurasi Unix Socket Privat (`/etc/clamav/clamd.conf`)

Jangan pernah membuka port TCP `3310` ke jaringan publik (`0.0.0.0`). Gunakan Unix domain socket lokal `/run/clamav/clamd.ctl` dengan izin `0660` sesuai template `docs/deployment/handover/templates/clamd-local.conf.example`.

Pastikan parameter berikut aktif pada `/etc/clamav/clamd.conf`:

```conf
LocalSocket /run/clamav/clamd.ctl
LocalSocketGroup clamav
LocalSocketMode 660
User clamav

# Pastikan TCPSocket dan TCPAddr TIDAK dibuka ke jaringan publik (komentari keduanya)
StreamMaxLength 25M
MaxFileSize 25M
MaxScanSize 50M
MaxRecursion 16
MaxFiles 10000
ReadTimeout 30
CommandReadTimeout 15
```

### 5.4 Izin Grup `clamav` bagi User PHP-FPM & Verifikasi Kesehatan

- **Pelaksana**: Administrator Server.
- **Tujuan**: Memberi izin baca/tulis pada socket `/run/clamav/clamd.ctl` kepada user PHP-FPM (`www` pada aaPanel atau `www-data` pada Linux standar), menyalakan `clamav-daemon`, lalu menguji koneksi dari SAPA JIWA.
- **Direktori**: `<APP_DIR>`.
- **Pengguna / Hak Akses**: `root` / `sudo` (untuk `usermod`/`systemctl`), lalu `<APP_USER>` (untuk `artisan`).
- **Hasil yang Diharapkan**: `php artisan sapa:clamav:health` menampilkan **`Daemon ClamAV merespons PONG dan siap memindai lampiran.`** dengan exit code `0`.

```bash
# 1. Tambahkan user PHP-FPM ke grup clamav (ganti www dengan www-data bila Linux standar)
sudo usermod -aG clamav www
# Jika user aplikasi berbeda dari user PHP-FPM (mis. sapa), tambahkan juga:
# sudo usermod -aG clamav sapa

# 2. Aktifkan dan jalankan clamav-daemon
sudo systemctl enable --now clamav-daemon
sudo systemctl status clamav-daemon --no-pager

# 3. Verifikasi izin socket (harus srw-rw---- clamav clamav)
ls -la /run/clamav/clamd.ctl

# 4. Restart PHP-FPM agar keanggotaan grup clamav baru langsung berlaku
sudo /etc/init.d/php-fpm-84 restart
# (Atau pada Linux standar: sudo systemctl restart php8.4-fpm)

# 5. Aktifkan CLAMAV_ENABLED=true di .env lalu refresh config cache
cd "$APP_DIR"
# Pastikan CLAMAV_ENABLED=true dan CLAMAV_SOCKET=/run/clamav/clamd.ctl di .env
sudo -u "$APP_USER" "$PHP_BIN" artisan config:cache

# 6. Uji langsung dari aplikasi SAPA JIWA
sudo -u "$APP_USER" "$PHP_BIN" artisan sapa:clamav:health
```

### 5.5 Perilaku Fail-Closed Jika `clamav-daemon` Berhenti

- Jika `clamav-daemon` mati, crash, atau kehabisan memori:
  - Seluruh unggahan lampiran baru **ditolak sementara (`422`)** tanpa membocorkan detail teknis server kepada pengguna.
  - Seluruh berkas sementara di `storage/app/private/attachments-staging/` otomatis dihapus bersih.
  - Aplikasi mencatat `AuditLog` (`attachment.scan_failed`) dan memicu `SystemAlert` di Pusat Notifikasi Kendala (`/admin/kendala`).
  - **Chat teks tanpa lampiran dan unduhan lampiran lama yang sudah `clean` tetap berjalan normal.**

---

## 6. Rotasi Log Layanan (`/var/log/sapa-jiwa/`)

- **Pelaksana**: Administrator Server.
- **Tujuan**: Mencegah log Reverb dan Scheduler tumbuh tak terbatas di `/var/log/sapa-jiwa/`.
- **Direktori**: Direktori mana saja.
- **Pengguna / Hak Akses**: `root` / `sudo`.
- **Hasil yang Diharapkan**: `logrotate` mengompresi dan membatasi retensi log layanan menjadi 14 hari.

```bash
sudo tee /etc/logrotate.d/sapa-jiwa >/dev/null <<'LOGROTATE'
/var/log/sapa-jiwa/*.log {
    daily
    missingok
    rotate 14
    compress
    delaycompress
    notifempty
    copytruncate
}
LOGROTATE
```

---

## 7. Ringkasan Pemeriksaan Seluruh Layanan

Jalankan perintah berikut untuk memastikan seluruh layanan inti berjalan sehat sekaligus:

- **Pelaksana**: Administrator Server.
- **Tujuan**: Memeriksa status seluruh layanan produksi dalam satu ringkasan.
- **Direktori**: `<APP_DIR>`.
- **Pengguna / Hak Akses**: `root` / `sudo`.
- **Hasil yang Diharapkan**: Seluruh layanan wajib berstatus `active`, port `5432` & `8080` hanya di `127.0.0.1`, `sapa:clamav:health` mengembalikan `PONG`, dan `sapa:ops:check` sukses.

```bash
sudo systemctl is-active postgresql sapa-jiwa-reverb clamav-daemon clamav-freshclam
sudo ss -ltnp | grep -E ':(80|443|5432|8080)\b'
cd "$APP_DIR" && sudo -u "$APP_USER" "$PHP_BIN" artisan sapa:clamav:health
cd "$APP_DIR" && sudo -u "$APP_USER" "$PHP_BIN" artisan sapa:ops:check
```
