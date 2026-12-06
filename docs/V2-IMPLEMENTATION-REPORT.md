# Laporan Implementasi SAPA JIWA V2

- Tanggal: 6 Desember 2026
- Lokasi kerja: `D:\Punya Thopan\bantu bantu 3\SAPA_JIWA_`
- Status: implementasi lokal selesai dan teruji; **belum dideploy ke produksi**
- V1: `D:\Punya Thopan\Bantu bantu\SAPA_JIWA_` tidak diubah
- Proyek bertingkat `SAPA_JIWA_\SAPA-JIWA`: tidak disentuh

## 1. Ringkasan

V2 dikembangkan dari V1 dengan mempertahankan identitas visual, halaman publik, autentikasi, profil, navigasi, dan interaksi utama. Perubahan besar:

- Role disederhanakan menjadi `student` dan `teacher`; keduanya memakai halaman dan fitur yang sama.
- Registrasi mandiri baru: nama lengkap, email, role, password, konfirmasi password.
- Email wajib diverifikasi sebelum login; tautan verifikasi memakai signed URL Laravel.
- Login hanya email + password; role dibaca dari database.
- Area Admin/Guru BK tidak memiliki route atau UI yang dapat diakses.
- Konseling tetap berjalan sebagai simulasi: keluhan, percakapan, pesan, edit, sembunyikan, pengumuman baca-saja, notifikasi sendiri, dan laporan kendala.
- Tidak ada akun Guru BK palsu, penugasan konselor, balasan otomatis, atau notifikasi lintas pengguna.
- Database V2 terpisah: `sapa_jiwa_v2` dan `sapa_jiwa_v2_test`.

## 2. Perubahan utama

### Autentikasi dan akun

- `RegisteredUserController`: normalisasi email lowercase, validasi role, password 15 karakter/72 byte, akun belum terverifikasi, kirim email verifikasi, audit.
- `AuthenticatedSessionController`: login email + password, throttle, regenerasi sesi, penolakan akun belum terverifikasi/nonaktif, audit.
- `EmailVerificationController`: halaman dan tautan verifikasi dapat diakses tanpa login; signed URL; kirim ulang dengan throttle.
- `PasswordResetLinkController` dan `NewPasswordController`: email lowercase, respons generik, token sekali pakai, audit.
- `PasswordChangeController`: verifikasi password saat ini, aturan password V2, regenerasi sesi.
- `ProfileController`: hanya `name`, `email`, `phone_number`; role/status/verifikasi ditolak; perubahan email membatalkan verifikasi dan mengirim tautan baru.
- `User` model: dua role publik, email lowercase, helper lama `isCounselor()`/`isSystemAdmin()` selalu `false`.

### Otorisasi dan area aplikasi

- `routes/web.php` dan `routes/auth.php` ditulis ulang: 44 route, tanpa grup admin/counselor.
- Satu dashboard bersama untuk kedua role.
- `ComplaintPolicy`: hanya pemilik yang dapat melihat/menyembunyikan; update/delete selalu false.
- `ConversationPolicy`, `MessagePolicy`, `AttachmentPolicy`: hanya pemilik percakapan/pesan.
- `AnnouncementPolicy`: semua pengguna terautentikasi dapat membaca pengumuman terbit; draf ditolak.
- `NotificationPolicy`: hanya pemilik notifikasi.
- `routes/channels.php`: channel percakapan/presence hanya untuk pemilik; channel `admin.alerts` dihapus.

### Keluhan dan percakapan

- Keluhan tetap immutable, tanpa status, tanpa `complaint_id` pada pesan.
- Keluhan pertama membuat satu ruang percakapan permanen.
- Pesan dapat dikirim tanpa `assignment_id`; kolom dibuat nullable.
- Edit pesan sendiri, penanda “Diedit”, sembunyikan per akun.
- Timeline menggabungkan keluhan dan pesan untuk pemilik.
- Lampiran privat dengan validasi dan pemindaian malware fail-closed; unduhan hanya pemilik dan status `clean`.
- Tidak ada pemilihan/pergantian Guru BK, pesan mendesak konselor, atau laporan konselor.

### Pengumuman, motivasi, notifikasi, bantuan

- Pengumuman hanya baca; tidak ada route create/update/delete.
- Motivasi tampil di halaman publik tanpa nama/email penulis.
- Notifikasi hanya milik sendiri; `NotificationService` tidak membuat notifikasi lintas pengguna.
- Laporan kendala tetap tersedia; identitas/role pelapor tidak dapat dipalsukan.
- Salinan yang menyiratkan pengiriman ke/dibaca oleh Guru BK atau admin diperbarui. Referensi dunia nyata (temui Guru BK di sekolah) tetap dipertahankan.

### Database

- Migration V2: `2026_12_06_000001_v2_roles_email_and_chat_simulation.php`.
- Membatasi `users.role` ke `student`/`teacher`.
- Menambahkan indeks unik `users_email_lower_unique`.
- Membuat `messages.assignment_id` nullable.
- Tidak menghapus tabel/kolom lama.
- Database V2 dan database uji terpisah; V1 tidak dipakai.

### Frontend

- `resources/js/app.js` dibersihkan dari registrasi Alpine admin/counselor yang tidak terpakai.
- Registrasi yang tersisa: `studentShell`, `publicShell`, `chatRoom`, `submitState`, `passwordToggle`, `dismissible`, `togglePanel`, `profileModals`, `photoPreview`, `studentComplaintForm`, `pesanUntukJiwaPage`.
- Build Vite berhasil; manifest diperbarui.

## 3. File utama yang diubah/dibuat

### Kode aplikasi

- `app/Models/User.php`
- `app/Http/Controllers/Auth/*`
- `app/Http/Controllers/DashboardController.php`
- `app/Http/Controllers/ProfileController.php`
- `app/Http/Controllers/Student/ComplaintController.php`
- `app/Http/Controllers/Student/ConversationController.php`
- `app/Http/Controllers/MessageController.php`
- `app/Http/Controllers/AttachmentController.php`
- `app/Http/Controllers/NotificationController.php`
- `app/Http/Controllers/IssueReportController.php`
- `app/Policies/*`
- `app/Services/ComplaintService.php`
- `app/Services/MessageService.php`
- `app/Services/NotificationService.php`
- `app/Support/*` yang terkait broadcast/keamanan
- `routes/web.php`, `routes/auth.php`, `routes/channels.php`
- `database/migrations/2026_12_06_000001_v2_roles_email_and_chat_simulation.php`
- `database/factories/UserFactory.php`
- `database/seeders/DemoDataSeeder.php`
- `resources/js/app.js`
- `resources/views/auth/*`, `resources/views/dashboard/*`, `resources/views/profile/*`, `resources/views/student/*`, `resources/views/public/*`, komponen profil terkait

### Pengujian

- `tests/Feature/Auth/*`
- `tests/Feature/Authorization/PolicyTest.php`
- `tests/Feature/Chat/*`
- `tests/Feature/Information/*`
- `tests/Feature/Profile/ProfileTest.php`
- `tests/Feature/Public/PublicPagesTest.php`
- `tests/Feature/Security/*`
- `tests/Feature/Student/*`
- `tests/Feature/DatabaseSchemaTest.php`

Tes V1 untuk Admin, Counselor, Reports, Integration, dan Assignment dihapus karena fiturnya memang tidak ada di V2. Tes yang tersisa menguji perilaku V2, bukan assertion yang dilemahkan.

### Dokumentasi

- `README.md` — ditulis ulang untuk V2.
- `docs/V2-SCOPE.md` — keputusan dan batas V2.
- `docs/authentication.md` — autentikasi/otorisasi V2.
- `docs/registration.md` — registrasi mandiri V2.
- `docs/complaints.md` — keluhan V2.
- `docs/chat.md` — percakapan dan lampiran V2.
- `docs/information.md` — pengumuman, motivasi, notifikasi, bantuan V2.
- `docs/database.md` — skema dan isolasi database V2.
- `docs/ERD.md` — model data V2.
- `docs/deployment/11-railway-neon-evaluation.md` — evaluasi Railway/Neon.
- `docs/deployment/README.md` — catatan V2 dan tautan evaluasi.
- Laporan ini: `docs/V2-IMPLEMENTATION-REPORT.md`.

## 4. Perintah dan hasil aktual

Semua perintah dijalankan di `D:\Punya Thopan\bantu bantu 3\SAPA_JIWA_` pada 6 Desember 2026.

### Sintaks PHP

```powershell
$errors = @(); $files = Get-ChildItem app,routes,tests,database -Recurse -File -Filter *.php; foreach ($f in $files) { $out = php -l $f.FullName 2>&1; if ($LASTEXITCODE -ne 0) { $errors += "$($f.FullName): $out" } }; if ($errors.Count -eq 0) { "php -l: $($files.Count) files OK" } else { $errors }
```

Hasil:

```text
php -l: 176 files OK
```

### Daftar route

```powershell
php artisan route:list --except-vendor --json
```

Hasil:

- 44 route (42 bernama).
- Tidak ada route `admin.*`, `counselor.*`, `student.dashboard`, atau `help`.
- Route verifikasi email dapat diakses tanpa login dan memakai middleware `signed`.
- Login, registrasi, reset, dan ganti password memakai throttle.

### Build frontend

```powershell
npm run build
```

Hasil:

```text
vite v8.3.8
✓ 15 modules transformed.
public/build/manifest.json 4.50 kB
public/build/assets/app-C4UAboFA.css 219.32 kB
public/build/assets/app-IAHGHYJQ.js 178.81 kB
✓ built in 726ms
```

`public/build/manifest.json` ada dan diperbarui.

### Test suite penuh

```powershell
php artisan test
```

Hasil:

```text
tests: 191
passed: 191
assertions: 1.960
duration: 39.41 detik
```

Tidak ada tes yang gagal. Tes dijalankan setelah build frontend dan setelah perubahan view terakhir.

### Pemeriksaan database

```powershell
php artisan migrate:status --no-ansi
```

Hasil: seluruh migration berstatus `Ran`, termasuk migration V2. Database aplikasi: `sapa_jiwa_v2`; database uji: `sapa_jiwa_v2_test`.

## 5. Perilaku yang diverifikasi otomatis

- Registrasi kedua role; email lowercase; duplikat case-insensitive ditolak.
- Password kurang dari 15 karakter dan lebih dari 72 byte ditolak.
- Role di luar `student`/`teacher` ditolak.
- Akun baru belum terverifikasi dan tidak otomatis login.
- Verifikasi email signed URL; kirim ulang dengan throttle.
- Login ditolak sebelum verifikasi; role dibaca dari database.
- Logout aman dan sesi diinvalidasi.
- Reset password dan ganti password.
- Persetujuan privasi.
- Profil tidak dapat mengubah role/status/verifikasi.
- Keluhan hanya milik sendiri; tidak ada akses lintas akun.
- Pesan dapat dikirim tanpa assignment.
- Edit/sembunyikan pesan; unduhan lampiran hanya pemilik.
- Pengumuman terbit vs draf.
- Notifikasi hanya milik sendiri.
- Tidak ada route admin/counselor/help.
- Tidak ada channel `admin.alerts`.
- CSP dan header keamanan.
- Timeout sesi.
- Schema role/email/message nullable dan audit append-only.
- Seeder V2 hanya membuat dua role dan pesan tanpa assignment.

## 6. Yang belum diuji

- Uji end-to-end dua browser dengan Reverb/WebSocket.
- Pengiriman email nyata (lokal memakai `MAIL_MAILER=log`).
- UAT dengan sekolah.
- Load test/performance test.
- Uji restore backup dari object storage.
- Deployment Railway/Neon atau VPS.
- Pemindaian ClamAV dengan daemon nyata di lingkungan lokal saat ini (tes integrasi memakai konfigurasi uji).
- Uji aksesibilitas formal dan uji perangkat nyata.

Klaim kelulusan hanya berlaku untuk 191 tes otomatis dan build yang dijalankan di atas, bukan untuk hal-hal yang belum diuji.

## 7. Risiko dan batasan

- **Bukan layanan darurat** dan bukan pengganti pendampingan profesional.
- **Konseling adalah simulasi**: tidak ada pengiriman nyata ke Guru BK, penanganan kasus, atau balasan konselor.
- **Tidak ada deployment produksi**: belum ada domain, email transaksional, backup off-site, monitoring, atau UAT.
- **Penyimpanan lampiran**: container demo tanpa volume/object storage akan kehilangan lampiran saat redeploy.
- **ClamAV**: pada produksi unggahan ditolak bila pemindai tidak tersedia; lokal memerlukan konfigurasi eksplisit untuk menguji lampiran.
- **Kode/view V1** untuk admin/counselor masih ada di repository, tetapi tidak memiliki route dan tidak dapat diakses pengguna V2.
- **Working tree sudah dirty sebelum pekerjaan**; perubahan pengguna yang tidak terkait tidak di-reset atau dihapus.
- **Railway/Neon belum diuji**; evaluasi hanya rencana dan memerlukan persetujuan biaya/kredensial.

## 8. Rekomendasi langkah berikutnya

1. Tinjau hasil V2 bersama pemilik proyek/sekolah.
2. Putuskan apakah data demo boleh dipakai pada demo publik.
3. Siapkan email transaksional dan domain bila akan diuji di lingkungan nyata.
4. Siapkan object storage/volume dan ClamAV untuk lampiran.
5. Jalankan UAT dengan data sintetis dan catat hasilnya.
6. Uji backup/restore dan smoke test pada lingkungan target.
7. Baru setelah itu pertimbangkan deployment terbatas; jangan menandai produksi siap tanpa bukti.
