# Kesiapan Rilis SAPA JIWA — Indeks

Dokumentasi pada folder ini adalah hasil audit kesiapan rilis (Tahap 7). Semua isinya adalah **persiapan dan penilaian**, bukan izin deployment. Tidak ada server, domain, DNS, `.env` produksi, migration produksi, atau layanan eksternal yang diubah saat dokumen ini disusun.

> **Catatan V2 (6 Desember 2026):** dokumen 01–10 ditulis untuk V1 dan sebagian masih memuat asumsi tiga role serta fitur konselor/admin. Untuk lingkup dan hasil V2, baca [`../V2-SCOPE.md`](../V2-SCOPE.md), [`../V2-IMPLEMENTATION-REPORT.md`](../V2-IMPLEMENTATION-REPORT.md), dan evaluasi Railway/Neon di [`11-railway-neon-evaluation.md`](11-railway-neon-evaluation.md). Hasil aktual V2: **191 tes lulus, 1.960 assertion**; `npm run build` berhasil. Status produksi V2 tetap **belum layak** dan belum pernah dideploy.

## Status ringkas

| Butir | Status |
| --- | --- |
| Target server dan domain | **Belum dipilih** |
| Audit kode, konfigurasi, dan dependency | Selesai (lingkungan lokal) |
| UAT lapangan (Tahap 6) | **Belum dilaksanakan** |
| Verifikasi pada server target | **NOT VERIFIED** — server belum tersedia |
| Deployment aktual | **Tidak dilakukan** |
| Rekomendasi rilis | **Belum layak** — ada blocker (lihat `09-laporan-kesiapan.md`) |

## Daftar dokumen

| No | Berkas | Isi |
| --- | --- | --- |
| 01 | `01-kebutuhan-server.md` | Matriks kebutuhan wajib dan opsional, konsekuensi bila tidak tersedia, pilihan netral |
| 02 | `02-kompatibilitas-runtime.md` | Versi PHP, Node, Composer, PostgreSQL, ekstensi, drift konfigurasi |
| 03 | `03-audit-keamanan.md` | Hasil audit keamanan statis dan bukti pendukung |
| 04 | `04-database-backup-restore.md` | Migration, urutan schema, strategi backup, restore, RPO/RTO |
| 05 | `05-layanan-background.md` | Queue, scheduler, Reverb, mail, storage: wajib/opsional dan operasionalnya |
| 06 | `06-panduan-deployment.md` | Runbook instalasi sampai troubleshooting |
| 07 | `07-rencana-deployment-rollback.md` | Rencana deployment berurutan dan rencana rollback |
| 08 | `08-smoke-test.md` | Checklist smoke test pasca-deploy |
| 09 | `09-laporan-kesiapan.md` | Status READY/BLOCKED/NOT VERIFIED/NOT APPLICABLE dan rekomendasi |
| 10 | `10-render-demo.md` | Panduan **demo publik** di Render free tier: Docker, Postgres, Reverb same-origin, batas free tier, smoke test |
| 11 | `11-railway-neon-evaluation.md` | Evaluasi Railway + Neon untuk V2: topologi, env, risiko, status belum diuji |

Berkas pendukung yang sudah ada di repository, tetap dipakai: `deploy/env.production.example`, `deploy/nginx/sapa-jiwa.conf`, `deploy/systemd/*`, `docs/backup.md`, `docs/security-report.md`, `docs/uat/`.

Berkas khusus demo Render: `Dockerfile`, `.dockerignore`, `render.yaml`, dan `deploy/render/`. Demo Render **tidak** mengubah status produksi pada `09-laporan-kesiapan.md`.

## Aturan yang dipakai

1. Status `READY` hanya diberikan bila ada bukti pemeriksaan pada lingkungan yang diperiksa.
2. Komponen yang membutuhkan server, domain, akun email, atau sertifikat ditandai `NOT VERIFIED`, bukan `READY`.
3. Nilai rahasia tidak ditulis di dokumen ini. Yang dicatat hanya nama variabel dan status pengisiannya.
4. Tidak ada deployment, migration produksi, perubahan DNS, penghapusan data, atau pengiriman email ke pengguna nyata dalam penyusunan dokumen ini.

## Pemeriksaan yang dijalankan pada tahap ini

| Pemeriksaan | Perintah | Hasil |
| --- | --- | --- |
| Test suite penuh | `php artisan test` | 214 lulus, 834 assertion |
| Build aset | `npm run build` | Berhasil, 801 ms |
| Daftar rute | `php artisan route:list` | 98 baris |
| Audit dependency PHP | `composer audit` | Tidak ada advisory |
| Audit dependency JS | `npm audit --omit=dev` | 0 kerentanan |
| Status migration lokal | `php artisan migrate:status` | 13 migration, semua `Ran` |
| Ringkasan lingkungan | `php artisan about` | Laravel 13.42.0, PHP 8.4.24, env `local`, debug aktif |
| Pemeriksaan rahasia di bundel | pencarian string kunci pada `public/build/assets/*.js` | `REVERB_APP_SECRET`, `APP_KEY`, `DB_PASSWORD` tidak ditemukan |
| Pemeriksaan `.env` di git | `git ls-files .env` | Kosong, `.env` tidak terlacak |

Catatan prosedur: test suite yang dijalankan bersamaan dengan perintah artisan lain di database uji yang sama menghasilkan kegagalan palsu (29 gagal) karena saling menimpa schema. Jalankan `php artisan test` sendiri, tanpa perintah artisan lain berjalan bersamaan.
