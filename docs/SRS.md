# Software Requirements Specification (SRS) — SAPA JIWA

## 1. Tujuan dan ruang lingkup

Dokumen ini menerjemahkan PRD SAPA JIWA menjadi kebutuhan yang dapat ditelusuri ke desain, implementasi dan pengujian. PRD tetap menjadi sumber utama aturan produk.

> **Catatan V2:** SRS ini ditulis untuk V1 dan masih menyebut tiga role. Lingkup V2 yang berlaku dijelaskan di [`V2-SCOPE.md`](V2-SCOPE.md); hasil implementasi dan pengujian ada di [`V2-IMPLEMENTATION-REPORT.md`](V2-IMPLEMENTATION-REPORT.md).

## 2. Aktor

- Siswa
- Guru BK
- Pengelola Sistem
- Layanan email transaksional
- Proses sistem terjadwal (backup, retensi, notifikasi)

## 3. Kebutuhan fungsional

| ID | Kebutuhan |
|---|---|
| FR-01 | Sistem menyediakan login untuk Siswa, Guru BK dan Pengelola Sistem. |
| FR-02 | Sistem menyediakan registrasi siswa dengan NIS, nama, email, kode aktivasi, password dan konfirmasi password. |
| FR-03 | Sistem memvalidasi NIS terhadap roster resmi, status aktif, kelas, dan ketiadaan akun sebelumnya. |
| FR-04 | Sistem memverifikasi email sebelum mengaktifkan akun siswa. |
| FR-05 | Sistem menyediakan pembuatan akun Guru BK oleh Pengelola dan mewajibkan perubahan password awal. |
| FR-06 | Guru BK dapat membuat kode aktivasi per kelas dengan masa berlaku dan kuota sesuai PRD. |
| FR-07 | Guru BK dapat mencabut kode aktivasi; kode baru untuk kelas yang sama mencabut kode aktif sebelumnya. |
| FR-08 | Pengelola dapat mengimpor/memperbarui roster melalui Excel/CSV dengan preview dan laporan kesalahan. |
| FR-09 | Siswa dapat memilih perasaan dan kategori saat mengirim keluhan. |
| FR-10 | Sistem menyimpan setiap keluhan sebagai record terpisah dan menggabungkannya dengan pesan hanya pada tampilan timeline. |
| FR-11 | Siswa dapat mengirim banyak keluhan; keluhan yang dikirim tidak dapat diedit/dihapus oleh siswa atau Guru BK. |
| FR-12 | Siswa dapat menyembunyikan keluhan dari tampilan akunnya sendiri tanpa menghilangkannya bagi Guru BK yang berwenang. |
| FR-13 | Sistem membuat satu ruang percakapan permanen per siswa setelah keluhan pertama. |
| FR-14 | Siswa memilih Guru BK ketika pertama membuka chat dan dapat mengganti Guru BK tanpa persetujuan. |
| FR-15 | Sistem mencatat riwayat assignment dan membatasi akses pesan berdasarkan periode assignment. |
| FR-16 | Siswa dan Guru BK dapat mengirim pesan sesuai assignment dan hak akses. |
| FR-17 | Pengirim dapat mengedit pesan miliknya; UI menampilkan penanda “Diedit”. |
| FR-18 | Pengguna dapat menyembunyikan pesan/percakapan dari tampilan akunnya sendiri; penghapusan bukan global. |
| FR-19 | Sistem menyimpan pesan saat penerima offline dan menampilkannya saat penerima kembali. |
| FR-20 | Sistem memperbarui status read ketika penerima melihat pesan. |
| FR-21 | Siswa dapat menandai pesan chat sebagai urgent; Guru BK berwenang menerima notifikasi prioritas. |
| FR-22 | Siswa dapat mengirim maksimal 5 lampiran per pesan, maksimal 10 MB per file dan 50 MB total. |
| FR-23 | Sistem memvalidasi, mengarantina dan memindai lampiran sebelum tersedia untuk penerima. |
| FR-24 | Pengirim dapat menyembunyikan lampiran dari tampilan akunnya tanpa menghapus akses pengguna lain yang berhak. |
| FR-25 | Guru BK dapat membuat, mengubah dan menghapus pengumuman. |
| FR-26 | Guru BK dapat membuat pesan motivasi; siswa dapat membacanya. |
| FR-27 | Sistem menyediakan notifikasi internal website tanpa membocorkan isi keluhan/chat. |
| FR-28 | Sistem menyediakan halaman Bantuan dengan kontak sekolah/Guru BK dan panduan keadaan mendesak. |
| FR-29 | Dashboard Guru BK menampilkan total siswa, total keluhan, unread messages, statistik kategori dan perasaan. |
| FR-30 | Sistem menyediakan pencarian berdasarkan nama, NIS, kelas, kategori, tanggal dan assignment BK. |
| FR-31 | Sistem menyediakan laporan agregat dan individu dengan kontrol akses; ekspor dicatat di audit. |
| FR-32 | Sistem menyediakan persetujuan privasi bagi Siswa dan Guru BK serta menyimpan versi dan timestamp. |
| FR-33 | Sistem mencatat tindakan sensitif dan administratif dalam audit log. |
| FR-34 | Pengelola dapat mengelola akun Guru BK tanpa menghapus riwayat siswa saat akun BK dihapus. |
| FR-35 | Sistem menonaktifkan akun siswa lulus dan memulai masa retensi satu tahun. |
| FR-36 | Sistem memberi notifikasi kepada Guru BK ketika masa retensi siswa lulus berakhir; penghapusan tetap keputusan manual Guru BK. |
| FR-37 | Penghapusan permanen akun/riwayat siswa memerlukan konfirmasi Guru BK, transaksi dan deletion ledger. |
| FR-38 | Sistem menjalankan backup harian dan arsip bulanan sesuai retensi. |
| FR-39 | Sistem menyediakan prosedur restore yang hanya dapat dijalankan Pengelola dan dicatat di audit. |
| FR-40 | Sistem mendukung lebih dari satu Guru BK dan penugasan yang tidak tumpang tindih. |

## 4. Kebutuhan non-fungsional

| ID | Kebutuhan |
|---|---|
| NFR-01 | Website menggunakan Bahasa Indonesia dan mendukung mobile-first serta desktop. |
| NFR-02 | Waktu muat halaman maksimal 3 detik pada kondisi uji yang disepakati. |
| NFR-03 | Pemrosesan sistem maksimal 3 detik pada kondisi uji. |
| NFR-04 | Delivery chat maksimal 3 detik saat pengirim dan penerima online. |
| NFR-05 | Sistem ditargetkan mendukung 200 pengguna bersamaan; wajib load test. |
| NFR-06 | Availability ditargetkan 99% per bulan termasuk maintenance terjadwal. |
| NFR-07 | Minimal 95% request pada pengukuran P95 memenuhi target 3 detik. |
| NFR-08 | Mendukung versi terbaru dan satu versi sebelumnya Chrome, Edge, Firefox dan Safari. |
| NFR-09 | HTTPS wajib; WebSocket produksi menggunakan WSS. |
| NFR-10 | Password minimal 15 karakter dan disimpan menggunakan password hashing yang aman. |
| NFR-11 | Sesi idle berakhir setelah 30 menit; absolute lifetime sesuai role pada PRD. |
| NFR-12 | Data keluhan, chat, lampiran dan laporan dilindungi dengan otorisasi server-side. |
| NFR-13 | Backup terenkripsi, terpisah, dan diuji restore setiap tiga bulan. |
| NFR-14 | RPO target maksimal 24 jam dan RTO target maksimal 12 jam. |
| NFR-15 | Audit log dipertahankan satu tahun dan tidak dapat diubah/dihapus diam-diam. |
| NFR-16 | Lampiran privat, divalidasi dan dipindai malware sebelum dapat diakses. |
| NFR-17 | Sistem menyediakan kontras memadai, label yang jelas, teks terbaca dan layout responsif. |

## 5. Aturan bisnis utama

1. Satu roster siswa hanya dapat terhubung dengan satu akun.
2. Kode aktivasi per kelas berlaku 7 hari, satu kode aktif per kelas, dan kuota dibatasi jumlah siswa tanpa akun saat kode dibuat.
3. Keluhan tidak dapat diedit/dihapus; penyembunyian hanya mengubah visibilitas akun siswa.
4. Satu siswa mempunyai satu percakapan permanen setelah keluhan pertama.
5. Keluhan dan pesan chat disimpan terpisah.
6. Guru BK baru membaca semua keluhan lama, tetapi hanya pesan chat sejak assignment dimulai.
7. Guru BK lama hanya membaca pesan pada periode assignment-nya.
8. Penugasan chat tidak boleh tumpang tindih.
9. Penghapusan akun/riwayat siswa dilakukan setelah konfirmasi Guru BK, bukan otomatis.
10. Data roster resmi sekolah dipisahkan dari data akun SAPA JIWA.

## 6. Kriteria penerimaan tingkat tinggi

- Registrasi menolak NIS tidak valid, siswa tidak aktif, kelas tidak cocok, akun ganda, kode kedaluwarsa/dicabut/habis kuota.
- Kuota aktivasi tidak dapat terlampaui oleh pendaftaran bersamaan.
- Siswa A tidak dapat membaca keluhan/chat/lampiran siswa B.
- Guru BK baru tidak dapat membaca pesan sebelum assignment; Guru BK lama tidak dapat membaca pesan setelah assignment berakhir.
- Penyembunyian oleh satu akun tidak menghapus tampilan bagi pihak lain yang berhak.
- Pesan tetap tersedia setelah penerima offline.
- Urgent memberi notifikasi kepada Guru BK sesuai kewenangan, tanpa isi privat di payload.
- Lampiran berbahaya ditolak/ditahan dan file privat tidak dapat diunduh tanpa otorisasi.
- Restore backup diikuti penerapan deletion ledger.
- Load test dan uji performa dilakukan sebelum go-live.

## 7. Batasan

Tidak ada aplikasi native, booking konseling otomatis, notifikasi aktivitas melalui email/browser push, diagnosis otomatis atau janji respons darurat pada versi awal.
