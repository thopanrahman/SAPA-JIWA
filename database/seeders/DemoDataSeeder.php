<?php

namespace Database\Seeders;

use App\Models\ActivationCode;
use App\Models\ActivationCodeUsage;
use App\Models\Announcement;
use App\Models\Attachment;
use App\Models\AttachmentVisibility;
use App\Models\AuditLog;
use App\Models\Complaint;
use App\Models\Conversation;
use App\Models\ConversationAssignment;
use App\Models\ConversationVisibility;
use App\Models\DeletionLedgerEntry;
use App\Models\Message;
use App\Models\MessageVisibility;
use App\Models\MotivationalMessage;
use App\Models\Notification;
use App\Models\PrivacyConsent;
use App\Models\SchoolClass;
use App\Models\StudentClassHistory;
use App\Models\StudentRoster;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Data sintetis untuk pengembangan dan pengujian.
 *
 * Tidak ada data siswa sungguhan di sini: nama, NIS, dan email sengaja dibuat
 * buatan (`@sapa-jiwa.test`) dan password hanya untuk lingkungan lokal.
 */
class DemoDataSeeder extends Seeder
{
    private const DEMO_PASSWORD = 'DemoPassword!2026';

    public function run(): void
    {
        if (User::where('email', 'admin@sapa-jiwa.test')->exists()) {
            $this->command?->warn('Data demo sudah ada, seeder dilewati.');

            return;
        }

        DB::transaction(function (): void {
            $now = Carbon::now();

            $adminPassword = config('sapa.demo_admin_password') ?: env('SAPA_DEMO_ADMIN_PASSWORD');
            if (empty($adminPassword) && app()->isProduction()) {
                $adminPassword = Str::random(32);
            }

        $admin = $this->createUser(
                'Pengelola Sistem (Contoh)',
                'admin@sapa-jiwa.test',
                User::ROLE_SYSTEM_ADMIN,
                $adminPassword ?: self::DEMO_PASSWORD
            );
        $counselorOne = $this->createUser('Guru BK Contoh Satu', 'bk.satu@sapa-jiwa.test', User::ROLE_COUNSELOR);
        $counselorTwo = $this->createUser('Guru BK Contoh Dua', 'bk.dua@sapa-jiwa.test', User::ROLE_COUNSELOR);

        $classSevenA = $this->createClass('7A', '2026/2027');
        $classSevenB = $this->createClass('7B', '2026/2027');

        $students = $this->createRosters($classSevenA, 10, $now);
        $this->createRosters($classSevenB, 5, $now);

        // Empat siswa 7A sudah memiliki akun dan memakai kode aktivasi 7A.
        $activated = $this->activateStudents(array_slice($students, 0, 4), $now);

        $codes = $this->createActivationCodes($classSevenA, $classSevenB, $counselorOne, $activated, $now);

        $complaints = $this->createComplaints($activated, $now);
        $conversations = $this->createConversations($activated);
        $assignments = $this->createAssignments($conversations, $counselorOne, $counselorTwo, $now);

        $this->createMessages($conversations, $assignments, $activated, $counselorOne, $now);
        $this->createAttachments($conversations);
        $this->createVisibilities($conversations, $activated);

        $this->createAnnouncements($counselorOne, $now);
        $this->createMotivationalMessages($counselorOne, $now);
        $this->createNotifications($activated, $counselorOne, $now);
        $this->createPrivacyConsents(array_merge([$admin, $counselorOne, $counselorTwo], $activated), $now);
        $this->createAuditLogs($admin, $counselorOne, $codes, $now);
        $this->createDeletionLedger($admin, $now);

        $this->command?->info(sprintf(
            'Data demo dibuat: %d keluhan, %d percakapan, %d assignment.',
            $complaints,
            count($conversations),
            count($assignments),
        ));
        });
    }

    private function createUser(string $name, string $email, string $role, ?string $password = null): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password ?? self::DEMO_PASSWORD),
            'role' => $role,
            'email_verified_at' => now(),
            'must_change_password' => false,
            'is_active' => true,
        ]);
    }

    private function createClass(string $name, string $academicYear): SchoolClass
    {
        return SchoolClass::create([
            'class_name' => $name,
            'academic_year' => $academicYear,
            'is_active' => true,
        ]);
    }

    /**
     * @return array<int, StudentRoster>
     */
    private function createRosters(SchoolClass $class, int $count, Carbon $now): array
    {
        $rosters = [];

        for ($i = 1; $i <= $count; $i++) {
            $roster = StudentRoster::create([
                'nis' => sprintf('DEMO-%s-%03d', $class->class_name, $i),
                'student_name' => sprintf('Siswa Demo %s-%02d', $class->class_name, $i),
                'class_id' => $class->class_id,
                'student_status' => 'active',
            ]);

            StudentClassHistory::create([
                'student_roster_id' => $roster->student_roster_id,
                'class_id' => $class->class_id,
                'started_at' => $now->copy()->subMonths(3),
                'source' => 'impor-roster-demo',
            ]);

            $rosters[] = $roster;
        }

        return $rosters;
    }

    /**
     * Membuat akun SAPA JIWA untuk sebagian roster dan menautkannya.
     *
     * @param  array<int, StudentRoster>  $rosters
     * @return array<int, User>
     */
    private function activateStudents(array $rosters, Carbon $now): array
    {
        $students = [];

        foreach ($rosters as $index => $roster) {
            $user = User::create([
                'name' => $roster->student_name,
                'email' => sprintf('siswa%02d@sapa-jiwa.test', $index + 1),
                'password' => Hash::make(self::DEMO_PASSWORD),
                'role' => User::ROLE_STUDENT,
                'email_verified_at' => $now->copy()->subDays(10),
                'is_active' => true,
            ]);

            $roster->forceFill(['user_id' => $user->user_id])->save();

            $students[] = $user;
        }

        return $students;
    }

    /**
     * @param  array<int, User>  $students
     * @return array<string, ActivationCode>
     */
    private function createActivationCodes(
        SchoolClass $classA,
        SchoolClass $classB,
        User $counselor,
        array $students,
        Carbon $now,
    ): array {
        // 7A: kode lama yang sudah kedaluwarsa, sudah dipakai semua siswa.
        $codeA = new ActivationCode([
            'class_id' => $classA->class_id,
            'created_by' => $counselor->user_id,
            'code_hash' => Hash::make('DEMO-KODE-7A'),
            'max_uses' => 10,
            'used_count' => count($students),
            'revoked_at' => null,
            'revocation_reason' => null,
        ]);
        $codeA->created_at = $now->copy()->subDays(30);
        $codeA->expires_at = $now->copy()->subDays(23);
        $codeA->save();

        foreach ($students as $student) {
            $roster = StudentRoster::where('user_id', $student->user_id)->firstOrFail();

            $usage = new ActivationCodeUsage([
                'activation_code_id' => $codeA->activation_code_id,
                'student_roster_id' => $roster->student_roster_id,
            ]);
            $usage->registered_at = $now->copy()->subDays(25);
            $usage->save();
        }

        // 7B: kode lama dicabut, kode baru aktif (satu kode aktif per kelas).
        $oldCodeB = new ActivationCode([
            'class_id' => $classB->class_id,
            'created_by' => $counselor->user_id,
            'code_hash' => Hash::make('DEMO-KODE-7B-LAMA'),
            'max_uses' => 6,
            'used_count' => 1,
            'revoked_at' => $now->copy()->subDays(2),
            'revocation_reason' => 'Diganti kode baru sesuai aturan satu kode aktif per kelas.',
        ]);
        $oldCodeB->created_at = $now->copy()->subDays(9);
        $oldCodeB->expires_at = $now->copy()->subDays(2);
        $oldCodeB->save();

        $activeCodeB = new ActivationCode([
            'class_id' => $classB->class_id,
            'created_by' => $counselor->user_id,
            'code_hash' => Hash::make('DEMO-KODE-7B-AKTIF'),
            'max_uses' => 5,
            'used_count' => 0,
            'revoked_at' => null,
            'revocation_reason' => null,
        ]);
        $activeCodeB->created_at = $now->copy()->subDays(2);
        $activeCodeB->expires_at = $now->copy()->addDays(5);
        $activeCodeB->save();

        return ['expired_7a' => $codeA, 'revoked_7b' => $oldCodeB, 'active_7b' => $activeCodeB];
    }

    /**
     * @param  array<int, User>  $students
     * @return int
     */
    private function createComplaints(array $students, Carbon $now): int
    {
        $rows = [
            ['student' => 0, 'feeling' => 'cemas', 'category' => 'akademik', 'urgent' => false, 'days' => 12],
            ['student' => 0, 'feeling' => 'sedih', 'category' => 'pertemanan', 'urgent' => true, 'days' => 6],
            ['student' => 1, 'feeling' => 'bingung', 'category' => 'keluarga', 'urgent' => false, 'days' => 9],
            ['student' => 2, 'feeling' => 'lelah', 'category' => 'lingkungan', 'urgent' => false, 'days' => 4],
        ];

        foreach ($rows as $row) {
            $complaint = new Complaint([
                'student_user_id' => $students[$row['student']]->user_id,
                'feeling' => $row['feeling'],
                'category' => $row['category'],
                'content' => sprintf('Isi keluhan demo untuk kategori %s. Teks ini sintetis.', $row['category']),
                'is_urgent' => $row['urgent'],
            ]);
            $complaint->created_at = $now->copy()->subDays($row['days']);
            $complaint->save();
        }

        return count($rows);
    }

    /**
     * Dibuat hanya untuk siswa yang sudah pernah mengirim keluhan.
     *
     * @param  array<int, User>  $students
     * @return array<int, Conversation>
     */
    private function createConversations(array $students): array
    {
        return [
            Conversation::create(['student_user_id' => $students[0]->user_id]),
            Conversation::create(['student_user_id' => $students[1]->user_id]),
        ];
    }

    /**
     * @param  array<int, Conversation>  $conversations
     * @return array<int, ConversationAssignment>
     */
    private function createAssignments(array $conversations, User $one, User $two, Carbon $now): array
    {
        // Percakapan A: satu assignment aktif.
        $assignmentA = new ConversationAssignment([
            'conversation_id' => $conversations[0]->conversation_id,
            'teacher_user_id' => $one->user_id,
            'assigned_by' => $one->user_id,
        ]);
        $assignmentA->assigned_at = $now->copy()->subDays(10);
        $assignmentA->save();

        // Percakapan B: pernah ditangani Guru BK Dua, lalu dipindahkan ke Guru BK Satu.
        $assignmentB1 = new ConversationAssignment([
            'conversation_id' => $conversations[1]->conversation_id,
            'teacher_user_id' => $two->user_id,
            'assigned_by' => $conversations[1]->student_user_id,
        ]);
        $assignmentB1->assigned_at = $now->copy()->subDays(20);
        $assignmentB1->ended_at = $now->copy()->subDays(5);
        $assignmentB1->save();

        $assignmentB2 = new ConversationAssignment([
            'conversation_id' => $conversations[1]->conversation_id,
            'teacher_user_id' => $one->user_id,
            'assigned_by' => $conversations[1]->student_user_id,
        ]);
        $assignmentB2->assigned_at = $now->copy()->subDays(5);
        $assignmentB2->save();

        return [$assignmentA, $assignmentB1, $assignmentB2];
    }

    /**
     * @param  array<int, Conversation>  $conversations
     * @param  array<int, ConversationAssignment>  $assignments
     * @param  array<int, User>  $students
     */
    private function createMessages(array $conversations, array $assignments, array $students, User $counselor, Carbon $now): void
    {
        [$assignmentA, $assignmentB1, $assignmentB2] = $assignments;

        $rows = [
            // Percakapan A (assignment A aktif).
            ['conversation' => 0, 'assignment' => $assignmentA, 'sender' => $students[0], 'days' => 9, 'content' => 'Selamat pagi Bu, saya ingin bercerita tentang nilai ulangan.', 'urgent' => false, 'read' => true, 'edited' => false],
            ['conversation' => 0, 'assignment' => $assignmentA, 'sender' => $counselor, 'days' => 8, 'content' => 'Pagi, silakan ceritakan perlahan. Ibu siap mendengarkan.', 'urgent' => false, 'read' => true, 'edited' => false],
            ['conversation' => 0, 'assignment' => $assignmentA, 'sender' => $students[0], 'days' => 6, 'content' => 'Terima kasih Bu. Saya sudah merasa lebih tenang.', 'urgent' => false, 'read' => false, 'edited' => true],
            // Percakapan B: pesan lama pada assignment Guru BK Dua.
            ['conversation' => 1, 'assignment' => $assignmentB1, 'sender' => $students[1], 'days' => 18, 'content' => 'Bu, saya ingin bertanya tentang kegiatan belajar di rumah.', 'urgent' => false, 'read' => true, 'edited' => false],
            ['conversation' => 1, 'assignment' => $assignmentB1, 'sender' => $counselor, 'days' => 17, 'content' => 'Baik, kita bahas bersama pada percakapan berikutnya ya.', 'urgent' => false, 'read' => true, 'edited' => false],
            // Pesan setelah pindah Guru BK.
            ['conversation' => 1, 'assignment' => $assignmentB2, 'sender' => $students[1], 'days' => 3, 'content' => 'Bu, saya ingin melanjutkan cerita yang kemarin.', 'urgent' => true, 'read' => false, 'edited' => false],
        ];

        foreach ($rows as $row) {
            $message = new Message([
                'conversation_id' => $conversations[$row['conversation']]->conversation_id,
                'assignment_id' => $row['assignment']->assignment_id,
                'sender_user_id' => $row['sender']->user_id,
                'content' => $row['content'],
                'is_urgent' => $row['urgent'],
                'read_at' => $row['read'] ? $now->copy()->subDays(max(0, $row['days'] - 1)) : null,
                'edited_at' => $row['edited'] ? $now->copy()->subDays($row['days'] - 1) : null,
            ]);
            $message->created_at = $now->copy()->subDays($row['days']);
            $message->save();
        }
    }

    /**
     * @param  array<int, Conversation>  $conversations
     */
    private function createAttachments(array $conversations): void
    {
        $messages = Message::whereIn('conversation_id', [
            $conversations[0]->conversation_id,
            $conversations[1]->conversation_id,
        ])->orderBy('message_id')->get();

        if ($messages->count() < 2) {
            return;
        }

        // Lampiran demo memakai berkas nyata di disk privat agar tautan unduh
        // pada data contoh tidak menunjuk berkas yang tidak ada.
        Storage::disk('local')->put(
            'attachments/demo/jadwal-belajar-demo.pdf',
            "%PDF-1.4\n% contoh lampiran demo SAPA JIWA\n",
        );
        Storage::disk('local')->put(
            'attachments/demo/berkas-demo.bin',
            'contoh berkas terkarantina',
        );

        Attachment::create([
            'message_id' => $messages[1]->message_id,
            'storage_key' => 'attachments/demo/jadwal-belajar-demo.pdf',
            'original_name' => 'jadwal-belajar-demo.pdf',
            'mime_type_detected' => 'application/pdf',
            'size_bytes' => 128_000,
            'scan_status' => 'clean',
        ]);

        Attachment::create([
            'message_id' => $messages[3]->message_id,
            'storage_key' => 'attachments/demo/berkas-demo.bin',
            'original_name' => 'berkas-demo.bin',
            'mime_type_detected' => 'application/octet-stream',
            'size_bytes' => 2_048,
            'scan_status' => 'quarantined',
        ]);
    }

    /**
     * @param  array<int, Conversation>  $conversations
     * @param  array<int, User>  $students
     */
    private function createVisibilities(array $conversations, array $students): void
    {
        $firstMessage = Message::where('conversation_id', $conversations[0]->conversation_id)
            ->orderBy('message_id')
            ->first();

        if ($firstMessage !== null) {
            MessageVisibility::create([
                'message_id' => $firstMessage->message_id,
                'user_id' => $students[0]->user_id,
            ]);
        }

        // Percakapan B disembunyikan dari tampilan siswa.
        ConversationVisibility::create([
            'conversation_id' => $conversations[1]->conversation_id,
            'user_id' => $students[1]->user_id,
        ]);
    }

    private function createAnnouncements(User $counselor, Carbon $now): void
    {
        Announcement::create([
            'author_id' => $counselor->user_id,
            'title' => 'Jadwal Konseling Tatap Muka (Demo)',
            'content' => 'Pengumuman sintetis: konseling tatap muka tersedia setiap hari Selasa.',
            'published_at' => $now->copy()->subDays(3),
        ]);

        Announcement::create([
            'author_id' => $counselor->user_id,
            'title' => 'Draf Pengumuman Demo',
            'content' => 'Pengumuman ini masih draf dan belum ditampilkan.',
            'published_at' => null,
        ]);
    }

    private function createMotivationalMessages(User $counselor, Carbon $now): void
    {
        MotivationalMessage::create([
            'author_id' => $counselor->user_id,
            'content' => 'Tidak apa-apa untuk beristirahat sejenak. Kamu sudah berusaha.',
            'source_type' => MotivationalMessage::SOURCE_COUNSELOR,
        ]);

        $message = new MotivationalMessage([
            'author_id' => null,
            'content' => 'Perasaanmu valid. Ceritakan pada orang dewasa yang kamu percaya.',
            'source_type' => MotivationalMessage::SOURCE_SYSTEM,
        ]);
        $message->created_at = $now->copy()->subDays(1);
        $message->save();
    }

    /**
     * @param  array<int, User>  $students
     */
    private function createNotifications(array $students, User $counselor, Carbon $now): void
    {
        $rows = [
            ['user' => $counselor, 'title' => 'Ada keluhan baru', 'message' => 'Ada keluhan baru dari siswa yang membutuhkan perhatian khusus.', 'read' => false, 'minutes' => 60],
            ['user' => $counselor, 'title' => 'Ada pesan baru', 'message' => 'Ada pesan baru dari siswa.', 'read' => true, 'minutes' => 90],
            ['user' => $students[0], 'title' => 'Guru BK mengirimkan balasan', 'message' => 'Ada balasan baru pada percakapanmu.', 'read' => true, 'minutes' => 120],
        ];

        foreach ($rows as $row) {
            $notification = new Notification([
                'user_id' => $row['user']->user_id,
                'title' => $row['title'],
                'message' => $row['message'],
                'read_at' => $row['read'] ? $now->copy()->subMinutes($row['minutes'] - 15) : null,
            ]);
            $notification->created_at = $now->copy()->subMinutes($row['minutes']);
            $notification->save();
        }
    }

    /**
     * @param  array<int, User>  $users
     */
    private function createPrivacyConsents(array $users, Carbon $now): void
    {
        foreach ($users as $user) {
            $consent = new PrivacyConsent([
                'user_id' => $user->user_id,
                'policy_version' => (string) config('sapa.privacy_policy_version'),
            ]);
            $consent->accepted_at = $now->copy()->subDays(10);
            $consent->save();
        }
    }

    /**
     * @param  array<string, ActivationCode>  $codes
     */
    private function createAuditLogs(User $admin, User $counselor, array $codes, Carbon $now): void
    {
        $rows = [
            ['actor' => $admin, 'action' => 'activation_code.created', 'type' => 'activation_codes', 'target' => (string) $codes['active_7b']->activation_code_id, 'minutes' => 120],
            ['actor' => $counselor, 'action' => 'activation_code.revoked', 'type' => 'activation_codes', 'target' => (string) $codes['revoked_7b']->activation_code_id, 'minutes' => 90],
            ['actor' => $admin, 'action' => 'report.exported', 'type' => 'reports', 'target' => null, 'minutes' => 30],
        ];

        foreach ($rows as $row) {
            $log = new AuditLog([
                'actor_user_id' => $row['actor']->user_id,
                'action' => $row['action'],
                'target_type' => $row['type'],
                'target_id' => $row['target'],
                'result' => 'success',
                'metadata' => ['source' => 'demo-seeder'],
            ]);
            $log->occurred_at = $now->copy()->subMinutes($row['minutes']);
            $log->save();
        }
    }

    private function createDeletionLedger(User $admin, Carbon $now): void
    {
        $entry = new DeletionLedgerEntry([
            'subject_reference' => 'demo-tombstone-0001',
            'deletion_scope' => 'student-history',
            'performed_by' => $admin->user_id,
            'result' => 'completed',
        ]);
        $entry->deleted_at = $now->copy()->subDays(1);
        $entry->save();
    }
}
