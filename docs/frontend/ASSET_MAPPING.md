# Pemetaan Aset per Halaman — SAPA JIWA

Semua halaman publik memakai satu layout: `resources/views/public/layout.blade.php`.
Layout menyumbang **aset bersama** (logo header + footer) ke seluruh halaman, sehingga tidak diulang
pada tabel per halaman.

**Aset bersama seluruh halaman**

| Slot | Aset |
|---|---|
| Logo navbar (`h-10`, baris 36) | `assets/brand/logo/logo-sapa-jiwa.png` |
| Logo footer (`h-12`, baris 96) | `assets/brand/logo/logo-sapa-jiwa.png` |
| Latar halaman | Tidak ada berkas — `bg-[#faf7ff]` (terang) / `#0F0E17` (gelap), Tailwind |
| Favicon | MISSING (`public/favicon.ico` ada, 0 byte) |

---

## 1. Beranda — `resources/views/public/home.blade.php` (route `home`)

| Slot | Aset | Catatan |
|---|---|---|
| Hero illustration | `assets/pages/beranda/heading/heading 1.png` | `object-contain`, `max-w-[560px]`, `width=594 height=420`, `fetchpriority="high"`. Latar transparan → bingkai putih `.border-4 border-white/70` dilepas |
| Hero decoration | — | Blob gradien, cincin putih, glyph `✶`/`♥` dari CSS/teks, bukan berkas |
| Section illustration — kartu "Ingat, ya" | `assets/pages/beranda/body/body bawah 1.png` | Pojok kanan bawah, `w-40 sm:w-48`, `mix-blend-multiply` (latar putih menyatu), `loading="lazy"`, dekoratif |
| Section illustration — kartu "Kenali ruangmu" | `assets/pages/beranda/body/body bawah 2.png` | idem |
| Card icons — 4 kartu navigasi | `kenali_perasaan.png`, `ruang_cerita.png`, `pesan_untuk_jiwa.png`, `butuh_bantuan.png` (semua di `assets/pages/beranda/body/`) | Menggantikan glyph teks pada chip ikon. Dirender `h-11 w-auto shrink-0 object-contain`, `loading="lazy"`; teks kartu tetap HTML |
| Emotion illustrations | — | Tidak dipakai lagi di Beranda |
| Icons lain | — | Glyph `›` pada kartu dan SVG inline bagian lain |
| Backgrounds | — | Gradien Tailwind (`from-[#d7c1ff] via-[#c9a8ff] to-[#a982ed]`) |
| Shared assets | — | Beranda kini mandiri; tidak memakai `emotions/` maupun `shared/` |

MISSING: tidak ada.

## 2. Kenali Perasaan — `resources/views/public/feelings.blade.php` (route `kenali-perasaan`)

| Slot | Aset | Catatan |
|---|---|---|
| Hero illustration | `assets/pages/kenali-perasaan/heading 2.png` | Satu ilustrasi lebar `1859×846` di kolom kanan hero: grid `lg:grid-cols-[1.02fr_.98fr]`, `items-center`, `gap-8 lg:gap-10`. Di bawah `lg` otomatis menumpuk (teks dulu, gambar di bawah). Gambar `mx-auto w-full max-w-[560px] object-contain`, `fetchpriority="high"` |
| Hero decoration | — | Cincin putih + blob lavender dari CSS, bukan berkas |
| Section illustrations | `emotion-{slug}.png` | Galeri tujuh kartu emosi, referensi dinamis `asset('assets/emotions/emotion-'.$feeling['slug'].'.png')` (baris 124) |
| Emotion illustrations | 7 berkas: `senang`, `sedih`, `marah`, `cemas`, `kecewa`, `bingung`, `lelah` | Termasuk band gelap penutup (baris 165, `h-11`, dekoratif) |
| Closing illustration | `assets/pages/kenali-perasaan/body/body bawah.png` | Menggantikan blok teks peringatan "Kalau kamu merasa dalam bahaya" pada band gelap `#1b1c31`; `max-w-[396px]`, rata kanan di `lg` |
| Icons | — | Glyph teks |
| Backgrounds | — | Gradien Tailwind, band gelap `#1b1c31` |
| Shared assets | — | — |

MISSING: ilustrasi perasaan khusus per-kartu (mockup 2.png) — kartu emosi memakai maskot `emotions/`.

Catatan: teks peringatan layanan darurat **dihapus** dari band gelap sesuai permintaan. Informasi "SAPA JIWA bukan layanan darurat" tetap tampil di footer layout dan halaman Beranda serta Butuh Bantuan.
## 3. Ruang Cerita — `resources/views/public/story.blade.php` (route `story`)

| Slot | Aset | Catatan |
|---|---|---|
| Hero illustration | `emotion-bingung.png`, `emotion-senang.png` | `senang` figur utama `fetchpriority="high"` |
| Section illustrations | — | Kartu dan pratinjau chat memakai teks, border, glyph |
| Character illustrations | `emotion-bingung.png` | Mewakili kebingungan sebelum bercerita |
| Icons | — | Glyph teks |
| Backgrounds | — | Gradien Tailwind |
| Shared assets | — | — |

MISSING: ilustrasi ruang percakapan / Guru BK (mockup 3.png) — pratinjau chat dibuat dengan HTML.

## 4. Pesan untuk Jiwa — `resources/views/public/messages.blade.php` (route `messages`)

| Slot | Aset | Catatan |
|---|---|---|
| Hero illustration | `emotion-kecewa.png`, `emotion-senang.png` | `senang` figur utama `fetchpriority="high"` |
| Section illustrations | `emotion-senang.png` | Ornamen sudut kanan bawah panel pesan Guru BK (baris 69, dekoratif) |
| Emotion illustrations | `emotion-kecewa.png`, `emotion-senang.png` | — |
| Icons | — | Glyph teks pada enam kartu pesan |
| Backgrounds | — | Gradien Tailwind |
| Shared assets | — | — |

MISSING: tidak ada.

## 5. Butuh Bantuan — `resources/views/public/bantuan.blade.php` (route `bantuan`)

| Slot | Aset | Catatan |
|---|---|---|
| Hero illustration | `emotion-sedih.png`, `emotion-senang.png` | `senang` figur utama `fetchpriority="high"` |
| Counselor illustration | `emotion-cemas.png` | Pojok kanan bawah panel "Guru BK siap mendengarkan" (baris 126, dekoratif) |
| Section illustrations | — | Kartu situasi, pendamping, dan langkah memakai teks dan glyph |
| Emotion illustrations | `emotion-sedih.png`, `emotion-senang.png`, `emotion-cemas.png` | — |
| Icons | — | Glyph teks |
| Backgrounds | — | Gradien Tailwind |
| Shared assets | — | — |

MISSING: ilustrasi Guru BK pendamping (mockup 5.png).

## 6. Tentang Kami — `resources/views/public/tentang.blade.php` (route `tentang`)

| Slot | Aset | Catatan |
|---|---|---|
| Hero illustration | `assets/shared/schoolmates-waving.jpg` | `rounded-[1.6rem] object-cover`, `fetchpriority="high"` |
| Team illustration | MISSING | Daftar "Siapa yang Terlibat?" memakai daftar bernomor |
| Documentation — kartu 1 | `assets/pages/tentang-kami/documentation/about-kkn-day-1.jpg` | `aspect-[4/3] object-cover`, `loading="lazy"` |
| Documentation — kartu 2 | `assets/pages/tentang-kami/documentation/about-kkn-day-2.jpg` | idem |
| Documentation — kartu 3 | `assets/pages/tentang-kami/documentation/about-kkn-additional.jpg` | idem |
| Emotion illustrations | — | Tidak dipakai |
| Icons | — | Glyph `→` |
| Backgrounds | — | Gradien Tailwind; kartu hijau `#eff9e1`, panel tutup `#e6dcfd` |
| Shared assets | `schoolmates-waving.jpg` | — |

MISSING: `pages/tentang-kami/hero/`, `pages/tentang-kami/team/`.

---

## Template lama (tidak dirutekan)

| Berkas | Aset | Status |
|---|---|---|
| `resources/views/pages/pesan-untuk-jiwa.blade.php` | `assets/shared/schoolmates-waving.jpg` (baris 209) | Tidak punya route; path diperbarui agar tidak ada referensi mati |

---

## Rekapitulasi pemakaian berkas

| Aset | Halaman pemakai |
|---|---|
| `logo-sapa-jiwa.png` | 6 (lewat layout) |
| `heading 1.png` | 1 (`home`) |
| `kenali_perasaan.png` | 1 (`home`) |
| `ruang_cerita.png` | 1 (`home`) |
| `pesan_untuk_jiwa.png` | 1 (`home`) |
| `butuh_bantuan.png` | 1 (`home`) |
| `body bawah 1.png` | 1 (`home`) |
| `body bawah 2.png` | 1 (`home`) |
| `heading 2.png` | 1 (`feelings`) |
| `body bawah.png` | 1 (`feelings`) |
| `emotion-senang.png` | 4 (`feelings`, `story`, `messages`, `bantuan`) |
| `emotion-sedih.png` | 2 (`feelings`, `bantuan`) |
| `emotion-cemas.png` | 2 (`feelings`, `bantuan`) |
| `emotion-bingung.png` | 2 (`feelings`, `story`) |
| `emotion-kecewa.png` | 2 (`feelings`, `messages`) |
| `emotion-marah.png` | 1 (`feelings`) |
| `emotion-lelah.png` | 1 (`feelings`) |
| `schoolmates-waving.jpg` | 2 (`tentang`, template lama) |
| `about-kkn-day-1.jpg` | 1 (`tentang`) |
| `about-kkn-day-2.jpg` | 1 (`tentang`) |
| `about-kkn-additional.jpg` | 1 (`tentang`) |
