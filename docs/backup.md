# Backup dan Restore (Tahap 11)

Prosedur backup SAPA JIWA: database PostgreSQL + lampiran privat.

## 1. Perintah

```powershell
# Buat backup (database .dump + lampiran .zip)
php artisan sapa:backup

# Lihat rencana tanpa menjalankan
php artisan sapa:backup --dry-run

# Daftar berkas backup
php artisan sapa:backup:list

# Restore (DESTRUKTIF)
php artisan sapa:restore sapa_jiwa-20261112-010000.dump --force
```

Lokasi: `storage/app/backups/` (dapat diubah lewat `SAPA_BACKUP_DIR`).

## 2. Isi dan retensi

- `sapa_jiwa-YYYYmmdd-HHMMSS.dump` — `pg_dump --format=custom` (terkompresi).
- `attachments-YYYYmmdd-HHMMSS.zip` — seluruh isi `storage/app/private/attachments`.
- Retensi harian **30 hari**; arsip bulanan di `monthly/` dibuat pada tanggal 1, retensi **3 bulan**.
- Jadwal: `sapa:backup` setiap hari pukul **01:00** melalui scheduler.
- Log ringkas: `storage/logs/backup.log`.

Konfigurasi biner PostgreSQL:

```dotenv
PG_DUMP_PATH="C:\Program Files\PostgreSQL\17\bin\pg_dump.exe"
PG_RESTORE_PATH="C:\Program Files\PostgreSQL\17\bin\pg_restore.exe"
```

Di server Linux cukup `pg_dump`/`pg_restore` dari PATH.

## 3. Prasyarat keamanan (belum otomatis)

Backup berisi data sensitif. Sebelum produksi:

1. **Enkripsi** arsip backup (mis. `age` atau GPG) sebelum disalin.
2. **Salin ke lokasi terpisah** (off-site/object storage), jangan hanya di server aplikasi.
3. Batasi akses direktori backup ke akun layanan dan admin.
4. Uji **restore terisolasi** setiap tiga bulan.
5. Catat kegagalan backup dan beri notifikasi ke Pengelola.

Saat ini perintah backup **belum** mengenkripsi atau menyalin otomatis; langkah tersebut wajib ditambahkan pada deployment.

## 4. Prosedur restore

1. Pastikan ada persetujuan Pengelola Sistem; restore mengganti seluruh isi database.
2. Hentikan layanan aplikasi dan worker (Reverb, queue).
3. Jalankan `php artisan sapa:restore <file>.dump --force`.
4. Pulihkan lampiran: ekstrak `attachments-*.zip` ke `storage/app/private/`.
5. **Terapkan ulang deletion ledger.** Entri ledger yang dibuat setelah backup tidak ada di dalam backup; cocokkan dengan catatan eksternal dan hapus/anonymize data yang seharusnya sudah dihapus.
6. Jalankan `php artisan migrate --force` bila versi skema berbeda.
7. Nyalakan kembali layanan, verifikasi login dan data contoh, lalu catat audit restore (prosedur manual saat ini).
8. Jika restore di lingkungan terpisah, pastikan tidak terhubung ke data produksi.

## 5. Verifikasi backup

- `sapa:backup:list` menampilkan berkas terbaru.
- Periksa `storage/logs/backup.log`.
- Uji restore ke database terpisah (`sapa_jiwa_restore_test`) sebelum mengandalkan backup.
