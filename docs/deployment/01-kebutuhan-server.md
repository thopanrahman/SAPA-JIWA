# Kebutuhan Server dan Infrastruktur

Target deployment **belum dipilih**. Dokumen ini berisi kebutuhan aplikasi dan pilihan netral, bukan spesifikasi server yang sudah ditentukan.

## 1. Fakta kebutuhan dari kode aplikasi

Sumber: `composer.json`, `package.json`, `config/*.php`, dan pemakaian layanan pada kode.

| Komponen | Kebutuhan | Sumber bukti |
| --- | --- | --- |
| PHP | `^8.3` (diuji pada 8.4.24) | `composer.json` → `require.php` |
| Framework | Laravel 13.42.0 | `composer.lock`, `php artisan about` |
| Ekstensi PHP wajib | `pdo_pgsql`, `pgsql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo`, `zip`, `bcmath` | Kebutuhan framework + `BackupDatabase` (ZipArchive) |
| Ekstensi PHP untuk ekspor | `gd` atau `zip` (PhpSpreadsheet) | `phpoffice/phpspreadsheet` |
| Database | PostgreSQL (diuji 17.11) | `config/database.php` default `pgsql` |
| Node.js | 22 atau 24 (lockfile dibuat pada Node 24.21.0) | `package.json`, `package-lock.json` |
| Build tool | Vite 8 | `package.json` |
| Extension PHP untuk cast/ext | `intl` dipakai untuk format tanggal | `php -m` lokal memuat `intl` |
| Proses persisten | scheduler wajib; Reverb dan queue opsional (lihat `05-layanan-background.md`) | `routes/console.php`, `config/broadcasting.php` |
| Binary pendukung backup | `pg_dump`, `pg_restore` versi sama atau lebih baru dari server PostgreSQL | `app/Console/Commands/BackupDatabase.php` |
| Ruang penyimpanan | `storage/app/private/attachments` tumbuh sesuai lampiran; batas 50 MB per pesan | `AttachmentService` |

## 2. Kebutuhan wajib dan opsional

### Wajib

| Komponen | Alasan wajib | Konsekuensi bila tidak ada |
| --- | --- | --- |
| Web server dengan document root `public/` | Satu-satunya jalur aman menyajikan Laravel | Kode sumber dan `.env` berisiko dapat diakses publik |
| PHP 8.3 atau lebih baru + ekstensi di atas | Aplikasi tidak berjalan tanpa ini | Galat fatal pada semua halaman |
| PostgreSQL | Seluruh data tersimpan di sana | Aplikasi tidak dapat menyimpan data |
| HTTPS dengan sertifikat sah | Kata sandi, sesi, dan isi konseling melewati jaringan | Sesi dan isi konseling dapat disadap; cookie `Secure` tidak dapat dipakai |
| Scheduler berjalan tiap menit | Backup harian dan pengingat retensi bergantung padanya | Tidak ada backup otomatis; pengingat retensi tidak terkirim |
| Lokasi backup terpisah dari disk aplikasi | Backup di disk yang sama hilang bersama aplikasi | Kehilangan data permanen saat disk rusak |
| Akun database dengan hak minimum | Mengurangi dampak bila aplikasi disusupi | Akun aplikasi dapat menghapus atau mengubah struktur data |

### Opsional

| Komponen | Bila dipakai | Bila tidak dipakai |
| --- | --- | --- |
| Reverb (WebSocket) | Pesan muncul tanpa memuat ulang | Aplikasi menampilkan "Mode tanpa real-time"; pesan tetap tersimpan lewat HTTP |
| SMTP | Lupa password dan verifikasi email berfungsi | Kedua alur itu tidak dapat dipakai; pengguna yang lupa password harus dibantu manual |
| Queue worker | Diperlukan bila nanti ada pekerjaan asinkron | Saat ini belum ada job berantrean, jadi belum dibutuhkan |
| Object storage untuk lampiran | Memisahkan lampiran dari server aplikasi | Lampiran disimpan lokal, ikut hilang bila server hilang |
| Monitoring eksternal | Mengetahui gangguan lebih cepat | Gangguan baru diketahui dari laporan pengguna |

## 3. Pilihan penempatan (netral, belum diputuskan)

| Pilihan | Cocok untuk | Yang harus disiapkan sekolah | Catatan |
| --- | --- | --- | --- |
| Server sekolah (on-premise) | Jaringan internal, data tidak keluar sekolah | Daya listrik stabil, pendingin, IP lokal, admin server, backup off-site | Akses dari luar jaringan perlu keputusan tambahan |
| VPS sewa | Akses dari luar sekolah, perawatan lebih mudah | Penyedia, wilayah pusat data, akun penagihan, admin | Perlu keputusan lokasi penyimpanan data siswa |
| Hosting terkelola (PaaS) | Tim tanpa admin server | Kecocokan versi PHP, PostgreSQL, dan proses persisten | Jangan diasumsikan kompatibel sebelum diuji pada penyedia yang dipilih |

Ketiga pilihan di atas belum dipilih. Jangan mengisi nama penyedia atau spesifikasi pada dokumen ini sebelum sekolah memutuskan.

## 4. Ukuran minimum yang disarankan

Angka berikut adalah perkiraan berdasarkan beban satu sekolah, bukan hasil uji beban.

| Komponen | Minimum | Nyaman | Catatan |
| --- | --- | --- | --- |
| CPU | 2 vCPU | 4 vCPU | Build aset dan ekspor laporan bersifat sementara berat |
| RAM | 4 GB | 8 GB | PHP-FPM + PostgreSQL + Reverb pada satu mesin |
| Disk | 40 GB SSD | 80 GB SSD | Lampiran dan backup harian 30 hari ikut menempati disk |
| Bandwidth | 10 Mbps | 50 Mbps | Lampiran hingga 50 MB per pesan |

Beban 200 pengguna bersamaan **belum diuji** dan tidak boleh dijanjikan.

## 5. Yang harus diputuskan sekolah sebelum pengadaan

| No | Keputusan | Mengapa perlu |
| --- | --- | --- |
| 1 | Server sekolah atau sewa | Menentukan biaya, kewajiban perawatan, dan lokasi data |
| 2 | Domain atau subdomain | Diperlukan untuk HTTPS dan `APP_URL` |
| 3 | Siapa administrator server | Tanpa penanggung jawab, layanan tidak dapat dipulihkan saat gangguan |
| 4 | Lokasi penyimpanan backup di luar server | Syarat utama agar data dapat dipulihkan |
| 5 | Alamat email pengirim | Diperlukan untuk lupa password dan verifikasi |
| 6 | Apakah akses dari luar jaringan sekolah diizinkan | Menyangkut keamanan dan kebijakan sekolah |
| 7 | Jam operasional dan kebijakan pemeliharaan | Menentukan jadwal maintenance |
| 8 | Persetujuan tertulis penggunaan aplikasi | Syarat rilis, lihat `docs/uat/11-checklist-persetujuan-privasi.md` |

## 6. Hal yang belum terverifikasi

1. Ketersediaan ekstensi PHP pada server target.
2. Kecocokan versi PostgreSQL server target dengan `pg_dump` yang tersedia.
3. Perilaku aplikasi di balik reverse proxy atau load balancer.
4. Kapasitas disk sebenarnya setelah lampiran terkumpul.
5. Kesiapan jaringan sekolah untuk WebSocket.
