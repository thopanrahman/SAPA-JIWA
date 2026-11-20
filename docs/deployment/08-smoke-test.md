# Smoke Test Pasca-Deployment

Dijalankan setelah deployment disetujui, memakai **akun dan data uji**. Jangan memakai percakapan konseling nyata. Jangan mengirim email ke pengguna nyata.

Isi kolom Hasil dengan `Lulus`, `Gagal`, atau `Tidak Dapat Diuji`, beserta jam pengujian dan catatan.

## 1. Identitas pelaksanaan

| Butir | Isi |
| --- | --- |
| Tanggal dan jam |  |
| Domain yang diuji |  |
| Tag rilis |  |
| Pelaksana |  |
| Perangkat dan peramban |  |
| SMTP aktif | Ya / Tidak |
| Reverb aktif | Ya / Tidak |

## 2. Pemeriksaan dasar

| No | Butir | Cara memeriksa | Hasil |
| --- | --- | --- | --- |
| 1 | Health check | `curl -I https://<domain>/up` → 200 |  |
| 2 | Pengalihan HTTP ke HTTPS | `curl -I http://<domain>` → 301 ke https |  |
| 3 | Sertifikat sah | Peramban tanpa peringatan sertifikat |  |
| 4 | HSTS terkirim | Header respons memuat `Strict-Transport-Security` |  |
| 5 | `APP_ENV` production | `php artisan about` |  |
| 6 | `APP_DEBUG` mati | Halaman galat tidak menampilkan jejak kode |  |
| 7 | Aset termuat | CSS dan font tampil, tidak ada 404 di konsol peramban |  |
| 8 | Alamat WebSocket benar | `grep wsHost public/build/assets/*.js` menampilkan domain produksi, bukan `127.0.0.1` |  |
| 9 | Cookie sesi `Secure` | Peramban menampilkan cookie sesi dengan tanda Secure |  |
| 10 | Tidak ada galat di log | `storage/logs/laravel-*.log` bersih setelah pemeriksaan |  |

## 3. Halaman publik

| No | Butir | Hasil |
| --- | --- | --- |
| 1 | Beranda tampil |  |
| 2 | Kenali Perasaan tampil dan dialog terbuka |  |
| 3 | Ruang Cerita tampil |  |
| 4 | Pesan untuk Jiwa tampil |  |
| 5 | Butuh Bantuan tampil |  |
| 6 | Tentang Kami tampil |  |

## 4. Login tiap peran

| No | Butir | Hasil |
| --- | --- | --- |
| 1 | Siswa dapat masuk |  |
| 2 | Guru BK dapat masuk |  |
| 3 | Pengelola dapat masuk |  |
| 4 | Password salah ditolak dengan pesan generik |  |
| 5 | Akun nonaktif tidak dapat masuk |  |
| 6 | Logout mengakhiri sesi |  |

## 5. Dashboard

| No | Butir | Hasil |
| --- | --- | --- |
| 1 | Dashboard Siswa menampilkan data uji yang benar |  |
| 2 | Dashboard Guru BK menampilkan angka yang sesuai data uji |  |
| 3 | Dashboard Pengelola menampilkan status yang benar |  |
| 4 | Tampilan ponsel tidak terpotong |  |
| 5 | Tema terang dan gelap berfungsi |  |

## 6. Profil dan password

| No | Butir | Hasil |
| --- | --- | --- |
| 1 | Ubah nama tampilan tersimpan |  |
| 2 | NIS, kelas, dan nama resmi tidak dapat diubah |  |
| 3 | Ganti password berhasil dan login ulang dengan password baru |  |
| 4 | Lupa password mengirim email (bila SMTP aktif) |  |

## 7. Ruang chat

| No | Butir | Hasil |
| --- | --- | --- |
| 1 | Ruang chat terbentuk untuk siswa uji |  |
| 2 | Kirim pesan teks berhasil dan tersimpan setelah muat ulang |  |
| 3 | Guru BK membalas dan siswa menerima |  |
| 4 | Tanda dibaca berubah sesuai |  |
| 5 | Ubah pesan sendiri berhasil |  |
| 6 | Sembunyikan pesan sendiri berhasil |  |
| 7 | Siswa tidak dapat membuka percakapan siswa lain |  |
| 8 | Guru BK tidak dapat membuka percakapan di luar kewenangan |  |

## 8. Real-time

| No | Butir | Hasil |
| --- | --- | --- |
| 1 | Dua peramban terbuka; pesan muncul tanpa muat ulang |  |
| 2 | Indikator koneksi menunjukkan `online` |  |
| 3 | Saat Reverb dimatikan, muncul "Mode tanpa real-time" dan pengiriman pesan tetap berhasil |  |
| 4 | Setelah Reverb dinyalakan kembali, pesan baru masuk lagi |  |

## 9. Lampiran

| No | Butir | Hasil |
| --- | --- | --- |
| 1 | Unggah satu gambar uji berhasil |  |
| 2 | Unduh lampiran berhasil dan berkas terbuka |  |
| 3 | Berkas melebihi 10 MB ditolak dengan pesan jelas |  |
| 4 | Lebih dari 5 berkas ditolak |  |
| 5 | Lampiran tidak dapat diakses tanpa login |  |
| 6 | Lampiran tidak dapat diakses akun lain (uji dengan URL langsung) |  |

## 10. Notifikasi dan prioritas

| No | Butir | Hasil |
| --- | --- | --- |
| 1 | Notifikasi muncul setelah pesan baru |  |
| 2 | Tandai satu terbaca berfungsi |  |
| 3 | Tandai semua terbaca berfungsi |  |
| 4 | Penanda prioritas tampil bagi Guru BK |  |

## 11. Kode aktivasi (sesuai peran)

| No | Butir | Hasil |
| --- | --- | --- |
| 1 | Guru BK membuat kode aktivasi |  |
| 2 | Registrasi siswa dengan kode tersebut berhasil |  |
| 3 | Kode bekas pakai ditolak |  |
| 4 | Kode yang dicabut ditolak |  |
| 5 | Pengelola tidak memiliki menu kode aktivasi (sesuai kondisi saat ini) |  |

## 12. Kelas dan roster

| No | Butir | Hasil |
| --- | --- | --- |
| 1 | Tambah kelas berhasil |  |
| 2 | Ubah kelas tersimpan |  |
| 3 | Nonaktifkan kelas berfungsi |  |
| 4 | Tambah roster berhasil |  |
| 5 | NIS ganda ditolak |  |
| 6 | Mutasi kelas tercatat pada riwayat |  |
| 7 | Impor roster: unggah, pratinjau, konfirmasi |  |
| 8 | Impor roster dengan berkas salah ditolak tanpa data setengah jadi |  |

## 13. Audit dan governance

| No | Butir | Hasil |
| --- | --- | --- |
| 1 | Audit log memuat tindakan yang baru dilakukan |  |
| 2 | Deletion ledger mencatat penghapusan data uji |  |
| 3 | Retensi: `sapa:retention-notify` berjalan tanpa galat |  |

## 14. Backup dan restore

| No | Butir | Hasil |
| --- | --- | --- |
| 1 | `php artisan sapa:backup` berhasil di server |  |
| 2 | Dua berkas baru muncul pada `sapa:backup:list` |  |
| 3 | `pg_restore --list` pada dump berhasil |  |
| 4 | Arsip lampiran dapat dibuka dan jumlah berkas wajar |  |
| 5 | Scheduler menjalankan backup pada jadwal 01:00 (dicek keesokan hari) |  |
| 6 | Restore diuji pada basis data pemulihan terpisah |  |
| 7 | Aplikasi pada basis data pemulihan dapat login dan membaca data |  |

Butir 6 dan 7 hanya dijalankan pada lingkungan terisolasi, bukan pada basis data aktif.

## 15. Hasil akhir

| Butir | Isi |
| --- | --- |
| Jumlah butir lulus |  |
| Jumlah butir gagal |  |
| Jumlah tidak dapat diuji |  |
| Galat yang ditemukan |  |
| Keputusan | Lanjut / Perbaiki lalu ulangi / Rollback |
| Diputuskan oleh |  |
| Waktu selesai |  |

## 16. Aturan

1. Jangan memakai data konseling nyata.
2. Jangan mengirim email ke pengguna nyata.
3. Jangan menjalankan restore pada basis data aktif.
4. Jangan menghapus backup lama selama pengujian.
5. Simpan log dan tangkapan layar yang tidak memuat isi percakapan atau identitas siswa.
