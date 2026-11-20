# Dokumentasi UAT SAPA JIWA

Kumpulan dokumen untuk pelaksanaan UAT (User Acceptance Testing) aplikasi SAPA JIWA di SMP/MTs.

## Status saat ini

| Butir | Status |
| --- | --- |
| Dokumen dan instrumen UAT | Selesai |
| Pelaksanaan UAT lapangan | **Belum dilaksanakan** |
| Uji tampilan visual di peramban | **Belum terverifikasi** |
| Uji mode real-time | **Belum terverifikasi** |
| Uji pengiriman email | **Belum terverifikasi** |

Dokumen pada folder ini disusun dari pemeriksaan kode, rute, pengendali, kebijakan akses, dan tampilan pada repository. Tidak ada hasil pengujian lapangan yang diklaim di dalamnya.

## Daftar dokumen

| No | Berkas | Isi | Dipakai oleh |
| --- | --- | --- | --- |
| 01 | `01-pemetaan-fitur.md` | Pemetaan fitur aktual per peran dengan status T/K/B/L | Semua |
| 02 | `02-skenario-siswa.md` | 31 skenario UAT peran Siswa | Fasilitator, pendamping siswa |
| 03 | `03-skenario-guru-bk.md` | 24 skenario UAT peran Guru BK | Fasilitator, Guru BK |
| 04 | `04-skenario-pengelola.md` | 24 skenario UAT peran Pengelola Sistem | Fasilitator, Pengelola |
| 05 | `05-checklist-siswa.md` | Lembar pelaksanaan dan pertanyaan penutup untuk siswa | Pendamping siswa |
| 06 | `06-checklist-guru-bk.md` | Lembar pelaksanaan dan pertanyaan alur kerja Guru BK | Fasilitator |
| 07 | `07-checklist-pengelola.md` | Lembar pelaksanaan, tata kelola data, dan keamanan dasar | Fasilitator |
| 08 | `08-panduan-fasilitator.md` | Tujuan, peran, jadwal, etika, cara menilai lulus/gagal | Fasilitator, penanggung jawab |
| 09 | `09-template-rekap-hasil.md` | Template rekap angka dan kesimpulan | Penanggung jawab UAT |
| 10 | `10-template-daftar-temuan.md` | Template daftar temuan, tingkat, dan prioritas | Pengamat |
| 11 | `11-checklist-persetujuan-privasi.md` | Daftar keputusan dan persetujuan sekolah | Kepala sekolah |
| 12 | `12-ringkasan-rekomendasi.md` | Ringkasan kelayakan, keputusan menunggu sekolah, hal belum terverifikasi | Penanggung jawab UAT |

## Urutan pemakaian

1. Baca `01-pemetaan-fitur.md` untuk mengetahui fitur yang benar-benar ada.
2. Siapkan tim dan jadwal memakai `08-panduan-fasilitator.md`.
3. Cetak lembar `05`, `06`, `07` sesuai jumlah peserta.
4. Jalankan sesi dan isi lembar. Catat temuan pada `10-template-daftar-temuan.md`.
5. Rekap hasil pada `09-template-rekap-hasil.md`.
6. Minta sekolah mengisi `11-checklist-persetujuan-privasi.md`.
7. Tulis kesimpulan pada `12-ringkasan-rekomendasi.md`.

## Legenda status fitur

| Kode | Arti |
| --- | --- |
| T | Tersedia dan dapat diuji langsung |
| K | Tersedia, tetapi membutuhkan layanan atau konfigurasi tambahan |
| B | Belum tersedia |
| L | Tidak termasuk ruang lingkup UAT |

## Aturan yang berlaku pada seluruh dokumen

1. Tidak memakai data konseling nyata, identitas siswa asli, atau lampiran pribadi.
2. Isi percakapan dan keluhan tidak disalin ke dokumen atau tangkapan layar yang dibagikan.
3. Kolom status tidak diisi sebelum skenario benar-benar dijalankan.
4. Nomor darurat, janji waktu tanggap, dan prosedur sekolah tidak dikarang; semua menunggu keputusan sekolah.
5. Fitur bertanda B tidak dijadikan syarat kelulusan UAT.

## Jumlah skenario

| Peran | Jumlah baris | Dapat diuji | Bertanda Tidak Diuji |
| --- | --- | --- | --- |
| Siswa | 31 | 29 | 2 |
| Guru BK | 24 | 23 | 1 |
| Pengelola Sistem | 24 | 20 | 4 |
| **Total** | **79** | **72** | **7** |

Angka ini adalah jumlah baris skenario pada dokumen, bukan hasil pengujian.
