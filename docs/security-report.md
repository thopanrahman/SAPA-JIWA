# Laporan Keamanan dan Pengujian (Tahap 11)

- Tanggal: 11–12 November 2026
- Lingkup: audit log, penghapusan data, retensi, backup/restore, header keamanan, pengujian otomatis, load test lokal, kompatibilitas browser.
- Status: **belum siap produksi**. Ada temuan yang wajib diperbaiki sebelum peluncuran.

## 1. Ringkasan

| Area | Status | Catatan |
|---|---|---|
| Audit log | Selesai | Append-only, penampil untuk Pengelola, filter aksi/aktor/tanggal |
| Penghapusan data siswa | Selesai | Transaksi + cascade + ledger + anonimisasi kode aktivasi |
| Retensi siswa lulus | Selesai | `graduated_at`, akun nonaktif, notifikasi 1 tahun |
| Backup harian/bulanan | Selesai (perintah) | Dijadwalkan 01:00; retensi 30 hari / 3 bulan |
| Restore | Selesai (perintah, destruktif) | Wajib `--force`; prosedur manual |
| Header keamanan | Selesai | nosniff, DENY frame, referrer, permissions, HSTS di produksi |
| Uji otomatis | **161 tes lulus** | 526 assertion |
| Load test 200 pengguna | **Belum valid** | Gagal dibuktikan di lingkungan lokal (lihat §6) |
| Kompatibilitas browser | **Belum diuji** | Tidak ada browser otomatis di lingkungan ini |

## 2. Audit log

- Semua aksi sensitif dicatat (login, password, role/akun, kode aktivasi, roster, keluhan, penugasan, ekspor, penghapusan).
- Trigger database menolak UPDATE/DELETE; hanya pengosongan `actor_user_id` oleh foreign key yang diizinkan.
- Penampil: `/admin/audit` (Pengelola), filter aksi/aktor/tanggal; `/admin/audit/ledger` untuk deletion ledger.
- Isi keluhan/pesan/password tidak pernah ditulis ke audit.

## 3. Penghapusan data siswa

Alur: Guru BK membuka detail siswa → **zona bahaya** → mengetik NIS + mencentang konfirmasi → POST.

Yang terjadi (satu transaksi):

1. Kunci roster dan akun siswa.
2. Kumpulkan path lampiran untuk dihapus dari disk.
3. Anonimkan `activation_code_usages.student_roster_id` (agregat kuota tetap).
4. Catat audit `student.deleted` dengan referensi pseudonim.
5. Tulis `deletion_ledger_entries` (hash referensi, tanpa identitas).
6. Hapus akun; cascade menghapus keluhan, percakapan, assignment, pesan, lampiran, notifikasi, persetujuan, visibilitas.
7. Setelah commit: hapus berkas lampiran.

Roster sekolah **tetap ada** dengan `user_id = null`.

## 4. Retensi

- Kolom baru `student_rosters.graduated_at`.
- Impor roster dengan status `graduated` mengisi `graduated_at` dan **menonaktifkan akun**; status `active` mengaktifkan kembali.
- Perintah `sapa:retention-notify` (harian 07:00) memberi notifikasi ke Guru BK setelah satu tahun; duplikat dicegah.
- Penghapusan tetap manual, bukan otomatis.

## 5. Backup dan restore

Lihat `docs/backup.md`. Ringkasnya:

- `php artisan sapa:backup` → `pg_dump --format=custom` + ZIP lampiran privat.
- Retensi harian 30 hari; arsip bulanan (tanggal 1) 3 bulan.
- `sapa:backup:list`, `sapa:restore {file} --force`.
- Backup **belum** dienkripsi dan **belum** disalin otomatis ke lokasi terpisah — wajib disiapkan saat deployment.

## 6. Load test

Alat: `tools/loadtest.mjs` (login Guru BK lalu 200 request campuran dashboard/keluhan/percakapan).

Hasil pada `php artisan serve` (satu proses, Windows):

| Skenario | RPS | p50 | p95 | Error |
|---|---|---|---|---|
| 200 request, concurrency 10 | 1,3 | 7.912 ms | 8.197 ms | 0 |

**Interpretasi:** angka ini mengukur server PHP bawaan yang memproses satu request pada satu waktu, bukan performa aplikasi. Semua request berstatus 200 (tidak ada error fungsional), tetapi target "3 detik" dan "200 pengguna bersamaan" **tidak dapat dibuktikan** di lingkungan ini.

**Temuan W-01 (wajib):** load test 200 pengguna harus dijalankan di server staging dengan Nginx + PHP-FPM (dan Reverb terpisah) memakai k6/Artillery, bukan `artisan serve`.

## 7. Kompatibilitas browser

Belum dijalankan (tidak ada browser otomatis/Playwright di lingkungan ini). Checklist manual untuk UAT:

- [ ] Chrome versi terbaru dan sebelumnya
- [ ] Edge versi terbaru dan sebelumnya
- [ ] Firefox versi terbaru dan sebelumnya
- [ ] Safari versi terbaru dan sebelumnya (iOS/macOS)
- [ ] Tampilan mobile (360–430 px) dan desktop
- [ ] Chat real-time, unggah/unduh lampiran, cetak laporan

**Temuan W-02 (wajib):** checklist di atas harus dijalankan pada perangkat nyata sebelum go-live.

## 8. Temuan yang harus diperbaiki sebelum peluncuran

| ID | Prioritas | Temuan | Tindakan |
|---|---|---|---|
| C-01 | Kritis | Pemindaian malware lampiran belum ada | Integrasikan ClamAV/scan service + karantina nyata |
| C-02 | Kritis | Backup belum dienkripsi dan belum disalin ke lokasi terpisah | Enkripsi (age/GPG) + sinkronisasi off-site + uji restore |
| C-03 | Kritis | Laporan individu belum PDF server-side | Setujui/tolak penambahan Dompdf; saat ini cetak browser |
| W-01 | Wajib | Load test 200 pengguna belum valid | Jalankan k6 di staging Nginx+PHP-FPM |
| W-02 | Wajib | Kompatibilitas browser belum diuji | Checklist UAT di perangkat nyata |
| W-03 | Wajib | CSP belum diterapkan | Susun CSP dengan nonce untuk Vite + WSS |
| W-04 | Wajib | Notifikasi prioritas belum real-time | Broadcast via Reverb (opsional untuk rilis awal) |
| W-05 | Wajib | Kontak sekolah di halaman bantuan masih placeholder | Sekolah mengisi kontak resmi |
| S-01 | Disarankan | Belum ada 2FA (memang di luar rilis awal) | Catat risiko |
| S-02 | Disarankan | Rate limit per endpoint chat/upload belum spesifik | Tambahkan throttle pesan/lampiran |
| S-03 | Disarankan | Audit retensi 1 tahun belum ada pembersihan otomatis | Siapkan perintah pembersihan audit dengan prosedur |
| S-04 | Disarankan | Uji IDOR otomatis baru mencakup sebagian resource | Tambah uji untuk lampiran, laporan, notifikasi |

## 9. Pengujian otomatis terkait

```powershell
php artisan test --filter 'DataGovernanceTest|SecurityAndBackupTest'
```

- `tests/Feature/Security/DataGovernanceTest.php` — penghapusan + ledger + anonimisasi + roster tetap, konfirmasi, akses, retensi, penonaktifan lulusan, akses audit.
- `tests/Feature/Security/SecurityAndBackupTest.php` — header keamanan, backup dry-run, daftar backup, penolakan restore tanpa `--force`.
