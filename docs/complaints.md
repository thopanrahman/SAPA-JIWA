# Keluhan dan Perasaan Siswa (Tahap 6)

- Lingkup: pilihan perasaan, kategori berwarna, form dan penyimpanan keluhan, penanda prioritas, riwayat siswa, tampilan Guru BK, serta penyembunyian per akun.
- Belum termasuk: chat, penugasan Guru BK, notifikasi prioritas (tahap berikutnya).
- Sumber aturan: `PRD.md` bagian 5–7, `docs/design.md` bagian 8.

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

Kategori keluhan beserta warna (sesuai PRD):

| Nilai | Label | Warna |
|---|---|---|
| `akademik` | Akademik | `#3B82F6` (biru) |
| `pertemanan` | Pertemanan | `#EC4899` (pink) |
| `keluarga` | Keluarga | `#EAB308` (kuning) |
| `lingkungan` | Lingkungan | `#22C55E` (hijau) |
| `pribadi` | Pribadi | `#A855F7` (ungu) |

Label, emoji, dan warna disimpan di `config/sapa.php`. Warna dipakai sebagai style inline agar tidak bergantung pada kelas Tailwind dinamis.

## 2. Aturan keluhan

- Keluhan adalah record terpisah dari pesan chat dan **tidak memiliki status**.
- Setelah dikirim, keluhan **tidak dapat diedit atau dihapus** oleh siapa pun. Tidak ada route `PUT/PATCH/DELETE`.
- Siswa dapat mengirim banyak keluhan.
- **Keluhan pertama** membuat satu ruang percakapan permanen untuk siswa (`conversations`). Keluhan berikutnya memakai percakapan yang sama. Chat dan penugasan dikerjakan pada tahap berikutnya.
- `is_urgent` adalah penanda prioritas, **bukan kategori**. Hanya siswa yang mengirim keluhan yang dapat menandainya.
- Teks keluhan wajib diisi, maksimal 5.000 karakter.

## 3. Hak akses

| Peran | Hak |
|---|---|
| Siswa | Kirim keluhan; melihat daftar dan detail keluhannya sendiri; menyembunyikan/menampilkan kembali dari akunnya |
| Guru BK | Melihat semua keluhan siswa, termasuk keluhan sebelum penugasannya; **tidak** dapat mengubah atau menghapus |
| Pengelola Sistem | Policy mengizinkan akses operasional (teraudit); belum ada antarmuka khusus |

Semua pemeriksaan dilakukan di server lewat `ComplaintPolicy` dan middleware role. Mengganti ID pada URL menghasilkan HTTP 403 (diuji otomatis).

## 4. Penyembunyian per akun

- Siswa dapat menyembunyikan keluhan dari tampilan akunnya (`complaint_visibilities`, unik per keluhan+akun).
- Penyembunyian **bukan penghapusan global**: Guru BK tetap melihat keluhan, dan siswa lain tidak terpengaruh.
- Tombol yang sama mengembalikan keluhan ke tampilan.
- Aksi dicatat sebagai audit `complaint.hidden` / `complaint.unhidden`.

## 5. Tampilan Guru BK

- Daftar keluhan: filter nama/NIS, kelas, kategori, dan "prioritas saja"; diurutkan dari yang terbaru.
- Detail keluhan: isi, perasaan, kategori, penanda prioritas, data siswa (nama, kelas, NIS), dan jumlah keluhan siswa tersebut.
- Catatan kewenangan ditampilkan agar Guru BK tidak menyalin isi keluhan ke luar sistem tanpa prosedur.

## 6. Route

| Method | URI | Nama |
|---|---|---|
| GET | `/siswa/keluhan` | `student.complaints.index` |
| GET | `/siswa/keluhan/baru` | `student.complaints.create` |
| POST | `/siswa/keluhan` | `student.complaints.store` |
| GET | `/siswa/keluhan/{complaint}` | `student.complaints.show` |
| POST | `/siswa/keluhan/{complaint}/sembunyikan` | `student.complaints.toggle-visibility` |
| GET | `/counselor/keluhan` | `counselor.complaints.index` |
| GET | `/counselor/keluhan/{complaint}` | `counselor.complaints.show` |

## 7. Audit

`complaint.submitted` (kategori + status prioritas, tanpa isi keluhan), `complaint.hidden`, `complaint.unhidden`.

Isi keluhan **tidak** pernah ditulis ke audit log atau log aplikasi.

## 8. Pengujian

```powershell
php artisan test --filter 'Complaint'
```

Berkas uji:

- `tests/Feature/Student/ComplaintSubmissionTest.php` — kirim, prioritas, percakapan tunggal, validasi, role, route ubah/hapus tidak ada.
- `tests/Feature/Student/ComplaintAccessTest.php` — isolasi antar siswa, akses Guru BK, filter kategori/prioritas/kelas/NIS.
- `tests/Feature/Student/ComplaintVisibilityTest.php` — sembunyikan/tampilkan, Guru BK tetap melihat, tolak sembunyikan milik orang lain.

## 9. Batasan tahap ini

- Belum ada notifikasi prioritas kepada Guru BK (menunggu modul notifikasi/penugasan).
- Belum ada penggabungan timeline keluhan + pesan (menunggu chat).
- Belum ada dashboard statistik kategori/perasaan dan ekspor laporan.
