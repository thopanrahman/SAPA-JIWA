# Laporan Tahap 3 — Penjelasan Privasi dan Umpan Balik Cerita

- Tanggal: 12 Desember 2026
- Branch: `v2`
- Lokasi kerja: `D:\Punya Thopan\bantu bantu 3\SAPA_JIWA_`
- Status: implementasi lokal selesai dan teruji; **belum di-commit, di-push, atau di-deploy**
- Produksi, Railway, Google Apps Script, database produksi, dan secrets: **tidak disentuh**

## 1. Audit awal

- Branch aktif adalah `v2`. Working tree sudah berisi perubahan Tahap 1–2 (antara lain onboarding, dokumentasi, dan penyesuaian route) sebelum Tahap 3 dimulai. Perubahan tersebut dipertahankan.
- Alur cerita saat ini: route `student.complaints.*` → `ComplaintController` → `ComplaintService` → transaksi database → redirect ke halaman detail dengan flash.
- Mekanisme privasi yang sudah ada: `PrivacyConsent`, `PrivacyConsentController`, dan middleware `privacy.consent`. Mekanisme ini dipakai ulang; Tahap 3 tidak membuat model persetujuan baru.
- Baseline test keluhan sebelum perubahan: **11 tes, 39 assertion lulus**.
- Temuan yang diperbaiki:
  - belum ada penjelasan privasi kontekstual sebelum cerita pertama;
  - sukses penyimpanan masih memakai flash `status` generik;
  - belum ada pengunci klik ganda pada formulir cerita.

## 2. Perubahan

### 2.1 Penjelasan privasi sebelum cerita pertama

- `ComplaintController::create` menghitung apakah pengguna sudah memiliki cerita, lalu mengirim `isFirstStory` ke view.
- `student/complaints/create.blade.php` menampilkan panel `<details id="penjelasan-privasi">` di atas formulir.
- Panel terbuka otomatis sebelum cerita pertama. Setelah pengguna punya cerita, panel tetap tersedia dalam keadaan tertutup sehingga bisa dibaca lagi kapan saja.
- Tombol **"Saya mengerti, lanjutkan"** menutup panel dan membawa pengguna ke formulir.
- Status tutup disimpan di `localStorage` dengan kunci per pengguna dan versi kebijakan, agar tidak muncul terus-menerus. Panel tetap dapat dibuka kembali.
- Isi penjelasan mengikuti perilaku V2 yang sebenarnya:
  - cerita dan ruang percakapan hanya dapat dibuka dari akun pemilik;
  - belum ada halaman atau akses Guru BK maupun admin;
  - cerita tidak dikirim otomatis ke Guru BK;
  - cerita tidak dapat diubah atau dihapus setelah dikirim;
  - penyembunyian hanya mengubah tampilan akun, data tetap tersimpan;
  - SAPA JIWA bukan layanan darurat.
- Panel menegaskan bahwa ini bukan persetujuan baru; persetujuan tetap memakai `PrivacyConsent` yang sudah ada.

### 2.2 Umpan balik setelah cerita tersimpan

- `ComplaintController::store` baru menetapkan flash `complaint_created` setelah `ComplaintService::submit` selesai dan transaksi database berhasil.
- `student/complaints/show.blade.php` menampilkan konfirmasi **"Cerita kamu sudah tersimpan."** beserta pesan hangat dan pengingat bahwa cerita hanya bisa dibuka dari akun pemilik.
- Panel memakai `role="status"` dan `aria-live="polite"`, serta mendukung mode terang/gelap dan tata letak responsif.
- Validasi gagal tidak menetapkan flash sukses. Kegagalan server juga tidak menghasilkan flash karena redirect hanya dibuat setelah service selesai.
- Tidak ada unggahan berkas pada formulir cerita, sehingga skenario kegagalan unggahan tidak berlaku di alur ini.
- Flash hanya muncul sekali; memuat ulang halaman detail tidak mengulang klaim sukses.

### 2.3 Pencegahan cerita ganda

- Formulir memakai komponen `submitState` yang sudah ada: tombol dinonaktifkan dan label berubah menjadi "Menyimpan cerita..." saat pengiriman dimulai.
- `startSubmit` menolak pemanggilan submit berikutnya selama proses berjalan.
- Server menambahkan jaring pengaman: kiriman ulang dengan `feeling`, `category`, `content`, dan `is_urgent` yang sama dari pengguna yang sama dalam 10 detik diarahkan ke cerita yang sudah tersimpan, bukan membuat cerita baru.
- Route `student.complaints.store` memakai `block(5, 5)` agar permintaan dari sesi yang sama diproses berurutan.

## 3. File yang diubah

Kode dan tampilan:

- `app/Http/Controllers/Student/ComplaintController.php`
- `resources/js/app.js` (registrasi komponen; perubahan Tahap 1–2 lain di file ini tetap dipertahankan)
- `resources/js/alpine/shared-ui.js`
- `resources/views/student/complaints/create.blade.php`
- `resources/views/student/complaints/show.blade.php`
- `routes/web.php` (hanya penambahan session blocking pada route store)

Tes:

- `tests/Feature/Student/ComplaintStageThreeTest.php` (baru)

Dokumentasi:

- `docs/complaints.md`
- `docs/authentication.md`
- `docs/V2-TAHAP-3-REPORT.md` (dokumen ini)

## 4. Perintah dan hasil aktual

### Test target

```powershell
php artisan test tests/Feature/Student/ComplaintStageThreeTest.php tests/Feature/Student/ComplaintSubmissionTest.php tests/Feature/Student/ComplaintAccessTest.php tests/Feature/Student/ComplaintVisibilityTest.php tests/Feature/Security/CspStageTwoTest.php
```

Hasil: **25 tes lulus, 723 assertion**.

### Seluruh suite

```powershell
php artisan test
```

Hasil: **221 tes lulus, 2.162 assertion**.

### Build frontend

```powershell
npm run build
```

Hasil: berhasil. Vite mentransformasi 16 modul dan menghasilkan `app-CiJH2sLO.css` (228,83 kB) serta `app-DPCghA3p.js` (187,49 kB).

### Gaya kode dan CSP

```powershell
vendor\bin\pint --test app\Http\Controllers\Student\ComplaintController.php tests\Feature\Student\ComplaintStageThreeTest.php
```

Hasil: lulus. Test CSP Tahap 2 juga termasuk dalam test target dan lulus.

## 5. Yang belum diuji

- Tidak ada Playwright atau alat browser otomatis di proyek ini. Pemeriksaan visual desktop/mobile dan mode terang/gelap di browser nyata **belum dijalankan pada sesi ini**.
- Perilaku `localStorage` untuk menutup panel diverifikasi lewat kode dan build, bukan lewat browser otomatis.
- Tidak ada pengujian ke database produksi, Railway, atau Google Apps Script produksi.

## 6. Risiko dan batasan

- Jaring pengaman duplikasi hanya mengabaikan kiriman dengan isi yang sama dalam 10 detik. Cerita dengan isi berbeda tetap dibuat sebagai cerita baru, sesuai perilaku keluhan yang memang bisa lebih dari satu.
- Tidak ada pengiriman nyata ke Guru BK dan tidak ada route admin/Guru BK di V2.
- Tidak ada lampiran pada keluhan; lampiran hanya ada pada pesan chat.
- Panel privasi bersifat informatif, bukan persetujuan baru. Persetujuan tetap tercatat di `privacy_consents`.

## 7. Status Git

- Branch: `v2`
- Belum ada commit, push, merge, atau deploy.
- Perubahan Tahap 1–2 yang sudah ada di working tree tidak dihapus dan tidak di-reset.
- `main`, V1, dan proyek bertingkat `SAPA_JIWA_\SAPA-JIWA` tidak disentuh.

## 8. Langkah berikutnya

1. Pemeriksaan manual di browser untuk desktop/mobile serta mode terang/gelap.
2. Persetujuan pemilik proyek sebelum commit/push.
3. Tahap 4 belum dimulai dan menunggu persetujuan terpisah.
