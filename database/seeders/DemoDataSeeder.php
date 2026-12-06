<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\Complaint;
use App\Models\Conversation;
use App\Models\Message;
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

/**
 * Data sintetis V2 untuk pengembangan dan pengujian.
 *
 * Hanya ada dua role: `student` dan `teacher`. Tidak ada akun Guru BK
 * pendamping, assignment, atau kode aktivasi. Semua nama, email, dan isi
 * cerita adalah data buatan (`@sapa-jiwa.test`).
 */
class DemoDataSeeder extends Seeder
{
    private const DEMO_PASSWORD = 'DemoPassword!2026';

    public function run(): void
    {
        if (User::where('email', 'guru.contoh@sapa-jiwa.test')->exists()) {
            $this->command?->warn('Data demo sudah ada, seeder dilewati.');

            return;
        }

        DB::transaction(function (): void {
            $now = Carbon::now();

            $teacher = $this->createUser('Guru Contoh', 'guru.contoh@sapa-jiwa.test', User::ROLE_TEACHER);
            $studentOne = $this->createUser('Siswa Contoh Satu', 'siswa.satu@sapa-jiwa.test', User::ROLE_STUDENT);
            $studentTwo = $this->createUser('Siswa Contoh Dua', 'siswa.dua@sapa-jiwa.test', User::ROLE_STUDENT);
            $studentThree = $this->createUser('Siswa Contoh Tiga', 'siswa.tiga@sapa-jiwa.test', User::ROLE_STUDENT);

            $class = SchoolClass::create([
                'class_name' => '7A',
                'academic_year' => '2026/2027',
                'is_active' => true,
            ]);

            $roster = StudentRoster::create([
                'nis' => 'DEMO-7A-001',
                'student_name' => $studentOne->name,
                'class_id' => $class->class_id,
                'student_status' => 'active',
                'user_id' => $studentOne->user_id,
            ]);

            StudentClassHistory::create([
                'student_roster_id' => $roster->student_roster_id,
                'class_id' => $class->class_id,
                'started_at' => $now->copy()->subMonths(3),
                'source' => 'seeder-demo',
            ]);

            $this->createComplaint($studentOne, 'cemas', 'akademik', false, $now->copy()->subDays(6));
            $this->createComplaint($studentTwo, 'sedih', 'pertemanan', true, $now->copy()->subDays(3));

            $conversationOne = $this->createConversation($studentOne);
            $conversationTwo = $this->createConversation($studentTwo);

            $this->createMessage($conversationOne, $studentOne, 'Aku sedang memikirkan banyak hal akhir-akhir ini.', false, $now->copy()->subDays(5));
            $this->createMessage($conversationOne, $studentOne, 'Terima kasih sudah menyediakan ruang ini.', false, $now->copy()->subDays(4));

            $this->createMessage($conversationTwo, $studentTwo, 'Hari ini rasanya berat sekali.', true, $now->copy()->subDays(2));

            Announcement::create([
                'author_id' => $teacher->user_id,
                'title' => 'Selamat Datang di SAPA JIWA',
                'content' => 'SAPA JIWA adalah ruang untuk mengenali perasaan dan menuliskan cerita dengan tenang.',
                'published_at' => $now->copy()->subDays(2),
            ]);

            Announcement::create([
                'author_id' => $teacher->user_id,
                'title' => 'Draf Pengumuman Demo',
                'content' => 'Pengumuman ini masih draf dan belum ditampilkan.',
                'published_at' => null,
            ]);

            MotivationalMessage::create([
                'author_id' => null,
                'content' => 'Tidak apa-apa untuk beristirahat sejenak. Kamu sudah berusaha.',
                'source_type' => MotivationalMessage::SOURCE_SYSTEM,
            ]);

            MotivationalMessage::create([
                'author_id' => null,
                'content' => 'Perasaanmu valid. Ceritakan pada orang dewasa yang kamu percaya.',
                'source_type' => MotivationalMessage::SOURCE_SYSTEM,
            ]);

            foreach ([$teacher, $studentOne, $studentTwo, $studentThree] as $user) {
                $this->createWelcomeNotification($user, $now);

                $consent = new PrivacyConsent([
                    'user_id' => $user->user_id,
                    'policy_version' => (string) config('sapa.privacy_policy_version'),
                ]);
                $consent->accepted_at = $now->copy()->subDays(7);
                $consent->save();
            }

            $this->command?->info('Data demo V2 dibuat: 1 guru, 3 siswa, 2 cerita, 2 percakapan.');
        });
    }

    private function createUser(string $name, string $email, string $role): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make(self::DEMO_PASSWORD),
            'role' => $role,
            'email_verified_at' => now(),
            'must_change_password' => false,
            'is_active' => true,
        ]);
    }

    private function createComplaint(
        User $user,
        string $feeling,
        string $category,
        bool $urgent,
        Carbon $createdAt,
    ): Complaint {
        $complaint = new Complaint([
            'student_user_id' => $user->user_id,
            'feeling' => $feeling,
            'category' => $category,
            'content' => sprintf('Isi cerita demo untuk kategori %s. Teks ini sintetis.', $category),
            'is_urgent' => $urgent,
        ]);
        $complaint->created_at = $createdAt;
        $complaint->save();

        return $complaint;
    }

    private function createConversation(User $user): Conversation
    {
        return Conversation::create(['student_user_id' => $user->user_id]);
    }

    private function createMessage(
        Conversation $conversation,
        User $sender,
        string $content,
        bool $urgent,
        Carbon $createdAt,
    ): Message {
        $message = new Message([
            'conversation_id' => $conversation->conversation_id,
            'assignment_id' => null,
            'sender_user_id' => $sender->user_id,
            'content' => $content,
            'is_urgent' => $urgent,
        ]);
        $message->created_at = $createdAt;
        $message->save();

        return $message;
    }

    private function createWelcomeNotification(User $user, Carbon $now): void
    {
        $notification = new Notification([
            'user_id' => $user->user_id,
            'title' => 'Selamat datang di SAPA JIWA',
            'message' => 'Kenali perasaanmu dan mulai bercerita kapan pun kamu siap.',
        ]);
        $notification->created_at = $now->copy()->subDays(7);
        $notification->save();
    }
}
