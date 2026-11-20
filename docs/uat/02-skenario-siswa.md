# Skenario UAT — Siswa

Dokumen ini berisi daftar skenario pengujian untuk peran **Siswa** (SMP/MTs). Nomor fitur mengacu pada `01-pemetaan-fitur.md`.

Aturan pengisian:

- Kolom **Hasil aktual** dan **Status** diisi saat pelaksanaan UAT, bukan sebelumnya.
- Status yang dipakai hanya: `Lulus`, `Gagal`, `Tidak Dapat Diuji`.
- Kolom **Bukti** diisi kode/nomor tangkapan layar yang aman dibagikan (tanpa isi pesan, tanpa identitas asli).
- Fitur berstatus **K** di pemetaan hanya boleh diuji bila layanan pendukung aktif (Reverb, SMTP). Jika tidak aktif, status = `Tidak Dapat Diuji`.
- Fitur berstatus **B** tidak diuji. Barisnya tetap ada agar tidak dianggap terlewat.

Jumlah skenario: **31**.

## A. Halaman publik (tanpa login)

| ID | Skenario | Tujuan | Prasyarat & data uji | Langkah | Hasil diharapkan | Hasil aktual | Status | Dampak | Catatan/Bukti |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| US-01 | Membuka beranda publik | Memastikan beranda tampil dan tidak butuh login | Browser; server berjalan | 1) Buka `/` 2) Gulir seluruh halaman | Beranda tampil utuh, tombol menuju Kenali Perasaan dan Ruang Cerita berfungsi |  | Belum Diuji | Tinggi |  |
| US-02 | Membuka Kenali Perasaan dan membuka penjelasan perasaan | Memastikan kartu perasaan interaktif | Browser | 1) Buka `/kenali-perasaan` 2) Klik salah satu kartu 3) Tutup dialog | Dialog berisi penjelasan muncul lalu tertutup tanpa memuat ulang halaman |  | Belum Diuji | Tinggi |  |
| US-03 | Membuka Ruang Cerita dan Pesan untuk Jiwa | Memastikan halaman informasi terbaca | Browser | 1) Buka `/cerita` 2) Buka `/pesan` | Kedua halaman tampil dan teks terbaca pada layar ponsel |  | Belum Diuji | Sedang |  |
| US-04 | Membuka Butuh Bantuan dan Tentang Kami | Memastikan jalur bantuan jelas | Browser | 1) Buka `/bantuan` 2) Buka `/tentang` | Halaman tampil; halaman bantuan menjelaskan cara menghubungi Guru BK |  | Belum Diuji | Sedang |  |

## B. Akun dan akses awal

| ID | Skenario | Tujuan | Prasyarat & data uji | Langkah | Hasil diharapkan | Hasil aktual | Status | Dampak | Catatan/Bukti |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| US-05 | Registrasi dengan kode aktivasi valid | Memastikan siswa dapat membuat akun | Kode aktivasi aktif dari Guru BK; NIS ada di roster | 1) Buka `/register` 2) Isi data 3) Masukkan kode aktivasi 4) Kirim | Akun dibuat, siswa diarahkan ke persetujuan privasi atau dashboard |  | Belum Diuji | Tinggi |  |
| US-06 | Registrasi dengan kode tidak valid (negatif) | Memastikan kode salah ditolak | Kode acak yang tidak terdaftar | 1) Buka `/register` 2) Isi data 3) Masukkan kode salah 4) Kirim | Muncul pesan kesalahan pada kolom kode, akun tidak dibuat |  | Belum Diuji | Tinggi |  |
| US-07 | Registrasi dengan NIS yang sudah terpakai (negatif) | Memastikan tidak ada akun ganda | NIS yang sudah memiliki akun | 1) Buka `/register` 2) Isi data dengan NIS terpakai 3) Kirim | Muncul pesan kesalahan, tidak ada akun kedua |  | Belum Diuji | Tinggi |  |
| US-08 | Login benar dan login salah | Memastikan autentikasi bekerja | Akun siswa aktif | 1) Login dengan password salah 2) Login dengan password benar | Percobaan salah ditolak dengan pesan; percobaan benar masuk ke dashboard |  | Belum Diuji | Tinggi |  |
| US-09 | Persetujuan privasi | Memastikan siswa memahami dan menyetujui | Akun baru | 1) Buka halaman privasi 2) Baca 3) Setujui | Persetujuan tersimpan, siswa dapat memakai fitur |  | Belum Diuji | Tinggi |  |
| US-10 | Lupa password (butuh email) | Menguji pemulihan akun | SMTP aktif; email siswa nyata milik penguji | 1) Klik Lupa password 2) Isi email 3) Buka tautan di email 4) Set password baru 5) Login | Tautan diterima, password berubah, login berhasil dengan password baru |  | Belum Diuji | Sedang | Status `K` — tanpa SMTP tulis "Tidak Dapat Diuji" |

## C. Dashboard dan profil

| ID | Skenario | Tujuan | Prasyarat & data uji | Langkah | Hasil diharapkan | Hasil aktual | Status | Dampak | Catatan/Bukti |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| US-11 | Dashboard menampilkan data aktual | Memastikan kartu tidak berisi angka karangan | Siswa punya 1 percakapan dengan pesan belum dibaca dan minimal 1 pengumuman terbit | 1) Login 2) Amati kartu dashboard | Nama, kelas, jumlah pesan belum dibaca, dan pengumuman terbaru sesuai kondisi sebenarnya |  | Belum Diuji | Tinggi |  |
| US-12 | Tampilan ponsel dan tema | Memastikan navigasi nyaman di ponsel | Browser mode ponsel 360x640 | 1) Buka dashboard di mode ponsel 2) Buka menu 3) Ganti tema terang/gelap | Menu samping terbuka dan tertutup rapi; tema berganti dan tetap tersimpan setelah muat ulang |  | Belum Diuji | Sedang |  |
| US-13 | Mengubah nama tampilan dan email | Memastikan profil dapat diperbarui | SMTP aktif bila mencoba verifikasi email | 1) Buka Profil 2) Ubah nama tampilan 3) Ubah email 4) Simpan | Perubahan tersimpan; bila email diubah muncul status belum terverifikasi |  | Belum Diuji | Sedang |  |
| US-14 | NIS, kelas, dan nama resmi tidak dapat diubah (negatif) | Memastikan data resmi terlindungi | Halaman profil | 1) Buka Profil 2) Coba ubah NIS, kelas, nama resmi 3) Simpan | Field terkunci atau perubahan ditolak dengan pesan; data resmi tidak berubah |  | Belum Diuji | Tinggi |  |
| US-15 | Ganti password | Memastikan password dapat diganti sendiri | Akun siswa | 1) Buka Ganti Password 2) Isi password lama dan baru 3) Simpan 4) Logout 5) Login dengan password baru | Password berubah dan login berhasil dengan password baru |  | Belum Diuji | Tinggi |  |

## D. Ruang chat konseling

| ID | Skenario | Tujuan | Prasyarat & data uji | Langkah | Hasil diharapkan | Hasil aktual | Status | Dampak | Catatan/Bukti |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| US-16 | Membuka ruang chat pertama kali | Memastikan ruang konseling terbentuk | Akun siswa tanpa percakapan | 1) Login 2) Buka menu chat 3) Ikuti tombol mulai konseling | Satu ruang permanen terbentuk dan terbuka; percakapan sama tidak terbentuk dua kali |  | Belum Diuji | Tinggi |  |
| US-17 | Mengirim pesan teks | Memastikan pesan tersimpan dan tampil | Ruang chat terbuka | 1) Tulis pesan uji (bukan isi pribadi nyata) 2) Kirim | Pesan muncul di timeline dan tetap ada setelah muat ulang |  | Belum Diuji | Tinggi |  |
| US-18 | Menerima balasan tanpa muat ulang (butuh Reverb) | Menguji real-time | `php artisan reverb:start` berjalan; dua browser (siswa dan Guru BK) | 1) Guru BK membalas 2) Amati layar siswa tanpa memuat ulang | Balasan muncul otomatis; indikator status koneksi menunjukkan online |  | Belum Diuji | Tinggi | Status `K` — tanpa Reverb, aplikasi menampilkan "Mode tanpa real-time" dan ini bukan kegagalan |
| US-19 | Status terkirim dan dibaca | Memastikan tanda pesan benar | Satu pesan siswa sudah dibaca Guru BK | 1) Kirim pesan 2) Minta Guru BK membuka ruang 3) Amati tanda pada pesan | Tanda berubah dari terkirim menjadi dibaca setelah dibuka penerima |  | Belum Diuji | Sedang |  |
| US-20 | Mengubah pesan sendiri | Memastikan pesan dapat dikoreksi | Satu pesan milik siswa | 1) Pilih Ubah pada pesan 2) Ubah teks 3) Simpan | Teks berubah dan ditandai sudah diedit |  | Belum Diuji | Sedang |  |
| US-21 | Menyembunyikan pesan sendiri | Memastikan pesan dapat ditarik | Satu pesan milik siswa | 1) Pilih Sembunyikan 2) Konfirmasi | Pesan tidak lagi tampil sebagai isi utuh, ada penanda disembunyikan |  | Belum Diuji | Sedang |  |
| US-22 | Mengirim lampiran dan mengunduhnya | Memastikan lampiran privat berfungsi | Berkas uji aman (mis. gambar contoh 200 KB) | 1) Lampirkan gambar 2) Kirim 3) Unduh dari pesan | Berkas terkirim, dapat diunduh, dan hanya dapat dibuka oleh pihak berhak |  | Belum Diuji | Tinggi |  |
| US-23 | Batas lampiran (negatif) | Memastikan validasi berkas | Berkas 12 MB; 6 berkas sekaligus | 1) Lampirkan berkas 12 MB 2) Kirim 3) Ulangi dengan 6 berkas | Berkas melebihi batas ditolak dengan pesan jelas; batas 5 berkas, 10 MB per berkas, 50 MB total berlaku |  | Belum Diuji | Sedang |  |
| US-24 | Menandai pesan sebagai prioritas | Memastikan jalur darurat terlihat | Ruang chat terbuka | 1) Kirim pesan 2) Tandai prioritas | Pesan bertanda prioritas dan terlihat menonjol bagi Guru BK |  | Belum Diuji | Tinggi |  |
| US-25 | Membuka percakapan milik siswa lain (negatif) | Memastikan privasi terjaga | ID percakapan siswa lain (disiapkan fasilitator) | 1) Login sebagai siswa A 2) Akses URL percakapan siswa B | Akses ditolak (403 atau diarahkan), isi tidak tampil |  | Belum Diuji | Tinggi |  |

## E. Notifikasi, keluhan, pengumuman

| ID | Skenario | Tujuan | Prasyarat & data uji | Langkah | Hasil diharapkan | Hasil aktual | Status | Dampak | Catatan/Bukti |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| US-26 | Menerima dan membaca notifikasi | Memastikan notifikasi sampai dan dapat dibaca | Guru BK mengirim balasan atau mengumumkan sesuatu | 1) Amati ikon notifikasi 2) Buka daftar 3) Tandai satu terbaca 4) Tandai semua terbaca | Jumlah belum dibaca sesuai; setelah dibaca jumlah berkurang sampai nol |  | Belum Diuji | Sedang |  |
| US-27 | Membuat keluhan | Memastikan siswa dapat melapor | Akun siswa | 1) Buka Keluhan 2) Buat keluhan uji 3) Simpan | Keluhan tersimpan dan tampil di daftar milik siswa |  | Belum Diuji | Sedang |  |
| US-28 | Menyembunyikan keluhan sendiri | Memastikan keluhan dapat ditarik | Satu keluhan milik siswa | 1) Pilih Sembunyikan 2) Konfirmasi | Keluhan tidak tampil pada daftar aktif |  | Belum Diuji | Rendah |  |
| US-29 | Membaca pengumuman dan pesan motivasi | Memastikan konten terbaca | Ada pengumuman terbit dan pesan motivasi | 1) Buka Pengumuman 2) Buka Pesan Motivasi | Daftar dan isi tampil; pengumuman berstatus draf tidak terlihat siswa |  | Belum Diuji | Sedang |  |

## F. Di luar lingkup / menunggu keputusan

| ID | Skenario | Tujuan | Prasyarat & data uji | Langkah | Hasil diharapkan | Hasil aktual | Status | Dampak | Catatan/Bukti |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| US-30 | Hapus akun mandiri | Memetakan kebutuhan | — | 1) Cari menu hapus akun | Menu tidak ada |  | Tidak Diuji | Rendah | Fitur `B` (S-20). Bila diminta, catat sebagai permintaan fitur baru; perlu kebijakan sekolah |
| US-31 | Kontak darurat / hotline | Memetakan kebutuhan | — | 1) Cari nomor hotline di halaman bantuan | Tidak ada nomor |  | Tidak Diuji | Tinggi | Fitur `L` (S-21). Nomor dan prosedur harus diputuskan sekolah, tidak boleh dikarang |

## Ringkasan jumlah

| Kelompok | Jumlah skenario |
| --- | --- |
| Halaman publik | 4 |
| Akun dan akses awal | 6 |
| Dashboard dan profil | 5 |
| Ruang chat konseling | 10 |
| Notifikasi, keluhan, pengumuman | 4 |
| Di luar lingkup / menunggu keputusan | 2 |
| **Total** | **31** |
