# Audit Keamanan Production

Audit ini bersifat **statis** (membaca kode, konfigurasi, rute) dan memakai test suite yang sudah ada. Tidak ada penetration test terhadap server eksternal. Server target belum tersedia, sehingga tidak ada temuan yang membuktikan perilaku pada server.

Status yang dipakai: `READY`, `BLOCKED`, `NOT VERIFIED`, `NOT APPLICABLE`.

## 1. Transport dan header

| Butir | Bukti | Status |
| --- | --- | --- |
| HTTPS wajib | Belum ada HTTPS pada konfigurasi Nginx yang tersedia; pengalihan HTTP→HTTPS belum ditulis | **BLOCKED** — lihat `02-kompatibilitas-runtime.md` K-04 |
| HSTS | `app/Http/Middleware/SecurityHeaders.php` mengirim `Strict-Transport-Security` bila `app()->isProduction()` dan `$request->isSecure()` | READY secara kode; NOT VERIFIED pada server |
| `X-Content-Type-Options: nosniff` | Middleware yang sama, berlaku untuk semua respons web | READY |
| `X-Frame-Options: DENY` | Middleware yang sama | READY |
| `Referrer-Policy` | `strict-origin-when-cross-origin` | READY |
| `Permissions-Policy` | `camera=(), microphone=(), geolocation=()` | READY |
| Content-Security-Policy | Belum ada; disebut sebagai pekerjaan deployment pada komentar middleware | **BLOCKED** untuk rilis jaringan luas; risiko sedang karena aset dilayani sendiri |
| Deteksi skema di balik Nginx | `fastcgi_param HTTPS` belum ada pada contoh konfigurasi | **BLOCKED** — lihat K-05 |

## 2. Autentikasi dan sesi

| Butir | Bukti | Status |
| --- | --- | --- |
| Password hashing | `BCRYPT_ROUNDS` pada `.env.example`; Laravel default bcrypt | READY |
| Kebijakan password | `config/sapa.php`: minimum 15 karakter, batas 72 byte, input lebih panjang ditolak | READY |
| Session driver | `database`, bukan cookie mentah | READY |
| Session encryption | `SESSION_ENCRYPT=true` disarankan pada `deploy/env.production.example`; lokal masih `false` | READY untuk acuan produksi; NOT VERIFIED di server |
| Cookie `Secure` | `SESSION_SECURE_COOKIE=true` ada di contoh produksi, tidak ada di `.env.example` | **BLOCKED** bila `.env.example` dipakai sebagai acuan (K-02) |
| Cookie `httpOnly` | `SESSION_HTTP_ONLY` default `true` | READY |
| Cookie `sameSite` | `lax` | READY |
| Batas umur sesi absolut | `config/sapa.php` → `session_absolute_lifetime`: siswa 12 jam, Guru BK 12 jam, Pengelola 8 jam; ditegakkan `EnforceSessionTimeout` | READY |
| Idle timeout | `SESSION_LIFETIME=30` menit | READY |
| CSRF | Grup middleware `web` standar Laravel | READY |
| Rate limit login | `throttle:10,1` pada `POST /login` ditambah penguncian progresif `config/sapa.php` → 5 percobaan/menit, kunci 15/30/60 menit (`App\Services\LoginThrottle`) | READY |
| Rate limit registrasi | `throttle:5,1` | READY |
| Rate limit reset password | `throttle:6,1` pada permintaan dan penyimpanan password baru | READY |
| Verifikasi email | Rute bertanda tangan (`signed`) | READY |
| Debug mode | `.env` lokal `APP_DEBUG=true`; contoh produksi `false` | READY secara acuan; **BLOCKED** bila produksi memakai `.env` lokal |

## 3. Otorisasi dan pencegahan IDOR

| Butir | Bukti | Status |
| --- | --- | --- |
| Pemisahan peran | Alias middleware `role`, dipakai pada grup rute `role:system_admin`, `role:counselor`, `role:student` | READY |
| Persetujuan privasi | `EnsurePrivacyConsented` | READY |
| Wajib ganti password awal | `EnsurePasswordChanged` | READY |
| Policy per objek | 10 policy: ActivationCode, Announcement, Attachment, Complaint, Conversation, Message, MotivationalMessage, SchoolClass, StudentRoster, User | READY |
| Siswa tidak dapat membuka percakapan siswa lain | Diuji pada `tests/Feature/Chat/ChatUiTest.php` dan test percakapan; `ConversationPolicy` memeriksa kepemilikan dan penugasan | READY (lokal) |
| Guru BK hanya melihat siswa tanggungannya | `ConversationPolicy`, `StudentRosterPolicy` | READY (lokal) |
| Pengelola tidak punya rute untuk membaca isi percakapan | Tidak ada rute chat pada grup `role:system_admin`; policy `view` mengizinkan tetapi tidak terjangkau UI | READY secara teknis; **keputusan sekolah masih terbuka** |
| Lampiran tidak dapat diakses dengan menebak URL | `AttachmentController::download` memanggil `Gate::authorize('download', ...)` lalu membaca disk privat `storage/app/private`; tidak ada symlink publik | READY |
| Unggah lampiran divalidasi | `AttachmentService::assertValid` (5 berkas, 10 MB/berkas, 50 MB total) + `fileinfo` untuk MIME | READY |
| Escaping output | Blade memakai escaping bawaan; tidak ditemukan `{!! ... !!}` yang menampilkan input pengguna | READY (pemeriksaan statis) |
| IDOR pada rute `{id}` | Seluruh rute model memakai route model binding + policy; 214 test lulus | READY (lokal) |

## 4. Kerahasiaan dan konfigurasi

| Butir | Bukti | Status |
| --- | --- | --- |
| `.env` tidak masuk repository | `git ls-files .env` kosong; `.gitignore` memuat `.env`, `.env.*`, kecuali `.env.example` | READY |
| Rahasia tidak masuk bundel JavaScript | Pencarian nilai `REVERB_APP_SECRET`, `APP_KEY`, `DB_PASSWORD` pada `public/build/assets/*.js` → tidak ditemukan | READY |
| Rahasia tidak ditulis di dokumentasi | Dokumen ini hanya menyebut nama variabel | READY |
| Kunci aplikasi produksi | Belum dibuat; harus `php artisan key:generate` di server | NOT VERIFIED |
| Akun database hak minimum | Belum dibuat; contoh nama `sapa_jiwa_app` | NOT VERIFIED |
| Proteksi `.env` dan berkas internal di web server | Konfigurasi contoh menolak `location ~ /\.` | READY secara contoh; NOT VERIFIED di server |
| Log tidak memuat data sensitif | `storage/logs/laravel.log` 2,25 MB berisi 401 baris `ERROR` historis dari masa pengembangan; perlu pembersihan sebelum rilis dan pemeriksaan ulang isi | **BLOCKED** — periksa dan arsipkan log pengembangan sebelum menyalin ke server |
| Retensi log | `LOG_STACK=daily` pada contoh, `LOG_DAILY_DAYS` belum ditetapkan | NOT VERIFIED |
| Audit log aplikasi | `admin.audit.index` dan `admin.audit.ledger` tersedia | READY |
| Retensi audit log | Belum ada kebijakan pembersihan; `sapa:retention-notify` hanya memberi tahu, tidak menghapus | NOT VERIFIED |

## 5. Temuan keamanan dan prioritas

| ID | Temuan | Tingkat | Dampak | Tindakan sebelum rilis |
| --- | --- | --- | --- | --- |
| SEC-01 | Artefak build membawa `wsHost:127.0.0.1`, `forceTLS:false` (K-01) | Tinggi | Koneksi WebSocket diarahkan ke komputer pengguna sendiri; fitur real-time gagal; upaya koneksi ke localhost dapat memicu peringatan campuran konten | Build ulang dengan `.env` produksi, lalu periksa ulang bundel |
| SEC-02 | Konfigurasi Nginx tanpa HTTPS dan tanpa pengalihan | Kritis | Sesi, kata sandi, dan isi konseling melewati jaringan tanpa enkripsi | Tambahkan blok 443, pengalihan 301, `fastcgi_param HTTPS` |
| SEC-03 | `.env.example` tidak memuat `SESSION_SECURE_COOKIE` | Tinggi | Cookie sesi dapat terkirim lewat HTTP | Pakai `deploy/env.production.example`; pastikan `SESSION_SECURE_COOKIE=true` |
| SEC-04 | CSP belum ada | Sedang | Ruang injeksi skrip pihak ketiga | Susun CSP setelah HTTPS aktif, uji dengan Vite dan WebSocket |
| SEC-05 | Log pengembangan berisi 401 galat dan belum dibersihkan | Sedang | Dapat memuat jejak data uji atau path internal bila ikut tersalin | Bersihkan atau arsipkan log sebelum deployment; jangan salin ke server |
| SEC-06 | Belum ada akun database hak minimum | Sedang | Akun aplikasi berpotensi memegang hak berlebih | Buat user khusus dengan hak `SELECT/INSERT/UPDATE/DELETE` pada schema aplikasi; migration dijalankan akun terpisah |
| SEC-07 | Policy `ConversationPolicy::view` mengizinkan `system_admin` | Sedang | Bila rute ditambahkan tanpa keputusan, Pengelola dapat membaca isi konseling | Putuskan kebijakan sekolah sebelum menambah rute apa pun |
| SEC-08 | Enkripsi backup belum ada | Tinggi | Backup berisi seluruh isi konseling dalam bentuk dump terbuka | Enkripsi arsip dan simpan kunci di luar server aplikasi |
| SEC-09 | Backup berada di disk yang sama dengan aplikasi | Tinggi | Kehilangan disk berarti kehilangan sumber dan cadangannya | Salin ke lokasi terpisah (off-site) secara terjadwal |
| SEC-10 | Restore belum pernah diuji | Tinggi | Prosedur pemulihan belum terbukti berjalan | Uji restore pada lingkungan terisolasi dengan data uji |
| SEC-11 | Belum ada monitoring kegagalan backup | Sedang | Kegagalan backup tidak diketahui | Tambahkan pemeriksaan berkas backup terbaru pada dashboard operasional |

## 6. Yang tidak diuji

| Butir | Alasan |
| --- | --- |
| Pemindaian kerentanan server | Server target belum ada |
| Uji penetrasi | Butuh izin tertulis dan lingkungan yang disepakati |
| Uji beban dan serangan bertubi | Butuh lingkungan uji terpisah |
| Pemalsuan sertifikat dan konfigurasi TLS | Sertifikat belum diterbitkan |
| Kebocoran data melalui backup | Backup produksi belum ada |
| Perilaku WebSocket melalui proxy | Reverb belum dijalankan pada server |

## 7. Kesimpulan

| Kelompok | Status |
| --- | --- |
| Otorisasi dan policy aplikasi | READY (berdasarkan kode dan 214 test lokal) |
| Perlindungan lampiran privat | READY |
| Manajemen rahasia di repository dan bundel | READY |
| Transport HTTPS | BLOCKED |
| Cookie sesi produksi | BLOCKED sampai SEC-03 diselesaikan |
| CSP dan pengerasan header | BLOCKED (sedang, bukan penghalang mutlak) |
| Backup dan restore | BLOCKED (SEC-08, SEC-09, SEC-10) |
| Pemeriksaan pada server target | NOT VERIFIED |
