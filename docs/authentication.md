# Autentikasi dan Otorisasi SAPA JIWA (Tahap 4)

- Lingkup: login/logout tiga role, middleware, policy, keamanan sesi dan password, verifikasi email, reset password, kewajiban ganti password awal, persetujuan privasi.
- Belum termasuk: registrasi siswa (kode aktivasi), fitur keluhan/chat, dashboard bisnis.
- Sumber aturan: `PRD.md`, `docs/design.md` bagian keamanan, `AGENTS.md`.

## 1. Alur autentikasi

1. Pengguna membuka `/login` dan mengirim email + password.
2. Sistem menolak akun nonaktif dan selalu memakai pesan generik `Email atau password tidak sesuai.`
3. Setelah berhasil: **session ID dirotasi** (cegah session fixation), `auth.login_at` dan `auth.last_activity` dicatat, `last_seen_at` diperbarui, dan aktivitas `auth.login` ditulis ke audit log.
4. Pengguna diarahkan ke `/dashboard`, lalu diteruskan sesuai role.
5. Logout menghapus sesi, memvalidasi ulang CSRF token, dan menulis audit `auth.logout`.

## 2. Role dan middleware

| Alias | Kelas | Fungsi |
|---|---|---|
| `role:counselor` | `EnsureUserHasRole` | Menolak role yang tidak disebut dengan HTTP 403 |
| `password.changed` | `EnsurePasswordChanged` | Memaksa akun dengan `must_change_password` ke `/password/change` |
| `privacy.consent` | `EnsurePrivacyConsented` | Memaksa persetujuan kebijakan versi aktif |
| — | `EnforceSessionTimeout` | Idle 30 menit + batas absolut per role (dipasang di grup `web`) |

Urutan pada area terproteksi: `auth` → `verified` → `password.changed` → `privacy.consent` → `role:*`.

| Area | Prefix | Role |
|---|---|---|
| Siswa | `/siswa` | `student` |
| Guru BK | `/counselor` | `counselor` |
| Pengelola | `/admin` | `system_admin` |

## 3. Policy

| Policy | Aturan inti |
|---|---|
| `UserPolicy` | Pengelola melihat semua akun; pengguna hanya akunnya sendiri; hanya Pengelola membuat akun |
| `StudentRosterPolicy` | Pengelola mengubah; Guru BK membaca; siswa hanya roster miliknya |
| `ComplaintPolicy` | Guru BK membaca semua keluhan; siswa hanya miliknya; **tidak ada** izin ubah/hapus |
| `ConversationPolicy` | Guru BK hanya percakapan yang pernah ditugaskan; kirim pesan hanya saat assignment aktif |
| `MessagePolicy` | Akses dihitung dari **assignment pesan**: Guru BK baru tidak membaca pesan lama, Guru BK lama tidak membaca pesan setelah assignment berakhir; hanya pengirim yang boleh mengedit |

Policy ditemukan otomatis oleh Laravel (`App\Models\X` ↔ `App\Policies\XPolicy`).

## 4. Keamanan sesi dan cookie

- `SESSION_LIFETIME=30` (idle 30 menit, sesuai PRD).
- Batas absolut: siswa & Guru BK 12 jam, Pengelola 8 jam (`config/sapa.php`).
- Cookie: `HttpOnly`, `SameSite=Lax`, terenkripsi Laravel. Untuk produksi wajib `SESSION_SECURE_COOKIE=true` + HTTPS.
- Session ID dirotasi saat login dan saat ganti password.
- Ganti password dan reset password menghapus sesi lain milik pengguna.
- Konfigurasi DB: `DB_TIMEZONE=UTC` agar timestamp `timestamptz` tidak bergeser.

## 5. Password

- Minimal **15 karakter**, tanpa komposisi wajib (frasa diizinkan).
- Maksimum **72 byte** (batas bcrypt); input lebih panjang ditolak, tidak dipotong diam-diam.
- Hash bcrypt (cast `hashed`), `BCRYPT_ROUNDS=12`.
- Pengecekan password bocor (HaveIBeenPwned) tidak diaktifkan karena kebutuhan jaringan; dapat ditambahkan sebelum produksi.

## 6. Verifikasi email

- `User` mengimplementasikan `MustVerifyEmail`.
- Rute: `/email/verify`, `/email/verify/{id}/{hash}` (bertanda tangan), `POST /email/verification-notification` (throttle 6/menit).
- Selama email belum terverifikasi, area terproteksi dialihkan ke halaman verifikasi.
- Di lokal, `MAIL_MAILER=log`, jadi tautan verifikasi dan reset tercatat di `storage/logs/laravel.log`.

## 7. Reset password

- `/forgot-password` selalu memberi respons sama, baik email terdaftar maupun tidak (cegah enumerasi akun).
- Token sekali pakai dari `password_reset_tokens`, berlaku 60 menit, throttle 60 detik.
- Setelah reset: password diperbarui, `must_change_password` dimatikan, sesi lama dihapus, audit `password.reset` ditulis.

## 8. Kewajiban ganti password awal

- Akun Guru BK yang dibuat Pengelola (`POST /admin/users`) dibuat dengan `must_change_password = true`.
- Middleware `password.changed` mengalihkan ke `/password/change` sebelum halaman lain dapat dibuka.
- Setelah berhasil, `must_change_password = false`; sesi lain diputus.

## 9. Persetujuan privasi

- Versi kebijakan: `config('sapa.privacy_policy_version')` (default `1.0`, env `SAPA_PRIVACY_VERSION`).
- Tanpa persetujuan versi aktif, pengguna dialihkan ke `/privasi`.
- Persetujuan disimpan di `privacy_consents` (unik per `user_id` + `policy_version`) dan dicatat sebagai audit `privacy.consent.accepted`.
- Menaikkan versi kebijakan memaksa persetujuan ulang.

## 10. Audit yang dicatat

`auth.login`, `auth.logout`, `password.changed`, `password.reset`, `email.verified`, `privacy.consent.accepted`, `user.created`, `user.activated`, `user.deactivated`.

Audit **tidak** memuat password, isi keluhan, atau isi chat.

## 11. Batasan yang diketahui

- Belum ada registrasi mandiri siswa, 2FA, "ingat saya", maupun manajemen sesi per perangkat.
- Halaman Pengelola baru mencakup daftar akun, detail akun, pembuatan akun Guru BK, dan aktivasi/nonaktivasi.
- Rate limit login memakai cache; pada produksi gunakan cache bersama (Redis/database) agar konsisten antar-proses.

## 12. Pengujian

```powershell
php artisan test
```

Berkas uji terkait:

- `tests/Feature/Auth/AuthenticationTest.php`
- `tests/Feature/Auth/RoleAccessTest.php`
- `tests/Feature/Auth/PasswordSecurityTest.php`
- `tests/Feature/Auth/PasswordResetTest.php`
- `tests/Feature/Auth/EmailVerificationTest.php`
- `tests/Feature/Auth/PrivacyConsentTest.php`
- `tests/Feature/Security/SessionTimeoutTest.php`
- `tests/Feature/Security/LoginThrottleTest.php`
- `tests/Feature/Authorization/PolicyTest.php`
