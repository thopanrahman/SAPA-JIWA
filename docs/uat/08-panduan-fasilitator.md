# Panduan Fasilitator UAT SAPA JIWA

Panduan ini dipakai fasilitator untuk menjalankan UAT (User Acceptance Testing) SAPA JIWA di sekolah. Semua kegiatan di sini bersifat pengujian aplikasi, **bukan layanan konseling**.

## 1. Tujuan

1. Memastikan aplikasi dapat dipakai untuk kebutuhan nyata siswa dan Guru BK.
2. Menemukan masalah sebelum aplikasi dipakai siswa sungguhan.
3. Mengumpulkan masukan pengguna untuk perbaikan berikutnya.
4. Menghasilkan keputusan sekolah: layak dipakai, layak dengan perbaikan, atau belum layak.

## 2. Ruang lingkup

Yang diuji:

- Halaman publik, registrasi dengan kode aktivasi, login, persetujuan privasi.
- Dashboard, ruang chat konseling, lampiran privat, notifikasi.
- Pengelolaan siswa, pengumuman, pesan motivasi, kode aktivasi, laporan.
- Pengelolaan kelas, roster, akun, audit log.
- Tampilan di ponsel dan di laptop.

Yang tidak diuji:

- Fitur yang belum tersedia (lihat penanda `B` pada `01-pemetaan-fitur.md`).
- Konten kebijakan sekolah, nomor hotline, dan prosedur rujukan — belum ditetapkan sekolah.
- Beban besar (ratusan pengguna serentak).

## 3. Peran tim

| Peran | Tugas |
| --- | --- |
| Penanggung jawab UAT | Menetapkan jadwal, menyetujui hasil, menandatangani laporan |
| Fasilitator | Memandu sesi, menjaga etika, memastikan lembar terisi |
| Pengamat | Mencatat temuan, mengukur waktu, mengambil bukti yang aman |
| Peserta Guru BK | Menjalankan skenario Guru BK |
| Peserta Pengelola | Menjalankan skenario Pengelola |
| Peserta siswa | Menjalankan skenario Siswa, didampingi |

Jumlah peserta minimum yang disarankan: 1 Guru BK, 1 Pengelola, 3 siswa dengan tingkat kenyamanan berbeda dalam memakai ponsel.

## 4. Persiapan teknis

1. Pastikan aplikasi berjalan di lingkungan uji, bukan data sekolah sebenarnya.
2. Siapkan akun uji untuk setiap peran.
3. Bila akan menguji real-time, jalankan layanan real-time terlebih dahulu dan catat apakah aktif.
4. Bila akan menguji lupa password, pastikan pengiriman email aktif. Bila tidak, tandai skenario sebagai `Tidak Dapat Diuji`.
5. Siapkan berkas uji: gambar kecil untuk lampiran, berkas impor roster format benar dan format salah.
6. Siapkan lembar checklist cetak: `05`, `06`, `07`.

## 5. Susunan sesi yang disarankan

| Sesi | Peserta | Durasi | Keluaran |
| --- | --- | --- | --- |
| 1 | Pengelola | 90 menit | Checklist Pengelola terisi, temuan awal |
| 2 | Guru BK | 120 menit | Checklist Guru BK terisi, temuan alur kerja |
| 3 | Siswa (3 orang, terpisah) | 60 menit per orang | Checklist Siswa terisi, masukan bahasa dan tampilan |
| 4 | Pengamat | 60 menit | Daftar temuan dirapikan dan diberi prioritas |
| 5 | Penanggung jawab + sekolah | 60 menit | Keputusan kelayakan dan rencana tindak lanjut |

Setiap sesi dibuka dengan penjelasan tujuan dan ditutup dengan ringkasan lisan.

## 6. Alur satu sesi

1. **Pembukaan (5 menit).** Jelaskan bahwa ini pengujian aplikasi, bukan konseling. Tidak ada jawaban salah.
2. **Aturan data (3 menit).** Peserta hanya memakai data uji. Tidak menuliskan cerita pribadi nyata ke dalam aplikasi.
3. **Demonstrasi singkat (5 menit).** Fasilitator menunjukkan satu alur, lalu berhenti.
4. **Peserta mencoba (utama).** Fasilitator diam, mengamati, dan mencatat. Bantuan hanya diberikan bila peserta benar-benar berhenti lebih dari dua menit.
5. **Pencatatan temuan.** Setiap kebingungan dicatat pada `10-template-daftar-temuan.md` beserta langkah yang dilakukan peserta.
6. **Pertanyaan penutup.** Ajukan pertanyaan penutup pada lembar checklist.
7. **Penutupan (5 menit).** Ucapkan terima kasih, jelaskan bahwa masukan akan ditindaklanjuti.

Aturan penting saat mendampingi: jangan mengarahkan jawaban. Bila peserta bertanya "apakah ini benar?", jawab "silakan coba apa yang menurut Anda paling wajar".

## 7. Etika dan perlindungan siswa

1. Pengujian memakai data uji. Identitas siswa asli tidak ditulis pada dokumen UAT.
2. Isi percakapan, keluhan, dan lampiran tidak boleh disalin ke dokumen, grup pesan, atau tangkapan layar yang dibagikan.
3. Tangkapan layar hanya boleh menampilkan bagian antarmuka yang kosong atau data uji yang sudah disamarkan.
4. Bila peserta siswa menyampaikan masalah pribadi yang serius saat sesi, hentikan pengujian dan ikuti prosedur sekolah yang berlaku bersama Guru BK. Fasilitator tidak menangani sendiri dan tidak menjanjikan bantuan.
5. Peserta siswa boleh berhenti kapan saja tanpa diminta alasan.
6. Aplikasi tidak menampilkan nomor darurat. Fasilitator tidak boleh mengarang nomor atau janji layanan.

## 8. Cara mencatat temuan

Satu temuan ditulis satu baris. Isi minimal:

- apa yang dilakukan peserta,
- apa yang diharapkan,
- apa yang terjadi,
- tingkat gangguan bagi pengguna,
- perangkat dan peramban yang dipakai.

Tingkat gangguan yang dipakai:

| Tingkat | Arti |
| --- | --- |
| Kritis | Pengguna tidak dapat menyelesaikan tujuan utama, atau data bocor ke pihak yang tidak berhak |
| Tinggi | Ada cara lain untuk menyelesaikan tujuan, tetapi membingungkan atau berisiko salah paham |
| Sedang | Mengganggu kenyamanan, tidak menghalangi tujuan |
| Rendah | Kosmetik, salah tulis, atau usulan perbaikan kecil |

## 9. Cara menentukan lulus

Satu skenario dinyatakan `Lulus` bila hasil yang diharapkan tercapai penuh tanpa bantuan fasilitator.

Satu skenario dinyatakan `Gagal` bila hasil yang diharapkan tidak tercapai, muncul kesalahan, atau peserta memerlukan arahan teknis untuk melewatinya.

Satu skenario dinyatakan `Tidak Dapat Diuji` bila layanan pendukung tidak aktif (misalnya pengiriman email atau mode real-time), atau bila fiturnya belum tersedia.

Keputusan akhir sesi memakai aturan berikut:

| Kondisi | Kesimpulan yang disarankan |
| --- | --- |
| Tidak ada temuan Kritis, temuan Tinggi sudah punya rencana perbaikan | Layak dipakai dengan perbaikan |
| Ada satu temuan Kritis | Belum layak dipakai sampai diperbaiki |
| Lebih dari sepertiga skenario Gagal | Belum layak dipakai |
| Semua skenario utama lulus, temuan hanya Sedang dan Rendah | Layak dipakai |

## 10. Hal yang tidak boleh dilakukan fasilitator

1. Mengubah kode, basis data, atau konfigurasi aplikasi saat sesi berlangsung.
2. Mengisi kolom status sebelum peserta benar-benar mencoba.
3. Menuliskan "Lulus" untuk skenario yang tidak dijalankan.
4. Menjanjikan tanggal perbaikan atau tanggal peluncuran.
5. Memakai data siswa nyata sebagai bahan uji.
6. Mengarang nomor darurat, janji layanan, atau kebijakan sekolah.

## 11. Berkas yang wajib diserahkan setelah UAT

| Berkas | Diisi oleh |
| --- | --- |
| `05-checklist-siswa.md` | Pendamping siswa |
| `06-checklist-guru-bk.md` | Fasilitator sesi Guru BK |
| `07-checklist-pengelola.md` | Fasilitator sesi Pengelola |
| `10-template-daftar-temuan.md` | Pengamat |
| `09-template-rekap-hasil.md` | Penanggung jawab UAT |
| `11-checklist-persetujuan-privasi.md` | Kepala sekolah atau penanggung jawab data |
| `12-ringkasan-rekomendasi.md` | Penanggung jawab UAT |
