# Instruksi untuk AI Coding Agent — SAPA JIWA

Instruksi ini berlaku untuk seluruh pekerjaan coding pada repository SAPA JIWA.

## 1. Baca dokumen sebelum bekerja

Sebelum mengubah atau membuat kode, baca:
1. `AGENTS.md`
2. `PRD.md`
3. `docs/design.md`
4. Dokumen terkait di `docs/` seperti `SRS.md` dan `ERD.md`

Jika instruksi user hanya meminta satu perubahan kecil, tetap periksa konteks yang relevan sebelum mengubah kode.

## 2. Jangan mengarang atau mengubah keputusan produk

- `PRD.md` adalah sumber utama kebutuhan dan aturan bisnis.
- `docs/design.md` adalah sumber utama keputusan arsitektur dan teknis.
- Jika terjadi konflik, jangan memilih sendiri. Laporkan konflik, tunjukkan bagian yang bertentangan, dan minta keputusan pemilik proyek.
- Jangan mengubah aturan bisnis, role, batas akses, retensi, keamanan, stack, atau struktur data tanpa persetujuan eksplisit.
- Bedakan keputusan yang sudah ditetapkan, rekomendasi teknis, dan hal yang masih perlu validasi sekolah.
- Jangan menganggap fitur di luar ruang lingkup sebagai persetujuan untuk membangunnya.

## 3. Cara bekerja

- Kerjakan bertahap dalam perubahan kecil dan mudah ditinjau.
- Sebelum coding, jelaskan singkat rencana file/komponen yang akan diubah.
- Periksa struktur proyek yang benar-benar ada; jangan mengasumsikan Laravel sudah terpasang.
- Jangan menimpa atau menghapus file pengguna tanpa izin.
- Jangan menjalankan perintah destruktif, migrasi penghapusan data, reset database, atau force push tanpa persetujuan eksplisit.
- Jangan memasukkan data nyata siswa ke seeders, fixtures, log, screenshot, prompt, atau commit.
- Gunakan data sintetis untuk pengujian.
- Setelah perubahan, jalankan test/lint yang relevan dan laporkan hasil sebenarnya. Jangan mengklaim test lulus jika tidak dijalankan.
- Jika belum dapat menguji, sebutkan keterbatasannya dengan jelas.
- Hindari menambahkan dependency baru tanpa alasan; jelaskan manfaat dan dampaknya.

## 4. Aturan arsitektur

- Gunakan Laravel sebagai backend.
- Gunakan Blade, Tailwind CSS dan Alpine.js untuk UI.
- Gunakan PostgreSQL sebagai database.
- Gunakan Laravel Reverb + Laravel Echo untuk chat real-time melalui WebSocket.
- Mulai dengan modular monolith; jangan membuat microservices.
- Terapkan validasi, autentikasi, otorisasi dan aturan akses di server, bukan hanya menyembunyikan tombol di UI.
- Gunakan Laravel migrations, Eloquent/Query Builder dan transaksi database.
- Simpan lampiran secara privat; jangan membuat URL publik permanen.
- Rahasia, `.env`, password, token, private key dan kredensial tidak boleh masuk Git.
- Versi PHP, Laravel, Node dan dependency harus kompatibel menurut dokumentasi resmi pada waktu implementasi; verifikasi sebelum mengunci versi.

## 5. Aturan bisnis yang sangat penting

- Keluhan dan pesan chat adalah entitas terpisah. `Messages` tidak memiliki `complaint_id`.
- Satu siswa memiliki satu ruang percakapan permanen yang dibuat setelah keluhan pertama.
- Keluhan tidak memiliki status; siswa dan Guru BK tidak dapat mengubah isi keluhan setelah dikirim.
- Siswa dapat menyembunyikan keluhan/pesan/percakapan/lampiran dari tampilan akunnya sendiri sesuai aturan PRD; penyembunyian bukan penghapusan global.
- Pengirim dapat mengedit pesan sendiri; tampilkan penanda “Diedit”.
- Siswa memilih Guru BK saat pertama membuka chat dan dapat berpindah tanpa persetujuan.
- Guru BK baru dapat membaca semua keluhan lama, tetapi hanya pesan sejak awal assignment-nya.
- Guru BK lama hanya dapat membaca pesan selama periode assignment-nya.
- Penugasan tidak boleh tumpang tindih; setiap pesan harus terkait assignment yang berlaku.
- Terapkan pembatasan akses pada HTTP, API, ekspor, unduhan lampiran, notifikasi dan WebSocket.
- Flag urgent bukan kategori keluhan. Hanya siswa yang boleh menandai pesan chat urgent.
- Prioritas urgent memberi notifikasi kepada Guru BK, bukan Pengelola Sistem.
- Tidak ada booking konseling otomatis, aplikasi native, diagnosis otomatis, email activity notification, atau browser push pada versi awal.
- Penghapusan akun/riwayat siswa harus mengikuti persetujuan Guru BK, transaksi, audit dan deletion ledger. Jangan menghapus StudentRoster sebagai data induk sekolah.

## 6. Keamanan dan privasi

- Jangan pernah mencatat isi keluhan/chat atau password ke log.
- Jangan pernah menampilkan isi privat melalui notifikasi.
- Periksa otorisasi untuk setiap resource ID; hindari IDOR.
- Terapkan CSRF, output escaping, validasi server-side, rate limiting, dan session security.
- Lampiran: validasi MIME dan signature konten, blokir executable/script, scan malware, karantina sebelum tersedia, simpan privat.
- Gunakan transaksi/locking untuk kuota kode aktivasi dan operasi yang sensitif terhadap konkurensi.
- Password hash bcrypt dengan penanganan batas 72 byte yang aman.
- Akses Pengelola ke data sensitif harus tercatat di audit.
- Jangan gunakan data pribadi atau rahasia dalam contoh, dokumentasi publik, atau commit.

## 7. Database dan migrasi

- Pertahankan konsistensi dengan `docs/ERD.md`.
- Gunakan foreign key, unique constraints, index dan transaksi sesuai kebutuhan.
- Migration harus dapat ditinjau; hindari migration destruktif.
- Jangan mengubah data produksi atau menjalankan `migrate:fresh` tanpa persetujuan eksplisit.
- Buat seeders hanya dengan data dummy.
- Setiap perubahan skema harus memperbarui `docs/ERD.md` dan/atau `docs/design.md`.

## 8. Dokumentasi dan komunikasi

- Bahasa dokumentasi dan penjelasan kepada pemilik proyek: Bahasa Indonesia yang jelas.
- Jelaskan istilah teknis saat pertama kali digunakan.
- Jika mengubah perilaku, perbarui dokumentasi dan test.
- Laporkan: perubahan, file yang diubah, perintah yang dijalankan, hasil test, risiko, dan langkah berikutnya.
- Jika kebutuhan belum jelas, ajukan satu pertanyaan paling penting; jangan membuat asumsi diam-diam.

## 9. Prioritas implementasi

Ikuti `docs/implementation-plan.md`: lingkungan proyek → fondasi Laravel/database → autentikasi/otorisasi → roster dan aktivasi → keluhan/assignment/chat → lampiran/notifikasi/pengumuman/laporan → keamanan, performa, backup, uji penerimaan dan deployment.
