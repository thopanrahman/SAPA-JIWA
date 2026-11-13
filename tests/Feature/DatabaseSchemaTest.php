<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\Conversation;
use App\Models\ConversationAssignment;
use App\Models\Message;
use App\Models\MessageVisibility;
use App\Models\SchoolClass;
use App\Models\StudentRoster;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Menguji struktur database dan aturan integritas yang ditegakkan PostgreSQL.
 */
class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_keluhan_dan_pesan_adalah_tabel_terpisah(): void
    {
        $this->assertTrue(Schema::hasTable('complaints'));
        $this->assertTrue(Schema::hasTable('messages'));

        $this->assertFalse(Schema::hasColumn('messages', 'complaint_id'));
        $this->assertFalse(Schema::hasColumn('complaints', 'updated_at'));
        $this->assertFalse(Schema::hasColumn('complaints', 'status'));
    }

    public function test_pesan_wajib_merujuk_ke_assignment(): void
    {
        $this->assertTrue(Schema::hasColumn('messages', 'assignment_id'));
        $this->assertTrue(Schema::hasColumn('messages', 'edited_at'));
        $this->assertTrue(Schema::hasColumn('messages', 'read_at'));
    }

    public function test_satu_siswa_hanya_boleh_punya_satu_percakapan(): void
    {
        $student = $this->createUser(User::ROLE_STUDENT);

        Conversation::create(['student_user_id' => $student->user_id]);

        $this->expectException(QueryException::class);
        Conversation::create(['student_user_id' => $student->user_id]);
    }

    public function test_satu_roster_hanya_boleh_terhubung_satu_akun(): void
    {
        $class = SchoolClass::create([
            'class_name' => 'UJI-1',
            'academic_year' => '2026/2027',
        ]);

        $first = $this->createUser(User::ROLE_STUDENT);
        $second = $this->createUser(User::ROLE_STUDENT);

        $roster = StudentRoster::create([
            'nis' => 'UJI-0001',
            'student_name' => 'Siswa Uji',
            'class_id' => $class->class_id,
            'student_status' => 'active',
            'user_id' => $first->user_id,
        ]);

        $this->assertNotNull($roster->student_roster_id);

        $this->expectException(QueryException::class);
        StudentRoster::create([
            'nis' => 'UJI-0002',
            'student_name' => 'Siswa Uji Lain',
            'class_id' => $class->class_id,
            'student_status' => 'active',
            'user_id' => $first->user_id,
        ]);
    }

    public function test_assignment_aktif_tidak_boleh_tumpang_tindih(): void
    {
        [$conversation, $counselor] = $this->createConversationWithCounselor();

        $first = new ConversationAssignment([
            'conversation_id' => $conversation->conversation_id,
            'teacher_user_id' => $counselor->user_id,
        ]);
        $first->assigned_at = now()->subDays(2);
        $first->save();

        $this->expectException(QueryException::class);

        $second = new ConversationAssignment([
            'conversation_id' => $conversation->conversation_id,
            'teacher_user_id' => $counselor->user_id,
        ]);
        $second->assigned_at = now()->subDay();
        $second->save();
    }

    public function test_assignment_berurutan_tanpa_tumpang_tindih_diterima(): void
    {
        [$conversation, $counselor] = $this->createConversationWithCounselor();

        $first = new ConversationAssignment([
            'conversation_id' => $conversation->conversation_id,
            'teacher_user_id' => $counselor->user_id,
        ]);
        $first->assigned_at = now()->subDays(10);
        $first->ended_at = now()->subDays(5);
        $first->save();

        $second = new ConversationAssignment([
            'conversation_id' => $conversation->conversation_id,
            'teacher_user_id' => $counselor->user_id,
        ]);
        $second->assigned_at = now()->subDays(5);
        $second->save();

        $this->assertNull($second->ended_at);
        $this->assertSame(
            1,
            ConversationAssignment::where('conversation_id', $conversation->conversation_id)
                ->whereNull('ended_at')
                ->count(),
        );
    }

    public function test_penyembunyian_pesan_tidak_boleh_ganda_untuk_akun_yang_sama(): void
    {
        [$conversation, $counselor] = $this->createConversationWithCounselor();

        $assignment = new ConversationAssignment([
            'conversation_id' => $conversation->conversation_id,
            'teacher_user_id' => $counselor->user_id,
        ]);
        $assignment->assigned_at = now()->subDay();
        $assignment->save();

        $message = new Message([
            'conversation_id' => $conversation->conversation_id,
            'assignment_id' => $assignment->assignment_id,
            'sender_user_id' => $conversation->student_user_id,
            'content' => 'Pesan uji.',
        ]);
        $message->save();

        MessageVisibility::create([
            'message_id' => $message->message_id,
            'user_id' => $conversation->student_user_id,
        ]);

        $this->expectException(QueryException::class);
        MessageVisibility::create([
            'message_id' => $message->message_id,
            'user_id' => $conversation->student_user_id,
        ]);
    }

    public function test_audit_log_tidak_dapat_diubah(): void
    {
        DB::table('audit_logs')->insert([
            'action' => 'test.appended',
            'result' => 'success',
        ]);

        $this->expectException(QueryException::class);
        DB::table('audit_logs')->where('action', 'test.appended')->update(['result' => 'tampered']);
    }

    public function test_audit_log_tidak_dapat_dihapus(): void
    {
        DB::table('audit_logs')->insert([
            'action' => 'test.deleted',
            'result' => 'success',
        ]);

        $this->expectException(QueryException::class);
        DB::table('audit_logs')->where('action', 'test.deleted')->delete();
    }

    public function test_hanya_satu_kode_aktif_per_kelas(): void
    {
        $class = SchoolClass::create([
            'class_name' => 'UJI-2',
            'academic_year' => '2026/2027',
        ]);

        DB::table('activation_codes')->insert([
            'class_id' => $class->class_id,
            'code_hash' => hash('sha256', 'kode-uji-1'),
            'max_uses' => 5,
            'used_count' => 0,
            'created_at' => now()->subHour(),
            'expires_at' => now()->addDays(6),
            'revoked_at' => null,
        ]);

        $this->expectException(QueryException::class);
        DB::table('activation_codes')->insert([
            'class_id' => $class->class_id,
            'code_hash' => hash('sha256', 'kode-uji-2'),
            'max_uses' => 5,
            'used_count' => 0,
            'created_at' => now(),
            'expires_at' => now()->addDays(7),
            'revoked_at' => null,
        ]);
    }

    public function test_kuota_kode_tidak_boleh_melebihi_batas(): void
    {
        $class = SchoolClass::create([
            'class_name' => 'UJI-3',
            'academic_year' => '2026/2027',
        ]);

        $this->expectException(QueryException::class);
        DB::table('activation_codes')->insert([
            'class_id' => $class->class_id,
            'code_hash' => hash('sha256', 'kode-uji-kuota'),
            'max_uses' => 2,
            'used_count' => 3,
            'created_at' => now(),
            'expires_at' => now()->addDays(7),
            'revoked_at' => null,
        ]);
    }

    public function test_hapus_akun_siswa_menghapus_riwayat_chat_tetapi_roster_tetap_ada(): void
    {
        $class = SchoolClass::create([
            'class_name' => 'UJI-4',
            'academic_year' => '2026/2027',
        ]);

        $student = $this->createUser(User::ROLE_STUDENT);
        $counselor = $this->createUser(User::ROLE_COUNSELOR);

        $roster = StudentRoster::create([
            'nis' => 'UJI-0004',
            'student_name' => 'Siswa Uji Empat',
            'class_id' => $class->class_id,
            'student_status' => 'active',
            'user_id' => $student->user_id,
        ]);

        $conversation = Conversation::create(['student_user_id' => $student->user_id]);

        $assignment = new ConversationAssignment([
            'conversation_id' => $conversation->conversation_id,
            'teacher_user_id' => $counselor->user_id,
        ]);
        $assignment->assigned_at = now()->subDay();
        $assignment->save();

        $message = new Message([
            'conversation_id' => $conversation->conversation_id,
            'assignment_id' => $assignment->assignment_id,
            'sender_user_id' => $student->user_id,
            'content' => 'Pesan yang harus ikut terhapus.',
        ]);
        $message->save();

        Complaint::create([
            'student_user_id' => $student->user_id,
            'feeling' => 'sedih',
            'category' => 'akademik',
            'content' => 'Keluhan uji.',
        ]);

        $student->delete();

        $this->assertSame(0, Conversation::count());
        $this->assertSame(0, Message::count());
        $this->assertSame(0, Complaint::count());
        $this->assertSame(1, StudentRoster::count());
        $this->assertNull($roster->fresh()->user_id);
    }

    public function test_seeder_data_demo_berjalan(): void
    {
        $this->seed();

        $this->assertGreaterThan(0, User::count());
        $this->assertSame(2, Conversation::count());
        $this->assertSame(0, Message::whereNull('assignment_id')->count());
        $this->assertTrue(
            Message::query()->exists(),
            'Seeder harus membuat contoh pesan.'
        );
    }

    /**
     * @return array{0: Conversation, 1: User}
     */
    private function createConversationWithCounselor(): array
    {
        $student = $this->createUser(User::ROLE_STUDENT);
        $counselor = $this->createUser(User::ROLE_COUNSELOR);

        $conversation = Conversation::create(['student_user_id' => $student->user_id]);

        return [$conversation, $counselor];
    }

    private function createUser(string $role): User
    {
        return User::create([
            'name' => 'Pengguna Uji '.$role,
            'email' => $role.'-'.uniqid().'@sapa-jiwa.test',
            'password' => 'PasswordUjiYangPanjang!1',
            'role' => $role,
            'email_verified_at' => now(),
        ]);
    }
}
