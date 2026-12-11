# Keluhan dan Perasaan SAPA JIWA V2

Dokumen ini menjelaskan perilaku keluhan V2. Keluhan adalah ruang cerita pribadi pemilik akun; tidak ada pembacaan oleh Guru BK atau admin di aplikasi V2.

## 1. Perasaan dan kategori

Pilihan perasaan (7):

| Nilai | Label | Emoji |
|---|---|---|
| `senang` | Senang | 😊 |
| `sedih` | Sedih | 😢 |
| `marah` | Marah | 😡 |
| `cemas` | Cemas | 😰 |
| `kecewa` | Kecewa | 😔 |
| `bingung` | Bingung | 😶 |
| `lelah` | Lelah | 😴 |

Kategori (5):

| Nilai | Label | Warna |
|---|---|---|
| `akademik` | Akademik | `#3B82F6` |
| `pertemanan` | Pertemanan | `#EC4899` |
| `keluarga` | Keluarga | `#EAB308` |
| `lingkungan` | Lingkungan | `#22C55E` |
| `pribadi` | Pribadi | `#A855F7` |

Label, emoji, dan warna berasal dari `config/sapa.php`.

## 2. Aturan data

- Keluhan terpisah dari pesan chat; `messages` tidak memiliki `complaint_id`.
- Keluhan tidak memiliki status dan tidak dapat diedit/dihapus setelah dikirim.
- `is_urgent` adalah penanda prioritas, bukan kategori.
- Isi wajib, maksimal 5.000 karakter.
- Keluhan pertama membuat satu ruang percakapan permanen untuk pemilik akun.
- Keluhan berikutnya memakai ruang percakapan yang sama.
- Keluhan dapat disembunyikan dari tampilan akun sendiri tanpa menghapus data global.

## 3. Hak akses V2

| Aktor | Hak |
|---|---|
| Pemilik akun (`student` atau `teacher`) | Membuat, melihat daftar/detail keluhan sendiri, menyembunyikan/menampilkan kembali |
| Pengguna lain | Tidak dapat melihat, mengubah, menghapus, atau menyembunyikan |
| Guru BK / Admin | Tidak memiliki route atau UI keluhan di V2 |

`ComplaintPolicy` menegakkan:

- `viewAny` dan `create`: semua pengguna terautentikasi;
- `view` dan `hide`: hanya `student_user_id === actor.user_id`;
- `update` dan `delete`: selalu `false`.

Mengganti ID keluhan pada URL menghasilkan 403/404; tidak ada akses lintas akun.

## 4. Route

| Method | URI | Nama |
|---|---|---|
| GET | `/keluhan` | `student.complaints.index` |
| GET | `/keluhan/baru` | `student.complaints.create` |
| POST | `/keluhan` | `student.complaints.store` |
| GET | `/keluhan/{complaint}` | `student.complaints.show` |
| POST | `/keluhan/{complaint}/sembunyikan` | `student.complaints.toggle-visibility` |

Tidak ada route `PUT/PATCH/DELETE` untuk keluhan.

## 5. Validasi dan throttle

- `feeling` harus salah satu dari 7 nilai.
- `category` harus salah satu dari 5 nilai.
- `content` wajib, 1–5.000 karakter.
- `is_urgent` opsional dan boolean.
- Pengiriman dibatasi 10 permintaan per 5 menit per pengguna.

## 6. Penyembunyian

- `complaint_visibilities` unik per `(complaint_id, user_id)`.
- Menyembunyikan hanya menghilangkan keluhan dari daftar tampilan akun; data tetap ada.
- Aksi yang sama menampilkan kembali keluhan.
- Audit: `complaint.hidden`, `complaint.unhidden`.
- Isi keluhan tidak ditulis ke audit atau log.

## 7. Notifikasi

`NotificationService::complaintSubmitted()` sengaja tidak membuat notifikasi lintas pengguna. Tidak ada Guru BK/admin yang menerima keluhan baru di V2.

## 8. Penjelasan privasi sebelum cerita pertama

- `ComplaintController::create` memeriksa apakah pemilik akun sudah memiliki cerita.
- Jika belum, panel `<details id="penjelasan-privasi">` terbuka otomatis di atas formulir.
- Isi panel mengikuti perilaku V2 yang sebenarnya: cerita dan ruang percakapan hanya dapat dibuka dari akun pemilik; belum ada halaman atau akses Guru BK/admin; cerita tidak dikirim otomatis ke Guru BK; cerita tidak dapat diubah/dihapus; penyembunyian hanya mengubah tampilan; dan SAPA JIWA bukan layanan darurat.
- Tombol "Saya mengerti, lanjutkan" menutup panel dan membawa pengguna ke formulir. Status tutup disimpan di `localStorage` per pengguna dan versi kebijakan agar tidak muncul terus-menerus; panel tetap dapat dibuka lagi kapan saja.
- Panel ini bukan persetujuan baru. Persetujuan tetap memakai `PrivacyConsent` dan middleware `privacy.consent` yang sudah ada.

## 9. Umpan balik setelah cerita tersimpan

- `ComplaintController::store` baru mengalihkan ke halaman detail dengan flash `complaint_created` setelah `ComplaintService::submit` selesai dan transaksi database berhasil.
- Halaman detail menampilkan "Cerita kamu sudah tersimpan." beserta pesan suportif dan pengingat bahwa cerita hanya bisa dibuka dari akun pemilik.
- Validasi gagal atau kegagalan server tidak menetapkan flash tersebut; pengguna kembali ke formulir dengan pesan kesalahan.
- Formulir memakai komponen `submitState` yang sudah ada. Saat submit dimulai, tombol dinonaktifkan dan label berubah menjadi "Menyimpan cerita...", sehingga klik berulang pada tombol yang sama tidak memicu pengiriman kedua.
- Server juga mengabaikan kiriman ulang dengan isi yang sama dari pengguna yang sama dalam 10 detik, lalu mengarahkan ke cerita yang sudah tersimpan. Route `store` memakai session blocking agar dua permintaan berurutan tidak membuat duplikat.
- Flash hanya muncul sekali; memuat ulang halaman detail tidak mengulang klaim sukses.

## 10. Pengujian

```powershell
php artisan test tests/Feature/Student/ComplaintStageThreeTest.php tests/Feature/Student/ComplaintSubmissionTest.php tests/Feature/Student/ComplaintAccessTest.php tests/Feature/Student/ComplaintVisibilityTest.php
```

Cakupan:

- pembuatan keluhan kedua role;
- pembuatan ruang percakapan pertama dan penggunaan ulang ruang yang sama;
- validasi perasaan, kategori, isi, dan prioritas;
- isolasi antar akun;
- penyembunyian dan penampilan kembali;
- tidak ada route ubah/hapus;
- penjelasan privasi terbuka sebelum cerita pertama dan tidak terbuka otomatis setelah ada cerita;
- konfirmasi sukses hanya muncul dari flash setelah penyimpanan berhasil;
- validasi gagal tidak menampilkan konfirmasi sukses;
- penjaga klik ganda terpasang pada formulir.

Hasil penuh terakhir: **221 tes lulus, 2.162 assertion** (12 Desember 2026).

## 11. Batasan

- Tidak ada pengiriman nyata ke Guru BK.
- Tidak ada status, tindak lanjut, atau catatan konselor.
- Tidak ada lampiran pada keluhan; lampiran hanya pada pesan chat.
- Tidak ada ekspor atau laporan keluhan.
- Perlindungan duplikasi memakai isi identik dalam 10 detik; kiriman dengan isi berbeda tetap menjadi cerita baru.
