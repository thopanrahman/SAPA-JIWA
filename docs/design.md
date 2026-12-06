# Software Design Description (SDD) — SAPA JIWA

- Versi: 1.0
- Status: rancangan awal berdasarkan keputusan pemilik kebutuhan dan Dokumen Perencanaan v1.0 (7 November 2026).
- Catatan: detail yang membutuhkan persetujuan sekolah ditandai sebagai validasi sebelum produksi.

> **Catatan V2:** dokumen ini adalah rancangan historis V1. Perubahan V2 (dua role, registrasi mandiri, konseling simulasi, tanpa area admin/konselor) dijelaskan di [`V2-SCOPE.md`](V2-SCOPE.md) dan implementasinya di [`V2-IMPLEMENTATION-REPORT.md`](V2-IMPLEMENTATION-REPORT.md). Bila ada perbedaan, ketentuan V2 yang berlaku.

## 1. Prinsip desain

1. Modular monolith: satu aplikasi Laravel dengan modul domain yang terpisah secara logis; bukan microservices.
2. Server-side authorization: semua batas akses ditegakkan di backend.
3. Privacy by design: data keluhan, chat, lampiran dan laporan bersifat privat.
4. Auditability: akses dan tindakan sensitif dapat ditelusuri.
5. Maintainability: kode, repository, dokumentasi dan akun infrastruktur disiapkan agar dapat diserahterimakan kepada tim sekolah.
6. Data integrity: transaksi dan constraint digunakan untuk operasi penting.
7. Mobile-first: antarmuka responsif untuk ponsel dan desktop.

## 2. Stack teknologi

| Lapisan | Keputusan |
|---|---|
| Backend | Laravel (PHP) |
| UI | Blade + Tailwind CSS + Alpine.js |
| Database | PostgreSQL |
| Realtime | Laravel Reverb + Laravel Echo (WebSocket) |
| Penyimpanan awal | Private local storage |
| Evolusi storage | Siapkan abstraction/adapter agar object storage dapat ditambahkan |
| Web server produksi | Nginx |
| Runtime web | PHP-FPM |
| Queue dan proses persisten | Laravel queue worker dan Reverb |
| Process manager | Supervisor atau systemd |
| Scheduler | Laravel Scheduler via cron/systemd timer |
| OS produksi | Ubuntu Server LTS (rekomendasi) |
| Email | SMTP/layanan transaksional untuk verifikasi dan reset password |
| Version control | Git |

Versi runtime harus diverifikasi terhadap dokumentasi resmi Laravel dan dependency saat implementasi. Jangan mengasumsikan versi Laravel/PHP tertentu hanya dari rancangan. Composer lockfile menjadi catatan versi dependency aktual.

## 3. Arsitektur tingkat tinggi

```text
Browser Siswa / Guru BK / Pengelola
        |
      HTTPS
        |
   Nginx (production)
        |
    PHP-FPM
        |
   Laravel Application
   |       |        |
   |       |        +---- PostgreSQL
   |       |
   |       +------------- Private File Storage
   |
   +---- Queue / Scheduler
   |
   +---- Laravel Reverb (WebSocket)
             |
       Laravel Echo di browser

Laravel Application ---- SMTP/Email Provider
```

- HTTP request digunakan untuk halaman, form, autentikasi, API internal dan unduhan yang terotorisasi.
- WebSocket digunakan untuk menyampaikan pesan dan notifikasi secara real-time.
- PostgreSQL menyimpan data terstruktur.
- Lampiran disimpan privat, bukan di direktori publik.
- Email hanya untuk verifikasi dan pemulihan password; notifikasi aktivitas tetap di website.

## 4. Modul aplikasi

- Authentication & Authorization
- Student Roster & Class Management
- Activation Code
- Student Complaints & Feelings
- Conversation & Assignment
- Messaging & Realtime Delivery
- Attachments
- Announcements
- Motivational Messages
- Notifications
- Dashboard & Reports
- Privacy Consent
- Audit Log
- Retention, Deletion & Backup Administration

Modul boleh diorganisasi sebagai namespace/service/action/policy sesuai konvensi Laravel. Hindari membuat abstraksi berlebihan pada tahap awal.

## 5. Domain model dan relasi inti

Lihat `ERD.md` untuk rancangan entitas lengkap. Ringkasan:
- `Users` menyimpan akun dan role.
- `StudentRoster` menyimpan data induk siswa dari sekolah; `Users` siswa dihubungkan secara opsional satu-ke-satu.
- `Classes` dan `StudentClassHistory` menyimpan kelas dan riwayat kelas.
- `ActivationCodes` dan `ActivationCodeUsages` mengatur registrasi per kelas.
- `Complaints` menyimpan keluhan; `Messages` menyimpan chat. Keduanya tidak digabung dalam satu tabel.
- Satu `Conversations` per siswa; `ConversationAssignments` menyimpan histori Guru BK.
- `Messages.assignment_id` menunjuk assignment yang berlaku ketika pesan dibuat.
- Tabel visibilitas menyimpan penyembunyian per akun.
- Lampiran terkait pesan dan memiliki visibility per akun.
- `Notifications`, `Announcements`, `MotivationalMessages`, `PrivacyConsents`, `AuditLogs`, dan deletion ledger mendukung operasi.

## 6. Otorisasi Guru BK dan assignment

Akses chat adalah batas keamanan inti:
- Assignment memiliki `assigned_at` dan `ended_at`.
- Tidak boleh ada lebih dari satu assignment aktif untuk conversation yang sama.
- Saat assignment berubah, tutup assignment lama dan buat assignment baru secara transaksional.
- Pesan baru harus mereferensikan assignment aktif.
- Guru BK hanya boleh membaca pesan dengan assignment yang menjadi haknya.
- Guru BK baru boleh membaca seluruh keluhan lama, tetapi tidak otomatis memperoleh pesan chat lama.
- Guru BK lama tidak boleh membaca pesan yang dikirim setelah assignment-nya berakhir.
- Cek akses harus berada di Policy/service/query scope server-side; jangan mengandalkan filter UI.
- Terapkan aturan yang sama untuk file download, export, search, notification payload, broadcasting channel dan WebSocket authorization.
- Hindari mengirim konten sensitif dalam payload notifikasi.

## 7. Registrasi dan kode aktivasi

Alur:
1. Pengelola mengimpor roster resmi dengan preview dan validasi.
2. Guru BK membuat kode untuk satu kelas.
3. Sistem menghitung kuota berdasarkan jumlah siswa kelas tanpa akun.
4. Kode disimpan dalam bentuk hash, berlaku 7 hari.
5. Kode baru untuk kelas yang sama mencabut kode aktif sebelumnya.
6. Siswa mengirim NIS, nama, email, kode dan password.
7. Sistem memvalidasi roster, status aktif, kelas, akun yang sudah ada, kode, expiry, revocation dan kuota.
8. Gunakan transaction + row lock untuk konsumsi kuota.
9. Kirim verifikasi email; akun belum aktif sampai email diverifikasi.
10. Catat penggunaan kode tanpa mengizinkan satu roster record membuat akun kedua.

Kode tidak boleh disimpan plaintext setelah pembuatan; tampilkan hanya pada momen yang aman saat dibuat. Batasi percobaan dan respons error agar tidak membocorkan keberadaan NIS.

## 8. Keluhan, chat dan timeline

- Keluhan dan pesan merupakan tabel berbeda.
- `Messages` tidak mempunyai `complaint_id`.
- Timeline pada UI menggabungkan item berdasarkan timestamp, tetapi API/queries mempertahankan tipe dan sumber data.
- Keluhan menampilkan kategori, warna dan perasaan.
- `Complaints.is_urgent` menjadi prioritas merah yang berbeda dari warna kategori.
- `Messages.is_urgent` hanya dapat diatur oleh siswa.
- Pesan dapat diedit oleh pengirim; simpan `edited_at`.
- Sembunyikan pesan/keluhan/percakapan/lampiran menggunakan tabel visibility dengan unique pair `(resource_id,user_id)`; jangan hapus global.
- Pesan masuk baru mengembalikan percakapan tersembunyi ke daftar penerima.

## 9. Realtime dan notifikasi

- Gunakan Laravel Reverb sebagai server WebSocket dan Laravel Echo pada browser.
- Autentikasi dan otorisasi channel harus memverifikasi user dan assignment.
- Jangan broadcast konten chat kepada channel umum.
- Pesan disimpan di database terlebih dahulu; realtime adalah mekanisme delivery, bukan satu-satunya penyimpanan.
- Penerima offline tetap memperoleh pesan saat kembali online melalui query pesan yang belum dibaca.
- `read_at` diperbarui ketika penerima membuka/melihat pesan.
- Notifikasi website tidak boleh mengandung isi keluhan/chat.
- Urgent notification dikirim kepada Guru BK yang berwenang; bukan Pengelola Sistem.

## 10. Lampiran

- Batas 10 MB/file dan maksimal 5 file per pengiriman.
- Maksimal total 50 MB per pengiriman.
- Blokir executable/script dan format berbahaya.
- Validasi ekstensi, MIME dan file signature; jangan percaya nama file dari browser.
- Scan malware dan karantina sampai hasil scan aman.
- Simpan file di private storage dengan nama acak; jangan expose path filesystem.
- Download melalui controller/route yang memeriksa otorisasi resource dan assignment.
- Terapkan limit, rate limiting dan audit download sensitif.
- Retensi file mengikuti data chat; penghapusan riwayat siswa juga menghapus lampiran.
- Daftar final tipe file yang diizinkan harus disahkan sebelum produksi.

## 11. Keamanan aplikasi

- HTTPS wajib; WebSocket menggunakan WSS di produksi.
- ORM/prepared statements untuk mencegah SQL injection.
- Blade escaping dan sanitasi input sesuai konteks untuk XSS.
- CSRF protection pada form/session.
- Rate limit login, registrasi, kode aktivasi, reset password, upload dan endpoint sensitif.
- Pesan login generik untuk mencegah enumerasi akun.
- Password minimal 15 karakter; bcrypt dengan cost benchmark. Tangani limit 72 byte secara eksplisit.
- Session idle 30 menit; absolute lifetime Siswa/Guru BK 12 jam, Pengelola 8 jam.
- Cookie Secure, HttpOnly, SameSite; rotate session ID saat login.
- Invalidate session setelah reset/perubahan password.
- Secret hanya di environment server, jangan commit `.env`.
- Reset password menggunakan token/kode sekali pakai dan kedaluwarsa.
- Verifikasi email wajib sebelum aktivasi akun siswa.
- Tidak ada 2FA pada rilis awal.
- Akses data sensitif oleh Pengelola dicatat; jangan log password atau isi pesan/keluhan.

## 12. Audit log

Field minimal: actor, timestamp, action, target, result, dan metadata non-sensitif yang diperlukan.

Catat:
- Akses data sensitif.
- Penghapusan permanen.
- Restore database.
- Pembuatan/pencabutan kode aktivasi.
- Perubahan role dan akun.
- Reset password.
- Ekspor laporan.
- Perubahan konfigurasi penting.

Jangan mencatat setiap klik/navigasi biasa, password, isi keluhan, atau isi chat. Retensi satu tahun. Hanya Pengelola dapat mengelola audit; perubahan/penghapusan log tidak boleh diam-diam. Aksi penghapusan/retensi audit itu sendiri perlu dapat ditelusuri.

## 13. Retensi, deletion ledger dan backup

- Siswa aktif: data dipertahankan.
- Siswa lulus: akun dinonaktifkan, data disimpan satu tahun setelah kelulusan.
- Setelah satu tahun, Guru BK mendapat notifikasi; penghapusan dilakukan atas keputusan Guru BK, bukan otomatis.
- Penghapusan permanen dilakukan transaksional terhadap seluruh data SAPA JIWA milik siswa, termasuk file dan data turunan.
- Roster sekolah dipisahkan dari data akun SAPA JIWA.
- Simpan deletion ledger/tombstone minimal agar data yang sudah dihapus tidak hidup kembali dari backup.
- Backup harian retensi 30 hari; arsip bulanan retensi 3 bulan.
- Backup terenkripsi dan berada di server/lokasi terpisah.
- Backup gagal memberi notifikasi Pengelola.
- Restore hanya oleh Pengelola; uji restore triwulanan di lingkungan terisolasi.
- Setelah restore, verifikasi relasi dan terapkan deletion ledger sebelum layanan dibuka.
- Target RPO 24 jam dan RTO 12 jam; keduanya harus dibuktikan melalui latihan pemulihan.

## 14. Deployment dan infrastruktur

Rekomendasi produksi:
- Prioritaskan server milik sekolah jika memenuhi kebutuhan availability, keamanan, konektivitas, backup dan proses persisten.
- Alternatif: VPS berbiaya rendah.
- Shared hosting biasa tidak direkomendasikan untuk produksi karena dukungan WebSocket/worker dapat terbatas.
- Ubuntu Server LTS, Nginx, PHP-FPM, PostgreSQL.
- Supervisor/systemd untuk queue worker dan Reverb.
- Scheduler melalui cron/systemd timer.
- HTTPS/WSS dengan sertifikat TLS yang diperbarui otomatis.
- Monitoring CPU, RAM, disk, koneksi database, error aplikasi, queue lag, Reverb, backup dan uptime.
- Database tidak dibuka ke internet publik.
- Backup disimpan terpisah dari server utama.
- Domain/subdomain dan akun DNS/server sebaiknya dimiliki sekolah. Prioritaskan subdomain sekolah jika tersedia.
- Email transaksional dibutuhkan untuk verifikasi dan reset password.

## 15. Performa dan observability

Target:
- Page load ≤ 3 detik pada kondisi uji.
- Pemrosesan ≤ 3 detik.
- Delivery chat ≤ 3 detik ketika kedua pihak online.
- 200 pengguna bersamaan.
- Availability 99% per bulan termasuk maintenance.
- P95: setidaknya 95% request memenuhi batas 3 detik.

Uji beban harus menyatakan perangkat, jaringan, dataset, pola request dan definisi concurrency. Pantau latency, error rate, database saturation, queue lag, Reverb connections, storage dan uptime.

## 16. Hal yang harus divalidasi sekolah

- Kebijakan privasi, pengelolaan data anak dan persetujuan wali/orang tua bila relevan.
- SOP penanganan kasus urgent dan keadaan darurat.
- Roster resmi dan proses pembaruan.
- Server sekolah atau anggaran VPS.
- Kepemilikan domain/DNS dan email pengirim.
- Daftar file yang diizinkan serta malware scanner.
- Personel Guru BK dan tim penerima serah terima.
- Load test dan hasil uji availability.
