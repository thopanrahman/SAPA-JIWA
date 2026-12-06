# Kebutuhan Server dan Infrastruktur — SAPA JIWA

Dokumen ini mendefinisikan kebutuhan server **berdasarkan audit aktual kode sumber dan dependensi SAPA JIWA** (`composer.json`, `composer.lock`, `package.json`, `package-lock.json`, `config/*.php`, `routes/console.php`, `app/Services/*`).

> [!NOTE]
> **Transparansi Fakta vs Asumsi**:
> - **Fakta Kode**: Kebutuhan versi runtime, ekstensi, biner, dan protokol yang dituntut langsung oleh kode aplikasi.
> - **Rekomendasi / Asumsi Belum Terverifikasi**: Estimasi CPU, RAM, kapasitas disk, dan target 200 pengguna bersamaan belum diuji beban pada perangkat keras server fisik sekolah sehingga **wajib diverifikasi** terhadap kondisi nyata server MTs Muhammadiyah 1 Samarinda.

---

## 1. Sistem Operasi Linux yang Direkomendasikan

| Aspek | Rekomendasi | Keterangan |
|---|---|---|
| **OS Utama** | **Ubuntu Server 24.04 LTS** atau **Ubuntu Server 22.04 LTS** (64-bit `x86_64` / `amd64`) | Kompatibel penuh dengan aaPanel, repositori PPA PHP 8.4 (`ondrej/php`), repositori resmi PostgreSQL (PGDG), `systemd`, dan paket `clamav-daemon`. |
| **Alternatif** | **Debian 12 (Bookworm)** 64-bit | Stabil, ringan, kompatibel dengan aaPanel dan seluruh paket di atas. |
| **Catatan Distro Lain** | Rocky Linux / AlmaLinux 9 (jika server sudah berjalan dengan aaPanel berbasis RHEL) | Dapat digunakan bila PHP 8.3+/8.4, PostgreSQL 14+, dan ClamAV tersedia; sesuaikan perintah `apt` menjadi `dnf` dan nama layanan/user (`nginx`/`www`). |

*Asumsi belum terverifikasi*: OS dan arsitektur CPU aktual pada server fisik sekolah belum diketahui (lengkapi di `SERVER_INFORMATION_CHECKLIST.md`).

---

## 2. PHP dan Ekstensi Wajib

### A. Versi PHP

| Butir | Kebutuhan Aktual (`composer.json` / `composer.lock`) |
|---|---|
| **Minimum** | **PHP 8.3** (`"php": "^8.3"`) |
| **Direkomendasikan (Teruji)** | **PHP 8.4** (teruji penuh pada PHP `8.4.24` dengan Laravel `13.42.0`) |
| **Mode Runtime** | **PHP-FPM** untuk web request + **PHP CLI** (versi mayor yang sama) untuk Artisan, Reverb, Scheduler, dan Composer |

### B. Ekstensi PHP Wajib (Diverifikasi dari `composer.lock` & Kode Aplikasi)

| Kelompok | Ekstensi PHP | Alasan Kebutuhan di Kode SAPA JIWA |
|---|---|---|
| **Database** | `pdo`, `pdo_pgsql`, `pgsql` | Koneksi utama PostgreSQL (`DB_CONNECTION=pgsql`), session, cache, dan query. |
| **Inti Laravel & Keamanan** | `ctype`, `curl`, `filter`, `hash`, `json`, `mbstring`, `openssl`, `pcre`, `session`, `tokenizer`, `bcmath` | Framework Laravel 13, enkripsi sesi, hashing bcrypt, enkripsi backup **AES-256-GCM** (`BackupCryptoService`), dan HTTP client Reverb/Pusher. |
| **Lokalisasi** | `intl` | Pemformatan tanggal/waktu Bahasa Indonesia (`translatedFormat()`) pada timeline chat, dashboard, dan laporan. |
| **Lampiran & MIME** | `fileinfo` | Deteksi tipe MIME isi berkas sesungguhnya (`new \finfo(FILEINFO_MIME_TYPE)`) pada `AttachmentService`. |
| **Backup & Spreadsheet** | `zip`, `zlib`, `xml`, `xmlreader`, `xmlwriter`, `dom`, `libxml`, `simplexml`, `iconv`, `gd` | Pengarsipan lampiran (`ZipArchive`), impor/ekspor roster & laporan XLSX (`phpoffice/phpspreadsheet`), serta verifikasi gambar (`getimagesize`). |
| **Kinerja & Daemon** | `opcache`, `pcntl`, `posix` | `opcache` untuk performa PHP-FPM produksi; `pcntl` & `posix` untuk pengelolaan proses/sinyal Laravel Reverb dan Queue Worker di Linux. |

### C. Fungsi PHP yang TIDAK BOLEH Diblokir (`disable_functions`) — **Khusus Perhatian aaPanel**

aaPanel secara default memblokir beberapa fungsi PHP di `php.ini`. Pastikan fungsi berikut **diizinkan (dihapus dari `disable_functions`)** pada versi PHP yang dipakai SAPA JIWA:

| Fungsi PHP | Dibutuhkan Oleh | Dampak Jika Diblokir |
|---|---|---|
| `proc_open` | `BackupManagerService` (`Illuminate\Support\Facades\Process` menjalankan `pg_dump` & `pg_restore`) serta `composer` | Backup dan restore database gagal total; `composer install` gagal. |
| `putenv`, `getenv` | Composer dan perintah CLI Artisan tertentu | Instalasi dependency atau beberapa utilitas CLI dapat gagal. |
| `stream_socket_client`, `stream_set_timeout` | `ClamAvSocketScanner` (koneksi Unix/TCP socket ke `clamd`) | Pemindaian ClamAV gagal dan unggahan lampiran tertolak fail-closed. |
| `pcntl_signal`, `pcntl_async_signals`, `pcntl_alarm`, `pcntl_waitpid` *(minimal di PHP CLI)* | Laravel Reverb & Queue Worker | Layanan Reverb/worker tidak berhenti secara aman (*graceful shutdown*). |

---

## 3. Composer

- **Kebutuhan**: **Composer 2.x** (teruji pada Composer `2.11.2`).
- **Kegunaan**: Memasang dependensi PHP produksi menggunakan lockfile (`composer install --no-dev --optimize-autoloader`).
- **Akses Jaringan Saat Instalasi**: Membutuhkan akses HTTPS keluar ke `packagist.org` / `github.com` saat instalasi atau pembaruan paket (kecuali vendor dibangun pada lingkungan staging Linux identik dengan versi PHP dan arsitektur CPU yang sama).

---

## 4. Node.js dan npm (Khusus Tahap Build)

- **Kebutuhan Versi**: **Node.js 22.13+ LTS** atau **Node.js 24 LTS** beserta **npm** bawaan (lockfile `package-lock.json` dibuat pada Node `24.21.0` / npm `12.2.2`; Vite 8 dan `@rolldown/binding` mensyaratkan minimal `^20.19.0 || >=22.12.0`, sedangkan dependensi lockfile lain mensyaratkan `>=22.13.0`).
- **Apakah Dibutuhkan Saat Runtime?**: **TIDAK.** Node.js hanya digunakan saat build aset frontend (`npm ci && npm run build`) untuk menghasilkan bundel statis di `public/build/`.
- **Catatan Sangat Penting**: Karena kunci publik WebSocket (`VITE_REVERB_APP_KEY`) dan host/skema WebSocket ditanamkan oleh Vite ke dalam berkas JS saat build, **`npm ci && npm run build` WAJIB dijalankan setelah `REVERB_APP_KEY` produksi ditetapkan di `.env`** (baik langsung di server sekolah maupun di mesin build Linux terpisah yang menggunakan nilai `VITE_REVERB_*` produksi).

---

## 5. PostgreSQL dan Kompatibilitas

| Butir | Kebutuhan Aktual |
|---|---|
| **Versi Minimum** | **PostgreSQL 14+** (teruji penuh pada **PostgreSQL 17.11**) |
| **Versi Direkomendasikan** | **PostgreSQL 16 atau 17** (melalui repositori resmi PGDG atau paket OS LTS terbaru) |
| **Fitur yang Digunakan Kode** | Tipe `jsonb`, `timestampTz`, partial unique index, `CHECK` constraint, dan trigger **PL/pgSQL** (`audit_logs_prevent_mutation()`) |
| **Utilitas CLI Wajib** | `pg_dump` dan `pg_restore` (**versi mayor HARUS sama atau lebih baru** dari server PostgreSQL) |
| **Isolasi Jaringan** | Hanya mendengar pada `127.0.0.1:5432` (loopback lokal), **TIDAK** dibuka ke jaringan publik |
| **Driver Framework** | Session (`sessions`), cache (`cache`, `cache_locks`), dan antrean (`jobs`) memakai PostgreSQL — **Redis tidak dibutuhkan** |

---

## 6. Web Server (Nginx) dan Kompatibilitas aaPanel

- **Web Server Direkomendasikan**: **Nginx** (terpasang melalui aaPanel di `/www/server/nginx/` atau paket OS `/etc/nginx/`).
- **Document Root Wajib**: `<direktori-aplikasi>/public` (contoh: `/www/wwwroot/sapajiwa.<domain-sekolah>/public` atau `/var/www/sapa-jiwa/public`). **Dilarang keras** mengarahkan document root ke root repository.
- **Dukungan Wajib**:
  - HTTPS/TLS 1.2 & 1.3 + redirect HTTP (80) → HTTPS (443).
  - Reverse proxy WebSocket (`Upgrade` & `Connection "Upgrade"`) pada path `/app` menuju `127.0.0.1:8080`.
  - Pemblokiran akses publik ke `/apps`, berkas tersembunyi (`/.env`, `/.git`), dan seluruh file di luar `public/`.
  - `client_max_body_size 55M` (mengakomodasi batas aplikasi 5 lampiran × 10 MB = 50 MB + overhead multipart).
  - `fastcgi_read_timeout 120s` (mengakomodasi pemindaian ClamAV, impor roster XLSX, dan ekspor laporan).

---

## 7. Laravel Reverb (Layanan WebSocket)

- **Status**: **Sangat disarankan aktif** untuk chat real-time dan notifikasi kendala Pengelola Sistem. Jika Reverb berhenti sementara, aplikasi tetap berjalan aman melalui fallback HTTP (`SafeBroadcast`), tetapi pesan baru baru tampil setelah halaman dimuat ulang.
- **Binding Internal**: Hanya mendengar pada loopback `127.0.0.1:8080` (`php artisan reverb:start --host=127.0.0.1 --port=8080`). Browser mengaksesnya lewat `wss://<DOMAIN_SEKOLAH>/app` melalui Nginx.
- **Process Manager**: `systemd` (prioritas) atau Supervisor di aaPanel agar otomatis restart bila terjadi kendala.

---

## 8. Queue Worker

- **Status Berdasarkan Audit Kode Saat Ini**: **OPSIONAL (Belum wajib dijalankan pada rilis awal).**
  - Hasil pemeriksaan kode sumber: **0 kelas** mengimplementasikan `ShouldQueue`. Seluruh 4 event broadcast memakai `ShouldBroadcastNow`, dan pemindaian ClamAV berjalan sinkron saat upload.
  - Tabel `jobs`, `job_batches`, dan `failed_jobs` tetap tersedia dari migrasi standar.
- **Kapan Menjadi Wajib?**: Jika di masa depan pengiriman email atau pemrosesan berat diubah menjadi asinkron. Template unit `systemd` (`sapa-jiwa-queue.service.example`) telah disiapkan agar mudah diaktifkan kapan saja.

---

## 9. Laravel Scheduler (Cron / Systemd Timer)

- **Status**: **WAJIB AKTIF setiap menit.**
- **Tugas Terjadwal di `routes/console.php`**:
  1. `sapa:backup` — Harian (default pukul `01:00` UTC; jadwal dapat disesuaikan lewat Pengaturan Sistem Pengelola), membuat backup terenkripsi database + lampiran dan arsip bulanan setiap tanggal 1.
  2. `sapa:ops:check` — Setiap jam (`hourly`), mendeteksi jadwal backup terlewat (> 26 jam default) dan ambang kapasitas disk (>= 85% default) lalu memicu peringatan operasional.
  3. `sapa:retention-notify` — Harian pukul `07:00` UTC, memberi notifikasi kepada Guru BK apabila data siswa lulus melewati masa retensi 1 tahun (penghapusan tetap manual atas keputusan Guru BK).
- **Eksekusi**: Melalui Cron OS (`/etc/cron.d/sapa-jiwa`), Cron aaPanel (Shell Script tiap 1 menit), atau `systemd` timer.

---

## 10. ClamAV Daemon dan Freshclam

- **Status**: **WAJIB di produksi untuk mengaktifkan unggahan lampiran chat.**
- **Mengapa Wajib?**: Aplikasi menerapkan kebijakan **fail-closed mutlak pada `APP_ENV=production`**. Apabila `CLAMAV_ENABLED=false` atau daemon `clamd` tidak merespons `PING` → `PONG`, **seluruh unggahan lampiran chat otomatis ditolak (`422`)** demi mencegah penyebaran malware (sementara chat teks tetap bekerja normal).
- **Komponen Linux**:
  - `clamav-daemon` (`clamd`): Berjalan dengan Unix domain socket lokal `/run/clamav/clamd.ctl` (`0660`, grup `clamav`) — **dilarang** membuka TCP port `3310` ke jaringan publik.
  - `clamav-freshclam`: Memperbarui database signature virus secara berkala (`database.clamav.net`, mendukung HTTP proxy atau mirror lokal internal jika server di intranet terbatas).
- **Catatan aaPanel**: ClamAV **tidak** tersedia otomatis melalui App Store aaPanel; wajib dipasang manual lewat paket OS (`apt install clamav-daemon clamav-freshclam`) oleh administrator server.

---

## 11. Kapasitas Penyimpanan (Disk)

| Direktori / Partisi | Sifat Data | Estimasi Awal *(Asumsi — Wajib Dipantau)* |
|---|---|---|
| Kode aplikasi + `vendor/` + `public/build/` | Statis per rilis | ~300–500 MB |
| Database PostgreSQL (`sapa_jiwa`) | Teks keluhan, chat, roster, audit log, sesi | Awal < 500 MB; tumbuh beberapa GB per tahun ajaran |
| `storage/app/private/attachments/` | Lampiran chat privat (maks 10 MB/file, 50 MB/pesan) | Sangat bergantung volume unggahan siswa/Guru BK; disarankan alokasi awal >= 20 GB |
| `storage/app/private/attachments-staging/` & `attachments-quarantine/` | Area sementara & isolasi file terinfeksi | Berada di luar `attachments/` agar tidak masuk backup |
| `/var/lib/clamav` | Database signature ClamAV (`main.cvd`, `daily.cvd`, `bytecode.cvd`) | ~1–2 GB |
| `/var/backups/sapa-jiwa` *(harus di luar folder aplikasi)* | Backup harian 30 hari + bulanan 3 bulan (DB + lampiran terenkripsi) | Disarankan >= 2× sampai 3× ukuran total (DB + lampiran); minimal >= 20–30 GB terpisah |

- **Rekomendasi Total Ruang Disk Tersedia untuk SAPA JIWA**: Minimum **40 GB SSD**, disarankan **80 GB+ SSD** (terpisah dari kebutuhan website sekolah lainnya yang sudah berjalan di server fisik yang sama).

---

## 12. Permission Direktori dan Pengguna Sistem

| Jalur | Kepemilikan (aaPanel) | Kepemilikan (Linux Standar) | Mode | Catatan |
|---|---|---|---|---|
| Direktori aplikasi (kode sumber) | `root:www` atau `sapa:www` | `sapa:www-data` | Dir `755` / File `644` | Web server hanya butuh hak baca untuk kode PHP. |
| `.env` | `www:www` atau `sapa:www` | `sapa:www-data` | **`640`** | Tidak boleh terbaca user lain (`o-rwx`). |
| `storage/` & `bootstrap/cache/` | `www:www` | `sapa:www-data` | Dir **`775`** / File **`664`** *(atau `750`/`640` bila user PHP-FPM = pemilik)* | Wajib dapat ditulisi PHP-FPM, Scheduler, dan Reverb. |
| `/var/backups/sapa-jiwa` | `www:www` *(atau user runner backup)* | `sapa:www-data` | **`750`** (file `640`) | Di luar direktori aplikasi dan di luar web root. |
| `/var/log/sapa-jiwa` | `www:www` | `sapa:www-data` | **`750`** | Log layanan `systemd` Reverb/Scheduler. |
| `/run/clamav/clamd.ctl` | `clamav:clamav` | `clamav:clamav` | **`660`** | Tambahkan user PHP-FPM (`www` atau `www-data`) ke grup `clamav`. |

> **Penting**: Jangan pernah menggunakan `chmod 777` pada `storage/` atau direktori mana pun, dan **jangan** menjalankan `php artisan storage:link` (lampiran bersifat privat dan disajikan eksklusif melalui `AttachmentController`).

---

## 13. Kebutuhan Port dan Firewall

| Port | Protokol | Akses yang Diizinkan | Kegunaan |
|---|---|---|---|
| **80** | TCP | Publik / Jaringan Sekolah | Redirect HTTP → HTTPS dan verifikasi ACME Let's Encrypt |
| **443** | TCP | Publik / Jaringan Sekolah | Layanan utama HTTPS dan WebSocket `wss://` (`/app`) |
| **SSH** *(mis. 22/custom)* | TCP | **Hanya IP Administrator IT** | Manajemen server (jika diaktifkan) |
| **aaPanel** *(mis. 7800/8888)* | TCP | **`127.0.0.1` (Localhost saja)** | Sesuai kebijakan sekolah: **dilarang** dibuka ke publik |
| **5432** (PostgreSQL) | TCP | **`127.0.0.1` saja** | **Dilarang** dibuka ke publik/LAN |
| **8080** (Laravel Reverb) | TCP | **`127.0.0.1` saja** | Hanya diproksikan oleh Nginx lokal; **dilarang** dibuka ke publik |
| **3310** (ClamAV TCP, jika dipakai) | TCP | **`127.0.0.1` saja** (lebih baik pakai Unix socket) | **Dilarang** dibuka ke publik/LAN |
| **Outbound 443 / 587 / 465** | TCP | Keluar dari server | Update OS/Composer/npm, `freshclam`, dan pengiriman email SMTP |

---

## 14. SSL/TLS (HTTPS)

- **Wajib** di produksi (syarat mutlak PRD dan keamanan aplikasi).
- Tanpa HTTPS valid: cookie sesi `SESSION_SECURE_COOKIE=true` tidak akan dikirim browser (pengguna tidak bisa login), HSTS tidak aktif, dan WebSocket `wss://` ditolak browser.
- Pilihan sertifikat: Let's Encrypt (otomatis via aaPanel / Certbot), sertifikat komersial/wildcard sekolah, atau terminasi TLS di reverse proxy depan yang disetujui sekolah.

---

## 15. Backup Lokal dan Backup Terpisah (Off-Site)

- **Backup Lokal**: Disimpan pada direktori absolut di luar folder aplikasi (`SAPA_BACKUP_PATH=/var/backups/sapa-jiwa`), terenkripsi otomatis dengan **AES-256-GCM** + checksum SHA-256.
- **Backup Terpisah (Off-Site — Wajib Menurut PRD)**: Salinan backup terenkripsi **wajib** disalin ke media/lokasi terpisah dari server fisik utama (NAS sekolah, server cadangan melalui NFS/SMB/SSHFS `local_mount`, atau object storage S3/MinIO — catatan: driver `s3` memerlukan instalasi paket tambahan `league/flysystem-aws-s3-v3`).
- **Penyimpanan Kunci Enkripsi**: Nilai `SAPA_BACKUP_ENCRYPTION_KEY` **wajib** disimpan terpisah dari server dan terpisah dari arsip backup (mis. *password manager* / brankas IT sekolah). Kehilangan kunci berarti arsip `.enc` tidak dapat dipulihkan selamanya.

---

## 16. SMTP (Layanan Email Transaksional)

- **Kegunaan di Kode**:
  1. Verifikasi email akun siswa baru (`User implements MustVerifyEmail`).
  2. Reset password melalui email.
  3. Verifikasi perubahan alamat email profil.
- **Bukan untuk Notifikasi Aktivitas**: Sesuai PRD, notifikasi keluhan/chat hanya tampil di website, tidak dikirim melalui email.
- **Konfigurasi**: Membutuhkan host SMTP, port (`587` dengan `MAIL_SCHEME=tls` atau `465` dengan `MAIL_SCHEME=smtps`), kredensial SMTP, alamat pengirim resmi (`MAIL_FROM_ADDRESS`), serta catatan DNS SPF/DKIM pada domain sekolah agar email tidak masuk spam.
- **Dampak Jika Belum Tersedia**: Registrasi siswa baru yang mewajibkan verifikasi email dan fitur lupa password via email tidak dapat berfungsi nyata.

---

## 17. Estimasi Kebutuhan RAM dan CPU

> [!WARNING]
> **Asumsi Belum Terverifikasi**: Karena server fisik sekolah juga menjalankan **website sekolah lainnya** dan uji beban (load test 200 pengguna bersamaan sesuai target PRD) belum dijalankan pada mesin target, angka di bawah adalah **rekomendasi alokasi khusus SAPA JIWA** di luar kebutuhan website lain yang sudah berjalan.

| Komponen | Alokasi Minimum (Tanpa ClamAV) | Alokasi Direkomendasikan (Dengan ClamAV Aktif — Produksi Penuh) | Catatan |
|---|---|---|---|
| **CPU** | 2 core/vCPU khusus SAPA JIWA | **4 core/vCPU** (total server menyesuaikan beban situs lain) | Diperlukan untuk PHP-FPM, PostgreSQL, pemindaian ClamAV, kompresi backup, dan ekspor XLSX. |
| **RAM** | 4 GB *(hanya layak untuk uji awal tanpa `clamd`)* | **6 GB – 8 GB khusus SAPA JIWA** *(atau total server >= 8–16 GB jika berbagi dengan situs lain)* | **`clamd` sendiri membutuhkan ~1,5–2,0 GB RAM residen** dan dapat melonjak saat reload `freshclam`. Mengaktifkan `clamd` pada sisa RAM < 2,5 GB berisiko menyebabkan *Out-Of-Memory (OOM) kill*. |
| **Swap (Linux)** | 2 GB | **2 GB – 4 GB** | Sebagai pengaman lonjakan memori sementara saat `freshclam` reload atau build Vite, bukan pengganti RAM utama. |
| **Disk SSD** | 40 GB ruang kosong | **80 GB+ ruang kosong** | Mencakup DB, lampiran privat, `/var/lib/clamav`, dan retensi backup 30 hari + 3 bulan. |

---

## 18. Ringkasan Informasi Server yang Masih Belum Tersedia

Seluruh parameter aktual server fisik MTs Muhammadiyah 1 Samarinda yang belum diketahui dirangkum menjadi formulir isian pada dokumen **`SERVER_INFORMATION_CHECKLIST.md`** agar dapat dilengkapi oleh Tim IT Sekolah sebelum instalasi dimulai.
