# Audit Kompatibilitas Runtime dan Dependency

Diperiksa pada lingkungan lokal pengembang (Windows, Laragon). Lingkungan server target belum tersedia, sehingga seluruh kesimpulan di sini berlaku untuk **kode dan konfigurasi**, bukan untuk server.

## 1. Runtime yang diuji

| Komponen | Versi lokal | Syarat aplikasi | Status |
| --- | --- | --- | --- |
| PHP | 8.4.24 (ZTS, VS17 x64) | `^8.3` | READY (lokal) |
| Composer | 2.11.2 | Composer 2.x | READY (lokal) |
| Node.js | 24.21.0 | 22 atau 24 (sesuai lockfile) | READY (lokal) |
| npm | 12.2.2 | menyertai Node | READY (lokal) |
| PostgreSQL | 17.11 | 14 ke atas (fitur yang dipakai: `jsonb`, `generated`, `timestamptz`) | READY (lokal) |
| Laravel | 13.42.0 | `^13.17` | READY |
| Vite | 8 | `^8.0` | READY |

## 2. Ekstensi PHP

Diperiksa dengan `php -m` pada mesin lokal dan dicocokkan dengan pemakaian kode.

| Ekstensi | Dipakai oleh | Ada di lokal | Wajib di server |
| --- | --- | --- | --- |
| `pdo_pgsql`, `pgsql` | Koneksi database | Ada | Wajib |
| `mbstring` | Validasi teks, judul, potongan pesan | Ada | Wajib |
| `openssl` | Enkripsi session dan cookie | Ada | Wajib |
| `fileinfo` | Deteksi MIME lampiran | Ada | Wajib |
| `zip` | Arsip lampiran (`ZipArchive`) dan ekspor XLSX | Ada | Wajib |
| `bcmath` | Perhitungan pada paket spreadsheet | Ada | Wajib |
| `xml`, `libxml`, `SimpleXML` | Ekspor XLSX | Ada | Wajib |
| `intl` | `translatedFormat()` pada timeline chat, dashboard siswa, dan header layout | Ada | Wajib |
| `gd` | Pustaka spreadsheet dan pemrosesan gambar | Ada | Disarankan |
| `ctype`, `json`, `tokenizer`, `curl` | Framework dan HTTP client | Ada | Wajib |

Server tanpa `intl` akan gagal menampilkan tanggal berbahasa Indonesia. Server tanpa `zip` akan gagal membuat backup lampiran dan ekspor XLSX.

## 3. Konfigurasi Laravel yang diperiksa

Nilai dibaca dari `.env` lokal dan `config/*.php`. Nilai rahasia tidak ditampilkan.

| Variabel | Nilai lokal | Nilai yang harus dipakai produksi | Selisih |
| --- | --- | --- | --- |
| `APP_ENV` | `local` | `production` | Harus diubah di server |
| `APP_DEBUG` | `true` | `false` | Harus diubah di server |
| `APP_URL` | `http://localhost:8000` | `https://<domain sekolah>` | Harus diubah di server |
| `APP_KEY` | terisi | terisi, dibuat di server | Jangan pakai kunci lokal |
| `APP_LOCALE` | `id` | `id` | Sesuai |
| `LOG_CHANNEL` | `stack` | `stack` dengan `LOG_STACK=daily` | Disarankan |
| `LOG_LEVEL` | `debug` | `warning` | Disarankan |
| `DB_CONNECTION` | `pgsql` | `pgsql` | Sesuai |
| `DB_DATABASE` | `sapa_jiwa` | nama database produksi | Sesuai |
| `DB_TIMEZONE` | `UTC` | `UTC` | Sesuai |
| `SESSION_DRIVER` | `database` | `database` | Sesuai |
| `SESSION_LIFETIME` | `30` | `30` | Sesuai |
| `SESSION_ENCRYPT` | `false` | `true` | **Disarankan diubah** |
| `SESSION_SECURE_COOKIE` | tidak ada di `.env` | `true` | **Wajib ada di produksi** |
| `SESSION_SAME_SITE` | tidak ada di `.env` (default `lax`) | `lax` | Sesuai |
| `CACHE_STORE` | `database` | `database` | Sesuai |
| `QUEUE_CONNECTION` | `database` | `database` | Sesuai |
| `BROADCAST_CONNECTION` | `reverb` | `reverb` atau `null` | Tergantung keputusan |
| `FILESYSTEM_DISK` | `local` | `local` | Sesuai, lampiran bersifat privat |
| `MAIL_MAILER` | `log` | `smtp` | Harus diubah di server |
| `REVERB_SCHEME` | `http` | `https` | Harus diubah di server |
| `REVERB_PORT` | `8080` | `443` | Harus diubah di server |

Berkas `deploy/env.production.example` sudah memuat nilai produksi untuk seluruh variabel di atas, termasuk `SESSION_SECURE_COOKIE=true` dan `SESSION_ENCRYPT=true`.

## 4. Drift konfigurasi yang ditemukan

| No | Temuan | Bukti | Dampak | Tindakan |
| --- | --- | --- | --- | --- |
| K-01 | Aset hasil build membawa alamat pengembangan | `public/build/assets/app-CCPOsK3N.js` memuat `wsHost:"127.0.0.1"`, `wsPort:8080`, `forceTLS:false` | Di server, peramban pengguna mencoba menyambung ke `127.0.0.1` miliknya sendiri; chat real-time gagal dan hanya jatuh ke mode tanpa real-time | **Wajib build ulang di server atau di mesin rilis dengan `.env` produksi terpasang** |
| K-02 | `.env.example` belum memuat `SESSION_SECURE_COOKIE`, `SESSION_SAME_SITE`, `SESSION_HTTP_ONLY` | Perbandingan dengan `deploy/env.production.example` | Menyalin `.env.example` ke server menghasilkan cookie tanpa `Secure` | Gunakan `deploy/env.production.example` sebagai acuan, bukan `.env.example` |
| K-03 | `deploy/env.production.example` memakai `MAIL_ENCRYPTION=tls` | `config/mail.php` memakai `MAIL_SCHEME`, bukan `MAIL_ENCRYPTION` | Variabel `MAIL_ENCRYPTION` tidak berpengaruh; skema TLS tidak terpasang | Ganti menjadi `MAIL_SCHEME=tls` (atau `smtp` dengan port 587 dan `MAIL_SCHEME=null` mengikuti dokumentasi Laravel) |
| K-04 | Konfigurasi Nginx belum memuat blok HTTPS dan pengalihan HTTP ke HTTPS | `deploy/nginx/sapa-jiwa.conf` hanya `listen 80` | Bila dipasang apa adanya, aplikasi berjalan tanpa TLS | Tambahkan blok 443 dan `return 301 https://$host$request_uri;` atau gunakan certbot |
| K-05 | Konfigurasi Nginx belum meneruskan `fastcgi_param HTTPS` | Berkas Nginx yang sama | Laravel dapat menganggap permintaan bukan HTTPS; HSTS tidak dikirim dan URL yang dihasilkan memakai `http` | Tambahkan `fastcgi_param HTTPS $https if_not_empty;` |
| K-06 | Header CSP belum diterapkan | Komentar pada `app/Http/Middleware/SecurityHeaders.php` | Perlindungan terhadap injeksi skrip pihak ketiga terbatas | Susun CSP bersama saat deployment, uji dengan aset Vite dan WebSocket |
| K-07 | Retensi log harian tidak ditetapkan | `LOG_STACK=daily` tanpa `LOG_DAILY_DAYS` | Log menumpuk sesuai nilai bawaan | Tetapkan `LOG_DAILY_DAYS=14` di server |
| K-08 | Symlink `public/storage` tidak ada | `Test-Path public/storage` → tidak ada | Tidak berdampak: lampiran disajikan lewat `AttachmentController` dengan pemeriksaan policy | Tidak perlu dibuat; jangan membuat symlink ke `storage/app/private` |

## 5. Frontend

| Pemeriksaan | Hasil |
| --- | --- |
| `npm run build` | Berhasil, 801 ms |
| Berkas manifest | `public/build/manifest.json` ada |
| Aset | `app-CCPOsK3N.js` 152,11 kB (gzip 46,34 kB), `app-CH5mn6J0.css` 88,97 kB (gzip 14,03 kB), font Instrument Sans 6 berkas |
| Alamat pengembangan tertinggal | **Ada** — lihat K-01 |
| Font dan logo | Font termuat dari `public/build/assets`; tidak ada aset yang menunjuk ke CDN luar |
| Rahasia di bundel | `REVERB_APP_SECRET`, `APP_KEY`, `DB_PASSWORD` tidak ditemukan pada bundel |

Catatan: `REVERB_APP_KEY` memang tertanam pada bundel klien. Kunci itu bersifat publik pada protokol Pusher/Reverb; yang harus dirahasiakan adalah `REVERB_APP_SECRET` di sisi server. Nilai kunci tersebut tidak ditulis di dokumen ini.

## 6. Dependency

| Pemeriksaan | Hasil |
| --- | --- |
| `composer audit` | Tidak ada advisory keamanan |
| `npm audit --omit=dev` | 0 kerentanan |
| `composer outdated --direct` | `laravel/pint` 1.32.2 → 1.32.3 (patch), `phpunit/phpunit` 12.5.43 → 13.4.7 (mayor, hanya pengembangan) |
| Dependency produksi tertinggal | Tidak ada yang wajib diperbarui untuk rilis |

Tidak ada upgrade dependency yang dilakukan pada tahap ini.

## 7. Kesimpulan

| Butir | Status |
| --- | --- |
| Kompatibilitas kode dengan PHP 8.3+ | READY (diuji pada 8.4.24) |
| Kompatibilitas kode dengan PostgreSQL 17 | READY (diuji di lokal) |
| Build frontend dapat dijalankan | READY, tetapi **artefak saat ini tidak layak produksi** karena K-01 |
| Konfigurasi produksi | BLOCKED sampai K-01, K-03, K-04, K-05 diselesaikan dalam bentuk dokumen/konfigurasi yang disetujui |
| Kesesuaian dengan server target | NOT VERIFIED — server belum ada |
