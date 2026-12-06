# Laporan Implementasi Fase 5 — Pengerasan CSP Tahap 2 SAPA JIWA

- **Tanggal Implementasi**: 27 November 2026
- **Dokumen Referensi**:
  - `docs/deployment/PRODUCTION_READINESS_AUDIT.md`
  - `docs/deployment/PHASE_3_STAGING_READINESS.md`
  - `docs/deployment/PHASE_4_CSP_STAGE_1.md`
- **Cakupan**: Pengerasan menyeluruh *Content Security Policy* (CSP) Tahap 2 untuk menghapus `'unsafe-eval'` dari `script-src` melalui migrasi ke `@alpinejs/csp`, menghapus `'unsafe-inline'` dari `style-src` dengan menyingkirkan seluruh blok `<style>` dan atribut `style=` inline, serta menghilangkan seluruh ketergantungan CDN font eksternal dengan *self-hosting* legal berlisensi SIL OFL-1.1.
- **Batas Pekerjaan**: Tidak ada perubahan skema database maupun migrasi, tidak ada perubahan autentikasi/otorisasi/logika bisnis, tidak ada fitur yang dihapus, tidak ada deployment atau pengaktifan layanan server, tidak ada penggunaan data siswa asli, tidak ada operasi Git destruktif atau commit otomatis, dan **tidak melanjutkan** ke integrasi ClamAV maupun fase deployment berikutnya.
- **Status Akhir**: **PASS** *(seluruh sasaran pengerasan CSP Tahap 2 tercapai tanpa sisa pengecualian `'unsafe-inline'` / `'unsafe-eval'` pada produksi dan seluruh 279 automated test serta audit statis/build lulus 100%; pengujian browser interaktif nyata belum dijalankan karena proyek tidak memiliki browser automation sehingga wajib dilakukan pada tahap staging sebelum go-live).*

---

## 1. Ringkasan Kondisi Sebelum Implementasi

Baseline pasca-Fase 4 (CSP Tahap 1 — `PASS`) berada pada kondisi berikut:

| Aspek | Kondisi Sebelum Tahap 2 | Target Tahap 2 |
|---|---|---|
| **`script-src`** | `'self' 'unsafe-eval'` (`'unsafe-inline'` sudah dihapus) | `'self'` tanpa `'unsafe-eval'` dan tanpa `'unsafe-inline'` |
| **`style-src`** | `'self' 'unsafe-inline' https://fonts.googleapis.com` | `'self'` tanpa `'unsafe-inline'` dan tanpa CDN eksternal |
| **`font-src`** | `'self' https://fonts.gstatic.com data:` | `'self' data:` (seluruh font *self-hosted* lokal) |
| **Paket Alpine.js** | `alpinejs ^3.17.5` standar (menggunakan `new Function()`) | `@alpinejs/csp ^3.17.5` resmi (tanpa `eval` / `new Function`) |
| **Direktif Alpine.js di Blade** | ~271 ekspresi awal (*total 475 direktif termasuk shorthand & transisi di 36 berkas Blade*) memakai objek `x-data="{...}"` & ekspresi inline | Seluruhnya merujuk komponen `Alpine.data()` terdaftar di berkas JS eksternal |
| **Blok `<style>` inline** | 5 blok (`layouts/app`, `layouts/bk-dashboard`, `layouts/dashboard`, `layouts/guest`, `public/story`) | 0 blok (dipindah ke `resources/css/app.css` via Vite) |
| **Atribut `style=` inline & `:style` string** | 71 atribut `style="..."` + 4 `:style="\`width: ...\`` template literal | 0 atribut `style=` inline, 0 `:style` string (CSSOM & kelas utilitas) |
| **Ketergantungan Font Eksternal** | Google Fonts CDN di 5 layout (`Plus Jakarta Sans`, `Space Grotesk`, `Nunito`) + Bunny Fonts di `vite.config.js` (`Instrument Sans` tak terpakai) | 0 referensi CDN eksternal; 3 font variabel *self-hosted* via Fontsource (SIL OFL-1.1) |
| **Automated Test Suite** | 275 / 275 passed (`1.509 assertions`) | Seluruh test lama lulus + test baru CSP Tahap 2 lulus tanpa regresi |

---

## 2. Hasil Audit Alpine.js, CSS, dan Font Sebelum Implementasi

Audit rekursif terhadap seluruh **85 template Blade** (`resources/views/**/*.blade.php`), konfigurasi Vite (`vite.config.js`), dependensi NPM (`package.json`), dan seluruh berkas JavaScript (`resources/js/**/*.js`) menemukan rincian berikut:

### A. Audit Penggunaan Alpine.js & Evaluasi Dinamis
- **Plugin Alpine**: Tidak ada plugin Alpine tambahan (`@alpinejs/persist`, `@alpinejs/collapse`, dll.) yang terpasang; hanya paket inti `alpinejs ^3.17.5`.
- **Sebaran Direktif**: Ditemukan pada **36 berkas Blade** dengan **39 deklarasi `x-data`**. Sebagian besar menggunakan objek literal inline, `localStorage`, `window`/`document`, operator ternary, template literal, arrow function (`=>`), optional chaining (`?.`), `Math.round`, `$refs`, `$event`, dan injeksi `@js(...)` langsung di dalam atribut HTML — seluruh pola tersebut tidak diizinkan oleh evaluator AST ketat milik `@alpinejs/csp`.
- **Evaluasi Dinamis di Dependensi Lain**: Pemeriksaan terhadap `resources/js/**`, `laravel-echo ^2.6.3`, dan `pusher-js ^8.6.0` memastikan tidak ada penggunaan `eval()` maupun `new Function()` pada kode aplikasi maupun dependensi bundel setelah `alpinejs` diganti dengan `@alpinejs/csp`.

### B. Audit Blok `<style>`, Atribut `style=`, dan `:style`
- **5 blok `<style>`**:
  1. `resources/views/layouts/app.blade.php` (`[x-cloak]`, font family, `body`)
  2. `resources/views/layouts/bk-dashboard.blade.php` (`[x-cloak]`, font family)
  3. `resources/views/layouts/dashboard.blade.php` (`[x-cloak]`, font family)
  4. `resources/views/layouts/guest.blade.php` (`[x-cloak]`, font family)
  5. `resources/views/public/story.blade.php` (`.cerita-card-pastel` light/dark)
- **71 atribut `style="..."` inline** terkelompok dalam 5 pola:
  1. `style="display: none;"` pada fallback gambar/avatar (15 titik) → diganti kelas CSS `.sapa-initially-hidden` di `resources/css/app.css` + manipulasi CSSOM di `resources/js/image-fallbacks.js`.
  2. Warna kategori keluhan dinamis (`color`, `background-color`, `border-color`, `border-left-color` dari `config('sapa.categories')`, 31 titik) → diganti kelas berbasis CSS custom property `.sapa-cat-{akademik,pertemanan,keluarga,lingkungan,pribadi,default}` + `.sapa-cat-{badge,pill,border-l,bar}`.
  3. Lebar batang statistik statis `style="width: {{ $pct }}%"` (7 titik di `dashboard/counselor`, `counselor/reports/student`, `counselor/students/index`) → diganti atribut deklaratif `data-progress-width="{{ $pct }}"` yang diterapkan melalui CSSOM oleh `resources/js/progress-bars.js`.
  4. Gaya statis murni seperti `style="width: ..."`, `style="background: ..."`, `style="font-family: ..."` (18 titik di layout, `welcome`, `public/bantuan`, `public/tentang`, `dashboard`, `student/complaints/*`, dll.) → diganti utilitas Tailwind CSS v4.
- **4 atribut `:style` berbentuk string template literal** (`:style="\`width: ${...}%\`` pada `guru-bk/dashboard.blade.php` dan `counselor/reports/index.blade.php`) → diganti pemanggilan metode yang mengembalikan objek CSSOM (`categoryBarStyle(...)` dan `feelingBarStyle(...)`), karena Alpine.js menerapkan objek `:style` lewat `el.style.setProperty()` (CSSOM murni, tidak memicu pelanggaran `style-src 'self'`).
- **Kompatibilitas `x-show` Alpine.js**: `x-show` di Alpine.js menggunakan `el.style.setProperty('display', 'none')` / `removeProperty('display')` (CSSOM), bukan atribut HTML `style="..."` ataupun tag `<style>`, sehingga sepenuhnya kompatibel dengan `style-src 'self'` tanpa `'unsafe-inline'`.

### C. Audit Font Eksternal
- **5 layout** (`layouts/app`, `layouts/bk-dashboard`, `layouts/dashboard`, `layouts/guest`, `public/layout`) memuat Google Fonts CDN (`https://fonts.googleapis.com` & `https://fonts.gstatic.com`) untuk tiga keluarga font:
  - `Plus Jakarta Sans` (bobot 400–800)
  - `Space Grotesk` (bobot 500–700)
  - `Nunito` (bobot 400–800)
- **`vite.config.js`** memuat konfigurasi `bunny('Instrument Sans', ...)` yang tidak digunakan pada aplikasi namun merujuk `fonts.bunny.net`.

---

## 3. Daftar File yang Ditambahkan, Diubah, atau Dihapus

### A. File Ditambahkan (7 Berkas)
1. `resources/js/alpine/layouts.js` — 5 komponen layout (`appShell`, `adminAlertNavBadge`, `bkShell`, `studentShell`, `publicShell`).
2. `resources/js/alpine/admin-pages.js` — 8 komponen halaman Pengelola Sistem (`auditLogPage`, `adminBackupPage`, `adminClassEditForm`, `adminRosterEditForm`, `adminRosterImportForm`, `adminRosterPreviewPage`, `adminUserCreateForm`, `adminUserDetailPage`).
3. `resources/js/alpine/counselor-pages.js` — 5 komponen halaman Guru BK (`counselorDashboardStats`, `counselorReportStats`, `counselorStudentStats`, `searchableList`, `charCounter`).
4. `resources/js/alpine/shared-ui.js` — 8 komponen bersama, Siswa, dan Publik (`submitState`, `passwordToggle`, `dismissible`, `togglePanel`, `profileModals`, `photoPreview`, `studentComplaintForm`, `pesanUntukJiwaPage`).
5. `resources/js/progress-bars.js` — inisialisasi lebar batang statistik dari atribut `data-progress-width` melalui CSSOM.
6. `tests/Feature/Security/CspStageTwoTest.php` — rangkaian pengujian otomatis CSP Tahap 2, audit rekursif 85 Blade, verifikasi bundel Vite & font *self-hosted*, serta uji non-regresi lintas peran.
7. `docs/deployment/PHASE_5_CSP_STAGE_2.md` *(dokumen ini)*.

### B. Paket / Dependensi yang Dihapus (1 Paket)
- `alpinejs` (`^3.17.5`) — dihapus permanen dari `package.json`, `package-lock.json`, dan `node_modules` karena menggunakan evaluasi kode dinamis (`new Function()`), digantikan oleh `@alpinejs/csp@^3.17.5`.

### C. File Diubah (60 Berkas Sumber/Konfigurasi/Test + Aset Build `public/build/`)
- **Middleware, Konfigurasi, Dependensi & CSS (5 berkas)**:
  1. `app/Http/Middleware/SecurityHeaders.php`
  2. `package.json`
  3. `package-lock.json`
  4. `vite.config.js`
  5. `resources/css/app.css`
- **Modul JavaScript Eksternal (4 berkas)**:
  6. `resources/js/app.js`
  7. `resources/js/admin-alerts.js`
  8. `resources/js/chat.js`
  9. `resources/js/image-fallbacks.js`
- **Automated Test Diperbarui (2 berkas)**:
  10. `tests/Feature/Security/CspStageOneTest.php`
  11. `tests/Feature/Security/PhaseOneSecurityHardeningTest.php`
- **Template Blade Dimigrasikan (49 berkas)**:
  - **Layout (5)**: `layouts/app.blade.php`, `layouts/bk-dashboard.blade.php`, `layouts/dashboard.blade.php`, `layouts/guest.blade.php`, `public/layout.blade.php`
  - **Pengelola Sistem (12)**: `admin/audit/index.blade.php`, `admin/backup/index.blade.php`, `admin/classes/create.blade.php`, `admin/classes/edit.blade.php`, `admin/profile/edit.blade.php`, `admin/rosters/create.blade.php`, `admin/rosters/edit.blade.php`, `admin/rosters/import.blade.php`, `admin/rosters/preview.blade.php`, `admin/users/create.blade.php`, `admin/users/index.blade.php`, `admin/users/show.blade.php`
  - **Komponen Modal & Profil (5)**: `components/bk/edit-profil-modal.blade.php`, `components/bk/ganti-password-modal.blade.php`, `components/pesan/pesan-modal.blade.php`, `components/profil/ganti-password-modal.blade.php`, `components/profil/ubah-foto-modal.blade.php`
  - **Guru BK & Percakapan (13)**: `conversations/_composer.blade.php`, `conversations/_timeline.blade.php`, `counselor/complaints/index.blade.php`, `counselor/complaints/show.blade.php`, `counselor/conversations/_list.blade.php`, `counselor/conversations/show.blade.php`, `counselor/motivations/index.blade.php`, `counselor/reports/index.blade.php`, `counselor/reports/student.blade.php`, `counselor/students/index.blade.php`, `counselor/urgent/index.blade.php`, `guru-bk/dashboard.blade.php`, `guru-bk/profil.blade.php`
  - **Dashboard, Profil, Auth, Siswa & Publik (14)**: `auth/login.blade.php`, `dashboard.blade.php`, `dashboard/counselor.blade.php`, `dashboard/student.blade.php`, `pages/pesan-untuk-jiwa.blade.php`, `profile/edit.blade.php`, `public/bantuan.blade.php`, `public/story.blade.php`, `public/tentang.blade.php`, `student/complaints/create.blade.php`, `student/complaints/index.blade.php`, `student/complaints/show.blade.php`, `student/conversations/show.blade.php`, `welcome.blade.php`
- **Aset Hasil Build Vite (`public/build/`)**:
  - `public/build/manifest.json`
  - `public/build/assets/app-B50fZaTN.css` (`220,04 kB`)
  - `public/build/assets/app-BCmx0MSr.js` (`195,15 kB`)
  - 12 berkas font lokal `.woff2` (`public/build/assets/*.woff2`)

---

## 4. Hasil Migrasi `@alpinejs/csp`

1. **Penggantian Paket**:
   - Memasang `@alpinejs/csp@3.17.5` (lisensi `MIT`) dan menghapus `alpinejs` standar sepenuhnya.
   - `resources/js/app.js` mengimpor `Alpine` dari `'@alpinejs/csp'`, menginisialisasi 5 modul DOM (`initDialogs`, `initConfirmForms`, `initImageFallbacks`, `initPrintActions`, `initProgressBars`), mendaftarkan seluruh **28 komponen `Alpine.data()`**, lalu menjalankan `Alpine.start()`.
2. **Pendaftaran 28 Komponen `Alpine.data()` (39 Binding `x-data` di 36 Berkas Blade)**:
   - **Layout Shells (5)**: `appShell`, `adminAlertNavBadge`, `bkShell`, `studentShell`, `publicShell`
   - **Realtime & Komunikasi (2)**: `chatRoom` (2 binding: siswa & Guru BK), `adminAlertsBell`
   - **Pengelola Sistem (8)**: `auditLogPage`, `adminBackupPage`, `adminClassEditForm`, `adminRosterEditForm`, `adminRosterImportForm`, `adminRosterPreviewPage`, `adminUserCreateForm`, `adminUserDetailPage`
   - **Guru BK (5)**: `counselorDashboardStats`, `counselorReportStats`, `counselorStudentStats`, `searchableList` (3 binding), `charCounter`
   - **Komponen UI Bersama, Siswa & Publik (8)**: `submitState` (5 binding), `passwordToggle`, `dismissible` (3 binding), `togglePanel` (2 binding), `profileModals` (2 binding), `photoPreview`, `studentComplaintForm`, `pesanUntukJiwaPage`
3. **Konversi Pola Non-CSP ke Pola Aman CSP**:
   - Seluruh state awal yang sebelumnya disuntik melalui objek inline `x-data="{...}"` atau `@js(...)` dipindahkan ke atribut `data-*` pada elemen root dan dibaca dalam `init()` pada modul JS masing-masing (mis. `data-audit-payload`, `data-is-locked`, `data-stats-url`, `data-quotes`, `data-chat-config`, `data-alerts-config`).
   - Seluruh operasi kompleks (`localStorage`, `fetch`, `setInterval`, ternary, operator negasi/boolean kompleks, optional chaining, arrow function, manipulasi kelas sidebar/dark-mode, filter pencarian) dipindahkan ke getter dan metode pada komponen `Alpine.data()`.
   - Total **475 direktif Alpine.js** (mencakup seluruh ~271 ekspresi awal beserta shorthand `:class`, `:style`, `@click`, `x-show`, `x-text`, `x-model`, `x-transition`, `x-cloak`) telah diaudit dan terkonfirmasi 100% kompatibel dengan `@alpinejs/csp`.

---

## 5. Hasil Penghapusan `'unsafe-eval'` dari `script-src`

- Pada `app/Http/Middleware/SecurityHeaders.php`:
  - **Sebelum (CSP Tahap 1)**: `script-src 'self' 'unsafe-eval'`
  - **Sesudah (CSP Tahap 2)**: `script-src 'self'`
- Tidak ada lagi `'unsafe-inline'` maupun `'unsafe-eval'` pada `script-src`.
- Audit bundel produksi `public/build/assets/app-BCmx0MSr.js` membuktikan:
  - Kemunculan `new Function`: **0**
  - Kemunculan `eval(`: **0**
  - Kemunculan `Function(`: **0**
- Pengecualian HMR lokal (`$hotUrl` dari `public/hot`) tetap dibatasi ketat hanya saat `! app()->isProduction() && is_file(public_path('hot'))`, sehingga tidak pernah aktif pada lingkungan produksi.

---

## 6. Hasil Pengerasan `style-src`

- Pada `app/Http/Middleware/SecurityHeaders.php`:
  - **Sebelum (CSP Tahap 1)**: `style-src 'self' 'unsafe-inline' https://fonts.googleapis.com`
  - **Sesudah (CSP Tahap 2)**: `style-src 'self'`
- **Hasil Audit Rekursif 85 Berkas Blade**:
  - Blok `<style>` tersisa: **0** *(turun dari 5)*
  - Atribut `style="..."` inline tersisa: **0** *(turun dari 71)*
  - Atribut `:style` string / template literal tersisa: **0** *(turun dari 4)*
- **Mekanisme Pengganti yang Aman CSP**:
  - Seluruh aturan global (`[x-cloak]`, `--font-sans`, `--font-heading`, `.sapa-public-layout .font-heading`, `.sapa-initially-hidden`, `.cerita-card-pastel`, dan palet kategori `.sapa-cat-*`) dikelola terpusat di `resources/css/app.css` dan dikompilasi ke bundel CSS same-origin oleh Vite.
  - 7 batang statistik statis menggunakan atribut `data-progress-width` yang diterapkan melalui CSSOM (`el.style.width`) oleh `resources/js/progress-bars.js`.
  - 4 batang statistik live (`counselor/reports/index.blade.php` L205 & L248; `guru-bk/dashboard.blade.php` L459 & L510) menggunakan `:style="categoryBarStyle('...')"` dan `:style="feelingBarStyle('...')"` yang mengembalikan objek CSSOM `{ width: '...' }`.
  - Seluruh `x-show` Alpine.js dan fallback gambar (`image-fallbacks.js`) memodifikasi properti via CSSOM (`classList` / `el.style.setProperty`), sehingga tidak memerlukan `'unsafe-inline'`.

---

## 7. Hasil Self-Hosting Font

- Seluruh referensi CDN eksternal (`fonts.googleapis.com`, `fonts.gstatic.com`, `fonts.bunny.net`) telah dihapus dari ke-5 layout Blade dan dari `vite.config.js`.
- Tiga keluarga font variabel resmi dipasang secara legal melalui **Fontsource**:

| Paket NPM | Versi | Lisensi Resmi | Menggantikan Font Google CDN | Berkas `.woff2` Terbundel |
|---|---|---|---|---|
| `@fontsource-variable/plus-jakarta-sans` | `5.3.0` | **SIL OFL-1.1** | `Plus Jakarta Sans` (400–800) | 4 berkas (`latin`, `latin-ext`, `vietnamese`, `cyrillic-ext`) |
| `@fontsource-variable/space-grotesk` | `5.3.0` | **SIL OFL-1.1** | `Space Grotesk` (500–700) | 3 berkas (`latin`, `latin-ext`, `vietnamese`) |
| `@fontsource-variable/nunito` | `5.3.0` | **SIL OFL-1.1** | `Nunito` (400–800) | 5 berkas (`latin`, `latin-ext`, `vietnamese`, `cyrillic`, `cyrillic-ext`) |

- Seluruh aturan `@font-face` diimpor melalui `resources/css/app.css` dan dibundel oleh Vite ke `public/build/assets/app-B50fZaTN.css` bersama **12 berkas `.woff2`** lokal di `public/build/assets/`.
- Direktif CSP diperketat menjadi `font-src 'self' data:` (tanpa satu pun domain eksternal).
- Tidak ada penggantian keluarga font ke alternatif lain — seluruh identitas tipografi asli aplikasi (`Plus Jakarta Sans`, `Space Grotesk`, `Nunito`) dipertahankan penuh secara legal dan dapat berjalan 100% di jaringan sekolah tanpa akses internet ke Google CDN.

---

## 8. Hasil Automated Test dan Verifikasi

| Pemeriksaan | Perintah / Cakupan | Hasil Aktual | Status |
|---|---|---|---|
| **Automated Test Suite** | `php artisan test` (termasuk `CspStageTwoTest`, `CspStageOneTest`, `PhaseOneSecurityHardeningTest`) | **279 / 279 passed, 0 failed, 2.333 assertions** (`60,47s`) | **PASS** |
| **Pemeriksaan Sintaks PHP** | `php -l` seluruh berkas PHP (`app`, `bootstrap`, `config`, `database`, `routes`, `tests`) | **195 / 195 berkas lulus, 0 error** | **PASS** |
| **Pemeriksaan Sintaks JavaScript** | `node --check` seluruh 14 berkas JS (`resources/js/**/*.js` + `public/assets/js/theme-init.js`) | **14 / 14 berkas lulus, 0 error** | **PASS** |
| **Frontend Production Build** | `npm run build` (`vite v8.3.8`) | **Berhasil (`1,91s`)**, 18 modul terbundel; `app-B50fZaTN.css` (`220,04 kB`), `app-BCmx0MSr.js` (`195,15 kB`), 12 berkas `.woff2` | **PASS** *(lokal; wajib rebuild bersih saat staging)* |
| **Audit Rekursif Blade (85 Berkas)** | Scan seluruh `resources/views/**/*.blade.php` + `CspStageTwoTest` | **0 `<script>` inline**, **0 `on*=` inline**, **0 `<style>`**, **0 `style=` inline**, **0 `:style` string**, **0 CDN font eksternal**, **0 `x-data` non-CSP**, **0 ekspresi Alpine non-CSP** | **PASS** |
| **Audit Bundel JS & CSS Produksi** | Scan `public/build/assets/app-BCmx0MSr.js` & `app-B50fZaTN.css` | **0 `new Function`**, **0 `eval(`**, **0 `Function(`**, **0 referensi Google/Bunny Fonts**, **3 font variabel lokal terdaftar** | **PASS** |
| **Verifikasi Header CSP Lintas Peran** | 38 rute HTTP (Publik, Auth, Siswa, Guru BK, Pengelola Sistem) di `CspStageTwoTest` | Seluruh 38 rute mengembalikan HTTP 200 dengan `script-src 'self'`, `style-src 'self'`, `font-src 'self' data:` tanpa `'unsafe-inline'` maupun `'unsafe-eval'` | **PASS** |
| **Verifikasi Dependensi Alpine** | Audit `package.json`, `node_modules`, dan `resources/js/app.js` | `@alpinejs/csp@3.17.5` aktif, `alpinejs` non-CSP terhapus bersih | **PASS** |
| **Pengujian Browser Otomatis (E2E)** | Playwright / Puppeteer / Laravel Dusk | **Tidak dijalankan** *(proyek tidak memiliki framework browser automation terpasang)* | **TIDAK TERSEDIA (WAJIB DI STAGING)** |

### Kebijakan CSP Aktual (`app/Http/Middleware/SecurityHeaders.php`)
Pada mode produksi (HTTPS):
```text
default-src 'self';
base-uri 'self';
form-action 'self';
frame-ancestors 'none';
object-src 'none';
script-src 'self';
style-src 'self';
font-src 'self' data:;
img-src 'self' data: blob:;
connect-src 'self' wss://<host> ...;
upgrade-insecure-requests
```

---

## 9. Risiko dan Keterbatasan yang Masih Tersisa

1. **Belum Ada Pengujian Browser Interaktif Nyata (E2E)**:
   - Seluruh 279 pengujian lulus di PHPUnit/HTTP test bersama audit statis 85 Blade dan audit bundel JS/CSS, **namun tidak mengeksekusi mesin JavaScript browser nyata**.
   - Kemungkinan *edge case* runtime `@alpinejs/csp` (mis. referensi properti yang salah ketik pada suatu tombol modal, event dispatch lintas komponen, atau transisi dropdown pada viewport sempit) hanya dapat dikonfirmasi secara final melalui pengujian klik langsung pada browser nyata sambil memantau DevTools Console.
2. **Catatan Build Lokal vs Staging/Produksi**:
   - Build `npm run build` di lingkungan pengembangan lokal tetap membaca konfigurasi `.env` lokal (`VITE_REVERB_*`). Saat pemasangan staging/produksi, wajib menjalankan `npm ci && npm run build` dengan `.env` server target.
3. **Cakupan di Luar CSP Tahap 2**:
   - Restore drill backup nyata pada server staging dan pemindaian antivirus lampiran (ClamAV) merupakan fase terpisah sesuai dokumen sebelumnya dan sengaja tidak disentuh pada tahap ini.

---

## 10. Rekomendasi Pengujian Browser pada Staging

Sebelum menyatakan rilis siap produksi di server sekolah, jalankan *smoke test* manual (atau tambahkan skrip Playwright di tahap staging) menggunakan Chrome/Edge/Firefox dengan **DevTools → Console & Network** terbuka. Kriteria kelulusan: **0 error JavaScript**, **0 laporan pelanggaran CSP (`Refused to execute...` / `Refused to apply inline style...`)**, **0 permintaan keluar ke `fonts.googleapis.com` / `fonts.gstatic.com` / `fonts.bunny.net`**, dan seluruh font `.woff2` dimuat dengan HTTP 200 dari origin aplikasi.

### Checklist Skenario Uji Browser Wajib

1. **Halaman Publik & Autentikasi**:
   - `/` (`welcome`), `/kenali-perasaan`, `/ruang-cerita`, `/pesan-untuk-jiwa`, `/bantuan`, `/tentang`, `/login`.
   - Uji toggle mode terang/gelap (pastikan tanpa kedipan FOUC saat muat ulang), menu navigasi mobile (`publicShell`), buka/tutup modal `<dialog>`, toggle lihat/sembunyikan kata sandi (`passwordToggle`), dan status loading tombol masuk (`submitState`).
2. **Dashboard & Fitur Siswa**:
   - Login sebagai akun uji siswa → buka dashboard, `/keluhan/buat`, `/keluhan`, `/keluhan/{id}`, `/percakapan`, `/profil`.
   - Uji sidebar mobile/collapse (`studentShell`), pemilihan perasaan & kategori + penghitung karakter (`studentComplaintForm`), pengiriman keluhan, pengiriman pesan chat realtime + lampiran (`chatRoom`), serta modal ganti kata sandi & pratinjau ubah foto profil (`profileModals`, `photoPreview`).
3. **Dashboard & Fitur Guru BK**:
   - Login sebagai akun uji Guru BK → buka dashboard Guru BK, daftar keluhan, keluhan mendesak, daftar & ruang percakapan, daftar siswa, laporan statistik, laporan individu siswa, motivasi, dan profil.
   - Uji polling statistik live + lebar batang grafik kategori & perasaan (`counselorDashboardStats`, `counselorReportStats`, `counselorStudentStats`), pencarian instan (`searchableList`), panel lipat (`togglePanel`), penghitung karakter motivasi (`charCounter`), modal edit profil & ganti kata sandi (`bkShell`), konfirmasi hapus (`data-confirm`), serta tombol cetak laporan (`data-print-page`).
4. **Dashboard & Fitur Pengelola Sistem**:
   - Login sebagai akun uji Pengelola Sistem → buka dashboard admin, lonceng notifikasi kendala realtime (`adminAlertsBell`, `adminAlertNavBadge`), pengguna (daftar, tambah, detail, toggle status/reset/hapus via `adminUserCreateForm` & `adminUserDetailPage`), kelas (`adminClassEditForm`), roster & impor (`adminRosterEditForm`, `adminRosterImportForm`, `adminRosterPreviewPage`), Audit Log + panel geser detail metadata (`auditLogPage`), Backup & Restore (`adminBackupPage`), dan Pengaturan Sistem.
5. **Verifikasi Jaringan Offline / Terisolasi**:
   - Verifikasi pada DevTools Network bahwa seluruh aset CSS, JS, dan `.woff2` berasal murni dari origin aplikasi (`'self'`), tanpa permintaan ke CDN eksternal, sehingga tampilan tipografi tetap utuh pada jaringan intranet sekolah tanpa akses internet luar.
