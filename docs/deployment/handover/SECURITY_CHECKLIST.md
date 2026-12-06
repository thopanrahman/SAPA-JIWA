# Checklist Keamanan Sebelum Go-Live — SAPA JIWA

Checklist ini wajib dipenuhi dan diverifikasi oleh **Administrator Server / Tim IT Sekolah** bersama **Penanggung Jawab Sekolah** sebelum aplikasi SAPA JIWA dibuka untuk seluruh siswa dan Guru BK.

> [!CAUTION]
> **Kebijakan Tidak Boleh Ditawar**:
> Jangan menonaktifkan **Content Security Policy (CSP)**, jangan melemahkan autentikasi/otorisasi atau isolasi privasi `system_admin`, jangan mem-bypass ClamAV di produksi, dan jangan membuka layanan kepada siswa nyata dengan `APP_DEBUG=true` atau tanpa HTTPS valid.

---

## 1. Konfigurasi Aplikasi & Environment

| No | Butir Pemeriksaan | Cara Verifikasi (Administrator Server) | Kriteria Lulus | Status |
|---|---|---|---|---|
| 1.1 | Mode produksi & debug mati | `php artisan about --only=environment` | `Environment: production`, `Debug Mode: OFF` | `[ ]` |
| 1.2 | `APP_KEY` unik & tidak memakai kunci lokal | Periksa `.env` (`APP_KEY=base64:...`) | Dibangkitkan baru di server sekolah | `[ ]` |
| 1.3 | Tidak ada URL `localhost` / `127.0.0.1` pada `APP_URL` dan bundel JS | `grep -E '127\.0\.0\.1\|localhost' public/build/assets/*.js` | **0 kecocokan**; `APP_URL=https://<DOMAIN_SEKOLAH>` | `[ ]` |
| 1.4 | Cookie sesi aman | `curl -sSI https://<DOMAIN>/login \| grep -i set-cookie` | Mengandung `Secure`, `HttpOnly`, `SameSite=Lax` | `[ ]` |
| 1.5 | Enkripsi sesi & idle timeout 30 menit | Cek `.env`: `SESSION_DRIVER=database`, `SESSION_ENCRYPT=true`, `SESSION_LIFETIME=30` | Sesuai nilai produksi | `[ ]` |
| 1.6 | Log level tidak verbose & berotasi harian | Cek `.env`: `LOG_STACK=daily`, `LOG_LEVEL=warning`, `LOG_DAILY_DAYS=14` | Tidak memakai `LOG_LEVEL=debug` | `[ ]` |
| 1.7 | `TRUSTED_PROXIES` aman (tanpa `*`) | Cek `.env` dan `php artisan tinker` -> `config('trustedproxy.proxies')` | Kosong `[]` (Nginx langsung) atau IP/CIDR eksplisit proxy | `[ ]` |
| 1.8 | `REVERB_ALLOWED_ORIGINS` tanpa wildcard `*` | Cek `.env` dan `config('reverb.apps.apps.0.allowed_origins')` | Hanya berisi hostname domain resmi sekolah | `[ ]` |

---

## 2. Web Server, Transport HTTPS, dan Proteksi Berkas Sensitif

| No | Butir Pemeriksaan | Cara Verifikasi (Administrator Server) | Kriteria Lulus | Status |
|---|---|---|---|---|
| 2.1 | Document root menunjuk `public/` | Cek vhost Nginx (`root ...public;`) | Root bukan direktori induk aplikasi | `[ ]` |
| 2.2 | Berkas `.env` & direktori sensitif tidak dapat diakses publik | `curl -sSI https://<DOMAIN>/.env` dan `https://<DOMAIN>/composer.json` dan `https://<DOMAIN>/storage/` | Mengembalikan `403` atau `404` (**BUKAN `200`**) | `[ ]` |
| 2.3 | Tidak ada symlink `public/storage` & rute `storage.local` nonaktif | `test ! -L <APP_DIR>/public/storage` dan `php artisan route:list --path=storage` | Symlink tidak ada; **0 rute `storage`** | `[ ]` |
| 2.4 | Redirect wajib HTTP → HTTPS & TLS 1.2/1.3 | `curl -sSI http://<DOMAIN>/` | `301 Moved Permanently` ke `https://<DOMAIN>/` | `[ ]` |
| 2.5 | Header keamanan & CSP Tahap 2 ketat aktif | `curl -sSI https://<DOMAIN>/login` | Hadir `Strict-Transport-Security`, `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy`, `Permissions-Policy`, dan `Content-Security-Policy` dengan `script-src 'self'` & `style-src 'self'` (**tanpa** `'unsafe-inline'`, **tanpa** `'unsafe-eval'`, **tanpa** Google/Bunny CDN) | `[ ]` |
| 2.6 | API internal Reverb `/apps` diblokir dari publik | `curl -sSI https://<DOMAIN>/apps` | Mengembalikan **`403 Forbidden`** | `[ ]` |
| 2.7 | Versi server & PHP disembunyikan | `curl -sSI https://<DOMAIN>/login \| grep -iE '^(server\|x-powered-by):'` | Tidak menampilkan versi Nginx maupun header `X-Powered-By: PHP/...` | `[ ]` |

---

## 3. Isolasi Jaringan, Port, dan Hak Akses OS

| No | Butir Pemeriksaan | Cara Verifikasi (Administrator Server) | Kriteria Lulus | Status |
|---|---|---|---|---|
| 3.1 | Panel aaPanel hanya dapat diakses lewat `localhost` | `sudo ss -ltnp` & uji port panel dari jaringan luar | Panel tidak mendengarkan pada antarmuka publik / diblokir firewall | `[ ]` |
| 3.2 | PostgreSQL (`5432`) & Reverb (`8080`) hanya pada loopback | `sudo ss -ltnp \| grep -E ':(5432\|8080)\b'` | Hanya terikat ke `127.0.0.1` / `::1`, bukan `0.0.0.0` | `[ ]` |
| 3.3 | ClamAV (`3310`) tidak terbuka ke jaringan | `sudo ss -ltnp \| grep 3310` | Tidak ada port `3310` terbuka publik (gunakan Unix socket `/run/clamav/clamd.ctl` mode `660`) | `[ ]` |
| 3.4 | Izin berkas `.env`, `storage/`, `bootstrap/cache/`, dan `/var/backups/sapa-jiwa` | `ls -ld .env storage bootstrap/cache /var/backups/sapa-jiwa` | `.env` = `640`; direktori = `750` (tanpa `777` di mana pun) | `[ ]` |
| 3.5 | Akun DB runtime `sapa_jiwa_app` hak minimum (non-superuser) | `sudo -u postgres psql -c "\du sapa_jiwa_app"` | Tidak memiliki `Superuser`, `Create DB`, `Create role`, maupun hak `DROP`/`ALTER` | `[ ]` |

---

## 4. Privasi Data Konseling, Otorisasi, dan Antivirus Lampiran

| No | Butir Pemeriksaan | Cara Verifikasi | Kriteria Lulus | Status |
|---|---|---|---|---|
| 4.1 | `system_admin` diblokir dari konten konseling & lampiran | Login sebagai `system_admin` uji akses langsung `GET /lampiran/{id}` dan `/pesan/{id}` | Mengembalikan **`403 Forbidden`** (isolasi 3 lapis: Policy + middleware rute + WebSocket channel) | `[ ]` |
| 4.2 | Isolasi antar-siswa & batas periode penugasan Guru BK | Uji pada `POST_DEPLOYMENT_TEST.md` (akun uji) | Siswa A tidak melihat data Siswa B; Guru BK baru tidak melihat chat sebelum penugasannya | `[ ]` |
| 4.3 | ClamAV aktif dan fail-closed terverifikasi | `php artisan sapa:clamav:health` + unggah sampel uji standar **EICAR 68-byte** + simulasi `clamd` berhenti | `sapa:clamav:health` = `PONG`; EICAR ditolak `422` & masuk `attachments-quarantine/`; saat `clamd` mati unggahan ditolak `422` & `attachments-staging/` kosong | `[ ]` |
| 4.4 | Audit Log *append-only* aktif & mencatat IP/User-Agent | Cek `/admin/audit` + uji `DELETE FROM audit_logs WHERE audit_log_id = ...` via `psql` | PostgreSQL menolak dengan `ERROR: audit_logs bersifat append-only`; IP klien asli (bukan IP proxy) tercatat | `[ ]` |
| 4.5 | Tidak ada isi keluhan/chat atau password dalam log aplikasi | Periksa `storage/logs/laravel-*.log` & `storage/logs/backup.log` setelah uji | **0** kebocoran isi pesan, password, token, atau kunci enkripsi | `[ ]` |

---

## 5. Backup Terenkripsi, Off-Site, dan Tata Kelola Sekolah

| No | Butir Pemeriksaan | Cara Verifikasi | Kriteria Lulus | Status |
|---|---|---|---|---|
| 5.1 | Enkripsi AES-256-GCM wajib aktif & Web UI restore mati | Cek `.env`: `SAPA_BACKUP_REQUIRE_ENCRYPTION=true`, `SAPA_BACKUP_ALLOW_WEB_RESTORE=false` | Backup menghasilkan `.dump.enc`, `.zip.enc`, dan `.sha256` di `/var/backups/sapa-jiwa` (tidak ada plaintext tertinggal) | `[ ]` |
| 5.2 | Kunci `SAPA_BACKUP_ENCRYPTION_KEY` tersimpan di luar server | Konfirmasi penyimpanan di brankas IT Sekolah | Tersimpan terpisah dari server dan terpisah dari media backup | `[ ]` |
| 5.3 | Salinan backup terpisah (off-site) aktif & terverifikasi | Cek `offsite_status = synced` pada `/admin/backup` dan periksa file di media NAS/off-site | Arsip `.enc` dan `.sha256` hadir di lokasi off-site dengan hash cocok | `[ ]` |
| 5.4 | Latihan *restore drill* di database terisolasi telah lulus | Jalankan prosedur pada `BACKUP_RESTORE_GUIDE.md` pada DB sementara `sapa_jiwa_restore_drill` | Database & lampiran pulih utuh; waktu pemulihan (RTO) tercatat | `[ ]` |
| 5.5 | Tidak ada akun/data dummy `DemoDataSeeder` di server produksi | `sudo -u postgres psql -d sapa_jiwa -c "SELECT email FROM users WHERE email LIKE '%@sapa-jiwa.test';"` | **0 baris** di database produksi | `[ ]` |
| 5.6 | Prasyarat Tata Kelola Sekolah (PRD Bab 18) | Konfirmasi tertulis Pimpinan Sekolah & Guru BK | Kebijakan privasi disahkan, kontak darurat/SOP kasus urgent ditetapkan, SMTP teruji, UAT lapangan selesai | `[ ]` |

---

## 6. Perintah Uji Cepat Proteksi Publik (Administrator Server)

- **Tujuan**: Memverifikasi secara otomatis bahwa berkas sensitif dan API internal tidak dapat diakses lewat HTTPS.
- **Direktori**: Direktori mana saja.
- **Pengguna / Hak Akses**: User biasa.
- **Hasil yang Diharapkan**: Seluruh path di bawah mengembalikan kode status HTTP **`403`** atau **`404`** (TIDAK BOLEH `200`).

```bash
DOMAIN="<DOMAIN_SEKOLAH>"
for path in "/.env" "/.git/config" "/composer.json" "/storage/" "/storage/logs/laravel.log" "/apps"; do
    code=$(curl -sS -o /dev/null -w "%{http_code}" "https://${DOMAIN}${path}")
    printf "%-30s -> HTTP %s\n" "$path" "$code"
done
```
