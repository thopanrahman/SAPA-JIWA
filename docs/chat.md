# Percakapan dan Lampiran SAPA JIWA V2

Dokumen ini menjelaskan perilaku percakapan V2. Ruang percakapan adalah ruang pribadi pemilik akun; V2 tidak memiliki penugasan Guru BK, balasan konselor, atau pengiriman pesan lintas pengguna.

## 1. Ruang percakapan

- Setiap pengguna memiliki **satu** baris `conversations` (unik pada `student_user_id`), dibuat otomatis saat keluhan pertama dikirim.
- Nama kolom `student_user_id` dipertahankan dari skema V1, tetapi pada V2 dapat berisi akun `student` maupun `teacher`.
- Percakapan tidak memiliki status dan tidak dapat ditutup.
- `/percakapan` hanya menampilkan percakapan milik pengguna yang sedang login.
- Pengguna yang belum pernah mengirim keluhan diarahkan ke formulir keluhan pertama.

## 2. Hak akses

| Aktor | Hak |
|---|---|
| Pemilik percakapan (`student` atau `teacher`) | Membaca percakapan, mengirim pesan, mengedit pesan sendiri, menyembunyikan pesan, mengunduh lampiran |
| Pengguna lain | Tidak dapat membaca atau menulis; ID percakapan/pesan pada URL ditolak |
| Guru BK / Admin | Tidak memiliki route atau UI percakapan di V2 |

Ditegakkan oleh `ConversationPolicy`, `MessagePolicy`, `AttachmentPolicy`, `TimelineService`, dan channel broadcast yang memakai policy yang sama.

## 3. Pesan

- `POST /pesan/{conversation}` — isi wajib, maksimal 5.000 karakter; throttle 30/menit per pengguna.
- Pesan boleh dikirim **tanpa** `assignment_id`; kolom tersebut nullable sejak migrasi V2.
- Jika masih ada assignment lama yang aktif, pesan dicatat pada assignment tersebut agar relasi historis tidak hilang. Tidak ada UI untuk membuat assignment baru.
- `is_urgent` hanya bermakna sebagai penanda prioritas; V2 tidak mengirim notifikasi lintas pengguna.
- `PATCH /pesan/{message}` — hanya pengirim; mengisi `edited_at` dan menampilkan penanda "Diedit".
- `POST /pesan/{message}/sembunyikan` — menyembunyikan dari tampilan akun sendiri (`message_visibilities`), bukan penghapusan global. Aksi yang sama menampilkan kembali.
- Tidak ada balasan otomatis, akun Guru BK palsu, atau pesan yang mengaku berasal dari konselor.

## 4. Timeline

- `TimelineService::forStudent()` menggabungkan keluhan dan pesan pemilik akun ke dalam satu tampilan kronologis.
- Data tetap disimpan terpisah; `messages` tidak memiliki `complaint_id`.
- Keluhan yang disembunyikan pemilik tidak muncul pada timeline-nya.
- `TimelineService::forCounselor()` masih ada untuk kompatibilitas kode V1, tetapi tidak dipakai route V2 karena tidak ada halaman konselor.

## 5. Real-time (Reverb + Echo)

- Backend: `laravel/reverb`; frontend: `laravel-echo` + `pusher-js` melalui `resources/js/echo.js`.
- Event pada channel privat `conversation.{id}`:
  - `MessageSent` → `message.sent`
  - `MessageUpdated` → `message.updated`
  - `MessageRead` → `message.read`
- Channel presence `online.{id}` hanya mengembalikan id, nama, dan role pemilik ruang.
- `resources/js/chat.js` (Alpine `chatRoom`) mengirim pesan via `fetch`, menambahkan pesan tanpa reload, dan memperbarui penanda edit.
- Semua teks dimasukkan dengan `textContent`, bukan `innerHTML`.
- Pesan selalu disimpan lebih dulu; WebSocket hanya jalur pengantaran tambahan. Jika Reverb tidak berjalan, pesan tetap tersimpan dan tampil setelah halaman dimuat ulang.

Menjalankan real-time secara lokal:

```powershell
# terminal 1
C:\laragon\bin\php\php-8.4.24-Win32-vs17-x64\php.exe artisan reverb:start

# terminal 2
C:\laragon\bin\php\php-8.4.24-Win32-vs17-x64\php.exe artisan serve

# terminal 3
npm run dev
```

## 6. Tanda dibaca

- Membuka percakapan menandai pesan yang **dikirim pengguna lain** kepada pemilik sebagai `read_at`, lalu menyiarkan `MessageRead`.
- Pada V2 seluruh pesan dalam ruang ditulis oleh pemiliknya sendiri, sehingga tidak ada pesan masuk yang perlu ditandai. Mekanisme ini dipertahankan untuk kompatibilitas dan pengembangan lanjutan, bukan sebagai klaim bahwa ada konselor yang membaca pesan.
- Tidak ada halaman pesan mendesak atau daftar percakapan konselor di V2.

## 7. Lampiran

- Dikirim bersama pesan melalui `multipart/form-data`, maksimal 5 berkas, 10 MB/berkas, 50 MB total.
- Ekstensi yang diizinkan: pdf, jpg/jpeg, png, gif, webp, doc/docx, xls/xlsx, ppt/pptx, txt, csv, zip.
- Validasi: ekstensi, MIME terdeteksi (`finfo`), signature dasar, dan batas ukuran.
- Dipindai malware melalui kontrak `MalwareScanner` (ClamAV/clamd) dengan kebijakan **fail-closed**:
  - Jika `CLAMAV_ENABLED=true`, berkas harus dinyatakan bersih sebelum tersedia.
  - Jika pemindai tidak tersedia dan bypass non-produksi tidak diaktifkan, unggahan ditolak.
  - Pada `APP_ENV=production`, bypass selalu diabaikan.
- Berkas bersih disimpan di disk privat `storage/app/private/attachments/YYYY/MM` dengan nama acak; tidak ada URL publik permanen.
- Unduhan: `GET /lampiran/{attachment}` hanya untuk pemilik pesan induk dan hanya berkas berstatus `clean`.
- Lampiran terinfeksi dikarantina di `storage/app/private/attachments-quarantine` dan tidak dapat diunduh.
- Untuk pengembangan lokal tanpa clamd, unggahan lampiran memerlukan `CLAMAV_ENABLED=true` atau `CLAMAV_ALLOW_BYPASS_IN_NON_PRODUCTION=true` secara eksplisit. Tanpa salah satunya, pesan teks tetap dapat dikirim, tetapi lampiran ditolak.

## 8. Route

| Method | URI | Nama |
|---|---|---|
| GET | `/percakapan` | `student.conversation.show` |
| POST | `/pesan/{conversation}` | `messages.store` |
| PATCH | `/pesan/{message}` | `messages.update` |
| POST | `/pesan/{message}/sembunyikan` | `messages.hide` |
| GET | `/lampiran/{attachment}` | `attachments.download` |
| POST | `/lampiran/{attachment}/sembunyikan` | `attachments.hide` |

Tidak ada route `student.conversation.assign`, `counselor.conversations.*`, atau `counselor.urgent.*` di V2.

## 9. Pengujian

```powershell
php artisan test tests/Feature/Chat tests/Feature/Security/CspStageTwoTest.php
```

Berkas uji utama:

- `tests/Feature/Chat/MessageAccessTest.php` — kirim tanpa assignment, edit, sembunyikan, isolasi antar akun.
- `tests/Feature/Chat/RealtimeAndAttachmentTest.php` — event broadcast, lampiran valid/invalid, unduhan terotorisasi, karantina.
- `tests/Feature/Authorization/PolicyTest.php` — policy pemilik percakapan/pesan/lampiran.
- `tests/Feature/Security/PhaseOneSecurityHardeningTest.php` — channel broadcast dan ketiadaan channel admin.

Hasil penuh terakhir: **191 tes lulus, 1.960 assertion** (`php artisan test`, 6 Desember 2026).

## 10. Batasan

- Tidak ada konselor, balasan konselor, atau penugasan nyata.
- Tidak ada notifikasi lintas pengguna atas pesan baru.
- Belum ada paginasi riwayat pesan panjang.
- Broadcast memakai `ShouldBroadcastNow` (sinkron). Untuk beban produksi, pertimbangkan queue worker.
- Uji end-to-end dua browser dengan Reverb belum dijalankan pada sesi ini; event dan otorisasi diuji otomatis.
