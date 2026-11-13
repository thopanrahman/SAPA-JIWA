<?php

namespace Tests\Feature\Integration;

use App\Models\AuditLog;
use App\Models\SchoolClass;
use App\Models\StudentClassHistory;
use App\Models\StudentRoster;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

/**
 * Integrasi modul profil dengan manajemen kelas/roster.
 *
 * Memastikan satu sumber kebenaran: `student_rosters` + `classes` untuk data
 * resmi sekolah, `users` hanya untuk data akun.
 */
class ProfileRosterIntegrationTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    public function test_perpindahan_kelas_langsung_terlihat_di_profil_siswa(): void
    {
        $admin = $this->makeUser(User::ROLE_SYSTEM_ADMIN);
        $student = $this->makeUser(User::ROLE_STUDENT);

        $lama = SchoolClass::create(['class_name' => 'VII A', 'academic_year' => '2026/2027', 'is_active' => true]);
        $baru = SchoolClass::create(['class_name' => 'VIII B', 'academic_year' => '2027/2028', 'is_active' => true]);

        $roster = $this->makeRoster($student, $lama, '2026-9001');

        $this->actingAs($student)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('VII A')
            ->assertSee('2026/2027');

        $this->actingAs($admin)->put(route('admin.rosters.update', $roster), [
            'student_name' => $roster->student_name,
            'class_id' => $baru->class_id,
            'student_status' => 'active',
        ])->assertRedirect(route('admin.rosters.show', $roster));

        $this->actingAs($student->fresh())
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('VIII B')
            ->assertSee('2027/2028')
            ->assertDontSee('VII A');

        $this->assertSame('2026-9001', $roster->fresh()->nis);
    }

    public function test_riwayat_kelas_konsisten_dengan_kelas_saat_ini(): void
    {
        $admin = $this->makeUser(User::ROLE_SYSTEM_ADMIN);
        $student = $this->makeUser(User::ROLE_STUDENT);

        $a = SchoolClass::create(['class_name' => 'VII A', 'academic_year' => '2026/2027', 'is_active' => true]);
        $b = SchoolClass::create(['class_name' => 'VIII A', 'academic_year' => '2027/2028', 'is_active' => true]);
        $c = SchoolClass::create(['class_name' => 'IX A', 'academic_year' => '2028/2029', 'is_active' => true]);

        $roster = $this->makeRoster($student, $a, '2026-9002');

        foreach ([$b, $c] as $target) {
            $this->actingAs($admin)->put(route('admin.rosters.update', $roster), [
                'student_name' => $roster->student_name,
                'class_id' => $target->class_id,
                'student_status' => 'active',
            ]);
        }

        $this->assertSame($c->class_id, $roster->fresh()->class_id);
        $this->assertSame('2026-9002', $roster->fresh()->nis);

        $histories = StudentClassHistory::query()
            ->where('student_roster_id', $roster->student_roster_id)
            ->orderBy('started_at')
            ->orderBy('history_id')
            ->get();

        $this->assertCount(3, $histories);
        $this->assertSame(
            [$a->class_id, $b->class_id, $c->class_id],
            $histories->pluck('class_id')->all(),
        );

        $open = $histories->whereNull('ended_at');
        $this->assertCount(1, $open);
        $this->assertSame($c->class_id, $open->first()->class_id);

        foreach ($histories->whereNotNull('ended_at') as $closed) {
            $this->assertTrue($closed->ended_at->gt($closed->started_at));
        }

        $this->assertSame(
            $histories[0]->ended_at->getTimestamp(),
            $histories[1]->started_at->getTimestamp(),
        );
        $this->assertSame(
            $histories[1]->ended_at->getTimestamp(),
            $histories[2]->started_at->getTimestamp(),
        );

        $this->assertSame(2, AuditLog::where('action', 'roster.moved')->count());
    }

    public function test_impor_roster_memindahkan_kelas_dan_mencatat_riwayat(): void
    {
        $admin = $this->makeUser(User::ROLE_SYSTEM_ADMIN);
        $student = $this->makeUser(User::ROLE_STUDENT);

        $a = SchoolClass::create(['class_name' => '7A', 'academic_year' => '2026/2027', 'is_active' => true]);
        $b = SchoolClass::create(['class_name' => '7B', 'academic_year' => '2026/2027', 'is_active' => true]);

        $roster = $this->makeRoster($student, $a, '2026-9003');

        $csv = "nis,student_name,class_name,academic_year\n"
            ."2026-9003,Siswa Integrasi,7B,2026/2027\n";

        $this->actingAs($admin)->post(route('admin.rosters.import.preview'), [
            'file' => UploadedFile::fake()->createWithContent('roster.csv', $csv),
        ])->assertOk();

        $this->actingAs($admin)->post(route('admin.rosters.import.confirm'))
            ->assertRedirect(route('admin.rosters.index'));

        $this->assertSame($b->class_id, $roster->fresh()->class_id);

        $histories = StudentClassHistory::query()
            ->where('student_roster_id', $roster->student_roster_id)
            ->orderBy('started_at')
            ->orderBy('history_id')
            ->get();

        $this->assertCount(2, $histories);
        $this->assertSame($a->class_id, $histories[0]->class_id);
        $this->assertNotNull($histories[0]->ended_at);
        $this->assertSame($b->class_id, $histories[1]->class_id);
        $this->assertNull($histories[1]->ended_at);
        $this->assertSame('impor-roster', $histories[1]->source);

        $this->actingAs($student->fresh())
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('7B');
    }

    public function test_nama_resmi_roster_muncul_di_profil_tanpa_mengubah_users_name(): void
    {
        $admin = $this->makeUser(User::ROLE_SYSTEM_ADMIN);
        $student = $this->makeUser(User::ROLE_STUDENT, ['name' => 'Nama Ketik Sendiri']);

        $class = SchoolClass::create(['class_name' => 'VII C', 'academic_year' => '2026/2027', 'is_active' => true]);
        $roster = $this->makeRoster($student, $class, '2026-9004');

        $this->actingAs($admin)->put(route('admin.rosters.update', $roster), [
            'student_name' => 'Nama Resmi Baru',
            'class_id' => $class->class_id,
            'student_status' => 'active',
        ]);

        $this->actingAs($student->fresh())
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Nama Resmi Baru');

        $this->assertSame('Nama Ketik Sendiri', $student->fresh()->name);
    }

    public function test_audit_perubahan_roster_dan_profil_terpisah_dan_append_only(): void
    {
        $admin = $this->makeUser(User::ROLE_SYSTEM_ADMIN);
        $counselor = $this->makeUser(User::ROLE_COUNSELOR);

        $class = SchoolClass::create(['class_name' => 'VII D', 'academic_year' => '2026/2027', 'is_active' => true]);
        $student = $this->makeUser(User::ROLE_STUDENT);
        $roster = $this->makeRoster($student, $class, '2026-9005');

        $this->actingAs($admin)->put(route('admin.rosters.update', $roster), [
            'student_name' => 'Nama Roster Diperbarui',
            'class_id' => $class->class_id,
            'student_status' => 'active',
        ]);

        $this->actingAs($counselor)->put(route('profile.update'), [
            'name' => 'Guru BK Diperbarui',
            'email' => $counselor->email,
        ]);

        $rosterLog = AuditLog::where('action', 'roster.updated')
            ->where('target_id', (string) $roster->student_roster_id)
            ->first();
        $this->assertNotNull($rosterLog);
        $this->assertSame($admin->user_id, $rosterLog->actor_user_id);
        $this->assertSame('Nama Roster Diperbarui', $rosterLog->metadata['new_name']);

        $profileLog = AuditLog::where('action', 'profile.updated')
            ->where('target_id', (string) $counselor->user_id)
            ->first();
        $this->assertNotNull($profileLog);
        $this->assertSame($counselor->user_id, $profileLog->actor_user_id);
        $this->assertSame(['name'], $profileLog->metadata['fields']);
    }

    private function makeRoster(User $student, SchoolClass $class, string $nis): StudentRoster
    {
        $roster = StudentRoster::create([
            'nis' => $nis,
            'student_name' => 'Siswa Integrasi',
            'class_id' => $class->class_id,
            'student_status' => 'active',
            'user_id' => $student->user_id,
        ]);

        app(\App\Services\RosterService::class)
            ->openInitialHistory($roster, $class->class_id, 'input-manual');

        return $roster;
    }
}
