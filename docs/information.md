# Pengumuman, Motivasi, Notifikasi, dan Bantuan (Tahap 9)

- Lingkup: pengumuman (Guru BK), pesan motivasi, notifikasi internal website, dan halaman bantuan.
- Sumber aturan: `PRD.md` bagian 10, 17; `docs/design.md` bagian 4, 9.

## 1. Pengumuman

| Aksi | Route | Peran |
|---|---|---|
| Daftar (termasuk draf) | `GET /counselor/pengumuman` | Guru BK |
| Buat | `GET/POST /counselor/pengumuman` | Guru BK |
| Ubah | `GET/PUT /counselor/pengumuman/{id}/ubah` | Guru BK |
| Hapus | `DELETE /counselor/pengumuman/{id}` | Guru BK |
| Baca (terbit saja) | `GET /siswa/pengumuman` | Siswa |

- `published_at` kosong = draf; siswa tidak dapat melihat draf (403).
- Pengumuman dapat memuat informasi jadwal konseling tatap muka.
- Audit: `announcement.created`, `announcement.updated`, `announcement.deleted`.
- Jangan menuliskan data pribadi siswa di pengumuman.

## 2. Pesan motivasi

- Guru BK: `GET /counselor/motivasi` (daftar + form), `POST` menambah, `DELETE /counselor/motivasi/{id}`.
- Siswa: `GET /siswa/motivasi`.
- `source_type` membedakan pesan buatan Guru BK (`counselor`) dan pesan bawaan sistem (`system`); pesan sistem tidak dapat dihapus dari UI.
- Audit: `motivation.created`, `motivation.deleted`.

## 3. Notifikasi internal

- `GET /notifikasi` — daftar notifikasi milik pengguna; `POST /notifikasi/{id}/baca`; `POST /notifikasi/baca-semua`.
- Notifikasi dibuat otomatis:
  - **Keluhan baru** → semua Guru BK aktif. Judul `Ada keluhan baru`; jika prioritas, `Laporan membutuhkan perhatian khusus`.
  - **Pesan baru** → hanya penerima yang berhak (Guru BK aktif pada percakapan, atau siswa pemilik percakapan). Judul `Ada pesan baru dari siswa` atau `Guru BK mengirimkan balasan baru`.
- Isi notifikasi **selalu generik**: tidak memuat isi keluhan, isi pesan, atau data pribadi.
- Pengelola Sistem **tidak** menerima notifikasi prioritas keluhan.
- Pengguna hanya dapat melihat dan menandai notifikasinya sendiri (403 untuk milik orang lain).
- Jumlah belum dibaca tampil pada navigasi.

## 4. Halaman bantuan

- `GET /bantuan` — publik, tanpa login.
- Memuat panduan keadaan mendesak (temui orang dewasa tepercaya/petugas sekolah, bukan layanan darurat), cara menghubungi Guru BK, dan penjelasan privasi.
- Nomor kontak resmi sekolah masih placeholder dan wajib diisi sebelum peluncuran.

## 5. Pengujian

```powershell
php artisan test --filter 'AnnouncementTest|NotificationTest'
```

- `tests/Feature/Information/AnnouncementTest.php` — CRUD pengumuman, draf vs terbit, hak akses, motivasi, halaman bantuan.
- `tests/Feature/Information/NotificationTest.php` — notifikasi keluhan, prioritas, pesan, tanda dibaca, isolasi antar pengguna.

## 6. Batasan

- Notifikasi belum memakai WebSocket (muncul saat halaman dimuat ulang); dapat ditambahkan pada iterasi berikutnya.
- Belum ada preferensi notifikasi per pengguna atau pengarsipan notifikasi.
- Halaman bantuan masih statis; kontak sekolah belum diisi.
