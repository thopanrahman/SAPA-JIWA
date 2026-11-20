# Pemetaan Fitur Aktual — Dasar UAT SAPA JIWA

Dokumen ini adalah hasil audit fitur pada repository SAPA JIWA (branch `master`, HEAD `815f8f2` + perubahan Tahap 5 yang belum di-commit saat dokumen dibuat). Tujuannya memastikan skenario UAT hanya menguji fitur yang benar-benar ada.

Legenda status:

- **T** — Tersedia dan dapat diuji langsung.
- **K** — Tersedia tetapi membutuhkan layanan/konfigurasi tambahan.
- **B** — Belum tersedia.
- **L** — Tidak termasuk ruang lingkup UAT.

Sumber pemeriksaan: `php artisan route:list`, `routes/web.php`, controller, policy, service, dan Blade view.

## 1. Siswa

| No | Fitur | Status | Bukti teknis / catatan |
| --- | --- | --- | --- |
| S-01 | Enam halaman publik (Beranda, Kenali Perasaan, Ruang Cerita, Pesan untuk Jiwa, Butuh Bantuan, Tentang Kami) | T | `home`, `kenali-perasaan`, `story`, `messages`, `bantuan`, `tentang` |
| S-02 | Kartu Kenali Perasaan interaktif (dialog penjelasan) | T | `resources/views/public/feelings.blade.php` (dialog + tombol tutup) |
| S-03 | Registrasi akun dengan kode aktivasi | K | `register` mewajibkan `activation_code`; kode dibuat Guru BK |
| S-04 | Login, logout, lupa/reset password | K | Login tersedia; reset password butuh pengiriman email (mailer saat ini `log`) |
| S-05 | Persetujuan privasi | T | `privacy.show`, `privacy.store` |
| S-06 | Dashboard Siswa | T | `student.dashboard` (data roster, chat, notifikasi, pengumuman) |
| S-07 | Halaman bantuan pengguna | T | route `help` |
| S-08 | Ruang chat dengan Guru BK (satu ruang permanen) | T | `student.conversation.show`, `student.conversation.assign` |
| S-09 | Mengirim dan menerima pesan | T | `messages.store` (HTTP) |
| S-10 | Pengiriman pesan real-time tanpa muat ulang | K | Butuh `php artisan reverb:start` + Echo; tanpa itu tersedia fallback "Mode tanpa real-time" |
| S-11 | Status terkirim/dibaca | T | `MessageService::markRead`, event `MessageRead`, penanda `data-read-tick` |
| S-12 | Edit dan sembunyikan pesan sendiri | T | `messages.update`, `messages.hide` |
| S-13 | Upload dan unduh lampiran privat | T | `AttachmentService` (maks. 5 file, 10 MB/file, 50 MB total) |
| S-14 | Penanda pesan prioritas (urgent) | T | `is_urgent`, hanya siswa yang dapat menandai |
| S-15 | Notifikasi | T | `notifications.index`, `notifications.read`, `notifications.read-all` |
| S-16 | Ubah email profil + verifikasi email | K | `profile.update`; pengiriman tautan verifikasi butuh SMTP aktif (`verification.send`) |
| S-17 | NIS, kelas, nama resmi read-only | T | `ProfileController` memakai aturan `prohibited` |
| S-18 | Keluhan (buat, lihat, sembunyikan) | T | `student.complaints.*` |
| S-19 | Pengumuman dan pesan motivasi untuk siswa | T | `student.announcements.*`, `student.motivations.index` |
| S-20 | Hapus akun mandiri | B | Tidak ada route |
| S-21 | Kontak darurat / hotline | L | Sengaja tidak dibuat (menunggu keputusan sekolah) |

## 2. Guru BK

| No | Fitur | Status | Bukti teknis / catatan |
| --- | --- | --- | --- |
| B-01 | Login dan logout | K | Login tersedia; reset password butuh email |
| B-02 | Dashboard Guru BK | T | `counselor.dashboard` (statistik aktual + percakapan terakhir) |
| B-03 | Daftar percakapan sesuai kewenangan | T | `counselor.conversations.index` |
| B-04 | Membuka percakapan dan membalas | T | `counselor.conversations.show`, `messages.store` |
| B-05 | Status dibaca pesan | T | `MessageService::markRead` |
| B-06 | Penanda prioritas dari siswa | T | Tampil di daftar dan timeline |
| B-07 | Detail siswa + riwayat kelas | T | `counselor.students.show` (`classHistories`) |
| B-08 | Daftar siswa + pencarian | T | `counselor.students.index` |
| B-09 | Pengumuman (buat/ubah/hapus/draf/terbit) | T | `counselor.announcements.*` |
| B-10 | Pesan motivasi | T | `counselor.motivations.*` |
| B-11 | Kode aktivasi (buat, lihat, cabut) | T | `counselor.activation-codes.*` |
| B-12 | Laporan agregat + ekspor CSV/XLSX | T | `counselor.reports.index`, `.export` |
| B-13 | Keluhan siswa (daftar, filter, detail) | T | `counselor.complaints.*` |
| B-14 | Notifikasi | T | `notifications.*` |
| B-15 | Profil: nama, telepon, email; NIP read-only | T | `ProfileController`, verifikasi email butuh SMTP (K) |
| B-16 | Ganti password | T | `password.change.edit/update` |
| B-17 | Status ketersediaan Guru BK (online/away) | B | Hanya `last_seen_at`; tidak ada kontrol status |
| B-18 | Menghapus roster siswa beserta akun | T | `counselor.students.destroy` (permanen, ada audit + ledger) |

## 3. Pengelola Sistem

| No | Fitur | Status | Bukti teknis / catatan |
| --- | --- | --- | --- |
| P-01 | Login dan logout | K | Login tersedia; reset password butuh email |
| P-02 | Dashboard Pengelola | T | `admin.dashboard` |
| P-03 | Manajemen kelas: daftar, tambah, ubah, aktif/nonaktif | T | `admin.classes.index/create/store/edit/update` |
| P-04 | Hapus kelas | B | Tidak ada route delete (kelas dinonaktifkan) |
| P-05 | Manajemen roster: daftar, filter, pencarian | T | `admin.rosters.index` |
| P-06 | Tambah roster dan detail roster | T | `admin.rosters.create/store/show` |
| P-07 | Koreksi nama resmi roster | T | `admin.rosters.edit/update` |
| P-08 | Mutasi kelas + riwayat kelas | T | `RosterService::transferClass`, `student_class_histories` |
| P-09 | Impor roster (unggah, preview, konfirmasi) | T | `admin.rosters.import`, `.import.preview`, `.import.confirm` |
| P-10 | Manajemen akun: daftar, tambah, detail, aktif/nonaktif | T | `admin.users.*` |
| P-11 | Ubah role akun dari UI | B | Role dikunci; hanya Guru BK yang dapat dibuat |
| P-12 | Audit log | T | `admin.audit.index` |
| P-13 | Deletion ledger | T | `admin.audit.ledger` |
| P-14 | Profil dan ganti password | T | `profile.*`, `password.change.*` |
| P-15 | Membaca isi percakapan konseling | B | Tidak ada route chat untuk Pengelola; policy `view` mengizinkan tetapi UI/route tidak tersedia — perlu keputusan sekolah |
| P-16 | Mengelola kode aktivasi dari akun Pengelola | B | Fitur kode aktivasi berada di role Guru BK |

## 4. Catatan penting untuk fasilitator

1. **Fitur berstatus K** tetap boleh diuji, tetapi hasil yang diharapkan harus menyebutkan konfigurasi yang dipakai. Jika layanan pendukung tidak aktif, catat sebagai "Tidak Dapat Diuji", bukan "Gagal".
2. **Fitur berstatus B** tidak boleh dijadikan skenario kelulusan. Jika peserta menanyakannya, catat sebagai "Permintaan fitur baru".
3. **Kekurangan visual yang sudah diketahui** (dari Tahap 5, sengaja belum diperbaiki): halaman sekunder Siswa/Guru BK (`keluhan`, `pengumuman`, `motivasi`, `siswa`, `laporan`) masih memakai aksen teal, bukan palet ungu SAPA JIWA. Ini boleh dicatat peserta sebagai temuan visual, bukan kegagalan fungsional.
4. **Real-time** hanya dapat diuji bila Reverb berjalan. Tanpa Reverb, aplikasi menampilkan "Mode tanpa real-time" dan pesan tetap tersimpan lewat HTTP.
5. Isi pesan, keluhan, dan lampiran **tidak boleh** disalin ke dokumen UAT atau tangkapan layar yang dibagikan.
