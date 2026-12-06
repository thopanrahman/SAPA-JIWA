# Laporan Implementasi Fase 6: Integrasi Pemindaian Malware ClamAV SAPA JIWA

- **Tanggal Implementasi**: 27 November 2026
- **Dokumen Acuan**:
  - `docs/deployment/PRODUCTION_READINESS_AUDIT.md` (`RISK-06`)
  - `docs/deployment/PHASE_2_OPERATIONAL_HARDENING.md`
  - `docs/deployment/PHASE_3_STAGING_READINESS.md`
  - `docs/deployment/PHASE_5_CSP_STAGE_2.md`
- **Lingkungan Pengujian**: Lingkungan lokal (Windows, PHP 8.4.24, Laravel 13, PostgreSQL lokal dengan database uji terisolasi `sapa_jiwa_test`, Vite v8.3.8).
- **Status Akhir Integrasi Kode**: **PASS** *(integrasi kode, kebijakan fail-closed, pengamanan endpoint unduhan, migrasi backward-compatible, pembaruan UI, build frontend, dan 296/296 automated test lulus 100%)*.
- **Status Aktivasi Layanan ClamAV di Server Sekolah**: **BLOCKED / BELUM AKTIF** *(daemon `clamd` belum terpasang maupun dijalankan pada server sekolah, spesifikasi RAM/disk server sekolah belum dikonfirmasi IT sekolah, dan pengujian staging dengan daemon nyata belum dilakukan. Pemindaian malware BELUM berjalan di produksi sampai daemon tersedia, terkonfigurasi, dan lulus pengujian staging).*

> [!IMPORTANT]
> **Pemisahan Status Kode vs Infrastruktur**:
> Integrasi kode pemindaian malware ClamAV pada aplikasi SAPA JIWA telah selesai dan terverifikasi otomatis dengan scanner tiruan. Namun, **daemon ClamAV tidak dijalankan pada tahap ini** dan **`CLAMAV_ENABLED` tetap `false` pada template produksi/staging** sampai IT sekolah mengonfirmasi spesifikasi server, memasang `clamd` + `freshclam`, serta menuntaskan seluruh pengujian staging.

---

## 1. Kondisi Sebelum Implementasi

Berdasarkan audit langsung terhadap kode sumber sebelum Fase 6 (baseline pasca-Fase 5: `279 / 279` automated test lulus, `2.333` assertions):

1. **Pemindaian Malware Belum Tersedia (`RISK-06`)**:
   - `app/Services/AttachmentService.php` (`storeFor()`) menyimpan berkas unggahan langsung ke direktori final `storage/app/private/attachments/YYYY/MM` dan meng-hardcode `'scan_status' => 'clean'` tanpa pemeriksaan antivirus.
   - Belum ada kontrak `MalwareScanner`, implementasi klien socket ClamAV (`INSTREAM`/`zINSTREAM`), maupun variabel konfigurasi `CLAMAV_*` di `config/sapa.php` atau template environment.
2. **Belum Ada Ruang Staging & Karantina Terisolasi**:
   - Tidak ada pemisahan antara berkas yang sedang diperiksa (`attachments-staging`), berkas berbahaya yang ditolak (`attachments-quarantine`), dan berkas bersih terverifikasi (`attachments/YYYY/MM`).
   - Pada `MessageController::store()`, pesan chat dibuat dan notifikasi dikirim lebih dulu sebelum `AttachmentService::storeFor()` dipanggil, sehingga kegagalan pada tahap lampiran berisiko meninggalkan pesan tanpa lampiran atau berkas yatim.
3. **Skema `attachments.scan_status` Terbatas**:
   - Tabel `attachments` hanya mendukung nilai `['quarantined', 'clean', 'rejected', 'error']` dan belum memiliki metadata waktu pindai (`scanned_at`) maupun identitas engine (`scan_engine`).
4. **Celah Pertahanan Mendalam pada Pengiriman Tautan & Unduhan**:
   - `Attachment::toChatPayload()`, `resources/views/conversations/_timeline.blade.php`, dan `resources/js/chat.js` tetap menyertakan tautan `route('attachments.download', $attachment)` meskipun status lampiran bukan `clean`.
   - `AttachmentController::download()` sudah memeriksa `AttachmentPolicy::download` dan `$attachment->isAvailable()`, tetapi belum memvalidasi batas direktori (`storage_key` anti path traversal dan verifikasi `realpath`) serta belum menambahkan header `Cache-Control: no-store, private`.
   - `AttachmentService::detectMime()` belum menangani kasus berkas sementara yang tidak terbaca dengan `ValidationException` yang rapi.

---

## 2. Hasil Audit Alur Lampiran

Audit dilakukan terhadap seluruh rute, controller, service, policy, model, migrasi, view, backup, dan konfigurasi penyimpanan:

| Komponen | Lokasi Aktual | Hasil Audit |
|---|---|---|
| **Endpoint Unggah Utama** | `POST /pesan/{conversation}` (`messages.store` -> `MessageController::store`) | Dilindungi `auth`, `verified`, `password.changed`, `privacy.consent`, `role:student,counselor`, `throttle:chat-messages` (30 pesan/menit, 15 unggah/menit per pengguna), dan `Gate::authorize('sendMessage', $conversation)`. |
| **Endpoint Unggah Sekunder** | `AttachmentController::store` | Metode tersedia (belum didaftarkan di `routes/web.php`), dilindungi `Gate::authorize('update', $message)`. Tetap diselaraskan memakai alur staging + pemindaian fail-closed agar tidak menjadi jalur bypass di masa depan. |
| **Endpoint Unduh** | `GET /lampiran/{attachment}` (`attachments.download` -> `AttachmentController::download`) | Dilindungi `role:student,counselor`, `throttle:chat-attachments-download` (60/menit/pengguna), `AttachmentPolicy::download`, dan cek status `clean`. Tidak ada endpoint preview inline terpisah (seluruh lampiran disajikan sebagai unduhan `Content-Disposition: attachment`). |
| **Endpoint Sembunyikan** | `POST /lampiran/{attachment}/sembunyikan` (`attachments.hide`) | Toggle visibilitas per akun (`attachment_visibilities`), mengikuti `AttachmentPolicy::hide`. |
| **Penghapusan Lampiran** | `StudentDeletionService::delete()` | Menghapus baris lampiran melalui FK cascade saat akun siswa dihapus permanen oleh Guru BK, lalu menghapus berkas fisik dari `Storage::disk('local')` pascatransaksi. |
| **Validasi Berkas** | `AttachmentService::assertValid()` | Batas dinamis 1-5 berkas (hard-cap 5), 1-10 MB/berkas (hard-cap 10 MB), total 50 MB; whitelist 15 ekstensi (`pdf`, `jpg`, `jpeg`, `png`, `gif`, `webp`, `doc`, `docx`, `xls`, `xlsx`, `ppt`, `pptx`, `txt`, `csv`, `zip`); verifikasi MIME via `finfo` dan magic-byte (`getimagesize`, `%PDF-`, `PK`). |
| **Otorisasi & Privasi** | `AttachmentPolicy`, `MessagePolicy`, `ConversationPolicy` | Siswa hanya mengakses percakapan miliknya; Guru BK hanya mengakses pesan pada periode `ConversationAssignment` miliknya; `system_admin` diblokir mutlak (`return false` dan middleware `role:student,counselor`). |
| **Penyimpanan & Akses Langsung** | `config/filesystems.php`, `public/`, `deploy/nginx/*` | Disk `local` menunjuk `storage/app/private` dengan `'serve' => false` (rute `storage.local` nonaktif). Tidak ada symlink `public/storage`. Nginx menyajikan hanya `public/` dan memblokir berkas tersembunyi. |
| **Backup Lampiran** | `BackupManagerService::archiveAttachments()` | Mengarsipkan khusus `Storage::disk('local')->path('attachments')`. Oleh karena itu, direktori staging dan karantina ditempatkan di luar `attachments/` agar berkas sementara dan malware tidak pernah ikut masuk arsip backup. |
| **Unggah Non-Lampiran (Catatan)** | `Admin\RosterController::preview` -> `RosterImportService` | Membaca CSV/XLSX roster secara in-memory khusus Pengelola Sistem (tidak disimpan ke penyimpanan lampiran atau diakses siswa/Guru BK). Dicatat di luar cakupan lampiran percakapan. |

---

## 3. Arsitektur Integrasi ClamAV

Integrasi menggunakan pola kontrak (*dependency inversion*) agar pemindaian dapat diuji penuh tanpa daemon ClamAV sungguhan dan mudah dirawat:

```mermaid
flowchart TD
    A["Unggahan via MessageController / AttachmentController"] --> B["AttachmentService::assertValid (jumlah, ukuran, ekstensi, MIME, magic-byte)"]
    B -->|Tidak valid| X1["Tolak 422 (ValidationException)"]
    B -->|Valid| C["Staging privat: storage/app/private/attachments-staging/"]
    C --> D["MalwareScanner::scanFile (1x per berkas, streaming 64 KB)"]
    D --> E{"Hasil MalwareScanResult"}
    E -->|CLEAN| F["Simpan pesan & pindahkan ke attachments/YYYY/MM/ + DB scan_status=clean"]
    E -->|INFECTED| G["Pindah ke attachments-quarantine/YYYY/MM/*.quarantine (atau hapus) + bersihkan seluruh staging batch"]
    G --> H["Catat Log + AuditLog + SystemAlert tersanitasi (tanpa isi/nama berkas/chat)"]
    H --> X2["Tolak 422 (pesan ramah tanpa detail signature/server)"]
    E -->|UNAVAILABLE / TIMEOUT / INVALID_RESPONSE / ERROR| I["Hapus seluruh berkas staging batch (fail-closed)"]
    I --> J["Catat Log + AuditLog + SystemAlert tersanitasi"]
    J --> X3["Tolak sementara 422 (pesan layanan tidak tersedia)"]
```

### Komponen Utama

1. **`App\Contracts\MalwareScanner`**:
   - Kontrak pemindaian dengan metode `scanFile(string $absolutePath): MalwareScanResult`, `ping(): bool`, dan `engineName(): string`.
2. **`App\Services\Malware\MalwareScanResult`**:
   - Value object immutable dengan 6 status terpisah: `clean`, `infected`, `unavailable`, `timeout`, `invalid_response`, dan `error`, disertai sanitasi alasan teknis via `AlertSanitizer`.
3. **`App\Services\Malware\ClamAvSocketScanner`**:
   - Berkomunikasi langsung ke `clamd` melalui **Unix domain socket** (`unix:///run/clamav/clamd.ctl`, diprioritaskan jika dikonfigurasi) atau **TCP socket** (`tcp://host:port`) tanpa memanggil shell/exec.
   - Menggunakan protokol resmi ClamAV **`zINSTREAM\0`** (default) atau **`nINSTREAM\n`**, membaca berkas secara streaming per potongan (`fread` 64 KB default, tanpa memuat seluruh berkas ke RAM), membingkai setiap chunk dengan header 4-byte unsigned big-endian (`pack('N', $length)`), dan menutup stream dengan `0x00000000`.
   - Menegakkan `connect_timeout` terpisah, `timeout` baca/tulis stream (`stream_set_timeout` + deadline wall-clock), dan batas maksimum stream (`max_stream_bytes`).
   - Memvalidasi respons secara ketat: hanya `/^stream:\s+OK$/` yang dianggap `clean`; `/^stream:\s+(.+?)\s+FOUND$/` sebagai `infected`; `/^(?:stream:\s+)?(.+?)\s+ERROR$/` sebagai `error`; dan selain itu (kosong, terpotong, atau format asing) sebagai `invalid_response` (fail-closed).
   - Menyediakan `ping()` (`zPING\0` / `nPING\n` -> validasi tepat `PONG`) untuk pemeriksaan kesehatan daemon.
4. **`App\Services\Malware\DisabledMalwareScanner`**:
   - Digunakan saat `CLAMAV_ENABLED=false`. Pada `APP_ENV=production`, kelas ini **selalu fail-closed (`unavailable`)** meskipun flag bypass diaktifkan. Di lingkungan non-produksi (`local`/`testing`), bypass hanya berjalan jika `CLAMAV_ALLOW_BYPASS_IN_NON_PRODUCTION=true` disetel secara eksplisit.
5. **Binding Container (`AppServiceProvider`) & Perintah Kesehatan (`sapa:clamav:health`)**:
   - `AppServiceProvider::register()` mengikat `MalwareScanner::class` secara dinamis dari `config('sapa.clamav')` dan `app()->isProduction()`.
   - `php artisan sapa:clamav:health` (`App\Console\Commands\CheckClamAvHealth`) membantu verifikasi konektivitas daemon saat tahap staging/operasional tanpa mengubah data maupun menyalakan layanan.

---

## 4. Daftar File yang Ditambahkan dan Diubah

### A. File Ditambahkan (9 Berkas)

1. `app/Contracts/MalwareScanner.php`
2. `app/Services/Malware/MalwareScanResult.php`
3. `app/Services/Malware/ClamAvSocketScanner.php`
4. `app/Services/Malware/DisabledMalwareScanner.php`
5. `app/Services/Malware/StagedAttachment.php`
6. `app/Console/Commands/CheckClamAvHealth.php`
7. `database/migrations/2026_11_27_000001_update_attachments_scan_metadata.php`
8. `tests/Unit/Malware/ClamAvSocketScannerTest.php`
9. `tests/Feature/Security/ClamAvAttachmentIntegrationTest.php`
10. `docs/deployment/PHASE_6_CLAMAV_INTEGRATION.md` *(dokumen laporan ini)*

### B. File Diubah (15 Berkas Sumber/Konfigurasi + Aset Build Vite)

1. `config/sapa.php` (penambahan blok konfigurasi `clamav`)
2. `app/Providers/AppServiceProvider.php` (binding `MalwareScanner::class`)
3. `app/Models/Attachment.php` (konstanta status `pending`/`clean`/`infected`/`failed` + alias lama, kolom `scanned_at` & `scan_engine`, `hasSafePublishedStorageKey()`, `publicScanStatus()`, pengamanan `toChatPayload()`)
4. `app/Services/AttachmentService.php` (alur `prepareAndScan()`, `publishStaged()`, `cleanupStaged()`, karantina/hapus berkas terinfeksi, pencatatan operasional tersanitasi, hardening `detectMime()`)
5. `app/Http/Controllers/MessageController.php` (pemindaian & staging sebelum `$messages->send()`, publikasi pascasimpan, pembersihan staging saat exception)
6. `app/Http/Controllers/AttachmentController.php` (penyelarasan `store()`, pengamanan `download()` dengan cek status, path traversal, `realpath`, sanitasi nama unduhan, dan `Cache-Control: no-store, private`)
7. `app/Services/SystemAlertService.php` (penambahan `recordMalwareDetected()` dan `recordMalwareScanFailure()` tanpa konten konseling/nama berkas)
8. `app/Services/AuditPresenter.php` (kategori `attachments`, label aksi `attachment.malware_rejected` & `attachment.scan_failed`, label target `attachments`)
9. `app/Services/SystemSettingsService.php` (pemblokiran `prohibited` pada seluruh kunci `clamav_*` agar tidak dapat diubah dari Web UI)
10. `app/Http/Controllers/Admin/SystemSettingsController.php` (ringkasan status read-only ClamAV tanpa membocorkan host/port/socket)
11. `resources/views/admin/settings/index.blade.php` (baris status read-only Pemindai Malware Lampiran)
12. `resources/views/conversations/_timeline.blade.php` (tidak merender tautan `<a href>` untuk lampiran non-`clean`)
13. `resources/views/conversations/_composer.blade.php` (pesan error `@error('attachments')` untuk fallback non-JS dan keterangan pemeriksaan keamanan)
14. `resources/js/chat.js` (tidak merender tautan unduhan pada payload realtime bila `attachment.available` bernilai `false`)
15. `.env.example`, `deploy/env.production.example`, `deploy/docker/env.staging.example`, `phpunit.xml` (dokumentasi variabel `CLAMAV_*` dan opt-in eksplisit pengujian non-produksi di `phpunit.xml`)
16. `public/build/*` (rebuild Vite pascaperubahan `resources/js/chat.js`)

---

## 5. Kebijakan Fail-Closed

Aplikasi menerapkan kebijakan **fail-closed mutlak** pada seluruh kondisi hasil pemindaian dan konfigurasi:

| Kondisi | Status Internal | Tindakan Aplikasi | Status File |
|---|---|---|---|
| **Berkas bersih (`stream: OK`)** | `clean` | Diizinkan; dipublikasikan ke `attachments/YYYY/MM` dan dicatat `scan_status=clean` | Tersimpan privat di `attachments/` |
| **Malware ditemukan (`... FOUND`)** | `infected` | Ditolak (`422`); pesan tidak dikirim; notifikasi/alert operasional tersanitasi dibuat tanpa isi pesan/berkas | Dipindah ke `attachments-quarantine/YYYY/MM/*.quarantine` (atau dihapus jika `CLAMAV_INFECTED_ACTION=delete`); staging batch lain dihapus |
| **ClamAV tidak tersedia / koneksi gagal** | `unavailable` | Ditolak sementara (`422`); pesan ramah tanpa detail server; alert & audit dicatat | Seluruh berkas staging dihapus segera |
| **Timeout koneksi atau pemindaian** | `timeout` | Ditolak sementara (`422`); tidak dianggap bersih; alert & audit dicatat | Seluruh berkas staging dihapus segera |
| **Respons daemon kosong / tidak valid** | `invalid_response` | Ditolak sementara (`422`); tidak dianggap bersih; alert & audit dicatat | Seluruh berkas staging dihapus segera |
| **Error daemon (`... ERROR`) / exception** | `error` | Ditolak sementara (`422`); tidak dianggap bersih; alert & audit dicatat | Seluruh berkas staging dihapus segera |
| **`CLAMAV_ENABLED=false` di `APP_ENV=production`** | `unavailable` | **Ditolak (fail-closed mutlak)** meskipun `CLAMAV_ALLOW_BYPASS_IN_NON_PRODUCTION=true`; alert bertingkat `Critical` dicatat | Seluruh berkas staging dihapus segera |
| **`CLAMAV_ENABLED=false` di non-produksi tanpa opt-in** | `unavailable` | Ditolak sementara (fail-closed) | Seluruh berkas staging dihapus segera |
| **`CLAMAV_ENABLED=false` di non-produksi dengan `CLAMAV_ALLOW_BYPASS_IN_NON_PRODUCTION=true`** | `clean` (`bypass_non_production`) | Diizinkan secara eksplisit hanya di `local`/`testing` (mis. `phpunit.xml` untuk test non-ClamAV) | Tersimpan privat dengan `scan_engine=bypass_non_production` |

Tidak terdapat jalur fallback di bagian mana pun yang menganggap berkas bersih ketika daemon gagal dijangkau, lambat, atau mengembalikan error.

---

## 6. Status Pemindaian dan Alur File

### A. Migrasi Database Backward-Compatible

Migrasi `database/migrations/2026_11_27_000001_update_attachments_scan_metadata.php` dirancang aman tanpa mengubah data eksisting (dan **tidak dijalankan pada database produksi**):

- Menambahkan kolom nullable `scanned_at` (`timestampTz`) dan `scan_engine` (`varchar(50)`) serta indeks `attachments_scan_status_idx`.
- Memperluas constraint PostgreSQL `attachments_scan_status_check` agar menerima nilai konsisten baru **`pending`, `clean`, `infected`, `failed`** sekaligus tetap kompatibel dengan nilai lama **`quarantined`, `rejected`, `error`** yang dipakai pada data/seeder/test terdahulu.
- Mengubah nilai default kolom `scan_status` menjadi `'pending'`.
- `Attachment::isAvailable()` hanya mengembalikan `true` jika dan hanya jika `scan_status === 'clean'`. Seluruh status lain (`pending`, `infected`, `failed`, `quarantined`, `rejected`, `error`) diblokir mutlak.

### B. Isolasi Direktori Penyimpanan Privat

Seluruh berkas tetap berada di bawah disk privat `local` (`storage/app/private`, `'serve' => false`, tanpa symlink `public/storage`):

1. **`storage/app/private/attachments-staging/`**: lokasi sementara selama pemindaian berlangsung; tidak memiliki baris database, tidak memiliki URL, selalu dihapus setelah pemindahan ke lokasi final maupun saat terjadi kegagalan.
2. **`storage/app/private/attachments-quarantine/YYYY/MM/<quarantineId>.quarantine`**: lokasi isolasi berkas terinfeksi (jika `CLAMAV_INFECTED_ACTION=quarantine`); berekstensi netral `.quarantine`, tidak dapat diakses via route mana pun, dan berada di luar `attachments/` sehingga tidak ikut terarsip oleh `BackupManagerService::archiveAttachments()`.
3. **`storage/app/private/attachments/YYYY/MM/<random40>.<ext>`**: hanya berisi berkas yang telah terverifikasi `clean`.

---

## 7. Pengamanan Endpoint Download dan Preview

1. **Tidak Ada Endpoint Preview Inline Publik**: Seluruh akses lampiran hanya melalui satu rute terotorisasi `GET /lampiran/{attachment}` (`attachments.download`), disajikan sebagai unduhan lampiran (`Content-Disposition: attachment`).
2. **Rantai Otorisasi & Pemisahan Privasi**:
   - Middleware rute: `auth -> verified -> password.changed -> privacy.consent -> role:student,counselor -> throttle:chat-attachments-download`.
   - Policy: `AttachmentPolicy::download()` menolak `system_admin` secara eksplisit dan mendelegasikan pemeriksaan kepemilikan/periode assignment ke `MessagePolicy::view()`. Integrasi ClamAV tidak memberikan akses apa pun bagi Pengelola Sistem terhadap isi percakapan maupun lampiran siswa.
3. **Pemeriksaan Status & Anti Path Traversal di `AttachmentController::download()`**:
   - Menolak `404 Not Found` apabila `! $attachment->isAvailable()` (`pending`, `infected`, `failed`, `quarantined`, `rejected`, `error`).
   - Memvalidasi `$attachment->hasSafePublishedStorageKey()` (wajib diawali `attachments/`, menolak `..`, `\`, null byte, `//`, maupun path ke `attachments-staging` / `attachments-quarantine`).
   - Memverifikasi `realpath($disk->path($attachment->storage_key))` berada secara ketat di dalam `realpath($disk->path('attachments')) . DIRECTORY_SEPARATOR`.
   - Menyertakan header keamanan `X-Content-Type-Options: nosniff`, `Cache-Control: no-store, no-cache, must-revalidate, private`, dan `Pragma: no-cache`, serta sanitasi nama berkas header unduhan.
4. **Pengamanan Tampilan & Payload Chat**:
   - `Attachment::toChatPayload()` mengembalikan `'download_url' => null` dan `'available' => false` untuk berkas non-`clean`, serta memetakan status non-pending menjadi `'unavailable'` agar detail deteksi malware tidak pernah bocor ke pengguna.
   - `resources/views/conversations/_timeline.blade.php` dan `resources/js/chat.js` tidak merender tautan unduhan untuk lampiran yang belum bersih.
5. **Penguncian Konfigurasi**:
   - `SystemSettingsService::prohibitedServerKeys()` menolak segala upaya mengubah parameter `clamav_*` melalui `PUT /admin/settings`.

---

## 8. Hasil Seluruh Automated Test

Seluruh pengujian dijalankan pada lingkungan lokal menggunakan database terisolasi `sapa_jiwa_test` tanpa menyentuh database aplikasi utama dan tanpa menjalankan daemon ClamAV nyata:

| Pemeriksaan | Perintah | Hasil Aktual | Status |
|---|---|---|---|
| **Automated Test Suite Lengkap** | `php artisan test` | **296 / 296 passed, 0 failed, 2.588 assertions** (`53,53s`) | **PASS** |
| **Perbandingan Baseline** | Baseline Fase 5 (`279/279`, `2.333 assertions`) vs Fase 6 (`296/296`, `2.588 assertions`) | **+17 test baru, +255 assertions, 0 regresi** (`7` unit test di `ClamAvSocketScannerTest` + `10` feature test di `ClamAvAttachmentIntegrationTest`) | **PASS** |
| **Pemeriksaan Sintaks PHP** | `php -l` seluruh berkas `.php` (`app`, `bootstrap`, `config`, `database`, `routes`, `tests`) | **204 / 204 berkas lulus, 0 syntax error** | **PASS** |
| **Kualitas & Gaya Kode PHP** | `php vendor/bin/pint --test` pada seluruh berkas baru & yang diubah (Fase 6) | `{"tool":"pint","result":"passed"}` | **PASS** |
| **Pemeriksaan Sintaks JS** | `node --check resources/js/chat.js` | **0 syntax error** | **PASS** |
| **Build Frontend Produksi** | `npm run build` (`vite v8.3.8`) | **Berhasil (`6,95s`)**; `app-E9Ygq_2s.css` (`220,06 kB`), `app-DAw28WHX.js` (`195,54 kB`), `CspStageTwoTest` tetap lulus penuh | **PASS** *(lokal; wajib rebuild bersih di staging/produksi)* |

### Cakupan 12 Kasus Uji Wajib & Pengujian Tambahan

| No | Kasus Uji Wajib | Pengujian Terverifikasi | Status |
|---|---|---|---|
| 1 | File bersih berhasil diunggah | `ClamAvAttachmentIntegrationTest::test_file_bersih_berhasil_diunggah_dipindai_sekali_dan_staging_bersih` + `ClamAvSocketScannerTest` (multi-chunk streaming `zINSTREAM`) | **PASS** |
| 2 | File terinfeksi ditolak (EICAR) | `ClamAvSocketScannerTest::test_instream_newline_protokol_dan_eicar_terdeteksi_sebagai_infected` (string standar EICAR 68-byte in-memory) & `ClamAvAttachmentIntegrationTest::test_file_terinfeksi_eicar_ditolak_dikarantina_aman_dan_tanpa_bocor_detail_deteksi` | **PASS** |
| 3 | Scanner tidak tersedia | `ClamAvSocketScannerTest::test_koneksi_gagal_dan_timeout_koneksi_maupun_pemindaian_dibedakan` & `ClamAvAttachmentIntegrationTest::test_scanner_tidak_tersedia_timeout_dan_respons_tidak_valid_ditolak_fail_closed` | **PASS** |
| 4 | Scanner timeout | Unit test connect timeout & scan deadline timeout + feature test fail-closed timeout | **PASS** |
| 5 | Scanner respons tidak valid | Unit test 5 variasi respons tak valid (`""`, `OK`, `stream: OK extra`, HTTP, garbage) + feature test fail-closed | **PASS** |
| 6 | File gagal dipindai (`failed`/`error`) tidak dapat diunduh | `ClamAvAttachmentIntegrationTest::test_lampiran_pending_infected_failed_dan_legacy_tidak_dapat_diakses_maupun_diberi_tautan` (`404`) | **PASS** |
| 7 | File `pending` (`pending`/`quarantined`) tidak dapat diakses | Sama dengan di atas (`404`, `download_url=null`, tanpa `<a href>` di HTML) | **PASS** |
| 8 | File `infected` (`infected`/`rejected`) tidak dapat diakses | Sama dengan di atas (`404`, `download_url=null`, tanpa kebocoran status `infected` di UI) | **PASS** |
| 9 | File `clean` dapat diakses pengguna berwenang | `ClamAvAttachmentIntegrationTest::test_lampiran_clean_dapat_diakses_pihak_berwenang_dan_pengguna_tidak_berwenang_tetap_ditolak` (Siswa pemilik & Guru BK tertugas `200 OK`) | **PASS** |
| 10 | Pengguna tidak berwenang tetap ditolak | Siswa lain (`403`), Guru BK tidak tertugas (`403`), `system_admin` (`403`), tamu (redirect login) | **PASS** |
| 11 | File sementara dibersihkan saat proses gagal | `ClamAvAttachmentIntegrationTest::test_berkas_sementara_dibersihkan_tuntas_ketika_batch_gagal_di_tengah_proses` (gagal di berkas ke-2, malware di berkas ke-2, dan exception scanner) | **PASS** |
| 12 | Tidak ada kebocoran isi berkas/pesan ke log | `ClamAvAttachmentIntegrationTest::test_tidak_ada_kebocoran_isi_berkas_atau_pesan_percakapan_ke_log_alert_audit_dan_notifikasi` (memeriksa log, `system_alerts`, `audit_logs`, `notifications`) | **PASS** |
| + | Anti path traversal, fail-closed produksi, penguncian settings, CLI health | 3 pengujian keamanan tambahan di `ClamAvAttachmentIntegrationTest` + `test_disabled_scanner_selalu_fail_closed_di_produksi_dan_eksplisit_di_non_produksi` | **PASS** |

> [!NOTE]
> **Catatan Teknis Uji EICAR di Host Windows**:
> Pada lingkungan pengembangan Windows dengan Windows Defender Real-Time Protection aktif, penulisan string standar EICAR 68-byte ke direktori `%TEMP%` langsung dikunci oleh antivirus host sebelum dibaca PHP. Oleh karena itu, string standar EICAR 68-byte utuh diuji secara in-memory (`php://memory` -> `ClamAvSocketScanner::scanStream()`) pada unit test protokol biner, sedangkan feature test unggahan HTTP memakai penanda uji non-eksekusi yang dipetakan ke `MalwareScanResult::infected('Win.Test.EICAR_HDB-1')`. Pengujian unggahan berkas EICAR 68-byte penuh terhadap daemon `clamd` nyata wajib dilakukan pada server staging Linux.

---

## 9. Keterbatasan yang Masih Ada

1. **Daemon ClamAV Belum Terpasang dan Belum Aktif (`BLOCKED`)**:
   - Belum ada daemon `clamd` maupun `freshclam` yang berjalan di server sekolah. Pemindaian malware nyata belum aktif di lingkungan produksi.
2. **Spesifikasi Server Sekolah Belum Dikonfirmasi (`BLOCKED`)**:
   - Kapasitas RAM, CPU, ruang disk, kebijakan Docker vs Native Linux, serta akses jaringan keluar untuk `freshclam` masih menunggu jawaban tertulis IT sekolah.
3. **Pemindaian Bersifat Sinkron saat HTTP Upload**:
   - Pemindaian berlangsung secara sinkron pada request `POST /pesan/{conversation}` sebelum pesan disimpan agar berkas berbahaya tidak pernah terpublikasi dan pengguna langsung menerima umpan balik jelas. Untuk berkas hingga 10 MB di `clamd` lokal, latensi tipikal berada di bawah beberapa ratus milidetik, tetapi waktu pindai nyata di perangkat keras sekolah tetap perlu diukur saat staging (serta memastikan `php-fpm` / Nginx `fastcgi_read_timeout` cukup).
4. **Pengelolaan Retensi Direktori Karantina**:
   - Apabila `CLAMAV_INFECTED_ACTION=quarantine` dipilih, berkas `.quarantine` di `storage/app/private/attachments-quarantine/` memerlukan SOP pembersihan berkala oleh sysadmin Linux (atau gunakan `CLAMAV_INFECTED_ACTION=delete` jika sekolah tidak memerlukan penyimpanan sampel karantina untuk forensik).
5. **Migrasi Belum Dijalankan pada Database Produksi**:
   - Migrasi `2026_11_27_000001_update_attachments_scan_metadata.php` baru teruji otomatis pada `sapa_jiwa_test` dan baru boleh dijalankan pada server target saat jadwal deploy/staging resmi (`php artisan migrate --force`).

---

## 10. Panduan Aktivasi ClamAV pada Server Sekolah (Linux)

> [!WARNING]
> **Jangan mengasumsikan ClamAV sudah terpasang atau aktif di server sekolah.**
> **Jangan membuka port TCP ClamAV (`3310`) ke antarmuka jaringan publik (`0.0.0.0`).**
> **Jangan menyetel `CLAMAV_ENABLED=true` di produksi sebelum daemon terpasang, database signature terbarui, dan seluruh checklist staging pada Bagian 11 lulus.**

### A. Kebutuhan Sumber Daya (Wajib Dikonfirmasi IT Sekolah)

| Sumber Daya | Estimasi Tambahan Khusus ClamAV | Catatan Konfirmasi |
|---|---|---|
| **RAM** | **~1,5 GB hingga 2,0 GB** (tetap di memori oleh `clamd` untuk memuat basis data signature virus; bisa melonjak sementara saat reload `freshclam`) | Konfirmasikan total RAM server sekolah. Untuk stack penuh (PostgreSQL + PHP-FPM + Nginx + Reverb + ClamAV), disarankan total RAM **>= 6 GB hingga 8 GB**. Jangan mengaktifkan `clamd` pada server <= 4 GB tanpa uji beban/OOM terlebih dahulu. |
| **Penyimpanan (Disk)** | **~1 GB hingga 2 GB** untuk `/var/lib/clamav` (database signature `main.cvd`, `daily.cvd`, `bytecode.cvd`), log, serta ruang staging & karantina | Pastikan partisi `storage/app/private` dan `/var/lib/clamav` dipantau kapasitasnya. |
| **CPU** | 1-2 core tambahan disarankan saat unggahan lampiran bersamaan | Konfirmasikan jumlah vCPU server sekolah. |

### B. Pilihan 1: Instalasi Native Linux (Ubuntu 24.04 LTS / Debian 12) dengan Unix Socket *(Direkomendasikan untuk Native)*

1. **Instalasi Paket Daemon & Updater**:
   ```bash
   sudo apt update
   sudo apt install -y clamav-daemon clamav-freshclam
   ```
2. **Konfigurasi `/etc/clamav/clamd.conf`** (hanya Unix socket lokal, **tanpa** TCP publik):
   ```conf
   LocalSocket /run/clamav/clamd.ctl
   LocalSocketGroup clamav
   LocalSocketMode 660
   User clamav

   # Pastikan TCP TIDAK dibuka ke jaringan publik (komentari/hapus TCPSocket dan TCPAddr)
   # Jika terpaksa memakai TCP di host yang sama, wajib ikat hanya ke loopback:
   # TCPAddr 127.0.0.1
   # TCPSocket 3310

   # Batas ukuran stream & berkas harus >= batas unggah SAPA JIWA (maks 10 MB/berkas)
   StreamMaxLength 25M
   MaxFileSize 25M
   MaxScanSize 50M
   MaxRecursion 16
   MaxFiles 10000
   ReadTimeout 30
   CommandReadTimeout 15
   ```
3. **Izin Akses Socket bagi User Aplikasi**:
   - Tambahkan user PHP-FPM (`www-data` atau user layanan `sapa`) ke grup `clamav` agar dapat mengakses `/run/clamav/clamd.ctl` dengan izin `0660`, tanpa menjalankan PHP sebagai `root`:
     ```bash
     sudo usermod -aG clamav www-data
     sudo systemctl restart php8.4-fpm
     ```
4. **Konfigurasi `.env` Aplikasi (Native)**:
   ```env
   CLAMAV_ENABLED=true
   CLAMAV_SOCKET=/run/clamav/clamd.ctl
   CLAMAV_HOST=127.0.0.1
   CLAMAV_PORT=3310
   CLAMAV_CONNECT_TIMEOUT=5
   CLAMAV_TIMEOUT=15
   CLAMAV_INFECTED_ACTION=quarantine
   ```

### C. Pilihan 2: Docker Compose (`deploy/docker/docker-compose.staging.yml`, Profil `clamav`)

1. Service `clamav` (`clamav/clamav-debian:stable`) berada pada jaringan internal terisolasi **`sapa_internal` (`internal: true`)** dan **tidak mempublikasikan port `3310` ke host maupun internet**.
2. Database signature dipersistensikan melalui volume `sapa_clamav_db:/var/lib/clamav`.
3. Aktifkan hanya pada tahap staging/produksi setelah RAM terkonfirmasi:
   ```bash
   docker compose -f deploy/docker/docker-compose.staging.yml --env-file .env.staging --profile clamav up -d
   ```
4. Konfigurasi `.env.staging`:
   ```env
   CLAMAV_ENABLED=true
   CLAMAV_SOCKET=
   CLAMAV_HOST=clamav
   CLAMAV_PORT=3310
   CLAMAV_CONNECT_TIMEOUT=5
   CLAMAV_TIMEOUT=15
   CLAMAV_INFECTED_ACTION=quarantine
   ```

### D. Pembatasan Akses Jaringan

- **Dilarang keras** mengatur `TCPAddr 0.0.0.0` atau mempublikasikan port `3310` di firewall/Docker `ports:`.
- Pada Native Linux, gunakan Unix domain socket (`/run/clamav/clamd.ctl`) dengan mode `0660` atau ikat TCP ketat ke `127.0.0.1:3310` + aturan UFW/nftables yang menolak akses eksternal port `3310`.
- Pada Docker Compose, pastikan `clamav` hanya terpasang pada jaringan `sapa_internal` (`internal: true`).

### E. Prosedur Pembaruan Database Signature (`freshclam`)

1. Aktifkan layanan pembaruan otomatis `clamav-freshclam`:
   ```bash
   sudo systemctl stop clamav-freshclam
   sudo freshclam
   sudo systemctl enable --now clamav-freshclam
   sudo systemctl enable --now clamav-daemon
   ```
2. Periksa `/etc/clamav/freshclam.conf` (default `Checks 24` = pembaruan tiap jam; sesuaikan `HTTPProxyServer` / `HTTPProxyPort` bila jaringan sekolah memakai proxy keluar).
3. Apabila server sekolah berada di intranet tertutup tanpa akses internet langsung ke `database.clamav.net`, IT sekolah perlu menyiapkan mirror lokal internal (`cvdupdate` / `PrivateMirror`) dan mengonfigurasinya di `freshclam.conf`.

### F. Pemeriksaan Kesehatan Daemon & Keselarasan Timeout/Ukuran

- Cek status layanan systemd (Native):
  ```bash
  sudo systemctl is-active clamav-daemon clamav-freshclam
  clamdscan --ping 1
  ```
- Cek dari sisi aplikasi SAPA JIWA (baik Native maupun Docker):
  ```bash
  php artisan sapa:clamav:health
  ```
  Keluaran harus menampilkan `Daemon ClamAV merespons PONG dan siap memindai lampiran.` dengan exit code `0`.
- Keselarasan batas ukuran & timeout:
  - PHP (`php.ini`): `upload_max_filesize=12M`, `post_max_size=55M`
  - Nginx: `client_max_body_size 55M`, `fastcgi_read_timeout 120s`
  - SAPA JIWA: maks `10 MB`/berkas (`CLAMAV_MAX_STREAM_BYTES=15728640`, `CLAMAV_CONNECT_TIMEOUT=5`, `CLAMAV_TIMEOUT=15`)
  - ClamAV (`clamd.conf`): `StreamMaxLength 25M`, `MaxFileSize 25M`, `MaxScanSize 50M`

### G. Perilaku Aplikasi Jika Daemon Mati

- **Fail-Closed Mutlak**: Jika `clamd` berhenti, crash, kehabisan RAM (OOM), atau timeout, setiap unggahan lampiran akan **ditolak sementara** dengan pesan yang jelas bagi Siswa/Guru BK (*"Layanan pemeriksaan keamanan lampiran sedang tidak tersedia..."*) tanpa menampilkan alamat host/port/socket internal.
- **Chat Teks Tetap Berjalan**: Pengiriman pesan konseling teks tanpa lampiran tetap berfungsi normal, dan lampiran lama yang sudah berstatus `clean` tetap dapat diunduh oleh pihak berwenang.
- **Peringatan Operasional**: Sistem otomatis menulis log teknis, `audit_logs` (`attachment.scan_failed`), serta `system_alerts` terdeduplikasi + notifikasi realtime ke Pengelola Sistem agar IT sekolah segera memulihkan daemon.

---

## 11. Daftar Pengujian yang Masih Harus Dilakukan Saat Staging

Seluruh skenario berikut berstatus **`BLOCKED` (wajib dieksekusi di server staging Linux menggunakan data dummy `DemoDataSeeder` sebelum go-live produksi)**:

| No | Skenario Uji Staging Nyata | Kriteria Kelulusan | Status |
|---|---|---|---|
| 1 | **Migrasi & Health Check Daemon** | Jalankan `php artisan migrate --force` pada DB staging dan `php artisan sapa:clamav:health` -> exit code `0` (`PONG`). | **BLOCKED** |
| 2 | **Pembaruan Signature `freshclam`** | Verifikasi `freshclam` berhasil mengunduh signature terbaru (`main.cvd`, `daily.cvd`, `bytecode.cvd`) dan `clamd` memuat ulang tanpa error OOM. | **BLOCKED** |
| 3 | **Unggah Berkas Bersih Nyata** | Siswa/Guru BK mengunggah PDF, JPG, PNG, dan DOCX (termasuk berkas ~8-10 MB) -> tercatat `scan_status=clean`, `scan_engine=clamav`, `scanned_at` terisi, `attachments-staging/` kosong, dapat diunduh kedua pihak berwenang. | **BLOCKED** |
| 4 | **Unggah Sampel Standar EICAR 68-Byte Nyata** | Unggah berkas `.txt` berisi string EICAR 68-byte resmi ke daemon `clamd` nyata -> ditolak `422`, pesan tidak tersimpan, berkas masuk `attachments-quarantine/YYYY/MM/*.quarantine`, tidak ada detail signature di respons pengguna, `SystemAlert` & `AuditLog` tercipta tanpa isi percakapan/nama berkas. | **BLOCKED** |
| 5 | **Simulasi Daemon `clamd` Mati (Fail-Closed)** | Hentikan sementara `clamav-daemon` / container `clamav` -> unggahan lampiran ditolak sementara `422`, `attachments-staging/` kosong, `SystemAlert` muncul di `/admin/kendala`, chat teks tanpa lampiran tetap berhasil. Nyalakan kembali daemon -> unggahan kembali normal. | **BLOCKED** |
| 6 | **Verifikasi Isolasi Jaringan & Akses Publik** | Scan port eksternal memastikan TCP `3310` tidak terbuka ke jaringan luar; uji HTTP ke `/storage/...` dan path karantina/staging mengembalikan `404`; uji `system_admin` mengakses `GET /lampiran/{id}` tetap `403 Forbidden`. | **BLOCKED** |
| 7 | **Verifikasi Isolasi Backup Lampiran** | Jalankan `php artisan sapa:backup` saat terdapat berkas di `attachments-quarantine/` -> verifikasi isi arsip lampiran terenkripsi hanya memuat `attachments/` dan **tidak memuat** berkas karantina maupun staging. | **BLOCKED** |
| 8 | **Pengukuran RAM, Latensi, & Browser E2E** | Pantau penggunaan RAM (`free -h` / `docker stats`), ukur durasi unggah 5 berkas bersamaan, serta verifikasi UI chat + CSP Stage 2 di browser nyata (`0` error console, `0` pelanggaran CSP). | **BLOCKED** |
