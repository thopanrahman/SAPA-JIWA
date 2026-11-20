# Layanan Background dan Real-time

Setiap layanan dicatat menurut pemakaian sebenarnya di kode, bukan menurut kebiasaan umum Laravel.

## Ringkasan

| Layanan | Wajib? | Dipakai saat ini? | Status |
| --- | --- | --- | --- |
| Scheduler | Wajib | Ya — backup harian dan pengingat retensi | Belum berjalan sebagai service di mana pun |
| Reverb (WebSocket) | Opsional (ada fallback) | Ya, bila dinyalakan | Belum diuji hidup |
| Queue worker | Tidak | Tidak ada job berantrean | NOT APPLICABLE saat ini |
| Mail (SMTP) | Opsional (ada pengecualian) | Tidak — `MAIL_MAILER=log` | NOT VERIFIED |
| Backup terjadwal | Wajib | Ya, lewat scheduler | Pernah dijalankan manual di lokal |
| Storage lampiran | Wajib | Ya, disk `local` privat | READY (lokal) |

## 1. Scheduler

Perintah terjadwal pada `routes/console.php`:

| Waktu | Perintah | Kegunaan |
| --- | --- | --- |
| 01:00 setiap hari | `sapa:backup` | Dump database dan arsip lampiran |
| 07:00 setiap hari | `sapa:retention-notify` | Memberi tahu Guru BK tentang data siswa lulus yang masa retensinya berakhir (penghapusan tetap manual) |

Operasional di server Linux:

```bash
sudo systemctl enable --now sapa-jiwa-scheduler.timer
systemctl list-timers | grep sapa
journalctl -u sapa-jiwa-scheduler -n 50
```

Unit yang tersedia: `deploy/systemd/sapa-jiwa-scheduler.service` (`oneshot`, menjalankan `schedule:run`) dan `deploy/systemd/sapa-jiwa-scheduler.timer` (setiap menit).

Alternatif tanpa systemd timer: satu baris cron `* * * * * cd /var/www/sapa-jiwa && php artisan schedule:run >> /dev/null 2>&1`.

Bila mati: tidak ada backup otomatis dan tidak ada pengingat retensi. Aplikasi tetap melayani pengguna.

Cara memeriksa: `php artisan schedule:list`, lalu lihat `storage/logs/backup.log` bertambah setiap hari.

## 2. Reverb (WebSocket)

| Butir | Isi |
| --- | --- |
| Kebutuhan | Opsional. Tanpa Reverb, pesan tetap tersimpan lewat HTTP dan muncul saat halaman dimuat ulang |
| Konfigurasi | `BROADCAST_CONNECTION=reverb`, `REVERB_APP_ID`, `REVERB_APP_KEY`, `REVERB_APP_SECRET`, `REVERB_HOST`, `REVERB_PORT`, `REVERB_SCHEME` |
| Server lokal | `REVERB_SERVER_HOST=127.0.0.1`, `REVERB_SERVER_PORT=8080` |
| Perintah | `php artisan reverb:start --host=127.0.0.1 --port=8080` |
| Service | `deploy/systemd/sapa-jiwa-reverb.service` |
| Proxy | Nginx `location /app` dan `location /apps` ke `127.0.0.1:8080` dengan header `Upgrade` |
| Status koneksi di UI | `connecting`, `online`, `offline`; tanpa layanan tampil "Mode tanpa real-time" |

Perilaku bila WebSocket mati: `App\Support\SafeBroadcast` menangkap kegagalan, mencatat peringatan tanpa isi pesan, dan permintaan pengguna tetap berhasil. Ini disengaja agar gangguan real-time tidak menggagalkan pengiriman pesan.

Pemeriksaan di server:

```bash
sudo systemctl status sapa-jiwa-reverb
sudo journalctl -u sapa-jiwa-reverb -n 50
ss -ltnp | grep 8080
curl -I https://<domain>/app/<app-key>
```

Bila memakai HTTPS, `REVERB_PORT=443` dan `REVERB_SCHEME=https`, lalu **build ulang aset** karena nilai ini ikut tertanam pada bundel klien (lihat `02-kompatibilitas-runtime.md` K-01).

## 3. Queue worker

| Butir | Isi |
| --- | --- |
| Konfigurasi | `QUEUE_CONNECTION=database` |
| Job berantrean di kode | Tidak ada kelas yang memakai `ShouldQueue` |
| Kesimpulan | Worker belum dibutuhkan untuk rilis ini |
| Bila nanti dibutuhkan | `php artisan queue:work --sleep=1 --tries=3 --timeout=90` lewat `deploy/systemd/sapa-jiwa-queue.service` |
| Bila worker mati padahal dibutuhkan | Job menumpuk di tabel `jobs`; pengguna tidak menerima hasil pekerjaan asinkron |

Tabel `jobs`, `job_batches`, dan `failed_jobs` sudah ada karena migration framework. Membiarkannya kosong tidak menimbulkan masalah.

## 4. Email

| Butir | Isi |
| --- | --- |
| Konfigurasi lokal | `MAIL_MAILER=log`, `MAIL_HOST=127.0.0.1`, `MAIL_PORT=2525` |
| Dipakai untuk | Lupa password, verifikasi email, verifikasi perubahan email |
| Tanpa SMTP | Email tertulis ke log, bukan terkirim; pengguna tidak menerima tautan |
| Konfigurasi produksi | `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT=587`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_SCHEME=tls`, `MAIL_FROM_ADDRESS` |
| Catatan drift | `deploy/env.production.example` masih memakai `MAIL_ENCRYPTION=tls`; `config/mail.php` membaca `MAIL_SCHEME` |
| Status | NOT VERIFIED — belum ada akun SMTP |

Dampak bila email tidak aktif: siswa dan Guru BK yang lupa password harus dibantu Pengelola, dan perubahan email tidak dapat diverifikasi. Ini harus dicatat pada panduan pengguna, bukan dianggap kerusakan.

## 5. Storage lampiran

| Butir | Isi |
| --- | --- |
| Disk | `local` → `storage/app/private` |
| Lokasi lampiran | `storage/app/private/attachments` |
| Akses | Lewat `AttachmentController::download` dengan `Gate::authorize('download', $attachment)` |
| Symlink publik | Tidak ada dan tidak diperlukan |
| Batas | 5 berkas per kiriman, 10 MB per berkas, 50 MB total |
| Nginx | `client_max_body_size 55M` agar unggahan maksimum tidak dipotong |
| Backup | Ikut diarsipkan `sapa:backup` |

Bila direktori hilang: unduhan mengembalikan 404 dengan pesan "Lampiran tidak ditemukan", pesan tetap tampil.

Izin direktori yang disarankan di server: pemilik `sapa`, grup `www-data`, mode `750` untuk `storage` dan `bootstrap/cache`, mode `640` untuk berkas.

## 6. Proses yang harus hidup setelah deployment

| Prioritas | Proses | Cara memastikan hidup |
| --- | --- | --- |
| 1 | PHP-FPM | `systemctl status php8.4-fpm` |
| 2 | Nginx | `systemctl status nginx`, `nginx -t` |
| 3 | PostgreSQL | `systemctl status postgresql`, `pg_isready` |
| 4 | Scheduler timer | `systemctl list-timers`, `storage/logs/backup.log` bertambah |
| 5 | Reverb (bila real-time dipakai) | `systemctl status sapa-jiwa-reverb`, port 8080 mendengarkan |
| 6 | Queue worker (bila nanti ada job) | `systemctl status sapa-jiwa-queue` |

## 7. Status keseluruhan

| Layanan | Status |
| --- | --- |
| Scheduler | Konfigurasi READY; belum berjalan sebagai service → NOT VERIFIED |
| Backup terjadwal | Perintah READY, pernah berjalan manual di lokal; jadwal belum aktif di server → NOT VERIFIED |
| Reverb | Konfigurasi READY; belum pernah dijalankan → NOT VERIFIED |
| Queue worker | NOT APPLICABLE (belum ada job) |
| Mail | BLOCKED untuk fitur lupa password sampai akun SMTP tersedia |
| Storage lampiran | READY (kode dan izin lokal); izin server NOT VERIFIED |
