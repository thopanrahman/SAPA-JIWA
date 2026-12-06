# Panduan Backup dan Restore — SAPA JIWA

Dokumen ini menjelaskan prosedur operasional backup terenkripsi, sinkronisasi off-site, verifikasi integritas, pemulihan darurat (*restore*), penerapan ulang **Deletion Ledger**, serta jadwal latihan pemulihan (*restore drill*) untuk SAPA JIWA.

---

## 1. Arsitektur Backup SAPA JIWA (Aktual di Kode)

SAPA JIWA memiliki orkestrator backup bawaan (`App\Services\BackupManagerService` dan `App\Services\BackupCryptoService`) yang mencakup:

| Komponen | Spesifikasi Aktual |
|---|---|
| **Cakupan Data** | 1) Database PostgreSQL (`pg_dump --format=custom --no-owner --no-privileges`) → `sapa_jiwa-YYYYmmdd-HHMMSS.dump.enc`<br>2) Lampiran chat bersih (`storage/app/private/attachments/` saja; `attachments-staging` & `attachments-quarantine` **sengaja tidak diarsipkan**) → `attachments-YYYYmmdd-HHMMSS.zip.enc` |
| **Enkripsi** | **AES-256-GCM** streaming per chunk 4 MB berformat `SAPABKP1` + AAD per chunk + sentinel EOF (kunci dari `SAPA_BACKUP_ENCRYPTION_KEY`) |
| **Integritas** | Berkas pendamping `<nama-berkas>.sha256` otomatis dibuat dan diverifikasi pada tiap backup & sebelum restore |
| **Lokasi Lokal** | Direktori absolut di luar folder aplikasi melalui `SAPA_BACKUP_PATH=/var/backups/sapa-jiwa` |
| **Sinkronisasi Off-Site** | Driver `local_mount` (siap pakai untuk NAS/NFS/SMB/SSHFS mount) atau `s3` (memerlukan pemasangan tambahan `composer require league/flysystem-aws-s3-v3`) |
| **Jadwal & Retensi** | Harian via Laravel Scheduler (`routes/console.php`, default pukul `01:00` UTC), retensi harian **30 hari**, arsip bulanan otomatis setiap tanggal 1 di subfolder `monthly/` dengan retensi **3 bulan** |
| **Pemantauan & Alert** | `php artisan sapa:ops:check` berjalan tiap jam (mendeteksi jadwal backup terlewat > 26 jam & kapasitas disk >= 85%) dan mencatat riwayat pada tabel `backup_runs`, `audit_logs`, serta Pusat Notifikasi Kendala (`/admin/kendala`) |
| **Target PRD** | **RPO maksimum 24 jam**, **RTO maksimum 12 jam** *(target layanan, wajib dibuktikan melalui latihan restore triwulanan)* |

---

## 2. Konfigurasi Penyimpanan Terpisah & Off-Site

### A. Direktori Backup Lokal di Luar Folder Aplikasi

Pastikan `/var/backups/sapa-jiwa` berada di luar direktori aplikasi (dan idealnya pada disk/partisi terpisah):

- **Pelaksana**: Administrator Server.
- **Tujuan**: Menyiapkan direktori backup lokal dengan hak akses ketat.
- **Direktori**: Direktori mana saja.
- **Pengguna / Hak Akses**: `root` / `sudo`.
- **Hasil yang Diharapkan**: Direktori `/var/backups/sapa-jiwa` tercipta milik `<APP_USER>:<APP_GROUP>` mode `750`.

```bash
sudo install -d -o www -g www -m 0750 /var/backups/sapa-jiwa
# (Pada Linux standar ganti www:www menjadi sapa:www-data)
```

### B. Penyimpanan Terpisah / Off-Site (Wajib Sesuai PRD)

#### Opsi 1 — NAS / Server Cadangan Sekolah via Mount Lokal (`local_mount` — *Direkomendasikan*)
1. Mount share NFS/SMB/SSHFS dari NAS atau server kedua sekolah ke direktori tetap (mis. `/mnt/nas-sekolah/sapa-jiwa-backups`) dan daftarkan di `/etc/fstab` agar otomatis terpasang setelah reboot.
2. Pastikan user aplikasi (`www` / `sapa`) memiliki izin tulis ke direktori mount tersebut.
3. Atur di `.env`:
   ```env
   SAPA_BACKUP_OFFSITE_DRIVER=local_mount
   SAPA_BACKUP_OFFSITE_PATH=/mnt/nas-sekolah/sapa-jiwa-backups
   ```
4. Driver `LocalMountOffsiteStore` akan otomatis menyalin setiap arsip terenkripsi + `.sha256` setelah backup selesai dan memverifikasi ulang hash SHA-256 pada tujuan.

#### Opsi 2 — Object Storage Kompatibel S3 / MinIO (`s3`)
1. Pasang adapter Flysystem S3 terlebih dahulu (belum terpasang default di `composer.json`):
   `composer require league/flysystem-aws-s3-v3 --no-interaction`
2. Isi kredensial `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET`, `AWS_ENDPOINT` (bila MinIO), serta:
   ```env
   SAPA_BACKUP_OFFSITE_DRIVER=s3
   SAPA_BACKUP_OFFSITE_DISK=s3
   SAPA_BACKUP_OFFSITE_PREFIX=sapa-jiwa-backups
   ```

#### Opsi 3 — Sinkronisasi Eksternal (Sementara Jika Mount Belum Tersedia)
Jika NAS belum di-mount ke server, administrator server dapat menjadwalkan `rsync` over SSH atau `rclone` dari `/var/backups/sapa-jiwa/` ke media cadangan sekolah. Karena seluruh arsip sudah terenkripsi AES-256-GCM (`.enc`), salinan aman selama `SAPA_BACKUP_ENCRYPTION_KEY` disimpan terpisah.

---

## 3. Menjalankan & Memverifikasi Backup Secara Manual

- **Pelaksana**: Administrator Server.
- **Tujuan**: Meninjau rencana backup (`--dry-run`), menjalankan backup terenkripsi penuh, melihat daftar arsip, dan memeriksa kesehatan operasional.
- **Direktori**: Root aplikasi (`<APP_DIR>`).
- **Pengguna / Hak Akses**: `<APP_USER>` (`www` / `sapa`).
- **Hasil yang Diharapkan**: Tercipta pasangan `.dump.enc` + `.dump.enc.sha256` dan `.zip.enc` + `.zip.enc.sha256` di `/var/backups/sapa-jiwa`, tanpa berkas plaintext `.dump`/`.zip` tertinggal, dan `sapa:ops:check` melaporkan `missed_backup=no`.

```bash
cd "$APP_DIR"

# 1. Cek rencana backup tanpa mengubah apa pun
sudo -u "$APP_USER" "$PHP_BIN" artisan sapa:backup --dry-run

# 2. Jalankan backup penuh (DB + lampiran + enkripsi AES-256-GCM + SHA-256 + off-site)
sudo -u "$APP_USER" "$PHP_BIN" artisan sapa:backup

# 3. Lihat daftar arsip backup
sudo -u "$APP_USER" "$PHP_BIN" artisan sapa:backup:list

# 4. Pastikan berkas fisik ada di /var/backups/sapa-jiwa dan bebas plaintext
ls -lh /var/backups/sapa-jiwa/

# 5. Verifikasi checksum SHA-256 di level OS
(cd /var/backups/sapa-jiwa && sha256sum -c *.sha256)

# 6. Jalankan pemeriksaan operasional (jadwal & disk)
sudo -u "$APP_USER" "$PHP_BIN" artisan sapa:ops:check
```

Pengelola Sistem juga dapat memantau riwayat `backup_runs`, memicu backup manual, dan menekan tombol **Verifikasi Integritas** (memverifikasi SHA-256 dan seluruh tag autentikasi AES-256-GCM tanpa menulis plaintext ke disk) melalui halaman **`https://<DOMAIN_SEKOLAH>/admin/backup`**.

---

## 4. Prosedur Restore Darurat (Database + Lampiran + Deletion Ledger)

> [!CAUTION]
> **PERINGATAN DESTRUKTIF**:
> 1. Restore **menimpa seluruh isi database saat ini**. Hanya dijalankan oleh Administrator Server atas persetujuan resmi Pengelola Sistem/Sekolah.
> 2. Restore dari Web UI **sengaja dinonaktifkan (`SAPA_BACKUP_ALLOW_WEB_RESTORE=false`)**. Selalu lakukan restore melalui CLI dalam jendela maintenance.
> 3. **Catatan Hak Akses PostgreSQL**: Karena `sapa:restore` memanggil `pg_restore --clean --if-exists --no-owner --no-privileges`, akun runtime minimum `sapa_jiwa_app` tidak memiliki hak `DROP`/`CREATE`. Jalankan `sapa:restore` menggunakan override sementara **`DB_USERNAME=sapa_jiwa_migrate`** (pemilik skema), lalu bersihkan variabel password dari memori shell.

### Langkah 1 — Aktifkan Maintenance Mode & Hentikan Layanan Background

- **Pelaksana**: Administrator Server.
- **Tujuan**: Mencegah transaksi baru menulis ke database dan storage selama proses pemulihan.
- **Direktori**: `<APP_DIR>`.
- **Pengguna / Hak Akses**: `root` / `sudo`.
- **Hasil yang Diharapkan**: Pengguna melihat halaman pemeliharaan `503`; Reverb dan cron scheduler berhenti sementara.

```bash
cd "$APP_DIR"
sudo -u "$APP_USER" "$PHP_BIN" artisan down --render="errors::503"
sudo systemctl stop sapa-jiwa-reverb.service
# Jika menggunakan systemd timer scheduler:
sudo systemctl stop sapa-jiwa-scheduler.timer 2>/dev/null || true
# Jika menggunakan /etc/cron.d/sapa-jiwa, nonaktifkan sementara dengan memindahkannya:
test -f /etc/cron.d/sapa-jiwa && sudo mv /etc/cron.d/sapa-jiwa /tmp/sapa-jiwa.cron.disabled
```

### Langkah 2 — Ekspor Daftar `deletion_ledger_entries` Saat Ini (Jika DB Lama Masih Bisa Dibaca)

Sesuai PRD, data siswa yang sudah dihapus permanen setelah tanggal backup **tidak boleh hidup kembali** pasca-restore. Jika database lama masih dapat dibaca, simpan dulu daftar entri Deletion Ledger terbaru untuk dicocokkan setelah restore:

- **Pelaksana**: Administrator Server.
- **Tujuan**: Mencatat seluruh referensi Deletion Ledger terkini sebelum database ditimpa.
- **Direktori**: Direktori aman sementara (mis. `/root`).
- **Pengguna / Hak Akses**: `root` / `sudo`.
- **Hasil yang Diharapkan**: File `/root/deletion_ledger_pre_restore.csv` terbentuk (mode `600`).

```bash
sudo -u postgres psql -d sapa_jiwa -c "\copy (SELECT deletion_id, subject_reference, deletion_scope, deleted_at, result FROM deletion_ledger_entries ORDER BY deleted_at) TO STDOUT WITH CSV HEADER" | sudo tee /root/deletion_ledger_pre_restore.csv >/dev/null
sudo chmod 600 /root/deletion_ledger_pre_restore.csv
```

### Langkah 3 — Restore Database PostgreSQL (`sapa:restore`)

Perintah `php artisan sapa:restore` secara otomatis:
- Memvalidasi integritas SHA-256 dan dekripsi AES-256-GCM sebelum menyentuh database.
- Membuat *pre-restore safety snapshot* (terenkripsi) terlebih dahulu.
- Mendekripsi sementara ke file terisolasi, menjalankan `pg_restore --clean --if-exists --no-owner --no-privileges`, dan langsung menghapus file plaintext sementara di blok `finally`.
- Mencatat proses di `backup_runs`, `storage/logs/backup.log`, dan `audit_logs`.

- **Pelaksana**: Administrator Server.
- **Tujuan**: Memulihkan database dari arsip `.dump.enc` terverifikasi menggunakan pemilik skema `sapa_jiwa_migrate`.
- **Direktori**: `<APP_DIR>`.
- **Pengguna / Hak Akses**: `<APP_USER>` (`www` / `sapa`).
- **Hasil yang Diharapkan**: Tampil pesan `Restore selesai. Terapkan kembali deletion ledger sebelum layanan dibuka.` dengan exit code `0`.

```bash
cd "$APP_DIR"
read -s -p "Masukkan password sapa_jiwa_migrate: " MIGRATE_PASS && echo ""

# Bersihkan config:cache sementara agar DB_USERNAME override dibaca Laravel
sudo -u "$APP_USER" "$PHP_BIN" artisan config:clear

# Jalankan restore (ganti <NAMA_FILE_DUMP_ENC> dengan nama berkas dari sapa:backup:list)
sudo -u "$APP_USER" env DB_USERNAME=sapa_jiwa_migrate DB_PASSWORD="$MIGRATE_PASS" \
    "$PHP_BIN" artisan sapa:restore "<NAMA_FILE_DUMP_ENC>" --force

# Pastikan hak akses sapa_jiwa_app tetap utuh pada seluruh tabel/sequence pasca-restore
sudo -u postgres psql -d sapa_jiwa <<'SQL'
GRANT USAGE ON SCHEMA public TO sapa_jiwa_app;
GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO sapa_jiwa_app;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO sapa_jiwa_app;
GRANT EXECUTE ON ALL FUNCTIONS IN SCHEMA public TO sapa_jiwa_app;
SQL

# Jalankan migrate --force bila versi skema rilis terbaru lebih baru daripada backup
sudo -u "$APP_USER" env DB_USERNAME=sapa_jiwa_migrate DB_PASSWORD="$MIGRATE_PASS" \
    "$PHP_BIN" artisan migrate --force --no-interaction

unset MIGRATE_PASS
```

### Langkah 4 — Dekripsi dan Pemulihan Lampiran Privat (`.zip.enc`)

> **Konsistensi Wajib**: Selalu pulihkan berkas `attachments-<TIMESTAMP>.zip.enc` dari **waktu yang sama** dengan berkas `.dump.enc` yang dipulihkan.

- **Pelaksana**: Administrator Server.
- **Tujuan**: Mendekripsi arsip lampiran berformat `SAPABKP1` menggunakan `BackupCryptoService` aplikasi, memulihkan `storage/app/private/attachments/`, lalu menghapus berkas `.zip` plaintext sementara.
- **Direktori**: `<APP_DIR>`.
- **Pengguna / Hak Akses**: `<APP_USER>` (`www` / `sapa`) dan `sudo` untuk penataan izin.
- **Hasil yang Diharapkan**: Direktori `storage/app/private/attachments/` berisi berkas lampiran sesuai backup, dan berkas sementara di `/tmp` sudah terhapus.

```bash
cd "$APP_DIR"
ENC_ZIP="/var/backups/sapa-jiwa/<attachments-YYYYmmdd-HHMMSS.zip.enc>"
TMP_ZIP="/tmp/sapa-attachments-restore.zip"

# 1. Verifikasi SHA-256 terlebih dahulu
(cd /var/backups/sapa-jiwa && sha256sum -c "$(basename "$ENC_ZIP").sha256")

# 2. Dekripsi .zip.enc menggunakan SAPA_BACKUP_ENCRYPTION_KEY aktif di .env
sudo -u "$APP_USER" "$PHP_BIN" artisan tinker --execute="app(\App\Services\BackupCryptoService::class)->decryptFile('${ENC_ZIP}', '${TMP_ZIP}'); echo 'DECRYPT_OK' . PHP_EOL;"

# 3. Cadangkan folder attachments lama sementara sebelum ditimpa
test -d storage/app/private/attachments && sudo mv storage/app/private/attachments "storage/app/private/attachments.pre-restore.$(date +%Y%m%d%H%M%S)"
sudo -u "$APP_USER" mkdir -p storage/app/private/attachments

# 4. Ekstrak ke storage/app/private/ (isi zip sudah berprefix attachments/)
sudo -u "$APP_USER" unzip -q "$TMP_ZIP" -d storage/app/private/

# 5. Hapus segera berkas .zip plaintext sementara
sudo rm -f "$TMP_ZIP"

# 6. Pulihkan izin aman
sudo chown -R "$APP_USER:$APP_GROUP" storage/app/private/attachments
sudo find storage/app/private/attachments -type d -exec chmod 750 {} \;
sudo find storage/app/private/attachments -type f -exec chmod 640 {} \;
```

### Langkah 5 — Terapkan Ulang Deletion Ledger & Nyalakan Kembali Layanan

1. **Terapkan Ulang Deletion Ledger**: Bandingkan `/root/deletion_ledger_pre_restore.csv` (dan catatan penghapusan resmi Guru BK di luar server) dengan isi database hasil restore. Jika terdapat siswa yang sudah dihapus permanen setelah tanggal backup tersebut, segera ulangi penghapusan permanen atas persetujuan Guru BK sebelum layanan dibuka ke siswa.
2. **Aktifkan Kembali Cache & Layanan**:
   ```bash
   cd "$APP_DIR"
   sudo -u "$APP_USER" "$PHP_BIN" artisan config:cache
   sudo -u "$APP_USER" "$PHP_BIN" artisan route:cache
   sudo -u "$APP_USER" "$PHP_BIN" artisan view:cache
   test -f /tmp/sapa-jiwa.cron.disabled && sudo mv /tmp/sapa-jiwa.cron.disabled /etc/cron.d/sapa-jiwa
   sudo systemctl start sapa-jiwa-scheduler.timer 2>/dev/null || true
   sudo systemctl start sapa-jiwa-reverb.service
   sudo -u "$APP_USER" "$PHP_BIN" artisan up
   ```
3. Jalankan smoke test singkat (login 3 peran, cek percakapan, unduh 1 lampiran uji, cek `/admin/audit`). Setelah diverifikasi stabil, hapus folder cadangan lama `attachments.pre-restore.*` dan file sementara `/root/deletion_ledger_pre_restore.csv` sesuai SOP keamanan.

---

## 5. Prosedur Latihan Uji Restore Triwulanan (Database Terisolasi)

Sesuai PRD, Tim IT wajib melakukan **uji restore setiap 3 bulan** pada database terpisah **tanpa pernah menyentuh database produksi `sapa_jiwa`**.

- **Pelaksana**: Administrator Server.
- **Tujuan**: Membuktikan arsip `.dump.enc` dapat didekripsi dan dipulihkan utuh ke database sementara `sapa_jiwa_restore_drill`, serta mengukur waktu pemulihan nyata (RTO).
- **Direktori**: `<APP_DIR>`.
- **Pengguna / Hak Akses**: `root` / `sudo` & `<APP_USER>`.
- **Hasil yang Diharapkan**: Seluruh tabel, jumlah baris, dan trigger `audit_logs_no_update`/`audit_logs_no_delete` berhasil pulih di `sapa_jiwa_restore_drill`, lalu database latihan dihapus kembali setelah selesai.

```bash
cd "$APP_DIR"
START_TS=$(date +%s)

# 1. Buat database latihan terisolasi
sudo -u postgres psql -c "CREATE DATABASE sapa_jiwa_restore_drill OWNER sapa_jiwa_migrate ENCODING 'UTF8';"

# 2. Dekripsi berkas backup terbaru ke /tmp untuk uji pg_restore
ENC_DUMP="/var/backups/sapa-jiwa/<NAMA_FILE_DUMP_ENC>"
TMP_DUMP="/tmp/sapa-drill.dump"
sudo -u "$APP_USER" "$PHP_BIN" artisan tinker --execute="app(\App\Services\BackupCryptoService::class)->decryptFile('${ENC_DUMP}', '${TMP_DUMP}'); echo 'DECRYPT_OK' . PHP_EOL;"

# 3. Uji daftar objek & pulihkan ke DB latihan (BUKAN sapa_jiwa!)
pg_restore --list "$TMP_DUMP" | head -n 20
read -s -p "Password sapa_jiwa_migrate: " MIGRATE_PASS && echo ""
PGPASSWORD="$MIGRATE_PASS" pg_restore --no-owner --no-privileges \
    -h 127.0.0.1 -p 5432 -U sapa_jiwa_migrate -d sapa_jiwa_restore_drill "$TMP_DUMP"
unset MIGRATE_PASS

# 4. Hapus dump plaintext sementara
rm -f "$TMP_DUMP"

# 5. Verifikasi jumlah baris utama dan keberadaan trigger audit_logs
sudo -u postgres psql -d sapa_jiwa_restore_drill <<'SQL'
SELECT 'users' AS tbl, COUNT(*) FROM users
UNION ALL SELECT 'student_rosters', COUNT(*) FROM student_rosters
UNION ALL SELECT 'complaints', COUNT(*) FROM complaints
UNION ALL SELECT 'messages', COUNT(*) FROM messages
UNION ALL SELECT 'attachments', COUNT(*) FROM attachments
UNION ALL SELECT 'audit_logs', COUNT(*) FROM audit_logs;
\d audit_logs
SQL

END_TS=$(date +%s)
echo "Durasi Restore Drill (RTO uji): $((END_TS - START_TS)) detik"

# 6. Hapus database latihan setelah dicatat pada berita acara
sudo -u postgres psql -c "DROP DATABASE sapa_jiwa_restore_drill;"
```
