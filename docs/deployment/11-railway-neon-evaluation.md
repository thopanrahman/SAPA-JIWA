# Evaluasi Deployment: Railway + Neon untuk SAPA JIWA V2

- Status: **evaluasi rencana, belum dieksekusi**.
- Tidak ada akun, kredensial, layanan berbayar, database cloud, domain, atau deployment yang dibuat pada sesi ini.
- Tidak ada data siswa nyata yang dikirim ke layanan mana pun.
- Harga, kuota, dan batas free tier harus diperiksa ulang di situs resmi Railway/Neon sebelum implementasi karena dapat berubah.

## 1. Ringkasan

V2 adalah aplikasi Laravel monolit dengan:

- PHP 8.4 + Nginx/PHP-FPM;
- PostgreSQL;
- queue worker dan scheduler;
- Laravel Reverb (WebSocket);
- penyimpanan lampiran privat;
- email verifikasi/reset.

Kombinasi **Railway (aplikasi) + Neon (PostgreSQL)** secara arsitektur dapat menjalankan V2, tetapi belum diuji. Ada beberapa hal yang harus diselesaikan sebelum layak produksi:

1. **Reverb dan build arg**: kunci publik Reverb harus masuk ke bundel Vite saat build. Railway harus mendukung build argument atau bundel harus dibangun di CI.
2. **Penyimpanan lampiran**: container Railway bersifat sementara. Tanpa volume atau object storage, lampiran hilang saat redeploy.
3. **Email transaksional**: verifikasi dan reset password memerlukan penyedia email nyata. `MAIL_MAILER=log` tidak cukup.
4. **Backup**: Neon memiliki fitur backup/PITR pada paket tertentu; kebijakan retensi dan uji restore sekolah tetap wajib.
5. **Koneksi database**: Neon memakai TLS. Aplikasi memerlukan `DB_SSLMODE=require` dan sebaiknya memakai host pooler untuk runtime.
6. **Persetujuan**: deployment produksi, biaya, domain, dan kredensial memerlukan persetujuan pemilik proyek/sekolah.

## 2. Pemetaan komponen

| Komponen V2 | Railway | Neon | Catatan |
|---|---|---|---|
| Aplikasi Laravel | Docker service | — | `Dockerfile` yang ada dapat dipakai ulang |
| PostgreSQL | — | Managed PostgreSQL | Database V2 terpisah; jangan pakai database V1 |
| Web server | Container Nginx/PHP-FPM | — | Satu container demo sudah menyatukan Nginx + PHP-FPM |
| Queue worker | Proses di container atau service terpisah | — | Supervisor sudah menjalankan worker pada image demo |
| Scheduler | Proses di container | — | `schedule:work`/cron; pastikan hanya satu instance |
| Reverb | Proses di container atau service terpisah | — | Butuh port/proxy WebSocket dan build arg `REVERB_APP_KEY` |
| Lampiran | Volume atau object storage | — | Wajib untuk produksi; demo boleh ephemeral |
| Email | Penyedia SMTP/API eksternal | — | Belum dikonfigurasi |
| Backup | Object storage/off-site | Backup Neon | Kebijakan sekolah tetap wajib |

## 3. Opsi topologi

### Opsi A — Demo murah (tidak untuk produksi)

- Satu Railway Docker service menjalankan Nginx + PHP-FPM + Reverb + scheduler + queue.
- Satu database Neon free plan.
- Lampiran dan backup lokal bersifat sementara.
- Data demo sintetis; tanpa email nyata (verifikasi tidak dapat diselesaikan pengguna).
- Cocok hanya untuk demo internal, bukan layanan sekolah.

Kelebihan: sederhana, biaya rendah.
Kekurangan: lampiran hilang saat redeploy, tidak ada jaminan backup lokal, email tidak berfungsi, tidak layak produksi.

### Opsi B — Produksi kecil (disarankan bila disetujui)

- Railway web service (Docker) + Railway worker service + Railway scheduler.
- Reverb sebagai service terpisah atau tetap di web service dengan proxy WebSocket.
- Neon PostgreSQL dengan TLS, pooler untuk runtime, dan backup/PITR sesuai paket.
- Object storage S3-compatible untuk lampiran dan backup.
- SMTP/API email transaksional (mis. layanan yang disetujui sekolah).
- Domain sekolah, HTTPS, dan `SESSION_SECURE_COOKIE=true`.
- Monitoring log/error dan prosedur restore yang diuji.

Kelebihan: lebih tahan restart, backup terpisah, email berfungsi.
Kekurangan: biaya, konfigurasi lebih rumit, perlu persetujuan dan UAT.

## 4. Variabel lingkungan yang diperlukan

Jangan menulis nilai rahasia di dokumen/commit. Daftar nama variabel:

```dotenv
APP_NAME="SAPA JIWA"
APP_ENV=production
APP_DEBUG=false
APP_KEY=<hasil key:generate --show>
APP_URL=https://<domain-sekolah>

DB_CONNECTION=pgsql
DB_HOST=<host-pooler-neon>
DB_PORT=5432
DB_DATABASE=<database-v2>
DB_USERNAME=<user-v2>
DB_PASSWORD=<rahasia>
DB_SSLMODE=require
DB_TIMEZONE=UTC

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=lax
TRUSTED_PROXIES=<proxy-tepercaya>

CACHE_STORE=database
QUEUE_CONNECTION=database
BROADCAST_CONNECTION=reverb

REVERB_APP_ID=<id>
REVERB_APP_KEY=<kunci-publik>
REVERB_APP_SECRET=<rahasia>
REVERB_HOST=<host-websocket>
REVERB_PORT=443
REVERB_SCHEME=https

MAIL_MAILER=smtp
MAIL_HOST=<smtp-host>
MAIL_PORT=587
MAIL_USERNAME=<user-email>
MAIL_PASSWORD=<rahasia>
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=<alamat-pengirim>
MAIL_FROM_NAME="SAPA JIWA"

CLAMAV_ENABLED=true
CLAMAV_HOST=<host-clamd>
CLAMAV_PORT=3310
```

Catatan:

- `CLAMAV_ENABLED=false` pada produksi akan menolak unggahan lampiran karena kebijakan fail-closed.
- `DB_URL` boleh dipakai bila driver mendukung; jangan mencampur `DB_URL` dan variabel host tanpa diuji.
- `SAPA_BACKUP_*` dan object storage perlu diisi bila backup off-site diaktifkan.
- Jangan memakai kredensial Neon yang sama untuk pengembangan lokal.

## 5. Langkah implementasi (belum dijalankan)

1. Minta persetujuan tertulis untuk biaya, akun, domain, dan data yang boleh dipakai.
2. Buat project Neon baru khusus V2; jangan hubungkan ke database V1.
3. Buat database dan role aplikasi dengan hak minimum.
4. Simpan kredensial di secret manager Railway/Neon, bukan di repository.
5. Buat Railway project dari repository, pilih Dockerfile.
6. Set build argument `REVERB_APP_KEY` atau bangun bundel di CI dengan nilai yang benar.
7. Set env produksi; jalankan `php artisan migrate --force` satu kali.
8. Jangan menjalankan seeder demo pada produksi kecuali data sintetis memang disetujui.
9. Jalankan smoke test: register, verifikasi email, login, dashboard, keluhan, chat, lampiran, pengumuman, notifikasi, logout.
10. Uji restore database dan unduh lampiran dari object storage.
11. Catat hasil aktual; jangan menandai READY tanpa bukti.

## 6. Risiko dan batasan yang diketahui

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Container ephemeral | Lampiran/backup hilang | Volume atau object storage |
| Reverb key tidak masuk bundel | WebSocket gagal | Build arg/CI yang benar |
| Neon cold start / batas koneksi | Latensi/error saat ramai | Pooler, batas worker, monitoring |
| Tanpa email nyata | Verifikasi/reset tidak berfungsi | SMTP/API transaksional |
| Tanpa ClamAV | Unggahan ditolak | clamd atau kebijakan lampiran dinonaktifkan secara eksplisit |
| Tanpa UAT | Alur sekolah belum terbukti | UAT dengan data sintetis |
| Tanpa backup off-site | Kehilangan data | Backup terjadwal + uji restore |
| Biaya layanan | Anggaran sekolah | Persetujuan dan pemantauan kuota |

## 7. Rekomendasi

- **Jangan deploy produksi sekarang.** Selesaikan persetujuan, email, penyimpanan, backup, ClamAV, dan UAT terlebih dahulu.
- Untuk demo internal, Opsi A dapat dipertimbangkan setelah persetujuan, dengan data sintetis dan pemahaman bahwa lampiran/backup bersifat sementara.
- Untuk layanan sekolah, gunakan Opsi B dan dokumentasikan hasil uji restore serta smoke test.
- Railway/Neon bukan satu-satunya pilihan; VPS sekolah dengan Nginx/PostgreSQL juga valid dan sudah memiliki artefak di `deploy/`.

## 8. Status verifikasi

| Butir | Status |
|---|---|
| Deployment Railway | **Belum dilakukan** |
| Database Neon | **Belum dibuat** |
| Kredensial eksternal | **Tidak ada** |
| Uji koneksi cloud | **Belum dilakukan** |
| Uji email nyata | **Belum dilakukan** |
| Uji restore cloud | **Belum dilakukan** |
| Biaya | **Belum disetujui** |
| Kesiapan produksi | **Belum layak** |

Dokumen ini hanya evaluasi. Tidak ada klaim bahwa Railway/Neon sudah diuji atau siap dipakai.
