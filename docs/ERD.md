# ERD dan Kamus Data — SAPA JIWA

Rancangan ini adalah model logis awal. Tipe data, panjang kolom, strategi soft delete dan indeks final ditentukan saat migration Laravel dibuat. Nama tabel menggunakan bentuk jamak konsisten; sesuaikan dengan konvensi project tanpa mengubah semantik.

## 1. Relasi inti

```mermaid
erDiagram
    USERS ||--o| STUDENT_ROSTER : linked_to
    CLASSES ||--o{ STUDENT_ROSTER : contains
    STUDENT_ROSTER ||--o{ STUDENT_CLASS_HISTORY : has
    CLASSES ||--o{ STUDENT_CLASS_HISTORY : records
    CLASSES ||--o{ ACTIVATION_CODES : receives
    USERS ||--o{ ACTIVATION_CODES : creates
    ACTIVATION_CODES ||--o{ ACTIVATION_CODE_USAGES : consumed_by
    STUDENT_ROSTER ||--o| ACTIVATION_CODE_USAGES : registers

    USERS ||--o{ COMPLAINTS : submits
    USERS ||--o| CONVERSATIONS : owns
    CONVERSATIONS ||--o{ CONVERSATION_ASSIGNMENTS : assigned
    USERS ||--o{ CONVERSATION_ASSIGNMENTS : bk
    CONVERSATIONS ||--o{ MESSAGES : contains
    CONVERSATION_ASSIGNMENTS ||--o{ MESSAGES : scopes
    USERS ||--o{ MESSAGES : sends

    COMPLAINTS ||--o{ COMPLAINT_VISIBILITIES : hidden_for
    MESSAGES ||--o{ MESSAGE_VISIBILITIES : hidden_for
    CONVERSATIONS ||--o{ CONVERSATION_VISIBILITIES : hidden_for
    MESSAGES ||--o{ ATTACHMENTS : has
    ATTACHMENTS ||--o{ ATTACHMENT_VISIBILITIES : hidden_for

    USERS ||--o{ ANNOUNCEMENTS : authors
    USERS ||--o{ MOTIVATIONAL_MESSAGES : authors
    USERS ||--o{ NOTIFICATIONS : receives
    USERS ||--o{ PRIVACY_CONSENTS : accepts
    USERS ||--o{ AUDIT_LOGS : acts
```

Deletion ledger dan tabel audit tambahan dapat ditambahkan sesuai implementasi dan kebijakan sekolah.

## 2. Entitas dan kolom penting

### Users
- `user_id` PK
- `name`
- `email` UNIQUE
- `password`
- `role` (student, counselor, system_admin)
- `email_verified_at`
- `must_change_password`
- `last_seen_at`
- `is_active`
- `created_at`, `updated_at`

Password selalu disimpan dalam bentuk hash. Jangan simpan password plaintext.

### Classes
- `class_id` PK
- `class_name`
- `academic_year`
- `is_active`
- timestamps

### StudentRoster
- `student_roster_id` PK
- `nis` UNIQUE
- `student_name`
- `class_id` FK
- `student_status` (active/inactive/graduated sesuai kamus status)
- `user_id` nullable UNIQUE FK ke Users, bila akun telah dibuat
- timestamps

Roster adalah data induk resmi sekolah dan dipisahkan dari akun SAPA JIWA.

### StudentClassHistory
- `history_id` PK
- `student_roster_id` FK
- `class_id` FK
- `started_at`
- `ended_at` nullable
- `source`/catatan perubahan opsional

### ActivationCodes
- `activation_code_id` PK
- `class_id` FK
- `created_by` FK Users
- `code_hash`
- `max_uses`
- `used_count`
- `created_at`
- `expires_at`
- `revoked_at` nullable
- `revocation_reason` nullable

Aturan: satu kode aktif per kelas. Kode berlaku tujuh hari. Simpan hash, bukan plaintext. Constraint/transaction memastikan tidak ada dua kode aktif bersamaan untuk kelas yang sama.

### ActivationCodeUsages
- `usage_id` PK
- `activation_code_id` FK
- `student_roster_id` FK (unik selama identitas masih dipertahankan)
- `registered_at`

Saat penghapusan akun permanen, hapus atau anonimisasi tautan identitas sesuai kebijakan; pertahankan agregat penggunaan kuota tanpa menyimpan identitas yang tidak lagi diperlukan.

### Complaints
- `complaint_id` PK
- `student_user_id` FK Users
- `feeling`
- `category`
- `content`
- `is_urgent` boolean
- `created_at`

Tidak ada kolom status. Tidak ada edit/delete isi keluhan setelah submit. `is_urgent` adalah flag prioritas terpisah dari kategori.

### Conversations
- `conversation_id` PK
- `student_user_id` FK Users UNIQUE
- `created_at`
- `updated_at`

Satu conversation permanen per siswa, dibuat setelah keluhan pertama. Tidak ada status closed.

### ConversationAssignments
- `assignment_id` PK
- `conversation_id` FK
- `teacher_user_id` FK Users
- `assigned_at`
- `ended_at` nullable
- `assigned_by` nullable FK Users atau sumber perubahan
- Constraint/validasi: tidak boleh ada assignment aktif tumpang tindih pada conversation yang sama.

### Messages
- `message_id` PK
- `conversation_id` FK
- `assignment_id` FK ConversationAssignments
- `sender_user_id` FK Users
- `content`
- `is_urgent` boolean (hanya siswa boleh mengatur true)
- `created_at`
- `edited_at` nullable
- `read_at` nullable

Tidak memiliki `complaint_id`. Pesan harus mengacu pada assignment yang berlaku ketika pesan dibuat. Akses pesan ditentukan oleh assignment, bukan hanya conversation.

### Attachments
- `attachment_id` PK
- `message_id` FK
- `storage_key` (path privat/internal)
- `original_name` (nama yang aman untuk ditampilkan)
- `mime_type_detected`
- `size_bytes`
- `scan_status` (quarantined/clean/rejected/error)
- `created_at`

Jangan menyimpan file di public web root. Validasi konten dan scan malware.

### ComplaintVisibility
- `complaint_id` FK
- `user_id` FK
- `hidden_at`
- Unique `(complaint_id,user_id)`

### MessageVisibility
- `message_id` FK
- `user_id` FK
- `hidden_at`
- Unique `(message_id,user_id)`

### ConversationVisibility
- `conversation_id` FK
- `user_id` FK
- `hidden_at`
- Unique `(conversation_id,user_id)`

### AttachmentVisibility
- `attachment_id` FK
- `user_id` FK
- `hidden_at`
- Unique `(attachment_id,user_id)`

Tabel visibilitas hanya mengatur tampilan per akun. Tidak menghapus sumber data atau akses pengguna lain yang berhak.

### Announcements
- `announcement_id` PK
- `author_id` FK Users
- `title`
- `content`
- `published_at` nullable
- timestamps

### MotivationalMessages
- `motivation_id` PK
- `author_id` nullable FK Users
- `content`
- `source_type`
- `created_at`

### Notifications
- `notification_id` PK
- `user_id` FK Users
- `title`
- `message` (teks generik, tidak memuat konten keluhan/chat)
- `read_at` nullable
- `created_at`

### PrivacyConsents
- `consent_id` PK
- `user_id` FK Users
- `policy_version`
- `accepted_at`

Simpan satu record untuk setiap persetujuan versi kebijakan.

### AuditLogs
- `audit_log_id` PK
- `actor_user_id` nullable FK Users
- `occurred_at`
- `action`
- `target_type`
- `target_id` nullable
- `result`
- `metadata` JSONB terbatas pada metadata non-sensitif

Jangan mencatat password atau isi keluhan/chat. Retensi satu tahun. Perubahan/penghapusan audit harus terlindungi dan dapat ditelusuri.

### DeletionLedger (rekomendasi teknis)
- `deletion_id` PK
- `subject_reference` (pseudonymous/minimal)
- `deleted_at`
- `deletion_scope`
- `performed_by`
- `result`

Ledger harus cukup untuk mencegah data yang dihapus muncul kembali setelah restore backup, tetapi tidak menyimpan data pribadi lebih banyak daripada yang diperlukan. Desain final harus ditinjau sekolah.

## 3. Indeks dan constraint penting

- UNIQUE `Users.email`.
- UNIQUE `StudentRoster.nis`.
- UNIQUE nullable `StudentRoster.user_id`.
- UNIQUE `Conversations.student_user_id`.
- UNIQUE `(complaint_id,user_id)` pada ComplaintVisibility.
- UNIQUE `(message_id,user_id)` pada MessageVisibility.
- UNIQUE `(conversation_id,user_id)` pada ConversationVisibility.
- UNIQUE `(attachment_id,user_id)` pada AttachmentVisibility.
- Index `Complaints(student_user_id, created_at)`.
- Index `Messages(conversation_id, created_at)`.
- Index `Messages(assignment_id, created_at)`.
- Index `Notifications(user_id, read_at, created_at)`.
- Index pencarian roster pada NIS, nama dan kelas.
- Constraint/partial unique index untuk satu kode aktivasi aktif per kelas.
- Constraint atau transaksi untuk mencegah assignment aktif tumpang tindih.
- Foreign key dengan strategi delete yang disengaja; jangan mengandalkan cascade yang dapat menghapus riwayat tanpa prosedur.

## 4. Catatan implementasi

- Operasi pembuatan kode dan registrasi harus menggunakan transaction dan row-level lock agar kuota tidak oversubscribed.
- Penggantian assignment dan pembuatan pesan harus atomik.
- Penghapusan siswa harus menghapus relasi dan file sesuai prosedur, menulis deletion ledger, dan mempertahankan roster sekolah.
- Restore harus mengaplikasikan deletion ledger sebelum aplikasi dibuka.
- ERD ini adalah rancangan logis; migration aktual harus diperbarui bila ada keputusan desain baru yang disetujui.
