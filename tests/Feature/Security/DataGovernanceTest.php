<?php

namespace Tests\Feature\Security;

use App\Models\ActivationCodeUsage;
use App\Models\Attachment;
use App\Models\Complaint;
use App\Models\Conversation;
use App\Models\ConversationAssignment;
use App\Models\DeletionLedgerEntry;
use App\Models\Message;
use App\Models\SchoolClass;
use App\Models\StudentRoster;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class DataGovernanceTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    public function test_guru_bk_menghapus_data_siswa_dengan_ledger_dan_roster_tetap(): void
    {
        Storage::fake('local');

        [$counselor, $student, $roster, $conversation, $message] = $this->studentWithHistory();

        $this->actingAs($counselor)
            ->post(route('counselor.students.destroy', $roster), [
                'nis' => $roster->nis,
                'confirm' => '1',
                'reason' => 'Keputusan Guru BK sesuai prosedur.',
            ])
            ->assertRedirect(route('counselor.students.index'));

        $this->assertDatabaseMissing('users', ['user_id' => $student->user_id]);
        $this->assertSame(0, Complaint::count());
        $this->assertSame(0, Conversation::count());
        $this->assertSame(0, Message::count());
        $this->assertSame(0, Attachment::count());
        Storage::disk('local')->assertMissing('attachments/uji/berkas.pdf');

        $roster->refresh();
        $this->assertNull($roster->user_id, 'Roster sekolah tetap ada tanpa tautan akun.');

        $ledger = DeletionLedgerEntry::where('deletion_scope', 'full-student-history')->first();
        $this->assertNotNull($ledger);
        $this->assertStringStartsWith('del-', $ledger->subject_reference);
        $this->assertStringNotContainsString($roster->nis, $ledger->subject_reference);

        $this->assertDatabaseHas('audit_logs', ['action' => 'student.deleted']);
    }

    public function test_penghapusan_wajib_konfirmasi_nis_dan_centang(): void
    {
        [$counselor, , $roster] = $this->studentWithHistory();

        $this->actingAs($counselor)
            ->post(route('counselor.students.destroy', $roster), [
                'nis' => 'NIS-SALAH',
                'confirm' => '1',
            ])
            ->assertSessionHasErrors('nis');

        $this->actingAs($counselor)
            ->post(route('counselor.students.destroy', $roster), [
                'nis' => $roster->nis,
            ])
            ->assertSessionHasErrors('confirm');

        $this->assertDatabaseHas('users', ['user_id' => $roster->fresh()->user_id]);
    }

    public function test_siswa_dan_pengelola_tidak_dapat_menghapus_data_siswa_lewat_route_bk(): void
    {
        [$counselor, , $roster] = $this->studentWithHistory();
        $student = $this->makeUser(User::ROLE_STUDENT);
        $admin = $this->makeUser(User::ROLE_SYSTEM_ADMIN);

        $this->actingAs($student)->get(route('counselor.students.show', $roster))->assertForbidden();
        $this->actingAs($admin)->get(route('counselor.students.show', $roster))->assertForbidden();
    }

    public function test_identitas_pemakaian_kode_aktivasi_dianonimkan(): void
    {
        [$counselor, $student, $roster] = $this->studentWithHistory();

        $codeHash = hash('sha256', 'kode-uji');

        DB::table('activation_codes')->insert([
            'class_id' => $roster->class_id,
            'created_by' => $counselor->user_id,
            'code_hash' => $codeHash,
            'max_uses' => 5,
            'used_count' => 1,
            'created_at' => now(),
            'expires_at' => now()->addDays(7),
            'revoked_at' => null,
        ]);

        $codeId = DB::table('activation_codes')->where('code_hash', $codeHash)->value('activation_code_id');

        $usage = new ActivationCodeUsage([
            'activation_code_id' => $codeId,
            'student_roster_id' => $roster->student_roster_id,
        ]);
        $usage->registered_at = now();
        $usage->save();

        $this->actingAs($counselor)->post(route('counselor.students.destroy', $roster), [
            'nis' => $roster->nis,
            'confirm' => '1',
        ]);

        $this->assertNull($usage->fresh()->student_roster_id, 'Tautan identitas pemakaian kode dilepas.');
        $this->assertSame($codeId, $usage->fresh()->activation_code_id);
    }

    public function test_siswa_lulus_dinonaktifkan_dan_mendapat_tanggal_kelulusan(): void
    {
        $admin = $this->makeUser(User::ROLE_SYSTEM_ADMIN);
        $student = $this->makeUser(User::ROLE_STUDENT);
        $class = SchoolClass::create(['class_name' => '9A', 'academic_year' => '2026/2027']);

        $roster = StudentRoster::create([
            'nis' => 'NIS-9A-001',
            'student_name' => 'Siswa Lulus',
            'class_id' => $class->class_id,
            'student_status' => 'graduated',
            'user_id' => $student->user_id,
        ]);

        $csv = "nis,student_name,class_name,academic_year,student_status\n"
            ."NIS-9A-001,Siswa Lulus,9A,2026/2027,graduated\n";

        $this->actingAs($admin)->post(route('admin.rosters.import.preview'), [
            'file' => \Illuminate\Http\UploadedFile::fake()->createWithContent('roster.csv', $csv),
        ]);
        $this->actingAs($admin)->post(route('admin.rosters.import.confirm'));

        $this->assertNotNull($roster->fresh()->graduated_at);
        $this->assertFalse($student->fresh()->is_active);
    }

    public function test_perintah_retensi_memberi_notifikasi_tanpa_duplikat(): void
    {
        $counselor = $this->makeUser(User::ROLE_COUNSELOR);
        $student = $this->makeUser(User::ROLE_STUDENT);
        $class = SchoolClass::create(['class_name' => '9B', 'academic_year' => '2026/2027']);

        $roster = StudentRoster::create([
            'nis' => 'NIS-9B-001',
            'student_name' => 'Siswa Lama',
            'class_id' => $class->class_id,
            'student_status' => 'graduated',
            'graduated_at' => now()->subYears(2),
            'user_id' => $student->user_id,
        ]);

        $this->artisan('sapa:retention-notify')->assertSuccessful();
        $this->artisan('sapa:retention-notify')->assertSuccessful();

        $this->assertSame(1, DB::table('notifications')->where('user_id', $counselor->user_id)->count());

        // Siswa lulus baru belum masuk masa retensi.
        $recentStudent = $this->makeUser(User::ROLE_STUDENT);
        StudentRoster::create([
            'nis' => 'NIS-9B-002',
            'student_name' => 'Siswa Baru Lulus',
            'class_id' => $class->class_id,
            'student_status' => 'graduated',
            'graduated_at' => now()->subMonth(),
            'user_id' => $recentStudent->user_id,
        ]);

        $this->artisan('sapa:retention-notify')->assertSuccessful();

        $this->assertSame(1, DB::table('notifications')->where('user_id', $counselor->user_id)->count());
    }

    public function test_audit_dan_ledger_hanya_untuk_pengelola(): void
    {
        $admin = $this->makeUser(User::ROLE_SYSTEM_ADMIN);
        $counselor = $this->makeUser(User::ROLE_COUNSELOR);
        $student = $this->makeUser(User::ROLE_STUDENT);

        $this->actingAs($admin)->get(route('admin.audit.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.audit.ledger'))->assertOk();
        $this->actingAs($counselor)->get(route('admin.audit.index'))->assertForbidden();
        $this->actingAs($student)->get(route('admin.audit.ledger'))->assertForbidden();
    }

    /**
     * @return array{0: User, 1: User, 2: StudentRoster, 3: Conversation, 4: Message}
     */
    private function studentWithHistory(): array
    {
        $counselor = $this->makeUser(User::ROLE_COUNSELOR);
        $student = $this->makeUser(User::ROLE_STUDENT);
        $class = SchoolClass::create(['class_name' => '8A', 'academic_year' => '2026/2027']);

        $roster = StudentRoster::create([
            'nis' => 'NIS-8A-001',
            'student_name' => $student->name,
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
            'content' => 'Pesan yang akan terhapus.',
        ]);
        $message->save();

        Storage::disk('local')->put('attachments/uji/berkas.pdf', '%PDF-1.4');
        Attachment::create([
            'message_id' => $message->message_id,
            'storage_key' => 'attachments/uji/berkas.pdf',
            'original_name' => 'berkas.pdf',
            'mime_type_detected' => 'application/pdf',
            'size_bytes' => 8,
            'scan_status' => 'clean',
        ]);

        Complaint::create([
            'student_user_id' => $student->user_id,
            'feeling' => 'sedih',
            'category' => 'akademik',
            'content' => 'Keluhan yang akan terhapus.',
        ]);

        return [$counselor, $student, $roster, $conversation, $message];
    }
}
