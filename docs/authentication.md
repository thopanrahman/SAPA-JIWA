# Autentikasi dan Otorisasi SAPA JIWA V2

Dokumen ini menjelaskan perilaku autentikasi V2 yang benar-benar diterapkan di kode. Untuk keputusan lingkup, lihat [`V2-SCOPE.md`](V2-SCOPE.md).

## 1. Role

| Role | Label | Hak akses |
|---|---|---|
| `student` | Siswa | Semua halaman dan fitur V2 |
| `teacher` | Guru | Semua halaman dan fitur V2 |

- Role hanya identitas akun. Tidak ada halaman, fitur, atau hak istimewa khusus salah satu role.
- Role tidak diterima dari formulir profil dan tidak dapat diubah pengguna.
- `users_role_check` di PostgreSQL hanya mengizinkan `student` dan `teacher`.
- `ROLE_COUNSELOR` dan `ROLE_SYSTEM_ADMIN` tetap ada sebagai konstanta historis, tetapi tidak dapat dipakai membuat akun; `isCounselor()` dan `isSystemAdmin()` selalu `false`.
- Middleware `role:*` masih tersedia untuk kompatibilitas kode lama, tetapi tidak membatasi route V2.

## 2. Registrasi

`GET/POST /register` hanya untuk tamu dan dibatasi 5 permintaan/menit.

Field yang diterima:

- `name` — wajib, maksimal 150 karakter.
- `email` — wajib, format email, maksimal 255 karakter, di-`trim` dan diubah ke huruf kecil.
- `role` — wajib, hanya `student` atau `teacher`.
- `password` — minimal 15 karakter, maksimal 72 byte.
- `password_confirmation` — wajib sama.

Perilaku:

- Email unik secara case-insensitive melalui indeks `users_email_lower_unique`; validasi aplikasi juga memakai email yang sudah dinormalisasi.
- Password disimpan dengan cast `hashed` Laravel (bcrypt).
- `email_verified_at` diisi `null`; pengguna **tidak** langsung login.
- Setelah akun dibuat, sistem mengirim tautan verifikasi dan mengarahkan ke `verification.notice`.
- Audit `auth.registered` mencatat role, tanpa password atau isi data sensitif.

## 3. Login dan logout

`GET/POST /login` hanya untuk tamu; POST dibatasi 10 permintaan/menit ditambah throttle kegagalan per email + IP.

Alur login:

1. Email dinormalisasi ke huruf kecil.
2. Validasi hanya meminta `email` dan `password`.
3. Akun nonaktif dan kredensial salah memakai pesan generik `Email atau password tidak sesuai.`
4. Role tidak pernah dibaca dari input; setelah kredensial valid, role diambil dari database.
5. Akun dengan email belum terverifikasi langsung di-logout dan diarahkan ke halaman verifikasi.
6. Login berhasil meregenerasi session ID, mencatat `auth.login_at` dan `auth.last_activity`, memperbarui `last_seen_at`, dan menulis audit `auth.login`.
7. Pengguna diarahkan ke `dashboard` atau URL yang sebelumnya dituju.

Logout:

- `POST /logout`, hanya untuk pengguna terautentikasi.
- Memvalidasi CSRF, menulis audit `auth.logout`, menghapus autentikasi, menginvalidasi sesi, dan meregenerasi token.

## 4. Verifikasi email

| Method | URI | Nama route | Keterangan |
|---|---|---|---|
| GET | `/email/verify` | `verification.notice` | Halaman pemberitahuan, dapat dibuka tanpa login |
| GET | `/email/verify/{id}/{hash}` | `verification.verify` | Signed URL Laravel |
| POST | `/email/verification-notification` | `verification.send` | Kirim ulang, throttle 3/menit + 10/jam per email/IP |

- Tautan memakai `signed` middleware dan hash email, sehingga tidak dapat dipalsukan.
- Verifikasi berhasil: jika pengguna sedang login sebagai akun tersebut, diarahkan ke dashboard; jika tidak, diarahkan ke login dengan pesan sukses.
- Pengguna yang belum terverifikasi tidak dapat membuka route dengan middleware `verified`.
- Pesan kirim ulang membedakan email tidak ditemukan, sudah terverifikasi, dan berhasil dikirim.
- Di lokal `MAIL_MAILER=log`; tautan tercatat di `storage/logs/laravel.log`.

## 5. Reset dan ganti password

Reset:

- `GET/POST /forgot-password` — respons selalu generik, baik email terdaftar maupun tidak.
- `GET /reset-password/{token}` dan `POST /reset-password`.
- Token sekali pakai, berlaku 60 menit, throttle 6/menit.
- Setelah reset, semua sesi lama pengguna dihapus dan audit `password.reset` ditulis.
- Pengguna diarahkan ke login; reset tidak otomatis memasukkan pengguna.

Ganti password:

- `GET/POST /password/change` untuk pengguna login.
- Memverifikasi password saat ini, menerapkan aturan 15 karakter/72 byte, meregenerasi sesi, dan mencatat audit.
- Middleware `password.changed` tetap ada untuk kompatibilitas akun lama dengan `must_change_password = true`, tetapi registrasi V2 selalu mengisi `false`.

## 6. Sesi dan cookie

- Idle timeout mengikuti `SESSION_LIFETIME` (default 30 menit).
- Batas absolut 12 jam untuk `student` dan `teacher`.
- Session ID diregenerasi saat login dan ganti password.
- Cookie `HttpOnly`, `SameSite=Lax`, dan terenkripsi Laravel.
- Produksi wajib HTTPS dan `SESSION_SECURE_COOKIE=true`.
- Timeout menginvalidasi sesi dan mengarahkan ke login dengan alasan yang jelas.

## 7. Persetujuan privasi

- Route: `GET/POST /privasi`.
- Versi kebijakan dari `config('sapa.privacy_policy_version')` (default `1.0`).
- Tanpa persetujuan versi aktif, middleware `privacy.consent` mengarahkan pengguna ke halaman privasi.
- Persetujuan disimpan di `privacy_consents`, unik per `user_id` + `policy_version`.
- Audit `privacy.consent.accepted` ditulis tanpa isi data pribadi.
- Halaman form cerita menambahkan penjelasan privasi kontekstual sebelum cerita pertama. Panel ini informatif dan bukan persetujuan baru; persetujuan tetap memakai mekanisme di atas.

## 8. Middleware area terautentikasi

Urutan: `auth` → `verified` → `password.changed` → `privacy.consent`.

Tidak ada middleware role pada route V2. Semua pengguna terverifikasi yang sudah menyetujui privasi memakai area yang sama.

## 9. Otorisasi resource

| Policy | Aturan V2 |
|---|---|
| `ComplaintPolicy` | Hanya pemilik keluhan yang dapat melihat/menyembunyikan |
| `ConversationPolicy` | Hanya pemilik percakapan yang dapat melihat/mengirim/menyembunyikan |
| `MessagePolicy` | Hanya pemilik percakapan yang dapat melihat pesan; hanya pengirim yang dapat mengedit/menyembunyikan pesannya |
| `AttachmentPolicy` | Hanya pemilik pesan induk yang dapat mengunduh/menyembunyikan |
| `AnnouncementPolicy` | Semua pengguna terautentikasi dapat membaca pengumuman terbit; draf ditolak |
| `NotificationPolicy` | Hanya pemilik notifikasi |

Pemeriksaan dilakukan di server. Mengganti ID resource pada URL tidak membuka akses pengguna lain.

## 10. Throttle yang relevan

| Aksi | Batas |
|---|---|
| Login | 10/menit + throttle kegagalan per email/IP |
| Registrasi | 5/menit |
| Kirim ulang verifikasi | 3/menit, 10/jam per email/IP |
| Lupa/reset password | 6/menit |
| Ganti password | 6/menit |
| Kirim/edit pesan | 30/menit per pengguna |
| Unggah lampiran | 15/menit per pengguna |
| Unduh lampiran | 60/menit per pengguna |
| Kirim keluhan | 10 per 5 menit per pengguna |
| Lapor kendala | 10 per 5 menit |

## 11. Audit

Event autentikasi yang dicatat:

- `auth.registered`
- `auth.login`
- `auth.logout`
- `auth.login_failed`
- `auth.lockout`
- `email.verified`
- `email.verification_resent`
- `password.reset`
- `password.changed`
- `privacy.consent.accepted`

Audit tidak memuat password, token, isi keluhan, atau isi pesan.

## 12. Pengujian

Berkas terkait:

- `tests/Feature/Auth/AuthenticationTest.php`
- `tests/Feature/Auth/StudentRegistrationTest.php`
- `tests/Feature/Auth/EmailVerificationTest.php`
- `tests/Feature/Auth/PasswordResetTest.php`
- `tests/Feature/Auth/PasswordSecurityTest.php`
- `tests/Feature/Auth/PrivacyConsentTest.php`
- `tests/Feature/Auth/RoleAccessTest.php`
- `tests/Feature/Authorization/PolicyTest.php`
- `tests/Feature/Security/SessionTimeoutTest.php`

Hasil penuh terakhir: **191 tes lulus, 1.960 assertion** (`php artisan test`, 6 Desember 2026).

## 13. Batasan

- Belum ada 2FA, “ingat saya”, atau manajemen sesi per perangkat.
- Email produksi belum dikonfigurasi; lokal memakai `MAIL_MAILER=log`.
- Belum ada halaman admin untuk membuat/menonaktifkan akun. Akun nonaktif tetap ditolak saat login.
- Uji end-to-end email nyata dan UAT sekolah belum dilakukan.
