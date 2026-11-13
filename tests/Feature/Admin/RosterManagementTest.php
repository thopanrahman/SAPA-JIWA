<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Complaint;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\SchoolClass;
use App\Models\StudentClassHistory;
use App\Models\StudentRoster;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class RosterManagementTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    public function test_pengelola_dapat_mengedit_nama_resmi_siswa(): void
    {
        $admin = $this->makeUser(User::ROLE_SYSTEM_ADMIN);
        $class = SchoolClass::create(['class_name' => '7A', 'academic_year' => '2026/2027', 'is_active' => true]);

        $roster = StudentRoster::create([
            'nis' => '1001',
            'student_name' => 'Nama Awal Siswa',
            'class_id' => $class->class_id,
            'student_status' => 'active',
        ]);

        $response = $this->actingAs($admin)->put(route('admin.rosters.update', $roster), [
            'student_name' => 'Nama Resmi Baru Siswa',
            'class_id' => $class->class_id,
            'student_status' => 'active',
        ]);

        $response->assertRedirect(route('admin.rosters.show', $roster));
        $this->assertSame('Nama Resmi Baru Siswa', $roster->fresh()->student_name);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'roster.updated',
            'actor_user_id' => $admin->user_id,
            'target_type' => 'student_rosters',
            'target_id' => (string) $roster->student_roster_id,
        ]);
    }

    public function test_pengelola_dapat_memindahkan_siswa_ke_kelas_aktif(): void
    {
        $admin = $this->makeUser(User::ROLE_SYSTEM_ADMIN);
        $classA = SchoolClass::create(['class_name' => '7A', 'academic_year' => '2026/2027', 'is_active' => true]);
        $classB = SchoolClass::create(['class_name' => '7B', 'academic_year' => '2026/2027', 'is_active' => true]);

        $roster = StudentRoster::create([
            'nis' => '1002',
            'student_name' => 'Siswa Pindah',
            'class_id' => $classA->class_id,
            'student_status' => 'active',
        ]);

        $historyA = StudentClassHistory::create([
            'student_roster_id' => $roster->student_roster_id,
            'class_id' => $classA->class_id,
            'started_at' => now()->subMonths(3),
            'source' => 'input-manual',
        ]);

        $response = $this->actingAs($admin)->put(route('admin.rosters.update', $roster), [
            'student_name' => $roster->student_name,
            'class_id' => $classB->class_id,
            'student_status' => 'active',
        ]);

        $response->assertRedirect(route('admin.rosters.show', $roster));
        $this->assertSame($classB->class_id, $roster->fresh()->class_id);
    }

    public function test_perpindahan_kelas_menutup_riwayat_lama(): void
    {
        $admin = $this->makeUser(User::ROLE_SYSTEM_ADMIN);
        $classA = SchoolClass::create(['class_name' => '7A', 'academic_year' => '2026/2027', 'is_active' => true]);
        $classB = SchoolClass::create(['class_name' => '7B', 'academic_year' => '2026/2027', 'is_active' => true]);

        $roster = StudentRoster::create([
            'nis' => '1003',
            'student_name' => 'Siswa Riwayat',
            'class_id' => $classA->class_id,
            'student_status' => 'active',
        ]);

        $startedAt = now()->subMonth();
        $historyA = StudentClassHistory::create([
            'student_roster_id' => $roster->student_roster_id,
            'class_id' => $classA->class_id,
            'started_at' => $startedAt,
            'source' => 'input-manual',
        ]);

        $this->actingAs($admin)->put(route('admin.rosters.update', $roster), [
            'student_name' => $roster->student_name,
            'class_id' => $classB->class_id,
            'student_status' => 'active',
        ]);

        $historyA->refresh();
        $this->assertNotNull($historyA->ended_at);
        $this->assertTrue($historyA->ended_at->gt($historyA->started_at));
    }

    public function test_perpindahan_kelas_membuat_riwayat_baru(): void
    {
        $admin = $this->makeUser(User::ROLE_SYSTEM_ADMIN);
        $classA = SchoolClass::create(['class_name' => '7A', 'academic_year' => '2026/2027', 'is_active' => true]);
        $classB = SchoolClass::create(['class_name' => '7B', 'academic_year' => '2026/2027', 'is_active' => true]);

        $roster = StudentRoster::create([
            'nis' => '1004',
            'student_name' => 'Siswa Baru Riwayat',
            'class_id' => $classA->class_id,
            'student_status' => 'active',
        ]);

        StudentClassHistory::create([
            'student_roster_id' => $roster->student_roster_id,
            'class_id' => $classA->class_id,
            'started_at' => now()->subWeeks(2),
            'source' => 'input-manual',
        ]);

        $this->actingAs($admin)->put(route('admin.rosters.update', $roster), [
            'student_name' => $roster->student_name,
            'class_id' => $classB->class_id,
            'student_status' => 'active',
        ]);

        $newHistory = StudentClassHistory::query()
            ->where('student_roster_id', $roster->student_roster_id)
            ->where('class_id', $classB->class_id)
            ->first();

        $this->assertNotNull($newHistory);
        $this->assertNull($newHistory->ended_at);
        $this->assertSame('manual-transfer', $newHistory->source);
        $this->assertSame(2, StudentClassHistory::where('student_roster_id', $roster->student_roster_id)->count());
    }

    public function test_perpindahan_kelas_tercatat_di_audit_log(): void
    {
        $admin = $this->makeUser(User::ROLE_SYSTEM_ADMIN);
        $classA = SchoolClass::create(['class_name' => '7A', 'academic_year' => '2026/2027', 'is_active' => true]);
        $classB = SchoolClass::create(['class_name' => '7B', 'academic_year' => '2026/2027', 'is_active' => true]);

        $roster = StudentRoster::create([
            'nis' => '1005',
            'student_name' => 'Siswa Audit',
            'class_id' => $classA->class_id,
            'student_status' => 'active',
        ]);

        $this->actingAs($admin)->put(route('admin.rosters.update', $roster), [
            'student_name' => $roster->student_name,
            'class_id' => $classB->class_id,
            'student_status' => 'active',
        ]);

        $log = AuditLog::query()
            ->where('action', 'roster.moved')
            ->where('target_id', (string) $roster->student_roster_id)
            ->first();

        $this->assertNotNull($log);
        $this->assertSame($admin->user_id, $log->actor_user_id);
        $this->assertSame($classA->class_id, $log->metadata['from_class_id']);
        $this->assertSame($classB->class_id, $log->metadata['to_class_id']);
        $this->assertSame('manual-transfer', $log->metadata['source']);
    }

    public function test_pemindahan_ke_kelas_yang_tidak_valid_ditolak(): void
    {
        $admin = $this->makeUser(User::ROLE_SYSTEM_ADMIN);
        $activeClass = SchoolClass::create(['class_name' => '7A', 'academic_year' => '2026/2027', 'is_active' => true]);
        $inactiveClass = SchoolClass::create(['class_name' => '7B', 'academic_year' => '2026/2027', 'is_active' => false]);

        $roster = StudentRoster::create([
            'nis' => '1006',
            'student_name' => 'Siswa Uji Validasi',
            'class_id' => $activeClass->class_id,
            'student_status' => 'active',
        ]);

        // Coba pindah ke kelas tidak terdaftar
        $this->actingAs($admin)->put(route('admin.rosters.update', $roster), [
            'student_name' => $roster->student_name,
            'class_id' => 999999,
            'student_status' => 'active',
        ])->assertSessionHasErrors('class_id');

        // Coba pindah ke kelas nonaktif
        $this->actingAs($admin)->put(route('admin.rosters.update', $roster), [
            'student_name' => $roster->student_name,
            'class_id' => $inactiveClass->class_id,
            'student_status' => 'active',
        ])->assertSessionHasErrors('class_id');

        $this->assertSame($activeClass->class_id, $roster->fresh()->class_id);
    }

    public function test_pemindahan_ke_kelas_yang_sama_tidak_membuat_riwayat_duplikat(): void
    {
        $admin = $this->makeUser(User::ROLE_SYSTEM_ADMIN);
        $class = SchoolClass::create(['class_name' => '7A', 'academic_year' => '2026/2027', 'is_active' => true]);

        $roster = StudentRoster::create([
            'nis' => '1007',
            'student_name' => 'Siswa Kelas Sama',
            'class_id' => $class->class_id,
            'student_status' => 'active',
        ]);

        StudentClassHistory::create([
            'student_roster_id' => $roster->student_roster_id,
            'class_id' => $class->class_id,
            'started_at' => now()->subDay(),
            'source' => 'input-manual',
        ]);

        $this->actingAs($admin)->put(route('admin.rosters.update', $roster), [
            'student_name' => 'Nama Diubah Tapi Kelas Sama',
            'class_id' => $class->class_id,
            'student_status' => 'active',
        ])->assertRedirect(route('admin.rosters.show', $roster));

        $this->assertSame(1, StudentClassHistory::where('student_roster_id', $roster->student_roster_id)->count());
        $this->assertNull(StudentClassHistory::first()->ended_at);
        $this->assertSame('Nama Diubah Tapi Kelas Sama', $roster->fresh()->student_name);
    }

    public function test_siswa_tidak_dapat_mengubah_roster(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);
        $class = SchoolClass::create(['class_name' => '7A', 'academic_year' => '2026/2027', 'is_active' => true]);

        $roster = StudentRoster::create([
            'nis' => '1008',
            'student_name' => 'Siswa Biasa',
            'class_id' => $class->class_id,
            'student_status' => 'active',
            'user_id' => $student->user_id,
        ]);

        $this->actingAs($student)->get(route('admin.rosters.edit', $roster))->assertForbidden();

        $this->actingAs($student)->put(route('admin.rosters.update', $roster), [
            'student_name' => 'Nama Diubah Siswa',
            'class_id' => $class->class_id,
            'student_status' => 'active',
        ])->assertForbidden();

        $this->assertSame('Siswa Biasa', $roster->fresh()->student_name);
    }

    public function test_guru_bk_tidak_dapat_mengubah_roster(): void
    {
        $counselor = $this->makeUser(User::ROLE_COUNSELOR);
        $class = SchoolClass::create(['class_name' => '7A', 'academic_year' => '2026/2027', 'is_active' => true]);

        $roster = StudentRoster::create([
            'nis' => '1009',
            'student_name' => 'Siswa Uji BK',
            'class_id' => $class->class_id,
            'student_status' => 'active',
        ]);

        $this->actingAs($counselor)->get(route('admin.rosters.edit', $roster))->assertForbidden();

        $this->actingAs($counselor)->put(route('admin.rosters.update', $roster), [
            'student_name' => 'Nama Diubah Guru BK',
            'class_id' => $class->class_id,
            'student_status' => 'active',
        ])->assertForbidden();

        $this->assertSame('Siswa Uji BK', $roster->fresh()->student_name);
    }

    public function test_nis_tidak_dapat_diubah_melalui_formulir_biasa(): void
    {
        $admin = $this->makeUser(User::ROLE_SYSTEM_ADMIN);
        $class = SchoolClass::create(['class_name' => '7A', 'academic_year' => '2026/2027', 'is_active' => true]);

        $roster = StudentRoster::create([
            'nis' => '1010-ASLI',
            'student_name' => 'Siswa NIS Tetap',
            'class_id' => $class->class_id,
            'student_status' => 'active',
        ]);

        $this->actingAs($admin)->put(route('admin.rosters.update', $roster), [
            'nis' => 'NIS-PALSU-9999',
            'student_name' => 'Siswa NIS Tetap Update',
            'class_id' => $class->class_id,
            'student_status' => 'active',
        ])->assertRedirect(route('admin.rosters.show', $roster));

        $this->assertSame('1010-ASLI', $roster->fresh()->nis);
        $this->assertSame('Siswa NIS Tetap Update', $roster->fresh()->student_name);
    }

    public function test_riwayat_konseling_tetap_utuh_setelah_pindah_kelas(): void
    {
        $admin = $this->makeUser(User::ROLE_SYSTEM_ADMIN);
        $counselor = $this->makeUser(User::ROLE_COUNSELOR);
        $studentUser = $this->makeUser(User::ROLE_STUDENT);

        $classA = SchoolClass::create(['class_name' => '7A', 'academic_year' => '2026/2027', 'is_active' => true]);
        $classB = SchoolClass::create(['class_name' => '7B', 'academic_year' => '2026/2027', 'is_active' => true]);

        $roster = StudentRoster::create([
            'nis' => '1011',
            'student_name' => 'Siswa Berkonseling',
            'class_id' => $classA->class_id,
            'student_status' => 'active',
            'user_id' => $studentUser->user_id,
        ]);

        $complaint = Complaint::create([
            'student_user_id' => $studentUser->user_id,
            'feeling' => 'cemas',
            'category' => 'akademik',
            'content' => 'Saya merasa cemas tentang pelajaran matematika.',
        ]);

        $conversation = Conversation::create(['student_user_id' => $studentUser->user_id]);

        // Pindahkan kelas siswa
        $this->actingAs($admin)->put(route('admin.rosters.update', $roster), [
            'student_name' => $roster->student_name,
            'class_id' => $classB->class_id,
            'student_status' => 'active',
        ])->assertRedirect();

        // Verifikasi keluhan dan percakapan tetap utuh
        $this->assertSame(1, Complaint::where('student_user_id', $studentUser->user_id)->count());
        $this->assertSame(1, Conversation::where('student_user_id', $studentUser->user_id)->count());
        $this->assertSame('cemas', Complaint::first()->feeling);
    }

    public function test_akun_siswa_tetap_terhubung_setelah_pindah_kelas(): void
    {
        $admin = $this->makeUser(User::ROLE_SYSTEM_ADMIN);
        $studentUser = $this->makeUser(User::ROLE_STUDENT);

        $classA = SchoolClass::create(['class_name' => '7A', 'academic_year' => '2026/2027', 'is_active' => true]);
        $classB = SchoolClass::create(['class_name' => '7B', 'academic_year' => '2026/2027', 'is_active' => true]);

        $roster = StudentRoster::create([
            'nis' => '1012',
            'student_name' => 'Siswa Akun Terhubung',
            'class_id' => $classA->class_id,
            'student_status' => 'active',
            'user_id' => $studentUser->user_id,
        ]);

        $originalEmail = $studentUser->email;
        $originalPassword = $studentUser->password;

        $this->actingAs($admin)->put(route('admin.rosters.update', $roster), [
            'student_name' => 'Siswa Terpindah Akun Aman',
            'class_id' => $classB->class_id,
            'student_status' => 'active',
        ])->assertRedirect();

        $freshRoster = $roster->fresh();
        $freshUser = $studentUser->fresh();

        $this->assertSame($studentUser->user_id, $freshRoster->user_id);
        $this->assertSame($originalEmail, $freshUser->email);
        $this->assertSame($originalPassword, $freshUser->password);
        $this->assertTrue($freshUser->is_active);
    }

    public function test_impor_roster_lama_tetap_berjalan(): void
    {
        $admin = $this->makeUser(User::ROLE_SYSTEM_ADMIN);
        $class = SchoolClass::create(['class_name' => '7C', 'academic_year' => '2026/2027', 'is_active' => true]);

        $csv = "nis,student_name,class_name,academic_year,student_status\n"
            ."7001,Siswa Impor Uji,7C,2026/2027,active\n";

        $file = UploadedFile::fake()->createWithContent('roster.csv', $csv);

        $this->actingAs($admin)
            ->post(route('admin.rosters.import.preview'), ['file' => $file])
            ->assertOk();

        $this->actingAs($admin)
            ->post(route('admin.rosters.import.confirm'))
            ->assertRedirect(route('admin.rosters.index'));

        $roster = StudentRoster::where('nis', '7001')->first();
        $this->assertNotNull($roster);
        $this->assertSame($class->class_id, $roster->class_id);
        $this->assertSame(1, StudentClassHistory::where('student_roster_id', $roster->student_roster_id)->count());
    }
}
