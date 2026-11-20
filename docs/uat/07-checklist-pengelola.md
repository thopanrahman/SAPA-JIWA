# Checklist Pelaksanaan UAT — Pengelola Sistem

Lembar ini dipakai fasilitator saat mendampingi Pengelola Sistem. Satu lembar untuk satu peserta.

## Identitas sesi

| Butir | Isi |
| --- | --- |
| Tanggal dan jam |  |
| Nama fasilitator |  |
| Kode peserta |  |
| Perangkat | Laptop |
| Peramban |  |
| Basis data | Lingkungan uji (bukan data produksi) |

## Persiapan sebelum mulai

- [ ] Lingkungan yang dipakai adalah lingkungan uji, bukan data sekolah sebenarnya.
- [ ] Berkas contoh impor roster (format benar dan format salah) sudah tersedia.
- [ ] Minimal dua kelas uji dan sepuluh roster uji sudah ada.
- [ ] Peserta diberi tahu bahwa tindakan hapus bersifat permanen dan hanya dilakukan pada data uji.
- [ ] Peserta diberi tahu bahwa isi percakapan konseling tidak boleh dibuka atau dibaca dalam pengujian ini.

## Lembar per skenario

Status: `L` (Lulus), `G` (Gagal), `TDU` (Tidak Dapat Diuji).

| ID | Skenario singkat | Status | Waktu | Catatan pengamat | Bukti |
| --- | --- | --- | --- | --- | --- |
| PG-01 | Login benar dan login salah |  |  |  |  |
| PG-02 | Lupa password (butuh email) |  |  |  |  |
| PG-03 | Dashboard menampilkan data aktual |  |  |  |  |
| PG-04 | Tampilan ponsel dan tema |  |  |  |  |
| PG-05 | Menambah kelas baru |  |  |  |  |
| PG-06 | Mengubah data kelas |  |  |  |  |
| PG-07 | Menonaktifkan kelas |  |  |  |  |
| PG-09 | Daftar roster, filter, pencarian |  |  |  |  |
| PG-10 | Menambah roster |  |  |  |  |
| PG-11 | Menambah roster dengan NIS ganda |  |  |  |  |
| PG-12 | Detail roster |  |  |  |  |
| PG-13 | Mengoreksi nama resmi roster |  |  |  |  |
| PG-14 | Mutasi kelas dan riwayat kelas |  |  |  |  |
| PG-15 | Impor roster: unggah, pratinjau, konfirmasi |  |  |  |  |
| PG-16 | Impor roster dengan berkas bermasalah |  |  |  |  |
| PG-17 | Daftar akun, tambah akun, detail akun |  |  |  |  |
| PG-18 | Menonaktifkan akun |  |  |  |  |
| PG-20 | Audit log dan deletion ledger |  |  |  |  |
| PG-21 | Profil dan ganti password |  |  |  |  |
| PG-23 | Mengakses halaman Guru BK dari akun Pengelola |  |  |  |  |

PG-08, PG-19, PG-22, dan PG-24 tidak diuji karena fiturnya belum tersedia. Catat sebagai permintaan bila peserta menanyakannya.

## Pemeriksaan tata kelola data

| No | Pertanyaan | Jawaban peserta |
| --- | --- | --- |
| 1 | Apakah pembagian tugas antara Pengelola dan Guru BK sudah sesuai struktur sekolah? |  |
| 2 | Siapa yang berhak membuat kode aktivasi siswa di sekolah ini? |  |
| 3 | Apakah Pengelola perlu membaca isi percakapan konseling? Mengapa? |  |
| 4 | Berapa lama data konseling sebaiknya disimpan? |  |
| 5 | Siapa yang menangani permintaan penghapusan data siswa? |  |
| 6 | Apakah audit log sudah cukup untuk keperluan pemeriksaan internal? |  |

Jawaban pada bagian ini adalah bahan keputusan sekolah, bukan hasil pengujian teknis.

## Pemeriksaan keamanan dasar

| No | Butir | Hasil |
| --- | --- | --- |
| 1 | Akun Pengelola memakai password kuat dan tidak dibagikan |  |
| 2 | Akun siswa dan Guru BK tidak bisa membuka halaman Pengelola |  |
| 3 | Data uji dihapus atau lingkungan uji dimusnahkan setelah UAT |  |
| 4 | Tidak ada tangkapan layar berisi isi percakapan atau identitas siswa |  |
| 5 | Berkas hasil ekspor laporan disimpan di tempat terkendali |  |

## Ringkasan sesi

| Butir | Isi |
| --- | --- |
| Jumlah skenario lulus |  |
| Jumlah skenario gagal |  |
| Jumlah tidak dapat diuji |  |
| Temuan utama |  |
| Keputusan sekolah yang dibutuhkan |  |

## Pengesahan

| Peran | Nama | Tanda tangan dan tanggal |
| --- | --- | --- |
| Peserta Pengelola |  |  |
| Fasilitator |  |  |
| Penanggung jawab UAT |  |  |
