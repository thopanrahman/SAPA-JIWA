# Database, Migration, Backup, dan Restore

Fakta pada dokumen ini diperiksa dari kode, konfigurasi, dan basis data lokal. Basis data produksi belum ada.

## 1. Database

| Butir | Nilai |
| --- | --- |
| Mesin | PostgreSQL |
| Versi teruji | 17.11 (lokal) |
| Nama database pengembangan | `sapa_jiwa` |
| Nama database pengujian | `sapa_jiwa_test` |
| Koneksi aplikasi | `pgsql` (`config/database.php`) |
| Timezone penyimpanan | `UTC` |
| Driver sesi, cache, antrean | `database` (memakai tabel pada database yang sama) |

Tabel pendukung framework: `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`.

## 2. Migration

Terdapat 13 migration. Semua sudah dijalankan pada basis data lokal.

| Urutan | Migration | Batch | Isi |
| --- | --- | --- | --- |
| 1 | `0001_01_01_000000_create_users_table` | 1 | Akun, role, status aktif, kolom profil |
| 2 | `0001_01_01_000001_create_cache_table` | 1 | Cache dan cache lock |
| 3 | `0001_01_01_000002_create_jobs_table` | 1 | Antrean dan kegagalan job |
| 4 | `2026_11_11_000001_create_classes_and_student_rosters_tables` | 1 | Kelas dan roster siswa |
| 5 | `2026_11_11_000002_create_activation_codes_tables` | 1 | Kode aktivasi dan pemakaiannya |
| 6 | `2026_11_11_000003_create_complaints_and_conversations_tables` | 1 | Keluhan, percakapan, pesan |
| 7 | `2026_11_11_000004_create_conversation_assignments_table` | 1 | Penugasan Guru BK |
| 8 | `2026_11_11_000005_create_messages_and_attachments_tables` | 1 | Pesan, lampiran, tanda baca |
| 9 | `2026_11_11_000006_create_visibility_tables` | 1 | Penyembunyian pesan dan lampiran per akun |
| 10 | `2026_11_11_000007_create_announcements_and_notifications_tables` | 1 | Pengumuman, motivasi, notifikasi |
| 11 | `2026_11_11_000008_create_governance_tables` | 1 | Riwayat kelas, audit, deletion ledger |
| 12 | `2026_11_12_000001_add_graduated_at_to_student_rosters` | 1 | Penanda kelulusan untuk retensi |
| 13 | `2026_11_12_000002_add_profile_fields_to_users` | 2 | Kolom profil tambahan |

Migration yang belum dijalankan pada instalasi baru: seluruh 13 (instalasi baru menjalankan semuanya).

## 3. Urutan schema yang aman saat rilis

1. Backup database dan lampiran terlebih dahulu, lalu verifikasi berkasnya ada dan ukurannya wajar.
2. Aktifkan maintenance mode hanya bila memang diperlukan; migration yang dipakai saat ini bersifat penambahan tabel dan kolom.
3. Jalankan `php artisan migrate --force` dengan akun database yang berhak mengubah schema, bukan akun aplikasi.
4. Periksa `php artisan migrate:status` dan pastikan tidak ada yang tertinggal.
5. Kembalikan akun aplikasi (hak minimum) untuk pemakaian normal.
6. Jalankan smoke test.

Larangan: `migrate:fresh`, `db:wipe`, `migrate:rollback` pada data nyata, dan operasi yang menghapus tabel. Tidak satu pun dijalankan pada tahap ini.

## 4. Backup yang tersedia

| Butir | Kenyataan di repository |
| --- | --- |
| Perintah | `php artisan sapa:backup`, `--dry-run` untuk melihat rencana |
| Daftar berkas | `php artisan sapa:backup:list` |
| Isi | `sapa_jiwa-YYYYmmdd-HHMMSS.dump` (format custom `pg_dump`) dan `attachments-YYYYmmdd-HHMMSS.zip` (isi `storage/app/private/attachments`) |
| Lokasi | `storage/app/backups` (dapat diubah lewat `SAPA_BACKUP_DIR`) |
| Jadwal | `Schedule::command('sapa:backup')->dailyAt('01:00')` pada `routes/console.php` |
| Retensi | Harian 30 hari; arsip bulanan pada tanggal 1, retensi 3 bulan |
| Log | `storage/logs/backup.log` |
| Binary | `PG_DUMP_PATH` dan `PG_RESTORE_PATH` |
| Ketersediaan lokal | 2 berkas dump dan 2 arsip lampiran (uji coba 11 November 2026) |

Konsistensi database dan lampiran: keduanya diambil pada saat yang sama dalam satu proses. Namun tidak ada penguncian tulis, sehingga pesan yang masuk beberapa detik setelah dump tidak ikut tersimpan. Catat hal ini pada laporan UAT bila diperlukan.

## 5. Kekurangan backup yang harus ditutup sebelum rilis

| ID | Kekurangan | Dampak | Tindakan minimum |
| --- | --- | --- | --- |
| BK-01 | Arsip tidak dienkripsi | Dump memuat seluruh isi percakapan dan data pribadi dalam bentuk terbuka | Enkripsi arsip (mis. `age`/`gpg`) dengan kunci yang disimpan terpisah dari server |
| BK-02 | Backup berada di disk yang sama dengan aplikasi | Kerusakan disk menghilangkan data dan cadangannya | Salin terjadwal ke lokasi lain; catat lokasi pada dokumen operasional |
| BK-03 | Tidak ada pemeriksaan integritas | Arsip rusak tidak diketahui sampai dibutuhkan | Simpan checksum dan verifikasi berkala (`pg_restore --list` pada dump) |
| BK-04 | Restore belum pernah diuji | Prosedur pemulihan belum terbukti | Uji pada lingkungan terisolasi dengan data uji, catat langkah dan hasilnya |
| BK-05 | Tidak ada pemberitahuan kegagalan backup | Kegagalan berlangsung diam-diam | Periksa keberadaan backup terbaru setiap hari; kirim peringatan ke penanggung jawab |
| BK-06 | Retensi menghapus berkas lebih dari 30 hari tanpa salinan bulanan pada hari selain tanggal 1 | Kehilangan riwayat jangka panjang | Pastikan arsip bulanan benar-benar terbuat, atau tambahkan salinan mingguan |
| BK-07 | Restore hanya punya satu pengaman (`--force`) | Risiko salah eksekusi pada database aktif | Jalankan restore hanya pada basis data pemulihan, bukan basis data aktif |

## 6. Prosedur restore (belum diuji)

Prosedur ini adalah rancangan. **Belum pernah dijalankan** dan tidak dijalankan pada tahap ini.

1. Siapkan basis data pemulihan terpisah, jangan memakai basis data aktif.
2. Pastikan versi `pg_restore` sama atau lebih baru dari versi server.
3. Periksa isi dump: `pg_restore --list <berkas.dump>`.
4. Restore ke basis data pemulihan dengan `pg_restore --no-owner --no-privileges`.
5. Bandingkan jumlah baris tabel utama: `users`, `student_rosters`, `messages`, `attachments`, `audit_logs`.
6. Ekstrak arsip lampiran ke direktori uji, bandingkan jumlah berkas dengan data pada basis data.
7. Buka aplikasi pada lingkungan uji dengan basis data pemulihan, jalankan smoke test `08-smoke-test.md`.
8. Catat waktu yang dibutuhkan (menjadi RTO nyata) dan waktu backup terakhir (menjadi RPO nyata).
9. Baru setelah langkah di atas berhasil, prosedur boleh dipakai untuk pemulihan produksi.

Perintah `sapa:restore` pada aplikasi bersifat destruktif, menolak berjalan tanpa `--force`, dan tidak melakukan pencadangan otomatis sebelum menimpa. Jangan dipakai pada basis data aktif tanpa persetujuan tertulis dan backup segar.

## 7. RPO dan RTO

| Butir | Target usulan | Status |
| --- | --- | --- |
| RPO (kehilangan data maksimum) | 24 jam, mengikuti backup harian 01:00 | Belum dibuktikan |
| RTO (waktu pemulihan maksimum) | 4 jam untuk sekolah kecil | Belum dibuktikan |
| Uji restore | Triwulanan pada lingkungan terisolasi | Belum pernah dilakukan |

Angka RPO/RTO di atas adalah usulan yang harus disepakati sekolah, bukan hasil pengukuran.

## 8. Hak akses database

| Peran | Hak | Catatan |
| --- | --- | --- |
| Akun aplikasi (`sapa_jiwa_app`) | `SELECT`, `INSERT`, `UPDATE`, `DELETE` pada schema aplikasi | Tidak berhak `DROP`, `ALTER`, atau membuat peran |
| Akun migrasi | `CREATE`, `ALTER`, `INDEX` | Hanya dipakai saat deployment |
| Akun backup | `SELECT` seluruh tabel + hak `pg_dump` | Kredensial berbeda dari akun aplikasi |

Ketiga akun di atas **belum dibuat** pada lingkungan mana pun. Status: NOT VERIFIED.

## 9. Kesimpulan

| Butir | Status |
| --- | --- |
| Struktur migration konsisten | READY (13 migration, semua `Ran` di lokal) |
| Perintah backup tersedia dan pernah berjalan lokal | READY |
| Backup terenkripsi | BLOCKED |
| Backup tersimpan di luar server aplikasi | BLOCKED |
| Verifikasi integritas backup | BLOCKED |
| Restore terbukti berjalan | BLOCKED |
| RPO/RTO terukur | NOT VERIFIED |
| Hak akses database minimum | NOT VERIFIED |
