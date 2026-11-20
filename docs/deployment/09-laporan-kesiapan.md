# Laporan Kesiapan Rilis

Tanggal audit: 14 November 2026. Lingkungan yang diperiksa: pengembangan lokal (Windows, Laragon). Server target: **belum ada**.

## 1. Status persetujuan tahap sebelumnya

| Tahap | Isi | Status |
| --- | --- | --- |
| 1 | Fondasi proyek dan struktur data | Selesai (kode ada, migration lengkap) |
| 2 | Autentikasi, registrasi, privasi | Selesai |
| 3 | Chat, keluhan, pengumuman, laporan | Selesai |
| 4 | Perbaikan temuan verifikasi | Selesai (perubahan belum di-commit) |
| 5 | Dashboard, ruang chat, notifikasi, navigasi | Selesai (perubahan belum di-commit) |
| 6 | UAT: dokumen dan instrumen | Dokumen selesai; **UAT lapangan belum dilaksanakan**, belum ada persetujuan sekolah |
| 7 | Kesiapan rilis | Dokumen ini; **belum ada deployment** |

Catatan penting: belum ada commit atau tag untuk perubahan Tahap 4–6. Working tree memuat 14 berkas berubah dan 2 berkas baru. Rilis tidak dapat ditandai sebelum perubahan itu di-commit dan diberi tag.

## 2. Target server dan domain

| Butir | Status |
| --- | --- |
| Server | Belum dipilih |
| Domain atau subdomain | Belum ada |
| Sertifikat HTTPS | Belum ada |
| Akun email pengirim | Belum ada |
| Administrator server | Belum ditunjuk |
| Lokasi penyimpanan backup | Belum ditetapkan |

Karena target belum dipilih, seluruh pemeriksaan yang membutuhkan server berstatus `NOT VERIFIED`.

## 3. Spesifikasi kebutuhan server

Ringkas dari `01-kebutuhan-server.md`:

| Komponen | Minimum | Catatan |
| --- | --- | --- |
| PHP | 8.3+ (diuji 8.4.24) | Ekstensi: `pdo_pgsql pgsql mbstring openssl fileinfo zip bcmath intl gd xml` |
| PostgreSQL | 14+ (diuji 17.11) | `pg_dump` dan `pg_restore` versi sama atau lebih baru |
| Node.js | 22 atau 24 | Hanya untuk build |
| CPU / RAM / Disk | 2 vCPU / 4 GB / 40 GB SSD | Perkiraan satu sekolah, belum diuji beban |
| Web server | Nginx atau Apache | Document root wajib `public/` |
| Proses persisten | Scheduler wajib; Reverb opsional | Queue worker belum dibutuhkan |

## 4. Kompatibilitas runtime dan dependency

| Butir | Status |
| --- | --- |
| PHP, Composer, Node, PostgreSQL terhadap kode | READY (diuji lokal) |
| Ekstensi PHP lengkap | READY (lokal); server NOT VERIFIED |
| `composer audit` | READY — tidak ada advisory |
| `npm audit --omit=dev` | READY — 0 kerentanan |
| Dependency produksi tertinggal | Tidak ada yang wajib diperbarui |
| Build aset | Berhasil, tetapi **artefak saat ini BLOCKED** karena menanamkan `127.0.0.1` |

## 5. Audit konfigurasi produksi (tanpa mengungkap rahasia)

| Variabel | Nilai lokal | Nilai produksi yang disyaratkan | Status |
| --- | --- | --- | --- |
| `APP_ENV` | `local` | `production` | Harus diubah di server |
| `APP_DEBUG` | `true` | `false` | Harus diubah di server |
| `APP_URL` | `http://localhost:8000` | `https://<domain>` | Harus diubah di server |
| `APP_KEY` | terisi lokal | dibuat di server | NOT VERIFIED |
| `SESSION_SECURE_COOKIE` | tidak ada | `true` | BLOCKED bila `.env.example` dipakai (K-02) |
| `SESSION_ENCRYPT` | `false` | `true` | Disarankan |
| `MAIL_MAILER` | `log` | `smtp` | BLOCKED untuk fitur email |
| `REVERB_SCHEME` / `REVERB_PORT` | `http` / `8080` | `https` / `443` | Harus diubah, lalu build ulang |
| `LOG_LEVEL` / `LOG_STACK` | `debug` / `stack` | `warning` / `daily` | Disarankan, `LOG_DAILY_DAYS=14` |

Tidak ada nilai rahasia yang ditulis pada dokumen mana pun. Pemeriksaan memastikan `REVERB_APP_SECRET`, `APP_KEY`, dan `DB_PASSWORD` **tidak** muncul pada bundel JavaScript, dan `.env` tidak terlacak git.

## 6. Audit keamanan

| Butir | Status |
| --- | --- |
| Otorisasi berbasis peran dan 10 policy | READY |
| Perlindungan percakapan antar siswa | READY (214 test lokal) |
| Batas kewenangan Guru BK | READY |
| Pengelola tanpa akses isi percakapan | READY secara teknis; keputusan sekolah terbuka |
| Lampiran privat tanpa URL tebakan | READY |
| Rate limit login, registrasi, reset password | READY |
| Kebijakan password 15 karakter | READY |
| CSRF, `httpOnly`, `sameSite`, batas umur sesi | READY |
| Header keamanan dasar | READY; CSP belum ada |
| HTTPS dan pengalihan | BLOCKED |
| Cookie `Secure` | BLOCKED (K-02) |
| Log pengembangan belum dibersihkan | BLOCKED (SEC-05) |
| Hak minimum akun database | NOT VERIFIED |
| Uji penetrasi | Tidak dilakukan (butuh izin dan lingkungan) |

## 7. Database dan migration

| Butir | Status |
| --- | --- |
| Mesin dan versi | PostgreSQL, teruji 17.11 |
| Jumlah migration | 13, semua `Ran` di lokal |
| Migration yang belum dijalankan | Tidak ada di lokal; instalasi baru menjalankan seluruh 13 |
| Urutan schema aman | Didokumentasikan di `04-database-backup-restore.md` |
| Migration produksi | Tidak dijalankan (dilarang pada tahap ini) |
| Kompatibilitas dengan PostgreSQL server target | NOT VERIFIED |

## 8. Backup dan restore

| Butir | Status |
| --- | --- |
| Perintah backup | READY (`sapa:backup`, `sapa:backup:list`, pernah berjalan lokal) |
| Jadwal otomatis | Konfigurasi READY (01:00); belum aktif di server → NOT VERIFIED |
| Enkripsi arsip | BLOCKED |
| Salinan di luar server | BLOCKED |
| Verifikasi integritas | BLOCKED |
| Restore terbukti | BLOCKED — belum pernah diuji |
| RPO/RTO terukur | NOT VERIFIED (usulan 24 jam / 4 jam) |

## 9. Layanan background

| Layanan | Wajib | Status |
| --- | --- | --- |
| Scheduler | Ya | Konfigurasi READY; belum berjalan sebagai service |
| Backup terjadwal | Ya | Bergantung scheduler; NOT VERIFIED |
| Reverb (WebSocket) | Tidak (ada fallback) | Konfigurasi READY; belum dijalankan; NOT VERIFIED |
| Queue worker | Tidak | NOT APPLICABLE — belum ada job berantrean |
| Mail (SMTP) | Tidak, kecuali fitur lupa password dipakai | BLOCKED — belum ada akun SMTP |
| Storage lampiran | Ya | READY di lokal (disk privat + policy); izin server NOT VERIFIED |

## 10. Dokumentasi yang dibuat

| Berkas | Isi |
| --- | --- |
| `docs/deployment/README.md` | Indeks dan status ringkas |
| `docs/deployment/01-kebutuhan-server.md` | Kebutuhan wajib/opsional, pilihan penempatan netral |
| `docs/deployment/02-kompatibilitas-runtime.md` | Versi, ekstensi, tabel selisih konfigurasi |
| `docs/deployment/03-audit-keamanan.md` | Hasil audit dan 11 temuan keamanan |
| `docs/deployment/04-database-backup-restore.md` | Migration, backup, restore, RPO/RTO, hak akses DB |
| `docs/deployment/05-layanan-background.md` | Scheduler, Reverb, queue, mail, storage |
| `docs/deployment/06-panduan-deployment.md` | Runbook 22 bagian termasuk troubleshooting dan kontak |
| `docs/deployment/07-rencana-deployment-rollback.md` | 20 langkah deployment, pemicu dan langkah rollback |
| `docs/deployment/08-smoke-test.md` | Checklist smoke test 16 bagian |
| `docs/deployment/09-laporan-kesiapan.md` | Dokumen ini |
| `docs/deployment.md` | Diubah menjadi penunjuk ke folder `docs/deployment/` |

Dokumen lama yang tetap berlaku: `docs/backup.md`, `docs/security-report.md`, `docs/uat/*`.

## 11. Rencana deployment

20 langkah berurutan pada `07-rencana-deployment-rollback.md`, dari konfirmasi server sampai pembukaan akses pengguna. Prasyarat minimum: UAT selesai, persetujuan sekolah, server dan domain dipilih, kode sudah di-tag, dan blocker keamanan utama ditutup.

## 12. Rencana rollback

Tersedia pada dokumen yang sama: tujuh pemicu rollback, sepuluh langkah eksekusi, penanganan perubahan schema, dan aturan konsistensi database-lampiran. Prinsip: rollback kode tidak mengembalikan data; pemulihan database hanya dari backup pra-deployment dengan persetujuan.

## 13. Smoke test

Checklist 16 bagian pada `08-smoke-test.md`: pemeriksaan dasar, halaman publik, login tiap peran, dashboard, profil, chat, real-time, lampiran, notifikasi, kode aktivasi, kelas dan roster, audit, serta backup dan restore.

## 14. Status temuan

### BLOCKED — harus diselesaikan sebelum rilis

| ID | Temuan | Tingkat |
| --- | --- | --- |
| SEC-01 / K-01 | Bundel aset menanamkan `wsHost:127.0.0.1`, `forceTLS:false` | Tinggi |
| SEC-02 / K-04 | Konfigurasi Nginx tanpa HTTPS dan tanpa pengalihan 80→443 | Kritis |
| SEC-03 / K-02 | `.env.example` tanpa `SESSION_SECURE_COOKIE` | Tinggi |
| SEC-05 | Log pengembangan berisi 401 galat dan belum dibersihkan | Sedang |
| SEC-08 / BK-01 | Backup tidak dienkripsi | Tinggi |
| SEC-09 / BK-02 | Backup berada di disk yang sama dengan aplikasi | Tinggi |
| SEC-10 / BK-04 | Restore belum pernah diuji | Tinggi |
| K-05 | `fastcgi_param HTTPS` belum ada pada contoh Nginx | Tinggi |
| R-01 | Perubahan Tahap 4–6 belum di-commit dan belum ada tag rilis | Tinggi |
| R-02 | UAT lapangan belum dilaksanakan dan belum ada persetujuan sekolah | Kritis |

### NOT VERIFIED — butuh server, akun, atau keputusan

| ID | Butir |
| --- | --- |
| NV-01 | Ekstensi PHP dan versi PostgreSQL pada server target |
| NV-02 | `APP_KEY` produksi dan akun database hak minimum |
| NV-03 | Scheduler dan backup terjadwal berjalan di server |
| NV-04 | Reverb berjalan melalui proxy HTTPS |
| NV-05 | SMTP dan pengiriman email nyata |
| NV-06 | Izin direktori `storage` dan `bootstrap/cache` |
| NV-07 | Perilaku di balik reverse proxy atau load balancer |
| NV-08 | RPO dan RTO terukur |
| NV-09 | Beban pengguna serentak |

### READY — sudah diperiksa

| ID | Butir |
| --- | --- |
| RD-01 | Test suite 214 lulus, 834 assertion |
| RD-02 | Build frontend berhasil |
| RD-03 | `composer audit` dan `npm audit` bersih |
| RD-04 | 13 migration konsisten di lokal |
| RD-05 | Otorisasi role, policy, dan perlindungan lampiran |
| RD-06 | Rate limit, kebijakan password, dan manajemen sesi |
| RD-07 | `.env` tidak terlacak git; rahasia tidak ada di bundel |
| RD-08 | Header keamanan dasar dan health check `/up` |
| RD-09 | Perintah backup tersedia dan pernah berjalan |

### NOT APPLICABLE

| ID | Butir | Alasan |
| --- | --- | --- |
| NA-01 | Queue worker | Belum ada job berantrean |
| NA-02 | Symlink `public/storage` | Lampiran privat disajikan lewat pengendali |
| NA-03 | CDN aset | Aset dilayani sendiri |

## 15. Rekomendasi

| Butir | Isi |
| --- | --- |
| Kelayakan rilis | **Belum layak** |
| Alasan utama | UAT lapangan belum ada, persetujuan sekolah belum ada, HTTPS belum dikonfigurasi, backup belum terenkripsi dan belum diuji pulih, artefak build masih menunjuk ke alamat pengembangan |
| Urutan perbaikan yang disarankan | 1) Commit dan tag perubahan Tahap 4–6; 2) jalankan UAT lapangan dan dapatkan persetujuan sekolah; 3) perbaiki `.env.example` dan konfigurasi Nginx (HTTPS, `fastcgi_param HTTPS`); 4) pastikan build dilakukan dengan environment produksi; 5) enkripsi backup dan salin ke lokasi terpisah; 6) uji restore di lingkungan terisolasi; 7) bersihkan log pengembangan; 8) siapkan SMTP; 9) jalankan smoke test di server |
| Yang dapat berjalan bersamaan | Penyiapan server, domain, dan sertifikat; pembuatan akun database; penulisan SOP operasional sekolah |
| Yang tidak boleh dipercepat | Pemakaian oleh siswa nyata sebelum kontak darurat, prosedur siswa berisiko, dan persetujuan privasi ditetapkan |

## 16. Konfirmasi

Pada Tahap 7 tidak dilakukan:

1. Deployment ke server mana pun.
2. Perubahan DNS, domain, firewall, atau konfigurasi server.
3. Pembuatan atau perubahan `.env` produksi, kredensial, atau secret.
4. Migration pada basis data produksi.
5. `migrate:fresh`, `db:wipe`, restore, atau operasi destruktif lain.
6. Penghapusan berkas, data, backup, atau storage.
7. Pengiriman email atau notifikasi ke pengguna nyata.
8. Penambahan atau perubahan dependency.
9. Perubahan kode aplikasi.

Yang dilakukan hanya pembacaan kode dan konfigurasi, menjalankan test suite, build aset, serta penulisan dokumen pada `docs/deployment/`.
