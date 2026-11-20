# Ringkasan dan Rekomendasi Kelayakan

Dokumen ini adalah lembar keputusan. Isi setelah rekap hasil dan daftar temuan selesai. Jangan mengisi kesimpulan sebelum UAT dijalankan.

## 1. Status pelaksanaan

| Butir | Isi |
| --- | --- |
| UAT sudah dijalankan? | Belum / Sudah |
| Tanggal pelaksanaan |  |
| Jumlah peserta | Guru BK: — / Pengelola: — / Siswa: — |
| Jumlah skenario diuji |  |
| Jumlah skenario lulus |  |
| Jumlah skenario gagal |  |
| Jumlah skenario tidak dapat diuji |  |

Status saat dokumen ini dibuat: **UAT lapangan belum dilaksanakan.** Skenario dan lembar sudah siap, tetapi belum ada peserta yang menjalankannya.

## 2. Fitur yang sudah siap diuji

Daftar ini berasal dari pemeriksaan kode dan rute aplikasi, bukan dari hasil UAT.

| Kelompok | Fitur | Peran |
| --- | --- | --- |
| Halaman publik | Beranda, Kenali Perasaan, Ruang Cerita, Pesan untuk Jiwa, Butuh Bantuan, Tentang Kami | Semua |
| Akun | Registrasi dengan kode aktivasi, login, logout, persetujuan privasi | Siswa |
| Ruang konseling | Satu ruang permanen per siswa, kirim pesan, balas, status dibaca, ubah dan sembunyikan pesan | Siswa, Guru BK |
| Lampiran | Unggah dan unduh berkas privat dengan batas ukuran | Siswa, Guru BK |
| Prioritas | Penanda pesan penting dari siswa | Siswa, Guru BK |
| Notifikasi | Daftar notifikasi, tandai satu, tandai semua | Siswa, Guru BK |
| Keluhan | Buat, lihat, sembunyikan, daftar dan filter untuk Guru BK | Siswa, Guru BK |
| Pengumuman | Buat, draf, terbit, ubah, hapus; siswa membaca | Guru BK, Siswa |
| Pesan motivasi | Kelola dan baca | Guru BK, Siswa |
| Kode aktivasi | Buat, lihat, cabut | Guru BK |
| Data siswa | Daftar, pencarian, detail, riwayat kelas, hapus dengan jejak audit | Guru BK |
| Laporan | Agregat dan ekspor CSV/XLSX | Guru BK |
| Kelas dan roster | Kelola kelas, roster, mutasi kelas, impor roster dengan pratinjau | Pengelola |
| Akun dan audit | Kelola akun, aktif/nonaktif, audit log, deletion ledger | Pengelola |
| Profil | Ubah profil, ganti password | Semua |

## 3. Fitur yang belum tersedia

| Fitur | Dampak bagi pengguna | Usulan |
| --- | --- | --- |
| Kontak darurat dan nomor hotline | Siswa tidak menemukan jalur bantuan segera di dalam aplikasi | Sekolah menetapkan nomor dan prosedur, lalu ditambahkan pada halaman bantuan |
| Hapus akun mandiri | Siswa harus meminta ke Guru BK atau Pengelola | Tetapkan dahulu kebijakan penghapusan data |
| Ubah peran akun dari antarmuka | Perubahan peran harus lewat jalur teknis | Tentukan siapa berwenang, lalu buat kontrolnya |
| Hapus kelas | Kelas hanya dapat dinonaktifkan | Cukup untuk kebutuhan saat ini; tambahkan bila memang diperlukan |
| Status ketersediaan Guru BK | Siswa tidak tahu apakah pesan akan dibaca segera | Perlu keputusan sekolah tentang janji waktu tanggap |
| Kode aktivasi dari akun Pengelola | Kode aktivasi hanya dapat dibuat Guru BK | Sesuaikan dengan pembagian tugas di sekolah |
| Tautan langsung dari notifikasi | Pengguna harus mencari sendiri halaman terkait | Tambahkan bila notifikasi dinilai kurang membantu |
| Isi percakapan untuk Pengelola | Pengelola tidak dapat menelusuri isi percakapan | Pertimbangkan risiko privasi sebelum memutuskan |

## 4. Temuan tertunda yang sudah diketahui

| No | Temuan | Tingkat | Rencana |
| --- | --- | --- | --- |
| 1 | Palet warna halaman sekunder siswa dan Guru BK belum seragam dengan palet utama | Sedang | Dikerjakan pada tahap perbaikan tampilan |
| 2 | Mode real-time bergantung pada layanan tambahan yang harus berjalan | Sedang | Tersedia keterangan "Mode tanpa real-time"; pastikan layanan berjalan saat pemakaian |
| 3 | Notifikasi belum menautkan ke halaman terkait | Rendah | Ditunda |
| 4 | Penanda status ketersediaan Guru BK belum ada | Rendah | Menunggu keputusan sekolah |

## 5. Keputusan yang menunggu sekolah

Butir berikut tidak dapat diputuskan oleh pengembang karena menyangkut kebijakan sekolah.

| No | Keputusan | Mengapa penting | Pemutus |
| --- | --- | --- | --- |
| 1 | Nomor kontak darurat dan layanan rujukan | Siswa membutuhkan jalur bantuan segera di luar jam sekolah | Kepala sekolah bersama Guru BK |
| 2 | Prosedur penanganan siswa berisiko | Menentukan tindakan saat muncul pesan yang mengkhawatirkan | Kepala sekolah bersama Guru BK |
| 3 | Janji waktu tanggap pesan prioritas | Menentukan harapan siswa terhadap kecepatan balasan | Guru BK |
| 4 | Boleh atau tidaknya Pengelola membaca isi percakapan | Menyangkut privasi siswa | Kepala sekolah |
| 5 | Batas waktu penyimpanan isi percakapan | Menyangkut penyimpanan dan penghapusan data | Kepala sekolah |
| 6 | Siapa yang berwenang membuat kode aktivasi | Menentukan alur pendaftaran siswa | Kepala sekolah |
| 7 | Persetujuan siswa dan orang tua/wali | Dasar pemakaian aplikasi oleh siswa | Kepala sekolah |
| 8 | Perluasan akses di luar jaringan sekolah | Menyangkut keamanan akses | Pengelola bersama kepala sekolah |

## 6. Rekomendasi

Bagian ini berisi rekomendasi yang berlaku terlepas dari hasil UAT, serta rekomendasi yang menunggu hasil UAT.

### 6.1 Rekomendasi yang dapat dijalankan sekarang

1. Tetapkan lebih dahulu nomor kontak darurat dan prosedur penanganan siswa berisiko sebelum aplikasi dipakai siswa.
2. Jalankan UAT sesuai `08-panduan-fasilitator.md` dengan data uji.
3. Perbaiki tampilan halaman sekunder agar warna seragam sebelum pemakaian luas.
4. Pastikan layanan real-time dan pengiriman email berjalan pada lingkungan yang akan dipakai, atau beri tahu pengguna bahwa kedua hal itu tidak aktif.
5. Siapkan surat atau berita acara persetujuan memakai `11-checklist-persetujuan-privasi.md`.

### 6.2 Rekomendasi setelah UAT selesai

Bagian ini diisi setelah pelaksanaan.

| Butir | Isi |
| --- | --- |
| Kesimpulan kelayakan |  |
| Syarat wajib sebelum dipakai |  |
| Perbaikan yang harus selesai lebih dahulu |  |
| Perbaikan yang dapat menyusul |  |
| Rencana pengujian ulang |  |

## 7. Hal yang belum terverifikasi

Dokumen ini disusun dari pemeriksaan kode, rute, dan tampilan. Hal berikut **belum** diverifikasi dan tidak boleh dianggap sudah baik:

1. Tampilan nyata di peramban dan ponsel belum dibandingkan langsung dengan rancangan visual, karena pemeriksaan visual tidak dapat dilakukan pada penyusunan dokumen ini.
2. Mode real-time belum dijalankan dan belum diuji.
3. Pengiriman email untuk lupa password dan verifikasi email belum diuji.
4. Impor roster dengan berkas nyata belum dijalankan.
5. Ekspor laporan CSV/XLSX belum dibuka pada pengolah angka.
6. Kemudahan pemakaian oleh siswa SMP/MTs belum diuji pada pengguna sebenarnya.
7. Kesesuaian alur kerja dengan kebiasaan Guru BK di sekolah belum dikonfirmasi.
8. Beban akses banyak pengguna serentak belum diuji.
9. Pemulihan data setelah galat belum diuji.
10. Hasil UAT lapangan itu sendiri belum ada.

Semua butir di atas wajib diverifikasi pada pelaksanaan UAT, bukan diasumsikan lulus.
