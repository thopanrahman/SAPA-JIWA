# Implementation Plan — SAPA JIWA

> **Catatan V2:** rencana ini adalah rencana historis V1. Lingkup V2 dan status implementasi aktual ada di [`V2-SCOPE.md`](V2-SCOPE.md) dan [`V2-IMPLEMENTATION-REPORT.md`](V2-IMPLEMENTATION-REPORT.md).

## Prinsip

Bangun fondasi data, autentikasi, otorisasi dan keamanan sebelum fitur lanjutan. Jangan meluncurkan ke seluruh siswa sebelum pengujian teknis, persetujuan sekolah dan kesiapan operasional selesai.

## Tahap 0 — Persiapan lingkungan

Hasil:
- Git repository siap.
- Versi PHP dan Composer kompatibel dengan versi Laravel yang dipilih.
- PostgreSQL dan alat administrasi database tersedia.
- Node.js/npm tersedia.
- VS Code dan terminal siap.
- File `.env` lokal tidak masuk Git.

Checklist:
- [ ] Periksa `where php`, `php -v`, `composer -V`, `node -v`, `npm -v`.
- [ ] Instal/konfigurasi PostgreSQL dan verifikasi `psql --version`.
- [ ] Verifikasi ekstensi PHP yang dibutuhkan Laravel dan PostgreSQL (`pdo_pgsql`).
- [ ] Catat versi runtime aktual di README.
- [ ] Jangan menginstal versi framework sebelum memeriksa dukungan resmi dan kompatibilitas dependency.

## Tahap 1 — Fondasi Laravel

Hasil:
- Proyek Laravel berjalan secara lokal.
- Koneksi PostgreSQL berhasil.
- Struktur folder dan konfigurasi dasar dipahami.
- Git commit awal tersedia.

Checklist:
- [ ] Buat proyek Laravel.
- [ ] Atur `.env` untuk PostgreSQL.
- [ ] Jalankan migration bawaan.
- [ ] Verifikasi koneksi dan query sederhana.
- [ ] Siapkan Tailwind dan Alpine sesuai pendekatan Laravel yang dipilih.
- [ ] Tambahkan README langkah setup lokal.

## Tahap 2 — Database dan otorisasi

Hasil:
- Migration untuk entitas inti.
- Relasi dan constraint.
- Role dan policy server-side.
- Data dummy untuk test.

Urutan:
1. Users dan role.
2. Classes, StudentRoster, StudentClassHistory.
3. ActivationCodes dan ActivationCodeUsages.
4. Complaints dan Conversations.
5. ConversationAssignments dan Messages.
6. Visibility tables dan Attachments.
7. Announcements, MotivationalMessages, Notifications.
8. PrivacyConsents, AuditLogs, deletion ledger.

Checklist:
- [ ] Buat migration bertahap dan dapat direview.
- [ ] Tambahkan foreign key, unique constraints dan index.
- [ ] Buat policy untuk setiap resource privat.
- [ ] Uji akses lintas siswa dan lintas Guru BK.
- [ ] Hindari migration destruktif tanpa persetujuan.

## Tahap 3 — Autentikasi dan registrasi

- [ ] Login untuk tiga role.
- [ ] Pendaftaran siswa dengan NIS dan kode aktivasi.
- [ ] Verifikasi email.
- [ ] Reset password siswa melalui token email dan bantuan Guru BK.
- [ ] Pembuatan akun Guru BK oleh Pengelola.
- [ ] Kewajiban ganti password awal Guru BK.
- [ ] Rate limiting dan session lifetime.
- [ ] Persetujuan privasi saat penggunaan pertama.

## Tahap 4 — Roster dan kode aktivasi

- [ ] Impor CSV/XLSX dengan preview.
- [ ] Validasi NIS unik, status, kelas dan data wajib.
- [ ] Riwayat perpindahan kelas.
- [ ] Kode aktivasi per kelas, expiry 7 hari dan kuota.
- [ ] Pencabutan kode lama saat kode baru dibuat.
- [ ] Locking/transaksi untuk registrasi serentak.
- [ ] Uji kode kedaluwarsa, dicabut, habis kuota dan kelas tidak cocok.

## Tahap 5 — Keluhan dan penugasan BK

- [ ] Pilihan perasaan dan kategori sesuai PRD.
- [ ] Form keluhan dan penyimpanan immutable.
- [ ] Flag urgent.
- [ ] Satu conversation per siswa setelah keluhan pertama.
- [ ] Pemilihan dan pergantian Guru BK.
- [ ] Riwayat assignment.
- [ ] Policy keluhan: Guru BK baru dapat membaca keluhan lama.
- [ ] Policy chat berdasarkan assignment.

## Tahap 6 — Chat real-time dan lampiran

- [ ] Kirim/simpan pesan sebelum broadcast.
- [ ] Reverb + Echo dan otorisasi channel.
- [ ] Status read dan unread.
- [ ] Edit pesan oleh pengirim dan label Diedit.
- [ ] Hide per akun untuk pesan/percakapan.
- [ ] Penyimpanan pesan saat penerima offline.
- [ ] Upload maksimal 5 file, 10 MB/file, 50 MB total.
- [ ] Validasi MIME/signature, blocklist, malware scan dan quarantine.
- [ ] Download privat dengan policy yang sama dengan chat.
- [ ] Uji batas akses Guru BK lama/baru pada HTTP, export, file dan WebSocket.

## Tahap 7 — Fitur pendukung

- [ ] Pengumuman.
- [ ] Pesan motivasi.
- [ ] Notifikasi website-only tanpa konten privat.
- [ ] Halaman Bantuan dan prosedur mendesak.
- [ ] Dashboard Guru BK.
- [ ] Pencarian dan filter.
- [ ] Laporan agregat CSV/XLSX dan individu PDF.
- [ ] Audit ekspor laporan.

## Tahap 8 — Retensi, backup dan keamanan

- [ ] Deaktivasi akun siswa lulus.
- [ ] Notifikasi berakhirnya retensi setelah satu tahun.
- [ ] Penghapusan permanen setelah keputusan Guru BK.
- [ ] Deletion ledger dan penghapusan lampiran/data turunan.
- [ ] Backup harian 30 hari dan arsip bulanan 3 bulan.
- [ ] Enkripsi dan lokasi backup terpisah.
- [ ] Notifikasi kegagalan backup.
- [ ] Uji restore terisolasi setiap tiga bulan.
- [ ] Terapkan deletion ledger setelah restore.
- [ ] Audit akses data sensitif, reset password, perubahan role, deletion, restore dan export.

## Tahap 9 — Pengujian penerimaan dan performa

- [ ] Unit test dan feature test.
- [ ] Uji role/authorization dan IDOR.
- [ ] Uji assignment Guru BK.
- [ ] Uji registrasi serentak dan kuota kode.
- [ ] Uji upload file berbahaya, spoof MIME dan ukuran.
- [ ] Uji session timeout, rate limit, CSRF dan XSS.
- [ ] Uji backup/restore/deletion ledger.
- [ ] Load test hingga 200 pengguna bersamaan.
- [ ] Verifikasi P95 ≤ 3 detik pada skenario yang disepakati.
- [ ] Verifikasi delivery chat ≤ 3 detik saat kedua pihak online.
- [ ] Uji browser dan perangkat mobile.
- [ ] Catat hasil dan perbaiki temuan sebelum go-live.

## Tahap 10 — Deployment dan serah terima

- [ ] Validasi server sekolah atau pilih VPS.
- [ ] Domain/subdomain dan DNS dimiliki sekolah.
- [ ] HTTPS/WSS aktif.
- [ ] Nginx, PHP-FPM, PostgreSQL, queue worker, Reverb dan scheduler berjalan.
- [ ] Firewall membatasi akses database.
- [ ] Backup off-server dan monitoring aktif.
- [ ] Email verifikasi/reset siap.
- [ ] SOP insiden, restore dan penghapusan disetujui.
- [ ] UAT oleh Guru BK dan pihak sekolah.
- [ ] Persetujuan kepala sekolah bersama Guru BK.
- [ ] Peluncuran ke seluruh siswa hanya setelah seluruh kriteria go-live terpenuhi.
- [ ] Serah terima repository, dokumentasi, akun dan prosedur kepada tim sekolah.

## Risiko utama yang harus diuji

1. Kebocoran chat akibat salah policy/assignment.
2. File berbahaya atau file privat dapat diakses publik.
3. Kuota kode aktivasi terlampaui saat pendaftaran bersamaan.
4. Data yang telah dihapus muncul kembali setelah restore.
5. WebSocket/worker tidak berjalan stabil di hosting.
6. Target 200 pengguna dan availability 99% tidak tercapai.
7. Kebijakan privasi dan prosedur keselamatan belum disahkan.

## Aturan go-live

Target 200 pengguna dan availability 99% adalah target kebutuhan, bukan klaim performa. Jangan menyatakan sistem siap produksi sebelum hasil load test, uji keamanan, backup/restore, UAT dan persetujuan sekolah tersedia.
