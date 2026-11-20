# Inventaris Aset Visual SAPA JIWA

Status: penataan ulang direktori aset (2026-11-15) + penambahan aset Beranda hasil desain baru.
Root aset: `public/assets/`. Semua referensi di template memakai helper Laravel `asset('assets/...')`.

## Ringkasan

| Keterangan | Jumlah |
|---|---|
| Total file aset gambar | 21 |
| Direktori aset | 12 |
| Aset dipakai ulang lintas halaman | 9 (7 maskot emosi + logo + ilustrasi siswa) |
| Aset khusus satu halaman | 12 (7 Beranda + 2 Kenali Perasaan + 3 dokumentasi Tentang Kami) |
| Aset hilang (MISSING) | 0 |
| Aset duplikat | 0 |
| Aset tidak teridentifikasi | 1 (`public/favicon.ico`, 0 byte, tanpa referensi) |

## 1. Brand

| Nama file | Lokasi | Ukuran | Fungsi visual | Dipakai di |
|---|---|---|---|---|
| `logo-sapa-jiwa.png` | `public/assets/brand/logo/` | 2000×2000, 1.188 KB | Logo resmi SAPA JIWA: kepala header (navbar) dan blok identitas di footer. Dirender kecil (`h-10` header, `h-12` footer) dengan `object-contain`. | `resources/views/public/layout.blade.php` (baris 36, 96) — tampil di seluruh halaman publik |

Catatan: hanya ada satu berkas logo. Varian SVG dan `favicon.png` **belum tersedia**.

## 2. Emosi (maskot karakter)

Satu lokasi sumber untuk seluruh maskot perasaan. Semua 320×320 px, latar transparan, gaya ilustrasi sama.

| Nama file | Lokasi | Ukuran | Fungsi visual | Dipakai di |
|---|---|---|---|---|
| `emotion-senang.png` | `public/assets/emotions/` | 320×320, 107 KB | Maskot ekspresi senang; figur utama/penutup hero | `feelings` (124, 165 — dinamis), `story` (51), `messages` (48, 69), `bantuan` (87) |
| `emotion-sedih.png` | `public/assets/emotions/` | 320×320, 91 KB | Maskot ekspresi sedih; pendamping hero dan panel "Guru BK mendengarkan" | `feelings` (dinamis), `bantuan` (86) |
| `emotion-cemas.png` | `public/assets/emotions/` | 320×320, 104 KB | Maskot ekspresi cemas; ornamen sudut panel dukungan | `feelings` (dinamis), `bantuan` (126, dekoratif) |
| `emotion-marah.png` | `public/assets/emotions/` | 320×320, 115 KB | Maskot ekspresi marah; kartu emosi pada galeri tujuh perasaan | `feelings` (dinamis, baris 124 & 165) |
| `emotion-kecewa.png` | `public/assets/emotions/` | 320×320, 116 KB | Maskot ekspresi kecewa; figur pendamping hero Pesan untuk Jiwa | `messages` (47), `feelings` (dinamis) |
| `emotion-bingung.png` | `public/assets/emotions/` | 320×320, 92 KB | Maskot ekspresi bingung; figur pendamping hero Ruang Cerita | `story` (50), `feelings` (dinamis) |
| `emotion-lelah.png` | `public/assets/emotions/` | 320×320, 102 KB | Maskot ekspresi lelah; kartu emosi pada galeri tujuh perasaan | `feelings` (dinamis, baris 124 & 165) |

Referensi dinamis pada halaman Kenali Perasaan memakai pola `asset('assets/emotions/emotion-'.$feeling['slug'].'.png')`, sehingga slug pada data Blade (`senang`, `sedih`, `marah`, `cemas`, `kecewa`, `bingung`, `lelah`) wajib sama dengan nama berkas.

## 3. Ilustrasi bersama (shared)

| Nama file | Lokasi | Ukuran | Fungsi visual | Dipakai di |
|---|---|---|---|---|
| `schoolmates-waving.jpg` | `public/assets/shared/` | 900×822, 184 KB | Ilustrasi dua siswa MTs tersenyum dan melambaikan tangan; gambar utama yang mewakili suasana ramah sekolah | `tentang` (54), `resources/views/pages/pesan-untuk-jiwa.blade.php` (209 — template lama, tidak dirutekan) |

Beranda tidak lagi memakai berkas ini setelah hero diganti aset desain baru.

## 4. Beranda (aset khusus halaman)

Seluruh berkas berada di `public/assets/pages/beranda/`.

| Nama file | Lokasi | Ukuran | Fungsi visual | Dipakai di |
|---|---|---|---|---|
| `heading 1.png` | `beranda/heading/` | 594×420, 328 KB | Ilustrasi utama (hero) Beranda; latar transparan, konten tumbuh ke bawah, dirender `object-contain` `max-w-[560px]` | `home` (hero, baris 38) |
| `kenali_perasaan.png` | `beranda/body/` | 86×88, 13 KB | Ikon kartu navigasi "Kenali Perasaan"; menggantikan glyph teks pada chip ikon | `home` (baris 47) |
| `ruang_cerita.png` | `beranda/body/` | 109×90, 16 KB | Ikon kartu navigasi "Ruang Cerita" | `home` (baris 50) |
| `pesan_untuk_jiwa.png` | `beranda/body/` | 89×90, 13 KB | Ikon kartu navigasi "Pesan untuk Jiwa" | `home` (baris 53) |
| `butuh_bantuan.png` | `beranda/body/` | 87×86, 13 KB | Ikon kartu navigasi "Butuh Bantuan?" | `home` (baris 56) |
| `body bawah 1.png` | `beranda/body/` | 365×221, 105 KB | Ilustrasi kartu "Ingat, ya" (kanan bawah); latar putih, dipadukan dengan `mix-blend-multiply` | `home` (baris 69) |
| `body bawah 2.png` | `beranda/body/` | 343×243, 155 KB | Ilustrasi kartu "Kenali ruangmu" (kanan bawah); latar putih, `mix-blend-multiply` | `home` (baris 79) |

Catatan penamaan: berkas ini diberi nama oleh pemilik desain (`heading 1.png`, `body bawah 1.png`, `kenali_perasaan.png`) dan **sengaja tidak diubah** agar tetap sama dengan rujukan desain. Karakter spasi pada nama berkas tetap dapat diakses lewat `asset()`.

Fungsi visual di atas ditetapkan dari ukuran, rasio, saluran alfa, sebaran piksel, dan posisi render — bukan dari pembacaan visual langsung (agen tidak multimodal pada sesi ini). Lihat bagian 7.

## 5. Kenali Perasaan (aset khusus halaman)

| Nama file | Lokasi | Ukuran | Fungsi visual | Dipakai di |
|---|---|---|---|---|
| `heading 2.png` | `public/assets/pages/kenali-perasaan/` | 1859×846, 1.663 KB | Ilustrasi hero halaman Kenali Perasaan; latar lavender solid `#dbcaFD`, komposisi padat dengan massa di bagian bawah. Dirender `mx-auto w-full max-w-[560px] object-contain` di kolom kanan hero | `feelings` (baris 104) |
| `body bawah.png` | `public/assets/pages/kenali-perasaan/body/` | 396×173, 91 KB | Ilustrasi penutup berbagi cerita dengan Guru BK; latar transparan. Menggantikan blok teks peringatan pada band gelap | `feelings` (baris 151) |

Catatan: `heading 2.png` berukuran 1,6 MB untuk area hero. Bila kecepatan muat jadi masalah, kompres ke WebP/JPEG kualitas 80 (belum dilakukan agar berkas asli pemilik desain tidak berubah).
## 6. Dokumentasi Tentang Kami

| Nama file | Lokasi | Ukuran | Fungsi visual | Dipakai di |
|---|---|---|---|---|
| `about-kkn-day-1.jpg` | `assets/pages/tentang-kami/documentation/` | 1109×624, 138 KB | Foto dokumentasi kegiatan KKN; kartu galeri "Sosialisasi program" | `resources/views/public/tentang.blade.php` (array `$galeri`, dirender baris 153) |
| `about-kkn-day-2.jpg` | idem | 1894×1065, 318 KB | Foto dokumentasi kegiatan KKN; kartu galeri "Pendampingan penggunaan" | idem |
| `about-kkn-additional.jpg` | idem | 1500×1119, 365 KB | Foto dokumentasi tambahan; kartu galeri "Dokumentasi kegiatan" | idem |

Ketiga foto dirender `aspect-[4/3] object-cover` dengan `loading="lazy"`.

## 7. Aset tidak teridentifikasi / tidak terpakai

| Berkas | Lokasi | Kondisi | Tindakan |
|---|---|---|---|
| `favicon.ico` | `public/favicon.ico` | 0 byte (kosong), tidak dirujuk satu pun template | Dibiarkan. Perlu dibuat ulang dari `logo-sapa-jiwa.png` bila favicon diinginkan. |

## 8. Aset yang belum tersedia (MISSING)

| Kebutuhan | Status |
|---|---|
| `assets/brand/logo/logo-sapa-jiwa.svg` | MISSING — hanya versi PNG |
| `assets/brand/logo/favicon.png` | MISSING — `favicon.ico` ada tetapi 0 byte |
| `assets/brand/identity/` | MISSING |
| `assets/characters/` (siswa, guru BK, ekspresi) | MISSING — tidak ada potret karakter terpisah |
| `assets/pages/ruang-cerita/` | MISSING — memakai `emotions/` |
| `assets/pages/pesan-untuk-jiwa/` | MISSING — memakai `emotions/` |
| `assets/pages/butuh-bantuan/` | MISSING — memakai `emotions/` |
| `assets/pages/tentang-kami/hero/` | MISSING — memakai `shared/schoolmates-waving.jpg` |
| `assets/pages/tentang-kami/team/` | MISSING |
| `assets/pages/kenali-perasaan/body/` lainnya | SEBAGIAN — hanya `body bawah.png` |
| `assets/icons/` | MISSING — ikon halaman lain masih SVG inline |
| `assets/backgrounds/` | MISSING — latar memakai gradien Tailwind |

## 9. Catatan teknis

- Tidak ada aturan Tailwind kustom yang memakai `url(...)`; latar dan dekorasi memakai utilitas gradien/border.
- `vite.config.js` hanya memuat `resources/css/app.css` dan `resources/js/app.js`; gambar berada di `public/` dan tidak melewati pipeline Vite.
- Ilustrasi `body bawah 1.png` dan `body bawah 2.png` berlatar putih, ditempel pada kartu berlatar lavender; dipakai `mix-blend-multiply` agar latar putih menyatu tanpa menyunting berkas asli.
- `heading 1.png` berlatar transparan sehingga bingkai putih (`.border-4 border-white/70`) pada hero Beranda dilepas agar tidak memotong ilustrasi.
