# Struktur Database SAPA JIWA (Tahap 3)

- Lingkup: implementasi `docs/ERD.md` memakai Laravel migrations di PostgreSQL 17.11.
- Status: struktur tersedia dan teruji. Belum ada fitur aplikasi yang memakai tabel ini.
- Prinsip: keluhan ≠ pesan, satu siswa satu percakapan, akses chat dibatasi assignment, rahasia tidak masuk repository.

## 1. Daftar tabel

| Tabel | Model | Fungsi |
|---|---|---|
| `users` | `User` | Akun siswa, Guru BK, Pengelola Sistem (role, status, verifikasi email) |
| `password_reset_tokens` | — | Token reset password bawaan Laravel |
| `sessions` | — | Sesi login |
| `classes` | `SchoolClass` | Kelas dan tahun ajaran |
| `student_rosters` | `StudentRoster` | Roster resmi sekolah (NIS, nama, status, tautan akun opsional) |
| `student_class_histories` | `StudentClassHistory` | Riwayat kelas siswa |
| `activation_codes` | `ActivationCode` | Kode aktivasi per kelas (hash, kuota, masa berlaku) |
| `activation_code_usages` | `ActivationCodeUsage` | Pemakaian kode oleh roster |
| `complaints` | `Complaint` | Keluhan siswa (immutable, tanpa status) |
| `conversations` | `Conversation` | Satu ruang percakapan permanen per siswa |
| `conversation_assignments` | `ConversationAssignment` | Periode penugasan Guru BK |
| `messages` | `Message` | Pesan chat (tanpa `complaint_id`) |
| `attachments` | `Attachment` | Lampiran pesan, disimpan privat |
| `complaint_visibilities` | `ComplaintVisibility` | Sembunyikan keluhan per akun |
| `message_visibilities` | `MessageVisibility` | Sembunyikan pesan per akun |
| `conversation_visibilities` | `ConversationVisibility` | Sembunyikan percakapan per akun |
| `attachment_visibilities` | `AttachmentVisibility` | Sembunyikan lampiran per akun |
| `announcements` | `Announcement` | Pengumuman Guru BK |
| `motivational_messages` | `MotivationalMessage` | Pesan motivasi |
| `notifications` | `Notification` | Notifikasi internal website (teks generik) |
| `privacy_consents` | `PrivacyConsent` | Persetujuan kebijakan privasi per versi |
| `audit_logs` | `AuditLog` | Audit append-only |
| `deletion_ledger_entries` | `DeletionLedgerEntry` | Tombstone penghapusan permanen |

## 2. Aturan integritas yang ditegakkan database

| Aturan | Mekanisme |
|---|---|
| Satu roster ↔ satu akun | UNIQUE `student_rosters.user_id` (nullable) |
| Satu siswa ↔ satu percakapan | UNIQUE `conversations.student_user_id` |
| Keluhan tanpa status & tanpa edit | Tidak ada kolom `status`/`updated_at` di `complaints` |
| Pesan tanpa `complaint_id` | Kolom tidak dibuat; diuji otomatis |
| Penugasan tidak tumpang tindih | `EXCLUDE USING gist (conversation_id WITH =, tstzrange(assigned_at, ended_at) WITH &&)` |
| Hanya satu assignment aktif | Partial UNIQUE `(conversation_id) WHERE ended_at IS NULL` |
| Satu kode aktif per kelas | Partial UNIQUE `(class_id) WHERE revoked_at IS NULL` |
| Kuota kode tidak terlampaui | CHECK `used_count <= max_uses` |
| Kode kedaluwarsa konsisten | CHECK `expires_at > created_at` |
| Satu roster satu pemakaian kode | UNIQUE `activation_code_usages.student_roster_id` |
| Visibilitas tidak ganda | UNIQUE `(resource_id, user_id)` pada empat tabel visibilitas |
| Persetujuan tidak ganda | UNIQUE `(user_id, policy_version)` |
| Periode assignment valid | CHECK `ended_at IS NULL OR ended_at > assigned_at` |
| Riwayat kelas valid | CHECK `ended_at IS NULL OR ended_at > started_at` |
| Enum terbatas | CHECK dari tipe `enum` Laravel (`role`, `feeling`, `category`, `scan_status`, `source_type`, `student_status`) |
| Audit tidak dapat diubah | Trigger `audit_logs_no_update` & `audit_logs_no_delete` (append-only) |

Semua kolom waktu memakai `timestamptz`.

## 3. Indeks utama

- `complaints(student_user_id, created_at)`, `complaints(category, created_at)`, `complaints(is_urgent, created_at)`
- `messages(conversation_id, created_at)`, `messages(assignment_id, created_at)`, `messages(sender_user_id, created_at)`
- `conversation_assignments(conversation_id, assigned_at)`, `(teacher_user_id, assigned_at)`
- `notifications(user_id, read_at, created_at)`
- `student_rosters(class_id, student_status)`, `student_rosters(student_name)`, `student_rosters(nis)` UNIQUE
- `student_class_histories(student_roster_id, started_at)`, `(class_id, started_at)`
- `audit_logs(occurred_at)`, `(actor_user_id, occurred_at)`, `(action, occurred_at)`, `(target_type, target_id)`
- `deletion_ledger_entries(subject_reference, deleted_at)`

## 4. Strategi penghapusan (foreign key)

| Relasi | Perilaku | Alasan |
|---|---|---|
| `student_rosters.class_id` → `classes` | RESTRICT | Kelas berisi siswa tidak boleh hilang diam-diam |
| `student_class_histories.*` | RESTRICT | Riwayat kelas tidak boleh terhapus otomatis |
| `student_rosters.user_id` → `users` | SET NULL | Akun dihapus, roster sekolah tetap ada |
| `activation_codes.class_id`, `.created_by` | RESTRICT / SET NULL | Riwayat kode dipertahankan |
| `activation_code_usages.student_roster_id` | SET NULL | Identitas boleh dilepas, agregat kuota tetap |
| `complaints.student_user_id`, `conversations.student_user_id` | CASCADE | Penghapusan permanen siswa menghapus datanya |
| `conversation_assignments.teacher_user_id` | RESTRICT | Riwayat penugasan tidak boleh hilang; akun BK dinonaktifkan |
| `conversation_assignments.assigned_by` | SET NULL | Referensi pelaku perubahan boleh dilepas |
| `messages.conversation_id`, `messages.assignment_id`, `messages.sender_user_id` | CASCADE | Pesan tidak bermakna tanpa percakapan/assignment |
| `attachments.message_id` | CASCADE | Lampiran mengikuti pesan |
| Tabel visibilitas | CASCADE | Baris visibilitas tidak bermakna tanpa sumbernya |
| `audit_logs.actor_user_id` | SET NULL | Audit tetap tersimpan; hanya referensi aktor dikosongkan |
| `deletion_ledger_entries.performed_by` | SET NULL | Tombstone tetap tersimpan |

Catatan: karena `messages.assignment_id` memakai CASCADE, penghapusan percakapan (yang juga menghapus assignment) tidak gagal oleh sisa pesan. Aplikasi tidak boleh menghapus satu assignment secara terpisah.

## 5. Keputusan interpretasi ERD

Hal-hal berikut tidak diatur eksplisit di ERD dan perlu dikonfirmasi pemilik proyek:

1. **Nama primary key** mengikuti ERD (`user_id`, `complaint_id`, `student_roster_id`, dst.), bukan `id` bawaan Laravel. Model menyesuaikan lewat `$primaryKey`.
2. **Tabel visibilitas** memakai PK surrogat `id` ditambah UNIQUE `(resource_id, user_id)`. ERD hanya menetapkan pasangan unik; kolom PK tambahan tidak mengubah semantik.
3. **`announcements.author_id` dan `activation_codes.created_by` dibuat nullable + SET NULL** (ERD tidak menandai nullable) agar akun Guru BK dapat dihapus tanpa menghapus pengumuman/riwayat kode.
4. **`motivational_messages.source_type`** diisi `counselor` atau `system`; ERD tidak menetapkan nilai.
5. **`notifications`** adalah tabel kustom sesuai ERD, bukan tabel notifikasi bawaan Laravel (`Notifiable`/`DatabaseNotification`).
6. **Nama tabel deletion ledger** menjadi `deletion_ledger_entries` (ERD: `DeletionLedger`), mengikuti konvensi jamak Laravel.
7. **`messages.assignment_id` memakai ON DELETE CASCADE** (lihat bagian 4).
8. **Trigger append-only pada `audit_logs`**, kecuali pengosongan `actor_user_id` oleh foreign key saat akun aktor dihapus.

`ERD.md` belum diubah. Jika keputusan pada bagian ini disetujui, ERD akan diperbarui pada revisi berikutnya.

## 6. Seeder data sintetis

`Database\Seeders\DemoDataSeeder` membuat:

- 1 Pengelola Sistem, 2 Guru BK, 4 siswa (email `@sapa-jiwa.test`).
- 2 kelas (7A, 7B), 15 roster, 15 riwayat kelas.
- 3 kode aktivasi (kedaluwarsa, dicabut, aktif) dan 4 pemakaian kode.
- 4 keluhan (1 urgent), 2 percakapan, 3 assignment (termasuk satu perpindahan Guru BK).
- 6 pesan (termasuk pesan diedit dan pesan urgent), 2 lampiran (`clean`, `quarantined`).
- 2 pengumuman, 2 pesan motivasi, 3 notifikasi, visibilitas contoh.
- Persetujuan privasi, 3 audit log, 1 entri deletion ledger.

Password semua akun demo: `DemoPassword!2026` (hanya untuk lokal; bukan kredensial nyata).

Menjalankan:

```powershell
php artisan migrate:fresh --seed
```

**Peringatan:** `migrate:fresh` menghapus seluruh tabel. Jangan dijalankan pada database berisi data penting.

## 7. Pengujian

`tests/Feature/DatabaseSchemaTest.php` menguji 13 skenario: pemisahan keluhan/pesan, unique percakapan dan roster, penolakan assignment tumpang tindih, penolakan visibilitas ganda, audit append-only, satu kode aktif per kelas, batas kuota, dan efek penghapusan akun siswa terhadap roster.

```powershell
php artisan test --filter=DatabaseSchemaTest
```

## 8. Langkah berikutnya (belum dikerjakan)

- Policy/otorisasi dan query scope per assignment (Tahap 4–5).
- Service registrasi dengan transaksi + row lock untuk kuota kode.
- Prosedur penghapusan permanen + penulisan deletion ledger.
