# Checklist Informasi Server — SAPA JIWA (Diisi oleh Tim IT Sekolah)

Formulir ini digunakan untuk mengumpulkan informasi teknis aktual server fisik **MTs Muhammadiyah 1 Samarinda** sebelum pemasangan aplikasi SAPA JIWA dimulai.

**Petunjuk Pengisian**:
- Mohon diisi oleh Administrator Server / Tim IT Sekolah.
- **JANGAN menuliskan password, private key, atau kredensial rahasia apa pun di dalam dokumen ini.** Kredensial hanya diisikan langsung pada berkas `.env` di server saat instalasi.
- Beri tanda `[x]` pada pilihan yang sesuai dan isi kolom nilai aktual.

---

## 1. Identitas & Penanggung Jawab Operasional

| No | Butir | Nilai / Isian Tim IT Sekolah |
|---|---|---|
| 1.1 | Nama Penanggung Jawab IT / Administrator Server | `<isi>` |
| 1.2 | Kontak Operasional (WhatsApp / Telepon / Email) | `<isi>` |
| 1.3 | Penanggung Jawab Guru BK (untuk UAT & go-live) | `<isi>` |
| 1.4 | Penanggung Jawab Kebijakan / Kepala Sekolah | `<isi>` |
| 1.5 | Jadwal Jendela Maintenance yang Diizinkan (di luar jam belajar) | `<isi, mis. Sabtu 14:00–17:00 WITA>` |

---

## 2. Spesifikasi Server Fisik & Sistem Operasi

| No | Butir | Nilai Aktual di Server | Catatan Kebutuhan SAPA JIWA |
|---|---|---|---|
| 2.1 | Distribusi & Versi OS Linux (`cat /etc/os-release`) | `<isi, mis. Ubuntu 24.04.1 LTS>` | Direkomendasikan Ubuntu 22.04/24.04 LTS atau Debian 12 |
| 2.2 | Arsitektur CPU (`uname -m`) | `<isi, mis. x86_64>` | 64-bit |
| 2.3 | Jumlah Core / Thread CPU (`nproc`) | `<isi>` | Rekomendasi >= 4 core (termasuk situs lain) |
| 2.4 | Total RAM & RAM Bebas Saat Ini (`free -h`) | Total: `<isi>` / Bebas: `<isi>` | Wajib cek kecukupan untuk ClamAV (+1,5–2 GB RAM) |
| 2.5 | Ukuran Swap (`swapon --show`) | `<isi>` | Rekomendasi 2–4 GB |
| 2.6 | Kapasitas Disk & Ruang Kosong per Partisi (`df -h`) | `<isi>` | Rekomendasi ruang kosong >= 40–80 GB SSD |
| 2.7 | Daftar Website/Layanan Lain yang Sudah Berjalan di Server Ini | `<isi>` | Untuk menghitung sisa kapasitas & mencegah konflik port/PHP |
| 2.8 | Apakah Server Memiliki UPS / Proteksi Listrik & Pendingin? | `[ ] Ya` / `[ ] Tidak` | Relevan terhadap target availability & integritas PostgreSQL |

---

## 3. Kondisi aaPanel & Stack Perangkat Lunak Saat Ini

| No | Butir | Nilai Aktual di Server |
|---|---|---|
| 3.1 | Versi aaPanel yang Terpasang | `<isi>` |
| 3.2 | Cara Akses aaPanel (Localhost Konsol / SSH Tunnel) | `<isi>` |
| 3.3 | Web Server Aktif di aaPanel (`nginx -v` / Apache) | `<isi, mis. Nginx 1.26.x>` |
| 3.4 | Lokasi Direktori Website aaPanel | `<isi, default /www/wwwroot/>` |
| 3.5 | User & Group Web Server / PHP-FPM | `<isi, default www:www>` |
| 3.6 | Versi PHP yang Sudah Terpasang di aaPanel (`ls /www/server/php/`) | `<isi>` |
| 3.7 | Apakah PHP 8.3 atau PHP 8.4 Sudah Terpasang / Boleh Dipasang? | `[ ] Sudah` / `[ ] Akan dipasang` |
| 3.8 | Apakah PostgreSQL Sudah Terpasang? Jika Ya, Versi & Sumbernya (aaPanel / apt PGDG)? | `[ ] Belum` / `[ ] Sudah, versi: <isi>` |
| 3.9 | Apakah Composer 2.x Sudah Terpasang? | `[ ] Sudah` / `[ ] Akan dipasang` |
| 3.10 | Apakah Node.js 22/24 LTS Sudah Terpasang (untuk build Vite)? | `[ ] Sudah` / `[ ] Akan dipasang` / `[ ] Build di mesin terpisah` |
| 3.11 | Apakah Supervisor Manager aaPanel Terpasang, atau Menggunakan `systemd` OS? | `[ ] systemd (disarankan)` / `[ ] Supervisor aaPanel` |

---

## 4. Domain, DNS, Jaringan, dan SSL/TLS

| No | Butir | Nilai / Keputusan Tim IT Sekolah |
|---|---|---|
| 4.1 | Domain Utama Sekolah yang Sudah Aktif | `<isi, mis. mtsm1samarinda.sch.id>` |
| 4.2 | Subdomain yang Ditetapkan untuk Staging (uji data dummy) | `<isi, mis. staging-sapajiwa.<domain>>` |
| 4.3 | Subdomain yang Ditetapkan untuk Produksi SAPA JIWA | `<isi, mis. sapajiwa.<domain>>` |
| 4.4 | Pengelola DNS Domain Sekolah (Cloudflare / cPanel DNS / Registrar / DNS Internal) | `<isi>` |
| 4.5 | Topologi Akses Pengguna | `[ ] Internet Publik (dari rumah & sekolah)` / `[ ] Intranet Sekolah Saja` |
| 4.6 | Topologi IP Publik & Reverse Proxy di Depan Server | `[ ] IP Publik Langsung + Port Forwarding Router` / `[ ] Cloudflare Proxy/Tunnel` / `[ ] Reverse Proxy Lain: <isi>` |
| 4.7 | IP/CIDR Reverse Proxy (jika ada lapisan proxy di depan Nginx, untuk `TRUSTED_PROXIES`) | `<isi atau "Tidak ada (Nginx langsung)">` |
| 4.8 | Mekanisme Sertifikat SSL/TLS | `[ ] Let's Encrypt (aaPanel/Certbot)` / `[ ] Wildcard/Komersial Sekolah` / `[ ] Cloudflare Origin CA` / `[ ] Lainnya: <isi>` |
| 4.9 | Firewall Host/Router (UFW/firewalld/MikroTik) — Apakah Port 80 & 443 Mendukung WebSocket (`Upgrade`)? | `[ ] Ya` / `[ ] Perlu diverifikasi` |
| 4.10 | Apakah Server Memiliki Akses Internet Keluar untuk `apt`, `composer`, `npm`, dan `freshclam`? | `[ ] Ya langsung` / `[ ] Via HTTP Proxy: <isi>` / `[ ] Tidak (Offline)` |

---

## 5. Email Transaksional (SMTP)

| No | Butir | Nilai / Keputusan Tim IT Sekolah |
|---|---|---|
| 5.1 | Penyedia Layanan Email Sekolah (Google Workspace / Mail Server Sekolah / SMTP Transaksional) | `<isi>` |
| 5.2 | Host SMTP & Port (`587` TLS atau `465` SMTPS) | Host: `<isi>`, Port: `<isi>`, Skema: `[ ] tls` / `[ ] smtps` |
| 5.3 | Alamat Email Pengirim (`MAIL_FROM_ADDRESS`) | `<isi, mis. no-reply@<domain>>` |
| 5.4 | Batas Pengiriman Harian & Status SPF/DKIM Domain | `<isi>` |
| 5.5 | Status Kesiapan Akun SMTP (Kredensial diisi langsung di `.env`, BUKAN di sini) | `[ ] Siap` / `[ ] Masih dalam pengajuan` |

---

## 6. Antivirus Lampiran (ClamAV)

| No | Butir | Keputusan / Kondisi |
|---|---|---|
| 6.1 | Apakah RAM Bebas Server Mencukupi untuk `clamav-daemon` (+1,5–2 GB RAM)? | `[ ] Ya` / `[ ] Belum cukup (perlu upgrade RAM)` / `[ ] Perlu dicek` |
| 6.2 | Akses `freshclam` ke `database.clamav.net` | `[ ] Langsung` / `[ ] Melalui Proxy` / `[ ] Perlu Mirror Lokal` |
| 6.3 | Kebijakan Terhadap File Terinfeksi (`CLAMAV_INFECTED_ACTION`) | `[ ] quarantine (disarankan)` / `[ ] delete` |

---

## 7. Backup Lokal, Off-Site, dan Pemulihan

| No | Butir | Nilai / Keputusan Tim IT Sekolah |
|---|---|---|
| 7.1 | Direktori Backup Lokal di Luar Folder Aplikasi (`SAPA_BACKUP_PATH`) | `<isi, rekomendasi /var/backups/sapa-jiwa>` |
| 7.2 | Apakah Lokasi Backup Lokal Berada pada Disk/Partisi Berbeda? | `[ ] Ya` / `[ ] Partisi sama (wajib off-site aktif)` |
| 7.3 | Media Backup Terpisah / Off-Site yang Tersedia di Sekolah | `[ ] NAS / Server Cadangan (NFS/SMB/SSHFS -> local_mount)` / `[ ] Object Storage S3/MinIO` / `[ ] Belum tersedia (perlu diadakan)` |
| 7.4 | Lokasi Brankas Penyimpanan Kunci `SAPA_BACKUP_ENCRYPTION_KEY` di Luar Server | `<isi, mis. Password Manager IT / Penyimpanan Terenkripsi Kepala Lab>` |
| 7.5 | Penanggung Jawab Latihan Uji Restore Triwulanan | `<isi>` |

---

## 8. Tata Kelola & Persetujuan Sekolah Sebelum Go-Live

| No | Butir | Status |
|---|---|---|
| 8.1 | Persetujuan Kebijakan Privasi (`v1.0`) dan Pengelolaan Data Siswa | `[ ] Disahkan` / `[ ] Belum` |
| 8.2 | Kebijakan Masking IP pada Audit Log (`SAPA_AUDIT_MASK_IP`) | `[ ] false (IP utuh)` / `[ ] true (masking oktet akhir)` |
| 8.3 | Penetapan Nomor Kontak Darurat & SOP Kasus Urgent di Halaman Bantuan | `[ ] Ditetapkan` / `[ ] Belum` |
| 8.4 | Format & Sumber Data Roster Resmi Siswa (CSV/XLSX) | `[ ] Siap` / `[ ] Belum` |
| 8.5 | Jadwal Pelaksanaan UAT Lapangan (Data Dummy) Bersama Guru BK & Siswa Uji | `<isi tanggal rencana>` |

---

## 9. Perintah Pengumpulan Informasi Cepat di Server (Untuk Tim IT)

Administrator server dapat menjalankan perintah read-only berikut di terminal server Linux (tidak mengubah konfigurasi apa pun) untuk mengisi Bagian 2 dan 3 di atas:

- **Tujuan**: Membaca OS, CPU, RAM, disk, versi web server, PHP, PostgreSQL, Node.js, dan port aktif secara read-only.
- **Direktori**: Di direktori mana saja (mis. `~`).
- **Hak Akses**: Pengguna biasa atau `sudo` (untuk `ss -ltnp`).
- **Hasil yang Diharapkan**: Tampil ringkasan spesifikasi perangkat keras dan versi perangkat lunak yang terpasang.

```bash
echo "=== OS & KERNEL ===" && cat /etc/os-release && uname -m
echo "=== CPU & RAM ===" && nproc && free -h && swapon --show
echo "=== DISK ===" && df -hT
echo "=== PHP & AAPANEL ===" && ls -la /www/server/php/ 2>/dev/null || which php; php -v 2>/dev/null
echo "=== NGINX & POSTGRESQL ===" && (nginx -v 2>&1 || /www/server/nginx/sbin/nginx -v 2>&1); psql --version 2>/dev/null
echo "=== NODE & COMPOSER ===" && node -v 2>/dev/null; npm -v 2>/dev/null; composer --version 2>/dev/null
echo "=== PORT LISTENING ===" && sudo ss -ltnp
```
