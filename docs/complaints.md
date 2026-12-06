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

## 8. Pengujian

```powershell
php artisan test tests/Feature/Student/ComplaintSubmissionTest.php tests/Feature/Student/ComplaintAccessTest.php tests/Feature/Student/ComplaintVisibilityTest.php
```

Cakupan:

- pembuatan keluhan kedua role;
- pembuatan ruang percakapan pertama dan penggunaan ulang ruang yang sama;
- validasi perasaan, kategori, isi, dan prioritas;
- isolasi antar akun;
- penyembunyian dan penampilan kembali;
- tidak ada route ubah/hapus.

Hasil penuh terakhir: **191 tes lulus, 1.960 assertion**.

## 9. Batasan

- Tidak ada pengiriman nyata ke Guru BK.
- Tidak ada status, tindak lanjut, atau catatan konselor.
- Tidak ada lampiran pada keluhan; lampiran hanya pada pesan chat.
- Tidak ada ekspor atau laporan keluhan.
