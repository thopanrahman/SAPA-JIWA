# Lingkup dan Keputusan SAPA JIWA V2

Dokumen ini mencatat perubahan V2 yang disetujui untuk implementasi. Dokumen ini melengkapi `PRD.md` dan `docs/design.md`; bila ada perbedaan, ketentuan V2 di bawah ini yang berlaku untuk kode V2 saat ini.

## 1. Prinsip umum

- V1 di `D:\Punya Thopan\Bantu bantu\SAPA_JIWA_` tidak diubah dan database V1 tidak pernah dipakai.
- Pekerjaan hanya dilakukan di `D:\Punya Thopan\bantu bantu 3\SAPA_JIWA_`.
- Proyek bertingkat `SAPA_JIWA_\SAPA-JIWA` tidak disentuh.
- Identitas visual, halaman publik, autentikasi, profil, navigasi, dan interaksi utama V1 dipertahankan bila masih relevan.
- Tidak ada data siswa nyata di seeder, fixture, log, dokumentasi, atau commit.

## 2. Peran

- Hanya dua role: `student` dan `teacher`.
- Kedua role memakai halaman, fitur, dan hak akses yang identik.
- Role adalah identitas akun, bukan pembeda fitur.
- Role tidak dapat diubah melalui profil, request, atau formulir publik.
- Tidak ada registrasi publik Admin/Guru BK, dashboard Admin, atau pengelolaan konten.
- Konstanta lama `ROLE_COUNSELOR` dan `ROLE_SYSTEM_ADMIN` dipertahankan hanya untuk kompatibilitas kode historis; helper `isCounselor()` dan `isSystemAdmin()` selalu `false`.

## 3. Registrasi dan autentikasi

- Registrasi: nama lengkap, email, role (`student`/`teacher`), password, konfirmasi password.
- Email di-`trim`, diubah ke huruf kecil, dan unik secara case-insensitive.
- Password minimal 15 karakter, maksimal 72 byte, disimpan dengan hash Laravel.
- Verifikasi email wajib sebelum login ke area aplikasi.
- Tautan verifikasi memakai signed URL Laravel; pengiriman ulang memakai throttle.
- Login hanya email + password; role dibaca dari database.
- Throttling, regenerasi sesi, logout aman, reset password, CSRF, validasi, timeout sesi, dan audit tetap diterapkan.
- Tidak ada tombol login/registrasi khusus role tertentu.

## 4. Konseling sebagai simulasi

- Keluhan, percakapan, chat, tombol, formulir, dan navigasi harus tetap berfungsi.
- Tidak ada pengiriman nyata kepada Guru BK, penanganan kasus, atau penugasan konselor.
- Tidak ada akun Guru BK palsu dan tidak ada balasan otomatis yang mengaku dari Guru BK.
- Pesan dapat dikirim pemilik ruang tanpa `assignment_id`; kolom tersebut nullable.
- Salinan yang mengklaim pengiriman ke/dibaca oleh Guru BK atau Pengelola Sistem diperbarui.
- Tidak ada banner atau pemberitahuan “ini simulasi” yang ditambahkan ke UI.

## 5. Fitur yang dipertahankan

- Enam halaman publik: beranda, kenali perasaan, ruang cerita, pesan untuk jiwa, butuh bantuan, tentang kami.
- Dashboard bersama, profil, ganti password, persetujuan privasi.
- Keluhan pribadi: buat, lihat, sembunyikan.
- Percakapan pribadi: kirim, edit pesan sendiri, sembunyikan, tanda dibaca, lampiran privat.
- Pengumuman terbit: hanya baca.
- Notifikasi milik sendiri.
- Laporan kendala teknis.
- Tema terang/gelap dan komponen UI yang sudah ada.

## 6. Fitur yang tidak tersedia di V2

- Route dan UI Admin/Pengelola Sistem.
- Route dan UI Guru BK/konselor.
- Penugasan konselor, perpindahan konselor, dan pembatasan pesan per assignment.
- Pembuatan/pengubahan pengumuman dan pesan motivasi dari aplikasi.
- Laporan agregat, ekspor CSV/XLSX, dan dashboard statistik konselor.
- Kode aktivasi, impor roster, dan pengelolaan kelas dari aplikasi.
- Notifikasi lintas pengguna untuk keluhan/pesan.

Kode, view, dan komponen V1 untuk fitur di atas boleh tetap berada di repository, tetapi tidak boleh memiliki route atau tautan yang dapat diakses pengguna V2.

## 7. Database

- Database aplikasi V2: `sapa_jiwa_v2`.
- Database pengujian V2: `sapa_jiwa_v2_test`.
- Migrasi V2 utama: `2026_12_06_000001_v2_roles_email_and_chat_simulation.php`.
- Migrasi tersebut membatasi `users.role` ke `student`/`teacher`, menambahkan indeks email lowercase, dan membuat `messages.assignment_id` nullable.
- V2 tidak pernah terhubung ke database V1.

## 8. Deployment

- Tidak ada deployment produksi, layanan berbayar, atau kredensial eksternal tanpa persetujuan.
- Evaluasi Railway/Neon bersifat rencana, bukan eksekusi.
- Status produksi tetap belum layak sampai persetujuan sekolah, domain, email transaksional, backup, UAT, dan pemeriksaan keamanan produksi tersedia.
