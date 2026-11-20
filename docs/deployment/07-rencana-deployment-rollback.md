# Rencana Deployment dan Rollback

Rencana ini **belum dijalankan**. Seluruh langkah memerlukan persetujuan tertulis dari sekolah dan operator server. Tidak ada satu pun langkah di bawah yang dieksekusi pada Tahap 7.

## 1. Prasyarat yang harus selesai sebelum langkah pertama

| No | Prasyarat | Status saat ini |
| --- | --- | --- |
| 1 | UAT lapangan selesai dan hasilnya disetujui | Belum dilaksanakan (Tahap 6) |
| 2 | Berita acara persetujuan sekolah ditandatangani | Belum ada (`docs/uat/11-checklist-persetujuan-privasi.md`) |
| 3 | Nomor kontak darurat dan prosedur siswa berisiko ditetapkan | Belum ada |
| 4 | Server dan domain dipilih | Belum dipilih |
| 5 | Sertifikat HTTPS tersedia | Belum ada |
| 6 | Akun SMTP pengirim tersedia | Belum ada |
| 7 | Kode sudah di-commit dan diberi tag rilis | **Belum** — masih ada perubahan belum di-commit pada working tree (Tahap 4–6) |
| 8 | Blocker keamanan SEC-01 sampai SEC-03 dan SEC-08 sampai SEC-10 ditutup | Belum (`03-audit-keamanan.md`) |

Deployment tidak boleh dimulai bila salah satu dari butir 1–4, 7, atau 8 belum selesai.

## 2. Rencana deployment berurutan

| Langkah | Kegiatan | Bukti selesai | Perkiraan waktu |
| --- | --- | --- | --- |
| 1 | Konfirmasi target server dan domain (IP, hostname, akses SSH, penanggung jawab) | Catatan konfirmasi tertulis | 15 menit |
| 2 | Konfirmasi jadwal maintenance dengan sekolah; pilih jam di luar kegiatan belajar | Persetujuan jadwal | 10 menit |
| 3 | Konfirmasi akses: akun SSH, akun database, akun email, akses panel DNS | Daftar akses terverifikasi | 20 menit |
| 4 | Backup database dan lampiran yang ada (bila ini pembaruan, bukan instalasi baru) | Keluaran `sapa:backup:list` dengan dua berkas baru | 10 menit |
| 5 | Verifikasi backup: ukuran wajar, `pg_restore --list` berhasil, arsip lampiran dapat dibuka | Catatan verifikasi | 15 menit |
| 6 | Siapkan runtime dan dependency: PHP beserta ekstensi, PostgreSQL, Node, Composer | Keluaran `php -v`, `php -m`, `psql --version` | 45 menit |
| 7 | Unggah atau checkout kode pada tag rilis | `git log -1 --oneline` menampilkan tag yang disetujui | 15 menit |
| 8 | Konfigurasi environment secara aman dari `deploy/env.production.example`, lalu `key:generate` | `php artisan about` menampilkan `production`, debug `OFF` | 20 menit |
| 9 | Buat database dan pengguna database dengan hak minimum | `\du` menampilkan hak sesuai | 15 menit |
| 10 | Jalankan `composer install --no-dev --optimize-autoloader` | Tidak ada galat | 10 menit |
| 11 | Jalankan `npm ci && npm run build` **di server**, verifikasi `wsHost` pada bundel | `grep wsHost public/build/assets/*.js` menampilkan domain produksi | 15 menit |
| 12 | Aktifkan maintenance mode bila perlu | `php artisan down` | 1 menit |
| 13 | Jalankan `php artisan migrate --force` dan `migrate:status` | Semua migration `Ran` | 10 menit |
| 14 | Terapkan izin `storage` dan `bootstrap/cache` | `ls -l` sesuai | 5 menit |
| 15 | Jalankan `config:cache`, `route:cache`, `view:cache` | Perintah berhasil tanpa galat | 5 menit |
| 16 | Konfigurasi Nginx, HTTPS, pengalihan 80→443, `fastcgi_param HTTPS` | `curl -I` menunjukkan 301 lalu 200 | 30 menit |
| 17 | Aktifkan scheduler; aktifkan Reverb bila real-time dipakai | `systemctl list-timers`, `systemctl status sapa-jiwa-reverb` | 10 menit |
| 18 | Jalankan smoke test `08-smoke-test.md` dengan akun uji | Checklist terisi | 45 menit |
| 19 | Pantau log selama 30 menit pertama | Tidak ada galat berulang pada `laravel-*.log` | 30 menit |
| 20 | Buka akses pengguna; `php artisan up` bila maintenance dipakai | Pengumuman resmi ke pengguna | 5 menit |

## 3. Kondisi yang memicu rollback

Rollback dilakukan bila salah satu terjadi:

1. Pengguna tidak dapat login pada salah satu peran setelah tiga percobaan perbaikan.
2. Isi percakapan atau lampiran terlihat oleh pihak yang tidak berhak.
3. Migration gagal di tengah jalan dan aplikasi tidak dapat membaca data.
4. Galat 500 berulang pada halaman utama yang tidak dapat diperbaiki dalam 30 menit.
5. Backup pra-deployment terbukti rusak atau tidak dapat dipulihkan.
6. `APP_DEBUG` atau rahasia terbuka pada lingkungan produksi.
7. Tim operasional dan penanggung jawab sekolah menyetujui rollback.

## 4. Langkah rollback aplikasi

| Langkah | Kegiatan | Catatan |
| --- | --- | --- |
| 1 | Umumkan maintenance, aktifkan `php artisan down` | Pengguna mendapat halaman 503 |
| 2 | Hentikan Reverb dan queue worker bila aktif | Mencegah event dan job dari versi baru |
| 3 | Simpan log dan artefak rilis gagal ke folder terpisah untuk analisis | Jangan dihapus |
| 4 | Backup kondisi saat ini walaupun rusak | Bukti untuk analisis; jangan menimpa backup sebelumnya |
| 5 | Checkout tag versi sebelumnya | `git checkout <tag-stabil>` |
| 6 | `composer install --no-dev --optimize-autoloader` | Mengembalikan dependency sesuai versi lama |
| 7 | `npm ci && npm run build` | Wajib, agar aset sesuai versi kode |
| 8 | Bersihkan cache: `php artisan optimize:clear` lalu cache ulang | Mencegah konfigurasi versi baru tertinggal |
| 9 | Nyalakan layanan, jalankan smoke test versi lama | Fokus pada login dan chat |
| 10 | `php artisan up` dan umumkan pemulihan | Catat waktu pemulihan aktual |

## 5. Penanganan perubahan schema saat rollback

| Keadaan | Tindakan |
| --- | --- |
| Rilis hanya menambah tabel/kolom, data lama tidak diubah | Rollback kode saja cukup; kolom tambahan dibiarkan dan tidak mengganggu versi lama |
| Rilis mengubah atau menghapus kolom | Jangan rollback kode sendiri; kembalikan database dari backup pra-deployment dengan persetujuan tertulis |
| Rilis mengubah data (mis. pengisian kolom baru) | Rollback kode tidak mengembalikan data; tentukan lebih dahulu apakah data perlu dikembalikan |
| Restore database diperlukan | Lakukan hanya pada basis data pemulihan lebih dahulu, verifikasi, lalu pindahkan sesuai prosedur yang disetujui. Jangan restore langsung ke basis data aktif tanpa persetujuan dan backup segar |

## 6. Konsistensi file dan database

1. Backup pra-deployment diambil pada waktu yang sama untuk database dan lampiran.
2. Rollback yang memulihkan database **wajib** juga memulihkan arsip lampiran dari waktu yang sama. Tanpa itu, pesan dapat menunjuk lampiran yang tidak ada atau sebaliknya.
3. Setelah pemulihan, hitung jumlah lampiran pada basis data dan jumlah berkas pada disk; selisih harus dijelaskan.
4. Catat hasil pemeriksaan pada lembar rollback.

## 7. Lembar catatan rollback

| Butir | Isi |
| --- | --- |
| Tanggal dan jam mulai |  |
| Versi yang gagal |  |
| Gejala pemicu |  |
| Diputuskan oleh |  |
| Langkah yang dijalankan |  |
| Versi yang dipulihkan |  |
| Database dipulihkan? dari backup mana |  |
| Lampiran dipulihkan? dari arsip mana |  |
| Waktu selesai |  |
| Pengguna sudah dapat mengakses |  |
| Temuan untuk analisis lanjutan |  |

## 8. Setelah rollback

1. Tulis laporan singkat: gejala, dugaan penyebab, langkah, dan status akhir.
2. Jangan ulangi deployment tanpa perbaikan dan pengujian ulang pada lingkungan uji.
3. Simpan artefak rilis gagal untuk analisis.
4. Perbarui `08-smoke-test.md` bila ditemukan pemeriksaan yang terlewat.

## 9. Pernyataan

Tidak ada langkah pada dokumen ini yang dijalankan pada Tahap 7. Tidak ada DNS, server, layanan, migration produksi, atau data yang diubah.
