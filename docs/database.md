# Struktur Database SAPA JIWA V2

Dokumen ini menjelaskan skema yang benar-benar dipakai V2 pada PostgreSQL 17.11. Model data lama tetap dipertahankan agar kompatibel, tetapi tidak semua tabel dipakai oleh route V2.

## 1. Isolasi database

| Item | Nilai |
|---|---|
| Database aplikasi | `sapa_jiwa_v2` |
| Database pengujian | `sapa_jiwa_v2_test` |
| Koneksi | PostgreSQL lokal |
| Migration V2 | `2026_12_06_000001_v2_roles_email_and_chat_simulation.php` |

- V2 tidak pernah terhubung ke database V1.
- Database V1 tidak dibaca, disalin, atau dimigrasikan oleh aplikasi V2.
- Jangan menjalankan `migrate:fresh` pada database yang belum dikonfirmasi.
- Nama database dan kredensial hanya berada di `.env` lokal; `.env` tidak di-commit.

## 2. Tabel utama V2

| Tabel | Model | Fungsi V2 |
|---|---|---|
| `users` | `User` | Akun `student`/`teacher`, email lowercase unik, verifikasi email |
| `password_reset_tokens` | — | Token reset password Laravel |
| `sessions` | — | Sesi login |
| `complaints` | `Complaint` | Cerita pribadi pemilik akun (immutable, tanpa status) |
| `conversations` | `Conversation` | Satu ruang percakapan per akun |
| `messages` | `Message` | Pesan pemilik ruang; `assignment_id` nullable |
| `attachments` | `Attachment` | Lampiran privat dengan status pemindaian |
| `complaint_visibilities` | `ComplaintVisibility` | Sembunyikan cerita dari tampilan sendiri |
| `message_visibilities` | `MessageVisibility` | Sembunyikan pesan dari tampilan sendiri |
| `conversation_visibilities` | `ConversationVisibility` | Sembunyikan percakapan dari tampilan sendiri |
| `attachment_visibilities` | `AttachmentVisibility` | Sembunyikan lampiran dari tampilan sendiri |
| `announcements` | `Announcement` | Pengumuman terbit, hanya baca |
| `motivational_messages` | `MotivationalMessage` | Pesan motivasi publik |
| `notifications` | `Notification` | Notifikasi milik sendiri |
| `privacy_consents` | `PrivacyConsent` | Persetujuan kebijakan privasi per versi |
| `audit_logs` | `AuditLog` | Audit append-only |
| `system_alerts` | `SystemAlert` | Laporan kendala teknis |
| `system_alert_histories` | `SystemAlertHistory` | Riwayat status kendala |
| `backup_runs` | `BackupRun` | Riwayat backup/restore |
| `system_settings` | `SystemSetting` | Pengaturan operasional non-rahasia |
| `deletion_ledger_entries` | `DeletionLedgerEntry` | Tombstone penghapusan permanen |

## 3. Tabel lama yang dipertahankan

Tabel berikut masih ada karena kompatibilitas skema V1, tetapi **tidak dipakai route V2**:

- `classes`
- `student_rosters`
- `student_class_histories`
- `activation_codes`
- `activation_code_usages`
- `conversation_assignments`

Konsekuensi:

- Registrasi V2 tidak memakai NIS, kode aktivasi, atau roster.
- Tidak ada route V2 untuk mengelola kelas, roster, kode aktivasi, atau assignment.
- `conversation_assignments` tetap memiliki constraint agar data historis valid, tetapi V2 tidak membuat assignment baru.
- Relasi roster ke akun masih dapat ditampilkan sebagai informasi akun bila `student_rosters.user_id` tertaut.

## 4. Perubahan skema V2

Migration V2 melakukan:

1. Memeriksa duplikat email yang hanya berbeda kapitalisasi; migrasi berhenti bila ada.
2. Mengubah seluruh `users.email` menjadi huruf kecil.
3. Membuat indeks unik `users_email_lower_unique` pada `lower(email)`.
4. Mengganti constraint `users_role_check` agar hanya menerima `student` dan `teacher`.
5. Mengubah role lama di luar dua nilai tersebut menjadi `teacher`; role default menjadi `student`.
6. Membuat `messages.assignment_id` nullable agar pesan dapat dikirim tanpa penugasan.
7. Tidak menghapus tabel/kolom lama.

Down migration mengembalikan constraint role lama dan menghapus indeks lowercase. Down migration tidak memasang kembali `NOT NULL` pada `assignment_id` bila sudah ada pesan tanpa assignment, agar data tidak hilang.

## 5. Aturan integritas utama

| Aturan | Mekanisme |
|---|---|
| Role hanya `student`/`teacher` | CHECK `users_role_check` |
| Email unik case-insensitive | UNIQUE INDEX `users_email_lower_unique` + validasi aplikasi |
| Email unik persis | UNIQUE `users.email` (warisan V1) |
| Satu akun satu percakapan | UNIQUE `conversations.student_user_id` |
| Pesan tanpa assignment | `messages.assignment_id` nullable |
| Keluhan tanpa status/edit | Tidak ada kolom `status`/`updated_at` di `complaints` |
| Pesan tanpa `complaint_id` | Kolom tidak dibuat; diuji otomatis |
| Visibilitas tidak ganda | UNIQUE `(resource_id, user_id)` pada empat tabel visibilitas |
| Persetujuan tidak ganda | UNIQUE `(user_id, policy_version)` |
| Audit append-only | Trigger `audit_logs_no_update` dan `audit_logs_no_delete` |
| Assignment lama tidak tumpang tindih | Exclusion constraint + partial unique aktif |
| Kode aktivasi lama tetap valid | Partial unique + CHECK kuota/kedaluwarsa |

## 6. Indeks utama

- `users_email_lower_unique` pada `lower(email)`.
- `complaints(student_user_id, created_at)`.
- `messages(conversation_id, created_at)`, `messages(assignment_id, created_at)`, `messages(sender_user_id, created_at)`.
- `notifications(user_id, read_at, created_at)`.
- `audit_logs(occurred_at)`, `(actor_user_id, occurred_at)`, `(action, occurred_at)`, `(target_type, target_id)`.
- `system_alerts(affected_role, last_occurred_at)`, `(read_at, last_occurred_at)`, indeks deduplikasi.
- Indeks roster/kelas/kode aktivasi tetap ada untuk kompatibilitas.

## 7. Foreign key dan penghapusan

| Relasi | Perilaku |
|---|---|
| `student_rosters.class_id` → `classes` | RESTRICT |
| `student_rosters.user_id` → `users` | SET NULL |
| `complaints.student_user_id` → `users` | CASCADE |
| `conversations.student_user_id` → `users` | CASCADE |
| `conversation_assignments.teacher_user_id` → `users` | RESTRICT |
| `messages.conversation_id` → `conversations` | CASCADE |
| `messages.assignment_id` → `conversation_assignments` | CASCADE, nullable |
| `messages.sender_user_id` → `users` | CASCADE |
| `attachments.message_id` → `messages` | CASCADE |
| Tabel visibilitas | CASCADE |
| `audit_logs.actor_user_id` → `users` | SET NULL |
| `deletion_ledger_entries.performed_by` → `users` | SET NULL |

Menghapus akun akan menghapus keluhan, percakapan, pesan, dan lampiran miliknya, tetapi roster sekolah tetap ada dan `user_id` roster menjadi null. Prosedur penghapusan akun tidak disediakan sebagai route V2.

## 8. Seeder data sintetis

`Database\Seeders\DemoDataSeeder` membuat:

- 4 akun: 1 `teacher`, 3 `student` (email `@sapa-jiwa.test`).
- 2 cerita, 2 percakapan, 3 pesan (semua `assignment_id` null).
- 2 pengumuman (satu draf), 2 pesan motivasi sistem.
- Data pendukung seperti roster/kelas seperlunya untuk tampilan akun.
- Tidak ada akun Guru BK, admin, assignment, kode aktivasi, atau data pribadi nyata.

Seeder dilewati bila `guru.contoh@sapa-jiwa.test` sudah ada.

Menjalankan pada database V2 yang sudah dikonfirmasi:

```powershell
php artisan migrate --seed
```

**Peringatan:** `migrate:fresh` menghapus seluruh tabel. Jangan dijalankan pada database berisi data penting.

## 9. Pengujian

```powershell
php artisan test tests/Feature/DatabaseSchemaTest.php
```

`DatabaseSchemaTest` mencakup 14 skenario:

- pemisahan keluhan/pesan;
- pesan tanpa assignment;
- role hanya `student`/`teacher`;
- satu percakapan per akun;
- satu roster satu akun;
- assignment aktif tidak tumpang tindih;
- assignment berurutan diterima;
- visibilitas tidak ganda;
- audit tidak dapat diubah/dihapus;
- satu kode aktif per kelas (skema lama);
- kuota kode (skema lama);
- penghapusan akun menghapus data pribadi tetapi roster tetap;
- seeder V2 hanya membuat dua role dan pesan tanpa assignment.

Hasil penuh terakhir: **191 tes lulus, 1.960 assertion** (`php artisan test`, 6 Desember 2026).

## 10. Batasan

- Tabel lama tidak dibersihkan; hanya tidak dipakai route V2.
- Belum ada prosedur UI untuk membuat/menonaktifkan akun.
- Belum ada migration produksi; semua pengujian memakai database lokal terpisah.
- Skema lengkap dan riwayat kolom ada di `database/migrations/` dan `docs/ERD.md`.
