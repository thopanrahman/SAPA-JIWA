# Percakapan, Penugasan Guru BK, dan Chat Real-time (Tahap 7–8)

- Lingkup: ruang percakapan permanen, pemilihan/pergantian Guru BK, riwayat penugasan, batas akses pesan, pesan real-time, read/unread, edit, sembunyikan per akun, dan lampiran privat.
- Sumber aturan: `PRD.md` bagian 6, 7, 9, 15; `docs/design.md` bagian 6, 8, 9, 10.

## 1. Ruang percakapan

- Satu siswa memiliki **satu** `conversations` (unik pada `student_user_id`), dibuat otomatis saat keluhan pertama dikirim.
- Percakapan tidak memiliki status dan tidak dapat ditutup.
- Siswa membuka `/siswa/percakapan`; jika belum ada percakapan, diarahkan untuk mengirim keluhan pertama.

## 2. Pemilihan dan pergantian Guru BK

- Siswa memilih Guru BK saat pertama membuka chat (`POST /siswa/percakapan/guru-bk`).
- Pergantian dilakukan dengan formulir yang sama; tidak memerlukan persetujuan Guru BK.
- `AssignmentService` menjalankan transaksi:
  1. kunci baris percakapan;
  2. tutup assignment aktif (`ended_at`);
  3. buat assignment baru (`assigned_at`, `assigned_by`).
- Database menolak periode tumpang tindih (exclusion constraint) dan assignment aktif ganda (partial unique index).
- Batas waktu dihitung pada presisi detik; perpindahan pada detik yang sama digeser satu detik agar `ended_at > assigned_at` terpenuhi.

## 3. Batas akses pesan

| Aktor | Hak |
|---|---|
| Siswa | Seluruh pesan pada percakapannya |
| Guru BK | Hanya pesan pada assignment miliknya (semua periode miliknya) |
| Guru BK baru | Semua keluhan lama; **tidak** pesan sebelum penugasannya |
| Guru BK lama | Pesan selama periodenya; **tidak** pesan setelah berakhir |
| Pengelola | Policy mengizinkan akses operasional; belum ada antarmuka |

Ditegakkan oleh `ConversationPolicy`, `MessagePolicy`, `TimelineService`, dan channel broadcast yang memakai policy yang sama.

## 4. Pesan dasar

- `POST /pesan/{conversation}` — isi wajib, maks 5.000 karakter.
- Setiap pesan menyimpan `assignment_id` aktif saat dikirim; tanpa assignment aktif, pengiriman ditolak (403).
- `is_urgent` hanya dihormati untuk pengirim siswa.
- `PATCH /pesan/{message}` — hanya pengirim; mengisi `edited_at` dan menampilkan penanda "Diedit".
- `POST /pesan/{message}/sembunyikan` — menyembunyikan dari tampilan akun sendiri (`message_visibilities`), bukan penghapusan global. Daftar pesan tersembunyi tersedia untuk ditampilkan kembali.

## 5. Real-time (Reverb + Echo)

- Backend: `laravel/reverb`, `BROADCAST_CONNECTION=reverb`.
- Frontend: `laravel-echo` + `pusher-js`, diinisialisasi di `resources/js/echo.js` memakai `VITE_REVERB_*`.
- Event (semua `ShouldBroadcastNow` pada channel privat `conversation.{id}`):
  - `MessageSent` → `message.sent`
  - `MessageUpdated` → `message.updated`
  - `MessageRead` → `message.read` (hanya membawa id pembaca, bukan isi pesan)
- Channel `online.{id}` dipakai untuk indikator online (presence) dan mengembalikan id, nama, role.
- Otorisasi channel di `routes/channels.php` memakai `ConversationPolicy` yang sama dengan HTTP.
- `resources/js/chat.js` (Alpine `chatRoom`) mengirim pesan via `fetch`, menambahkan pesan masuk tanpa reload, memperbarui tanda edit/terbaca, dan menampilkan jumlah pengguna online. Semua teks dimasukkan dengan `textContent` (aman XSS).
- Pesan selalu disimpan lebih dulu; WebSocket hanya jalur pengantaran. Jika pengguna offline, pesan tersedia saat halaman dibuka kembali.

Menjalankan real-time:

```powershell
# terminal 1
C:\laragon\bin\php\php-8.4.24-Win32-vs17-x64\php.exe artisan reverb:start

# terminal 2
C:\laragon\bin\php\php-8.4.24-Win32-vs17-x64\php.exe artisan serve

# terminal 3
npm run dev
```

## 6. Read/unread

- Membuka percakapan menandai pesan yang ditujukan kepada pengguna sebagai `read_at` (query terbatas pada assignment milik Guru BK).
- `MessageRead` disiarkan agar pengirim melihat tanda "Dibaca".
- Daftar percakapan Guru BK menampilkan jumlah pesan belum dibaca per siswa.

## 7. Lampiran

- Dikirim bersama pesan (`multipart/form-data`, `attachments[]`).
- Batas: maks 5 berkas, 10 MB/berkas, 50 MB total.
- Ekstensi diizinkan: pdf, jpg/jpeg, png, gif, webp, doc/docx, xls/xlsx, ppt/pptx, txt, csv, zip.
- Validasi: ekstensi, MIME terdeteksi (`finfo`), signature dasar (header `%PDF-`, `PK` untuk arsip/OOXML, `getimagesize` untuk gambar).
- Disimpan di disk privat `storage/app/private/attachments/YYYY/MM` dengan nama acak; tidak ada URL publik permanen.
- Unduhan: `GET /lampiran/{attachment}` dengan policy yang sama seperti pesan induk; hanya berkas berstatus `clean` yang dapat diunduh.
- Penyembunyian lampiran per akun: `POST /lampiran/{attachment}/sembunyikan`.
- **Batasan keamanan penting:** pemindaian malware (mis. ClamAV) **belum** diintegrasikan. Status `scan_status` diisi `clean` setelah validasi signature. Pemindaian malware dan karantina sesungguhnya wajib ditambahkan sebelum produksi.

## 8. Audit

`assignment.created`, `assignment.ended`. Isi pesan dan lampiran tidak pernah ditulis ke log atau audit.

## 9. Route

| Method | URI | Nama |
|---|---|---|
| GET | `/siswa/percakapan` | `student.conversation.show` |
| POST | `/siswa/percakapan/guru-bk` | `student.conversation.assign` |
| GET | `/counselor/percakapan` | `counselor.conversations.index` |
| GET | `/counselor/percakapan/{conversation}` | `counselor.conversations.show` |
| POST | `/pesan/{conversation}` | `messages.store` |
| PATCH | `/pesan/{message}` | `messages.update` |
| POST | `/pesan/{message}/sembunyikan` | `messages.hide` |
| GET | `/lampiran/{attachment}` | `attachments.download` |
| POST | `/lampiran/{attachment}/sembunyikan` | `attachments.hide` |

## 10. Pengujian

```powershell
php artisan test --filter 'AssignmentTest|MessageAccessTest|RealtimeAndAttachmentTest'
```

Berkas uji:

- `tests/Feature/Chat/AssignmentTest.php` — pemilihan/pergantian, batas akses lama/baru, larangan kirim.
- `tests/Feature/Chat/MessageAccessTest.php` — simpan pesan dengan assignment, edit, sembunyikan, read.
- `tests/Feature/Chat/RealtimeAndAttachmentTest.php` — event broadcast, lampiran valid/invalid, unduhan terotorisasi, karantina.

Uji manual real-time: buka dua browser (siswa dan Guru BK) pada percakapan yang sama, kirim pesan dari salah satu; pesan muncul tanpa reload dan indikator online berubah.

## 11. Batasan tahap ini

- Notifikasi prioritas dan pengumuman belum dibuat (tahap berikutnya).
- Belum ada pemindaian malware, rate limit per pesan, atau paginasi riwayat pesan panjang.
- Belum ada lampiran pada keluhan (sesuai PRD, lampiran hanya pada pesan).
- Broadcast memakai `ShouldBroadcastNow` (sinkron). Untuk beban produksi, pertimbangkan queue + worker.
