# Skenario UAT — Pengelola Sistem

Dokumen ini berisi daftar skenario pengujian untuk peran **Pengelola Sistem** (operator sekolah). Nomor fitur mengacu pada `01-pemetaan-fitur.md`.

Aturan pengisian sama dengan dokumen skenario lain: kolom **Hasil aktual** dan **Status** diisi saat pelaksanaan; status hanya `Lulus`, `Gagal`, atau `Tidak Dapat Diuji`.

Jumlah skenario: **24** baris — 20 diuji, 4 bertanda `Tidak Diuji` karena fiturnya belum tersedia.

## A. Masuk dan dashboard

| ID | Skenario | Tujuan | Prasyarat & data uji | Langkah | Hasil diharapkan | Hasil aktual | Status | Dampak | Catatan/Bukti |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| PG-01 | Login benar dan login salah | Memastikan autentikasi Pengelola | Akun Pengelola aktif | 1) Login dengan password salah 2) Login dengan password benar | Percobaan salah ditolak; percobaan benar masuk ke dashboard Pengelola |  | Belum Diuji | Tinggi |  |
| PG-02 | Lupa password (butuh email) | Menguji pemulihan akun | SMTP aktif; email penguji | 1) Klik Lupa password 2) Ikuti tautan email 3) Set password baru 4) Login | Password berubah dan login berhasil |  | Belum Diuji | Sedang | Status `K` — tanpa SMTP tulis "Tidak Dapat Diuji" |
| PG-03 | Dashboard Pengelola menampilkan data aktual | Memastikan ringkasan benar | Ada kelas, roster, dan akun | 1) Login 2) Bandingkan setiap angka dengan kondisi data | Angka dan status sistem sesuai keadaan sebenarnya |  | Belum Diuji | Tinggi |  |
| PG-04 | Tampilan ponsel dan tema | Memastikan kenyamanan layar kecil | Browser mode ponsel 360x640 | 1) Buka dashboard di mode ponsel 2) Ganti tema | Tata letak rapi; tema berganti dan tetap tersimpan |  | Belum Diuji | Rendah |  |

## B. Manajemen kelas

| ID | Skenario | Tujuan | Prasyarat & data uji | Langkah | Hasil diharapkan | Hasil aktual | Status | Dampak | Catatan/Bukti |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| PG-05 | Menambah kelas baru | Memastikan kelas dapat dibuat | Nama kelas uji yang belum ada | 1) Buka Kelas 2) Tambah kelas 3) Simpan | Kelas tersimpan dan tampil di daftar |  | Belum Diuji | Tinggi |  |
| PG-06 | Mengubah data kelas | Memastikan perubahan tersimpan | Satu kelas uji | 1) Ubah nama atau tingkat kelas 2) Simpan 3) Muat ulang | Perubahan tersimpan dan tetap tampil setelah muat ulang |  | Belum Diuji | Sedang |  |
| PG-07 | Menonaktifkan kelas | Memastikan kelas lama tidak dipakai | Satu kelas uji tanpa roster aktif | 1) Nonaktifkan kelas 2) Cek daftar kelas aktif | Kelas tidak tampil pada pilihan aktif, data lama tetap ada |  | Belum Diuji | Sedang |  |
| PG-08 | Menghapus kelas | Memetakan kebutuhan | — | 1) Cari tombol hapus kelas | Tombol tidak ada |  | Tidak Diuji | Rendah | Fitur `B` (P-04). Kelas dinonaktifkan, bukan dihapus; catat sebagai permintaan bila diminta |

## C. Roster siswa

| ID | Skenario | Tujuan | Prasyarat & data uji | Langkah | Hasil diharapkan | Hasil aktual | Status | Dampak | Catatan/Bukti |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| PG-09 | Daftar roster, filter, dan pencarian | Memastikan roster mudah dicari | Minimal 10 roster pada dua kelas | 1) Buka Roster 2) Filter per kelas 3) Cari nama 4) Cari NIS | Hasil filter dan pencarian sesuai |  | Belum Diuji | Tinggi |  |
| PG-10 | Menambah roster | Memastikan roster tersimpan | Data siswa uji (bukan identitas siswa nyata) | 1) Tambah roster 2) Isi NIS, nama resmi, kelas 3) Simpan | Roster tersimpan dan tampil di daftar |  | Belum Diuji | Tinggi |  |
| PG-11 | Menambah roster dengan NIS ganda (negatif) | Memastikan tidak ada data ganda | NIS yang sudah terdaftar | 1) Tambah roster dengan NIS tersebut 2) Simpan | Muncul pesan kesalahan, tidak ada roster kedua |  | Belum Diuji | Tinggi |  |
| PG-12 | Detail roster | Memastikan informasi lengkap | Satu roster uji | 1) Buka detail roster 2) Amati seluruh bagian | Data identitas, kelas, dan riwayat tampil benar |  | Belum Diuji | Sedang |  |
| PG-13 | Mengoreksi nama resmi roster | Memastikan nama resmi dapat diperbaiki | Satu roster uji | 1) Ubah nama resmi 2) Simpan 3) Cek di akun siswa | Nama resmi berubah pada data roster dan tampilan siswa |  | Belum Diuji | Tinggi |  |
| PG-14 | Mutasi kelas dan riwayat kelas | Memastikan mutasi tercatat | Roster uji dan dua kelas | 1) Pindahkan roster ke kelas lain 2) Buka riwayat kelas | Siswa berada di kelas baru dan riwayat mencatat perpindahan |  | Belum Diuji | Tinggi |  |
| PG-15 | Impor roster: unggah, pratinjau, konfirmasi | Memastikan impor massal aman | Berkas contoh sesuai format (5 baris) | 1) Unggah berkas 2) Periksa pratinjau 3) Konfirmasi 4) Cek daftar roster | Pratinjau menampilkan baris valid dan bermasalah sebelum disimpan; setelah konfirmasi roster masuk |  | Belum Diuji | Tinggi |  |
| PG-16 | Impor roster dengan berkas bermasalah (negatif) | Memastikan impor menolak data salah | Berkas dengan NIS kosong dan format kolom salah | 1) Unggah berkas 2) Periksa pratinjau 3) Coba konfirmasi | Baris bermasalah ditandai dan tidak disimpan; tidak ada data setengah jadi |  | Belum Diuji | Tinggi |  |

## D. Akun dan audit

| ID | Skenario | Tujuan | Prasyarat & data uji | Langkah | Hasil diharapkan | Hasil aktual | Status | Dampak | Catatan/Bukti |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| PG-17 | Daftar akun, tambah akun, detail akun | Memastikan akun dapat dikelola | Akun Guru BK uji baru | 1) Buka Akun 2) Tambah akun Guru BK 3) Buka detailnya | Akun terbuat dengan role benar dan detail tampil |  | Belum Diuji | Tinggi |  |
| PG-18 | Menonaktifkan akun | Memastikan akun dapat dimatikan | Satu akun uji | 1) Nonaktifkan akun 2) Coba login dengan akun itu | Login ditolak; status akun pada daftar berubah |  | Belum Diuji | Tinggi |  |
| PG-19 | Mengubah role akun | Memetakan kebutuhan | — | 1) Buka detail akun 2) Cari kontrol ubah role | Kontrol tidak ada; role terkunci |  | Tidak Diuji | Sedang | Fitur `B` (P-11). Catat sebagai permintaan bila diminta |
| PG-20 | Audit log dan deletion ledger | Memastikan jejak tindakan tercatat | Sudah ada tindakan: tambah roster, hapus siswa uji, nonaktifkan akun | 1) Buka Audit Log 2) Buka Deletion Ledger 3) Cocokkan dengan tindakan yang dilakukan | Setiap tindakan tercatat dengan pelaku dan waktu; penghapusan permanen tercatat di ledger |  | Belum Diuji | Tinggi |  |

## E. Profil dan batas kewenangan

| ID | Skenario | Tujuan | Prasyarat & data uji | Langkah | Hasil diharapkan | Hasil aktual | Status | Dampak | Catatan/Bukti |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| PG-21 | Profil dan ganti password | Memastikan data pribadi dapat diperbarui | Akun Pengelola | 1) Ubah nama 2) Ganti password 3) Login ulang | Perubahan tersimpan dan password baru berlaku |  | Belum Diuji | Sedang |  |
| PG-22 | Membaca isi percakapan konseling dari akun Pengelola | Memetakan kebutuhan dan risiko privasi | ID percakapan siswa | 1) Login sebagai Pengelola 2) Cari menu percakapan 3) Coba akses URL percakapan | Menu dan halaman tidak tersedia; isi percakapan tidak dapat dibuka |  | Tidak Diuji | Tinggi | Fitur `B` (P-15). Perlu keputusan sekolah: apakah Pengelola boleh membaca isi konseling |
| PG-23 | Mengakses halaman Guru BK dari akun Pengelola (negatif) | Memastikan pemisahan peran | Akun Pengelola | 1) Akses URL laporan Guru BK 2) Akses URL daftar siswa Guru BK | Akses ditolak (403 atau diarahkan), tidak ada data tampil |  | Belum Diuji | Tinggi |  |
| PG-24 | Membuat kode aktivasi dari akun Pengelola | Memetakan kebutuhan | — | 1) Cari menu kode aktivasi | Menu tidak ada |  | Tidak Diuji | Sedang | Fitur `B` (P-16). Kode aktivasi dikelola Guru BK; catat sebagai permintaan bila diminta |
