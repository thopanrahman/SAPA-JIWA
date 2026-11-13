# Data Siswa, Kode Aktivasi, dan Registrasi (Tahap 5)

- Lingkup: pengelolaan kelas, impor roster CSV/XLSX, kode aktivasi kelas oleh Guru BK, registrasi siswa dengan NIS + kode, verifikasi email.
- Belum termasuk: keluhan dan chat (tahap berikutnya).
- Sumber aturan: `PRD.md` bagian 8 dan 12, `docs/design.md` bagian 7.

## 1. Pengelolaan kelas

- Hanya **Pengelola Sistem** (`/admin/classes`) yang dapat menambah dan mengubah kelas.
- Kombinasi `class_name` + `academic_year` unik.
- Kelas dapat dinonaktifkan (`is_active`); kelas nonaktif tidak muncul pada pilihan pembuatan kode.

## 2. Impor roster

Alur: unggah → **pratinjau** → konfirmasi.

1. `GET /admin/rosters/import` — formulir unggah (CSV/XLS/XLSX, maksimal 5 MB).
2. `POST /admin/rosters/import/preview` — berkas dibaca, divalidasi, hasil disimpan sementara di sesi, lalu ditampilkan per baris.
3. `POST /admin/rosters/import/confirm` — hanya baris valid yang disimpan.

Format kolom (baris pertama = header):

| Kolom | Wajib | Keterangan |
|---|---|---|
| `nis` | ya | unik, maksimal 30 karakter |
| `student_name` | ya | maksimal 150 karakter |
| `class_name` | ya | harus cocok dengan kelas yang sudah dibuat |
| `academic_year` | ya | mis. `2026/2027` |
| `student_status` | tidak | `active` (default), `inactive`, `graduated` |

Sifat impor:

- **Upsert**: NIS baru dibuat, NIS lama diperbarui (nama, status, kelas).
- **Tidak menghapus** roster, akun, atau riwayat yang tidak ada di berkas.
- Perpindahan kelas menutup riwayat lama (`ended_at`) dan membuka riwayat baru dengan `source = impor-roster`.
- Baris bermasalah (kolom kosong, kelas tidak ditemukan, NIS ganda di berkas) ditampilkan sebagai daftar kesalahan dan tidak disimpan.
- Duplikat NIS di dalam berkas: baris pertama dipakai, baris berikutnya dilaporkan.

Pembacaan XLSX memakai `phpoffice/phpspreadsheet`; CSV memakai pembaca bawaan dengan deteksi pemisah `,` atau `;` dan dukungan BOM.

## 3. Kode aktivasi (Guru BK)

- `/counselor/activation-codes` — daftar, detail, dan pencabutan.
- `/counselor/activation-codes/create` — pilih kelas; hanya kelas yang masih memiliki siswa aktif tanpa akun.
- Saat dibuat (`ActivationCodeService::generate`):
  - transaksi + `SELECT ... FOR UPDATE` pada baris kelas;
  - kuota `max_uses` = jumlah siswa **aktif** kelas yang belum memiliki akun;
  - masa berlaku **7 hari** (`config('sapa.activation_code.ttl_days')`);
  - kode aktif lama di kelas yang sama dicabut otomatis;
  - yang disimpan hanya **hash bcrypt**; plaintext dikembalikan sekali untuk ditampilkan di halaman detail.
- Format kode: 12 karakter dari alfabet tanpa huruf/angka ambigu, dikelompokkan `XXXX-XXXX-XXXX`. Input dinormalisasi (huruf besar, tanpa tanda hubung) sebelum dicocokkan.
- Satu kode aktif per kelas ditegakkan juga oleh partial unique index database.
- Pencabutan manual mencatat `revocation_reason` dan audit `activation_code.revoked`.

## 4. Registrasi siswa

`GET/POST /register` (hanya tamu, throttle 5 permintaan/menit).

Langkah `StudentRegistrationService::register` dalam satu transaksi:

1. Cari roster berdasarkan NIS dengan `lockForUpdate`.
2. Tolak bila roster tidak ada, status bukan `active`, atau sudah memiliki akun.
3. Tolak bila email sudah dipakai.
4. Cari kode aktif milik **kelas roster** dan cocokkan dengan `Hash::check`.
5. Kunci baris kode, tolak bila kuota habis.
6. Buat akun siswa (`email_verified_at = null`), hubungkan `student_rosters.user_id`, naikkan `used_count`, catat `activation_code_usages`.
7. Tulis audit `student.registered`, lalu kirim email verifikasi dan login otomatis.

Pesan kesalahan identitas dibuat generik (`NIS tidak dapat didaftarkan...`) agar tidak membocorkan keberadaan NIS. Kode kedaluwarsa, dicabut, atau kelas tidak cocok memakai pesan yang sama: `Kode aktivasi tidak valid atau sudah tidak berlaku.`

Aturan tambahan yang dijamin database:

- `student_rosters.user_id` unik → satu roster satu akun.
- `activation_code_usages.student_roster_id` unik → satu roster satu pemakaian kode.
- `activation_codes.used_count <= max_uses` (CHECK).

## 5. Verifikasi email

- Setelah registrasi, pengguna otomatis login dan diarahkan ke `/email/verify`.
- Selama belum terverifikasi, area terproteksi dialihkan ke halaman verifikasi.
- Tautan verifikasi bertanda tangan; pada lingkungan lokal dikirim lewat `MAIL_MAILER=log` sehingga tercatat di `storage/logs/laravel.log`.

## 6. Audit

`class.created`, `class.updated`, `roster.created`, `roster.imported`, `activation_code.created`, `activation_code.revoked`, `student.registered`.

## 7. Pengujian

```powershell
php artisan test --filter 'ClassManagementTest|RosterImportTest|ActivationCodeTest|StudentRegistrationTest'
```

Berkas uji: `tests/Feature/Admin/ClassManagementTest.php`, `RosterImportTest.php`, `tests/Feature/Counselor/ActivationCodeTest.php`, `tests/Feature/Auth/StudentRegistrationTest.php`.

## 8. Batasan

- Belum ada unduhan templat CSV, ekspor roster, atau validasi format NIS khusus sekolah (panjang/format ditentukan sekolah).
- Impor tidak menghapus atau menonaktifkan siswa yang hilang dari berkas.
- Belum ada pengelolaan akun siswa oleh Pengelola (reset, nonaktif) di luar alur registrasi.
