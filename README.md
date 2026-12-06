# SAPA JIWA V2

Ruang cerita digital dan pendampingan diri untuk siswa MTs Muhammadiyah 1 Samarinda. V2 mempertahankan tampilan dan alur utama V1, tetapi memakai autentikasi baru, dua peran saja, dan ruang konseling yang berjalan sebagai simulasi aplikasi.

> **Status:** implementasi V2 selesai dan teruji secara lokal. **Belum dideploy ke produksi.** Tidak ada layanan berbayar, kredensial eksternal, atau data siswa nyata yang dipakai.

## 1. Ruang lingkup V2

- **Peran:** hanya `student` dan `teacher`. Keduanya memakai halaman, fitur, dan hak akses yang sama; role hanya ditampilkan sebagai identitas akun.
- **Registrasi mandiri:** nama lengkap, email, role, password, dan konfirmasi password. Email dinormalisasi ke huruf kecil dan wajib unik.
- **Verifikasi email wajib:** akun belum terverifikasi tidak dapat memakai area terautentikasi.
- **Login:** email + password. Role selalu dibaca dari database, bukan dari input pengguna.
- **Ruang Cerita:** keluhan dan percakapan pribadi tetap dapat dipakai sebagai simulasi. Tidak ada pengiriman nyata ke Guru BK, penugasan konselor, atau penanganan kasus nyata.
- **Pengumuman:** hanya baca. Tidak ada pembuatan/pengubahan pengumuman dari aplikasi.
- **Tanpa area publik Admin/Guru BK:** tidak ada registrasi admin, dashboard admin, atau pengelolaan konten.
- **Data sintetis:** seeder dan pengujian tidak memakai data pribadi.

## 2. Stack

| Lapisan | Teknologi |
|---|---|
| Backend | Laravel 13.42.0, PHP 8.4.24 |
| Tampilan | Blade, Tailwind CSS 4, Alpine.js 3 |
| Build | Vite 8.3.8 |
| Database | PostgreSQL 17.11 |
| Chat real-time | Laravel Reverb + Laravel Echo (WebSocket) |
| Penyimpanan lampiran | Private local storage |
| Email lokal | `MAIL_MAILER=log` |

Versi aktual dependency dicatat di `composer.lock` dan `package-lock.json`.

## 3. Isolasi database

V2 **wajib** memakai database sendiri dan tidak boleh terhubung ke database V1.

| Item | Nilai V2 |
|---|---|
| Database aplikasi | `sapa_jiwa_v2` |
| Database pengujian | `sapa_jiwa_v2_test` |
| Role aplikasi | `sapa_jiwa_app` |
| Koneksi | PostgreSQL lokal |

- V1 berada di `..\Bantu bantu\SAPA_JIWA_` dan tidak diubah.
- Proyek bertingkat `SAPA_JIWA_\SAPA-JIWA` tidak diubah.
- Rahasia database hanya ada di `.env` lokal; `.env` tidak boleh di-commit.
- Jangan menjalankan `migrate:fresh` pada database yang belum dikonfirmasi.

## 4. Instalasi lokal

```powershell
composer install
npm install
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate
npm run build
```

Contoh nilai `.env` (isi password dengan kredensial lokal Anda):

```dotenv
APP_NAME="SAPA JIWA"
APP_URL=http://localhost:8000
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=sapa_jiwa_v2
DB_USERNAME=sapa_jiwa_app
DB_PASSWORD=<password lokal, jangan di-commit>
MAIL_MAILER=log
```

Jalankan server:

```powershell
php artisan serve
```

Buka `http://127.0.0.1:8000`.

Pada lingkungan ini, gunakan PHP Laragon 8.4.24 secara eksplisit bila `php` di `PATH` masih menunjuk versi lama:

```powershell
C:\laragon\bin\php\php-8.4.24-Win32-vs17-x64\php.exe artisan serve
```

## 5. Data demo sintetis

Setelah `php artisan migrate --seed` (hanya pada database V2 yang sudah dikonfirmasi):

| Peran | Email | Password |
|---|---|---|
| Guru | `guru.contoh@sapa-jiwa.test` | `DemoPassword!2026` |
| Siswa | `siswa.satu@sapa-jiwa.test` | `DemoPassword!2026` |
| Siswa | `siswa.dua@sapa-jiwa.test` | `DemoPassword!2026` |
| Siswa | `siswa.tiga@sapa-jiwa.test` | `DemoPassword!2026` |

Seeder membuat 1 guru, 3 siswa, 2 cerita, 2 percakapan, 3 pesan, 2 pengumuman (satu draf), 2 pesan motivasi sistem, dan notifikasi sambutan. Semua data fiktif.

## 6. Alur autentikasi

### Registrasi

`GET/POST /register` (hanya tamu, throttle 5/menit).

- Field: `name`, `email`, `role` (`student`/`teacher`), `password`, `password_confirmation`.
- Email di-`trim` dan diubah ke huruf kecil sebelum validasi dan penyimpanan.
- Unik secara case-insensitive melalui indeks `users_email_lower_unique`.
- Password minimal 15 karakter dan maksimal 72 byte; disimpan dengan hash Laravel.
- Role tidak dapat diubah lewat profil atau request lain.

### Verifikasi email

- `GET /email/verify` — halaman pemberitahuan.
- `GET /email/verify/{id}/{hash}` — tautan bertanda tangan Laravel; dapat dibuka tanpa login.
- `POST /email/verification-notification` — kirim ulang dengan throttle.
- Pengguna yang belum terverifikasi dialihkan ke halaman verifikasi dan tidak dapat membuka area aplikasi.
- Di lokal, tautan verifikasi/reset tercatat di `storage/logs/laravel.log`.

### Login, logout, reset

- `GET/POST /login` — email + password, throttle 10/menit.
- Role dibaca dari database setelah kredensial valid.
- Session ID diregenerasi saat login; logout memvalidasi CSRF dan menghapus sesi.
- Reset password memakai token sekali pakai dan respons generik untuk mencegah enumerasi akun.
- Ganti password: `GET/POST /password/change`.
- Persetujuan privasi: `GET/POST /privasi`.

## 7. Peta fitur dan route utama

| Fitur | Route |
|---|---|
| Publik | `/`, `/kenali-perasaan`, `/ruang-cerita`, `/pesan-untuk-jiwa`, `/butuh-bantuan`, `/tentang-kami` |
| Dashboard bersama | `/dashboard` |
| Profil sendiri | `/profil`, `/profil/ubah`, `PUT /profil` |
| Cerita/keluhan | `/keluhan`, `/keluhan/baru`, `/keluhan/{complaint}` |
| Ruang percakapan | `/percakapan`, `POST /pesan/{conversation}` |
| Edit/sembunyikan pesan | `PATCH /pesan/{message}`, `POST /pesan/{message}/sembunyikan` |
| Lampiran privat | `GET /lampiran/{attachment}`, `POST /lampiran/{attachment}/sembunyikan` |
| Pengumuman | `/pengumuman`, `/pengumuman/{announcement}` |
| Notifikasi sendiri | `/notifikasi` |
| Lapor kendala | `/laporkan-kendala` |

Tidak ada route `admin.*`, `counselor.*`, `student.dashboard`, atau `help` di V2. Path lama tersebut menghasilkan 404, bukan halaman tersembunyi.

## 8. Perilaku Ruang Cerita (simulasi)

- Keluhan dan pesan adalah entitas terpisah; pesan tidak memiliki `complaint_id`.
- Setiap akun memiliki satu ruang percakapan permanen.
- Pemilik ruang dapat mengirim pesan tanpa penugasan Guru BK; `messages.assignment_id` nullable.
- Hanya pemilik percakapan yang dapat membaca, mengirim, mengedit pesan sendiri, menyembunyikan, atau mengunduh lampiran.
- Tidak ada notifikasi lintas pengguna untuk keluhan/pesan, karena tidak ada peran pendamping di V2.
- Tidak ada akun Guru BK palsu, penugasan, atau balasan otomatis yang mengaku berasal dari Guru BK.
- Pesan dan lampiran tetap tersimpan privat; lampiran hanya dapat diunduh pemilik dan setelah status pemindaian aman.

## 9. Keamanan

- Password: minimal 15 karakter, maksimal 72 byte, hash Laravel.
- Email: lowercase, unik case-insensitive, verifikasi wajib.
- CSRF pada form; validasi server-side; escaping Blade.
- Throttle login, registrasi, verifikasi ulang, reset, keluhan, pesan, unduhan lampiran, dan laporan kendala.
- Session ID regeneration, idle timeout 30 menit, batas absolut sesi.
- Policy kepemilikan untuk keluhan, percakapan, pesan, lampiran, pengumuman, dan notifikasi.
- Lampiran divalidasi MIME/signature, dipindai malware secara fail-closed bila scanner aktif, dan disimpan di disk privat.
- Header keamanan dan CSP ketat; font di-host sendiri.
- Audit log tidak memuat isi keluhan, isi pesan, password, atau token.

## 10. Pengujian dan build

Perintah yang dijalankan pada 6 Desember 2026:

```powershell
php artisan test
npm run build
```

Hasil aktual:

- `php artisan test`: **191 tes lulus, 1.960 assertion**, 0 gagal.
- `php -l`: **176 file PHP** di `app/`, `routes/`, `tests/`, dan `database/` tanpa syntax error.
- `npm run build`: berhasil; Vite 8.3.8, 15 modul, `public/build/manifest.json` dibuat.

Cakupan tes mencakup autentikasi, verifikasi email, reset password, role, registrasi, profil, keluhan, chat, lampiran, pengumuman, notifikasi, keamanan sesi, CSP, kebijakan akses, dan ketiadaan route admin/counselor.

## 11. Deployment

**Belum ada deployment produksi.** Evaluasi Railway/Neon tersedia di [`docs/deployment/11-railway-neon-evaluation.md`](docs/deployment/11-railway-neon-evaluation.md). Deployment memerlukan persetujuan, kredensial, domain, email transaksional, dan keputusan sekolah; lihat juga [`docs/deployment/09-laporan-kesiapan.md`](docs/deployment/09-laporan-kesiapan.md).

## 12. Keterbatasan yang diketahui

- Ini bukan layanan darurat dan bukan pengganti pendampingan profesional.
- Ruang Cerita adalah simulasi; tidak ada pengiriman nyata ke Guru BK.
- Area admin/Guru BK dan laporan V1 tidak tersedia melalui route V2.
- Kode/view V1 yang tidak terpakai masih ada di repository, tetapi tidak dapat diakses lewat route V2.
- Uji end-to-end WebSocket dengan dua browser dan Reverb belum dijalankan pada sesi ini; konfigurasi dan event diuji otomatis.
- Belum ada deployment produksi, load test, UAT sekolah, atau backup off-site.

## 13. Dokumen

- [`docs/V2-SCOPE.md`](docs/V2-SCOPE.md) — keputusan dan batas V2.
- [`docs/V2-IMPLEMENTATION-REPORT.md`](docs/V2-IMPLEMENTATION-REPORT.md) — laporan implementasi faktual.
- [`docs/authentication.md`](docs/authentication.md) — autentikasi dan otorisasi V2.
- [`docs/registration.md`](docs/registration.md) — registrasi mandiri V2.
- [`docs/complaints.md`](docs/complaints.md) — keluhan V2.
- [`docs/chat.md`](docs/chat.md) — percakapan dan lampiran V2.
- [`docs/information.md`](docs/information.md) — pengumuman, motivasi, notifikasi, bantuan.
- [`docs/ERD.md`](docs/ERD.md) — model data dan aturan integritas.
- [`docs/database.md`](docs/database.md) — struktur tabel dan migration.
- [`docs/deployment/11-railway-neon-evaluation.md`](docs/deployment/11-railway-neon-evaluation.md) — evaluasi deployment.
- [`PRD.md`](PRD.md), [`docs/design.md`](docs/design.md), [`docs/SRS.md`](docs/SRS.md) — dokumen produk/desain historis; perubahan V2 dijelaskan di `docs/V2-SCOPE.md`.

## 14. Prinsip privasi

Jangan memasukkan data siswa sungguhan, NIS/NIK, isi keluhan/chat, password, token, atau kredensial server ke repository, prompt AI, issue publik, maupun contoh kode. Gunakan data sintetis untuk semua pengembangan dan pengujian.
