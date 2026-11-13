# Dashboard, Pencarian, dan Laporan (Tahap 10)

- Lingkup: statistik dashboard Guru BK, filter keluhan, laporan agregat (CSV/XLSX), dan laporan individu.
- Sumber aturan: `PRD.md` bagian 11; `docs/design.md` bagian 15.

## 1. Dashboard Guru BK

`GET /counselor` menampilkan:

- Total siswa aktif.
- Total keluhan dan jumlah keluhan prioritas.
- Pesan belum dibaca pada assignment milik Guru BK + jumlah penugasan aktif.
- Statistik kategori keluhan (5 kategori, warna sesuai PRD, bar proporsional).
- Statistik perasaan (7 pilihan).
- Tautan cepat ke keluhan, percakapan, laporan, dan daftar siswa.

Statistik dihitung langsung dari tabel `complaints`; tidak ada tabel ringkasan.

## 2. Pencarian dan filter keluhan

`GET /counselor/keluhan` mendukung kombinasi filter:

| Parameter | Keterangan |
|---|---|
| `q` | Nama siswa atau NIS |
| `class_id` | Kelas roster siswa |
| `category` | Kategori keluhan |
| `urgent=1` | Hanya keluhan prioritas |
| `from`, `to` | Rentang tanggal keluhan (`Y-m-d`) |

Daftar siswa (`/counselor/students`) dan daftar roster (`/admin/rosters`) juga memiliki pencarian nama/NIS.

## 3. Laporan agregat

`GET /counselor/laporan` menampilkan ringkasan untuk filter periode/kelas/kategori:

- Total keluhan dan jumlah prioritas.
- Jumlah per kategori, per perasaan, dan per kelas.
- Daftar tautan laporan individu per siswa.

Ekspor:

| Format | Route | Isi |
|---|---|---|
| CSV | `GET /counselor/laporan/ekspor?format=csv` | Ringkasan + kategori + perasaan + kelas |
| XLSX | `GET /counselor/laporan/ekspor?format=xlsx` | 4 lembar: Ringkasan, Kategori, Perasaan, Kelas |

Filter yang sama (`from`, `to`, `class_id`, `category`) diteruskan ke ekspor.

**Ekspor agregat tidak memuat isi keluhan**; hanya statistik. Laporan individu memuat isi keluhan dan dibatasi pada Guru BK.

## 4. Laporan individu

`GET /counselor/laporan/siswa/{studentRoster}?from=&to=`

- Menampilkan identitas siswa, periode, jumlah keluhan, dan isi keluhan pada periode tersebut.
- Halaman siap cetak (tombol **Cetak / Simpan PDF** memakai fungsi cetak browser; `@media print` menyembunyikan navigasi).
- Akses hanya Guru BK (route `role:counselor` + `StudentRosterPolicy`).
- Audit: `report.individual.viewed`.

## 5. Audit

- `report.exported` — mencatat format dan filter (tanggal, kelas, kategori), **tanpa isi keluhan**.
- `report.individual.viewed` — mencatat pembukaan laporan individu per siswa.

Hanya metadata non-sensitif yang disimpan.

## 6. Pengujian

```powershell
php artisan test --filter ReportTest
```

`tests/Feature/Reports/ReportTest.php` menguji: akses laporan, penolakan siswa/Pengelola, filter kategori, isi CSV, berkas XLSX (4 lembar), audit ekspor, laporan individu, dan statistik dashboard.

## 7. Catatan implementasi

- Ekspor XLSX memakai `phpoffice/phpspreadsheet` yang sudah terpasang untuk impor roster.
- **Laporan individu belum berupa PDF asli.** PRD merekomendasikan PDF; implementasi saat ini memakai halaman cetak HTML agar tidak menambah library PDF. Bila PDF server-side diwajibkan, perlu persetujuan untuk menambah dependency (mis. Dompdf) pada tahap berikutnya.
- Belum ada penjadwalan laporan otomatis atau pengiriman laporan melalui email (memang tidak termasuk versi awal).
