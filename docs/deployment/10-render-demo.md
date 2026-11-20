# Demo Publik di Render (Free Tier)

Dokumen ini menjelaskan cara menjalankan SAPA JIWA sebagai **demo publik** di Render memakai satu web service Docker dan satu Render Postgres. Ini **bukan** panduan produksi sekolah dan tidak mengubah status kesiapan rilis pada `09-laporan-kesiapan.md`.

> **Batas tegas:** demo ini hanya boleh berisi data sintetis dari `DemoDataSeeder`. Jangan memasukkan data siswa, NIS, keluhan, chat, lampiran, atau kredensial nyata. URL demo bersifat publik dan kredensial demo diketahui umum.

## 1. Ringkasan arsitektur

```
Browser (HTTPS/WSS)
        │
        ▼
Render edge proxy (TLS berakhir di sini)
        │  HTTP + X-Forwarded-*
        ▼
┌─────────────────────────────────────────────────────────────┐
│ Satu container Docker (Render web service, free)            │
│                                                             │
│  Nginx :$PORT ──► PHP-FPM 127.0.0.1:9000 ──► Laravel        │
│     │                                                       │
│     ├── /app, /apps ──► Reverb 127.0.0.1:8080 (WebSocket)   │
│     │                                                       │
│  Supervisor ──► Nginx, PHP-FPM, Reverb, scheduler           │
│                                                             │
│  storage/app/private  ← lampiran (disk ephemeral)           │
└─────────────────────────────────────────────────────────────┘
        │
        ▼
Render Postgres 18 (free, region Singapore)
```

- **Satu service** dipilih agar WebSocket Reverb dapat diproksikan same-origin melalui Nginx. Tidak ada service Reverb terpisah, tidak ada CORS, dan tidak ada masalah `ws://` di halaman HTTPS.
- **Nginx** mendengarkan port dari environment `PORT` (Render memberi `10000`). Nginx meneruskan `X-Forwarded-Proto`, `X-Forwarded-Host`, `X-Forwarded-Port`, dan `X-Forwarded-For` ke PHP-FPM.
- **Reverb** hanya mendengarkan di `127.0.0.1:8080`. Browser terhubung ke `wss://<domain>/app/...`; Laravel mengirim event ke `http://127.0.0.1:8080`.
- **Scheduler** berjalan di container yang sama. Tidak ada queue worker karena saat ini tidak ada job `ShouldQueue`.
- **Lampiran** tetap di disk privat `storage/app/private/attachments` dan diunduh lewat `AttachmentController` yang diperiksa policy. Tidak ada symlink publik.

## 2. Berkas yang dipakai

| Berkas | Fungsi |
| --- | --- |
| `Dockerfile` | Multi-stage: dependency PHP + ekstensi, build aset Vite, lalu runtime Nginx/PHP-FPM/Reverb/scheduler |
| `.dockerignore` | Mengecualikan `.env`, `.git`, `vendor`, `node_modules`, `public/build`, isi storage, test, dan dokumen dari build context |
| `render.yaml` | Blueprint Render: web service free + Postgres 18 free di Singapore |
| `deploy/render/entrypoint.sh` | Validasi environment, migration, seed demo opsional, cache produksi, lalu menjalankan Supervisor |
| `deploy/render/nginx.conf.template` | Nginx dengan `${PORT}`, proxy PHP-FPM, dan proxy Reverb `/app` + `/apps` |
| `deploy/render/php-fpm-www.conf` | Pool PHP-FPM (`clear_env = no`, 5 worker) |
| `deploy/render/php.ini` | Batas unggah, OPcache, log ke stderr |
| `deploy/render/supervisord.conf` | Nginx, PHP-FPM, Reverb, scheduler |
| `bootstrap/app.php` | Dukungan `TRUSTED_PROXIES` untuk TLS di edge proxy |
| `resources/js/echo.js` | Fallback host/port/skema Reverb ke origin browser saat `VITE_REVERB_*` tidak diisi |
| `deploy/env.production.example` | Contoh env produksi; `MAIL_SCHEME` dan `TRUSTED_PROXIES` sudah diselaraskan |

## 3. Perbedaan dengan runbook produksi VPS

| Hal | Produksi VPS (`06-panduan-deployment.md`) | Demo Render |
| --- | --- | --- |
| Reverb | Service systemd terpisah, biasanya subdomain/port sendiri | Proses di container yang sama, same-origin `/app` |
| Alamat WebSocket di bundel | Dibangun dari `.env` produksi | Hanya `VITE_REVERB_APP_KEY` yang ditanam; host/port/skema mengikuti origin browser |
| TLS | Nginx + sertifikat sendiri | TLS berakhir di edge Render; container menerima HTTP |
| Cookie `Secure` | `SESSION_SECURE_COOKIE=true` | Sama, ditambah `TRUSTED_PROXIES=*` |
| Database | PostgreSQL server sendiri | Render Postgres 18, koneksi internal |
| Lampiran | Disk server persisten | Disk ephemeral; hilang saat restart/redeploy/spin-down |
| Email | SMTP sekolah | `MAIL_MAILER=log`; email hanya masuk log Render |
| Backup | `sapa:backup` + salinan off-site | Backup lokal tidak durabel; bukan backup produksi |
| Scheduler | systemd timer | `schedule:work` di Supervisor; ikut berhenti saat service tidur |

Build Docker sengaja **tidak** menyalin `.env` dan tidak menanam `VITE_REVERB_HOST`, `VITE_REVERB_PORT`, atau `VITE_REVERB_SCHEME`. Karena itu, build yang sama tetap benar ketika nama host `onrender.com` berubah. Konsekuensinya, build lokal dengan `.env` pengembangan tetap menanam nilai lokal; itu hanya untuk pengembangan.

## 4. Prasyarat

1. Akun Render (free) dan repository Git yang dapat diakses Render.
2. Branch yang berisi `Dockerfile`, `.dockerignore`, `render.yaml`, dan folder `deploy/render/`.
3. PHP 8.3+ lokal untuk membuat `APP_KEY` (opsional; bisa juga dibuat dengan PHP CLI).
4. Tidak perlu Docker di komputer lokal. Build dilakukan Render.
5. Jangan commit `.env`, `APP_KEY`, `REVERB_APP_SECRET`, atau password database.

## 5. Membuat `APP_KEY`

Jalankan di komputer yang aman, bukan di log publik:

```bash
php artisan key:generate --show
```

Hasilnya berbentuk `base64:...` dan harus mendekode menjadi 32 byte. Simpan di pengelola kata sandi atau langsung tempel ke prompt Render. **Jangan** memakai `generateValue` Render untuk `APP_KEY` karena Render menghasilkan base64 tanpa awalan `base64:` yang diwajibkan Laravel.

Entrypoint akan menolak start bila `APP_KEY` kosong, tidak berawalan `base64:`, atau isinya bukan 32 byte.

## 6. Deploy lewat Blueprint Render

1. Buka Render Dashboard → **New** → **Blueprint**.
2. Hubungkan repository dan pilih branch yang berisi `render.yaml`.
3. Render menampilkan resource:
   - `sapa-jiwa-db` — Postgres 18, plan `free`, region `singapore`.
   - `sapa-jiwa-demo` — web service Docker, plan `free`, region `singapore`, health check `/up`.
4. Saat diminta `APP_KEY`, tempel hasil langkah 5. Nilai ini disimpan sebagai secret dan tidak masuk repository.
5. Konfirmasi pembuatan resource free. Tidak ada resource berbayar yang dibuat.
6. Tunggu build pertama. Tahapannya:
   - `composer install --no-dev` di basis PHP;
   - `npm ci` dan `npm run build` di tahap aset;
   - penyalinan kode dan `public/build` ke runtime;
   - entrypoint menjalankan `package:discover`, `migrate --force`, `DemoDataSeeder`, lalu `config:cache`, `route:cache`, `view:cache`;
   - Supervisor menyalakan PHP-FPM, Nginx, Reverb, dan scheduler.
7. Buka URL `https://<nama-service>.onrender.com`. Health check: `/up`.

Jika build gagal, buka **Logs** di Render. Jangan menyalin isi environment atau secret ke issue publik.

### Alternatif: membuat service manual

Jika tidak memakai Blueprint:

1. Buat **Postgres** free, PostgreSQL 18, region Singapore. Catat host, port, database, user, dan password dari menu **Connect** (hanya untuk dimasukkan ke Render, jangan ke dokumen).
2. Buat **Web Service** → **Docker** → plan Free → region Singapore.
3. Dockerfile: `./Dockerfile`; health check: `/up`.
4. Tambahkan environment variable sesuai tabel bagian 7. Untuk `APP_KEY`, gunakan nilai manual; untuk `REVERB_APP_SECRET`, gunakan nilai acak yang kuat.
5. Deploy. Tidak perlu persistent disk.

## 7. Environment variable

Nilai rahasia **tidak** dicantumkan di dokumen ini. Tabel hanya mencatat nama dan sumbernya.

| Variabel | Wajib | Sumber / nilai | Catatan |
| --- | --- | --- | --- |
| `APP_NAME` | Ya | `SAPA JIWA` | Nama aplikasi |
| `APP_ENV` | Ya | `production` | Bukan `local` |
| `APP_DEBUG` | Ya | `false` | Jangan menampilkan stack trace |
| `APP_KEY` | Ya | Diisi manual dari `php artisan key:generate --show` | Secret; jangan commit |
| `APP_URL` | Tidak | Kosongkan; entrypoint memakai `RENDER_EXTERNAL_URL` | Isi manual hanya untuk custom domain |
| `APP_LOCALE` | Ya | `id` | Bahasa aplikasi |
| `APP_FALLBACK_LOCALE` | Ya | `en` | Fallback |
| `APP_FAKER_LOCALE` | Ya | `id_ID` | Data sintetis |
| `LOG_CHANNEL` | Ya | `stderr` | Log masuk ke Render Logs |
| `LOG_LEVEL` | Ya | `warning` | Hindari log debug berisi data |
| `DB_CONNECTION` | Ya | `pgsql` | PostgreSQL |
| `DB_HOST` | Ya | `fromDatabase` → `host` | Koneksi internal |
| `DB_PORT` | Ya | `fromDatabase` → `port` | Biasanya `5432` |
| `DB_DATABASE` | Ya | `fromDatabase` → `database` | Nama database |
| `DB_USERNAME` | Ya | `fromDatabase` → `user` | User aplikasi |
| `DB_PASSWORD` | Ya | `fromDatabase` → `password` | Secret; jangan commit |
| `DB_TIMEZONE` | Ya | `UTC` | Konsisten dengan aplikasi |
| `SESSION_DRIVER` | Ya | `database` | Tabel `sessions` |
| `SESSION_LIFETIME` | Ya | `30` | Idle 30 menit |
| `SESSION_ENCRYPT` | Ya | `true` | Enkripsi session |
| `SESSION_SECURE_COOKIE` | Ya | `true` | Hanya HTTPS |
| `SESSION_SAME_SITE` | Ya | `lax` | Cukup untuk same-origin |
| `TRUSTED_PROXIES` | Ya | `*` | Render edge proxy; jangan dipakai di server yang langsung terekspos |
| `CACHE_STORE` | Ya | `database` | Tabel cache |
| `QUEUE_CONNECTION` | Ya | `database` | Belum ada worker; tidak ada job saat ini |
| `FILESYSTEM_DISK` | Ya | `local` | Lampiran privat |
| `BROADCAST_CONNECTION` | Ya | `reverb` | WebSocket |
| `REVERB_APP_ID` | Ya | `100001` | Nilai tetap, aman untuk path URL |
| `REVERB_APP_KEY` | Ya | `sapa-jiwa-demo-public-key` | Publik; ikut dibundel ke JavaScript |
| `REVERB_APP_SECRET` | Ya | Dibuat acak oleh Render | Secret; bukan build argument |
| `REVERB_HOST` | Ya | `127.0.0.1` | Server-ke-server di dalam container |
| `REVERB_PORT` | Ya | `8080` | Port internal Reverb |
| `REVERB_SCHEME` | Ya | `http` | TLS berakhir di Render/Nginx |
| `REVERB_SERVER_HOST` | Ya | `127.0.0.1` | Reverb tidak terbuka langsung |
| `REVERB_SERVER_PORT` | Ya | `8080` | Sama dengan port internal |
| `SAPA_PRIVACY_VERSION` | Ya | `1.0` | Versi kebijakan privasi |
| `SAPA_DEMO_SEED` | Ya | `true` | Mengisi data sintetis saat pertama boot |
| `SAPA_DEMO_ADMIN_PASSWORD` | Ya | Dibuat acak oleh Render | Secret; password khusus admin (lihat di dashboard Render) |
| `MAIL_MAILER` | Ya | `log` | Free tier memblokir port SMTP 25/465/587 |
| `MAIL_FROM_ADDRESS` | Ya | `no-reply@sapa-jiwa.test` | Alamat sintetis |
| `MAIL_FROM_NAME` | Ya | `SAPA JIWA` | Nama pengirim |
| `PG_DUMP_PATH` | Ya | `pg_dump` | Image memakai klien PostgreSQL 18 |
| `PG_RESTORE_PATH` | Ya | `pg_restore` | Sama |
| `SAPA_BACKUP_DIR` | Ya | `backups` | Relatif terhadap `storage/app`; ephemeral |

### Mengapa `REVERB_APP_ID` dan `REVERB_APP_KEY` tidak memakai `generateValue`

Render mendokumentasikan `generateValue` sebagai nilai base64 256-bit. Karakter base64 dapat memuat `/`, sedangkan Reverb memakai app ID dan key pada path URL (`/app/{key}`, `/apps/{app_id}/events`). Nilai tetap yang aman untuk URL menghindari path rusak. `REVERB_APP_KEY` memang publik karena dikirim ke browser; yang wajib rahasia adalah `REVERB_APP_SECRET`.

### Build argument

Render otomatis menerjemahkan environment variable service menjadi Docker build argument. Dockerfile hanya mendeklarasikan:

```dockerfile
ARG REVERB_APP_KEY=""
```

`APP_KEY`, `REVERB_APP_SECRET`, dan `DB_PASSWORD` **tidak** dideklarasikan sebagai `ARG`, sehingga tidak ikut ke image. Entrypoint memeriksa bahwa `REVERB_APP_KEY` benar-benar ada di `public/build/assets`; jika build tidak menerima key, container berhenti dengan pesan yang jelas.

## 8. Data demo

Seeder `DemoDataSeeder` membuat akun sintetis yang sudah terverifikasi dan menyetujui privasi versi `SAPA_PRIVACY_VERSION`. Seeder bersifat idempotent: jika `admin@sapa-jiwa.test` sudah ada, seeder tidak mengulang.

| Peran | Email | Password |
| --- | --- | --- |
| Pengelola Sistem | `admin@sapa-jiwa.test` | Dibuat acak oleh Render (`SAPA_DEMO_ADMIN_PASSWORD`), lihat di dashboard Render |
| Guru BK | `bk.satu@sapa-jiwa.test` | `DemoPassword!2026` |
| Guru BK | `bk.dua@sapa-jiwa.test` | `DemoPassword!2026` |
| Siswa | `siswa01@sapa-jiwa.test` … `siswa04@sapa-jiwa.test` | `DemoPassword!2026` |

Password Guru BK dan Siswa bersifat **publik untuk demo**. Pengunjung demo dapat mencoba fitur siswa dan konselor. Akun Pengelola Sistem sengaja diproteksi dengan password acak tersendiri agar pengunjung demo publik tidak dapat mengubah akun atau merusak data konfigurasi. Pemilik dapat melihat password admin ini di tab **Environment** pada dashboard Render.

## 9. Batas free tier dan dampaknya

| Batas Render free | Dampak pada SAPA JIWA |
| --- | --- |
| 0.1 CPU / 512 MB RAM | Cukup untuk demo kecil; laporan XLSX besar atau banyak pengguna dapat kehabisan memori |
| Service tidur setelah 15 menit tanpa traffic | Request pertama bangun ±1 menit; WebSocket terputus saat tidur |
| 750 jam instance per bulan | Jika habis, service free disuspend sampai awal bulan berikutnya |
| Filesystem ephemeral | Lampiran dan backup lokal hilang setiap restart/redeploy/spin-down |
| Tanpa persistent disk | Tidak ada cara mempertahankan lampiran di free tier |
| Satu instance | Tidak ada scaling; scheduler dan web berbagi CPU |
| Tanpa shell/one-off job | Migration dan seed harus lewat entrypoint |
| Port SMTP 25/465/587 diblokir | Verifikasi email dan reset password tidak mengirim email nyata |
| Postgres free 1 GB | Cukup untuk data demo; bukan untuk data sekolah |
| Postgres free kedaluwarsa 30 hari | Database tidak dapat diakses setelah 30 hari; ada masa tenggang 14 hari sebelum dihapus |
| Postgres free tanpa backup | Tidak ada pemulihan otomatis |
| Postgres free tanpa connection pooling | Koneksi langsung; pool PHP-FPM dibatasi 5 worker |

Konsekuensi yang harus diterima untuk demo:

- Setelah service restart atau bangun dari tidur, **lampiran demo yang sudah diunggah akan hilang** dari disk, meskipun baris lampiran masih ada di database. Unduhan akan menghasilkan pesan “Lampiran tidak ditemukan”; pesan teks tetap tampil. Ini bukan bug aplikasi, melainkan batas hosting.
- Backup harian `sapa:backup` hanya berjalan saat container hidup dan hasilnya tidak durabel. Jangan menganggap demo ini memiliki backup.
- Scheduler juga tidak berjalan saat service tidur. Pengingat retensi dan backup terjadwal bisa terlewat.
- Email verifikasi/reset masuk ke Render Logs karena `MAIL_MAILER=log`. Akun demo sudah terverifikasi, jadi login demo tetap bisa. Jangan mengirim tautan reset ke pengguna nyata.
- real-time chat bekerja saat service bangun. Jika service tidur, browser kehilangan WebSocket; pesan tetap tersimpan lewat HTTP dan muncul setelah halaman dimuat ulang.

## 10. Smoke test demo

Lakukan setelah deploy pertama dan setelah setiap redeploy besar. Gunakan hanya data sintetis.

1. `GET https://<domain>/up` mengembalikan `200`.
2. Halaman depan, `/login`, dan halaman publik lain terbuka; aset CSS/JS termuat (tidak ada halaman tanpa gaya).
3. Login `admin@sapa-jiwa.test`; buka dashboard Pengelola.
4. Login `bk.satu@sapa-jiwa.test`; buka keluhan, percakapan, pengumuman, dan laporan.
5. Login `siswa01@sapa-jiwa.test`; buka keluhan dan percakapan.
6. Kirim pesan chat dari siswa ke Guru BK di dua browser; pastikan pesan muncul tanpa reload (real-time).
7. Unggah lampiran sintetis kecil; unduh kembali; pastikan otorisasi menolak akun yang tidak berhak.
8. Buat pengumuman dan pesan motivasi sintetis; cek tampil di akun siswa.
9. Ekspor laporan CSV dan XLSX; buka filenya.
10. Logout; pastikan sesi berakhir.
11. Cek Render Logs: tidak ada error fatal, tidak ada loop migration, dan `SAPA JIWA siap menerima koneksi` muncul.
12. Restart service (manual) dan verifikasi bahwa lampiran lama hilang sesuai batas ephemeral; jangan menganggap ini kegagalan aplikasi.

## 11. Troubleshooting

| Gejala | Pemeriksaan |
| --- | --- |
| Build gagal di `npm ci` | `package-lock.json` harus sinkron; jalankan `npm ci` lokal |
| Build gagal karena sumber Tailwind pagination | Dockerfile harus menyalin view pagination Laravel ke tahap aset; image ini sudah melakukannya |
| Container berhenti: `APP_KEY` tidak valid | Buat ulang dengan `php artisan key:generate --show`; harus `base64:` dan 32 byte |
| Container berhenti: `REVERB_APP_KEY` tidak ditemukan di bundel | Pastikan env var ada sebelum build dan picu redeploy; Render meneruskannya sebagai build argument |
| 502/503 | Cek log Supervisor: PHP-FPM, Nginx, dan koneksi database |
| Login berputar-putar | Pastikan `APP_URL` benar, `TRUSTED_PROXIES=*`, `SESSION_SECURE_COOKIE=true`, dan akses lewat HTTPS |
| WebSocket gagal | Cek `/app` di Nginx, key di browser console, service tidak tidur, dan tidak ada mixed content |
| Migration gagal | Pastikan database sudah `Available`, region sama, dan user dapat membuat ekstensi `btree_gist` |
| `pg_dump` gagal | Image memakai klien PostgreSQL 18; cocokkan dengan versi database |
| Service lambat pertama kali | Free tier bangun dari tidur ±1 menit; ini normal |
| Lampiran 404 setelah restart | Disk ephemeral; unggah ulang atau terima batas demo |
| Email tidak diterima | Free tier memblokir SMTP; gunakan akun demo yang sudah terverifikasi |

## 12. Keamanan dan kebersihan demo

- Gunakan **hanya** data sintetis. Jangan pernah memasukkan data siswa nyata, NIS/NIK, isi keluhan/chat nyata, atau lampiran nyata.
- Anggap URL demo dan kredensial demo sebagai publik. Siapa pun dapat mengubah data demo.
- `TRUSTED_PROXIES=*` hanya benar di belakang proxy Render. Jangan menyalin nilai ini ke server yang langsung menerima koneksi internet.
- `MAIL_MAILER=log` dapat menulis tautan verifikasi/reset ke log. Jangan memakai email nyata dan jangan membagikan log secara publik.
- `APP_DEBUG=false`; jangan mengubahnya menjadi `true` di demo publik.
- Pemindaian malware lampiran belum diintegrasikan. Untuk demo sintetis ini diterima; untuk produksi tetap menjadi blocker.
- Hapus web service dan database setelah demo. Database free juga kedaluwarsa 30 hari setelah dibuat.
- Jangan menganggap demo ini memenuhi UAT, persetujuan sekolah, enkripsi backup, atau persyaratan produksi lain.

## 13. Status dan langkah berikutnya

| Lingkup | Status |
| --- | --- |
| Konfigurasi Docker/Render | **Siap dicoba** — berkas lengkap; validasi lokal dilakukan |
| Build image di Docker lokal | **NOT VERIFIED** — Docker tidak tersedia di mesin ini |
| Deploy aktual ke Render | **Tidak dilakukan** — belum ada resource Render yang dibuat |
| Runtime Nginx/PHP-FPM/Reverb di Render | **NOT VERIFIED** — perlu smoke test setelah deploy |
| Postgres 18 dan `btree_gist` di Render | **NOT VERIFIED** — perlu dicek saat migration pertama |
| Demo publik dengan data sintetis | **Siap dicoba** setelah commit dan Blueprint deploy |
| Produksi sekolah | **Belum layak** — lihat `09-laporan-kesiapan.md`; UAT, persetujuan sekolah, backup terenkripsi/off-site, dan pemindaian malware belum selesai |

Langkah berikutnya:

1. Review dan commit perubahan deployment (tanpa `.env` atau secret).
2. Push branch ke repository yang terhubung ke Render.
3. Buat Blueprint, isi `APP_KEY`, dan tunggu build.
4. Jalankan smoke test bagian 10.
5. Catat hasil build/deploy sebenarnya di laporan terpisah; jangan menandai produksi siap hanya karena demo berjalan.
6. Hapus resource demo setelah presentasi atau saat database free mendekati 30 hari.

## 14. Rujukan

- `docs/deployment/06-panduan-deployment.md` — runbook produksi VPS.
- `docs/deployment/08-smoke-test.md` — checklist smoke test lengkap.
- `docs/deployment/09-laporan-kesiapan.md` — status kesiapan dan blocker produksi.
- `docs/backup.md` — prosedur backup/restore.
- `docs/security-report.md` — temuan keamanan.
- Render: [Docker](https://render.com/docs/docker), [Blueprint](https://render.com/docs/blueprint-spec), [Free tier](https://render.com/docs/free), [Postgres](https://render.com/docs/postgresql-creating-connecting).
