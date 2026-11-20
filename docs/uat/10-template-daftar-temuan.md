# Template Daftar Temuan UAT

Satu temuan satu baris. Tulis apa yang benar-benar terjadi, bukan dugaan penyebab.

## Aturan penulisan

1. Satu temuan untuk satu masalah. Jangan gabungkan dua masalah dalam satu baris.
2. Langkah reproduksi harus dapat diikuti orang lain tanpa bertanya.
3. Jangan menyalin isi percakapan, keluhan, atau identitas siswa ke dalam temuan.
4. Tingkat ditentukan dari dampak bagi pengguna, bukan dari besar kecilnya perubahan kode.

## Tingkat dan prioritas

| Tingkat | Arti | Prioritas tindak lanjut |
| --- | --- | --- |
| Kritis | Tujuan utama tidak dapat diselesaikan, atau data terlihat oleh pihak yang tidak berhak | Wajib diperbaiki sebelum dipakai |
| Tinggi | Masih dapat diselesaikan dengan cara lain, tetapi membingungkan atau berisiko salah paham | Perbaiki sebelum dipakai bila memungkinkan |
| Sedang | Mengganggu kenyamanan, tidak menghalangi tujuan | Perbaiki pada putaran berikutnya |
| Rendah | Kosmetik, salah tulis, usulan kecil | Kumpulkan, kerjakan bila ada waktu |

## Daftar temuan

| ID | Judul singkat | Peran | Modul | Skenario terkait | Langkah reproduksi | Hasil diharapkan | Hasil terjadi | Tingkat | Prioritas | Usulan perbaikan | Status | Pemilik | Bukti |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| T-01 |  |  |  |  |  |  |  |  |  |  | Terbuka |  |  |
| T-02 |  |  |  |  |  |  |  |  |  |  | Terbuka |  |  |
| T-03 |  |  |  |  |  |  |  |  |  |  | Terbuka |  |  |
| T-04 |  |  |  |  |  |  |  |  |  |  | Terbuka |  |  |
| T-05 |  |  |  |  |  |  |  |  |  |  | Terbuka |  |  |
| T-06 |  |  |  |  |  |  |  |  |  |  | Terbuka |  |  |
| T-07 |  |  |  |  |  |  |  |  |  |  | Terbuka |  |  |
| T-08 |  |  |  |  |  |  |  |  |  |  | Terbuka |  |  |
| T-09 |  |  |  |  |  |  |  |  |  |  | Terbuka |  |  |
| T-10 |  |  |  |  |  |  |  |  |  |  | Terbuka |  |  |

Status yang dipakai: `Terbuka`, `Sedang diperbaiki`, `Selesai`, `Ditunda`, `Ditolak`.

## Temuan visual yang sudah diketahui sebelum UAT

Temuan berikut berasal dari pemeriksaan kode Tahap 5, **bukan** dari sesi UAT. Sudah dicatat agar tidak dilaporkan sebagai temuan baru.

| ID | Uraian | Modul | Tingkat | Status |
| --- | --- | --- | --- | --- |
| TV-01 | Halaman sekunder siswa dan Guru BK (keluhan, pengumuman, motivasi, daftar siswa, laporan) masih memakai aksen warna teal, belum mengikuti palet ungu SAPA JIWA | Tampilan | Sedang | Ditunda ke tahap UI |
| TV-02 | Mode real-time bergantung pada layanan real-time yang harus berjalan; tanpa layanan itu muncul keterangan "Mode tanpa real-time" | Chat | Sedang | Sesuai rancangan |
| TV-03 | Notifikasi belum memiliki tautan langsung ke halaman terkait | Notifikasi | Rendah | Ditunda |
| TV-04 | Status ketersediaan Guru BK (online/away) belum ada; hanya ada penanda terakhir aktif | Chat | Rendah | Menunggu keputusan sekolah |
| TV-05 | Tombol dan warna pada beberapa halaman belum seragam setelah perubahan Tahap 5 | Tampilan | Rendah | Ditunda ke tahap UI |

## Usulan perbaikan yang ditolak pada putaran ini

Isi bila ada usulan yang sengaja tidak dikerjakan, beserta alasannya.

| No | Usulan | Alasan tidak dikerjakan | Diputuskan oleh |
| --- | --- | --- | --- |
| 1 |  |  |  |

## Permintaan fitur baru

Catat permintaan peserta yang bukan bagian dari lingkup UAT. Jangan dijanjikan tanggalnya.

| No | Permintaan | Peran peminta | Alasan kebutuhan | Keputusan awal |
| --- | --- | --- | --- | --- |
| 1 |  |  |  |  |
| 2 |  |  |  |  |
| 3 |  |  |  |  |

## Rekap

| Tingkat | Jumlah temuan | Selesai | Ditunda | Terbuka |
| --- | --- | --- | --- | --- |
| Kritis |  |  |  |  |
| Tinggi |  |  |  |  |
| Sedang |  |  |  |  |
| Rendah |  |  |  |  |

Diisi oleh:

| Peran | Nama | Tanggal |
| --- | --- | --- |
| Pengamat |  |  |
| Penanggung jawab UAT |  |  |
