# Skenario UAT — Guru BK

Dokumen ini berisi daftar skenario pengujian untuk peran **Guru BK**. Nomor fitur mengacu pada `01-pemetaan-fitur.md`.

Aturan pengisian sama dengan dokumen skenario Siswa: kolom **Hasil aktual** dan **Status** diisi saat pelaksanaan; status hanya `Lulus`, `Gagal`, atau `Tidak Dapat Diuji`; isi percakapan siswa tidak boleh disalin ke dokumen atau tangkapan layar.

Jumlah skenario: **24**.

## A. Masuk dan dashboard

| ID | Skenario | Tujuan | Prasyarat & data uji | Langkah | Hasil diharapkan | Hasil aktual | Status | Dampak | Catatan/Bukti |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| BK-01 | Login benar dan login salah | Memastikan autentikasi Guru BK | Akun Guru BK aktif | 1) Login dengan password salah 2) Login dengan password benar | Percobaan salah ditolak; percobaan benar masuk ke dashboard Guru BK |  | Belum Diuji | Tinggi |  |
| BK-02 | Lupa password (butuh email) | Menguji pemulihan akun | SMTP aktif; email penguji | 1) Klik Lupa password 2) Ikuti tautan email 3) Set password baru 4) Login | Password berubah dan login berhasil |  | Belum Diuji | Sedang | Status `K` — tanpa SMTP tulis "Tidak Dapat Diuji" |
| BK-03 | Dashboard menampilkan angka aktual | Memastikan statistik tidak karangan | Ada siswa, percakapan, pesan belum dibaca, dan keluhan | 1) Login 2) Bandingkan setiap angka pada dashboard dengan kondisi data | Seluruh angka dan daftar percakapan terakhir sesuai keadaan sebenarnya |  | Belum Diuji | Tinggi |  |
| BK-04 | Tampilan ponsel dan tema | Memastikan kenyamanan layar kecil | Browser mode ponsel 360x640 | 1) Buka dashboard di mode ponsel 2) Buka menu 3) Ganti tema | Menu terbuka dan tertutup rapi; tema berganti dan tetap tersimpan |  | Belum Diuji | Sedang |  |

## B. Percakapan konseling

| ID | Skenario | Tujuan | Prasyarat & data uji | Langkah | Hasil diharapkan | Hasil aktual | Status | Dampak | Catatan/Bukti |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| BK-05 | Daftar percakapan sesuai kewenangan | Memastikan Guru BK hanya melihat siswa yang menjadi tanggungannya | Minimal dua Guru BK dengan siswa berbeda | 1) Login sebagai Guru BK A 2) Buka daftar percakapan | Hanya percakapan siswa tanggungan A yang tampil |  | Belum Diuji | Tinggi |  |
| BK-06 | Membuka percakapan dan membalas | Memastikan balasan terkirim | Ada percakapan dengan pesan siswa | 1) Buka percakapan 2) Tulis balasan uji 3) Kirim | Balasan tersimpan dan tampil di timeline |  | Belum Diuji | Tinggi |  |
| BK-07 | Status dibaca berubah | Memastikan tanda dibaca konsisten | Pesan siswa belum dibaca | 1) Buka percakapan 2) Amati penanda pada pesan 3) Cek dari akun siswa | Pesan ditandai dibaca dan siswa melihat tanda dibaca |  | Belum Diuji | Sedang |  |
| BK-08 | Pesan prioritas terlihat | Memastikan pesan darurat menonjol | Siswa menandai satu pesan sebagai prioritas | 1) Buka daftar percakapan 2) Buka percakapan tersebut | Pesan prioritas terlihat menonjol di daftar maupun timeline |  | Belum Diuji | Tinggi |  |
| BK-09 | Balasan real-time (butuh Reverb) | Menguji real-time di sisi Guru BK | `php artisan reverb:start` berjalan; browser siswa terbuka | 1) Siswa mengirim pesan 2) Amati layar Guru BK tanpa muat ulang | Pesan masuk otomatis; indikator koneksi online |  | Belum Diuji | Tinggi | Status `K` — tanpa Reverb tampil "Mode tanpa real-time", bukan kegagalan |
| BK-10 | Membuka percakapan siswa di luar kewenangan (negatif) | Memastikan batas akses | ID percakapan siswa Guru BK lain | 1) Login sebagai Guru BK A 2) Akses URL percakapan siswa B | Akses ditolak, isi tidak tampil |  | Belum Diuji | Tinggi |  |

## C. Data siswa

| ID | Skenario | Tujuan | Prasyarat & data uji | Langkah | Hasil diharapkan | Hasil aktual | Status | Dampak | Catatan/Bukti |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| BK-11 | Daftar siswa dan pencarian | Memastikan pencarian cepat | Minimal 10 siswa terdaftar | 1) Buka daftar siswa 2) Cari sebagian nama 3) Cari NIS | Hasil pencarian sesuai dan tampil cepat |  | Belum Diuji | Sedang |  |
| BK-12 | Detail siswa dan riwayat kelas | Memastikan riwayat mutasi terbaca | Siswa yang pernah pindah kelas | 1) Buka detail siswa 2) Amati riwayat kelas | Riwayat kelas tampil berurutan dengan tanggal |  | Belum Diuji | Sedang |  |
| BK-13 | Menghapus siswa beserta akun | Menguji tindakan permanen | Siswa uji khusus (bukan siswa nyata); paham data tidak kembali | 1) Buka detail siswa uji 2) Pilih hapus 3) Konfirmasi 4) Cek daftar dan audit | Data terhapus, hilang dari daftar, tercatat di audit log dan deletion ledger |  | Belum Diuji | Tinggi | Tindakan permanen — wajib memakai data uji, bukan siswa asli |

## D. Pengumuman dan pesan motivasi

| ID | Skenario | Tujuan | Prasyarat & data uji | Langkah | Hasil diharapkan | Hasil aktual | Status | Dampak | Catatan/Bukti |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| BK-14 | Membuat pengumuman dan menyimpannya sebagai draf | Memastikan draf tidak terbit | Akun Guru BK | 1) Buat pengumuman 2) Simpan sebagai draf 3) Cek dari akun siswa | Pengumuman tersimpan sebagai draf dan tidak terlihat siswa |  | Belum Diuji | Tinggi |  |
| BK-15 | Menerbitkan, mengubah, dan menghapus pengumuman | Memastikan siklus penuh | Satu pengumuman draf | 1) Terbitkan 2) Cek di akun siswa 3) Ubah isi 4) Hapus | Terbit langsung terlihat siswa; perubahan tampil; setelah dihapus tidak tampil lagi |  | Belum Diuji | Sedang |  |
| BK-16 | Mengelola pesan motivasi | Memastikan konten motivasi dapat dikelola | Akun Guru BK | 1) Tambah pesan motivasi 2) Ubah 3) Hapus 4) Cek di akun siswa | Pesan tampil untuk siswa dan berubah sesuai tindakan |  | Belum Diuji | Sedang |  |

## E. Kode aktivasi, laporan, keluhan

| ID | Skenario | Tujuan | Prasyarat & data uji | Langkah | Hasil diharapkan | Hasil aktual | Status | Dampak | Catatan/Bukti |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| BK-17 | Membuat kode aktivasi lalu memakainya untuk registrasi | Memastikan alur pendaftaran siswa | Satu kode aktivasi baru | 1) Buat kode aktivasi 2) Catat kode 3) Registrasi akun siswa baru dengan kode itu | Kode dapat dipakai satu kali dan registrasi berhasil |  | Belum Diuji | Tinggi | Jangan bagikan kode di dokumen UAT; tulis kode disamarkan |
| BK-18 | Mencabut kode aktivasi | Memastikan kode batal berlaku | Satu kode aktivasi belum dipakai | 1) Cabut kode 2) Coba registrasi dengan kode itu | Registrasi ditolak dengan pesan kode tidak berlaku |  | Belum Diuji | Tinggi |  |
| BK-19 | Laporan agregat | Memastikan laporan sesuai data | Data percakapan dan keluhan pada periode uji | 1) Buka laporan 2) Pilih periode 3) Bandingkan dengan hitungan manual | Angka laporan sesuai data sebenarnya untuk periode terpilih |  | Belum Diuji | Tinggi |  |
| BK-20 | Ekspor laporan CSV dan XLSX | Memastikan berkas terbuka benar | Laporan sudah tampil | 1) Ekspor CSV 2) Buka di pengolah angka 3) Ekspor XLSX 4) Buka | Berkas terunduh, terbuka tanpa rusak, kolom sesuai laporan di layar |  | Belum Diuji | Sedang |  |
| BK-21 | Keluhan siswa: daftar, filter, detail | Memastikan keluhan tertangani | Minimal tiga keluhan dengan status berbeda | 1) Buka daftar keluhan 2) Terapkan filter 3) Buka detail | Daftar, filter, dan detail sesuai; keluhan siswa lain tidak tampil |  | Belum Diuji | Sedang |  |

## F. Notifikasi, profil, di luar lingkup

| ID | Skenario | Tujuan | Prasyarat & data uji | Langkah | Hasil diharapkan | Hasil aktual | Status | Dampak | Catatan/Bukti |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| BK-22 | Notifikasi Guru BK | Memastikan notifikasi sampai | Siswa mengirim pesan baru | 1) Amati ikon notifikasi 2) Buka daftar 3) Tandai semua terbaca | Notifikasi tampil, jumlah berkurang sampai nol |  | Belum Diuji | Sedang |  |
| BK-23 | Profil dan ganti password | Memastikan data pribadi dapat diperbarui | Akun Guru BK | 1) Ubah nama dan telepon 2) Coba ubah NIP 3) Ganti password 4) Login ulang | Nama dan telepon tersimpan; NIP tidak dapat diubah; password baru berlaku |  | Belum Diuji | Tinggi |  |
| BK-24 | Status ketersediaan online/away | Memetakan kebutuhan | — | 1) Cari kontrol status di antarmuka | Kontrol tidak ada |  | Tidak Diuji | Rendah | Fitur `B` (B-17). Bila diminta, catat sebagai permintaan fitur baru |
