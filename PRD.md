# Product Requirements Document (PRD) — SAPA JIWA

- Versi: 1.0
- Baseline sumber: Dokumen Perencanaan SAPA JIWA v1.0, 7 November 2026, beserta keputusan pemilik kebutuhan pada percakapan perancangan.
- Status: baseline kebutuhan awal; kebijakan sekolah dan kesiapan infrastruktur harus divalidasi sebelum produksi.

## 1. Ringkasan produk

SAPA JIWA adalah website pendampingan dan komunikasi konseling siswa dengan Guru BK MTs Muhammadiyah 1 Samarinda. Website membantu siswa mengenali perasaan, menyampaikan keluhan, berkomunikasi privat dengan Guru BK, membaca pengumuman, dan memperoleh pesan motivasi.

Sistem bukan alat diagnosis, bukan pengganti pertimbangan profesional Guru BK, dan bukan layanan darurat.

## 2. Masalah dan tujuan

Sistem ditujukan untuk menyediakan kanal komunikasi yang lebih mudah diakses dan terdokumentasi antara siswa dan Guru BK, sekaligus membantu Guru BK mengelola keluhan dan percakapan secara terstruktur.

Tujuan:
- Memudahkan siswa menyampaikan keluhan secara privat.
- Memberi ruang bagi siswa mengenali dan memilih perasaan.
- Memungkinkan komunikasi dua arah melalui chat.
- Membantu Guru BK memprioritaskan laporan yang membutuhkan perhatian.
- Menyediakan pengumuman, informasi bantuan, dan pesan motivasi.
- Menyediakan pencatatan yang aman dan dapat diaudit.

## 3. Sasaran pengguna dan peran

### Siswa
- Mendaftar menggunakan NIS, email aktif, kode aktivasi kelas dan password.
- Melihat serta mengirim keluhan sendiri.
- Memilih Guru BK saat pertama kali membuka chat setelah keluhan pertama.
- Mengganti Guru BK tanpa persetujuan.
- Mengirim dan mengedit pesan miliknya sendiri.
- Menandai pesan atau keluhan sebagai prioritas/urgent sesuai ketentuan.
- Menyembunyikan keluhan, pesan, percakapan, atau lampiran dari tampilan akunnya sendiri sesuai aturan visibilitas.

### Guru BK
- Mengakses keluhan siswa sesuai aturan akses.
- Mengakses pesan chat hanya dalam periode penugasannya.
- Membuat, mengubah, dan menghapus pengumuman.
- Membuat pesan motivasi.
- Membuat dan mencabut kode aktivasi kelas.
- Mengonfirmasi penghapusan akun siswa dan menjalankan penghapusan permanen riwayat sesuai prosedur.
- Tidak dapat mengubah atau menghapus isi keluhan siswa.

### Pengelola Sistem
- Memiliki hak operasional penuh untuk pemeliharaan, debugging, pengelolaan akun, database, backup dan restore.
- Dapat mengakses data sensitif hanya untuk kebutuhan operasional yang sah; akses sensitif wajib tercatat.
- Dapat membuat, mengubah, menonaktifkan, mengaktifkan kembali, menghapus akun Guru BK dan mengelola penugasan/izin.
- Tidak boleh mengubah atau menghapus audit log secara diam-diam.

## 4. Ruang lingkup versi awal

Termasuk:
- Website berbahasa Indonesia, mobile-first, desktop didukung.
- Akun Siswa, Guru BK, Pengelola Sistem.
- Registrasi siswa berbasis NIS dan kode aktivasi kelas.
- Verifikasi email.
- Pilihan perasaan dan kategori keluhan.
- Keluhan terpisah dari pesan chat.
- Satu ruang percakapan permanen per siswa, dibuat setelah keluhan pertama.
- Chat real-time dengan WebSocket dan lampiran.
- Penugasan Guru BK dengan riwayat.
- Pengumuman, motivasi, notifikasi internal website.
- Dashboard, pencarian, laporan dan audit.
- Backup, restore dan penghapusan data terkontrol.

Tidak termasuk:
- Aplikasi native Android/iOS.
- Pemesanan/jadwal konseling tatap muka otomatis.
- Notifikasi aktivitas melalui email atau browser push.
- Diagnosis otomatis atau penilaian psikologis otomatis.
- Integrasi pihak ketiga yang belum disetujui.

Pengaturan jadwal konseling tatap muka dapat diinformasikan Guru BK melalui pengumuman dan dibicarakan melalui chat; tidak ada fitur booking pada versi awal.

## 5. Kategori keluhan dan perasaan

Kategori dan warna:
| Kategori | Warna |
|---|---|
| Akademik | Biru `#3B82F6` |
| Pertemanan | Pink `#EC4899` |
| Keluarga | Kuning `#EAB308` |
| Lingkungan | Hijau `#22C55E` |
| Pribadi | Ungu `#A855F7` |

Pilihan perasaan: Senang 😊, Sedih 😢, Marah 😡, Cemas 😰, Kecewa 😔, Bingung 😶, Lelah 😴.

Keluhan merupakan record tersendiri. Tidak ada status keluhan. Keluhan ditampilkan sebagai kartu/bubble dengan warna kategori; pesan chat tetap bubble chat biasa. Timeline menggabungkan tampilan keluhan dan pesan berdasarkan waktu, tetapi data keluhan dan pesan disimpan terpisah.

## 6. Aturan keluhan dan percakapan

- Siswa dapat mengirim banyak keluhan.
- Siswa tidak dapat mengedit atau menghapus keluhan yang sudah dikirim.
- Guru BK tidak dapat mengedit atau menghapus isi keluhan.
- Siswa dapat menyembunyikan keluhan dari tampilan akunnya sendiri; Guru BK tetap dapat melihat sesuai kewenangannya.
- Satu ruang percakapan permanen per siswa dibuat setelah keluhan pertama. Keluhan berikutnya menggunakan ruang yang sama.
- Chat bebas dan tidak terikat pada satu keluhan.
- Percakapan tidak dapat ditutup.
- Chat dapat digunakan kapan saja; Guru BK mungkin membalas kemudian.
- Pesan yang dikirim ketika penerima offline tetap disimpan dan tersedia saat penerima kembali online.
- `read_at` diisi ketika penerima benar-benar melihat pesan.

### Edit dan sembunyikan pesan
- Pengirim dapat mengedit pesan miliknya.
- Kedua pihak melihat penanda “Diedit” dan waktu edit.
- Riwayat versi edit tidak ditampilkan pada UI; audit perubahan dapat disimpan bila dibutuhkan.
- Penghapusan pesan adalah penyembunyian per akun, bukan penghapusan global.
- Percakapan dapat disembunyikan per akun. Pesan masuk baru membuat percakapan muncul kembali bagi penerima.
- Lampiran dapat disembunyikan dari tampilan pengirim sendiri; pengguna lain yang berhak tetap dapat melihatnya.

## 7. Prioritas dan keselamatan

- `Complaints.is_urgent` adalah penanda prioritas, bukan kategori.
- Siswa juga dapat menandai pesan chat sebagai urgent; hanya siswa yang boleh mengatur flag tersebut.
- Penggunaan urgent ditujukan untuk ancaman, kekerasan, perundungan, atau risiko menyakiti diri.
- Guru BK menerima notifikasi prioritas; Pengelola Sistem tidak menerima notifikasi prioritas keluhan.
- Sistem tidak menjanjikan respons seketika.
- Halaman Bantuan harus mengarahkan siswa untuk segera menemui orang dewasa tepercaya atau petugas sekolah secara langsung jika berada dalam bahaya atau membutuhkan bantuan segera.

## 8. Registrasi dan kode aktivasi

Data induk siswa berasal dari roster resmi sekolah: NIS, nama, kelas, status aktif. Siswa menggunakan NIS; NIK tidak diperlukan.

Form registrasi siswa:
- Nama lengkap
- NIS
- Email aktif
- Kode aktivasi
- Password
- Konfirmasi password

Ketentuan:
- NIS harus ada pada roster, status siswa aktif, belum mempunyai akun, dan cocok dengan kelas kode aktivasi.
- Email harus diverifikasi sebelum akun aktif.
- Satu record roster hanya boleh mempunyai satu akun.
- Akun Guru BK dibuat Pengelola menggunakan NIP dan kredensial awal; Guru BK wajib mengganti password saat login pertama.
- Guru BK membuat satu kode berbeda untuk setiap kelas.
- Kode berlaku 7 hari.
- Maksimal satu kode aktif per kelas; pembuatan kode baru mencabut kode aktif sebelumnya.
- Kode dapat digunakan oleh siswa berbeda dari kelas tersebut hingga kuota habis.
- Kuota maksimum = jumlah siswa kelas yang belum memiliki akun ketika kode dibuat.
- Kode tidak berlaku jika kedaluwarsa, dicabut, atau kuota habis.
- Guru BK dapat mencabut kode secara manual.
- Riwayat kode lama dipertahankan; jangan menghapusnya secara fisik.
- Simpan hash kode, gunakan random cryptographically secure, batasi percobaan, dan gunakan transaksi/locking agar kuota tidak terlampaui saat pendaftaran bersamaan.

Roster diperbarui manual melalui input atau impor Excel/CSV. Impor harus menyediakan preview, validasi NIS unik, laporan kesalahan per baris, dan tidak boleh diam-diam menghapus akun/riwayat. Perubahan kelas dicatat dalam riwayat kelas.

## 9. Penugasan Guru BK dan batas akses chat

- Siswa memilih Guru BK saat pertama kali membuka chat setelah keluhan pertama.
- Siswa dapat mengganti Guru BK tanpa persetujuan.
- Guru BK baru dapat melihat semua keluhan lama (read access), tetapi hanya pesan chat sejak waktu penugasannya.
- Guru BK lama tetap dapat melihat riwayat pesan selama periode penugasannya, tetapi tidak melihat pesan setelah penugasan berakhir.
- Gunakan riwayat `ConversationAssignments`; tidak boleh ada penugasan aktif yang tumpang tindih.
- Pesan harus terhubung dengan assignment yang berlaku saat pesan dibuat.
- Aturan akses wajib diterapkan pada halaman, API, pencarian, ekspor, unduhan lampiran, notifikasi, dan kanal WebSocket di sisi server.

## 10. Pengumuman, motivasi, notifikasi, bantuan

- Guru BK dapat membuat, mengubah, dan menghapus pengumuman.
- Pengumuman dapat memuat informasi ketersediaan konseling tatap muka.
- Guru BK dapat membuat pesan motivasi.
- Notifikasi aktivitas hanya tersedia di website; tidak ada email atau browser push untuk aktivitas.
- Notifikasi muncul di website, tetap unread sampai dibuka, lalu menjadi read; riwayat dapat tetap disimpan.
- Isi notifikasi tidak boleh membocorkan konten keluhan/chat.
- Contoh notifikasi: “Guru BK mengirimkan balasan baru”, “Ada keluhan baru dari siswa”, “Ada laporan yang membutuhkan perhatian khusus”, “Ada pesan baru dari siswa”.
- Halaman Bantuan berisi kontak Guru BK/sekolah dan instruksi keselamatan untuk keadaan mendesak.

## 11. Dashboard dan laporan

Dashboard Guru BK:
- Total siswa.
- Total keluhan.
- Pesan belum dibaca.
- Statistik kategori keluhan.
- Statistik perasaan.
- Tidak memerlukan grafik deret waktu.

Pencarian/filter:
- Nama.
- NIS.
- Kelas.
- Kategori keluhan.
- Tanggal.
- Penugasan Guru BK.

Laporan:
- Statistik agregat dan laporan individu.
- Rekomendasi format: agregat CSV/XLSX; laporan individu PDF.
- Ekspor individu wajib mengikuti batas akses penugasan, dicatat dalam audit, dan tidak menggunakan URL publik.

## 12. Retensi, kelulusan dan penghapusan

- Data siswa aktif: keluhan dan chat dipertahankan.
- Siswa lulus: akun dinonaktifkan, data dipertahankan.
- Data disimpan satu tahun setelah kelulusan.
- Setelah satu tahun, sistem memberi notifikasi kepada Guru BK bahwa masa retensi telah berakhir.
- Penghapusan tidak otomatis; Guru BK memutuskan dan melakukan penghapusan permanen.
- Siswa yang lulus tidak dapat login/chat, tetapi datanya tetap disimpan selama masa retensi.
- Penghapusan akun siswa memerlukan konfirmasi Guru BK.
- Penghapusan permanen menghapus akun SAPA JIWA, profil, keluhan, pesan, percakapan, notifikasi, data visibilitas, lampiran, dan data turunan terkait.
- `StudentRoster` sebagai data induk resmi sekolah diperlakukan terpisah.
- Identitas pada `ActivationCodeUsages` dianonimkan atau relasi identitasnya dihapus, dengan tetap menjaga agregat kuota.
- Penghapusan permanen harus transaksional dan dicatat dalam deletion ledger/tombstone minimal agar data tidak muncul kembali setelah restore backup.
- Backup lama dapat memuat data sampai masa retensinya habis; setelah restore, deletion ledger harus diterapkan kembali.

## 13. Backup dan pemulihan

- Backup otomatis harian; retensi 30 hari.
- Arsip bulanan; retensi 3 bulan.
- Backup terenkripsi dan disimpan terpisah dari server utama.
- Hanya Pengelola Sistem yang boleh mengakses dan melakukan restore.
- Kegagalan backup memberi notifikasi kepada Pengelola.
- Uji restore setiap 3 bulan di lingkungan terisolasi.
- RPO maksimum 24 jam.
- RTO maksimum 12 jam.
- RPO/RTO adalah target, bukan jaminan; pencapaiannya bergantung pada infrastruktur dan prosedur yang diuji.

## 14. Keamanan dan autentikasi

- 2FA tidak diterapkan pada peluncuran awal.
- Password minimal 15 karakter; izinkan simbol, huruf besar/kecil, angka dan passphrase; tidak mewajibkan komposisi tertentu.
- Tidak ada pergantian password berkala kecuali ada indikasi kompromi.
- Blokir password umum/bocor bila memungkinkan.
- Hash password menggunakan bcrypt dengan cost yang dibenchmark di server. Perhatikan batas input bcrypt 72 byte: tolak input di atas batas atau gunakan pre-hash yang dirancang dengan benar; jangan memotong diam-diam.
- HTTPS wajib.
- Rate limit login progresif: 15, 30, hingga maksimum 60 menit; gabungkan pembatasan akun dan IP, hindari serangan penguncian akun; pesan error login generik.
- Idle session 30 menit; batas absolut Siswa/Guru BK 12 jam dan Pengelola 8 jam.
- Expiry sesi di sisi server; cookie Secure, HttpOnly, SameSite; rotasi session ID saat login; invalidasi sesi setelah reset/perubahan password.
- Reset password siswa melalui email dan bantuan Guru BK dengan token sekali pakai dan kedaluwarsa. Guru BK tidak pernah melihat password siswa.
- Reset password Guru BK oleh Pengelola melalui kode untuk mengubah password; wajib ganti pada login pertama.
- Verifikasi email wajib sebelum akun aktif.
- Terapkan ORM/prepared statements, output encoding untuk XSS, CSRF protection, otorisasi sisi server, dan rahasia di luar Git.
- Audit akses data sensitif oleh Pengelola.

## 15. Lampiran dan file

- Lampiran dikirim melalui pesan chat.
- Maksimal 10 MB per file, maksimal 5 file per pengiriman (total maksimal 50 MB).
- Pemilik kebutuhan memilih cakupan jenis file luas, tetapi ini bukan izin menerima file tanpa pemeriksaan.
- Blokir executable/script dan tipe berbahaya; validasi MIME dan signature konten; lakukan malware scanning; simpan secara privat; karantina sampai pemindaian selesai.
- Daftar allowlist/blocklist final harus ditetapkan sebelum produksi.
- Lampiran mengikuti retensi chat dan dihapus bersama riwayat siswa.
- Penyembunyian lampiran oleh pengirim hanya mengubah tampilan akunnya, bukan menghapus file dari server atau dari tampilan pihak lain yang berhak.

## 16. Performa dan kompatibilitas

| Target | Ketentuan |
|---|---|
| Waktu muat halaman | Maksimal 3 detik pada kondisi uji yang ditetapkan |
| Pemrosesan sistem | Maksimal 3 detik |
| Pengiriman chat | Maksimal 3 detik ketika kedua pihak online |
| Pengguna bersamaan | 200 pengguna; wajib load test |
| Availability | 99% per bulan, termasuk maintenance terjadwal |
| Ukuran statistik | P95: minimal 95% request memenuhi batas 3 detik |
| Perangkat | Mobile-first; desktop didukung |
| Browser | Versi terbaru dan satu versi sebelumnya Chrome, Edge, Firefox, Safari |

Availability 99% pada bulan 30 hari setara anggaran downtime sekitar 7 jam 12 menit. Target bukan bukti pencapaian; perlu pengukuran dan uji infrastruktur.

## 17. Persetujuan privasi dan audit

- Siswa dan Guru BK menerima persetujuan privasi saat pertama kali menggunakan sistem.
- Simpan pengguna, versi kebijakan, dan waktu persetujuan pada `PrivacyConsents`.
- Perubahan kebijakan material memerlukan persetujuan ulang.
- Audit mencatat aktor, waktu, tindakan, target, dan hasil.
- Catat perubahan data, akses data sensitif, penghapusan permanen, restore database, pembuatan/pencabutan kode, perubahan peran, reset password, ekspor laporan.
- Tidak perlu mencatat setiap klik atau pembukaan pengumuman.
- Jangan pernah mencatat password atau isi keluhan/chat ke audit log.
- Retensi audit satu tahun; hanya Pengelola Sistem dapat mengelola audit. Log tidak boleh diubah/dihapus diam-diam.

## 18. Kriteria keberhasilan dan go-live

Sistem tidak boleh dibuka untuk seluruh siswa sebelum:
- Kebijakan privasi, penanganan data anak dan prosedur keselamatan disahkan sekolah.
- Hak akses Guru BK dan batas periode chat teruji.
- Registrasi dan kode aktivasi teruji dengan data sintetis.
- Backup, restore, dan deletion ledger teruji.
- Keamanan upload file dan unduhan privat teruji.
- Load test untuk target 200 pengguna dilakukan.
- Target performa dan availability dievaluasi.
- Domain, server, email, pembiayaan, dan pemilik akun infrastruktur ditetapkan.

## 19. Hal yang perlu validasi sekolah

- Kebijakan privasi dan persetujuan wali/orang tua jika relevan.
- Prosedur keselamatan dan eskalasi kasus mendesak.
- Roster resmi dan mekanisme pembaruannya.
- Kepemilikan domain, DNS, server/VPS, email, serta penanggung jawab biaya.
- Daftar tipe lampiran yang diizinkan dan malware scanning.
- Personel Guru BK dan tim sekolah penerima serah terima.
- Kesiapan infrastruktur untuk 200 pengguna dan availability 99%.
