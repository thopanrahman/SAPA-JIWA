# Laporan Implementasi Fase 4 — Pengerasan CSP Tahap 1 (Non-Breaking) SAPA JIWA

- **Tanggal Implementasi**: 27 November 2026
- **Dokumen Referensi**:
  - `docs/deployment/PHASE_3_STAGING_READINESS.md`
  - `docs/deployment/PHASE_1_SECURITY_IMPLEMENTATION.md`
- **Cakupan**: Menghapus `'unsafe-inline'` dari direktif `script-src` pada `Content-Security-Policy` secara aman (*non-breaking*) dengan memindahkan seluruh skrip inline dan *event handler* DOM inline pada seluruh template Blade ke implementasi JavaScript eksternal same-origin.
- **Batas Pekerjaan**: Tidak ada perubahan database/migrasi, tidak ada perubahan autentikasi/otorisasi/logika bisnis, tidak ada deployment atau perubahan konfigurasi server sekolah, tidak ada operasi Git destruktif, dan **tidak melanjutkan** ke CSP Tahap 2 (`@alpinejs/csp`) maupun integrasi ClamAV.
- **Status Akhir**: **PASS** *(seluruh sasaran CSP Tahap 1 terpenuhi dan terverifikasi penuh; keterbatasan CSP Tahap 2 terdokumentasi secara jujur).*

---

## 1. Hasil Audit Ulang Rekursif (85 Template Blade)

Audit ulang menyeluruh secara rekursif terhadap seluruh **85 berkas `*.blade.php`** di bawah `resources/views/` (termasuk subdirektori bertingkat seperti `components/bk/` dan `counselor/*/`) menemukan total **36 ketergantungan skrip / event handler inline** pada **17 berkas Blade** — lebih lengkap daripada temuan awal Fase 3:

| Jenis Temuan Inline | Jumlah | Lokasi Berkas Blade |
|---|---|---|
| **Blok `<script>` inline (anti-flicker tema gelap)** | 4 | `layouts/app.blade.php`, `layouts/bk-dashboard.blade.php`, `layouts/dashboard.blade.php`, `public/layout.blade.php` |
| **Blok `<script>` inline (pengendali modal `<dialog>`)** | 3 | `public/bantuan.blade.php`, `public/feelings.blade.php`, `public/messages.blade.php` |
| **Atribut `onsubmit="return confirm(...)"`** | 4 | `guru-bk/dashboard.blade.php`, `counselor/announcements/index.blade.php`, `counselor/motivations/index.blade.php`, `counselor/students/show.blade.php` |
| **Atribut `onclick="window.print()"`** | 1 | `counselor/reports/student.blade.php` |
| **Atribut `onerror="..."` (fallback gambar/avatar/logo)** | 24 | `layouts/app.blade.php` (1), `layouts/bk-dashboard.blade.php` (3), `layouts/dashboard.blade.php` (3), `dashboard/student.blade.php` (2), `dashboard.blade.php` (2), `guru-bk/dashboard.blade.php` (2), `guru-bk/profil.blade.php` (4), `components/bk/edit-profil-modal.blade.php` (1), `profile/edit.blade.php` (5), `pages/pesan-untuk-jiwa.blade.php` (1) |
| **URL `javascript:`** | 0 | Tidak ditemukan |
| **Total ketergantungan `script-src 'unsafe-inline'`** | **36** | Seluruhnya telah direfaktor ke JavaScript eksternal same-origin (**0 tersisa**) |

> **Catatan Audit**: Menemukan dan memindahkan 28 *event handler* tambahan (`3` `onsubmit=`, `1` `onclick=`, dan `24` `onerror=`) di luar 7 `<script>` + 1 `onsubmit=` awal sangat krusial, karena CSP Level 2/3 memblokir seluruh atribut `on*=` begitu `'unsafe-inline'` dihapus dari `script-src`.

---

## 2. Perubahan Keamanan dan Arsitektur JavaScript

### A. Perubahan Header CSP (`app/Http/Middleware/SecurityHeaders.php`)
- **Sebelum**: `script-src 'self' 'unsafe-inline' 'unsafe-eval'`
- **Sesudah**: `script-src 'self' 'unsafe-eval'`
- Direktif keamanan lain tetap dipertahankan (`default-src 'self'`, `base-uri 'self'`, `form-action 'self'`, `frame-ancestors 'none'`, `object-src 'none'`, `connect-src` dinamis untuk WebSocket Reverb, `upgrade-insecure-requests` & HSTS pada HTTPS produksi).
- Karena `script-src-attr` tidak melonggarkan kebijakan, browser memblokir baik tag `<script>` inline maupun seluruh atribut *event handler* DOM inline (`onclick`, `onsubmit`, `onerror`, dll.).

### B. Arsitektur JavaScript Eksternal Pengganti
1. **Anti-Flicker Tema Sinkron — `public/assets/js/theme-init.js`**
   - Dimuat melalui `<script src="{{ asset('assets/js/theme-init.js') }}"></script>` di dalam `<head>` sebelum `@vite(...)` pada 4 layout bertema (`app`, `bk-dashboard`, `dashboard`, `public/layout`).
   - Sengaja ditempatkan sebagai berkas same-origin sinkron (bukan di modul ES Vite yang bersifat `defer`) agar kelas `.dark` tetap diterapkan **sebelum *first paint*** tanpa kedipan tema (*FOUC*), dengan pembungkus `try/catch` aman untuk browser mode privasi ketat.
2. **Pengendali Modal `<dialog>` — `resources/js/dialogs.js`** (diimpor oleh `resources/js/app.js`)
   - Menggunakan delegasi *event* `click` pada `[data-dialog-target]` dan `dialog [data-dialog-close]` sehingga seluruh halaman publik (`kenali-perasaan`, `messages`, `bantuan`) tetap mendukung buka/tutup modal, tombol `Esc`, dan pengembalian fokus bawaan `<dialog>` tanpa blok `<script>` inline.
3. **Konfirmasi Formulir Deklaratif — `resources/js/confirm-forms.js`** (diimpor oleh `resources/js/app.js`)
   - Menggunakan delegasi *event* `submit` pada `form[data-confirm]` untuk menggantikan 4 atribut `onsubmit="return confirm(...)"` (hapus motivasi di dashboard & halaman motivasi Guru BK, hapus pengumuman, dan hapus permanen data siswa).
4. **Tombol Cetak Deklaratif — `resources/js/print-actions.js`** (diimpor oleh `resources/js/app.js`)
   - Menggunakan delegasi *event* `click` pada `[data-print-page]` untuk menggantikan `onclick="window.print()"` pada halaman laporan individu siswa Guru BK.
5. **Fallback Gambar Deklaratif — `resources/js/image-fallbacks.js`** (diimpor oleh `resources/js/app.js`)
   - Menggunakan listener fase *capture* (`document.addEventListener('error', ..., true)`) disertai pemindaian gambar yang mungkin gagal sebelum modul ES berjalan (`img.complete && img.naturalWidth === 0`) untuk atribut `data-img-fallback-src`, `data-img-fallback-sibling`, `data-img-fallback-hide`, `data-img-fallback-parent-class`, dan `data-img-fallback-parent-text` (dilengkapi pelindung anti-*infinite-loop*).

---

## 3. Daftar File yang Ditambahkan dan Diubah

### File Ditambahkan (7 Berkas)
1. `public/assets/js/theme-init.js`
2. `resources/js/dialogs.js`
3. `resources/js/confirm-forms.js`
4. `resources/js/print-actions.js`
5. `resources/js/image-fallbacks.js`
6. `tests/Feature/Security/CspStageOneTest.php`
7. `docs/deployment/PHASE_4_CSP_STAGE_1.md` *(laporan ini)*

### File Diubah (20 Berkas)
1. `app/Http/Middleware/SecurityHeaders.php` — menghapus `'unsafe-inline'` dari `script-src` dan memperbarui dokumentasi kebijakan CSP.
2. `resources/js/app.js` — mengimpor & menginisialisasi `initDialogs`, `initConfirmForms`, `initImageFallbacks`, dan `initPrintActions`.
3. `resources/views/layouts/app.blade.php` — mengganti `<script>` tema inline + 1 `onerror=`.
4. `resources/views/layouts/bk-dashboard.blade.php` — mengganti `<script>` tema inline + 3 `onerror=`.
5. `resources/views/layouts/dashboard.blade.php` — mengganti `<script>` tema inline + 3 `onerror=`.
6. `resources/views/public/layout.blade.php` — mengganti `<script>` tema inline.
7. `resources/views/public/bantuan.blade.php` — menghapus blok `@push('scripts') <script>` dialog inline.
8. `resources/views/public/feelings.blade.php` — menghapus blok `@push('scripts') <script>` dialog inline.
9. `resources/views/public/messages.blade.php` — menghapus blok `@push('scripts') <script>` dialog inline.
10. `resources/views/guru-bk/dashboard.blade.php` — mengganti 1 `onsubmit=` ke `data-confirm` + 2 `onerror=`.
11. `resources/views/counselor/announcements/index.blade.php` — mengganti 1 `onsubmit=` ke `data-confirm`.
12. `resources/views/counselor/motivations/index.blade.php` — mengganti 1 `onsubmit=` ke `data-confirm`.
13. `resources/views/counselor/students/show.blade.php` — mengganti 1 `onsubmit=` ke `data-confirm`.
14. `resources/views/counselor/reports/student.blade.php` — mengganti 1 `onclick="window.print()"` ke `data-print-page`.
15. `resources/views/dashboard/student.blade.php` — mengganti 2 `onerror=`.
16. `resources/views/dashboard.blade.php` — mengganti 2 `onerror=`.
17. `resources/views/guru-bk/profil.blade.php` — mengganti 4 `onerror=`.
18. `resources/views/components/bk/edit-profil-modal.blade.php` — mengganti 1 `onerror=`.
19. `resources/views/profile/edit.blade.php` — mengganti 5 `onerror=`.
20. `resources/views/pages/pesan-untuk-jiwa.blade.php` — mengganti 1 `onerror=`.

---

## 4. Hasil Verifikasi Wajib Lengkap

| Pemeriksaan | Perintah / Cakupan | Hasil Aktual | Status |
|---|---|---|---|
| **Automated Test Suite** (`sapa_jiwa_test`) | `php artisan test` (termasuk 5 test baru di `CspStageOneTest`) | **275 / 275 passed, 0 failed, 1.509 assertions** (`54,48s`) | **PASS** |
| **Pemeriksaan Sintaks PHP** | `php -l` seluruh file PHP (`app`, `bootstrap`, `config`, `database`, `routes`, `tests`) | **194 / 194 berkas lulus, 0 error** | **PASS** |
| **Validasi Sintaks JavaScript** | `node --check` pada 5 berkas JS baru | **5 / 5 lulus, 0 error** | **PASS** |
| **Frontend Production Build** | `npm run build` (`vite v8.3.8`) | **Berhasil (`530ms`)**, 13 modul terbundel (`app-CEN9UD7P.js`, 156,62 kB / gzip 47,61 kB) | **PASS** *(lokal; wajib rebuild bersih untuk staging)* |
| **Audit Rekursif Blade (85 Berkas)** | Scan seluruh `resources/views/**/*.blade.php` + uji otomatis `CspStageOneTest` | **0 `<script>` inline**, **0 atribut `on*=`**, **0 URL `javascript:`**; hanya 4 tag eksternal `<script src=".../assets/js/theme-init.js">` | **PASS** |
| **Verifikasi Fungsi Terkait** | Uji render halaman publik (`home`, `kenali-perasaan`, `messages`, `bantuan`, `login`), dashboard & profil Siswa, Guru BK, Pengelola, serta aksi hapus motivasi | Header CSP aktif tanpa `'unsafe-inline'` pada `script-src`, atribut `<dialog>` & `data-confirm` & `data-img-fallback-*` & `theme-init.js` hadir utuh, penghapusan motivasi lulus tanpa regresi | **PASS** |

---

## 5. Penggunaan `unsafe-inline` dan `unsafe-eval` yang Masih Tersisa

Sesuai prinsip keterbukaan dan keamanan tanpa merusak aplikasi, dua kelonggaran CSP berikut **masih dipertahankan secara sadar** hingga pekerjaan lanjutan disetujui:

| Direktif & Nilai Tersisa | Bukti Teknis Aktual (Scan 85 Berkas Blade) | Alasan Dipertahankan pada Tahap 1 | Rencana Penanganan (Bukan Cakupan Tahap 1) |
|---|---|---|---|
| **`script-src 'unsafe-eval'`** | **271 direktif Alpine.js v3** (`x-data`, `x-show`, `@click`, `@change`, `@keydown`, `x-init`, `x-model`, `x-text`) tersebar di layout, sidebar, dropdown, modal, tabel filter, chat konseling, dan lonceng notifikasi. | Paket `alpinejs ^3.17.5` standar mengevaluasi ekspresi atribut melalui `new Function()`. Menghapus `'unsafe-eval'` sekarang akan melumpuhkan seluruh interaksi UI berbasis Alpine.js. | **CSP Tahap 2**: Migrasi ke `@alpinejs/csp` + refaktor ekspresi inline ke modul `Alpine.data(...)` disertai uji browser end-to-end. |
| **`style-src 'unsafe-inline'`** (+ `https://fonts.googleapis.com` & `font-src https://fonts.gstatic.com`) | **71 atribut `style="..."` inline**, **5 blok `<style>`** (`layouts/app`, `layouts/bk-dashboard`, `layouts/dashboard`, `layouts/guest`, `public/story`), manipulasi `style="display: none;"` oleh `x-show` Alpine.js, dan pemuatan Google Fonts CDN di 5 layout. | Menghapus `'unsafe-inline'` pada `style-src` sekarang akan mematahkan tampilan elemen `x-show`, lebar dinamis, dan font halaman. | Pindahkan 5 blok `<style>` ke `resources/css/app.css`, *self-host* font di bundel Vite, dan evaluasi penghapusan atribut `style=` pada tahap berikutnya. |

---

## 6. Risiko / Keterbatasan yang Masih Tersisa

1. **Verifikasi Browser Interaktif Nyata**: Automated test PHPUnit memverifikasi header HTTP CSP, struktur HTML hasil render, keberadaan modul JS, dan tidak adanya skrip/handler inline, namun **tidak menjalankan mesin JavaScript browser nyata** (DevTools Console). Saat staging/UAT nanti, tetap wajib melakukan uji klik langsung pada browser (toggle dark mode, modal `<dialog>` publik, konfirmasi hapus motivasi/pengumuman/siswa, tombol cetak laporan, dan simulasi gambar gagal muat) sambil memantau tab Console untuk memastikan **0 CSP violation**.
2. **Keamanan Terhadap XSS Berbasis `eval`**: Selama `'unsafe-eval'` masih ada di `script-src` untuk Alpine.js v3, mitigasi utama XSS tetap bertumpu pada auto-escaping Blade (`{{ ... }}`), validasi input ketat, dan penghapusan total `'unsafe-inline'` pada `script-src` yang baru saja dicapai di Tahap 1 ini.
3. **Catatan Build Lokal**: `npm run build` pada mesin pengembangan lokal masih membaca `.env` lokal (`127.0.0.1`), sehingga untuk staging/produksi tetap wajib dilakukan build ulang menggunakan konfigurasi staging/produksi (sesuai `docs/deployment/PHASE_3_STAGING_READINESS.md`).
