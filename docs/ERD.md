# ERD dan Kamus Data SAPA JIWA V2

Dokumen ini menggambarkan model data yang dipakai V2. Skema lama tetap dipertahankan untuk kompatibilitas, tetapi route V2 hanya memakai subset yang dijelaskan di sini. Keputusan lingkup ada di [`V2-SCOPE.md`](V2-SCOPE.md); struktur aktual ada di `database/migrations/`.

## 1. Relasi inti V2

```mermaid
erDiagram
    USERS ||--o{ COMPLAINTS : owns
    USERS ||--o| CONVERSATIONS : owns_room
    CONVERSATIONS ||--o{ MESSAGES : contains
    USERS ||--o{ MESSAGES : sends
    MESSAGES ||--o{ ATTACHMENTS : has
    USERS ||--o{ ANNOUNCEMENTS : reads
    USERS ||--o{ MOTIVATIONAL_MESSAGES : reads
    USERS ||--o{ NOTIFICATIONS : receives
    USERS ||--o{ PRIVACY_CONSENTS : accepts
    USERS ||--o{ AUDIT_LOGS : acts
    USERS ||--o{ SYSTEM_ALERTS : reports
    SYSTEM_ALERTS ||--o{ SYSTEM_ALERT_HISTORIES : tracks
    COMPLAINTS ||--o{ COMPLAINT_VISIBILITIES : hidden_for
    MESSAGES ||--o{ MESSAGE_VISIBILITIES : hidden_for
    CONVERSATIONS ||--o{ CONVERSATION_VISIBILITIES : hidden_for
    ATTACHMENTS ||--o{ ATTACHMENT_VISIBILITIES : hidden_for
```

Relasi lama yang masih ada di database, tetapi tidak dipakai route V2:

- `CLASSES` → `STUDENT_ROSTERS` → `STUDENT_CLASS_HISTORIES`
- `ACTIVATION_CODES` → `ACTIVATION_CODE_USAGES`
- `CONVERSATIONS` → `CONVERSATION_ASSIGNMENTS` → `MESSAGES` (assignment nullable)

## 2. Users

- `user_id` PK
- `name`
- `email` — disimpan lowercase
- `password` — hash Laravel
- `role` — hanya `student` atau `teacher`
- `email_verified_at` nullable
- `must_change_password` — warisan V1; registrasi V2 mengisi `false`
- `last_seen_at` nullable
- `onboarding_completed_at` nullable — menandai panduan interaktif pertama kali sudah selesai atau dilewati agar tidak muncul otomatis pada login berikutnya
- `is_active`
- `phone_number` nullable
- `created_at`, `updated_at`

Aturan V2:

- Kedua role memiliki hak akses identik; role hanya identitas.
- `users_role_check` menolak role selain `student`/`teacher`.
- `users_email_lower_unique` menjamin email unik tanpa memandang kapitalisasi.
- `users.email` tetap memiliki UNIQUE dari skema V1.
- Role, status aktif, dan status verifikasi tidak dapat diubah dari formulir profil.
- Konstanta `ROLE_COUNSELOR` dan `ROLE_SYSTEM_ADMIN` dipertahankan untuk kompatibilitas kode, tetapi helper `isCounselor()`/`isSystemAdmin()` selalu `false`.

## 3. Complaints

- `complaint_id` PK
- `student_user_id` FK `users` — dapat berisi `student` maupun `teacher`
- `feeling` — 7 nilai: senang, sedih, marah, cemas, kecewa, bingung, lelah
- `category` — 5 nilai: akademik, pertemanan, keluarga, lingkungan, pribadi
- `content`
- `is_urgent` boolean
- `created_at`

Aturan:

- Tidak ada kolom status, `updated_at`, atau tindak lanjut.
- Tidak dapat diedit/dihapus setelah dikirim.
- Hanya pemilik yang dapat melihat/menyembunyikan.
- Isi tidak pernah ditulis ke audit atau log.
- Keluhan pertama membuat satu ruang percakapan.

## 4. Conversations

- `conversation_id` PK
- `student_user_id` FK `users`, UNIQUE
- `created_at`, `updated_at`

Aturan:

- Satu akun memiliki satu ruang percakapan permanen.
- Nama kolom `student_user_id` dipertahankan dari V1, tetapi dapat berisi akun `student` atau `teacher`.
- Tidak ada status atau penutupan percakapan.
- Hanya pemilik yang dapat mengakses.
- Tidak ada UI pemilihan/pergantian Guru BK.

## 5. ConversationAssignments (warisan)

- `assignment_id` PK
- `conversation_id` FK
- `teacher_user_id` FK `users`
- `assigned_at`
- `ended_at` nullable
- `assigned_by` nullable FK `users`

Status V2:

- Tabel dan constraint tetap ada.
- Tidak ada route V2 untuk membuat assignment.
- V2 tidak memakai assignment untuk menentukan akses.
- Bila data lama masih memiliki assignment aktif, pesan baru dapat mencatat `assignment_id` tersebut agar relasi historis tidak hilang.

Constraint lama tetap berlaku:

- Periode assignment tidak boleh tumpang tindih.
- Hanya satu assignment aktif per percakapan.
- `ended_at` harus setelah `assigned_at`.

## 6. Messages

- `message_id` PK
- `conversation_id` FK
- `assignment_id` FK nullable
- `sender_user_id` FK `users`
- `content`
- `is_urgent` boolean
- `created_at`
- `edited_at` nullable
- `read_at` nullable

Aturan V2:

- Tidak memiliki `complaint_id`; keluhan dan pesan tetap entitas terpisah.
- Pemilik ruang dapat mengirim pesan tanpa assignment.
- Hanya pemilik ruang yang dapat mengirim/membaca pesan pada percakapannya.
- Hanya pengirim yang dapat mengedit pesannya; edit mengisi `edited_at`.
- Penyembunyian per akun memakai `message_visibilities`, bukan penghapusan global.
- Tidak ada balasan konselor atau pesan lintas pengguna.
- `is_urgent` hanya penanda prioritas, bukan kategori.

## 7. Attachments

- `attachment_id` PK
- `message_id` FK
- `storage_key` — path privat
- `original_name`
- `mime_type_detected`
- `size_bytes`
- `scan_status` — `quarantined`, `clean`, `rejected`, `error`
- `scan_engine`, `scanned_at`, metadata pemindaian lain
- `created_at`

Aturan:

- Disimpan di disk privat, bukan public web root.
- Hanya lampiran `clean` yang dapat diunduh.
- Hanya pemilik pesan induk yang dapat mengunduh/menyembunyikan.
- Pemindaian malware memakai kebijakan fail-closed; detail di [`chat.md`](chat.md).

## 8. Tabel visibilitas

`complaint_visibilities`, `message_visibilities`, `conversation_visibilities`, `attachment_visibilities`:

- FK ke sumber daya dan `users`.
- UNIQUE `(resource_id, user_id)`.
- Hanya mengatur tampilan per akun; tidak menghapus data atau membuka akses pengguna lain.
- V2 hanya memakai visibilitas keluhan dan pesan pada UI yang dapat diakses.

## 9. Announcements

- `announcement_id` PK
- `author_id` nullable FK `users`
- `title`
- `content`
- `published_at` nullable
- `created_at`, `updated_at`

Aturan V2:

- Hanya pengumuman terbit (`published_at <= now`) yang dapat dibaca.
- Draf menghasilkan 403.
- Tidak ada route create/update/delete.
- Semua pengguna terautentikasi memiliki akses baca yang sama.

## 10. MotivationalMessages

- `motivation_id` PK
- `author_id` nullable FK `users`
- `content`
- `source_type` — `system` atau `counselor` (nilai lama)
- `created_at`

Aturan V2:

- Ditampilkan pada halaman publik `/pesan-untuk-jiwa`.
- Tidak menampilkan nama/email penulis.
- Tidak ada route V2 untuk menambah/menghapus.
- Tidak ada klaim bahwa pesan ditulis Guru BK.

## 11. Notifications

- `notification_id` PK
- `user_id` FK `users`
- `title`
- `message` — teks generik
- `read_at` nullable
- `created_at`

Aturan V2:

- Hanya pemilik yang dapat melihat/menandai.
- Isi tidak memuat data keluhan/pesan.
- `NotificationService` tidak membuat notifikasi lintas pengguna untuk keluhan, pesan, atau kendala sistem.
- Notifikasi yang ada berasal dari data milik pengguna sendiri (mis. seeder).

## 12. PrivacyConsents

- `consent_id` PK
- `user_id` FK `users`
- `policy_version`
- `accepted_at`

UNIQUE `(user_id, policy_version)`. Versi aktif berasal dari `config('sapa.privacy_policy_version')`.

## 13. AuditLogs

- `audit_log_id` PK
- `actor_user_id` nullable FK `users`
- `occurred_at`
- `action`
- `target_type`
- `target_id` nullable
- `result`
- `ip_address` nullable
- `user_agent` nullable
- `metadata` JSONB non-sensitif

Aturan:

- Append-only melalui trigger PostgreSQL.
- Tidak memuat password, token, isi keluhan, atau isi pesan.
- `actor_user_id` boleh menjadi null saat akun dihapus; baris audit tetap ada.

## 14. SystemAlerts dan SystemAlertHistories

`system_alerts` menyimpan laporan kendala manual dan insiden otomatis:

- `alert_id` PK
- `reference_code` UNIQUE
- `source` (`automatic`/`manual`)
- `category`
- `title`
- `description` — disanitasi
- `severity`
- `status`
- `fingerprint` nullable
- `occurrence_count`, `first_occurred_at`, `last_occurred_at`
- `reporter_user_id` nullable FK
- `affected_role` — dapat berisi `student`, `teacher`, atau `system`
- `feature_name`, `http_method`, `route_name`, `exception_class`, `log_reference`
- `handled_by_user_id` nullable FK
- `resolution_notes`, `read_at`, `resolved_at`
- timestamps

`system_alert_histories` mencatat timeline tindakan dan perubahan status.

Pada V2 tidak ada UI admin untuk menindaklanjuti; laporan tetap tersimpan untuk pemeriksaan teknis di luar aplikasi.

## 15. BackupRuns dan SystemSettings

- `backup_runs` mencatat operasi backup/restore, checksum, enkripsi, dan status off-site.
- `system_settings` menyimpan pengaturan operasional non-rahasia.
- Tidak ada route V2 untuk memicu backup/restore dari web.
- Tidak pernah menyimpan secret atau `.env`.

## 16. Tabel warisan V1

| Tabel | Status V2 |
|---|---|
| `classes` | Tidak dipakai route V2 |
| `student_rosters` | Dapat ditampilkan sebagai info akun bila tertaut; tidak dikelola dari UI |
| `student_class_histories` | Tidak dipakai route V2 |
| `activation_codes` | Tidak dipakai route V2 |
| `activation_code_usages` | Tidak dipakai route V2 |
| `conversation_assignments` | Tidak dibuat dari UI V2; data lama dipertahankan |
| `deletion_ledger_entries` | Tidak dibuat dari UI V2; dipertahankan untuk prosedur operasional |

## 17. Constraint dan indeks penting

- CHECK `users_role_check (role IN ('student','teacher'))`.
- UNIQUE INDEX `users_email_lower_unique` pada `lower(email)`.
- UNIQUE `users.email`, `student_rosters.nis`, `student_rosters.user_id` (nullable), `conversations.student_user_id`.
- UNIQUE `(resource_id, user_id)` pada empat tabel visibilitas.
- UNIQUE `(user_id, policy_version)` pada `privacy_consents`.
- Exclusion constraint dan partial unique untuk assignment lama.
- Trigger append-only pada `audit_logs`.
- Index `complaints(student_user_id, created_at)` dan `messages(conversation_id, created_at)`.

## 18. Foreign key dan penghapusan

| Relasi | Perilaku |
|---|---|
| `student_rosters.user_id` → `users` | SET NULL |
| `complaints.student_user_id` → `users` | CASCADE |
| `conversations.student_user_id` → `users` | CASCADE |
| `conversation_assignments.teacher_user_id` → `users` | RESTRICT |
| `messages.conversation_id` → `conversations` | CASCADE |
| `messages.assignment_id` → `conversation_assignments` | CASCADE, nullable |
| `messages.sender_user_id` → `users` | CASCADE |
| `attachments.message_id` → `messages` | CASCADE |
| `audit_logs.actor_user_id` → `users` | SET NULL |
| `system_alerts.reporter_user_id` → `users` | SET NULL |

Menghapus akun menghapus data pribadi miliknya, tetapi roster sekolah tetap ada. Tidak ada route penghapusan akun di V2.

## 19. Migration V2

`2026_12_06_000001_v2_roles_email_and_chat_simulation.php`:

1. Menolak migrasi bila ada email duplikat case-insensitive.
2. Menurunkan seluruh email ke huruf kecil.
3. Membuat `users_email_lower_unique`.
4. Mengganti `users_role_check` menjadi `student`/`teacher`.
5. Mengubah role lama menjadi `teacher` dan default menjadi `student`.
6. Membuat `messages.assignment_id` nullable.
7. Tidak menghapus tabel/kolom lama.

Down migration mengembalikan constraint role lama dan menghapus indeks lowercase, serta hanya memasang kembali `NOT NULL` pada `assignment_id` bila tidak ada pesan tanpa assignment.

## 20. Pengujian dan batasan

- `tests/Feature/DatabaseSchemaTest.php` menguji constraint V2 dan perilaku penghapusan.
- Hasil penuh terakhir: **191 tes lulus, 1.960 assertion** (`php artisan test`, 6 Desember 2026).
- Dokumen ini menjelaskan model V2; tabel warisan tetap ada dan tidak menjadi bagian alur pengguna V2.
- Belum ada migration/deployment produksi.
