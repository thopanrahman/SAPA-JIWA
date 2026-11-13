# Laporan Kondisi Lingkungan — SAPA JIWA (Tahap 1)

- Tanggal pemeriksaan: 11 November 2026
- Lingkup: kesiapan komputer pengembangan dan isi repository sebelum instalasi Laravel
- Sifat dokumen: catatan pemeriksaan. Bukan bukti bahwa aplikasi sudah dibangun atau diuji.
- Metode: pembacaan dokumen proyek, inspeksi filesystem, eksekusi perintah versi, dan pemeriksaan metadata paket di Packagist.

## 1. Ringkasan

Repository berisi dokumen saja (belum ada kode Laravel, belum ada `.git`, belum ada `.env`). Tool utama sudah tersedia, tetapi **lingkungan belum siap** karena tiga hal: PHP yang aktif di PATH masih 8.0.30 (di bawah syarat Laravel 13), ekstensi PostgreSQL belum diaktifkan, dan PostgreSQL belum terpasang sama sekali.

Status keseluruhan: **belum siap** — 3 penghambat wajib, 3 perbaikan disarankan.

## 2. Isi repository saat ini

| Item | Kondisi |
|---|---|
| `AGENTS.md` | Ada (6.135 byte) |
| `PRD.md` | Ada (16.051 byte) |
| `README.md` | Ada (3.049 byte) |
| `docs/design.md` | Ada (12.405 byte) |
| `docs/SRS.md` | Ada (7.852 byte) |
| `docs/ERD.md` | Ada (8.119 byte) |
| `docs/implementation-plan.md` | Ada (6.750 byte) |
| Kode aplikasi | Belum ada |
| `.git` | Belum ada (belum repository Git) |
| `.env` | Belum ada |
| `vendor/`, `node_modules/` | Belum ada |

Kesimpulan: proyek berada pada titik "dokumen lengkap, implementasi belum dimulai". Sesuai `README.md`, hal ini memang status yang dinyatakan.

## 3. Kondisi tool yang terpasang

| Tool | Versi terdeteksi | Lokasi | Status untuk SAPA JIWA |
|---|---|---|---|
| PHP (aktif di PATH) | 8.0.30 (ZTS, VS2019 x64) | `C:\xampp\php\php.exe` | **Tidak memenuhi** — Laravel 13 butuh PHP `^8.3` |
| PHP (Laragon) | 8.4.24 (ZTS, VS2022 x64) | `C:\laragon\bin\php\php-8.4.24-Win32-vs17-x64\php.exe` | **Memenuhi** — kandidat utama |
| PHP (Laragon, lama) | 8.1.10 | `C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php.exe` | Tidak dipakai |
| Composer | 2.10.2 | `C:\ProgramData\ComposerSetup\bin\composer.bat` (+ `composer.phar`) | Berfungsi, tetapi ada 2 advisory keamanan yang sudah diperbaiki di 2.10.3+ |
| Node.js | 24.21.0 | `C:\Users\thopa\AppData\Local\Author Software\nvm\installs\v24.21.0\node.exe` | Memenuhi |
| npm | 12.2.2 | ikut Node.js | Memenuhi |
| Git | 2.51.2.windows.1 | `C:\Program Files\Git\cmd\git.exe` | Memenuhi |
| PostgreSQL | **tidak terpasang** | — | **Penghambat** |
| `psql` | tidak ada di PATH | — | **Penghambat** |
| Laravel installer | tidak ada | — | Opsional (dapat memakai `composer create-project`) |
| winget | 1.29.380 | `C:\Users\thopa\AppData\Local\Microsoft\WindowsApps\winget.exe` | Tersedia untuk instalasi PostgreSQL |
| Laragon | terpasang, tidak berjalan | `C:\laragon` | Menyediakan PHP 8.4.24, Apache, Nginx, Node, Git |

### 3.1 Ekstensi PHP pada 8.4.24

Sudah aktif: `bcmath`, `ctype`, `curl`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `tokenizer`, `xml`, `zip`.
Belum aktif (DLL tersedia di folder `ext`): `pdo_pgsql`, `pgsql`, `sodium`, `opcache`.

Uji muat sementara dengan `php -d extension=pdo_pgsql -d extension=pgsql` berhasil: kedua ekstensi termuat. Artinya tidak perlu unduh DLL tambahan, cukup mengaktifkan di `php.ini`.

Batas PHP saat ini: `memory_limit=512M`, `upload_max_filesize=2G`, `post_max_size=2G`. Untuk kebutuhan lampiran (10 MB/file, 50 MB/pengiriman) nilai ini sudah longgar.

### 3.2 Sumber daya mesin

| Item | Nilai |
|---|---|
| OS | Windows 11 Home Single Language (build 10.0.26200) |
| RAM | 15,3 GB |
| Disk C: | 35 GB bebas dari 279 GB |
| Disk D: | 87,1 GB bebas dari 195 GB |
| Lokasi proyek | `D:\Punya Thopan\Bantu bantu\SAPA_JIWA_` |

RAM dan ruang disk cukup untuk Laravel + PostgreSQL + Vite. Catatan: ruang C: relatif sempit, jadi simpan proyek, `vendor/`, dan `node_modules/` di D: (sudah begitu), serta arahkan data PostgreSQL ke D: bila instalasi dipasang di C:.

### 3.3 Konektivitas

| Tujuan | Hasil |
|---|---|
| `repo.packagist.org` | HTTP 200 |
| `registry.npmjs.org` | HTTP 200 |
| Git remote | belum ada remote |

Instalasi dependency dapat dilakukan.

## 4. Masalah yang ditemukan

### Wajib diperbaiki sebelum instalasi Laravel

| ID | Masalah | Dampak | Tindakan |
|---|---|---|---|
| P-01 | `php` di PATH menunjuk XAMPP 8.0.30 | `composer create-project` dan `artisan` akan gagal karena Laravel 13 mensyaratkan PHP `^8.3` | Ubah urutan PATH agar PHP 8.4.24 Laragon menang, atau panggil PHP Laragon secara eksplisit |
| P-02 | `pdo_pgsql` dan `pgsql` belum aktif di `C:\laragon\bin\php\php-8.4.24-Win32-vs17-x64\php.ini` | Laravel tidak dapat terhubung ke PostgreSQL | Hapus tanda `;` pada `;extension=pdo_pgsql` dan `;extension=pgsql` |
| P-03 | PostgreSQL belum terpasang (tidak ada service, tidak ada `psql`, tidak ada folder `C:\Program Files\PostgreSQL`) | Database utama belum tersedia; migrasi dan pengujian tidak bisa dijalankan | Pasang PostgreSQL 17.11 atau 18.6 via winget |

### Disarankan

| ID | Masalah | Dampak | Tindakan |
|---|---|---|---|
| S-01 | Composer 2.10.2 memiliki 2 advisory: CVE-2026-59944 (medium) dan CVE-2026-84361 (high), keduanya diperbaiki pada 2.10.3+ | Risiko keamanan rantai pasok saat memasang paket | `composer self-update` (versi stabil saat ini 2.11.2) |
| S-02 | Repository belum diinisialisasi sebagai Git | Tidak ada riwayat perubahan, tidak ada dasar untuk `.gitignore` | `git init` dan buat `.gitignore` Laravel sebelum commit pertama |
| S-03 | `unzip`/7-Zip tidak terdeteksi oleh Composer | Ekstraksi arsip paket lebih lambat | Opsional; abaikan bila instalasi berjalan normal |

### Catatan lingkungan (bukan masalah)

- Apache/Nginx/MySQL Laragon dan XAMPP sedang tidak berjalan; port 80, 443, 8080, 5173 bebas.
- XAMPP dan Laragon terpasang bersamaan. Ini sumber kebingungan versi PHP; jangan menambah instalasi PHP ketiga.
- `opcache` belum aktif untuk CLI. Tidak wajib untuk pengembangan, relevan untuk performa produksi di server.

## 5. Rekomendasi versi teknologi

Diverifikasi dari metadata paket pada 11 November 2026:

| Komponen | Rekomendasi | Dasar |
|---|---|---|
| PHP | **8.4.24** (Laragon, sudah ada) | `laravel/framework` v13.42.0 mensyaratkan `php: ^8.3` |
| Laravel | **13.x** (`^13.0`, saat ini v13.42.0) | Rilis stabil terbaru; dokumentasi resmi aktif di 13.x |
| Composer | **2.11.2** | Versi stabil terbaru; 2.10.2 mengandung advisory yang sudah ditambal |
| Node.js | **24.21.0** (sudah ada) | Memenuhi kebutuhan Vite pada starter kit Laravel 13 |
| npm | **12.2.2** (sudah ada) | Ikut Node.js |
| PostgreSQL | **17.11** (utama) atau **18.6** | Keduanya tersedia di winget; driver `pdo_pgsql` PHP 8.4 kompatibel. Konfirmasi tabel dukungan resmi Laravel saat instalasi |
| Reverb | `laravel/reverb` v1.13.0 (mensyaratkan `php: ^8.2`) | Dipasang pada tahap chat real-time, bukan Tahap 1 |
| Tailwind CSS + Alpine.js | Ikut starter kit Laravel 13 | Versi final dikunci di `package-lock.json` saat instalasi; jangan tetapkan manual sebelum terpasang |

Alasan tidak memilih PHP 8.0.30 atau 8.1.10: keduanya di bawah syarat minimum Laravel 13 dan sudah melewati masa dukungan keamanan aktif.

Alternatif bila ingin lebih konservatif: Laravel 12.x (v12.72.0, `php: ^8.2`). Namun tidak ada alasan teknis memilih versi lebih lama karena PHP 8.4 sudah tersedia.

## 6. Checklist persiapan sebelum instalasi Laravel

Wajib — harus selesai semua:

- [ ] P-01 Aktifkan PHP 8.4.24 sebagai `php` default (PATH) dan pastikan `php -v` menampilkan 8.4.24
- [ ] P-02 Aktifkan `pdo_pgsql` dan `pgsql` di `php.ini` PHP 8.4.24
- [ ] P-02 Verifikasi: `php -m` memuat `pdo_pgsql` dan `pgsql`; `php -r "print_r(PDO::getAvailableDrivers());"` memuat `pgsql`
- [ ] P-03 Pasang PostgreSQL (17.11 atau 18.6) dan pastikan service berjalan
- [ ] P-03 Buat role aplikasi khusus (bukan superuser) dan database `sapa_jiwa` beserta database uji `sapa_jiwa_test`
- [ ] P-03 Verifikasi koneksi: `psql -U <role> -d sapa_jiwa -c "select version();"`
- [ ] Pastikan password database hanya disimpan di `.env` lokal, tidak di commit

Disarankan:

- [ ] S-01 `composer self-update` ke 2.11.2
- [ ] S-02 `git init`, buat `.gitignore` Laravel, commit pertama berisi dokumen
- [ ] Pastikan `composer` memakai PHP 8.4.24 (`composer diagnose` menampilkan PHP 8.4.24)
- [ ] Putuskan lokasi `PGDATA` bila disk C: menipis
- [ ] Siapkan `.env.example` tanpa nilai rahasia

Belum perlu pada Tahap 1 (jangan dikerjakan lebih awal):

- Laravel installer global (cukup `composer create-project`)
- Reverb, Echo, queue worker
- SMTP/penyedia email transaksional
- Nginx, HTTPS, domain
- Malware scanner lampiran

## 7. Perintah yang dijalankan saat pemeriksaan

Tidak ada perubahan konfigurasi yang dilakukan. Perintah berikut hanya membaca kondisi:

```powershell
php -v
composer --version
composer diagnose
node -v
npm -v
git --version
psql --version
php -m
php --ini
php -d extension=pdo_pgsql -d extension=pgsql -r "var_dump(extension_loaded('pdo_pgsql'));"
winget search PostgreSQL
```

Pemeriksaan versi Laravel dilakukan lewat metadata Packagist `laravel/framework` (v13.42.0 → `php: ^8.3`) dan `laravel/reverb` (v1.13.0 → `php: ^8.2`), bukan dari ingatan.

## 8. Langkah berikutnya

1. Selesaikan checklist wajib P-01 sampai P-03.
2. Ulangi verifikasi `php -v`, `php -m`, dan `psql`.
3. Baru masuk Tahap 2: `composer create-project laravel/laravel` dan konfigurasi koneksi PostgreSQL.
4. Perbarui `README.md` (bagian status) hanya setelah instalasi benar-benar berhasil dan diuji.

## 9. Hal yang masih perlu keputusan atau validasi

- Apakah PostgreSQL dipasang di C: atau D: (terkait ruang disk C: yang tersisa 35 GB).
- Nama role dan nama database final.
- Apakah XAMPP tetap dipertahankan atau dihapus agar tidak ada dua versi PHP di PATH. Ini keputusan pemilik mesin, bukan keputusan teknis otomatis.
- Versi PostgreSQL final (17 atau 18) — sebaiknya disamakan dengan rencana server produksi agar perilaku lokal dan produksi tidak berbeda.
