# Checklist Pengujian Pasca-Deployment — SAPA JIWA

Checklist ini dijalankan oleh **Tim IT Sekolah** (dan **Guru BK** untuk skenario fungsional) segera setelah instalasi selesai.

> [!CAUTION]
> **Aturan Mutlak Pengujian**:
> - Gunakan **HANYA akun dan data uji (dummy)**. Dilarang menggunakan data pribadi atau isi keluhan siswa sungguhan untuk pengujian teknis.
> - Dilarang mengirim email uji ke alamat siswa/guru asli; gunakan alamat email uji milik Tim IT.
> - Dilarang menjalankan *restore* pada database produksi aktif selama pengujian (uji restore hanya pada `sapa_jiwa_restore_drill`).

Isi kolom **Hasil** dengan `LULUS`, `GAGAL`, atau `TIDAK DAPAT DIUJI` beserta catatan waktu.

---

## 1. Identitas Pengujian

| Butir | Isian |
|---|---|
| Tanggal & Jam Pengujian | `<isi>` |
| Lingkungan yang Diuji | `[ ] Staging` / `[ ] Produksi (Pra-Buka Publik)` |
| Domain / URL yang Diuji | `https://<isi>` |
| Pelaksana (Tim IT & Perwakilan BK) | `<isi>` |
| Browser & Perangkat Uji (Desktop & HP) | `<isi, mis. Chrome/Edge terbaru + Android/iOS>` |

---

## 2. Pengujian Infrastruktur, HTTPS, CSP, dan Layanan Background

| No | Skenario Uji | Perintah / Cara Uji | Hasil yang Diharapkan | Hasil |
|---|---|---|---|---|
| 2.1 | Health check endpoint | `curl -sSI https://<DOMAIN>/up` | HTTP `200 OK` | `[ ]` |
| 2.2 | Redirect HTTP → HTTPS | `curl -sSI http://<DOMAIN>/` | HTTP `301` ke `https://<DOMAIN>/` | `[ ]` |
| 2.3 | Sertifikat SSL valid | Buka di Chrome/Firefox/Edge & ponsel | Ikon gembok aman, 0 peringatan sertifikat | `[ ]` |
| 2.4 | Mode produksi & debug mati | `php artisan about --only=environment` | `production`, Debug `OFF` | `[ ]` |
| 2.5 | Proteksi file sensitif & `/apps` | Akses `/.env`, `/.git/config`, `/storage/`, `/apps` | Seluruhnya `403` atau `404` | `[ ]` |
| 2.6 | Bundel Vite bebas `127.0.0.1` | `grep -E '127\.0\.0\.1\|localhost' public/build/assets/*.js` | 0 kecocokan | `[ ]` |
| 2.7 | Layanan background aktif | `systemctl is-active postgresql sapa-jiwa-reverb clamav-daemon clamav-freshclam` | Seluruhnya `active` | `[ ]` |
| 2.8 | Scheduler terdaftar | `php artisan schedule:list` | 3 jadwal (`sapa:backup`, `sapa:ops:check`, `sapa:retention-notify`) | `[ ]` |
| 2.9 | Kesehatan ClamAV | `php artisan sapa:clamav:health` | Exit code `0` (`PONG`) | `[ ]` |
| 2.10 | Isolasi port lokal | Scan port dari luar server (hanya 80 & 443 terbuka) | Port `5432`, `8080`, `3310`, dan panel aaPanel **tertutup** dari luar | `[ ]` |

---

## 3. Pengujian Browser Nyata — CSP Tahap 2 (`@alpinejs/csp`) & Font Self-Hosted

> **Penting**: Automated test lokal tidak mengeksekusi mesin JavaScript browser nyata. Pengujian ini **wajib** dilakukan dengan **DevTools → Console & Network** terbuka.

| No | Skenario Uji Browser | Kriteria Kelulusan | Hasil |
|---|---|---|---|
| 3.1 | Muat seluruh halaman publik (`/`, `/kenali-perasaan`, `/ruang-cerita`, `/pesan-untuk-jiwa`, `/bantuan`, `/tentang`, `/login`) | **0 error JavaScript** di Console, **0 laporan pelanggaran CSP** (`Refused to execute/apply...`), tampilan rapi | `[ ]` |
| 3.2 | Verifikasi font *self-hosted* (Tab Network) | 12 berkas `.woff2` (Plus Jakarta Sans, Space Grotesk, Nunito) dimuat `200 OK` dari origin aplikasi; **0 request** ke `fonts.googleapis.com` / `fonts.gstatic.com` / `fonts.bunny.net` | `[ ]` |
| 3.3 | Uji interaksi `@alpinejs/csp` | Toggle tema terang/gelap (tanpa kedipan saat refresh), menu mobile, buka/tutup modal `<dialog>`, toggle lihat/sembunyikan kata sandi, modal profil, konfirmasi hapus (`data-confirm`), dan panel detail Audit Log berfungsi penuh | `[ ]` |
| 3.4 | Uji tampilan mobile (`360px`–`430px` & HP asli) | Tidak ada *overflow* horizontal, tombol mudah disentuh, ruang chat & navigasi berjalan nyaman | `[ ]` |

---

## 4. Pengujian Autentikasi, Email (SMTP), dan Isolasi 3 Peran

| No | Skenario Uji | Kriteria Kelulusan | Hasil |
|---|---|---|---|
| 4.1 | Login Pengelola Sistem (`system_admin`) | Masuk ke `/admin`; cookie memiliki `Secure; HttpOnly; SameSite=Lax` | `[ ]` |
| 4.2 | Wajib ganti password akun Guru BK baru | Admin membuat akun Guru BK uji → login Guru BK dipaksa ganti password awal (>= 15 karakter) → wajib setujui Kebijakan Privasi | `[ ]` |
| 4.3 | Kelas, roster uji, & kode aktivasi | Admin membuat kelas & roster uji → Guru BK membuat kode aktivasi → siswa uji mendaftar di `/register` | `[ ]` |
| 4.4 | Verifikasi email & reset password (SMTP) | Email verifikasi & tautan reset password masuk ke kotak masuk email uji (bukan hanya ke log); akun siswa aktif setelah klik verifikasi | `[ ]` |
| 4.5 | Proteksi brute-force & pesan generik | Password salah 5× → pesan generik (tidak membocorkan keberadaan akun), ter-throttle, dan tercatat `auth.login_failed` / `auth.lockout` di `/admin/audit` | `[ ]` |
| 4.6 | **Isolasi privasi `system_admin`** | Saat login sebagai `system_admin`, akses langsung URL `GET /lampiran/{id}` & `/pesan/{id}` → **wajib `403 Forbidden`** | `[ ]` |
| 4.7 | **Isolasi antar-siswa & batas periode Guru BK** | Siswa A tidak dapat membuka keluhan/chat/lampiran Siswa B (`403`). Setelah Siswa pindah dari Guru BK 1 ke Guru BK 2: Guru BK 2 melihat semua keluhan lama tetapi **hanya** pesan chat sejak penugasannya; Guru BK 1 hanya melihat pesan selama periode penugasannya | `[ ]` |

---

## 5. Pengujian Keluhan, Chat Real-Time (`wss://`), dan Fallback

| No | Skenario Uji | Kriteria Kelulusan | Hasil |
|---|---|---|---|
| 5.1 | Pengiriman keluhan & penanda urgent | Siswa mengirim keluhan (perasaan, kategori berwarna, isi, flag urgent) → keluhan tidak bisa diedit/dihapus; Guru BK menerima notifikasi generik (tanpa isi keluhan); Pengelola Sistem **tidak** menerima notifikasi prioritas keluhan | `[ ]` |
| 5.2 | Chat real-time dua browser (Siswa & Guru BK) | Di DevTools Network tab WS terlihat koneksi `wss://<DOMAIN>/app/...` berstatus `101 Switching Protocols`; pesan & status terbaca tampil seketika tanpa muat ulang | `[ ]` |
| 5.3 | Edit & sembunyikan pesan | Pengirim mengedit pesan → muncul penanda **"Diedit"**; sembunyikan pesan/keluhan hanya menyembunyikan di akun pengirim, tetap tampak pada pihak berwenang | `[ ]` |
| 5.4 | Uji fallback bila Reverb mati | Hentikan sementara `sapa-jiwa-reverb` → UI menampilkan mode tanpa real-time, pesan teks tetap terkirim lewat HTTP dan muncul setelah refresh → nyalakan kembali `sapa-jiwa-reverb` | `[ ]` |

---

## 6. Pengujian Lampiran Privat & ClamAV (Fail-Closed & Uji EICAR Nyata)

> **Catatan**: Berkas uji standar **EICAR** bukanlah malware sungguhan, melainkan string uji resmi industri antivirus 68 byte yang aman dipakai untuk memverifikasi daemon ClamAV di server Linux.

| No | Skenario Uji | Cara Uji / Kriteria Kelulusan | Hasil |
|---|---|---|---|
| 6.1 | Unggah lampiran bersih (PDF/JPG/PNG/DOCX, termasuk ~8 MB) | Berhasil diunggah, tercatat `scan_status=clean`, `scan_engine=clamav`, `scanned_at` terisi; dapat diunduh Siswa pemilik & Guru BK tertugas; `attachments-staging/` kosong | `[ ]` |
| 6.2 | Validasi tipe berbahaya & batas ukuran | File PHP diganti nama `.jpg` ditolak (`422`); file > 10 MB ditolak (`422`); > 5 file ditolak (`422`) | `[ ]` |
| 6.3 | **Uji deteksi EICAR 68-byte nyata** | Buat file `.txt` berisi string EICAR standar di mesin uji Linux, unggah via chat → **ditolak `422`** dengan pesan ramah (tanpa detail signature/server), pesan tidak tersimpan, file dipindah ke `storage/app/private/attachments-quarantine/YYYY/MM/*.quarantine`, muncul catatan di Audit Log & `/admin/kendala` | `[ ]` |
| 6.4 | **Uji fail-closed saat `clamd` mati** | `sudo systemctl stop clamav-daemon` → coba unggah PDF bersih → **ditolak sementara `422`**, `attachments-staging/` kosong, chat teks tanpa lampiran tetap sukses, alert muncul di `/admin/kendala` → jalankan lagi `sudo systemctl start clamav-daemon` | `[ ]` |
| 6.5 | Akses unduh tanpa izin | Akses `GET /lampiran/{id}` tanpa login → redirect login; sebagai siswa lain / Guru BK non-tertugas / `system_admin` → **`403 Forbidden`** | `[ ]` |

---

## 7. Pengujian Audit Log, Backup Terenkripsi, dan Restore Drill

| No | Skenario Uji | Kriteria Kelulusan | Hasil |
|---|---|---|---|
| 7.1 | Audit Log & IP klien nyata | Buka `/admin/audit` → IP publik/jaringan asli pengguna uji dan User-Agent tercatat; tidak ada password/isi chat di metadata | `[ ]` |
| 7.2 | Trigger *append-only* `audit_logs` | Uji `UPDATE`/`DELETE` via `psql` ditolak dengan `audit_logs bersifat append-only` | `[ ]` |
| 7.3 | Eksekusi backup terenkripsi & isolasi karantina | Jalankan `php artisan sapa:backup` → tercipta `.dump.enc`, `.zip.enc`, `.sha256` di `/var/backups/sapa-jiwa` (dan off-site `synced`); arsip lampiran **tidak** memuat file dari `attachments-quarantine/` | `[ ]` |
| 7.4 | Verifikasi integritas di Web UI `/admin/backup` | Klik tombol **Verifikasi Integritas** → lulus validasi SHA-256 & AES-256-GCM; verifikasi Web UI restore tetap terkunci (`SAPA_BACKUP_ALLOW_WEB_RESTORE=false`) | `[ ]` |
| 7.5 | **Restore drill pada DB terisolasi** | Jalankan prosedur `BACKUP_RESTORE_GUIDE.md` Bagian 5 ke `sapa_jiwa_restore_drill` → tabel & trigger pulih utuh, RTO tercatat, lalu DB latihan dihapus | `[ ]` |
| 7.6 | Pengaturan dinamis & laporan BK | Uji ubah pengaturan whitelist di `/admin/settings` (tercatat diff di Audit Log); uji ekspor CSV/XLSX & cetak PDF laporan individu Guru BK | `[ ]` |

---

## 8. Pembersihan Data Uji & Berita Acara Keputusan

*(Jika pengujian dilakukan di server produksi pra-go-live, pastikan seluruh akun/percakapan uji dihapus sesuai prosedur resmi dan tidak ada data `@sapa-jiwa.test` tersisa sebelum dibuka untuk siswa nyata.)*

| Butir Keputusan | Isian |
|---|---|
| Total Skenario Lulus / Gagal / Tidak Dapat Diuji | Lulus: `___` / Gagal: `___` / Tidak Dapat Diuji: `___` |
| Temuan & Tindak Lanjut | `<isi>` |
| Keputusan Akhir | `[ ] LAYAK BUKA LAYANAN` / `[ ] PERBAIKI & UJI ULANG` / `[ ] ROLLBACK` |
| Disetujui Oleh (Administrator Server / Tim IT) | Nama & Tanda Tangan: `<isi>` |
| Disetujui Oleh (Perwakilan Guru BK / Sekolah) | Nama & Tanda Tangan: `<isi>` |
