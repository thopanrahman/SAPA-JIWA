# Registrasi Pengguna SAPA JIWA V2

Dokumen ini menggantikan alur registrasi V1 berbasis NIS + kode aktivasi. V2 memakai registrasi mandiri dengan nama lengkap, email, role, dan password.

## 1. Alur

`GET /register` menampilkan formulir. `POST /register` hanya dapat diakses tamu dan dibatasi 5 permintaan/menit.

Langkah server:

1. `email` di-`trim` dan diubah ke huruf kecil.
2. Validasi `name`, `email`, `role`, `password`, dan `password_confirmation`.
3. Pastikan email belum dipakai (case-insensitive).
4. Buat `users` dengan `email_verified_at = null`, `must_change_password = false`, dan `is_active = true`.
5. Kirim notifikasi verifikasi email.
6. Catat audit `auth.registered`.
7. Arahkan ke `verification.notice` dengan email yang didaftarkan.

Pengguna **tidak** otomatis login setelah registrasi. Login hanya dapat dilakukan setelah email diverifikasi.

## 2. Field dan aturan

| Field | Aturan |
|---|---|
| `name` | Wajib, string, maksimal 150 karakter |
| `email` | Wajib, format email, maksimal 255 karakter, lowercase, unik |
| `role` | Wajib, hanya `student` atau `teacher` |
| `password` | Minimal 15 karakter, maksimal 72 byte |
| `password_confirmation` | Wajib sama dengan password |

Catatan:

- Role adalah identitas, bukan hak istimewa. Kedua role memakai halaman dan fitur yang sama.
- Role tidak dapat diubah dari halaman profil.
- Password disimpan sebagai hash Laravel; password asli tidak pernah disimpan atau dicatat.
- Email unik dijaga aplikasi dan indeks database `users_email_lower_unique`.
- Database juga memiliki `users_role_check` yang menolak role selain `student`/`teacher`.

## 3. Verifikasi email

- Tautan verifikasi memakai signed URL Laravel dan hash email.
- Halaman verifikasi dapat dibuka tanpa login.
- Pengguna yang sudah verifikasi diarahkan ke login (atau dashboard bila sedang login sebagai akun tersebut).
- Kirim ulang tersedia di halaman verifikasi dengan throttle 3/menit dan 10/jam per email/IP.
- Pengguna yang belum terverifikasi tidak dapat membuka area aplikasi.

Rincian ada di [`authentication.md`](authentication.md).

## 4. Hubungan dengan roster

V2 tidak memakai NIS, kode aktivasi, impor roster, atau pengelolaan kelas untuk registrasi.

Tabel `classes`, `student_rosters`, `student_class_histories`, `activation_codes`, dan `activation_code_usages` masih ada karena kompatibilitas skema V1. Data roster dapat ditampilkan sebagai informasi akun bila `student_rosters.user_id` tertaut, tetapi:

- tidak ada route V2 untuk mengelola kelas/roster;
- tidak ada route V2 untuk membuat atau mencabut kode aktivasi;
- registrasi tidak mencari roster dan tidak mengunci kode;
- akun `teacher` juga tidak memerlukan roster.

## 5. Akun demo

Seeder sintetis V2 membuat:

| Peran | Email | Password |
|---|---|---|
| Guru | `guru.contoh@sapa-jiwa.test` | `DemoPassword!2026` |
| Siswa | `siswa.satu@sapa-jiwa.test` | `DemoPassword!2026` |
| Siswa | `siswa.dua@sapa-jiwa.test` | `DemoPassword!2026` |
| Siswa | `siswa.tiga@sapa-jiwa.test` | `DemoPassword!2026` |

Seeder tidak membuat akun Guru BK, admin, assignment, atau kode aktivasi. Seeder dilewati bila email `guru.contoh@sapa-jiwa.test` sudah ada.

## 6. Audit

- `auth.registered` — role akun, tanpa password.
- `email.verified` — saat verifikasi berhasil.
- `email.verification_resent` — saat tautan dikirim ulang.

## 7. Pengujian

```powershell
php artisan test tests/Feature/Auth/StudentRegistrationTest.php
```

Pengujian mencakup:

- registrasi kedua role;
- normalisasi email dan penolakan duplikat case-insensitive;
- password kurang dari 15 karakter dan lebih dari 72 byte;
- role di luar `student`/`teacher` ditolak;
- akun baru belum terverifikasi dan tidak otomatis login;
- email verifikasi terkirim;
- akses area aplikasi ditolak sebelum verifikasi.

Hasil penuh terakhir: **191 tes lulus, 1.960 assertion**.

## 8. Batasan

- Belum ada undangan akun atau verifikasi domain sekolah.
- Belum ada pengelolaan akun oleh admin di UI V2.
- Email produksi belum dikonfigurasi; lokal memakai `MAIL_MAILER=log`.
- Kebijakan email sekolah (mis. wajib domain tertentu) belum diterapkan.
