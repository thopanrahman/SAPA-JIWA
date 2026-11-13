<?php

namespace Tests\Feature\Profile;

use App\Models\SchoolClass;
use App\Models\StudentRoster;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

/**
 * Modul profil terpusat: siswa, Guru BK, dan Pengelola Sistem.
 */
class ProfileTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    public function test_siswa_dapat_melihat_profil_sendiri(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT, ['name' => 'Nama Akun Bukan Roster']);
        $this->attachRoster($student, '2026-001', 'VII A');

        $this->actingAs($student)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Siti Nurhaliza')
            ->assertSee('2026-001')
            ->assertSee('VII A')
            ->assertSee('2026/2027')
            ->assertSee($student->email);
    }

    public function test_siswa_tidak_dapat_melihat_profil_siswa_lain(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);
        $other = $this->makeUser(User::ROLE_STUDENT, ['name' => 'Siswa Lain']);

        // Halaman profil tidak menerima parameter pengguna sama sekali.
        $this->actingAs($student)
            ->get('/profil/'.$other->user_id)
            ->assertNotFound();

        $this->assertFalse(Gate::forUser($student)->allows('view', $other));
        $this->assertTrue(Gate::forUser($student)->allows('view', $student));
    }

    public function test_siswa_tidak_dapat_mengubah_nis(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);
        $roster = $this->attachRoster($student, '2026-002');

        $this->actingAs($student)
            ->put(route('profile.update'), [
                'email' => $student->email,
                'nis' => '9999-999',
            ])
            ->assertSessionHasErrors('nis');

        $this->assertSame('2026-002', $roster->fresh()->nis);
    }

    public function test_siswa_tidak_dapat_mengubah_nama_resmi_roster(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);
        $roster = $this->attachRoster($student);

        $this->actingAs($student)
            ->put(route('profile.update'), [
                'email' => $student->email,
                'name' => 'Nama Karangan',
                'student_name' => 'Nama Karangan',
            ])
            ->assertSessionHasErrors(['name', 'student_name']);

        $this->assertSame('Siti Nurhaliza', $roster->fresh()->student_name);
        $this->assertNotSame('Nama Karangan', $student->fresh()->name);
    }

    public function test_siswa_tidak_dapat_mengubah_kelas_dan_tahun_ajaran(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);
        $roster = $this->attachRoster($student);
        $otherClass = SchoolClass::create(['class_name' => 'IX Z', 'academic_year' => '2027/2028']);

        $this->actingAs($student)
            ->put(route('profile.update'), [
                'email' => $student->email,
                'class_id' => $otherClass->class_id,
                'academic_year' => '2027/2028',
            ])
            ->assertSessionHasErrors(['class_id', 'academic_year']);

        $this->assertSame($roster->class_id, $roster->fresh()->class_id);
    }

    public function test_guru_bk_dapat_melihat_profil_sendiri(): void
    {
        $counselor = $this->makeUser(User::ROLE_COUNSELOR, [
            'name' => 'Guru BK Uji',
            'phone_number' => '081234567890',
        ]);
        $this->setNip($counselor, '198001012005011001');

        $this->actingAs($counselor)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Guru BK Uji')
            ->assertSee('198001012005011001')
            ->assertSee('081234567890');
    }

    public function test_guru_bk_tidak_dapat_mengubah_role_atau_nip(): void
    {
        $counselor = $this->makeUser(User::ROLE_COUNSELOR);
        $this->setNip($counselor, '198001012005011002');

        $this->actingAs($counselor)
            ->put(route('profile.update'), [
                'name' => 'Guru BK Uji',
                'email' => $counselor->email,
                'role' => User::ROLE_SYSTEM_ADMIN,
                'nip' => '000000000000000000',
                'is_active' => false,
            ])
            ->assertSessionHasErrors(['role', 'nip', 'is_active']);

        $fresh = $counselor->fresh();
        $this->assertSame(User::ROLE_COUNSELOR, $fresh->role);
        $this->assertSame('198001012005011002', $fresh->nip);
        $this->assertTrue($fresh->is_active);
    }

    public function test_guru_bk_dapat_memperbarui_nama_dan_nomor_telepon(): void
    {
        $counselor = $this->makeUser(User::ROLE_COUNSELOR);

        $this->actingAs($counselor)
            ->put(route('profile.update'), [
                'name' => 'Nama Baru Guru BK',
                'email' => $counselor->email,
                'phone_number' => '0812-3456-7890',
            ])
            ->assertRedirect(route('profile.show'));

        $fresh = $counselor->fresh();
        $this->assertSame('Nama Baru Guru BK', $fresh->name);
        $this->assertSame('0812-3456-7890', $fresh->phone_number);
        $this->assertNotNull($fresh->email_verified_at);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'profile.updated',
            'target_id' => (string) $counselor->user_id,
        ]);
    }

    public function test_pengelola_dapat_melihat_profil_sendiri(): void
    {
        $admin = $this->makeUser(User::ROLE_SYSTEM_ADMIN, ['name' => 'Pengelola Uji']);

        $this->actingAs($admin)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Pengelola Uji')
            ->assertSee('Pengelola Sistem')
            ->assertSee($admin->email);
    }

    public function test_pengelola_tidak_dapat_mengubah_role_sendiri(): void
    {
        $admin = $this->makeUser(User::ROLE_SYSTEM_ADMIN);

        $this->actingAs($admin)
            ->put(route('profile.update'), [
                'name' => 'Pengelola Uji',
                'email' => $admin->email,
                'role' => User::ROLE_STUDENT,
            ])
            ->assertSessionHasErrors('role');

        $this->assertSame(User::ROLE_SYSTEM_ADMIN, $admin->fresh()->role);
    }

    public function test_email_harus_unik(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);
        $other = $this->makeUser(User::ROLE_STUDENT);

        $this->actingAs($student)
            ->put(route('profile.update'), ['email' => $other->email])
            ->assertSessionHasErrors('email');

        $this->assertSame($student->email, $student->fresh()->email);
    }

    public function test_email_baru_tidak_otomatis_terverifikasi(): void
    {
        Notification::fake();

        $student = $this->makeUser(User::ROLE_STUDENT);

        $this->actingAs($student)
            ->put(route('profile.update'), ['email' => 'email.baru@sapa-jiwa.test'])
            ->assertRedirect(route('verification.notice'));

        $fresh = $student->fresh();
        $this->assertSame('email.baru@sapa-jiwa.test', $fresh->email);
        $this->assertNull($fresh->email_verified_at);

        Notification::assertSentTo($fresh, VerifyEmail::class);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'profile.email_changed',
            'target_id' => (string) $student->user_id,
        ]);

        // Email belum terverifikasi: halaman profil terkunci sampai verifikasi.
        $this->actingAs($fresh)
            ->get(route('profile.show'))
            ->assertRedirect(route('verification.notice'));
    }

    public function test_halaman_ubah_profil_dapat_dibuka_setiap_role(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);
        $this->attachRoster($student);
        $counselor = $this->makeUser(User::ROLE_COUNSELOR);
        $admin = $this->makeUser(User::ROLE_SYSTEM_ADMIN);

        foreach ([$student, $counselor, $admin] as $user) {
            $this->actingAs($user)
                ->get(route('profile.edit'))
                ->assertOk()
                ->assertSee($user->email);
        }
    }

    public function test_ganti_password_lama_tetap_berjalan(): void
    {
        $student = $this->makeUser(User::ROLE_STUDENT);

        $this->actingAs($student)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee(route('password.change.edit'));

        $this->actingAs($student)->post(route('password.change.update'), [
            'current_password' => 'password',
            'password' => 'PasswordBaruYangPanjang',
            'password_confirmation' => 'PasswordBaruYangPanjang',
        ])->assertRedirect(route('dashboard'));

        $this->assertTrue(Hash::check('PasswordBaruYangPanjang', $student->fresh()->password));
    }

    public function test_pengguna_belum_login_tidak_dapat_membuka_profil(): void
    {
        $this->get(route('profile.show'))->assertRedirect(route('login'));
        $this->get(route('profile.edit'))->assertRedirect(route('login'));
        $this->put(route('profile.update'), ['email' => 'x@sapa-jiwa.test'])
            ->assertRedirect(route('login'));
    }

    private function attachRoster(
        User $student,
        string $nis = '2026-001',
        string $className = 'VII A',
    ): StudentRoster {
        $class = SchoolClass::create([
            'class_name' => $className,
            'academic_year' => '2026/2027',
            'is_active' => true,
        ]);

        return StudentRoster::create([
            'nis' => $nis,
            'student_name' => 'Siti Nurhaliza',
            'class_id' => $class->class_id,
            'student_status' => 'active',
            'user_id' => $student->user_id,
        ]);
    }

    private function setNip(User $user, string $nip): void
    {
        $user->forceFill(['nip' => $nip])->save();
    }
}
