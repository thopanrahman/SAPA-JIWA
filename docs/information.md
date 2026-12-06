# Pengumuman, Motivasi, Notifikasi, dan Bantuan SAPA JIWA V2

Dokumen ini menjelaskan fitur informasi V2. Tidak ada pengelolaan konten oleh Guru BK atau admin melalui aplikasi.

## 1. Pengumuman

| Aksi | Route | Peran |
|---|---|---|
| Daftar pengumuman terbit | `GET /pengumuman` | Semua pengguna terautentikasi |
| Baca detail pengumuman terbit | `GET /pengumuman/{announcement}` | Semua pengguna terautentikasi |

- Hanya pengumuman dengan `published_at` tidak null dan sudah lewat waktunya yang ditampilkan.
- Draf menghasilkan 403, bukan ditampilkan tersembunyi.
- Tidak ada route V2 untuk membuat, mengubah, atau menghapus pengumuman.
- `AnnouncementPolicy` mengizinkan `viewAny` untuk pengguna terautentikasi dan `view` hanya untuk pengumuman terbit.
- Pengumuman dapat memuat informasi jadwal kegiatan sekolah; jangan menuliskan data pribadi siswa.

Data pengumuman pada database lokal berasal dari seeder sintetis. Pada penggunaan nyata, pengumuman perlu dimasukkan melalui prosedur di luar aplikasi V2.

## 2. Pesan motivasi

- Halaman publik `GET /pesan-untuk-jiwa` menampilkan pesan motivasi dari tabel `motivational_messages` (maksimal 24 pesan terbaru) dan pesan statis bawaan halaman.
- Tidak ada nama, email, atau data pribadi penulis yang ditampilkan; label hanya "Pesan sistem" atau "Pesan SAPA JIWA".
- `source_type` membedakan pesan sistem (`system`) dan pesan tambahan (`counselor`) untuk kompatibilitas data V1.
- Tidak ada route V2 untuk menambah atau menghapus pesan motivasi.
- View `student/motivations/index.blade.php` dan `Student\MotivationalMessageController` masih ada di repository, tetapi **tidak memiliki route** di V2 sehingga tidak dapat diakses pengguna.
- Tidak ada klaim bahwa pesan ditulis atau dikirim oleh Guru BK.

## 3. Notifikasi internal

- `GET /notifikasi` — daftar notifikasi milik pengguna.
- `POST /notifikasi/{notification}/baca` — tandai satu notifikasi milik sendiri.
- `POST /notifikasi/baca-semua` — tandai semua notifikasi milik sendiri.
- Pengguna lain mendapat 403; tidak ada pembacaan lintas akun.
- Jumlah belum dibaca ditampilkan pada navigasi.

Pada V2, `NotificationService` sengaja tidak membuat notifikasi lintas pengguna:

- keluhan baru tidak mengirim notifikasi ke Guru BK/admin;
- pesan baru tidak mengirim notifikasi ke pengguna lain;
- kendala sistem tidak mengirim notifikasi ke admin.

Notifikasi yang ada hanya data milik pengguna sendiri (misalnya notifikasi sambutan dari seeder). Isi notifikasi selalu generik dan tidak memuat isi keluhan, isi pesan, atau data pribadi.

## 4. Halaman bantuan

- `GET /butuh-bantuan` (`route('bantuan')`) — publik, tanpa login.
- Memuat panduan keadaan mendesak: temui orang dewasa tepercaya, guru, atau Guru BK di sekolah; halaman ini bukan layanan darurat.
- Menjelaskan bahwa cerita dapat ditulis di Ruang Cerita dan bahwa aplikasi bukan pengganti pendampingan profesional.
- Tidak ada tautan ke fitur khusus siswa dari halaman publik; tamu diarahkan ke login/registrasi.
- Nomor kontak resmi sekolah masih berupa placeholder dan wajib diisi sebelum peluncuran.

## 5. Laporan kendala

- `GET/POST /laporkan-kendala` — semua pengguna terautentikasi.
- Kategori, judul, deskripsi, dan halaman terkait divalidasi di server.
- Identitas pelapor, role, sumber, status, dan severity tidak diterima dari form.
- Laporan disimpan sebagai `system_alerts` dan diberi kode referensi.
- Tidak ada UI admin V2 untuk menindaklanjuti laporan; laporan tetap tersimpan untuk pemeriksaan teknis di luar aplikasi.
- Isi laporan tidak boleh memuat data pribadi siswa, isi keluhan, atau isi pesan.

## 6. Pengujian

```powershell
php artisan test tests/Feature/Information tests/Feature/Public
```

Berkas uji utama:

- `tests/Feature/Information/AnnouncementTest.php` — pengumuman terbit vs draf, hak akses, motivasi, halaman bantuan.
- `tests/Feature/Information/NotificationTest.php` — isolasi notifikasi, tanda dibaca, tidak ada notifikasi lintas pengguna.
- `tests/Feature/Public/PublicPagesTest.php` — halaman publik dan CTA tamu.

Hasil penuh terakhir: **191 tes lulus, 1.960 assertion** (`php artisan test`, 6 Desember 2026).

## 7. Batasan

- Tidak ada pengelolaan pengumuman/motivasi dari aplikasi V2.
- Notifikasi tidak memakai WebSocket; muncul saat halaman dimuat ulang.
- Tidak ada preferensi atau pengarsipan notifikasi.
- Halaman bantuan masih statis; kontak sekolah belum diisi.
- Tidak ada UI admin untuk memeriksa laporan kendala.
